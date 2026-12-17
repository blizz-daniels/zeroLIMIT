<?php
declare(strict_types=1);

require_once __DIR__ . '/promotions.php';

ini_set('display_errors', '0');
ini_set('log_errors', '1');
ini_set('zend.exception_ignore_args', '1');
date_default_timezone_set('Africa/Lagos');

set_exception_handler(static function (Throwable $error): void {
    error_log('JOAM: ' . $error);
    http_response_code($error instanceof StoreUnavailable ? 503 : 500);
    header('Content-Type: text/plain; charset=utf-8');
    exit('JOAM Collection is temporarily unavailable. Please try again shortly.');
});

final class StoreUnavailable extends RuntimeException {}

function app_setting(string $key): mixed {
    static $settings;
    $settings ??= (is_file(APP_PRIVATE . '/settings.local.php') ? require APP_PRIVATE . '/settings.local.php' : []) + [
        'base_url' => '', 'db_host' => 'localhost', 'db_port' => 3306, 'db_name' => '',
        'db_user' => '', 'db_password' => '', 'setup_token' => '',
        'paystack_mode' => 'test', 'paystack_webhook_secret' => '',
    ];
    return $settings[$key];
}

function request_is_https(): bool {
    return in_array(strtolower($_SERVER['HTTPS'] ?? ''), ['on', '1'], true) || (int)($_SERVER['SERVER_PORT'] ?? 0) === 443;
}

if (PHP_SAPI !== 'cli') {
    header_remove('X-Powered-By');
    header('Cache-Control: no-store');
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: strict-origin-when-cross-origin');

    if (APP_PRIVATE !== APP_ROOT || app_setting('base_url') !== '') {
        $origin = rtrim((string)app_setting('base_url'), '/');
        if (!filter_var($origin, FILTER_VALIDATE_URL) || !preg_match('~\Ahttps://([a-z0-9.-]+)\z~i', $origin, $host)) {
            throw new StoreUnavailable('Set base_url to the HTTPS origin in the private configuration.');
        }
        if (!request_is_https() || strcasecmp($_SERVER['HTTP_HOST'] ?? '', $host[1]) !== 0) {
            if (!in_array($_SERVER['REQUEST_METHOD'], ['GET', 'HEAD'], true)) {
                http_response_code(400);
                exit('Use the store’s configured HTTPS address.');
            }
            $path = $_SERVER['REQUEST_URI'] ?? '/';
            if (!str_starts_with($path, '/') || preg_match('/[\x00-\x20\x7f]/', $path)) $path = '/';
            header('Location: ' . $origin . $path, true, 302);
            exit;
        }
        header('Strict-Transport-Security: max-age=31536000');
    }

    if (!defined('JOAM_STATELESS')) {
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        session_name('joam_session');
        session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'secure' => request_is_https()]);
        if (!session_start()) throw new StoreUnavailable('Unable to start the session.');
    }
}

function db(): PDO {
    static $pdo;
    if ($pdo instanceof PDO) return $pdo;
    if (app_setting('db_name') === '' || app_setting('db_user') === '') {
        throw new StoreUnavailable('Database configuration is missing.');
    }
    try {
        $connection = new PDO(sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
            app_setting('db_host'), app_setting('db_port'), app_setting('db_name')),
            app_setting('db_user'), app_setting('db_password'), [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::MYSQL_ATTR_MULTI_STATEMENTS => false,
            ]);
        if (!defined('JOAM_INSTALLING') && !$connection->query("SELECT 1 FROM settings WHERE setting_key='joam_schema_version' AND setting_value='1'")->fetchColumn()) {
            throw new StoreUnavailable('Run JOAM setup before serving requests.');
        }
    } catch (PDOException $error) {
        throw new StoreUnavailable('Database connection or schema check failed.', 0, $error);
    }
    return $pdo = $connection;
}

