<?php
declare(strict_types=1);

$product = ProductModel::findBySlug($slug);
if (!$product) {
    http_response_code(404);
    $pageTitle = 'Product Not Found — WanaAsili';
    require __DIR__ . '/../layouts/header.php';
    echo '<main class="page-main container" style="padding-block:96px;"><h1 class="h2-editorial">Fragrance not found</h1><a class="btn-primary" href="/shop" style="margin-top:20px;">Back to Shop</a></main>';
    require __DIR__ . '/../layouts/footer.php';
    exit;
}

$pageTitle = $product['name'] . ' — WanaAsili | Scented KE';
$currency = active_currency();
$variants = $product['variants'] ?? [];
$defaultVariant = $variants[0] ?? null;
$notes = json_decode((string) $product['scent_profile_json'], true) ?: [];

require __DIR__ . '/../layouts/header.php';
?>

<main style="padding-top:var(--header-h);">
  <section class="pdp-split">
    <div class="pdp-gallery">
      <img
        src="<?= e(product_image_url($product['images'][0]['url'] ?? $product['primary_image'] ?? null, $product['category'] ?? null)) ?>"
        alt="<?= e($product['name']) ?>"
        class="pdp-gallery-main"
      >
    </div>

    <div class="pdp-details">
      <div>
        <div style="font-size:0.75rem;color:var(--ink-muted);margin-bottom:12px;">
          <?= e(str_replace('_', ' ', $product['category'])) ?> · <?= e($product['gender']) ?> · <?= e($product['concentration']) ?>
        </div>
        <h1 class="h2-editorial" style="margin-bottom:12px;"><?= e($product['name']) ?></h1>
        <div style="display:flex;align-items:baseline;gap:12px;margin-bottom:28px;">
          <strong style="font-size:1.125rem;font-weight:500;" data-pdp-price>
            <?= $defaultVariant ? e(format_price((int) $defaultVariant['price_kes'], (int) $defaultVariant['price_usd_cents'], $currency)) : '' ?>
          </strong>
          <span style="color:var(--ink-muted);font-size:0.875rem;">/ <?= e((string) $product['rating']) ?></span>
          <span style="color:var(--ink-muted);font-size:0.75rem;" data-pdp-stock>
            <?= ($defaultVariant && (int) $defaultVariant['stock_qty'] > 0) ? 'In stock' : 'Out of stock' ?>
          </span>
        </div>

        <?php if (!empty($variants)): ?>
          <div style="margin-bottom:24px;">
            <div style="font-size:0.75rem;color:var(--ink-muted);margin-bottom:10px;">Variant</div>
            <div class="variant-row">
              <?php foreach ($variants as $i => $v):
                $pStr = format_price((int) $v['price_kes'], (int) $v['price_usd_cents'], $currency);
              ?>
                <button
                  type="button"
                  class="variant-pill<?= $i === 0 ? ' is-selected' : '' ?>"
                  data-variant-btn
                  data-variant-id="<?= (int) $v['id'] ?>"
                  data-variant-label="<?= e($v['label']) ?>"
                  data-price-kes="<?= (int) $v['price_kes'] ?>"
                  data-price-usd="<?= (int) $v['price_usd_cents'] ?>"
                  data-price-formatted="<?= e($pStr) ?>"
                  data-stock="<?= (int) $v['stock_qty'] ?>"
                ><?= e($v['label']) ?></button>
              <?php endforeach; ?>
            </div>
          </div>
        <?php endif; ?>

        <p style="font-size:0.9375rem;line-height:1.5;color:var(--ink-primary);border-top:1px solid var(--border-hairline);padding-top:20px;margin-bottom:24px;">
          <?= e($product['description']) ?>
        </p>

        <div class="pdp-accordion">
          <details open>
            <summary><span>Scent Profile</span><span>+</span></summary>
            <div style="padding-top:10px;font-size:0.875rem;color:var(--ink-muted);line-height:1.5;">
              <div><strong>Top:</strong> <?= e($notes['top'] ?? '') ?></div>
              <div><strong>Heart:</strong> <?= e($notes['heart'] ?? '') ?></div>
              <div><strong>Base:</strong> <?= e($notes['base'] ?? '') ?></div>
            </div>
          </details>
          <details>
            <summary><span>Ingredients</span><span>+</span></summary>
            <p style="padding-top:10px;font-size:0.875rem;color:var(--ink-muted);margin:0;"><?= e($product['ingredients']) ?></p>
          </details>
          <details>
            <summary><span>Shipping</span><span>+</span></summary>
            <p style="padding-top:10px;font-size:0.875rem;color:var(--ink-muted);margin:0;"><?= e($product['shipping_info']) ?></p>
          </details>
        </div>
      </div>

      <div>
        <button type="button" class="btn-primary" style="width:100%;padding:16px;" data-add-to-bag>
          Add to Bag
        </button>
      </div>
    </div>
  </section>

  <!-- ARUM-matched Lower PDP: The notes within + Client Impressions -->
  <section class="editorial-section" style="border-top:1px solid var(--border-hairline);">
    <div class="container">
      <h2 class="h3-section" style="margin-bottom:24px;">The notes within</h2>
      <div class="notes-grid">
        <div class="note-card reveal-up">
          <div style="font-size:0.75rem;color:var(--ink-muted);margin-bottom:10px;">Top Notes</div>
          <div class="font-serif" style="font-size:1.25rem;"><?= e($notes['top'] ?? 'Citrus & Spice') ?></div>
        </div>
        <div class="note-card reveal-up">
          <div style="font-size:0.75rem;color:var(--ink-muted);margin-bottom:10px;">Heart Notes</div>
          <div class="font-serif" style="font-size:1.25rem;"><?= e($notes['heart'] ?? 'Floral Accord') ?></div>
        </div>
        <div class="note-card reveal-up">
          <div style="font-size:0.75rem;color:var(--ink-muted);margin-bottom:10px;">Base Notes</div>
          <div class="font-serif" style="font-size:1.25rem;"><?= e($notes['base'] ?? 'Wood & Musk') ?></div>
        </div>
      </div>

      <h2 class="h3-section" style="margin:64px 0 24px;">Worn by WanaAsili</h2>
      <div class="review-grid">
        <div class="review-card reveal-up">
          <p style="font-size:0.875rem;margin:0;line-height:1.5;">“Smells way more expensive than it is. Wore it to a wedding in Nairobi and got multiple compliments. Balanced from morning to evening.”</p>
          <div style="font-size:0.75rem;color:var(--ink-muted);">5.0 · / Amina K.</div>
        </div>
        <div class="review-card reveal-up">
          <p style="font-size:0.875rem;margin:0;line-height:1.5;">“Subtle but people notice and ask. Sillage is intimate and refined — stays close on fabric all day.”</p>
          <div style="font-size:0.75rem;color:var(--ink-muted);">5.0 · / Grace M.</div>
        </div>
        <div class="review-card reveal-up">
          <p style="font-size:0.875rem;margin:0;line-height:1.5;">“The 15 ml travel size fits right in my handbag, and the full bottle looks timeless on my vanity.”</p>
          <div style="font-size:0.75rem;color:var(--ink-muted);">5.0 · / Nadia W.</div>
        </div>
      </div>
    </div>
  </section>
