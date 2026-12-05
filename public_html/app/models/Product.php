<?php
declare(strict_types=1);

class ProductModel
{
    public static function filter(array $filters = []): array
    {
        try {
            $pdo = db();
            $where = ['p.is_active = 1'];
            $params = [];

            if (!empty($filters['q'])) {
                $q = '%' . trim((string) $filters['q']) . '%';
                $where[] = '(p.name LIKE ? OR p.subtitle LIKE ? OR p.description LIKE ? OR JSON_SEARCH(p.scent_profile_json, "one", ?) IS NOT NULL)';
                array_push($params, $q, $q, $q, $q);
            }
            if (!empty($filters['collection'])) {
                $where[] = 'p.collection_tag = ?';
                $params[] = (string) $filters['collection'];
            }
            if (!empty($filters['categories']) && is_array($filters['categories'])) {
                $placeholders = implode(',', array_fill(0, count($filters['categories']), '?'));
                $where[] = "p.category IN ($placeholders)";
                foreach ($filters['categories'] as $c) {
                    $params[] = (string) $c;
                }
            }
            if (!empty($filters['genders']) && is_array($filters['genders'])) {
                $placeholders = implode(',', array_fill(0, count($filters['genders']), '?'));
                $where[] = "p.gender IN ($placeholders)";
                foreach ($filters['genders'] as $g) {
                    $params[] = (string) $g;
                }
            }
            if (!empty($filters['scent_families']) && is_array($filters['scent_families'])) {
                $placeholders = implode(',', array_fill(0, count($filters['scent_families']), '?'));
                $where[] = "p.scent_family IN ($placeholders)";
                foreach ($filters['scent_families'] as $sf) {
                    $params[] = (string) $sf;
                }
            }
            if (!empty($filters['concentrations']) && is_array($filters['concentrations'])) {
                $placeholders = implode(',', array_fill(0, count($filters['concentrations']), '?'));
                $where[] = "p.concentration IN ($placeholders)";
                foreach ($filters['concentrations'] as $con) {
                    $params[] = (string) $con;
                }
            }
            if (!empty($filters['occasions']) && is_array($filters['occasions'])) {
                $placeholders = implode(',', array_fill(0, count($filters['occasions']), '?'));
                $where[] = "p.occasion IN ($placeholders)";
                foreach ($filters['occasions'] as $occ) {
                    $params[] = (string) $occ;
                }
            }
            if (!empty($filters['volumes']) && is_array($filters['volumes'])) {
                $vols = array_map('intval', $filters['volumes']);
                $placeholders = implode(',', array_fill(0, count($vols), '?'));
                $where[] = "EXISTS (SELECT 1 FROM product_variants pv WHERE pv.product_id = p.id AND pv.volume_ml IN ($placeholders))";
                foreach ($vols as $v) {
                    $params[] = $v;
                }
            }
            if (!empty($filters['price_band'])) {
                $cur = active_currency();
                $col = $cur === 'USD' ? 'pv.price_usd_cents' : 'pv.price_kes';
                $low = $cur === 'USD' ? 5000 : 5000;
                $high = $cur === 'USD' ? 10000 : 12000;
                if ($filters['price_band'] === 'LOW') {
                    $where[] = "EXISTS (SELECT 1 FROM product_variants pv WHERE pv.product_id = p.id AND $col < ?)";
                    $params[] = $low;
                } elseif ($filters['price_band'] === 'MID') {
                    $where[] = "EXISTS (SELECT 1 FROM product_variants pv WHERE pv.product_id = p.id AND $col BETWEEN ? AND ?)";
                    $params[] = $low;
                    $params[] = $high;
                } elseif ($filters['price_band'] === 'HIGH') {
                    $where[] = "EXISTS (SELECT 1 FROM product_variants pv WHERE pv.product_id = p.id AND $col > ?)";
                    $params[] = $high;
                }
            }

            $sql = 'SELECT p.*,
                    (SELECT url FROM product_images pi WHERE pi.product_id = p.id ORDER BY pi.sort_order ASC LIMIT 1) AS primary_image,
                    (SELECT MIN(price_kes) FROM product_variants pv WHERE pv.product_id = p.id) AS min_price_kes,
                    (SELECT MAX(compare_at_kes) FROM product_variants pv WHERE pv.product_id = p.id AND pv.compare_at_kes IS NOT NULL) AS compare_at_kes,
                    (SELECT MIN(price_usd_cents) FROM product_variants pv WHERE pv.product_id = p.id) AS min_price_usd_cents,
                    (SELECT MAX(compare_at_usd_cents) FROM product_variants pv WHERE pv.product_id = p.id AND pv.compare_at_usd_cents IS NOT NULL) AS compare_at_usd_cents
                    FROM products p WHERE ' . implode(' AND ', $where) . ' ORDER BY p.id ASC';

            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll();
        } catch (Throwable $e) {
            if (env_val('APP_ENV', 'local') === 'local') {
                return self::localFallbackFilter($filters);
            }
            return [];
        }
    }

