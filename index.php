<?php
declare(strict_types=1);

// Root bootstrap for cPanel domains pointing to the repository root
$uriPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$route = rtrim($uriPath, '/') ?: '/';

if ($route === '/install_db.php' && is_file(__DIR__ . '/public_html/install_db.php')) {
    require __DIR__ . '/public_html/install_db.php';
    exit;
}

if (preg_match('#^/(assets/.+|favicon\.ico)$#', $route, $m) && is_file(__DIR__ . '/public_html/' . $m[1])) {
    return false;
}

require __DIR__ . '/public_html/index.php';
