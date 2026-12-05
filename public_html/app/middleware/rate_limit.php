<?php
declare(strict_types=1);

function check_rate_limit(string $bucket, int $maxAttempts = 10, int $windowSeconds = 300): bool
{
    $key = hash('sha256', $bucket . '|' . client_ip());
    $now = time();
    try {
        $pdo = db();
        $stmt = $pdo->prepare('SELECT attempts, window_start FROM rate_limits WHERE rate_key = ?');
        $stmt->execute([$key]);
        $row = $stmt->fetch();

        if (!$row || ($now - (int) $row['window_start']) > $windowSeconds) {
            $up = $pdo->prepare('REPLACE INTO rate_limits (rate_key, attempts, window_start) VALUES (?, 1, ?)');
            $up->execute([$key, $now]);
            return true;
        }

        if ((int) $row['attempts'] >= $maxAttempts) {
            return false;
        }

        $inc = $pdo->prepare('UPDATE rate_limits SET attempts = attempts + 1 WHERE rate_key = ?');
        $inc->execute([$key]);
        return true;
    } catch (Throwable $ignored) {
        return true;
    }
}
