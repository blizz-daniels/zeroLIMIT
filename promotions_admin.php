<?php
declare(strict_types=1);

function promotion_form_value(string $key): string
{
    $value = $_POST[$key] ?? '';
    if (!is_string($value)) throw new DomainException('Check the values entered and try again.');
    return trim($value);
}

function promotion_form_date(string $key): ?string
{
    $value = promotion_form_value($key);
    if ($value === '') return null;
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
    if (!$date || $date->format('Y-m-d') !== $value || (int)$date->format('Y') < 1000) {
        throw new DomainException('Enter a valid promotion date.');
    }
    return $value;
}

function admin_save_promotion(PDO $pdo): never
{
    $id = (int)promotion_form_value('id');
    $title = promotion_form_value('title');
    $message = promotion_form_value('message');
    $code = strtoupper(promotion_form_value('code'));
    $percent = promotion_form_value('discount_percent');
    $delivery = promotion_form_value('delivery_offer');
    $start = promotion_form_date('starts_on');
    $end = promotion_form_date('ends_on');

    if (!preg_match('/\A.{1,120}\z/us', $title) || !preg_match('/\A.{0,300}\z/us', $message)) {
        throw new DomainException('Enter a title up to 120 characters and a message up to 300 characters.');
    }
    if ($code !== '' && !preg_match('/\A[A-Z0-9][A-Z0-9_-]{1,31}\z/', $code)) {
        throw new DomainException('Use 2 to 32 letters, digits, hyphens or underscores for the coupon code.');
    }
    if (!preg_match('/\A\d{1,2}(?:\.\d{1,2})?\z/', $percent === '' ? '0' : $percent)) {
        throw new DomainException('Enter a discount from 0% to 99.99%.');
    }
    if (!in_array($delivery, ['none', 'code', 'automatic'], true)) throw new DomainException('Choose a valid free delivery option.');
    $discount = payment_percent_to_bps($percent);
    if (($discount > 0 || $delivery === 'code') && $code === '') {
        throw new DomainException('Enter a coupon code for the discount or coupon-only delivery offer.');
    }
    if ($start !== null && $end !== null && $start > $end) throw new DomainException('The end date must be on or after the start date.');
    if ($code !== '') {
        $existing = $pdo->prepare('SELECT id FROM promotions WHERE code=? AND id<>?');
        $existing->execute([$code, $id]);
        if ($existing->fetchColumn()) throw new DomainException('That coupon code is already in use.');
    }

    $values = [$code === '' ? null : $code, $title, $message, $discount, $delivery, $start, $end,
        isset($_POST['enabled']) ? 1 : 0, isset($_POST['announced']) ? 1 : 0];
    if ($id > 0) {
        $pdo->prepare('UPDATE promotions SET code=?,title=?,message=?,discount_bps=?,delivery_offer=?,starts_on=?,ends_on=?,enabled=?,announced=? WHERE id=?')
            ->execute([...$values, $id]);
    } else {
        $pdo->prepare('INSERT INTO promotions (code,title,message,discount_bps,delivery_offer,starts_on,ends_on,enabled,announced) VALUES (?,?,?,?,?,?,?,?,?)')
            ->execute($values);
        $id = (int)$pdo->lastInsertId();
    }
    flash('admin_notice', 'Promotion saved.');
    redirect(admin_url('promotions', ['edit' => $id]));
}

function admin_product_purchase_values(PDO $pdo): array
{
    $mode = promotion_form_value('delivery_mode') ?: 'free';
    $fee = promotion_form_value('delivery_fee');
    $coupon = promotion_form_value('coupon_choice') ?: 'all';
    if (!in_array($mode, ['free', 'paid', 'pickup'], true)) throw new DomainException('Choose a valid delivery option.');
    if ($mode === 'paid' && (!preg_match('/\A\d{1,8}(?:\.\d{1,2})?\z/', $fee) || payment_decimal_to_kobo($fee) < 1)) {
        throw new DomainException('Enter a delivery fee above zero for paid delivery.');
    }
    $couponId = null;
    if (!in_array($coupon, ['all', 'none'], true)) {
        $query = $pdo->prepare("SELECT id FROM promotions WHERE id=? AND code IS NOT NULL AND (discount_bps>0 OR delivery_offer='code')");
        $query->execute([ctype_digit($coupon) ? $coupon : null]);
        $couponId = $query->fetchColumn();
        if (!$couponId) throw new DomainException('Choose an available coupon.');
    }
    return [$mode, $mode === 'paid' ? $fee : '0.00', $coupon === 'none' ? 0 : 1, $couponId];
}

