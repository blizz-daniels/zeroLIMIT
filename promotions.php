<?php
declare(strict_types=1);

function active_promotions(): array
{
    static $promotions = null;
    if ($promotions !== null) return $promotions;
    $today = date('Y-m-d');
    $query = db()->prepare('SELECT * FROM promotions WHERE enabled=1
        AND (starts_on IS NULL OR starts_on<=?) AND (ends_on IS NULL OR ends_on>=?) ORDER BY id DESC');
    $query->execute([$today, $today]);
    return $promotions = $query->fetchAll();
}

function promotion_percent(int $basisPoints): string
{
    return rtrim(rtrim(number_format($basisPoints / 100, 2, '.', ''), '0'), '.');
}

function render_promotion_announcements(): void
{
    $page = $_GET['page'] ?? 'home';
    if (!in_array($page, ['home', 'shop', 'new', 'product', 'cart', 'checkout'], true)) return;
    $promotions = array_filter(active_promotions(), static fn(array $promo): bool => (bool)$promo['announced']);
    if ($promotions === []) return;
    ?>
    <aside class="promo-news<?= $page === 'home' ? ' promo-news-home' : '' ?>" aria-label="News and promotions">
        <?php foreach ($promotions as $promo):
            $benefits = [];
            if ((int)$promo['discount_bps'] > 0) $benefits[] = promotion_percent((int)$promo['discount_bps']) . '% off with ' . $promo['code'];
            if ($promo['delivery_offer'] === 'automatic') $benefits[] = 'Free delivery on all orders';
            if ($promo['delivery_offer'] === 'code') {
                $benefits[] = (int)$promo['discount_bps'] > 0 ? 'Free delivery on eligible items' : 'Free delivery on eligible items with ' . $promo['code'];
            }
            ?>
            <div class="promo-news-item">
                <div>
                    <strong><?=h($promo['title'])?></strong>
                    <?php if ($benefits): ?><p><?=h(implode(' · ', $benefits))?></p><?php endif; ?>
                    <?php if ($promo['message'] !== ''): ?><p><?=h($promo['message'])?></p><?php endif; ?>
                </div>
                <?php if ($promo['ends_on'] !== null): ?>
                    <span class="promo-news-date">Through <time datetime="<?=h($promo['ends_on'])?>"><?=h(date('M j', strtotime($promo['ends_on'])))?></time></span>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </aside>
    <?php
}

function current_coupon_code(): string
{
    return $_SESSION['coupon_code'] ?? '';
}

function product_accepts_coupon(array $line, array $promotion): bool
{
    return (bool)($line['coupons_enabled'] ?? true)
        && (empty($line['coupon_id']) || (int)$line['coupon_id'] === (int)$promotion['id']);
}

function product_delivery_label(array $product): string
{
    if ($product['delivery_mode'] === 'pickup') return 'Pickup only';
    if ($product['delivery_mode'] === 'paid') {
        foreach (active_promotions() as $promotion) {
            if ($promotion['delivery_offer'] === 'automatic') return 'Free delivery during the promotion';
        }
        return 'Delivery per item ' . currency_symbol() . number_format((float)$product['delivery_fee'], 2);
    }
    return 'Free delivery';
}

function purchase_adjustments(array $lines, array $promotions, string $couponCode): array
{
    $coupon = null;
    $automaticDelivery = false;
    foreach ($promotions as $promotion) {
        if ($promotion['delivery_offer'] === 'automatic') $automaticDelivery = true;
        if ($promotion['code'] === $couponCode && ((int)$promotion['discount_bps'] > 0 || $promotion['delivery_offer'] === 'code')) {
            $coupon = $promotion;
        }
    }

    $items = $eligibleSubtotal = $delivery = $couponDeliverySavings = 0;
    $hasPickup = $hasDelivery = false;
    foreach ($lines as $line) {
        $quantity = (int)$line['quantity'];
        $lineTotal = payment_decimal_to_kobo($line['discount_price'] ?? $line['price']) * $quantity;
        $items += $lineTotal;
        $eligible = $coupon !== null && product_accepts_coupon($line, $coupon);
        if ($eligible) $eligibleSubtotal += $lineTotal;
        $mode = $line['delivery_mode'] ?? 'free';
        if ($mode === 'pickup') {
            $hasPickup = true;
            continue;
        }
        $hasDelivery = true;
        if ($mode !== 'paid' || $automaticDelivery) continue;
        $fee = payment_decimal_to_kobo($line['delivery_fee']) * $quantity;
        if ($eligible && $coupon['delivery_offer'] === 'code') $couponDeliverySavings += $fee;
        else $delivery += $fee;
    }

    if ($items > 9_999_999_999 || $delivery > 9_999_999_999) {
        throw new DomainException('This order is too large to process online. Please contact JOAM.');
    }
    $discount = intdiv($eligibleSubtotal * (int)($coupon['discount_bps'] ?? 0), 10000);
    $applied = $discount > 0 || $couponDeliverySavings > 0;
    $couponError = null;
    if ($couponCode !== '' && !$applied) {
        $couponError = $coupon === null ? 'This coupon is invalid or has expired.' : 'This coupon does not add savings to the items in your bag.';
    }
    return [
        'items_kobo' => $items, 'discount_kobo' => $discount, 'delivery_kobo' => $delivery,
        'coupon_code' => $applied ? $couponCode : null, 'coupon_error' => $couponError,
        'fulfillment' => $hasPickup ? ($hasDelivery ? 'mixed' : 'pickup') : 'delivery',
    ];
}

function purchase_quote(array $lines, string $couponCode): array
{
    $purchase = purchase_adjustments($lines, active_promotions(), $couponCode);
    $net = $purchase['items_kobo'] - $purchase['discount_kobo'];
    if ($net < 1) throw new DomainException('The items in this bag cannot be paid for online. Please contact JOAM.');
    $service = payment_ceil_div($net * payment_fee_settings()['service_bps'], 10000);
    $quote = payment_quote_with_target($net + $purchase['delivery_kobo'], $service);
    $quote['base_kobo'] = $net;
    $quote['expected_net_kobo'] -= $purchase['delivery_kobo'];
    return $purchase + $quote;
}

function customer_update_coupon(string $page): never
{
    verify_csrf();
    if ($_POST['action'] === 'remove_coupon') {
        unset($_SESSION['coupon_code']);
        flash('notice', 'Coupon removed.');
    } else {
        $value = $_POST['coupon_code'] ?? '';
        $code = is_string($value) ? strtoupper(trim($value)) : '';
        $lines = cart_lines();
        if (!$lines || !preg_match('/\A[A-Z0-9][A-Z0-9_-]{1,31}\z/', $code)) {
            flash('notice', 'Enter a valid coupon code for the items in your bag.');
        } else {
            try {
                $purchase = purchase_adjustments($lines, active_promotions(), $code);
                if ($purchase['coupon_error']) throw new DomainException($purchase['coupon_error']);
                $_SESSION['coupon_code'] = $code;
                flash('notice', 'Coupon ' . $code . ' applied.');
            } catch (DomainException $error) {
                flash('notice', $error->getMessage());
            }
        }
    }
    redirect('index.php?page=' . $page);
}

function render_coupon_form(array $quote): void
{
    $code = current_coupon_code();
    ?>
    <form method="post" class="coupon-form">
        <?=csrf_input()?>
        <label for="coupon-code">Coupon code</label>
        <div class="coupon-controls">
            <input id="coupon-code" name="coupon_code" value="<?=h($code)?>" maxlength="32" autocomplete="off" autocapitalize="characters" spellcheck="false">
            <button class="button" name="action" value="apply_coupon">Apply</button>
        </div>
        <?php if ($quote['coupon_error']): ?><p class="coupon-error" role="alert"><?=h($quote['coupon_error'])?></p><?php endif; ?>
        <?php if ($code !== ''): ?><button class="text-link" name="action" value="remove_coupon">Remove coupon</button><?php endif; ?>
    </form>
    <?php
}

function render_purchase_totals(array $quote): void
{
    ?>
    <div class="payment-line"><span>Items subtotal</span><b><?=payment_money_kobo($quote['items_kobo'])?></b></div>
    <?php if ($quote['coupon_code'] !== null): ?>
        <div class="payment-line"><span>Coupon <?=h($quote['coupon_code'])?></span><b><?= $quote['discount_kobo'] > 0 ? '&minus;' . payment_money_kobo($quote['discount_kobo']) : 'Applied' ?></b></div>
    <?php endif; ?>
    <div class="payment-line"><span><?= $quote['fulfillment'] === 'pickup' ? 'Pickup' : 'Delivery' ?></span><b><?= $quote['delivery_kobo'] > 0 ? payment_money_kobo($quote['delivery_kobo']) : 'Free' ?></b></div>
    <div class="payment-line service"><span>Service charge</span><b><?=payment_money_kobo($quote['service_kobo'])?></b></div>
    <div class="payment-line service"><span>Payment processing</span><b><?=payment_money_kobo($quote['paystack_kobo'])?></b></div>
    <div class="payment-line total"><span>Total to pay</span><b><?=payment_money_kobo($quote['gross_kobo'])?></b></div>
    <?php if ($quote['fulfillment'] === 'mixed'): ?><p class="payment-note">Pickup-only items must be collected from JOAM. The other items will be delivered.</p><?php endif; ?>
    <?php
}
