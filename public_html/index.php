<?php
declare(strict_types=1);

require_once __DIR__ . '/app/config/env.php';
require_once __DIR__ . '/app/config/database.php';
require_once __DIR__ . '/app/config/security.php';
require_once __DIR__ . '/app/middleware/csrf.php';
require_once __DIR__ . '/app/middleware/auth.php';
require_once __DIR__ . '/app/middleware/rate_limit.php';
require_once __DIR__ . '/app/models/Product.php';
require_once __DIR__ . '/app/models/Cart.php';
require_once __DIR__ . '/app/models/Order.php';
require_once __DIR__ . '/app/services/PaystackService.php';

init_secure_session();
send_security_headers();

$uriPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$route = rtrim($uriPath, '/') ?: '/';

// Static asset & /api/*.php passthrough when running under php -S locally
if (preg_match('/^\/assets\//', $route) && is_file(__DIR__ . $route)) {
    return false;
}
if (preg_match('#^/api/.+\.php$#', $route) && is_file(__DIR__ . $route)) {
    require __DIR__ . $route;
    exit;
}

// Primary page is Shop (/ and /shop both render Shop)
if ($route === '/' || $route === '/shop') {
    $pageTitle = 'Shop All — WanaAsili | Scented KE';
    $transparentHeader = false;
    require __DIR__ . '/app/views/pages/shop.php';
    exit;
}

if ($route === '/home') {
    $pageTitle = 'WanaAsili | Scented KE — Pure Kenyan Fragrances';
    $transparentHeader = true;
    require __DIR__ . '/app/views/pages/home.php';
    exit;
}

if (preg_match('#^/product/([a-z0-9-]+)$#', $route, $m)) {
    $slug = $m[1];
    $transparentHeader = false;
    require __DIR__ . '/app/views/pages/product.php';
    exit;
}

if ($route === '/cart') {
    $pageTitle = 'Your Bag — WanaAsili';
    $transparentHeader = false;
    require __DIR__ . '/app/views/pages/cart.php';
    exit;
}

if ($route === '/checkout') {
    $pageTitle = 'Checkout — WanaAsili';
    $transparentHeader = false;
    require __DIR__ . '/app/views/pages/checkout.php';
    exit;
}

if ($route === '/login') {
    $pageTitle = 'Sign In — WanaAsili';
    $transparentHeader = false;
    require __DIR__ . '/app/views/pages/login.php';
    exit;
}

if ($route === '/register') {
    $pageTitle = 'Create Account — WanaAsili';
    $transparentHeader = false;
    require __DIR__ . '/app/views/pages/register.php';
    exit;
}

if ($route === '/logout') {
    logout_user();
    redirect_to('/shop');
}

if ($route === '/account') {
    $pageTitle = 'My Account — WanaAsili';
    $transparentHeader = false;
    require __DIR__ . '/app/views/pages/account.php';
    exit;
}

if ($route === '/wasiliadmin') {
    $pageTitle = 'Admin Workspace — WanaAsili';
    require __DIR__ . '/app/views/pages/wasiliadmin.php';
    exit;
}

if ($route === '/contact') {
    $pageTitle = 'Contact — WanaAsili';
    $transparentHeader = false;
    require __DIR__ . '/app/views/pages/contact.php';
    exit;
}

if (preg_match('#^/legal/(privacy|terms|security|returns)$#', $route, $m)) {
    $legalSlug = $m[1];
    $transparentHeader = false;
    require __DIR__ . '/app/views/pages/legal.php';
    exit;
}

http_response_code(404);
$pageTitle = '404 — WanaAsili';
$transparentHeader = false;
require __DIR__ . '/app/views/layouts/header.php';
echo '<main class="page-main container" style="padding-block:96px;"><h1 class="h2-editorial">Page not found</h1><p style="color:var(--ink-muted);margin:16px 0 24px;">The fragrance page you requested does not exist.</p><a class="btn-primary" href="/shop">Return to Shop</a></main>';
require __DIR__ . '/app/views/layouts/footer.php';
