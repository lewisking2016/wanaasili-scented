<?php
declare(strict_types=1);

$filters = [
    'q'              => trim((string) ($_GET['q'] ?? '')),
    'collection'     => trim((string) ($_GET['collection'] ?? '')),
    'categories'     => array_values(array_filter((array) ($_GET['cat'] ?? []))),
    'genders'        => array_values(array_filter((array) ($_GET['gender'] ?? []))),
    'volumes'        => array_values(array_filter((array) ($_GET['ml'] ?? []))),
    'scent_families' => array_values(array_filter((array) ($_GET['scent'] ?? []))),
    'concentrations' => array_values(array_filter((array) ($_GET['conc'] ?? []))),
    'occasions'      => array_values(array_filter((array) ($_GET['occ'] ?? []))),
    'price_band'     => trim((string) ($_GET['price'] ?? '')),
];

$activeCount = count($filters['categories'])
    + count($filters['genders'])
    + count($filters['volumes'])
    + count($filters['scent_families'])
    + count($filters['concentrations'])
    + count($filters['occasions'])
    + ($filters['price_band'] !== '' ? 1 : 0)
    + ($filters['q'] !== '' ? 1 : 0);

$products = ProductModel::filter($filters);
$currency = active_currency();

require __DIR__ . '/../layouts/header.php';
?>

