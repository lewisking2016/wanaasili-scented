<?php
declare(strict_types=1);

class CartModel
{
    public static function getForUser(int $userId): array
    {
        $stmt = db()->prepare(
            'SELECT ci.id, ci.variant_id, ci.quantity,
                    pv.label AS variant_label, pv.volume_ml, pv.price_kes, pv.price_usd_cents, pv.stock_qty,
                    p.id AS product_id, p.slug, p.name, p.category,
                    (SELECT url FROM product_images pi WHERE pi.product_id = p.id ORDER BY pi.sort_order ASC LIMIT 1) AS image_url
             FROM cart_items ci
             JOIN product_variants pv ON pv.id = ci.variant_id
             JOIN products p ON p.id = pv.product_id
             WHERE ci.user_id = ? AND p.is_active = 1
             ORDER BY ci.created_at DESC'
        );
        $stmt->execute([$userId]);
        $rows = $stmt->fetchAll();
        foreach ($rows as &$r) {
            $r['image_url'] = product_image_url($r['image_url'] ?? null, $r['category'] ?? null);
        }
        return $rows;
    }

    public static function addItem(int $userId, int $variantId, int $qty): void
    {
        $qty = max(1, min(20, $qty));
        $stmt = db()->prepare(
            'INSERT INTO cart_items (user_id, variant_id, quantity) VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE quantity = LEAST(20, quantity + VALUES(quantity))'
        );
        $stmt->execute([$userId, $variantId, $qty]);
    }

    public static function updateItem(int $userId, int $variantId, int $qty): void
    {
        if ($qty <= 0) {
            self::removeItem($userId, $variantId);
            return;
        }
        $qty = min(20, $qty);
        $stmt = db()->prepare('UPDATE cart_items SET quantity = ? WHERE user_id = ? AND variant_id = ?');
        $stmt->execute([$qty, $userId, $variantId]);
    }

    public static function removeItem(int $userId, int $variantId): void
    {
        $stmt = db()->prepare('DELETE FROM cart_items WHERE user_id = ? AND variant_id = ?');
        $stmt->execute([$userId, $variantId]);
    }

    public static function mergeGuestItems(int $userId, array $guestItems): void
    {
        foreach ($guestItems as $item) {
            $vid = (int) ($item['variant_id'] ?? 0);
            $qty = (int) ($item['quantity'] ?? 1);
            if ($vid > 0 && $qty > 0) {
                try {
                    self::addItem($userId, $vid, $qty);
                } catch (Throwable $ignored) {
                }
            }
        }
    }
}
