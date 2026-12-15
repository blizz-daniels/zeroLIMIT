<?php
declare(strict_types=1);

function confirmation_page(): void
{
    header('X-Robots-Tag: noindex, nofollow');
    $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
    $order = null;
    if ($id && (!empty($_SESSION['confirmed_orders'][$id]) || admin_signed_in())) {
        $query = db()->prepare("SELECT o.*, c.full_name, c.phone, c.email, pt.paid_at, d.coupon_code, d.coupon_discount, d.fulfillment, d.pickup_items
            FROM orders o JOIN customers c ON c.id=o.customer_id
            LEFT JOIN payment_transactions pt ON pt.order_id=o.id AND pt.reference_code=o.paystack_reference
            LEFT JOIN order_purchase_details d ON d.order_id=o.id
            WHERE o.id=? AND o.payment_status IN ('paid','paid_review')");
        $query->execute([$id]);
        $order = $query->fetch();
    }
    if (!$order) {
        http_response_code(404);
        render_header('Receipt unavailable');
        echo '<section class="empty-state"><p>This receipt is unavailable in this browser. Contact JOAM for help.</p></section>';
        render_footer();
        return;
    }
    $items = db()->prepare('SELECT * FROM order_items WHERE order_id=? ORDER BY id');
    $items->execute([$id]);
    $fulfillment = $order['fulfillment'] ?? 'delivery';
    $pickupItems = json_decode($order['pickup_items'] ?? '[]', true);
    $store = setting('store_name', 'JOAM Collection');
    $address = setting('store_address');
    $contact = setting('contact_email');

    render_header('Payment receipt'); ?>
    <section class="receipt-page">
        <div class="receipt-intro">
            <p class="eyebrow">Order received</p>
            <h1>Payment <i>received.</i></h1>
            <p><?= $order['payment_status'] === 'paid_review'
                ? 'We received your payment and are checking item availability. We’ll contact you with next steps.'
                : 'Thank you for shopping with JOAM. We’ll contact you to confirm the details of your order.' ?></p>
        </div>
        <article class="order-receipt" aria-labelledby="receipt-title">
            <header class="receipt-header">
                <div class="receipt-brand">
                    <img src="assets/joam-logo.jpeg" alt="" width="52" height="52">
                    <div><p class="eyebrow"><?=h($store)?></p><h2 id="receipt-title">Payment receipt</h2></div>
                </div>
                <span class="receipt-paid">Paid</span>
            </header>
            <dl class="receipt-meta">
                <div><dt>Order number</dt><dd><?=h($order['order_number'])?></dd></div>
                <div><dt>Payment date</dt><dd><?=h(date('F j, Y', strtotime($order['paid_at'] ?? $order['created_at'])))?></dd></div>
                <div><dt>Customer</dt><dd><?=h($order['full_name'])?></dd></div>
                <?php if ($order['paystack_reference']): ?>
                    <div><dt>Paystack reference</dt><dd><?=h($order['paystack_reference'])?></dd></div>
                <?php endif; ?>
            </dl>
            <table class="receipt-items">
                <thead><tr><th scope="col">Item</th><th scope="col">Qty</th><th scope="col">Unit price</th><th scope="col">Amount</th></tr></thead>
                <tbody>
                <?php foreach ($items as $item): ?>
                    <tr>
                        <th scope="row"><?=h($item['product_name'])?>
                            <?php $options = array_filter([$item['selected_size'], $item['selected_color']]); ?>
                            <?php if ($options): ?><small><?=h(implode(' · ', $options))?></small><?php endif; ?>
                            <?php if (in_array((int)$item['id'], $pickupItems, true)): ?><small>Pickup only</small><?php endif; ?>
                        </th>
                        <td><?=(int)$item['quantity']?></td>
                        <td><?=money((float)$item['unit_price'])?></td>
                        <td><?=money((float)$item['subtotal'])?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <dl class="receipt-totals">
                <div><dt>Items subtotal</dt><dd><?=money((float)$order['subtotal'])?></dd></div>
                <?php if ($order['coupon_code'] !== null): ?>
                    <div><dt>Coupon <?=h($order['coupon_code'])?></dt><dd><?= (float)$order['coupon_discount'] > 0 ? '&minus;' . money((float)$order['coupon_discount']) : 'Applied' ?></dd></div>
                <?php endif; ?>
                <div><dt><?= $fulfillment === 'pickup' ? 'Pickup' : 'Delivery' ?></dt><dd><?= (float)$order['delivery_fee'] > 0 ? money((float)$order['delivery_fee']) : 'Free' ?></dd></div>
                <div><dt>Service charge</dt><dd><?=money((float)$order['service_charge'])?></dd></div>
                <div><dt>Payment processing</dt><dd><?=money((float)$order['paystack_fee'])?></dd></div>
                <div class="receipt-total"><dt>Total paid</dt><dd><?=money((float)$order['total'])?></dd></div>
            </dl>
            <div class="receipt-addresses">
                <?php if ($fulfillment !== 'pickup'): ?>
                    <section><h3>Delivery to</h3><p><?=h($order['full_name'])?><br><?=nl2br(h($order['address']))?><br><?=h($order['city'])?>, <?=h($order['state'])?></p></section>
                <?php endif; ?>
                <?php if ($fulfillment !== 'delivery'): ?>
                    <section><h3>Pickup from JOAM</h3><p><?=h($address)?></p></section>
                <?php endif; ?>
                <?php if ($contact !== ''): ?>
                    <section><h3>Order support</h3><p><a href="mailto:<?=h($contact)?>"><?=h($contact)?></a></p></section>
                <?php endif; ?>
            </div>
        </article>
        <div class="receipt-actions">
            <button class="button" type="button" onclick="window.print()">Print or save as PDF</button>
            <a class="text-link" href="index.php?page=shop">Continue shopping <span aria-hidden="true">&rarr;</span></a>
        </div>
    </section>
    <?php render_footer();
}
