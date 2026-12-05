<?php
declare(strict_types=1);

function current_user(): ?array
{
    if (empty($_SESSION['user_id'])) {
        return null;
    }
    return [
        'id'        => (int) $_SESSION['user_id'],
        'email'     => (string) ($_SESSION['user_email'] ?? ''),
        'full_name' => (string) ($_SESSION['user_name'] ?? ''),
        'role'      => (string) ($_SESSION['user_role'] ?? 'CUSTOMER'),
    ];
}

function login_user(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user_id']    = (int) $user['id'];
    $_SESSION['user_email'] = (string) $user['email'];
    $_SESSION['user_name']  = (string) $user['full_name'];
    $_SESSION['user_role']  = (string) $user['role'];
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
}

function require_auth(?string $next = null): array
{
    $user = current_user();
    if ($user !== null) {
        return $user;
    }
    if (str_starts_with($_SERVER['REQUEST_URI'] ?? '', '/api/')) {
        json_response(['ok' => false, 'error' => 'Authentication required.', 'redirect' => '/login'], 401);
    }
    $target = $next ?? ($_SERVER['REQUEST_URI'] ?? '/cart');
    redirect_to('/login?next=' . urlencode($target));
}

function require_admin(): array
{
    $user = require_auth('/wasiliadmin');
    if ($user['role'] !== 'ADMIN') {
        if (str_starts_with($_SERVER['REQUEST_URI'] ?? '', '/api/')) {
            json_response(['ok' => false, 'error' => 'Forbidden.'], 403);
        }
        http_response_code(403);
        exit('403 Forbidden — Admin access required.');
    }
    return $user;
}
