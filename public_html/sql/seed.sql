-- WanaAsili (Scented KE) — Initial Catalog & Admin Seed
-- Change the admin password immediately after first login!
-- Default admin: admin@wanaasili.co.ke / WanaAsili#2026!

INSERT INTO users (email, password_hash, full_name, phone, role) VALUES
('admin@wanaasili.co.ke', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'WanaAsili Admin', '+254700000000', 'ADMIN')
ON DUPLICATE KEY UPDATE email = email;

INSERT INTO products (slug, name, subtitle, description, category, gender, scent_family, concentration, occasion, collection_tag, scent_profile_json, ingredients, rating) VALUES
('wanaasili-subh-elixir', 'WanaAsili SUBH', 'Morning Citrus & White Floral', 'Born from the quiet clarity of dawn. A luminous opening of coastal bergamot and crisp neroli settles into velvety tuberose and warm Kenyan sandalwood.', 'PERFUME', 'WOMEN', 'FLORAL', 'EDP', 'SIGNATURE', 'BEST_SELLER',
 '{"top":"Bergamot, Neroli, Pink Pepper, Grapefruit","heart":"Tuberose, Jasmine Sambac, White Iris","base":"Sandalwood, White Musk, Ambroxan"}',
 'Alcohol Denat., Aqua (Water), Parfum (Fragrance), Limonene, Linalool, Citronellol, Geraniol.', 5.0),

('wanaasili-dzuhr-amber', 'WanaAsili DZUHR', 'Sunlit Amber & Spiced Cedar', 'Radiant midday warmth captured in glass. Golden saffron and cardamom melt into dry Atlas cedarwood and resinous labdanum.', 'PERFUME', 'UNISEX', 'AMBER_OUD', 'EXTRAIT', 'SIGNATURE', 'NEW_ARRIVAL',
 '{"top":"Saffron, Cardamom, Mandarin Zest","heart":"Atlas Cedar, Rose Damascena, Incense","base":"Golden Amber, Aged Oud, Tonka Bean"}',
 'Alcohol Denat., Parfum (Fragrance), Aqua (Water), Benzyl Benzoate, Eugenol, Coumarin.', 5.0),

('wanaasili-ashr-oud', 'WanaAsili ASHR', 'Velvet Oud & Smoked Vanilla', 'An intimate afternoon veil of smoked Madagascar vanilla, soft suede, and dark agarwood — deep, unhurried, and magnetic.', 'PERFUME', 'UNISEX', 'WOODY', 'EXTRAIT', 'EVENING', 'BEST_SELLER',
 '{"top":"Black Pepper, Elemi, Dried Plum","heart":"Smoked Vanilla, Suede, Patchouli","base":"Agarwood (Oud), Vetiver, Labdanum"}',
 'Alcohol Denat., Parfum (Fragrance), Aqua (Water), Benzyl Alcohol, Cinnamal, Linalool.', 5.0),

('wanaasili-maghrib-rose', 'WanaAsili MAGHRIB', 'Dusk Rose & Blackcurrant', 'Twilight elegance in bloom. Crushed blackcurrant leaf and Taif rose rest on a sensual bed of cashmere musk and benzoin.', 'PERFUME', 'WOMEN', 'FLORAL', 'EDP', 'EVENING', 'NEW_ARRIVAL',
 '{"top":"Blackcurrant, Lychee, Pink Pepper","heart":"Taif Rose, Peony, Geranium","base":"Cashmere Musk, Benzoin, Cedarwood"}',
 'Alcohol Denat., Aqua (Water), Parfum (Fragrance), Geraniol, Citronellol, Limonene.', 5.0),

('wanaasili-signature-spray', 'WanaAsili Signature Spray', 'All-Day Linen & Skin Mist', 'A refined fragrance spray engineered for effortless layering on skin and fine fabrics. Clean white tea, pear blossom, and soft musk.', 'FRAGRANCE_SPRAY', 'UNISEX', 'FRESH_CITRUS', 'MIST_SPRAY', 'SIGNATURE', 'ON_SALE',
 '{"top":"Pear Blossom, White Tea, Lemon Peel","heart":"Lily of the Valley, Magnolia","base":"Clean Musk, Blonde Woods"}',
 'Alcohol Denat., Aqua (Water), Parfum (Fragrance), Glycerin, Limonene, Citral.', 4.9),

('wanaasili-noir-gentleman', 'WanaAsili KASKAZI', 'Coastal Vetiver & Black Cedar', 'Crisp ocean breeze meets grounded earth. Sea salt, crushed juniper, and Haitian vetiver crafted for composed presence.', 'PERFUME', 'MEN', 'WOODY', 'EDP', 'SIGNATURE', 'BEST_SELLER',
 '{"top":"Sea Salt, Bergamot, Juniper Berry","heart":"Clary Sage, Lavender, Cypress","base":"Haitian Vetiver, Black Cedar, Oakmoss"}',
 'Alcohol Denat., Aqua (Water), Parfum (Fragrance), Linalool, Limonene, Coumarin.', 5.0),

