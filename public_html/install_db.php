<?php
declare(strict_types=1);

/**
 * WanaAsili (Scented KE) — One-Time PHP MySQL Installer
 * Use when phpMyAdmin is unavailable on cPanel.
 *
 * Run via CLI:  php install_db.php
 * Or browser:   https://yourdomain.com/install_db.php?key=WanaAsiliSetup2026
 *
 * SECURITY: Delete this file immediately after installation completes!
 */

require_once __DIR__ . '/app/config/env.php';
require_once __DIR__ . '/app/config/database.php';

$isCli = (PHP_SAPI === 'cli');
$setupKey = 'WanaAsiliSetup2026';

if (!$isCli) {
    header('Content-Type: text/plain; charset=utf-8');
    $provided = (string) ($_GET['key'] ?? '');
    if (!hash_equals($setupKey, $provided)) {
        http_response_code(403);
        exit("403 Forbidden. Append ?key=$setupKey to run installer.\n");
    }
}

$lockFile = __DIR__ . '/.db_installed.lock';
if (is_file($lockFile)) {
    exit("Database is already installed (.db_installed.lock exists). Delete install_db.php for security.\n");
}

try {
    $pdo = db();

    $schemaSql = file_get_contents(__DIR__ . '/sql/schema.sql');
    $seedSql   = file_get_contents(__DIR__ . '/sql/seed.sql');
    if ($schemaSql === false || $seedSql === false) {
        throw new RuntimeException('Missing sql/schema.sql or sql/seed.sql');
    }

    // Execute statements cleanly (split on semicolon + newline)
    $execSqlFile = static function (PDO $pdo, string $sql): int {
        $lines = preg_split('/\R/', $sql) ?: [];
        $clean = [];
        foreach ($lines as $line) {
            $trim = trim($line);
            if ($trim === '' || str_starts_with($trim, '--')) {
                continue;
            }
            $clean[] = $line;
        }
        $statements = array_filter(array_map('trim', explode(";\n", implode("\n", $clean))));
        $count = 0;
        foreach ($statements as $stmt) {
            if ($stmt !== '') {
                $pdo->exec($stmt);
                $count++;
            }
        }
        return $count;
    };

    $sCount = $execSqlFile($pdo, $schemaSql);
    $seedCount = 0;
    $existingProducts = (int) $pdo->query('SELECT COUNT(*) FROM products')->fetchColumn();
    if ($existingProducts === 0) {
        $seedCount = $execSqlFile($pdo, $seedSql);
    }

    // Ensure admin account has known initial password hash
    $adminHash = password_hash('WanaAsili#2026!', PASSWORD_DEFAULT);
    $pdo->prepare('UPDATE users SET password_hash = ? WHERE email = ?')
        ->execute([$adminHash, 'admin@wanaasili.co.ke']);

    file_put_contents($lockFile, 'Installed at ' . date('c') . "\n");

    $totalProducts = (int) $pdo->query('SELECT COUNT(*) FROM products')->fetchColumn();
    $totalVariants = (int) $pdo->query('SELECT COUNT(*) FROM product_variants')->fetchColumn();

    echo "WanaAsili Database Installed Successfully!\n";
    echo "Schema statements executed: $sCount\n";
    echo "Seed statements executed: $seedCount\n";
    echo "Products in DB: $totalProducts | Variants in DB: $totalVariants\n";
    echo "Admin Login: admin@wanaasili.co.ke / WanaAsili#2026!\n";
    echo "IMPORTANT: Delete install_db.php from cPanel now.\n";
} catch (Throwable $e) {
    http_response_code(500);
    echo "Installation failed: " . $e->getMessage() . "\n";
}
