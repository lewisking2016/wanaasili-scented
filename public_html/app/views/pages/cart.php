<?php
declare(strict_types=1);
require __DIR__ . '/../layouts/header.php';
?>
<main class="page-main container" style="padding-bottom:96px;max-width:920px;">
  <h1 class="h2-editorial" style="margin-bottom:28px;">Your Bag</h1>
  <div class="panel-box">
    <div data-cart-items></div>
    <div style="display:flex;justify-content:space-between;align-items:center;padding-top:20px;margin-top:16px;border-top:1px solid var(--border-hairline);">
      <span>Subtotal</span>
      <strong style="font-size:1.125rem;" data-cart-total>KES 0</strong>
    </div>
    <div style="display:flex;gap:12px;justify-content:flex-end;margin-top:24px;flex-wrap:wrap;">
      <a href="/shop" class="btn-outline">Continue Shopping</a>
      <a href="/checkout" class="btn-primary">Proceed to Checkout</a>
    </div>
  </div>
</main>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
