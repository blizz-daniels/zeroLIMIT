<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';
require_once APP_PRIVATE . '/payments.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

try {
    $lines = cart_lines();
    if (!$lines) throw new RuntimeException('Cart is empty.');
    $quote = purchase_quote($lines, current_coupon_code());
    echo json_encode(['status' => true, 'quote' => [
        'total' => payment_amount_text($quote['gross_kobo']),
    ]], JSON_THROW_ON_ERROR);
} catch (Throwable $error) {
    http_response_code(422);
    echo json_encode(['status' => false, 'message' => 'Pricing is unavailable.'], JSON_THROW_ON_ERROR);
}
