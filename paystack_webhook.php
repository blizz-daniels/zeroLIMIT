<?php
declare(strict_types=1);

define('JOAM_STATELESS', true);
require_once __DIR__ . '/bootstrap.php';
require_once APP_PRIVATE . '/payments.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit;
}

$payload = file_get_contents('php://input', false, null, 0, 1_048_577);
if ($payload === false || strlen($payload) > 1_048_576) {
    http_response_code(413);
    exit;
}

$signedHeader = $_SERVER['HTTP_PAYSTACK_SIGNATURE'] ?? '';
$signingSecret = (string)app_setting('paystack_webhook_secret');
$authenticated = false;
if ($signingSecret !== '') {
    $timestamp = null;
    $signatures = [];
    foreach (explode(',', $signedHeader) as $part) {
        [$key, $value] = array_pad(explode('=', trim($part), 2), 2, '');
        if ($key === 't') {
            if ($timestamp !== null || !ctype_digit($value)) {
                http_response_code(401);
                exit;
            }
            $timestamp = (int)$value;
        } elseif ($key === 'v1' && preg_match('/\Awhk_[A-Za-z0-9]+:([a-f0-9]{128})\z/', $value, $match)) {
            $signatures[] = $match[1];
        }
    }
    if ($timestamp !== null && abs(time() - $timestamp) <= 300) {
        $expected = hash_hmac('sha512', $timestamp . '.' . $payload, $signingSecret);
        foreach ($signatures as $signature) {
            if (hash_equals($expected, $signature)) $authenticated = true;
        }
    }
} else {
    $signature = $_SERVER['HTTP_X_PAYSTACK_SIGNATURE'] ?? '';
    if (preg_match('/\A[a-f0-9]{128}\z/', $signature)) {
        $secret = payment_setting('paystack_secret_key', '');
        $authenticated = payment_key_matches_mode($secret, 'sk') && hash_equals(hash_hmac('sha512', $payload, $secret), $signature);
    }
}
if (!$authenticated) {
    http_response_code(401);
    exit;
}

$event = json_decode($payload, true);
if (!is_array($event)) {
    http_response_code(400);
    exit;
}
if (($event['event'] ?? '') === 'charge.success') {
    $data = $event['data'] ?? [];
    $reference = $data['reference'] ?? null;
    if (is_string($reference) && preg_match('/\A[A-Za-z0-9.=-]{1,100}\z/', $reference)) {
        $transaction = payment_find_transaction($reference);
        if ($transaction && !in_array($transaction['status'], ['success', 'paid_review'], true)) {
            if (!isset($data['status'], $data['amount'], $data['currency'])) {
                $data = payment_api('GET', '/transaction/verify/' . rawurlencode($reference))['data'] ?? [];
            }
            $data['domain'] ??= app_setting('paystack_mode');
            payment_record_success($reference, $data);
        }
    }
}
http_response_code(200);