<main class="page-main" style="padding-bottom:120px;">
  <div class="container">
    <!-- ARUM-exact Serif Category Strip -->
    <div class="shop-category-strip">
      <?php
      $collections = [
          'BEST_SELLER' => 'Best Seller',
          'NEW_ARRIVAL' => 'New Arrival',
          'ON_SALE'     => 'On Sale',
          'TRAVEL_KIT'  => 'Travel Kit',
      ];
      $idx = 0;
      foreach ($collections as $key => $label):
          if ($idx > 0) echo '<span class="shop-category-sep">/</span>';
          $active = $filters['collection'] === $key ? ' is-active' : '';
          $href = $filters['collection'] === $key ? '/shop' : '/shop?collection=' . urlencode($key);
      ?>
        <a href="<?= e($href) ?>" class="shop-category-link<?= $active ?>"><?= e($label) ?></a>
      <?php $idx++; endforeach; ?>
    </div>

    <!-- Live Name & Scent Note Search -->
    <form method="GET" action="/shop" class="shop-search-row">
      <?php if ($filters['collection'] !== ''): ?>
        <input type="hidden" name="collection" value="<?= e($filters['collection']) ?>">
      <?php endif; ?>
      <div style="display:flex;gap:8px;flex:1;max-width:440px;">
        <input
          type="search"
          name="q"
          value="<?= e($filters['q']) ?>"
          placeholder="Search by perfume name or note (e.g. Subh, Oud, Rose)..."
          class="shop-search-input"
          aria-label="Search fragrances"
        >
        <button type="submit" class="btn-outline" style="padding:8px 16px;">Search</button>
      </div>
      <div style="font-size:0.8125rem;color:var(--ink-muted);white-space:nowrap;">
        <?= count($products) ?> <?= count($products) === 1 ? 'fragrance' : 'fragrances' ?>
      </div>
    </form>

    <?php if ($activeCount > 0 || $filters['collection'] !== ''): ?>
      <div class="active-chips">
        <?php if ($filters['collection'] !== ''): ?>
          <span class="filter-chip"><?= e(str_replace('_', ' ', $filters['collection'])) ?></span>
        <?php endif; ?>
        <?php foreach ($filters['genders'] as $g): ?><span class="filter-chip"><?= e($g) ?></span><?php endforeach; ?>
        <?php foreach ($filters['categories'] as $c): ?><span class="filter-chip"><?= e(str_replace('_', ' ', $c)) ?></span><?php endforeach; ?>
        <?php foreach ($filters['volumes'] as $m): ?><span class="filter-chip"><?= (int) $m ?> ml</span><?php endforeach; ?>
        <?php foreach ($filters['scent_families'] as $s): ?><span class="filter-chip"><?= e(str_replace('_', ' ', $s)) ?></span><?php endforeach; ?>
        <?php foreach ($filters['concentrations'] as $co): ?><span class="filter-chip"><?= e(str_replace('_', ' ', $co)) ?></span><?php endforeach; ?>
        <?php foreach ($filters['occasions'] as $oc): ?><span class="filter-chip"><?= e(str_replace('_', ' ', $oc)) ?></span><?php endforeach; ?>
        <a href="/shop" class="filter-chip" style="color:var(--wa-plum);border-color:var(--wa-plum);">Clear all &times;</a>
      </div>
    <?php endif; ?>

    <?php if (empty($products)): ?>
      <div class="panel-box" style="text-align:center;padding:64px 24px;">
        <h2 class="h3-section">No fragrances match your current filter</h2>
        <p style="color:var(--ink-muted);margin:10px 0 24px;font-size:0.875rem;">Clear one or more filters to explore the full WanaAsili collection.</p>
        <a href="/shop" class="btn-primary">Reset All Filters</a>
      </div>
    <?php else: ?>
      <div class="product-grid">
        <?php foreach ($products as $p):
          $price = format_price((int) $p['min_price_kes'], (int) $p['min_price_usd_cents'], $currency);
          $compareKes = $p['compare_at_kes'] ? (int) $p['compare_at_kes'] : null;
          $compareUsd = $p['compare_at_usd_cents'] ? (int) $p['compare_at_usd_cents'] : null;
          $hasDiscount = $compareKes && $compareKes > (int) $p['min_price_kes'];
          $pctOff = $hasDiscount ? (int) round((1 - ((int) $p['min_price_kes'] / $compareKes)) * 100) : 0;
        ?>
          <a href="/product/<?= e($p['slug']) ?>" class="product-card reveal-up">
            <div class="product-card-media">
              <?php if ($pctOff > 0): ?>
                <span class="product-badge-off"><?= $pctOff ?>% OFF</span>
              <?php endif; ?>
              <img src="<?= e(product_image_url($p['primary_image'] ?? null, $p['category'] ?? null)) ?>" alt="<?= e($p['name']) ?>" loading="lazy">
            </div>
            <div class="product-card-meta">
              <span class="product-card-title"><?= e($p['name']) ?></span>
              <span class="product-card-prices">
                <span><?= e($price) ?></span>
                <?php if ($hasDiscount): ?>
                  <span class="price-compare"><?= e(format_price($compareKes, (int) $compareUsd, $currency)) ?></span>
                <?php endif; ?>
              </span>
            </div>
          </a>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>

  <!-- ARUM-exact Floating Bottom-Center Filter Bar + Luxury Perfume Facets -->
  <div class="floating-filter-wrap">
    <form method="GET" action="/shop" class="filter-popover" data-filter-popover data-filter-form>
      <?php if ($filters['collection'] !== ''): ?>
        <input type="hidden" name="collection" value="<?= e($filters['collection']) ?>">
      <?php endif; ?>
      <?php if ($filters['q'] !== ''): ?>
        <input type="hidden" name="q" value="<?= e($filters['q']) ?>">
      <?php endif; ?>

      <div class="filter-group">
        <div class="filter-group-title">Gender</div>
        <div class="filter-options">
          <?php foreach (['WOMEN' => 'Women', 'MEN' => 'Men', 'UNISEX' => 'Unisex'] as $k => $lbl): ?>
            <label class="filter-check">
              <input type="checkbox" name="gender[]" value="<?= $k ?>"<?= in_array($k, $filters['genders'], true) ? ' checked' : '' ?>>
              <span><?= $lbl ?></span>
            </label>
          <?php endforeach; ?>
        </div>
      </div>

      <div class="filter-group">
        <div class="filter-group-title">Design / Type</div>
        <div class="filter-options">
          <?php foreach ([
            'PERFUME' => 'Perfume',
            'FRAGRANCE_SPRAY' => 'Fragrance Spray',
            'BODY_MIST' => 'Body Mist',
            'BODY_CREAM' => 'Body Cream',
            'ATOMIZER' => 'Atomizer',
            'DISCOVERY_SET' => 'Discovery Set',
          ] as $k => $lbl): ?>
            <label class="filter-check">
              <input type="checkbox" name="cat[]" value="<?= $k ?>"<?= in_array($k, $filters['categories'], true) ? ' checked' : '' ?>>
              <span><?= $lbl ?></span>
            </label>
          <?php endforeach; ?>
        </div>
      </div>

      <div class="filter-group">
        <div class="filter-group-title">Volume (ml)</div>
        <div class="filter-options">
          <?php foreach ([15 => '15 ml', 25 => '25 ml', 50 => '50 ml', 100 => '100 ml'] as $ml => $lbl): ?>
            <label class="filter-check">
              <input type="checkbox" name="ml[]" value="<?= $ml ?>"<?= in_array((string) $ml, array_map('strval', $filters['volumes']), true) ? ' checked' : '' ?>>
              <span><?= $lbl ?></span>
            </label>
          <?php endforeach; ?>
        </div>
      </div>

      <div class="filter-group">
        <div class="filter-group-title">Scent Family</div>
        <div class="filter-options">
          <?php foreach ([
            'FLORAL' => 'Floral',
            'WOODY' => 'Woody',
            'AMBER_OUD' => 'Amber & Oud',
            'FRESH_CITRUS' => 'Fresh & Citrus',
            'GOURMAND' => 'Gourmand',
            'MUSK' => 'Musk',
          ] as $k => $lbl): ?>
            <label class="filter-check">
              <input type="checkbox" name="scent[]" value="<?= $k ?>"<?= in_array($k, $filters['scent_families'], true) ? ' checked' : '' ?>>
              <span><?= $lbl ?></span>
            </label>
          <?php endforeach; ?>
        </div>
      </div>

      <div class="filter-group">
        <div class="filter-group-title">Concentration</div>
        <div class="filter-options">
          <?php foreach ([
            'EXTRAIT' => 'Extrait de Parfum',
            'EDP' => 'Eau de Parfum',
            'EDT' => 'Eau de Toilette',
            'MIST_SPRAY' => 'Mist / Spray',
          ] as $k => $lbl): ?>
            <label class="filter-check">
              <input type="checkbox" name="conc[]" value="<?= $k ?>"<?= in_array($k, $filters['concentrations'], true) ? ' checked' : '' ?>>
              <span><?= $lbl ?></span>
            </label>
          <?php endforeach; ?>
        </div>
      </div>

      <div class="filter-group">
        <div class="filter-group-title">Occasion &amp; Mood</div>
        <div class="filter-options">
          <?php foreach ([
            'SIGNATURE' => 'Signature / Daily',
            'EVENING' => 'Evening / Date Night',
            'TRAVEL_GIFT' => 'Travel & Gift',
          ] as $k => $lbl): ?>
            <label class="filter-check">
              <input type="checkbox" name="occ[]" value="<?= $k ?>"<?= in_array($k, $filters['occasions'], true) ? ' checked' : '' ?>>
              <span><?= $lbl ?></span>
            </label>
          <?php endforeach; ?>
        </div>
      </div>

      <div class="filter-group" style="margin-bottom:0;">
        <div class="filter-group-title">Price (<?= e($currency) ?>)</div>
        <div class="filter-options">
          <label class="filter-check"><input type="radio" name="price" value=""<?= $filters['price_band'] === '' ? ' checked' : '' ?>><span>Any</span></label>
          <label class="filter-check"><input type="radio" name="price" value="LOW"<?= $filters['price_band'] === 'LOW' ? ' checked' : '' ?>><span><?= $currency === 'USD' ? '< $50' : '< KES 5,000' ?></span></label>
          <label class="filter-check"><input type="radio" name="price" value="MID"<?= $filters['price_band'] === 'MID' ? ' checked' : '' ?>><span><?= $currency === 'USD' ? '$50 – $100' : 'KES 5,000 – 12,000' ?></span></label>
          <label class="filter-check"><input type="radio" name="price" value="HIGH"<?= $filters['price_band'] === 'HIGH' ? ' checked' : '' ?>><span><?= $currency === 'USD' ? '> $100' : '> KES 12,000' ?></span></label>
        </div>
      </div>
    </form>

    <div class="filter-bar">
      <div class="filter-bar-left">
        <span>Filters <?= $activeCount ?></span>
        <span style="color:var(--border-strong);">|</span>
        <button type="button" class="filter-clear-btn" data-filter-clear>CLEAR ALL</button>
      </div>
      <button type="button" class="btn-primary" style="padding:8px 20px;" data-filter-toggle aria-expanded="false">Filter</button>
    </div>
  </div>
</main>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