    public static function findBySlug(string $slug): ?array
    {
        try {
            $pdo = db();
            $stmt = $pdo->prepare('SELECT * FROM products WHERE slug = ? AND is_active = 1 LIMIT 1');
            $stmt->execute([$slug]);
            $product = $stmt->fetch();
            if (!$product) {
                return null;
            }
            $vStmt = $pdo->prepare('SELECT * FROM product_variants WHERE product_id = ? ORDER BY COALESCE(volume_ml, 999) ASC, id ASC');
            $vStmt->execute([$product['id']]);
            $product['variants'] = $vStmt->fetchAll();

            $iStmt = $pdo->prepare('SELECT * FROM product_images WHERE product_id = ? ORDER BY sort_order ASC');
            $iStmt->execute([$product['id']]);
            $product['images'] = $iStmt->fetchAll();

            return $product;
        } catch (Throwable $e) {
            if (env_val('APP_ENV', 'local') === 'local') {
                foreach (self::localCatalog() as $item) {
                    if ($item['slug'] === $slug) {
                        return $item;
                    }
                }
            }
            return null;
        }
    }

    private static function localFallbackFilter(array $filters): array
    {
        $items = self::localCatalog();
        return array_values(array_filter($items, function ($p) use ($filters) {
            if (!empty($filters['q'])) {
                $q = mb_strtolower(trim((string) $filters['q']));
                $hay = mb_strtolower($p['name'] . ' ' . $p['subtitle'] . ' ' . $p['description'] . ' ' . $p['scent_profile_json']);
                if (!str_contains($hay, $q)) {
                    return false;
                }
            }
            if (!empty($filters['collection']) && $p['collection_tag'] !== $filters['collection']) return false;
            if (!empty($filters['categories']) && !in_array($p['category'], $filters['categories'], true)) return false;
            if (!empty($filters['genders']) && !in_array($p['gender'], $filters['genders'], true)) return false;
            if (!empty($filters['scent_families']) && !in_array($p['scent_family'], $filters['scent_families'], true)) return false;
            if (!empty($filters['concentrations']) && !in_array($p['concentration'], $filters['concentrations'], true)) return false;
            if (!empty($filters['occasions']) && !in_array($p['occasion'], $filters['occasions'], true)) return false;
            if (!empty($filters['volumes'])) {
                $vols = array_map('intval', $filters['volumes']);
                $hasVol = false;
                foreach ($p['variants'] as $v) {
                    if ($v['volume_ml'] !== null && in_array((int) $v['volume_ml'], $vols, true)) {
                        $hasVol = true;
                        break;
                    }
                }
                if (!$hasVol) return false;
            }
            return true;
        }));
    }

