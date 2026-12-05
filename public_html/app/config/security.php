<?php
declare(strict_types=1);

function init_secure_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'domain'   => '',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_name('WA_SID');
    session_start();
}

function send_security_headers(): void
{
    if (headers_sent()) {
        return;
    }
    header('X-Frame-Options: DENY');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
}

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function active_currency(): string
{
    $cur = $_COOKIE['wa_currency'] ?? $_SESSION['wa_currency'] ?? 'KES';
    return in_array($cur, ['KES', 'USD'], true) ? $cur : 'KES';
}

function set_active_currency(string $cur): string
{
    $valid = in_array(strtoupper($cur), ['KES', 'USD'], true) ? strtoupper($cur) : 'KES';
    $_SESSION['wa_currency'] = $valid;
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    setcookie('wa_currency', $valid, [
        'expires'  => time() + 86400 * 90,
        'path'     => '/',
        'secure'   => $isHttps,
        'httponly' => false,
        'samesite' => 'Lax',
    ]);
    return $valid;
}

function format_price(int $priceKes, int $priceUsdCents, ?string $currency = null): string
{
    $cur = $currency ?? active_currency();
    if ($cur === 'USD') {
        $dollars = $priceUsdCents / 100;
        return '$' . ($priceUsdCents % 100 === 0 ? number_format($dollars, 0) : number_format($dollars, 2));
    }
    return 'KES ' . number_format($priceKes);
}

function json_response(array $payload, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

function redirect_to(string $path): never
{
    // Prevent open redirects: only allow relative internal paths
    if (!str_starts_with($path, '/') || str_starts_with($path, '//')) {
        $path = '/shop';
    }
    header('Location: ' . $path, true, 302);
    exit;
}

function client_ip(): string
{
    return substr((string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'), 0, 45);
}

function audit_log(?int $actorId, string $action, ?string $targetType = null, ?string $targetId = null, array $meta = []): void
{
    try {
        $stmt = db()->prepare(
            'INSERT INTO audit_logs (actor_id, action, target_type, target_id, ip_address, metadata_json) VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $actorId,
            $action,
            $targetType,
            $targetId,
            client_ip(),
            $meta ? json_encode($meta, JSON_UNESCAPED_UNICODE) : null,
        ]);
    } catch (Throwable $ignored) {
        // Never break user flow if audit logging fails in local preview
    }
}

function default_product_svg(?string $category = null): string
{
    return match ($category) {
        'PERFUME'         => '/assets/images/products/default-perfume.svg',
        'FRAGRANCE_SPRAY' => '/assets/images/products/default-spray.svg',
        'BODY_MIST'       => '/assets/images/products/default-mist.svg',
        'BODY_CREAM'      => '/assets/images/products/default-cream.svg',
        'ATOMIZER'        => '/assets/images/products/default-atomizer.svg',
        'DISCOVERY_SET'   => '/assets/images/products/default-discovery.svg',
        default           => '/assets/images/products/default-bottle.svg',
    };
}

function product_image_url(?string $url, ?string $category = null): string
{
    $clean = trim((string) $url);
    return $clean !== '' ? $clean : default_product_svg($category);
}