('wanaasili-mist-tuberose', 'WanaAsili Mist Tuberose', 'Hydrating Hair & Body Mist', 'Weightless floral hydration. Dewy tuberose petals and coconut water leave a luminous, alcohol-gentle scent trail.', 'BODY_MIST', 'WOMEN', 'FLORAL', 'MIST_SPRAY', 'SIGNATURE', 'ON_SALE',
 '{"top":"Green Mandarin, Dewy Pear","heart":"Tuberose, Ylang-Ylang, Orange Blossom","base":"Coconut Milk, Soft Musk"}',
 'Aqua (Water), Aloe Barbadensis Leaf Juice, Parfum (Fragrance), Glycerin, Tocopherol.', 4.9),

('wanaasili-bodycream-allure', 'Bodycream Allure', 'Whipped Shea & Amber Cream', 'Rich Kenyan shea butter whipped with squalane and warm vanilla-orchid essence to lock in fragrance for 12+ hours.', 'BODY_CREAM', 'WOMEN', 'GOURMAND', 'MIST_SPRAY', 'EVENING', 'BEST_SELLER',
 '{"top":"Almond Blossom, Bergamot","heart":"Vanilla Orchid, Jasmine","base":"Whipped Shea, Warm Amber, Musk"}',
 'Aqua (Water), Butyrospermum Parkii (Shea) Butter, Squalane, Glycerin, Parfum (Fragrance).', 5.0),

('wanaasili-discovery-set', 'WanaAsili Discovery Set', '5 × 10 ml Wardrobe', 'Experience five signature WanaAsili compositions from dawn to dusk in travel-ready 10 ml glass atomizers.', 'DISCOVERY_SET', 'UNISEX', 'AMBER_OUD', 'EDP', 'TRAVEL_GIFT', 'TRAVEL_KIT',
 '{"top":"Curated Citrus, Saffron & Rose","heart":"Tuberose, Cedar & Suede","base":"Oud, Sandalwood & Cashmere Musk"}',
 'Set includes: SUBH, DZUHR, ASHR, MAGHRIB, KASKAZI (5 × 10 ml Eau de Parfum).', 5.0),

('wanaasili-replenish-atomizer', 'WanaAsili Travel Atomizer', 'Refillable 15 ml Purse Spray', 'Machined matte plum & brushed gold travel atomizer designed for effortless carry.', 'ATOMIZER', 'UNISEX', 'MUSK', 'EDP', 'TRAVEL_GIFT', 'TRAVEL_KIT',
 '{"top":"Refillable Vessel","heart":"Precision Fine-Mist Pump","base":"Includes 15 ml Signature Vial"}',
 'Anodized aluminum shell, borosilicate glass inner vial, 15 ml refill included.', 5.0);

INSERT INTO product_variants (product_id, label, volume_ml, sku, price_kes, compare_at_kes, price_usd_cents, compare_at_usd_cents, stock_qty)
SELECT id, '15 ml', 15, CONCAT(UPPER(REPLACE(slug, '-', '_')), '_15'), 3500, NULL, 2700, NULL, 40 FROM products WHERE category IN ('PERFUME', 'DISCOVERY_SET', 'ATOMIZER')
UNION ALL
SELECT id, '25 ml', 25, CONCAT(UPPER(REPLACE(slug, '-', '_')), '_25'), 6500, NULL, 5000, NULL, 35 FROM products WHERE category = 'PERFUME'
UNION ALL
SELECT id, '50 ml', 50, CONCAT(UPPER(REPLACE(slug, '-', '_')), '_50'), 11500, 12900, 8900, 9900, 25 FROM products WHERE category = 'PERFUME'
UNION ALL
SELECT id, '100 ml', 100, CONCAT(UPPER(REPLACE(slug, '-', '_')), '_100'), 18500, NULL, 14500, NULL, 15 FROM products WHERE category = 'PERFUME'
UNION ALL
SELECT id, '100 ml', 100, CONCAT(UPPER(REPLACE(slug, '-', '_')), '_SPRAY_100'), 4900, 6200, 3800, 4800, 50 FROM products WHERE category IN ('FRAGRANCE_SPRAY', 'BODY_MIST')
UNION ALL
SELECT id, '200 ml', 200, CONCAT(UPPER(REPLACE(slug, '-', '_')), '_CREAM_200'), 5500, NULL, 4200, NULL, 30 FROM products WHERE category = 'BODY_CREAM';

INSERT INTO product_images (product_id, url, alt, sort_order)
SELECT id, CONCAT('/assets/images/products/', slug, '.svg'), name, 0 FROM products;
