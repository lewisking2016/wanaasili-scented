<?php
declare(strict_types=1);

class OrderModel
{
    public static function createFromCart(int $userId, string $currency, array $shippingAddress): array
    {
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $items = CartModel::getForUser($userId);
            if (empty($items)) {
                $pdo->rollBack();
                return ['ok' => false, 'error' => 'Your cart is empty.'];
            }

            $subtotalMinor = 0;
            $preparedItems = [];

            foreach ($items as $item) {
                $qty = (int) $item['quantity'];
                if ($qty <= 0) {
                    continue;
                }
                // Atomic stock check & decrement (prevents race conditions)
                $upd = $pdo->prepare('UPDATE product_variants SET stock_qty = stock_qty - ? WHERE id = ? AND stock_qty >= ?');
                $upd->execute([$qty, (int) $item['variant_id'], $qty]);
                if ($upd->rowCount() === 0) {
                    $pdo->rollBack();
                    return ['ok' => false, 'error' => 'Insufficient stock for ' . $item['name'] . ' (' . $item['variant_label'] . ').'];
                }

                // Server-authoritative pricing (never trust client totals)
                $unitMinor = $currency === 'USD'
                    ? (int) $item['price_usd_cents']
                    : (int) $item['price_kes'] * 100; // Paystack KES uses kobo/cents (x100)

                $subtotalMinor += $unitMinor * $qty;
                $preparedItems[] = [
                    'variant_id'       => (int) $item['variant_id'],
                    'product_name'     => (string) $item['name'],
                    'variant_label'    => (string) $item['variant_label'],
                    'quantity'         => $qty,
                    'unit_price_minor' => $unitMinor,
                ];
            }

            $shippingMinor = $currency === 'USD' ? 0 : 0; // Free shipping threshold or flat rate configurable
            $totalMinor = $subtotalMinor + $shippingMinor;
            $orderNumber = 'WA-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
            $paymentRef = 'PSK_' . strtoupper(bin2hex(random_bytes(8)));

            $insOrder = $pdo->prepare(
                'INSERT INTO orders (order_number, user_id, currency, status, subtotal_minor, shipping_minor, total_minor, shipping_address_json, payment_provider, payment_reference)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $insOrder->execute([
                $orderNumber,
                $userId,
                $currency,
                'PENDING',
                $subtotalMinor,
                $shippingMinor,
                $totalMinor,
                json_encode($shippingAddress, JSON_UNESCAPED_UNICODE),
                'PAYSTACK',
                $paymentRef,
            ]);
            $orderId = (int) $pdo->lastInsertId();

            $insItem = $pdo->prepare(
                'INSERT INTO order_items (order_id, variant_id, product_name, variant_label, quantity, unit_price_minor) VALUES (?, ?, ?, ?, ?, ?)'
            );
            foreach ($preparedItems as $pi) {
                $insItem->execute([$orderId, $pi['variant_id'], $pi['product_name'], $pi['variant_label'], $pi['quantity'], $pi['unit_price_minor']]);
            }

            $clr = $pdo->prepare('DELETE FROM cart_items WHERE user_id = ?');
            $clr->execute([$userId]);

            $pdo->commit();
            return [
                'ok'           => true,
                'order_id'     => $orderId,
                'order_number' => $orderNumber,
                'total_minor'  => $totalMinor,
                'currency'     => $currency,
                'payment_ref'  => $paymentRef,
            ];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            return ['ok' => false, 'error' => 'Unable to process order. Please try again.'];
        }
    }

    public static function listForUser(int $userId): array
    {
        $stmt = db()->prepare('SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC');
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }

    public static function getByUserAndNumber(int $userId, string $orderNumber): ?array
    {
        // Strict ownership check (anti-IDOR)
        $stmt = db()->prepare('SELECT * FROM orders WHERE user_id = ? AND order_number = ? LIMIT 1');
        $stmt->execute([$userId, $orderNumber]);
        $order = $stmt->fetch();
        if (!$order) {
            return null;
        }
        $iStmt = db()->prepare('SELECT * FROM order_items WHERE order_id = ?');
        $iStmt->execute([(int) $order['id']]);
        $order['items'] = $iStmt->fetchAll();
        return $order;
    }
}
