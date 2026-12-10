<?php
declare(strict_types=1);

define('JOAM_STATELESS', true);
require_once __DIR__ . '/bootstrap.php';
require_once APP_PRIVATE . '/payments.php';

header('Content-Type: application/json; charset=utf-8');

try {
    $ids = array_values(array_unique(array_filter(array_map('intval', explode(',', (string)($_GET['ids'] ?? ''))))));
    if (!$ids || count($ids) > 30) throw new DomainException('Invalid product selection.');

    $marks = implode(',', array_fill(0, count($ids), '?'));
    $stmt = db()->prepare("SELECT id, price, discount_price FROM products WHERE id IN ($marks) AND status='active'");
    $stmt->execute($ids);
    $quotes = [];
    foreach ($stmt->fetchAll() as $product) {
        $base = $product['discount_price'] !== null ? (string)$product['discount_price'] : (string)$product['price'];
        $quote = payment_quote_naira($base);
        $quotes[$product['id']] = [
            'base' => payment_amount_text($quote['base_kobo']),
            'price' => payment_amount_text($quote['gross_kobo']),
            'charges' => payment_amount_text($quote['charge_kobo']),
        ];
    }
    echo json_encode(['status' => true, 'quotes' => $quotes], JSON_THROW_ON_ERROR);
} catch (Throwable $error) {
    if (!$error instanceof DomainException) error_log('JOAM pricing: ' . $error);
    http_response_code(422);
    echo json_encode(['status' => false, 'message' => 'Pricing is unavailable.'], JSON_THROW_ON_ERROR);
}
