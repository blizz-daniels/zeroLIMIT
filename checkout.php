<?php
declare(strict_types=1);

function render_paystack_checkout(): void {
    $lines = cart_lines();
    if (!$lines) {
        flash('notice', 'Your bag is empty.');
        redirect('index.php?page=shop');
    }
    $pending = payment_resume_order();
    $quote = $pending ? payment_saved_quote($pending) : null;
    $problem = null;
    if (!$quote) {
        $pending = null;
        try {
            $quote = payment_cart_quote($lines);
            if (!payment_checkout_enabled()) $problem = 'Payments are temporarily unavailable. Please contact JOAM for help.';
        } catch (DomainException $error) {
            $problem = $error->getMessage();
        }
    }
    render_header('Secure checkout'); ?>
    <section class="checkout-header">
        <a href="index.php?page=cart">&larr; Back to bag</a>
        <h1>Secure <i>checkout.</i></h1>
        <p>Review your order before continuing to Paystack.</p>
    </section>
    <section class="checkout-layout purchase-checkout">
        <aside class="order-summary checkout-summary">
            <h2>Order summary</h2>
            <?php if (!$pending): ?>
                <?php foreach ($lines as $line): ?>
                    <div class="summary-product">
                        <img src="<?=h($line['image'])?>" alt="">
                        <span><?=h($line['name'])?><small>&times; <?=$line['quantity']?><?= $line['delivery_mode'] === 'pickup' ? ' · Pickup only' : '' ?></small></span>
                        <b><?=payment_money_kobo(payment_decimal_to_kobo($line['discount_price'] ?? $line['price']) * (int)$line['quantity'])?></b>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
            <?php if ($quote): ?>
                <?php if (!$pending) render_coupon_form($quote); ?>
                <?php render_purchase_totals($quote); ?>
            <?php endif; ?>
        </aside>
        <form method="post" class="checkout-form">
            <?php if ($pending): ?>
                <p>Your payment is ready to resume.</p>
                <a class="button wide" href="pay.php?order=<?=$pending?>">Resume payment &rarr;</a>
            <?php elseif ($problem): ?>
                <div class="payment-alert" role="alert"><?=h($problem)?></div>
                <a class="button wide" href="index.php?page=cart">Back to bag</a>
            <?php else: ?>
                <?=csrf_input()?>
                <input type="hidden" name="action" value="place_order">
                <input type="hidden" name="payment_review" value="<?=h(payment_review_key($quote))?>">
                <h2>Customer information</h2>
                <div class="form-grid">
                    <label>Full name<input required maxlength="150" name="full_name" autocomplete="name"></label>
                    <label>Phone number<input required maxlength="50" name="phone" autocomplete="tel" type="tel"></label>
                    <label class="full">Email address<input required maxlength="150" name="email" autocomplete="email" type="email"></label>
                </div>
                <?php if ($quote['fulfillment'] !== 'pickup'): ?>
                    <h2>Delivery information</h2>
                    <div class="form-grid">
                        <label>State<input required maxlength="100" name="state" autocomplete="address-level1"></label>
                        <label>City / Town<input required maxlength="100" name="city" autocomplete="address-level2"></label>
                        <label class="full">Full delivery address<textarea required maxlength="5000" name="address" autocomplete="street-address" rows="3"></textarea></label>
                        <label class="full">Landmark or delivery instructions <small>(optional)</small><input maxlength="255" name="landmark"></label>
                    </div>
                <?php endif; ?>
                <?php if ($quote['fulfillment'] !== 'delivery'): ?>
                    <h2>Pickup from JOAM</h2><p><?=h(setting('store_address'))?></p>
                <?php endif; ?>
                <?php if ($quote['coupon_error']): ?>
                    <p class="payment-alert">Remove or replace the coupon to continue.</p>
                <?php else: ?>
                    <button class="button wide">Continue to Paystack <span>&rarr;</span></button>
                <?php endif; ?>
            <?php endif; ?>
            <p class="payment-note">Enter your card or bank details on Paystack’s secure payment page.</p>
        </form>
    </section>
    <?php render_footer();
}