</main>

<script>
document.addEventListener('DOMContentLoaded', () => {
  let selected = document.querySelector('[data-variant-btn].is-selected');
  const priceEl = document.querySelector('[data-pdp-price]');
  const stockEl = document.querySelector('[data-pdp-stock]');
  const addBtn = document.querySelector('[data-add-to-bag]');

  function syncState(btn) {
    if (!btn) return;
    const stock = Number(btn.dataset.stock || 0);
    if (priceEl) priceEl.textContent = btn.dataset.priceFormatted;
    if (stockEl) stockEl.textContent = stock > 0 ? 'In stock' : 'Out of stock';
    if (addBtn) {
      addBtn.disabled = stock <= 0;
      addBtn.textContent = stock > 0 ? 'Add to Bag' : 'Out of Stock';
    }
  }

  document.querySelectorAll('[data-variant-btn]').forEach((btn) => {
    btn.addEventListener('click', () => {
      document.querySelectorAll('[data-variant-btn]').forEach((b) => b.classList.remove('is-selected'));
      btn.classList.add('is-selected');
      selected = btn;
      syncState(btn);
    });
  });

  if (addBtn && selected) {
    syncState(selected);
    addBtn.addEventListener('click', () => {
      window.WanaCart.add({
        variant_id: Number(selected.dataset.variantId),
        variant_label: selected.dataset.variantLabel,
        price_kes: Number(selected.dataset.priceKes),
        price_usd_cents: Number(selected.dataset.priceUsd),
        name: <?= json_encode($product['name']) ?>,
        image_url: <?= json_encode(product_image_url($product['images'][0]['url'] ?? $product['primary_image'] ?? null, $product['category'] ?? null)) ?>,
        quantity: 1,
      });
    });
  }
});
</script>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
