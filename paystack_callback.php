<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';
require_once APP_PRIVATE . '/payments.php';
require_once APP_PRIVATE . '/payments_flow.php';

$reference = $_GET['reference'] ?? '';
if (is_string($reference) && preg_match('/\A[A-Za-z0-9.=-]{1,100}\z/', $reference)) {
    foreach ($_SESSION['checkout_orders'] ?? [] as $orderId => $checkout) {
        if ($reference !== $checkout['reference']) continue;
        try {
            $transaction = payment_find_transaction($reference);
            if ($transaction && (int)$transaction['order_id'] === $orderId
                && in_array($transaction['status'], ['success', 'paid_review'], true)) {
                payment_complete_checkout($orderId);
            }
            $verification = payment_api('GET', '/transaction/verify/' . rawurlencode($reference));
            if (payment_record_success($reference, $verification['data'] ?? []) === $orderId) {
                payment_complete_checkout($orderId);
            }
        } catch (Throwable $error) {
            error_log('JOAM payment callback for ' . $reference . ': ' . $error);
        }
        flash('notice', 'We could not confirm your payment yet. Contact JOAM with reference ' . $reference . ' if you were charged.');
        redirect('index.php?page=checkout');
    }
}

flash('notice', 'We could not find your payment session. If you were charged, contact JOAM with your Paystack reference.');
redirect('index.php?page=cart');
