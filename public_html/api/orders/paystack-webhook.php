<?php
declare(strict_types=1);
require_once __DIR__ . '/../../app/config/env.php';
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/config/security.php';
require_once __DIR__ . '/../../app/services/PaystackService.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit;
}

$raw = (string) file_get_contents('php://input');
$sig = $_SERVER['HTTP_X_PAYSTACK_SIGNATURE'] ?? null;

if (!PaystackService::verifyWebhookSignature($raw, $sig)) {
    http_response_code(401);
    exit('Invalid signature');
}

$event = json_decode($raw, true);
if (!is_array($event) || ($event['event'] ?? '') !== 'charge.success') {
    http_response_code(200);
    exit('Ignored');
}

$data = $event['data'] ?? [];
$ref = (string) ($data['reference'] ?? '');
$amountPaid = (int) ($data['amount'] ?? 0);

if ($ref !== '') {
    try {
        // Idempotent & amount-verified update
        $stmt = db()->prepare(
            "UPDATE orders SET status = 'PAID' WHERE payment_reference = ? AND status = 'PENDING' AND total_minor = ?"
        );
        $stmt->execute([$ref, $amountPaid]);
        audit_log(null, 'PAYSTACK_WEBHOOK_PAID', 'order', $ref, ['amount' => $amountPaid]);
    } catch (Throwable $e) {
        http_response_code(500);
        exit('DB error');
    }
}

http_response_code(200);
echo 'OK';
