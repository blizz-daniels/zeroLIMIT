<?php
declare(strict_types=1);

function payment_cart_quote(array $lines): array {
    if (!$lines) throw new DomainException('Your bag is empty.');
    $recipientIds = [];
    foreach ($lines as $line) {
        if (empty($line['recipient_id'])) throw new DomainException('One or more items are currently unavailable for online payment. Please contact JOAM.');
        $recipientIds[(int)$line['recipient_id']] = true;
    }
    if (count($recipientIds) !== 1) throw new DomainException('These items need to be purchased in separate orders.');
    $recipient = payment_get_recipient((int)array_key_first($recipientIds));
    if (!$recipient || !preg_match('/^ACCT_[A-Za-z0-9]+$/', $recipient['subaccount_code'])) {
        throw new DomainException('Online payment is unavailable for these items. Please contact JOAM.');
    }
    return purchase_quote($lines, current_coupon_code()) + ['recipient' => $recipient];
}

function payment_review_key(array $quote): string {
    $secret = $_SESSION['payment_review_secret'] ??= bin2hex(random_bytes(32));
    return hash_hmac('sha256', json_encode([
        $quote['items_kobo'], $quote['discount_kobo'], $quote['delivery_kobo'],
        $quote['gross_kobo'], $quote['service_kobo'], $quote['paystack_kobo'],
        $quote['coupon_code'], $quote['fulfillment'], (int)$quote['recipient']['id'], cart(),
    ], JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE), $secret);
}

function payment_checkout_field(string $field, string $label, int $limit, bool $required = true): string {
    $value = $_POST[$field] ?? '';
    if (!is_string($value)) throw new DomainException('Enter a valid ' . $label . '.');
    $value = trim($value);
    if ($required && $value === '') throw new DomainException($label . ' is required.');
    if (strlen($value) > $limit) throw new DomainException($label . ' is too long.');
    return $value;
}

function payment_resume_order(): ?int {
    $id = (int)($_SESSION['pending_payment_order'] ?? 0);
    $checkout = $_SESSION['checkout_orders'][$id] ?? null;
    return $checkout && $checkout['cart'] === cart() && ($checkout['coupon'] ?? '') === current_coupon_code() ? $id : null;
}

