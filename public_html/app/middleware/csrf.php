<?php
declare(strict_types=1);

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(?string $token = null): bool
{
    $sessionToken = $_SESSION['csrf_token'] ?? '';
    $provided = $token ?? ($_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if ($sessionToken === '' || !is_string($provided) || $provided === '') {
        return false;
    }
    return hash_equals($sessionToken, $provided);
}

function require_csrf(): void
{
    if (!verify_csrf()) {
        if (str_starts_with($_SERVER['REQUEST_URI'] ?? '', '/api/')) {
            json_response(['ok' => false, 'error' => 'Invalid or expired security token.'], 403);
        }
        http_response_code(403);
        exit('Invalid or expired security token. Please refresh and try again.');
    }
}