function h(?string $value): string { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
function frontend_asset(string $file): string {
    $version = filemtime(APP_ROOT . '/assets/' . $file);
    return 'assets/' . $file . '?v=' . $version;
}

function currency_symbol(): string { return html_entity_decode(setting('currency', '₦'), ENT_QUOTES, 'UTF-8'); }
function money(float $amount): string { return h(currency_symbol()) . number_format($amount, 2); }
function csrf_token(): string { return $_SESSION['csrf'] ??= bin2hex(random_bytes(32)); }
function csrf_input(): string { return '<input type="hidden" name="csrf" value="' . h(csrf_token()) . '">'; }
function verify_csrf(): void {
    $expected = $_SESSION['csrf'] ?? null;
    $submitted = $_POST['csrf'] ?? null;
    if (!is_string($expected) || !is_string($submitted) || !hash_equals($expected, $submitted)) {
        http_response_code(403);
        exit('Your form expired. Please return and try again.');
    }
}
function flash(string $key, ?string $message = null): ?string { if ($message !== null) { $_SESSION['flash'][$key] = $message; return null; } $out = $_SESSION['flash'][$key] ?? null; unset($_SESSION['flash'][$key]); return $out; }
function redirect(string $url): never { header('Location: ' . $url); exit; }
function site_settings(): array { static $settings = null; if ($settings !== null) return $settings; $rows = db()->query('SELECT setting_key,setting_value FROM settings')->fetchAll(); $settings = array_column($rows, 'setting_value', 'setting_key'); return $settings; }
function setting(string $key, string $fallback = ''): string { return site_settings()[$key] ?? $fallback; }
function cart_count(): int { return array_sum(array_column($_SESSION['cart'] ?? [], 'quantity')); }
function cart(): array { return $_SESSION['cart'] ?? []; }
function product_price(array $product): float { return $product['discount_price'] !== null ? (float)$product['discount_price'] : (float)$product['price']; }
function cart_lines(): array {
    $cart = cart(); if (!$cart) return [];
    $ids = array_values(array_unique(array_map(fn($row) => (int)$row['product_id'], $cart)));
    $marks = implode(',', array_fill(0, count($ids), '?'));
    $stmt = db()->prepare("SELECT p.*,c.name category,po.delivery_mode,po.delivery_fee,po.coupons_enabled,po.coupon_id
        FROM products p JOIN categories c ON c.id=p.category_id
        LEFT JOIN product_purchase_options po ON po.product_id=p.id WHERE p.id IN ($marks)");
    $stmt->execute($ids);
    $products = []; foreach ($stmt->fetchAll() as $p) $products[$p['id']] = $p;
    $lines = []; foreach ($cart as $key => $row) if (isset($products[$row['product_id']])) { $p = $products[$row['product_id']]; $p['cart_key']=$key; $p['selected_size']=$row['size']; $p['selected_color']=$row['color']; $p['quantity']=(int)$row['quantity']; $p['unit_price']=product_price($p); $p['line_total']=$p['unit_price']*$p['quantity']; $lines[]=$p; }
    return $lines;
}
function cart_total(): float { return array_sum(array_column(cart_lines(), 'line_total')); }
function order_status_class(string $status): string { return strtolower(str_replace(' ', '-', $status)); }
function admin_signed_in(): bool {
    if (empty($_SESSION['admin_id']) || time() - ($_SESSION['admin_activity'] ?? 0) >= 3600) {
        unset($_SESSION['admin_id'], $_SESSION['admin_name'], $_SESSION['admin_activity']);
        return false;
    }
    $_SESSION['admin_activity'] = time();
    return true;
}
function admin_required(): void { if (!admin_signed_in()) redirect('admin.php'); }
function render_header(string $title = ''): void { $notice = flash('notice'); $store = setting('store_name', 'JOAM'); ?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="theme-color" content="#12101c"><title><?=h($title ? "$title | $store" : $store)?></title><link rel="icon" type="image/jpeg" href="assets/joam-logo.jpeg"><link rel="stylesheet" href="<?=h(frontend_asset('fonts.css'))?>"><link rel="stylesheet" href="<?=h(frontend_asset('style.css'))?>"><?php if (($_GET['page'] ?? 'home') === 'home'): ?><link rel="stylesheet" href="<?=h(frontend_asset('joam-refresh/joam-refresh.css'))?>"><?php endif; ?></head><body><div class="announcement">A signature for every entrance <span>&middot;</span> The JOAM royal edit</div><header class="site-header"><a class="wordmark" href="index.php"><img class="brand-crest" src="assets/joam-logo.jpeg" alt=""><span>JOAM<small>collection</small></span></a><button type="button" class="menu-toggle" aria-label="Menu" aria-controls="main-nav" aria-expanded="false">&#9776;</button><nav id="main-nav" class="main-nav" aria-label="Main navigation"><a href="index.php">Home</a><a href="index.php?page=shop">Collection</a><a href="index.php?page=shop&category=Shirts">Shirts</a><a href="index.php?page=shop&category=Trousers">Trousers</a><a href="index.php?page=shop&category=Casuals">Casuals</a><a href="index.php?page=shop&category=Native">Native</a><a href="index.php?page=size-guide">Size guide</a><a href="index.php?page=contact">Contact</a></nav><a class="cart-link" href="index.php?page=cart" aria-label="Shopping cart">Bag <b><?=cart_count()?></b></a></header><?php if ($notice): ?><div class="toast"><?=h($notice)?></div><?php endif; ?><main>
<?php render_promotion_announcements(); }
function render_footer(): void { ?>
</main><footer class="site-footer"><section><a class="wordmark" href="index.php"><img class="brand-crest" src="assets/joam-logo.jpeg" alt=""><span>JOAM<small>collection</small></span></a><p>Heritage forms, modern confidence. Made for every entrance.</p><div class="socials">Instagram &middot; TikTok &middot; Pinterest</div></section><section><h4>Shop</h4><a href="index.php?page=shop&category=Shirts">Shirts</a><a href="index.php?page=shop&category=Trousers">Trousers</a><a href="index.php?page=shop&category=Casuals">Casuals</a><a href="index.php?page=shop&category=Native">Native</a></section><section><h4>Customer care</h4><a href="index.php?page=size-guide">Size guide</a><a href="index.php?page=contact">Contact us</a><a href="index.php?page=about">Delivery information</a><a href="index.php?page=about">Returns &amp; exchanges</a></section><small class="copyright">&copy; <?=date('Y')?> JOAM Collection. Heritage forms, modern confidence. <a href="admin.php">Admin</a></small></footer><script src="<?=h(frontend_asset('app.js'))?>"></script></body></html>
<?php }
