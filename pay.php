<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';
require_once APP_PRIVATE . '/payments.php';
require_once APP_PRIVATE . '/payments_flow.php';

$orderId = filter_input(INPUT_GET, 'order', FILTER_VALIDATE_INT);
$checkout = $_SESSION['checkout_orders'][$orderId] ?? null;
if (!$checkout) {
    flash('notice', 'Your payment session has expired. Please contact JOAM if you already paid.');
    redirect('index.php?page=cart');
}

$query = db()->prepare('SELECT o.order_number,c.email,r.subaccount_code,pt.id,pt.reference_code,pt.status,pt.raw_response,pt.gross_amount,pt.base_amount
    FROM payment_transactions pt JOIN orders o ON o.id=pt.order_id JOIN customers c ON c.id=o.customer_id
    LEFT JOIN payment_recipients r ON r.id=pt.recipient_id WHERE o.id=? AND pt.reference_code=?');
$query->execute([$orderId, $checkout['reference']]);
$order = $query->fetch();
if ($order && in_array($order['status'], ['success', 'paid_review'], true)) payment_complete_checkout($orderId);

$callback = payment_callback_url();
if (!$order || !preg_match('/\AACCT_[A-Za-z0-9]+\z/', $order['subaccount_code'] ?? '') || !payment_keys_ready() || $callback === '') {
    flash('notice', 'Payments are temporarily unavailable. Please contact JOAM for help.');
    redirect('index.php?page=checkout');
}

try {
    $saved = json_decode($order['raw_response'] ?? '', true);
    $url = $saved['authorization_url'] ?? null;
    if ($url === null) {
        $gross = payment_decimal_to_kobo($order['gross_amount']);
        $base = payment_decimal_to_kobo($order['base_amount']);
        $result = payment_api('POST', '/transaction/initialize', [
            'email' => $order['email'],
            'amount' => (string)$gross,
            'currency' => 'NGN',
            'reference' => $order['reference_code'],
            'callback_url' => $callback,
            'subaccount' => $order['subaccount_code'],
            'transaction_charge' => $gross - $base,
            'bearer' => 'account',
            'metadata' => json_encode(['order_id' => $orderId, 'order_number' => $order['order_number']], JSON_THROW_ON_ERROR),
        ]);
        $url = $result['data']['authorization_url'] ?? null;
    }
    if (!is_string($url) || !preg_match('~\Ahttps://checkout\.paystack\.com/[A-Za-z0-9/_-]+\z~', $url)) {
        throw new UnexpectedValueException('Paystack returned an unexpected checkout URL.');
    }
    if (!$saved) {
        db()->prepare("UPDATE payment_transactions SET status='initialized',raw_response=? WHERE id=? AND status='pending'")
            ->execute([json_encode(['authorization_url' => $url], JSON_THROW_ON_ERROR), $order['id']]);
    }
    redirect($url);
} catch (Throwable $error) {
    error_log('JOAM payment initialization for ' . $order['reference_code'] . ': ' . $error);
    flash('notice', 'Paystack could not open. Try resuming your payment, or contact JOAM if the issue continues.');
    redirect('index.php?page=checkout');
}
