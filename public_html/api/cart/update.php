<?php
declare(strict_types=1);
require_once __DIR__ . '/../../app/config/env.php';
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/config/security.php';
require_once __DIR__ . '/../../app/middleware/csrf.php';
require_once __DIR__ . '/../../app/middleware/auth.php';
require_once __DIR__ . '/../../app/models/Cart.php';

init_secure_session();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'error' => 'Method not allowed'], 405);
}
$user = require_auth('/cart');
require_csrf();

$body = json_decode((string) file_get_contents('php://input'), true) ?: [];
$variantId = (int) ($body['variant_id'] ?? 0);
$qty = (int) ($body['quantity'] ?? 0);
if ($variantId <= 0 || $qty < 0 || $qty > 20) {
    json_response(['ok' => false, 'error' => 'Invalid item or quantity.'], 400);
}

try {
    CartModel::updateItem((int) $user['id'], $variantId, $qty);
    json_response(['ok' => true]);
} catch (Throwable $e) {
    json_response(['ok' => false, 'error' => 'Could not update cart.'], 500);
}
