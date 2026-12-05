<?php
declare(strict_types=1);

$user = require_admin();
$tab = (string) ($_GET['tab'] ?? 'overview');
$allowedTabs = ['overview', 'orders', 'catalog', 'inventory', 'customers', 'settings'];
if (!in_array($tab, $allowedTabs, true)) {
    $tab = 'overview';
}

$notice = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = (string) ($_POST['action'] ?? '');
    try {
        $pdo = db();
        if ($action === 'update_order_status') {
            $orderId = (int) ($_POST['order_id'] ?? 0);
            $status = (string) ($_POST['status'] ?? '');
            $allowed = ['PENDING', 'PAID', 'PROCESSING', 'SHIPPED', 'DELIVERED', 'CANCELLED'];
            if ($orderId > 0 && in_array($status, $allowed, true)) {
                $stmt = $pdo->prepare('UPDATE orders SET status = ? WHERE id = ?');
                $stmt->execute([$status, $orderId]);
                audit_log((int) $user['id'], 'ADMIN_ORDER_STATUS', 'order', (string) $orderId, ['status' => $status]);
                $notice = 'Order status updated to ' . $status . '.';
            }
        } elseif ($action === 'update_stock') {
            $variantId = (int) ($_POST['variant_id'] ?? 0);
            $stockQty = max(0, (int) ($_POST['stock_qty'] ?? 0));
            $priceKes = max(100, (int) ($_POST['price_kes'] ?? 1000));
            $priceUsdCents = max(100, (int) round(($priceKes / max(1, (int) env_val('KES_PER_USD', '129'))) * 100));
            if ($variantId > 0) {
                $stmt = $pdo->prepare('UPDATE product_variants SET stock_qty = ?, price_kes = ?, price_usd_cents = ? WHERE id = ?');
                $stmt->execute([$stockQty, $priceKes, $priceUsdCents, $variantId]);
                audit_log((int) $user['id'], 'ADMIN_VARIANT_UPDATE', 'variant', (string) $variantId);
                $notice = 'Stock & pricing updated.';
            }
        } elseif ($action === 'toggle_product') {
            $pid = (int) ($_POST['product_id'] ?? 0);
            $nextState = (int) ($_POST['is_active'] ?? 1) ? 1 : 0;
            if ($pid > 0) {
                $stmt = $pdo->prepare('UPDATE products SET is_active = ? WHERE id = ?');
                $stmt->execute([$nextState, $pid]);
                audit_log((int) $user['id'], 'ADMIN_PRODUCT_TOGGLE', 'product', (string) $pid, ['active' => $nextState]);
                $notice = $nextState ? 'Fragrance published to Shop.' : 'Fragrance hidden from Shop.';
            }
        } elseif ($action === 'create_product') {
            $name = trim((string) ($_POST['name'] ?? ''));
            $subtitle = trim((string) ($_POST['subtitle'] ?? ''));
            $desc = trim((string) ($_POST['description'] ?? ''));
            $cat = (string) ($_POST['category'] ?? 'PERFUME');
            $gender = (string) ($_POST['gender'] ?? 'UNISEX');
            $scent = (string) ($_POST['scent_family'] ?? 'FLORAL');
            $conc = (string) ($_POST['concentration'] ?? 'EDP');
            $occ = (string) ($_POST['occasion'] ?? 'SIGNATURE');
            $topNote = trim((string) ($_POST['note_top'] ?? 'Bergamot, Pink Pepper'));
            $heartNote = trim((string) ($_POST['note_heart'] ?? 'Rose, Jasmine'));
            $baseNote = trim((string) ($_POST['note_base'] ?? 'Sandalwood, Musk'));

            $mls = (array) ($_POST['variant_ml'] ?? [50]);
            $kesList = (array) ($_POST['variant_kes'] ?? [6500]);
            $stocks = (array) ($_POST['variant_stock'] ?? [20]);

            $allowedCats = ['PERFUME','FRAGRANCE_SPRAY','BODY_MIST','BODY_CREAM','ATOMIZER','DISCOVERY_SET'];
            $allowedGenders = ['WOMEN','MEN','UNISEX'];
            $allowedScents = ['FLORAL','WOODY','AMBER_OUD','FRESH_CITRUS','GOURMAND','MUSK'];
            $allowedConcs = ['EXTRAIT','EDP','EDT','MIST_SPRAY'];
            $allowedOccs = ['SIGNATURE','EVENING','TRAVEL_GIFT'];

            if ($name === '' || $desc === '' || !in_array($cat, $allowedCats, true) || !in_array($gender, $allowedGenders, true) || !in_array($scent, $allowedScents, true) || !in_array($conc, $allowedConcs, true) || !in_array($occ, $allowedOccs, true)) {
                $error = 'Please complete all required fragrance fields.';
            } else {
                $slug = trim((string) preg_replace('/[^a-z0-9]+/', '-', strtolower($name)), '-') . '-' . substr(bin2hex(random_bytes(2)), 0, 4);
                $imgUrl = '';

                if (!empty($_FILES['image']['tmp_name']) && ($_FILES['image']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
                    if ((int) $_FILES['image']['size'] <= 3 * 1024 * 1024) {
                        $finfo = finfo_open(FILEINFO_MIME_TYPE);
                        $mime = $finfo ? finfo_file($finfo, $_FILES['image']['tmp_name']) : '';
                        if ($finfo) finfo_close($finfo);
                        $extMap = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
                        if (isset($extMap[$mime])) {
                            $upDir = dirname(__DIR__, 3) . '/assets/images/products/uploads';
                            if (!is_dir($upDir)) mkdir($upDir, 0755, true);
                            $fname = bin2hex(random_bytes(12)) . '.' . $extMap[$mime];
                            if (move_uploaded_file($_FILES['image']['tmp_name'], $upDir . '/' . $fname)) {
                                $imgUrl = '/assets/images/products/uploads/' . $fname;
                            }
                        } else {
                            $error = 'Photo must be JPG, PNG, or WebP.';
                        }
                    } else {
                        $error = 'Photo must be under 3 MB.';
                    }
                }

                if ($error === '') {
                    $pdo->beginTransaction();
                    $notesJson = json_encode(['top' => $topNote, 'heart' => $heartNote, 'base' => $baseNote], JSON_UNESCAPED_UNICODE);
                    $insP = $pdo->prepare('INSERT INTO products (slug, name, subtitle, description, category, gender, scent_family, concentration, occasion, collection_tag, scent_profile_json, ingredients) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
                    $insP->execute([$slug, $name, $subtitle, $desc, $cat, $gender, $scent, $conc, $occ, 'NEW_ARRIVAL', $notesJson, 'Parfum (Fragrance), Alcohol Denat., Aqua.']);
                    $pid = (int) $pdo->lastInsertId();

                    $rate = max(1, (int) env_val('KES_PER_USD', '129'));
                    $insV = $pdo->prepare('INSERT INTO product_variants (product_id, label, volume_ml, sku, price_kes, price_usd_cents, stock_qty) VALUES (?, ?, ?, ?, ?, ?, ?)');
                    foreach ($mls as $i => $mlRaw) {
                        $ml = max(2, (int) $mlRaw);
                        $pKes = max(100, (int) ($kesList[$i] ?? 5000));
                        $pUsd = max(100, (int) round(($pKes / $rate) * 100));
                        $stQty = max(0, (int) ($stocks[$i] ?? 20));
                        $sku = strtoupper(str_replace('-', '_', $slug)) . '_' . $ml . '_' . $i;
                        $insV->execute([$pid, $ml . ' ml', $ml, $sku, $pKes, $pUsd, $stQty]);
                    }

                    if ($imgUrl !== '') {
                        $insI = $pdo->prepare('INSERT INTO product_images (product_id, url, alt, sort_order) VALUES (?, ?, ?, 0)');
                        $insI->execute([$pid, $imgUrl, $name]);
                    }
                    $pdo->commit();
                    audit_log((int) $user['id'], 'ADMIN_PRODUCT_CREATE', 'product', (string) $pid);
                    $notice = 'Fragrance "' . $name . '" added to catalog.';
                }
            }
        } elseif ($action === 'update_product') {
            $pid = (int) ($_POST['product_id'] ?? 0);
            $name = trim((string) ($_POST['name'] ?? ''));
            $subtitle = trim((string) ($_POST['subtitle'] ?? ''));
            $desc = trim((string) ($_POST['description'] ?? ''));
            $cat = (string) ($_POST['category'] ?? 'PERFUME');
            $gender = (string) ($_POST['gender'] ?? 'UNISEX');
            $scent = (string) ($_POST['scent_family'] ?? 'FLORAL');
            $conc = (string) ($_POST['concentration'] ?? 'EDP');
            $occ = (string) ($_POST['occasion'] ?? 'SIGNATURE');
            $colTag = (string) ($_POST['collection_tag'] ?? 'NEW_ARRIVAL');
            $topNote = trim((string) ($_POST['note_top'] ?? ''));
            $heartNote = trim((string) ($_POST['note_heart'] ?? ''));
            $baseNote = trim((string) ($_POST['note_base'] ?? ''));
            $resetImg = !empty($_POST['reset_image']);

            $mls = (array) ($_POST['variant_ml'] ?? []);
            $kesList = (array) ($_POST['variant_kes'] ?? []);
            $compList = (array) ($_POST['variant_compare_kes'] ?? []);
            $stocks = (array) ($_POST['variant_stock'] ?? []);

            $allowedCats = ['PERFUME','FRAGRANCE_SPRAY','BODY_MIST','BODY_CREAM','ATOMIZER','DISCOVERY_SET'];
            $allowedGenders = ['WOMEN','MEN','UNISEX'];
            $allowedScents = ['FLORAL','WOODY','AMBER_OUD','FRESH_CITRUS','GOURMAND','MUSK'];
            $allowedConcs = ['EXTRAIT','EDP','EDT','MIST_SPRAY'];
            $allowedOccs = ['SIGNATURE','EVENING','TRAVEL_GIFT'];
            $allowedCols = ['BEST_SELLER','NEW_ARRIVAL','ON_SALE','TRAVEL_KIT'];

            if ($pid <= 0 || $name === '' || $desc === '' || !in_array($cat, $allowedCats, true) || !in_array($gender, $allowedGenders, true) || !in_array($scent, $allowedScents, true) || !in_array($conc, $allowedConcs, true) || !in_array($occ, $allowedOccs, true) || !in_array($colTag, $allowedCols, true)) {
                $error = 'Invalid product fields submitted.';
            } else {
                $newImgUrl = null;
                if (!empty($_FILES['image']['tmp_name']) && ($_FILES['image']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
                    if ((int) $_FILES['image']['size'] <= 3 * 1024 * 1024) {
                        $finfo = finfo_open(FILEINFO_MIME_TYPE);
                        $mime = $finfo ? finfo_file($finfo, $_FILES['image']['tmp_name']) : '';
                        if ($finfo) finfo_close($finfo);
                        $extMap = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
                        if (isset($extMap[$mime])) {
                            $upDir = dirname(__DIR__, 3) . '/assets/images/products/uploads';
                            if (!is_dir($upDir)) mkdir($upDir, 0755, true);
                            $fname = bin2hex(random_bytes(12)) . '.' . $extMap[$mime];
                            if (move_uploaded_file($_FILES['image']['tmp_name'], $upDir . '/' . $fname)) {
                                $newImgUrl = '/assets/images/products/uploads/' . $fname;
                            }
                        } else {
                            $error = 'Photo must be JPG, PNG, or WebP.';
                        }
                    } else {
                        $error = 'Photo must be under 3 MB.';
                    }
                }

                if ($error === '') {
                    $pdo->beginTransaction();
                    $notesJson = json_encode(['top' => $topNote, 'heart' => $heartNote, 'base' => $baseNote], JSON_UNESCAPED_UNICODE);
                    $updP = $pdo->prepare('UPDATE products SET name = ?, subtitle = ?, description = ?, category = ?, gender = ?, scent_family = ?, concentration = ?, occasion = ?, collection_tag = ?, scent_profile_json = ? WHERE id = ?');
                    $updP->execute([$name, $subtitle, $desc, $cat, $gender, $scent, $conc, $occ, $colTag, $notesJson, $pid]);

                    if ($resetImg) {
                        $pdo->prepare('DELETE FROM product_images WHERE product_id = ?')->execute([$pid]);
                    } elseif ($newImgUrl !== null) {
                        $pdo->prepare('DELETE FROM product_images WHERE product_id = ?')->execute([$pid]);
                        $pdo->prepare('INSERT INTO product_images (product_id, url, alt, sort_order) VALUES (?, ?, ?, 0)')->execute([$pid, $newImgUrl, $name]);
                    }

                    // Sync ml variants: update matching volume_ml or insert new
                    $rate = max(1, (int) env_val('KES_PER_USD', '129'));
                    $existingStmt = $pdo->prepare('SELECT id, volume_ml FROM product_variants WHERE product_id = ?');
                    $existingStmt->execute([$pid]);
                    $existingByMl = [];
                    foreach ($existingStmt->fetchAll() as $ev) {
                        $existingByMl[(int) $ev['volume_ml']] = (int) $ev['id'];
                    }

                    $keptIds = [];
                    foreach ($mls as $i => $mlRaw) {
                        $ml = max(2, (int) $mlRaw);
                        $pKes = max(100, (int) ($kesList[$i] ?? 5000));
                        $cKes = !empty($compList[$i]) ? max($pKes + 100, (int) $compList[$i]) : null;
                        $pUsd = max(100, (int) round(($pKes / $rate) * 100));
                        $cUsd = $cKes ? max(100, (int) round(($cKes / $rate) * 100)) : null;
                        $stQty = max(0, (int) ($stocks[$i] ?? 20));

                        if (isset($existingByMl[$ml])) {
                            $vid = $existingByMl[$ml];
                            $pdo->prepare('UPDATE product_variants SET label = ?, price_kes = ?, compare_at_kes = ?, price_usd_cents = ?, compare_at_usd_cents = ?, stock_qty = ? WHERE id = ?')
                                ->execute([$ml . ' ml', $pKes, $cKes, $pUsd, $cUsd, $stQty, $vid]);
                            $keptIds[] = $vid;
                        } else {
                            $sku = 'WA_' . $pid . '_' . $ml . '_' . strtoupper(bin2hex(random_bytes(2)));
                            $pdo->prepare('INSERT INTO product_variants (product_id, label, volume_ml, sku, price_kes, compare_at_kes, price_usd_cents, compare_at_usd_cents, stock_qty) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)')
                                ->execute([$pid, $ml . ' ml', $ml, $sku, $pKes, $cKes, $pUsd, $cUsd, $stQty]);
                            $keptIds[] = (int) $pdo->lastInsertId();
                        }
                    }

                    // Remove deleted variants only if not referenced by past orders
                    foreach ($existingByMl as $vid) {
                        if (!in_array($vid, $keptIds, true)) {
                            $refChk = $pdo->prepare('SELECT COUNT(*) FROM order_items WHERE variant_id = ?');
                            $refChk->execute([$vid]);
                            if ((int) $refChk->fetchColumn() === 0) {
                                $pdo->prepare('DELETE FROM product_variants WHERE id = ?')->execute([$vid]);
                            }
                        }
                    }

                    $pdo->commit();
                    audit_log((int) $user['id'], 'ADMIN_PRODUCT_UPDATE', 'product', (string) $pid);
                    $notice = 'Fragrance "' . $name . '" updated.';
                }
            }
        } elseif ($action === 'delete_product') {
            $pid = (int) ($_POST['product_id'] ?? 0);
            if ($pid > 0) {
                $ordRef = $pdo->prepare('SELECT COUNT(*) FROM order_items oi JOIN product_variants pv ON pv.id = oi.variant_id WHERE pv.product_id = ?');
                $ordRef->execute([$pid]);
                if ((int) $ordRef->fetchColumn() > 0) {
                    $pdo->prepare('UPDATE products SET is_active = 0 WHERE id = ?')->execute([$pid]);
                    audit_log((int) $user['id'], 'ADMIN_PRODUCT_ARCHIVE', 'product', (string) $pid);
                    $notice = 'Fragrance has existing orders, so it was archived (hidden from Shop) to preserve order history.';
                } else {
                    $pdo->prepare('DELETE FROM products WHERE id = ?')->execute([$pid]);
                    audit_log((int) $user['id'], 'ADMIN_PRODUCT_DELETE', 'product', (string) $pid);
                    $notice = 'Fragrance permanently deleted from catalog.';
                }
            }
        }
    } catch (Throwable $e) {
        if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
        $error = 'Database error while saving changes.';
    }
}

// Fetch operational metrics & module datasets
$dbReady = true;
$orders = [];
$products = [];
$variants = [];
$customers = [];
$subscribers = [];
$messages = [];
$auditLogs = [];
$kpi = ['rev_kes' => 0, 'to_pack' => 0, 'low_stock' => 0, 'customers' => 0];

try {
    $pdo = db();
    $orders = $pdo->query("SELECT o.*, u.email, u.full_name, u.phone FROM orders o JOIN users u ON u.id = o.user_id ORDER BY o.created_at DESC LIMIT 100")->fetchAll();
    foreach ($orders as &$ord) {
        $iStmt = $pdo->prepare('SELECT * FROM order_items WHERE order_id = ?');
        $iStmt->execute([(int) $ord['id']]);
        $ord['items'] = $iStmt->fetchAll();
        $addr = json_decode((string) $ord['shipping_address_json'], true) ?: [];
        $ord['address_text'] = trim(($addr['street'] ?? '') . ', ' . ($addr['city'] ?? ''), ', ');
        $ord['phone'] = $addr['phone'] ?? $ord['phone'];
        if (in_array($ord['status'], ['PAID', 'PENDING'], true)) $kpi['to_pack']++;
        if ($ord['status'] !== 'CANCELLED' && $ord['currency'] === 'KES') {
            $kpi['rev_kes'] += (int) round(((int) $ord['total_minor']) / 100);
        }
    }
    unset($ord);

    $products = $pdo->query("SELECT p.*, (SELECT url FROM product_images pi WHERE pi.product_id = p.id ORDER BY pi.sort_order ASC LIMIT 1) AS primary_image, (SELECT COUNT(*) FROM product_variants pv WHERE pv.product_id = p.id) AS variant_count FROM products p ORDER BY p.id DESC")->fetchAll();
    $variants = $pdo->query("SELECT pv.*, p.name AS product_name, p.category FROM product_variants pv JOIN products p ON p.id = pv.product_id ORDER BY pv.stock_qty ASC, p.name ASC")->fetchAll();
    $varsByProd = [];
    foreach ($variants as $v) {
        if ((int) $v['stock_qty'] <= 5) $kpi['low_stock']++;
        $varsByProd[(int) $v['product_id']][] = $v;
    }
    foreach ($products as &$prod) {
        $prod['variants'] = $varsByProd[(int) $prod['id']] ?? [];
    }
    unset($prod);

    // Chart datasets: Scent Family Pie & Category Stock Bar
    $scentCounts = [];
    $catStock = [];
    foreach ($products as $p) {
        $sf = str_replace('_', ' ', (string) $p['scent_family']);
        $scentCounts[$sf] = ($scentCounts[$sf] ?? 0) + 1;
        $ct = str_replace('_', ' ', (string) $p['category']);
        $sumStock = 0;
        foreach ($p['variants'] as $pv) $sumStock += (int) $pv['stock_qty'];
        $catStock[$ct] = ($catStock[$ct] ?? 0) + $sumStock;
    }

    $customers = $pdo->query("SELECT u.id, u.full_name, u.email, u.phone, u.created_at, COUNT(o.id) AS order_count FROM users u LEFT JOIN orders o ON o.user_id = u.id WHERE u.role = 'CUSTOMER' GROUP BY u.id ORDER BY u.created_at DESC LIMIT 100")->fetchAll();
    $kpi['customers'] = count($customers);
    $subscribers = $pdo->query("SELECT * FROM newsletter_subscribers ORDER BY created_at DESC LIMIT 200")->fetchAll();
    $messages = $pdo->query("SELECT * FROM contact_messages ORDER BY created_at DESC LIMIT 50")->fetchAll();
    $auditLogs = $pdo->query("SELECT * FROM audit_logs ORDER BY created_at DESC LIMIT 40")->fetchAll();
} catch (Throwable $e) {
    $dbReady = false;
}

$statusFilter = (string) ($_GET['status'] ?? 'ALL');
$filteredOrders = $statusFilter === 'ALL'
    ? $orders
    : array_values(array_filter($orders, fn($o) => $o['status'] === $statusFilter));
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>WanaAsili Admin Workspace</title>
  <link rel="icon" href="/assets/images/brand/wanaasili-logo.jpeg" type="image/jpeg">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Hedvig+Letters+Serif&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="/assets/css/tokens.css">
  <link rel="stylesheet" href="/assets/css/admin.css">
</head>
<body>
<div class="adm-shell">
  <!-- Left Sidebar -->
  <aside class="adm-sidebar" data-adm-sidebar>
    <div>
      <div class="adm-brand">
        <img src="/assets/images/brand/wanaasili-logo.jpeg" alt="WanaAsili">
        <div>
          <div style="font-family:var(--font-serif);font-size:1rem;">WanaAsili</div>
          <div style="font-size:0.7rem;color:var(--ink-muted);">Admin Workspace</div>
        </div>
      </div>

      <nav class="adm-nav" aria-label="Admin Modules">
        <a href="/wasiliadmin?tab=overview" class="adm-nav-link<?= $tab === 'overview' ? ' is-active' : '' ?>">
          <span>Overview</span>
        </a>
        <a href="/wasiliadmin?tab=orders" class="adm-nav-link<?= $tab === 'orders' ? ' is-active' : '' ?>">
          <span>Orders &amp; Fulfillment</span>
          <?php if ($kpi['to_pack'] > 0): ?><span class="adm-badge"><?= $kpi['to_pack'] ?></span><?php endif; ?>
        </a>
        <a href="/wasiliadmin?tab=catalog" class="adm-nav-link<?= $tab === 'catalog' ? ' is-active' : '' ?>">
          <span>Catalog &amp; ml Variants</span>
        </a>
        <a href="/wasiliadmin?tab=inventory" class="adm-nav-link<?= $tab === 'inventory' ? ' is-active' : '' ?>">
          <span>Inventory &amp; Restock</span>
          <?php if ($kpi['low_stock'] > 0): ?><span class="adm-badge"><?= $kpi['low_stock'] ?></span><?php endif; ?>
        </a>
        <a href="/wasiliadmin?tab=customers" class="adm-nav-link<?= $tab === 'customers' ? ' is-active' : '' ?>">
          <span>Customers &amp; Inbox</span>
        </a>
        <a href="/wasiliadmin?tab=settings" class="adm-nav-link<?= $tab === 'settings' ? ' is-active' : '' ?>">
          <span>Settings &amp; Security</span>
        </a>
      </nav>
    </div>

    <div style="border-top:1px solid var(--border-hairline);padding-top:14px;font-size:0.8125rem;">
      <div style="color:var(--ink-muted);margin-bottom:8px;overflow:hidden;text-overflow:ellipsis;"><?= e($user['email']) ?></div>
      <div style="display:flex;gap:8px;">
        <a href="/shop" class="btn-outline" style="flex:1;padding:6px 10px;">Storefront</a>
        <a href="/logout" class="btn-outline" style="padding:6px 10px;">Out</a>
      </div>
    </div>
  </aside>

  <!-- Main Workspace -->
  <div class="adm-main">
    <header class="adm-topbar">
      <div style="display:flex;align-items:center;gap:12px;flex:1;">
        <button type="button" class="adm-mobile-btn" data-adm-menu-btn>Menu</button>
        <input type="search" class="adm-search" data-adm-search placeholder="Quick filter table (press / or Ctrl+K)..." aria-label="Quick search">
      </div>
      <button type="button" class="btn-primary" data-open-add-product>+ Add Fragrance</button>
    </header>

    <main class="adm-content">
      <?php if (!$dbReady): ?>
        <div class="adm-panel" style="border-color:var(--wa-plum);background:var(--wa-blush);">
          <strong>Database Not Connected:</strong> Import <code>sql/schema.sql</code> and <code>sql/seed.sql</code> in cPanel phpMyAdmin and configure <code>.env</code> to manage live orders &amp; stock.
        </div>
      <?php endif; ?>
      <?php if ($notice !== ''): ?>
        <div class="adm-panel" style="border-color:var(--wa-gold);background:var(--wa-blush);padding:12px 16px;"><?= e($notice) ?></div>
      <?php endif; ?>
      <?php if ($error !== ''): ?>
        <div class="adm-panel" style="border-color:var(--wa-plum);background:#FEE2E2;color:#991B1B;padding:12px 16px;"><?= e($error) ?></div>
      <?php endif; ?>

      <?php if ($tab === 'overview'): ?>
        <div class="kpi-grid">
          <div class="kpi-card">
            <div class="kpi-label">Total Revenue (KES)</div>
            <div class="kpi-value">KES <?= number_format($kpi['rev_kes']) ?></div>
            <div class="kpi-sub">Active non-cancelled orders</div>
          </div>
          <div class="kpi-card">
            <div class="kpi-label">Orders to Pack</div>
            <div class="kpi-value"><?= $kpi['to_pack'] ?></div>
            <div class="kpi-sub">Pending &amp; Paid queue</div>
          </div>
          <div class="kpi-card">
            <div class="kpi-label">Low Stock Alerts</div>
            <div class="kpi-value"><?= $kpi['low_stock'] ?></div>
            <div class="kpi-sub">Variants with &le; 5 bottles</div>
          </div>
          <div class="kpi-card">
            <div class="kpi-label">Customers</div>
            <div class="kpi-value"><?= $kpi['customers'] ?></div>
            <div class="kpi-sub"><?= count($subscribers) ?> Club subscribers</div>
          </div>
        </div>

        <div class="adm-grid-2">
          <!-- Pie / Donut Chart: Scent Family Mix -->
          <div class="adm-panel">
            <div class="adm-panel-head">
              <h2 class="adm-h2">Catalog by Scent Family</h2>
              <span style="font-size:0.75rem;color:var(--ink-muted);"><?= count($products) ?> fragrances</span>
            </div>
            <?php
              $palette = ['#55145F', '#BC7E02', '#8E3B9B', '#C89828', '#3B0C42', '#D977A6'];
              $totalScent = max(1, array_sum($scentCounts ?? []));
              $r = 62; $circ = 2 * M_PI * $r; $offset = 0; $ci = 0;
            ?>
            <div class="chart-wrap">
              <svg width="168" height="168" viewBox="0 0 168 168" role="img" aria-label="Scent Family Pie Chart">
                <circle cx="84" cy="84" r="<?= $r ?>" fill="none" stroke="var(--wa-blush)" stroke-width="26"/>
                <?php foreach (($scentCounts ?? []) as $sfName => $cnt):
                  $dash = ($cnt / $totalScent) * $circ;
                  $col = $palette[$ci % count($palette)];
                ?>
                  <circle cx="84" cy="84" r="<?= $r ?>" fill="none" stroke="<?= $col ?>" stroke-width="26"
                    stroke-dasharray="<?= number_format($dash, 2, '.', '') ?> <?= number_format($circ, 2, '.', '') ?>"
                    stroke-dashoffset="-<?= number_format($offset, 2, '.', '') ?>"
                    transform="rotate(-90 84 84)"/>
                <?php $offset += $dash; $ci++; endforeach; ?>
                <text x="84" y="80" text-anchor="middle" font-family="Georgia,serif" font-size="22" fill="var(--ink-primary)"><?= count($products) ?></text>
                <text x="84" y="98" text-anchor="middle" font-size="10" fill="var(--ink-muted)">SCENTS</text>
              </svg>
              <div class="chart-legend">
                <?php $ci = 0; foreach (($scentCounts ?? []) as $sfName => $cnt):
                  $pct = (int) round(($cnt / $totalScent) * 100);
                  $col = $palette[$ci % count($palette)];
                ?>
                  <div class="chart-legend-row">
                    <span style="display:inline-flex;align-items:center;gap:8px;"><span class="chart-swatch" style="background:<?= $col ?>;"></span><?= e($sfName) ?></span>
                    <strong><?= $pct ?>% (<?= $cnt ?>)</strong>
                  </div>
                <?php $ci++; endforeach; ?>
              </div>
            </div>
          </div>

          <!-- Bar Graph: Bottle Stock by Product Type -->
          <div class="adm-panel">
            <div class="adm-panel-head">
              <h2 class="adm-h2">Bottle Stock by Category</h2>
              <a href="/wasiliadmin?tab=inventory" style="font-size:0.8125rem;color:var(--wa-plum);">Manage &rarr;</a>
            </div>
            <?php $maxBar = max(1, !empty($catStock) ? max($catStock) : 1); ?>
            <div class="bar-chart" role="img" aria-label="Stock by Category Bar Graph">
              <?php foreach (($catStock ?? []) as $catName => $qty):
                $hPct = max(8, (int) round(($qty / $maxBar) * 100));
              ?>
                <div class="bar-col" title="<?= e($catName . ': ' . $qty . ' bottles') ?>">
                  <span class="bar-val"><?= $qty ?></span>
                  <div class="bar-fill" style="height:<?= $hPct ?>%;"></div>
                  <span class="bar-lbl"><?= e($catName) ?></span>
                </div>
              <?php endforeach; ?>
            </div>
          </div>
        </div>

        <div class="adm-grid-2">
          <div class="adm-panel">
            <div class="adm-panel-head">
              <h2 class="adm-h2">Orders Waiting for Action</h2>
              <a href="/wasiliadmin?tab=orders" style="font-size:0.8125rem;color:var(--wa-plum);">All orders &rarr;</a>
            </div>
            <table class="adm-table">
              <thead><tr><th>Order</th><th>Customer</th><th>Status</th><th>Action</th></tr></thead>
              <tbody>
                <?php foreach (array_slice($orders, 0, 6) as $o): ?>
                  <tr data-searchable-row="<?= e($o['order_number'] . ' ' . $o['email'] . ' ' . $o['full_name']) ?>">
                    <td><?= e($o['order_number']) ?></td>
                    <td><?= e($o['full_name']) ?></td>
                    <td><span class="status-pill"><?= e($o['status']) ?></span></td>
                    <td><button type="button" class="btn-outline" style="padding:4px 10px;" data-open-order="<?= e(json_encode($o, JSON_UNESCAPED_UNICODE)) ?>">View</button></td>
                  </tr>
                <?php endforeach; ?>
                <?php if (empty($orders)): ?><tr><td colspan="4" style="color:var(--ink-muted);">No orders yet.</td></tr><?php endif; ?>
              </tbody>
            </table>
          </div>

          <div class="adm-panel">
            <div class="adm-panel-head">
              <h2 class="adm-h2">Lowest Stock Variants</h2>
              <a href="/wasiliadmin?tab=inventory" style="font-size:0.8125rem;color:var(--wa-plum);">Restock &rarr;</a>
            </div>
            <table class="adm-table">
              <thead><tr><th>Fragrance</th><th>Size</th><th>Stock</th></tr></thead>
              <tbody>
                <?php foreach (array_slice($variants, 0, 6) as $v):
                  $q = (int) $v['stock_qty'];
                  $cls = $q === 0 ? 'is-danger' : ($q <= 5 ? 'is-warn' : 'is-ok');
                ?>
                  <tr data-searchable-row="<?= e($v['product_name'] . ' ' . $v['sku']) ?>">
                    <td><?= e($v['product_name']) ?></td>
                    <td><?= e($v['label']) ?></td>
                    <td><span class="status-pill <?= $cls ?>"><?= $q ?> left</span></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>

      <?php elseif ($tab === 'orders'): ?>
        <div class="adm-panel">
          <div class="adm-panel-head">
            <h2 class="adm-h2">Orders &amp; Fulfillment</h2>
          </div>
          <div class="adm-tabs">
            <?php foreach (['ALL', 'PENDING', 'PAID', 'PROCESSING', 'SHIPPED', 'DELIVERED', 'CANCELLED'] as $st): ?>
              <a href="/wasiliadmin?tab=orders&amp;status=<?= $st ?>" class="adm-tab<?= $statusFilter === $st ? ' is-active' : '' ?>"><?= $st ?></a>
            <?php endforeach; ?>
          </div>
          <div style="overflow-x:auto;">
            <table class="adm-table">
              <thead><tr><th>Order #</th><th>Customer</th><th>Phone</th><th>Total</th><th>Status</th><th>Update</th><th>Details</th></tr></thead>
              <tbody>
                <?php foreach ($filteredOrders as $o): ?>
                  <tr data-searchable-row="<?= e($o['order_number'] . ' ' . $o['email'] . ' ' . $o['phone'] . ' ' . $o['payment_reference']) ?>">
                    <td><strong><?= e($o['order_number']) ?></strong></td>
                    <td><?= e($o['full_name']) ?><div style="font-size:0.75rem;color:var(--ink-muted);"><?= e($o['email']) ?></div></td>
                    <td><?= e((string) $o['phone']) ?></td>
                    <td><?= e($o['currency']) ?> <?= number_format(((int) $o['total_minor']) / 100, 2) ?></td>
                    <td><span class="status-pill"><?= e($o['status']) ?></span></td>
                    <td>
                      <form method="POST" action="/wasiliadmin?tab=orders&amp;status=<?= e($statusFilter) ?>" style="display:flex;gap:6px;">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="update_order_status">
                        <input type="hidden" name="order_id" value="<?= (int) $o['id'] ?>">
                        <select name="status" class="adm-input" style="padding:4px 8px;width:auto;">
                          <?php foreach (['PENDING','PAID','PROCESSING','SHIPPED','DELIVERED','CANCELLED'] as $st): ?>
                            <option value="<?= $st ?>"<?= $o['status'] === $st ? ' selected' : '' ?>><?= $st ?></option>
                          <?php endforeach; ?>
                        </select>
                        <button type="submit" class="btn-outline" style="padding:4px 10px;">Save</button>
                      </form>
                    </td>
                    <td><button type="button" class="btn-primary" style="padding:5px 10px;" data-open-order="<?= e(json_encode($o, JSON_UNESCAPED_UNICODE)) ?>">Pack</button></td>
                  </tr>
                <?php endforeach; ?>
                <?php if (empty($filteredOrders)): ?><tr><td colspan="7" style="color:var(--ink-muted);">No orders match this status.</td></tr><?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>

      <?php elseif ($tab === 'catalog'): ?>
        <div class="adm-panel">
          <div class="adm-panel-head">
            <h2 class="adm-h2">Fragrance Catalog</h2>
            <button type="button" class="btn-primary" data-open-add-product>+ Add Fragrance</button>
          </div>
          <div style="overflow-x:auto;">
            <table class="adm-table">
              <thead><tr><th>Preview</th><th>Name</th><th>Type / Gender</th><th>Scent Family</th><th>Sizes &amp; Price</th><th>Actions</th></tr></thead>
              <tbody>
                <?php foreach ($products as $p):
                  $minKes = !empty($p['variants']) ? min(array_column($p['variants'], 'price_kes')) : 0;
                ?>
                  <tr data-searchable-row="<?= e($p['name'] . ' ' . $p['category'] . ' ' . $p['scent_family']) ?>">
                    <td><img src="<?= e(product_image_url($p['primary_image'] ?? null, $p['category'] ?? null)) ?>" alt="" style="width:44px;height:54px;object-fit:cover;background:var(--bg-media);"></td>
                    <td><strong><?= e($p['name']) ?></strong><div style="font-size:0.75rem;color:var(--ink-muted);"><?= e((string) $p['subtitle']) ?></div></td>
                    <td><?= e(str_replace('_', ' ', $p['category'])) ?> · <?= e($p['gender']) ?></td>
                    <td><?= e(str_replace('_', ' ', $p['scent_family'])) ?></td>
                    <td><?= (int) $p['variant_count'] ?> sizes<div style="font-size:0.75rem;color:var(--ink-muted);">From KES <?= number_format((int) $minKes) ?></div></td>
                    <td>
                      <div style="display:flex;gap:6px;flex-wrap:wrap;">
                        <button type="button" class="btn-primary" style="padding:4px 10px;" data-open-edit-product="<?= e(json_encode($p, JSON_UNESCAPED_UNICODE)) ?>">Edit</button>
                        <form method="POST" action="/wasiliadmin?tab=catalog">
                          <?= csrf_field() ?>
                          <input type="hidden" name="action" value="toggle_product">
                          <input type="hidden" name="product_id" value="<?= (int) $p['id'] ?>">
                          <input type="hidden" name="is_active" value="<?= $p['is_active'] ? '0' : '1' ?>">
                          <button type="submit" class="btn-outline" style="padding:4px 10px;"><?= $p['is_active'] ? 'Hide' : 'Publish' ?></button>
                        </form>
                        <form method="POST" action="/wasiliadmin?tab=catalog" onsubmit="return confirm('Delete this fragrance?');">
                          <?= csrf_field() ?>
                          <input type="hidden" name="action" value="delete_product">
                          <input type="hidden" name="product_id" value="<?= (int) $p['id'] ?>">
                          <button type="submit" class="btn-outline" style="padding:4px 10px;color:#991B1B;border-color:#FCA5A5;">Delete</button>
                        </form>
                      </div>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>

      <?php elseif ($tab === 'inventory'): ?>
        <div class="adm-panel">
          <div class="adm-panel-head">
            <h2 class="adm-h2">Inline Inventory &amp; Pricing Restock</h2>
          </div>
          <div style="overflow-x:auto;">
            <table class="adm-table">
              <thead><tr><th>Fragrance</th><th>Size</th><th>SKU</th><th>Status</th><th>Price (KES)</th><th>Stock</th><th>Save</th></tr></thead>
              <tbody>
                <?php foreach ($variants as $v):
                  $q = (int) $v['stock_qty'];
                  $cls = $q === 0 ? 'is-danger' : ($q <= 5 ? 'is-warn' : 'is-ok');
                  $lbl = $q === 0 ? 'Out of Stock' : ($q <= 5 ? 'Low' : 'Healthy');
                ?>
                  <tr data-searchable-row="<?= e($v['product_name'] . ' ' . $v['sku'] . ' ' . $v['label']) ?>">
                    <td><?= e($v['product_name']) ?></td>
                    <td><?= e($v['label']) ?></td>
                    <td style="font-size:0.75rem;color:var(--ink-muted);"><?= e($v['sku']) ?></td>
                    <td><span class="status-pill <?= $cls ?>"><?= $lbl ?></span></td>
                    <form method="POST" action="/wasiliadmin?tab=inventory">
                      <?= csrf_field() ?>
                      <input type="hidden" name="action" value="update_stock">
                      <input type="hidden" name="variant_id" value="<?= (int) $v['id'] ?>">
                      <td><input type="number" name="price_kes" value="<?= (int) $v['price_kes'] ?>" min="100" class="adm-input" style="width:110px;"></td>
                      <td><input type="number" name="stock_qty" value="<?= $q ?>" min="0" class="adm-input" style="width:84px;"></td>
                      <td><button type="submit" class="btn-primary">Save</button></td>
                    </form>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>

      <?php elseif ($tab === 'customers'): ?>
        <div class="adm-grid-2">
          <div class="adm-panel">
            <div class="adm-panel-head">
              <h2 class="adm-h2">Registered Customers</h2>
            </div>
            <table class="adm-table">
              <thead><tr><th>Name</th><th>Phone</th><th>Orders</th></tr></thead>
              <tbody>
                <?php foreach ($customers as $c): ?>
                  <tr data-searchable-row="<?= e($c['full_name'] . ' ' . $c['email'] . ' ' . $c['phone']) ?>">
                    <td><?= e($c['full_name']) ?><div style="font-size:0.75rem;color:var(--ink-muted);"><?= e($c['email']) ?></div></td>
                    <td><?= e((string) ($c['phone'] ?? '—')) ?></td>
                    <td><?= (int) $c['order_count'] ?></td>
                  </tr>
                <?php endforeach; ?>
                <?php if (empty($customers)): ?><tr><td colspan="3" style="color:var(--ink-muted);">No customers yet.</td></tr><?php endif; ?>
              </tbody>
            </table>
          </div>

          <div class="adm-panel">
            <div class="adm-panel-head">
              <h2 class="adm-h2">WanaAsili Club (<?= count($subscribers) ?>)</h2>
              <a href="/api/admin/export-subscribers.php" class="btn-outline">Export CSV</a>
            </div>
            <table class="adm-table">
              <thead><tr><th>Email</th><th>Joined</th></tr></thead>
              <tbody>
                <?php foreach (array_slice($subscribers, 0, 12) as $s): ?>
                  <tr><td><?= e($s['email']) ?></td><td><?= e(substr((string) $s['created_at'], 0, 10)) ?></td></tr>
                <?php endforeach; ?>
                <?php if (empty($subscribers)): ?><tr><td colspan="2" style="color:var(--ink-muted);">No subscribers yet.</td></tr><?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>

        <div class="adm-panel">
          <div class="adm-panel-head"><h2 class="adm-h2">Contact Inquiries</h2></div>
          <table class="adm-table">
            <thead><tr><th>From</th><th>Subject</th><th>Message</th><th>Date</th></tr></thead>
            <tbody>
              <?php foreach ($messages as $m): ?>
                <tr>
                  <td><?= e($m['name']) ?><div style="font-size:0.75rem;color:var(--ink-muted);"><?= e($m['email']) ?></div></td>
                  <td><?= e($m['subject']) ?></td>
                  <td><?= e($m['message']) ?></td>
                  <td style="white-space:nowrap;"><?= e(substr((string) $m['created_at'], 0, 10)) ?></td>
                </tr>
              <?php endforeach; ?>
              <?php if (empty($messages)): ?><tr><td colspan="4" style="color:var(--ink-muted);">No inquiries yet.</td></tr><?php endif; ?>
            </tbody>
          </table>
        </div>

      <?php else: ?>
        <div class="adm-grid-2">
          <div class="adm-panel">
            <div class="adm-panel-head"><h2 class="adm-h2">Store &amp; Gateway Status</h2></div>
            <table class="adm-table">
              <tbody>
                <tr><td>Admin Path</td><td><code>/wasiliadmin</code> (Obscured RBAC Route)</td></tr>
                <tr><td>Primary Currency</td><td>KES (Toggleable with USD at 1 USD = <?= e(env_val('KES_PER_USD', '129')) ?> KES)</td></tr>
                <tr><td>Paystack Gateway</td><td><span class="status-pill <?= PaystackService::isConfigured() ? 'is-ok' : 'is-warn' ?>"><?= PaystackService::isConfigured() ? 'Live / Configured' : 'Sandbox Ready (Add keys in .env)' ?></span></td></tr>
                <tr><td>Security Controls</td><td>PDO Prepared · CSRF · Argon2/Bcrypt · CSP · Anti-IDOR</td></tr>
              </tbody>
            </table>
          </div>
          <div class="adm-panel">
            <div class="adm-panel-head"><h2 class="adm-h2">Recent Audit Log</h2></div>
            <table class="adm-table">
              <thead><tr><th>Action</th><th>Target</th><th>IP</th></tr></thead>
              <tbody>
                <?php foreach (array_slice($auditLogs, 0, 10) as $log): ?>
                  <tr><td><?= e($log['action']) ?></td><td><?= e((string) $log['target_type']) ?> #<?= e((string) $log['target_id']) ?></td><td><?= e((string) $log['ip_address']) ?></td></tr>
                <?php endforeach; ?>
                <?php if (empty($auditLogs)): ?><tr><td colspan="3" style="color:var(--ink-muted);">No audit entries yet.</td></tr><?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      <?php endif; ?>
    </main>
  </div>
</div>

<!-- Slide-Over Order & Packing Slip Drawer -->
<div class="adm-drawer-backdrop" data-order-drawer-backdrop>
  <div class="adm-drawer">
    <div style="display:flex;justify-content:flex-end;margin-bottom:12px;" class="no-print">
      <button type="button" class="btn-outline" data-drawer-close>Close</button>
    </div>
    <div data-order-drawer-body></div>
  </div>
</div>

<!-- Slide-Over Add Fragrance Drawer (Multi-Size ml Builder) -->
<div class="adm-drawer-backdrop" data-add-product-backdrop>
  <div class="adm-drawer">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;">
      <h2 class="adm-h2">Add New Fragrance</h2>
      <button type="button" class="btn-outline" data-drawer-close>Close</button>
    </div>
    <form method="POST" action="/wasiliadmin?tab=catalog" enctype="multipart/form-data" style="display:flex;flex-direction:column;gap:12px;">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="create_product">
      <div><label class="kpi-label">Fragrance Name</label><input class="adm-input" name="name" required></div>
      <div><label class="kpi-label">Subtitle</label><input class="adm-input" name="subtitle" placeholder="e.g. Velvet Oud &amp; Vanilla"></div>
      <div class="adm-grid-2">
        <div><label class="kpi-label">Type</label>
          <select class="adm-input" name="category">
            <option value="PERFUME">Perfume</option><option value="FRAGRANCE_SPRAY">Fragrance Spray</option>
            <option value="BODY_MIST">Body Mist</option><option value="BODY_CREAM">Body Cream</option>
            <option value="ATOMIZER">Atomizer</option><option value="DISCOVERY_SET">Discovery Set</option>
          </select>
        </div>
        <div><label class="kpi-label">Gender</label>
          <select class="adm-input" name="gender"><option value="WOMEN">Women</option><option value="MEN">Men</option><option value="UNISEX">Unisex</option></select>
        </div>
      </div>
      <div class="adm-grid-2">
        <div><label class="kpi-label">Scent Family</label>
          <select class="adm-input" name="scent_family">
            <option value="FLORAL">Floral</option><option value="WOODY">Woody</option><option value="AMBER_OUD">Amber &amp; Oud</option>
            <option value="FRESH_CITRUS">Fresh &amp; Citrus</option><option value="GOURMAND">Gourmand</option><option value="MUSK">Musk</option>
          </select>
        </div>
        <div><label class="kpi-label">Concentration</label>
          <select class="adm-input" name="concentration"><option value="EDP">Eau de Parfum</option><option value="EXTRAIT">Extrait</option><option value="EDT">EDT</option><option value="MIST_SPRAY">Mist/Spray</option></select>
        </div>
      </div>
      <div><label class="kpi-label">Occasion</label>
        <select class="adm-input" name="occasion"><option value="SIGNATURE">Signature / Daily</option><option value="EVENING">Evening / Date Night</option><option value="TRAVEL_GIFT">Travel &amp; Gift</option></select>
      </div>
      <div class="adm-grid-2">
        <div><label class="kpi-label">Top Notes</label><input class="adm-input" name="note_top" placeholder="Bergamot, Neroli"></div>
        <div><label class="kpi-label">Heart Notes</label><input class="adm-input" name="note_heart" placeholder="Rose, Jasmine"></div>
      </div>
      <div><label class="kpi-label">Base Notes</label><input class="adm-input" name="note_base" placeholder="Oud, Sandalwood, Musk"></div>
      <div><label class="kpi-label">Description</label><textarea class="adm-input" name="description" rows="2" required></textarea></div>
      <div><label class="kpi-label">Bottle Photo (Optional — defaults to category SVG)</label><input class="adm-input" type="file" name="image" accept="image/jpeg,image/png,image/webp"></div>

      <div style="border-top:1px solid var(--border-hairline);padding-top:12px;">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;">
          <span class="kpi-label" style="margin:0;">Bottle Sizes (ml) &amp; Pricing</span>
          <button type="button" class="btn-outline" style="padding:4px 10px;" data-add-variant-row>+ Add Size</button>
        </div>
        <div data-variant-rows>
          <div style="display:grid;grid-template-columns:1fr 1fr 1fr auto;gap:8px;margin-bottom:8px;">
            <input class="adm-input" type="number" name="variant_ml[]" value="50" min="2" required>
            <input class="adm-input" type="number" name="variant_kes[]" value="6500" min="100" required>
            <input class="adm-input" type="number" name="variant_stock[]" value="25" min="0" required>
            <span style="width:30px;"></span>
          </div>
        </div>
      </div>

      <button type="submit" class="btn-primary" style="width:100%;padding:12px;">Save Fragrance</button>
    </form>
  </div>
</div>

<!-- Slide-Over Edit Fragrance Drawer (Full CRUD + Variant Sync + Photo Replace/Reset) -->
<div class="adm-drawer-backdrop" data-edit-product-backdrop>
  <div class="adm-drawer">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;">
      <h2 class="adm-h2">Edit Fragrance</h2>
      <button type="button" class="btn-outline" data-drawer-close>Close</button>
    </div>
    <form method="POST" action="/wasiliadmin?tab=catalog" enctype="multipart/form-data" data-edit-product-form style="display:flex;flex-direction:column;gap:12px;">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="update_product">
      <input type="hidden" name="product_id" value="">
      <div><label class="kpi-label">Fragrance Name</label><input class="adm-input" name="name" required></div>
      <div><label class="kpi-label">Subtitle</label><input class="adm-input" name="subtitle"></div>
      <div class="adm-grid-2">
        <div><label class="kpi-label">Type</label>
          <select class="adm-input" name="category">
            <option value="PERFUME">Perfume</option><option value="FRAGRANCE_SPRAY">Fragrance Spray</option>
            <option value="BODY_MIST">Body Mist</option><option value="BODY_CREAM">Body Cream</option>
            <option value="ATOMIZER">Atomizer</option><option value="DISCOVERY_SET">Discovery Set</option>
          </select>
        </div>
        <div><label class="kpi-label">Gender</label>
          <select class="adm-input" name="gender"><option value="WOMEN">Women</option><option value="MEN">Men</option><option value="UNISEX">Unisex</option></select>
        </div>
      </div>
      <div class="adm-grid-2">
        <div><label class="kpi-label">Scent Family</label>
          <select class="adm-input" name="scent_family">
            <option value="FLORAL">Floral</option><option value="WOODY">Woody</option><option value="AMBER_OUD">Amber &amp; Oud</option>
            <option value="FRESH_CITRUS">Fresh &amp; Citrus</option><option value="GOURMAND">Gourmand</option><option value="MUSK">Musk</option>
          </select>
        </div>
        <div><label class="kpi-label">Concentration</label>
          <select class="adm-input" name="concentration"><option value="EDP">Eau de Parfum</option><option value="EXTRAIT">Extrait</option><option value="EDT">EDT</option><option value="MIST_SPRAY">Mist/Spray</option></select>
        </div>
      </div>
      <div class="adm-grid-2">
        <div><label class="kpi-label">Occasion</label>
          <select class="adm-input" name="occasion"><option value="SIGNATURE">Signature / Daily</option><option value="EVENING">Evening / Date Night</option><option value="TRAVEL_GIFT">Travel &amp; Gift</option></select>
        </div>
        <div><label class="kpi-label">Collection</label>
          <select class="adm-input" name="collection_tag"><option value="BEST_SELLER">Best Seller</option><option value="NEW_ARRIVAL">New Arrival</option><option value="ON_SALE">On Sale</option><option value="TRAVEL_KIT">Travel Kit</option></select>
        </div>
      </div>
      <div class="adm-grid-2">
        <div><label class="kpi-label">Top Notes</label><input class="adm-input" name="note_top"></div>
        <div><label class="kpi-label">Heart Notes</label><input class="adm-input" name="note_heart"></div>
      </div>
      <div><label class="kpi-label">Base Notes</label><input class="adm-input" name="note_base"></div>
      <div><label class="kpi-label">Description</label><textarea class="adm-input" name="description" rows="2" required></textarea></div>
      <div>
        <label class="kpi-label">Replace Photo (JPG/PNG/WebP)</label>
        <input class="adm-input" type="file" name="image" accept="image/jpeg,image/png,image/webp">
        <label style="display:inline-flex;align-items:center;gap:6px;font-size:0.75rem;color:var(--ink-muted);margin-top:6px;">
          <input type="checkbox" name="reset_image" value="1"> Remove uploaded photo (revert to default SVG)
        </label>
      </div>

      <div style="border-top:1px solid var(--border-hairline);padding-top:12px;">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;">
          <span class="kpi-label" style="margin:0;">Sizes (ml), Price, Old Price &amp; Stock</span>
          <button type="button" class="btn-outline" style="padding:4px 10px;" data-add-edit-variant-row>+ Add Size</button>
        </div>
        <div data-edit-variant-rows></div>
      </div>

      <button type="submit" class="btn-primary" style="width:100%;padding:12px;">Update Fragrance</button>
    </form>
  </div>
</div>

<script src="/assets/js/admin.js" defer></script>
</body>
</html>