    public static function localCatalog(): array
    {
        $base = [
            ['wanaasili-subh-elixir', 'WanaAsili SUBH', 'Morning Citrus & White Floral', 'Born from the quiet clarity of dawn. Coastal bergamot and crisp neroli settle into velvety tuberose and warm Kenyan sandalwood.', 'PERFUME', 'WOMEN', 'FLORAL', 'EDP', 'SIGNATURE', 'BEST_SELLER', '{"top":"Bergamot, Neroli, Pink Pepper","heart":"Tuberose, Jasmine Sambac, White Iris","base":"Sandalwood, White Musk, Ambroxan"}', 3500, null, 2700, null],
            ['wanaasili-dzuhr-amber', 'WanaAsili DZUHR', 'Sunlit Amber & Spiced Cedar', 'Radiant midday warmth captured in glass. Golden saffron and cardamom melt into dry Atlas cedarwood and resinous labdanum.', 'PERFUME', 'UNISEX', 'AMBER_OUD', 'EXTRAIT', 'SIGNATURE', 'NEW_ARRIVAL', '{"top":"Saffron, Cardamom, Mandarin","heart":"Atlas Cedar, Rose Damascena","base":"Golden Amber, Aged Oud, Tonka"}', 3500, null, 2700, null],
            ['wanaasili-ashr-oud', 'WanaAsili ASHR', 'Velvet Oud & Smoked Vanilla', 'An intimate afternoon veil of smoked Madagascar vanilla, soft suede, and dark agarwood — deep, unhurried, and magnetic.', 'PERFUME', 'UNISEX', 'WOODY', 'EXTRAIT', 'EVENING', 'BEST_SELLER', '{"top":"Black Pepper, Elemi","heart":"Smoked Vanilla, Suede, Patchouli","base":"Agarwood (Oud), Vetiver"}', 3500, null, 2700, null],
            ['wanaasili-maghrib-rose', 'WanaAsili MAGHRIB', 'Dusk Rose & Blackcurrant', 'Twilight elegance in bloom. Crushed blackcurrant leaf and Taif rose rest on cashmere musk and benzoin.', 'PERFUME', 'WOMEN', 'FLORAL', 'EDP', 'EVENING', 'NEW_ARRIVAL', '{"top":"Blackcurrant, Lychee, Pink Pepper","heart":"Taif Rose, Peony","base":"Cashmere Musk, Benzoin"}', 11500, 12900, 8900, 9900],
            ['wanaasili-signature-spray', 'WanaAsili Signature Spray', 'All-Day Linen & Skin Mist', 'A refined fragrance spray engineered for effortless layering on skin and fine fabrics.', 'FRAGRANCE_SPRAY', 'UNISEX', 'FRESH_CITRUS', 'MIST_SPRAY', 'SIGNATURE', 'ON_SALE', '{"top":"Pear Blossom, White Tea","heart":"Lily of the Valley, Magnolia","base":"Clean Musk, Blonde Woods"}', 4900, 6200, 3800, 4800],
            ['wanaasili-noir-gentleman', 'WanaAsili KASKAZI', 'Coastal Vetiver & Black Cedar', 'Crisp ocean breeze meets grounded earth. Sea salt, crushed juniper, and Haitian vetiver.', 'PERFUME', 'MEN', 'WOODY', 'EDP', 'SIGNATURE', 'BEST_SELLER', '{"top":"Sea Salt, Bergamot, Juniper","heart":"Clary Sage, Lavender","base":"Haitian Vetiver, Black Cedar"}', 6500, null, 5000, null],
            ['wanaasili-mist-tuberose', 'WanaAsili Mist Tuberose', 'Hydrating Hair & Body Mist', 'Weightless floral hydration. Dewy tuberose petals and coconut water leave a luminous scent trail.', 'BODY_MIST', 'WOMEN', 'FLORAL', 'MIST_SPRAY', 'SIGNATURE', 'ON_SALE', '{"top":"Green Mandarin, Dewy Pear","heart":"Tuberose, Ylang-Ylang","base":"Coconut Milk, Soft Musk"}', 4900, 6200, 3800, 4800],
            ['wanaasili-bodycream-allure', 'Bodycream Allure', 'Whipped Shea & Amber Cream', 'Rich Kenyan shea butter whipped with squalane and warm vanilla-orchid essence.', 'BODY_CREAM', 'WOMEN', 'GOURMAND', 'MIST_SPRAY', 'EVENING', 'BEST_SELLER', '{"top":"Almond Blossom, Bergamot","heart":"Vanilla Orchid, Jasmine","base":"Whipped Shea, Warm Amber"}', 5500, null, 4200, null],
            ['wanaasili-discovery-set', 'WanaAsili Discovery Set', '5 × 10 ml Wardrobe', 'Experience five signature WanaAsili compositions from dawn to dusk in travel-ready glass atomizers.', 'DISCOVERY_SET', 'UNISEX', 'AMBER_OUD', 'EDP', 'TRAVEL_GIFT', 'TRAVEL_KIT', '{"top":"Citrus, Saffron & Rose","heart":"Tuberose, Cedar & Suede","base":"Oud, Sandalwood & Musk"}', 5900, 7500, 4600, 5800],
            ['wanaasili-replenish-atomizer', 'WanaAsili Travel Atomizer', 'Refillable 15 ml Purse Spray', 'Machined matte plum & brushed gold travel atomizer designed for effortless carry.', 'ATOMIZER', 'UNISEX', 'MUSK', 'EDP', 'TRAVEL_GIFT', 'TRAVEL_KIT', '{"top":"Refillable Vessel","heart":"Precision Fine-Mist Pump","base":"Includes 15 ml Vial"}', 3500, 4500, 2700, 3500],
        ];
        $out = [];
        foreach ($base as $idx => $row) {
            $id = $idx + 1;
            $img = '/assets/images/products/' . $row[0] . '.svg';
            $out[] = [
                'id' => $id,
                'slug' => $row[0],
                'name' => $row[1],
                'subtitle' => $row[2],
                'description' => $row[3],
                'category' => $row[4],
                'gender' => $row[5],
                'scent_family' => $row[6],
                'concentration' => $row[7],
                'occasion' => $row[8],
                'collection_tag' => $row[9],
                'scent_profile_json' => $row[10],
                'ingredients' => 'Alcohol Denat., Aqua (Water), Parfum (Fragrance), Botanical Extracts.',
                'shipping_info' => 'Estimated delivery 1-3 days within Kenya. 5-8 days worldwide.',
                'rating' => '5.0',
                'primary_image' => $img,
                'min_price_kes' => $row[11],
                'compare_at_kes' => $row[12],
                'min_price_usd_cents' => $row[13],
                'compare_at_usd_cents' => $row[14],
                'images' => [['url' => $img, 'alt' => $row[1]]],
                'variants' => [
                    ['id' => $id * 10 + 1, 'label' => '15 ml', 'volume_ml' => 15, 'sku' => strtoupper($row[0]) . '_15', 'price_kes' => $row[11], 'compare_at_kes' => $row[12], 'price_usd_cents' => $row[13], 'compare_at_usd_cents' => $row[14], 'stock_qty' => 25],
                    ['id' => $id * 10 + 2, 'label' => '25 ml', 'volume_ml' => 25, 'sku' => strtoupper($row[0]) . '_25', 'price_kes' => $row[11] + 3000, 'compare_at_kes' => null, 'price_usd_cents' => $row[13] + 2300, 'compare_at_usd_cents' => null, 'stock_qty' => 20],
                    ['id' => $id * 10 + 3, 'label' => '50 ml', 'volume_ml' => 50, 'sku' => strtoupper($row[0]) . '_50', 'price_kes' => $row[11] + 6500, 'compare_at_kes' => null, 'price_usd_cents' => $row[13] + 5000, 'compare_at_usd_cents' => null, 'stock_qty' => 15],
                ],
            ];
        }
        return $out;
    }
}
