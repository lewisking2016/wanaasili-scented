<?php
declare(strict_types=1);
require_once __DIR__ . '/../../app/config/env.php';
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/config/security.php';
require_once __DIR__ . '/../../app/middleware/auth.php';

init_secure_session();
$admin = require_admin();
audit_log((int) $admin['id'], 'ADMIN_EXPORT_SUBSCRIBERS', 'newsletter', 'csv');

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="wanaasili-club-subscribers.csv"');

$out = fopen('php://output', 'w');
fputcsv($out, ['Email', 'Joined At']);

try {
    $rows = db()->query('SELECT email, created_at FROM newsletter_subscribers ORDER BY created_at DESC')->fetchAll();
    foreach ($rows as $r) {
        $email = (string) $r['email'];
        // Prevent CSV formula injection (claude-red-audit)
        if ($email !== '' && preg_match('/^[=+\-@\t\r]/', $email)) {
            $email = "'" . $email;
        }
        fputcsv($out, [$email, (string) $r['created_at']]);
    }
} catch (Throwable $ignored) {
}
fclose($out);
exit;
