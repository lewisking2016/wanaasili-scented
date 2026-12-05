<?php
declare(strict_types=1);
require_once __DIR__ . '/../../app/config/env.php';
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/config/security.php';
require_once __DIR__ . '/../../app/middleware/csrf.php';
require_once __DIR__ . '/../../app/middleware/rate_limit.php';

init_secure_session();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'error' => 'Method not allowed'], 405);
}
require_csrf();
if (!check_rate_limit('newsletter', 5, 600)) {
    json_response(['ok' => false, 'error' => 'Too many requests. Please try again later.'], 429);
}

$body = json_decode((string) file_get_contents('php://input'), true) ?: [];
$email = filter_var(trim((string) ($body['email'] ?? '')), FILTER_VALIDATE_EMAIL);
if (!$email) {
    json_response(['ok' => false, 'error' => 'Please enter a valid email address.'], 400);
}

try {
    $stmt = db()->prepare('INSERT IGNORE INTO newsletter_subscribers (email) VALUES (?)');
    $stmt->execute([$email]);
} catch (Throwable $ignored) {
}

json_response(['ok' => true, 'message' => 'Welcome to WanaAsili Club.']);
