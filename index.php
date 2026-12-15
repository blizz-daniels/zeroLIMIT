<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

$route = $_GET['page'] ?? 'home';
$action = $_POST['action'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($route, ['cart', 'checkout'], true)
    && in_array($action, ['apply_coupon', 'remove_coupon'], true)) {
    require_once APP_PRIVATE . '/payments.php';
    customer_update_coupon($route);
}

if ($route === 'confirmation') {
    require_once APP_PRIVATE . '/payments.php';
    require_once APP_PRIVATE . '/receipt.php';
    confirmation_page();
    exit;
}

if ($route === 'checkout' || ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'place_order')) {
    require_once APP_PRIVATE . '/payments.php';
    require_once APP_PRIVATE . '/payments_flow.php';
    require_once APP_PRIVATE . '/checkout.php';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') payment_create_order_from_checkout();
    render_paystack_checkout();
    exit;
}

if ($route === 'cart') {
    require_once APP_PRIVATE . '/payments.php';
    require_once APP_PRIVATE . '/cart.php';
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'update_cart') customer_cart_update();
    customer_cart_page();
    exit;
}

ob_start();
require APP_PRIVATE . '/index.legacy.php';
$html = ob_get_clean();
echo str_replace('</body>', '<script src="' . h(frontend_asset('payment-pricing.js')) . '"></script></body>', $html);
