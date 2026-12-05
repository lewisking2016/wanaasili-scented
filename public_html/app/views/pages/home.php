<?php
declare(strict_types=1);

$currency = active_currency();
$allProducts = ProductModel::filter([]);
$newArrivals = array_slice(ProductModel::filter(['collection' => 'NEW_ARRIVAL']), 0, 4);
if (count($newArrivals) < 4) {
    $newArrivals = array_slice($allProducts, 0, 4);
}
$discoverProducts = array_slice($allProducts, 4, 4);
if (empty($discoverProducts)) {
    $discoverProducts = array_slice($allProducts, 0, 4);
}
$featured = $newArrivals[0] ?? null;

require __DIR__ . '/../layouts/header.php';
?>

<!-- 1. Full-Bleed Hero (ARUM 100dvh layout with subtle botanical radial glow) -->
<section class="hero-section">
  <svg class="hero-bg-art" viewBox="0 0 1440 900" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
    <defs>
      <radialGradient id="heroGlow1" cx="62%" cy="42%" r="52%">
        <stop offset="0%" stop-color="#C89828" stop-opacity="0.28"/>
        <stop offset="55%" stop-color="#55145F" stop-opacity="0.15"/>
        <stop offset="100%" stop-color="#1C0A20" stop-opacity="0"/>
      </radialGradient>
      <radialGradient id="heroGlow2" cx="25%" cy="75%" r="45%">
        <stop offset="0%" stop-color="#FDCAE0" stop-opacity="0.18"/>
        <stop offset="100%" stop-color="#1C0A20" stop-opacity="0"/>
      </radialGradient>
    </defs>
    <rect width="1440" height="900" fill="url(#heroGlow1)"/>
    <rect width="1440" height="900" fill="url(#heroGlow2)"/>
  </svg>

  <div class="container hero-inner">
    <div class="hero-copy">
      <h1 class="h1-hero">
        <span class="line-mask"><span class="line-mask-inner">Pure fragrances crafted</span></span>
        <span class="line-mask"><span class="line-mask-inner">for the woman who</span></span>
        <span class="line-mask"><span class="line-mask-inner">refuses to compromise</span></span>
      </h1>
      <a href="/shop" class="btn-hero-outline">Shop Now</a>
    </div>

    <?php if ($featured): ?>
      <a href="/product/<?= e($featured['slug']) ?>" class="hero-mini-card reveal-up">
        <div class="hero-mini-card-thumb">
          <img src="<?= e(product_image_url($featured['primary_image'] ?? null, $featured['category'] ?? null)) ?>" alt="<?= e($featured['name']) ?>">
        </div>
        <div style="flex:1;min-width:0;">
          <div style="font-size:0.875rem;font-weight:500;"><?= e($featured['name']) ?></div>
          <div style="font-size:0.75rem;color:var(--ink-muted);margin-bottom:8px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?= e($featured['subtitle']) ?></div>
          <div style="display:flex;justify-content:space-between;align-items:center;font-size:0.8125rem;">
            <span><?= e(format_price((int) $featured['min_price_kes'], (int) $featured['min_price_usd_cents'], $currency)) ?></span>
            <span>&rarr;</span>
          </div>
        </div>
      </a>
    <?php endif; ?>
  </div>
</section>

<!-- 2. Editorial Statement + New Arrival 4-Col Grid -->
<section class="editorial-section">
  <div class="container">
    <p class="h3-section reveal-up" style="max-width:440px;margin-bottom:64px;">
      There are scents that pass through you, and those that return you to yourself. WanaAsili is the latter.
    </p>

    <div class="section-header">
      <h2 class="h3-section">New Arrival</h2>
      <a href="/shop?collection=NEW_ARRIVAL" style="font-size:0.875rem;">(View All)</a>
    </div>

    <div class="product-grid">
      <?php foreach ($newArrivals as $p): ?>
        <a href="/product/<?= e($p['slug']) ?>" class="product-card reveal-up">
          <div class="product-card-media">
            <img src="<?= e(product_image_url($p['primary_image'] ?? null, $p['category'] ?? null)) ?>" alt="<?= e($p['name']) ?>" loading="lazy">
          </div>
          <div class="product-card-meta">
            <span class="product-card-title"><?= e($p['name']) ?></span>
            <span><?= e(format_price((int) $p['min_price_kes'], (int) $p['min_price_usd_cents'], $currency)) ?></span>
          </div>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- 3. Scents Formula (ARUM I - IV Hairline List) -->