function payment_saved_quote(int $orderId): ?array {
    $query = db()->prepare('SELECT o.subtotal, o.delivery_fee, o.service_charge, o.paystack_fee, o.total,
        d.coupon_code, d.coupon_discount, d.fulfillment FROM orders o
        LEFT JOIN order_purchase_details d ON d.order_id=o.id WHERE o.id=?');
    $query->execute([$orderId]);
    $order = $query->fetch();
    if (!$order) return null;
    return [
        'items_kobo' => payment_decimal_to_kobo($order['subtotal']),
        'discount_kobo' => payment_decimal_to_kobo($order['coupon_discount']),
        'delivery_kobo' => payment_decimal_to_kobo($order['delivery_fee']),
        'service_kobo' => payment_decimal_to_kobo($order['service_charge']),
        'paystack_kobo' => payment_decimal_to_kobo($order['paystack_fee']),
        'gross_kobo' => payment_decimal_to_kobo($order['total']),
        'coupon_code' => $order['coupon_code'], 'coupon_error' => null, 'fulfillment' => $order['fulfillment'] ?? 'delivery',
    ];
}

function payment_checkout_enabled(): bool {
    if (!payment_keys_ready() || payment_callback_url() === '') return false;
    return app_setting('paystack_mode') === 'live' || app_setting('base_url') === '' || admin_signed_in();
}

function payment_complete_checkout(int $orderId): never {
    if (payment_resume_order() === $orderId) {
        $_SESSION['cart'] = [];
        unset($_SESSION['coupon_code']);
    }
    if ((int)($_SESSION['pending_payment_order'] ?? 0) === $orderId) unset($_SESSION['pending_payment_order']);
    unset($_SESSION['checkout_orders'][$orderId]);
    $_SESSION['confirmed_orders'][$orderId] = true;
    $_SESSION['confirmed_orders'] = array_slice($_SESSION['confirmed_orders'], -10, null, true);
    redirect('index.php?page=confirmation&id=' . $orderId);
}

function payment_create_order_from_checkout(): never {
    verify_csrf();
    if ($pending = payment_resume_order()) redirect('pay.php?order=' . $pending);

    $pdo = db();
    try {
        if (!payment_checkout_enabled()) throw new DomainException('Payments are temporarily unavailable. Please contact JOAM for help.');
        $fullName = payment_checkout_field('full_name', 'Full name', 150);
        $phone = payment_checkout_field('phone', 'Phone number', 50);
        $email = payment_checkout_field('email', 'Email address', 150);
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) throw new DomainException('Enter a valid email address.');
        $pdo->beginTransaction();
        $quantities = [];
        foreach (cart() as $line) {
            $id = (int)$line['product_id'];
            $quantities[$id] = ($quantities[$id] ?? 0) + (int)$line['quantity'];
        }
        if ($quantities === []) throw new DomainException('Your bag is empty.');
        ksort($quantities);
        $stock = $pdo->prepare('SELECT stock,status,name FROM products WHERE id=? FOR UPDATE');
        foreach ($quantities as $id => $quantity) {
            $stock->execute([$id]);
            $product = $stock->fetch();
            if (!$product || $product['status'] !== 'active' || $quantity > (int)$product['stock']) {
                throw new DomainException('An item in your bag no longer has enough stock.');
            }
        }

        $lines = cart_lines();
        $quote = payment_cart_quote($lines);
        if ($quote['coupon_error']) throw new DomainException($quote['coupon_error'] . ' Remove or replace it before continuing.');
        if (!is_string($_POST['payment_review'] ?? null) || !hash_equals(payment_review_key($quote), $_POST['payment_review'])) {
            throw new DomainException('Your order total or options changed. Review your checkout and try again.');
        }
        if ($quote['gross_kobo'] > 9_999_999_999) throw new DomainException('This order is too large to process online. Please contact JOAM.');
        $state = $city = $address = $landmark = '';
        if ($quote['fulfillment'] !== 'pickup') {
            $state = payment_checkout_field('state', 'State', 100);
            $city = payment_checkout_field('city', 'City or town', 100);
            $address = payment_checkout_field('address', 'Delivery address', 5000);
            $landmark = payment_checkout_field('landmark', 'Delivery instructions', 255, false);
        }
        $pdo->prepare('INSERT INTO customers (full_name,phone,email) VALUES (?,?,?)')->execute([$fullName, $phone, $email]);
        $customerId = $pdo->lastInsertId();
        $number = 'JOAM-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(6)));
        $reference = payment_reference($number);
        $base = payment_kobo_to_naira($quote['base_kobo']);
        $gross = payment_kobo_to_naira($quote['gross_kobo']);
        $service = payment_kobo_to_naira($quote['service_kobo']);
        $fee = payment_kobo_to_naira($quote['paystack_kobo']);
        $subtotal = payment_kobo_to_naira($quote['items_kobo']);
        $delivery = payment_kobo_to_naira($quote['delivery_kobo']);
        $recipientId = $quote['recipient']['id'];

        $order = $pdo->prepare("INSERT INTO orders (order_number,customer_id,state,city,address,landmark,subtotal,delivery_fee,total,base_subtotal,service_charge,paystack_fee,payment_total,recipient_id,payment_status,paystack_reference)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,'pending',?)");
        $order->execute([$number, $customerId, $state, $city, $address, $landmark, $subtotal, $delivery, $gross, $base, $service, $fee, $gross, $recipientId, $reference]);
        $orderId = (int)$pdo->lastInsertId();
        $pickupItems = [];
        $item = $pdo->prepare('INSERT INTO order_items (order_id,product_id,product_name,product_image,selected_size,selected_color,quantity,unit_price,subtotal) VALUES (?,?,?,?,?,?,?,?,?)');
        foreach ($lines as $line) {
            $unit = (string)($line['discount_price'] ?? $line['price']);
            $subtotal = payment_kobo_to_naira(payment_decimal_to_kobo($unit) * $line['quantity']);
            $item->execute([$orderId, $line['id'], $line['name'], $line['image'], $line['selected_size'], $line['selected_color'], $line['quantity'], $unit, $subtotal]);
            if ($line['delivery_mode'] === 'pickup') $pickupItems[] = (int)$pdo->lastInsertId();
        }
        $pdo->prepare('INSERT INTO order_purchase_details (order_id,coupon_code,coupon_discount,fulfillment,pickup_items) VALUES (?,?,?,?,?)')
            ->execute([$orderId, $quote['coupon_code'], payment_kobo_to_naira($quote['discount_kobo']), $quote['fulfillment'], json_encode($pickupItems, JSON_THROW_ON_ERROR)]);
        $transaction = $pdo->prepare("INSERT INTO payment_transactions (order_id,recipient_id,reference_code,base_amount,service_charge,expected_paystack_fee,gross_amount,expected_net_amount,status) VALUES (?,?,?,?,?,?,?,?,'pending')");
        $transaction->execute([$orderId, $recipientId, $reference, $base, $service, $fee, $gross, payment_kobo_to_naira($quote['expected_net_kobo'])]);
        $pdo->commit();

        $_SESSION['pending_payment_order'] = $orderId;
        $_SESSION['checkout_orders'][$orderId] = ['reference' => $reference, 'cart' => cart(), 'coupon' => current_coupon_code()];
        $_SESSION['checkout_orders'] = array_slice($_SESSION['checkout_orders'], -10, null, true);
        redirect('pay.php?order=' . $orderId);
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        if (!$error instanceof DomainException) error_log('JOAM checkout: ' . $error);
        flash('notice', $error instanceof DomainException ? $error->getMessage() : 'Checkout could not start. Please try again.');
        redirect('index.php?page=checkout');
    }
}
