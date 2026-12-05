<?php
declare(strict_types=1);
$currency = active_currency();
?>
  <footer class="site-footer">
    <div class="container">
      <div class="footer-top">
        <div style="max-width:340px;">
          <a href="/shop" class="brand-lockup" style="margin-bottom:12px;">
            <img src="/assets/images/brand/wanaasili-logo.jpeg" alt="WanaAsili" class="brand-emblem">
            <span>WANAASILI</span>
          </a>
          <p style="font-size:0.875rem;color:var(--ink-muted);margin:0 0 20px;">
            Discover the world of WanaAsili — Scented KE. A sanctuary of pure perfumes and fragrance sprays crafted for quiet elegance.
          </p>
          <a href="/shop" class="btn-primary">Shop Now</a>
        </div>
        <div class="footer-social-row" aria-label="Quick Links">
          <a href="/shop" class="footer-circle-btn" aria-label="Shop">S</a>
          <a href="/home" class="footer-circle-btn" aria-label="Home">H</a>
          <a href="/contact" class="footer-circle-btn" aria-label="Contact">C</a>
          <button type="button" class="footer-circle-btn" data-cart-open aria-label="Bag" style="background:none;cursor:pointer;">B</button>
        </div>
      </div>

      <div class="footer-cols">
        <div class="footer-col">
          <div class="footer-col-label">WanaAsili Essentials</div>
          <a href="/product/wanaasili-subh-elixir">WanaAsili SUBH</a>
          <a href="/product/wanaasili-dzuhr-amber">WanaAsili DZUHR</a>
          <a href="/product/wanaasili-ashr-oud">WanaAsili ASHR</a>
          <a href="/product/wanaasili-maghrib-rose">WanaAsili MAGHRIB</a>
          <a href="/product/wanaasili-noir-gentleman">WanaAsili KASKAZI</a>
        </div>
        <div class="footer-col">
          <div class="footer-col-label">Category</div>
          <a href="/shop?cat[]=PERFUME">Perfumes</a>
          <a href="/shop?cat[]=FRAGRANCE_SPRAY">Fragrance Sprays</a>
          <a href="/shop?cat[]=BODY_MIST">Body Mist</a>
          <a href="/shop?cat[]=BODY_CREAM">Body Cream</a>
          <a href="/shop?cat[]=ATOMIZER">Atomizers</a>
        </div>
        <div class="footer-col">
          <div class="footer-col-label">Platform</div>
          <a href="/shop">Shop All</a>
          <a href="/home">Home Editorial</a>
          <a href="/account">Customer Portal</a>
          <a href="/contact">Contact Us</a>
        </div>
        <div class="footer-col">
          <div class="footer-col-label">Legal &amp; Security</div>
          <a href="/legal/privacy">Privacy Policy</a>
          <a href="/legal/terms">Terms of Service</a>
          <a href="/legal/returns">Return Policy</a>
          <a href="/legal/security">Security Notice</a>
        </div>
      </div>

      <div class="footer-bottom">
        <div style="display:flex;align-items:center;gap:12px;">
          <select class="currency-select" data-currency-select aria-label="Footer currency">
            <option value="KES"<?= $currency === 'KES' ? ' selected' : '' ?>>KE (KES)</option>
            <option value="USD"<?= $currency === 'USD' ? ' selected' : '' ?>>US (USD)</option>
          </select>
        </div>
        <div>&copy; <?= date('Y') ?> WanaAsili · Scented KE. All rights reserved.</div>
        <div>Supported Payments: Paystack (M-Pesa · Visa · Mastercard)</div>
      </div>
    </div>
  </footer>

  <script src="https://unpkg.com/lenis@1.3.23/dist/lenis.min.js" defer></script>
  <script src="/assets/js/motion.js" defer></script>
  <script src="/assets/js/cart.js" defer></script>
  <script src="/assets/js/filter.js" defer></script>
</body>
</html>