<section class="editorial-section" style="border-top:1px solid var(--border-hairline);">
  <div class="container formula-grid">
    <div>
      <div style="font-size:0.75rem;color:var(--ink-muted);margin-bottom:24px;">&#9679; Scents Formula</div>
      <div style="aspect-ratio:1/1;max-width:300px;background:var(--bg-media);display:flex;align-items:center;justify-content:center;padding:24px;">
        <img src="/assets/images/brand/wanaasili-logo.jpeg" alt="WanaAsili Crest" style="width:76%;border-radius:50%;border:2px solid var(--wa-gold);">
      </div>
    </div>
    <div>
      <h2 class="h2-editorial reveal-up">
        WanaAsili is formulated for depth and endurance. The scent does not announce itself loudly, then disappear. It settles into the skin slowly, staying close for hours.
      </h2>
      <div class="formula-rows">
        <a href="/shop?scent[]=FLORAL" class="formula-row"><span>I.</span><span>Rooted In Nature</span><span>&#8599;</span></a>
        <a href="/shop?conc[]=EXTRAIT" class="formula-row"><span>II.</span><span>Crafted to last</span><span>&#8599;</span></a>
        <a href="/shop?scent[]=AMBER_OUD" class="formula-row"><span>III.</span><span>Combined finest ingredients</span><span>&#8599;</span></a>
        <a href="/shop?gender[]=WOMEN" class="formula-row"><span>IV.</span><span>Built to embrace elegance</span><span>&#8599;</span></a>
      </div>
    </div>
  </div>
</section>

<!-- 4. Full-Bleed Collection Banner -->
<section class="collection-banner">
  <h2 class="h1-hero reveal-up" style="margin-bottom:12px;">WanaAsili Collection '26</h2>
  <a href="/shop" style="font-size:0.875rem;color:var(--ink-inverse-soft);">(View All)</a>
</section>

<!-- 5. Discover Scents (ARUM 4-Col Grid) -->
<section class="editorial-section">
  <div class="container">
    <div class="section-header">
      <h2 class="h3-section">Discover Scents</h2>
      <a href="/shop" style="font-size:0.875rem;">(View All)</a>
    </div>
    <div class="product-grid">
      <?php foreach ($discoverProducts as $p): ?>
        <a href="/product/<?= e($p['slug']) ?>" class="product-card reveal-up">
          <div class="product-card-media">
            <img src="<?= e(product_image_url($p['primary_image'] ?? null, $p['category'] ?? null)) ?>" alt="<?= e($p['name']) ?>" loading="lazy">
          </div>
          <div class="product-card-meta">
            <span class="product-card-title"><?= e($p['name']) ?></span>
            <span><?= e(format_price((int) $p['min_price_kes'], (int) $p['min_price_usd_cents'], $currency)) ?></span>
          </div>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- 6. Behind The Scents -->
<section class="editorial-section" style="border-top:1px solid var(--border-hairline);">
  <div class="container formula-grid">
    <div style="font-size:0.75rem;color:var(--ink-muted);">Behind The Scents</div>
    <div>
      <p class="h2-editorial reveal-up" style="margin-bottom:24px;">
        We did not set out to build a brand. We set out to find our way back — to nature, to stillness, to the version of ourselves that exists before the world asks anything of us.
      </p>
      <a href="/contact" class="btn-outline">Connect With Us</a>
    </div>
  </div>
</section>

<!-- 7. WanaAsili Club Newsletter -->
<section class="newsletter-band">
  <div class="container formula-grid">
    <div>
      <h2 class="h3-section" style="margin-bottom:8px;">WanaAsili Club</h2>
      <p style="font-size:0.875rem;color:var(--ink-muted);margin:0;">
        Some things are not meant for everyone at once. Join the circle and be the first to encounter what WanaAsili creates next.
      </p>
    </div>
    <form class="newsletter-form" data-newsletter-form>
      <input type="email" name="email" required placeholder="Enter your email address" class="form-input" aria-label="Newsletter email">
      <button type="submit" class="btn-primary" style="flex-shrink:0;">Submit</button>
    </form>
  </div>
</section>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
