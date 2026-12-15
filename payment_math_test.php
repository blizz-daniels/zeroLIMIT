<?php
declare(strict_types=1);

require __DIR__ . '/payments.php';
require __DIR__ . '/promotions.php';

$cases = [
    ['amount' => '1000.00', 'expect_flat' => false],
    ['amount' => '10000.00', 'expect_flat' => true],
    ['amount' => '200000.00', 'expect_cap' => true],
];

foreach ($cases as $case) {
    $quote = payment_quote_naira($case['amount']);
    if ($quote['expected_net_kobo'] !== $quote['base_kobo']) {
        throw new RuntimeException('Gross-up did not preserve the recipient net amount.');
    }
    if ($quote['gross_kobo'] - $quote['paystack_kobo'] < $quote['base_kobo'] + $quote['service_kobo']) {
        throw new RuntimeException('Gross amount cannot cover the configured target.');
    }
    if (($case['expect_flat'] ?? false) && $quote['paystack_kobo'] <= 10000) {
        throw new RuntimeException('Expected the configured fixed Paystack fee.');
    }
    if (($case['expect_cap'] ?? false) && $quote['paystack_kobo'] !== 200000) {
        throw new RuntimeException('Expected the configured Paystack fee cap.');
    }
}

echo "Payment gross-up checks passed.\n";

$lines = [
    ['price' => '100.00', 'discount_price' => '85.00', 'quantity' => 2, 'delivery_mode' => 'paid', 'delivery_fee' => '12.50'],
    ['price' => '50.00', 'discount_price' => null, 'quantity' => 1, 'delivery_mode' => 'pickup', 'coupons_enabled' => 0],
    ['price' => '20.00', 'discount_price' => null, 'quantity' => 3, 'delivery_mode' => 'paid', 'delivery_fee' => '10.00', 'coupon_id' => 2],
];
$coupon = ['id' => 1, 'code' => 'DECEMBER20', 'discount_bps' => 2000, 'delivery_offer' => 'automatic'];
$result = purchase_adjustments($lines, [], 'DECEMBER20');
if ($result['delivery_kobo'] !== 5500 || $result['discount_kobo'] !== 0 || $result['coupon_error'] === null) {
    throw new RuntimeException('Inactive coupon changed the amounts for a mixed order.');
}
$result = purchase_adjustments($lines, [$coupon], '');
if ($result['delivery_kobo'] !== 0 || $result['discount_kobo'] !== 0 || $result['fulfillment'] !== 'mixed') {
    throw new RuntimeException('Automatic delivery did not waive the fee independently of the coupon.');
}
$result = purchase_adjustments($lines, [$coupon], 'DECEMBER20');
if ($result['items_kobo'] !== 28000 || $result['discount_kobo'] !== 3400 || $result['coupon_code'] !== 'DECEMBER20') {
    throw new RuntimeException('Coupon calculation did not respect sale pricing, quantity, and product eligibility.');
}
$coupon['discount_bps'] = 0;
$coupon['delivery_offer'] = 'code';
$result = purchase_adjustments($lines, [$coupon], 'DECEMBER20');
if ($result['delivery_kobo'] !== 3000 || $result['coupon_code'] !== 'DECEMBER20') {
    throw new RuntimeException('Coupon-only delivery did not waive only the eligible delivery fee.');
}
echo "Coupon and fulfillment checks passed.\n";