function admin_product_purchase_fields(PDO $pdo, int $productId): void
{
    $query = $pdo->prepare('SELECT * FROM product_purchase_options WHERE product_id=?');
    $query->execute([$productId]);
    $options = $query->fetch() ?: ['delivery_mode' => 'free', 'delivery_fee' => '0.00', 'coupons_enabled' => 1, 'coupon_id' => null];
    $coupons = $pdo->query("SELECT id,code,title FROM promotions WHERE code IS NOT NULL AND (discount_bps>0 OR delivery_offer='code') ORDER BY code")->fetchAll();
    $selectedCoupon = $options['coupons_enabled'] ? ($options['coupon_id'] ?? 'all') : 'none';
    ?>
    <div class="purchase-options">
        <h3>Delivery and coupons</h3>
        <div class="editor-grid">
            <label>Delivery
                <select name="delivery_mode">
                    <?php foreach (['free' => 'Free delivery', 'paid' => 'Paid delivery', 'pickup' => 'Delivery off (pickup only)'] as $value => $label): ?>
                        <option value="<?=h($value)?>" <?= $options['delivery_mode'] === $value ? 'selected' : '' ?>><?=h($label)?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Delivery fee per item <small>(paid delivery only)</small>
                <input type="number" name="delivery_fee" min="0" max="99999999.99" step="0.01" value="<?=h($options['delivery_fee'])?>">
            </label>
            <label>Eligible coupons
                <select name="coupon_choice">
                    <option value="all" <?= $selectedCoupon === 'all' ? 'selected' : '' ?>>Any active coupon</option>
                    <option value="none" <?= $selectedCoupon === 'none' ? 'selected' : '' ?>>No coupons</option>
                    <?php foreach ($coupons as $coupon): ?>
                        <option value="<?=(int)$coupon['id']?>" <?= (string)$selectedCoupon === (string)$coupon['id'] ? 'selected' : '' ?>><?=h($coupon['code'] . ' · ' . $coupon['title'])?></option>
                    <?php endforeach; ?>
                    <?php if (is_numeric($selectedCoupon) && !in_array((int)$selectedCoupon, array_map('intval', array_column($coupons, 'id')), true)): ?>
                        <option value="none" selected>Previously assigned coupon is unavailable</option>
                    <?php endif; ?>
                </select>
            </label>
        </div>
        <p>Storewide free delivery also covers products with paid delivery.</p>
    </div>
    <?php
}

function admin_promotions(): void
{
    $promotions = db()->query('SELECT * FROM promotions ORDER BY id DESC')->fetchAll();
    $id = (int)($_GET['edit'] ?? 0);
    $selected = array_column($promotions, null, 'id')[$id] ?? [
        'id' => 0, 'code' => null, 'title' => '', 'message' => '', 'discount_bps' => 0,
        'delivery_offer' => 'none', 'starts_on' => null, 'ends_on' => null, 'enabled' => 1, 'announced' => 1,
    ];
    $today = date('Y-m-d');
    ?>
    <section class="panel admin-promo-list">
        <div class="panel-heading"><h2>Promotions</h2><a class="admin-button" href="<?=admin_url('promotions')?>">New promotion</a></div>
        <div class="admin-table-wrap">
            <table>
                <thead><tr><th>Announcement</th><th>Coupon</th><th>Dates</th><th>Status</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($promotions as $promo):
                    $status = match (true) {
                        !(bool)$promo['enabled'] => 'Disabled',
                        $promo['starts_on'] !== null && $promo['starts_on'] > $today => 'Scheduled',
                        $promo['ends_on'] !== null && $promo['ends_on'] < $today => 'Ended',
                        default => $promo['announced'] ? 'Live' : 'Active, announcement hidden',
                    };
                    ?>
                    <tr>
                        <td><?=h($promo['title'])?></td><td><?=h($promo['code'] ?? '—')?></td>
                        <td><?=h(($promo['starts_on'] ?? 'Any start') . ' to ' . ($promo['ends_on'] ?? 'No end'))?></td>
                        <td><?=h($status)?></td><td><a href="<?=h(admin_url('promotions', ['edit' => $promo['id']]))?>">Edit</a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
    <form class="panel settings-form" method="post">
        <?=csrf_input()?>
        <input type="hidden" name="action" value="save_promotion">
        <input type="hidden" name="id" value="<?=(int)$selected['id']?>">
        <h2><?= $selected['id'] ? 'Edit promotion' : 'New promotion' ?></h2>
        <div class="editor-grid">
            <label>Title<input name="title" required maxlength="120" value="<?=h($selected['title'])?>"></label>
            <label>Coupon code <small>(optional)</small><input name="code" maxlength="32" value="<?=h($selected['code'])?>"></label>
            <label class="wide-field">Announcement <small>(optional)</small><textarea name="message" maxlength="300" rows="3"><?=h($selected['message'])?></textarea></label>
            <label>Percentage off items<input name="discount_percent" type="number" min="0" max="99.99" step="0.01" value="<?=h(promotion_percent((int)$selected['discount_bps']))?>"></label>
            <label>Free delivery
                <select name="delivery_offer">
                    <?php foreach (['none' => 'No delivery offer', 'code' => 'With coupon, on eligible items', 'automatic' => 'Automatically on all orders'] as $value => $label): ?>
                        <option value="<?=h($value)?>" <?= $selected['delivery_offer'] === $value ? 'selected' : '' ?>><?=h($label)?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>First day<input type="date" name="starts_on" value="<?=h($selected['starts_on'])?>"></label>
            <label>Last day<input type="date" name="ends_on" value="<?=h($selected['ends_on'])?>"></label>
        </div>
        <p>Dates include the full day in Nigeria time. Leave a date blank for an open start or end.</p>
        <div class="check-row">
            <label><input type="checkbox" name="enabled" <?= $selected['enabled'] ? 'checked' : '' ?>> Enable promotion</label>
            <label><input type="checkbox" name="announced" <?= $selected['announced'] ? 'checked' : '' ?>> Show on the storefront</label>
        </div>
        <button class="admin-button">Save promotion</button>
    </form>
    <?php
}
