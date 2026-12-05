<?php
declare(strict_types=1);
$user = current_user();
$currency = active_currency();
$isTransparent = !empty($transparentHeader);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle ?? 'WanaAsili — Scented KE') ?></title>
  <link rel="icon" href="/assets/images/brand/wanaasili-logo.jpeg" type="image/jpeg">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Hedvig+Letters+Serif&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://unpkg.com/lenis@1.3.23/dist/lenis.css">
  <link rel="stylesheet" href="/assets/css/tokens.css">
  <link rel="stylesheet" href="/assets/css/main.css">
  <script>
    window.__WA_USER__ = <?= $user ? json_encode(['id' => $user['id'], 'role' => $user['role']], JSON_UNESCAPED_UNICODE) : 'null' ?>;
    window.__WA_CURRENCY__ = <?= json_encode($currency) ?>;
    window.__WA_CSRF__ = <?= json_encode(csrf_token()) ?>;
  </script>
</head>
<body>
  <header class="site-header<?= $isTransparent ? ' is-transparent' : '' ?>">
    <div class="container header-inner">
      <div style="display:flex;align-items:center;gap:28px;">
        <button type="button" class="mobile-menu-trigger" data-mobile-menu-open aria-label="Open menu">Menu</button>
        <a href="/shop" class="brand-lockup nav-desktop-only">
          <img src="/assets/images/brand/wanaasili-logo.jpeg" alt="WanaAsili Logo" class="brand-emblem">
          <span>WANAASILI</span>
        </a>
        <nav class="nav-center" aria-label="Primary">
          <a href="/shop">Shop All</a>
          <a href="/home">Home</a>
          <a href="/contact">Contact</a>
        </nav>
      </div>

      <a href="/shop" class="brand-lockup mobile-menu-trigger" style="justify-self:center;" aria-label="WanaAsili Home">
        <img src="/assets/images/brand/wanaasili-logo.jpeg" alt="WanaAsili Logo" class="brand-emblem">
        <span>WANAASILI</span>
      </a>
      <div class="nav-desktop-only"></div>

      <div class="nav-right">
        <nav class="nav-center" aria-label="Account">
          <?php if ($user): ?>
            <?php if ($user['role'] === 'ADMIN'): ?>
              <a href="/wasiliadmin">Admin</a>
            <?php endif; ?>
            <a href="/account">Account</a>
          <?php else: ?>
            <a href="/login">Sign In</a>
          <?php endif; ?>
        </nav>
        <label class="currency-label nav-desktop-only">
          <span style="position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0,0,0,0);">Currency</span>
          <select class="currency-select" data-currency-select aria-label="Select currency">
            <option value="KES"<?= $currency === 'KES' ? ' selected' : '' ?>>KE (KES)</option>
            <option value="USD"<?= $currency === 'USD' ? ' selected' : '' ?>>US (USD)</option>
          </select>
        </label>
        <button type="button" class="cart-trigger" data-cart-open>
          Cart (<span data-cart-count>0</span>)
        </button>
      </div>
    </div>
  </header>

  <!-- Mobile Slide Drawer (matches <= 809.98px ARUM pattern) -->
  <div class="mobile-nav-drawer" data-mobile-drawer role="dialog" aria-label="Mobile Navigation">
    <div>
      <div style="display:flex;justify-content:space-between;align-items:center;padding-bottom:20px;border-bottom:1px solid var(--border-hairline);">
        <span class="brand-lockup">
          <img src="/assets/images/brand/wanaasili-logo.jpeg" alt="WanaAsili" class="brand-emblem">
          <span>WANAASILI</span>
        </span>
        <button type="button" class="cart-trigger" data-mobile-menu-close>Close</button>
      </div>
      <nav style="display:flex;flex-direction:column;gap:18px;margin-top:28px;font-family:var(--font-serif);font-size:1.5rem;">
        <a href="/shop">Shop All</a>
        <a href="/home">Home</a>
        <a href="/contact">Contact</a>
        <a href="/cart">Cart</a>
        <?php if ($user): ?>
          <a href="/account">My Account</a>
          <?php if ($user['role'] === 'ADMIN'): ?><a href="/wasiliadmin">Admin Workspace</a><?php endif; ?>
          <a href="/logout">Sign Out</a>
        <?php else: ?>
          <a href="/login">Sign In</a>
          <a href="/register">Create Account</a>
        <?php endif; ?>
      </nav>
    </div>
    <div style="border-top:1px solid var(--border-hairline);padding-top:16px;display:flex;justify-content:space-between;align-items:center;">
      <span style="font-size:0.8125rem;color:var(--ink-muted);">Currency</span>
      <select class="currency-select" data-currency-select aria-label="Mobile currency">
        <option value="KES"<?= $currency === 'KES' ? ' selected' : '' ?>>KE (KES)</option>
        <option value="USD"<?= $currency === 'USD' ? ' selected' : '' ?>>US (USD)</option>
      </select>
    </div>
  </div>

  <!-- Slide-out Cart Drawer -->
  <div class="cart-backdrop" data-cart-backdrop>
    <aside class="cart-drawer" aria-label="Shopping Bag">
      <div>
        <div style="display:flex;justify-content:space-between;align-items:center;padding-bottom:16px;border-bottom:1px solid var(--border-hairline);">
          <h2 class="h3-section">Your Bag</h2>
          <button type="button" class="cart-trigger" data-cart-close>Close</button>
        </div>
        <div data-cart-items style="margin-top:16px;max-height:60dvh;overflow-y:auto;"></div>
      </div>
      <div style="border-top:1px solid var(--border-hairline);padding-top:16px;">
        <div style="display:flex;justify-content:space-between;margin-bottom:16px;font-size:0.9375rem;">
          <span>Subtotal</span>
          <strong data-cart-total>KES 0</strong>
        </div>
        <div style="display:flex;flex-direction:column;gap:8px;">
          <a href="/checkout" class="btn-primary" style="width:100%;">Proceed to Checkout</a>
          <a href="/cart" class="btn-outline" style="width:100%;">View Full Bag</a>
        </div>
      </div>
    </aside>
  </div>
  <div class="wa-toast" data-toast role="status" aria-live="polite"></div>
