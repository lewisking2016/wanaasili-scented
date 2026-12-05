<?php
declare(strict_types=1);
require_once __DIR__ . '/../../app/config/env.php';
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/config/security.php';
require_once __DIR__ . '/../../app/middleware/auth.php';
require_once __DIR__ . '/../../app/models/Cart.php';

init_secure_session();
$user = current_user();
if (!$user) {
    json_response(['ok' => true, 'items' => []]);
}
try {
    json_response(['ok' => true, 'items' => CartModel::getForUser((int) $user['id'])]);
} catch (Throwable $e) {
    json_response(['ok' => false, 'error' => 'Unable to load cart.'], 500);
}
