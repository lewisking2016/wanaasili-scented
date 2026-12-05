<?php
declare(strict_types=1);

$titles = [
    'privacy'  => 'Privacy Policy',
    'terms'    => 'Terms of Service',
    'security' => 'Security & Data Protection',
    'returns'  => 'Shipping & Return Policy',
];
$heading = $titles[$legalSlug] ?? 'Legal';
$pageTitle = $heading . ' — WanaAsili | Scented KE';

require __DIR__ . '/../layouts/header.php';
?>
<main class="page-main container" style="padding-bottom:96px;max-width:760px;">
  <h1 class="h2-editorial" style="margin-bottom:24px;"><?= e($heading) ?></h1>
  <div class="panel-box" style="font-size:0.9375rem;line-height:1.65;color:var(--ink-primary);">
    <?php if ($legalSlug === 'privacy'): ?>
      <p>WanaAsili (Scented KE) collects only the personal information required to fulfill your fragrance orders, manage your account, and provide customer support. We never sell customer data.</p>
    <?php elseif ($legalSlug === 'terms'): ?>
      <p>All fragrances, prices (in KES and USD), and stock availability are subject to confirmation at checkout. Orders require an authenticated customer account.</p>
    <?php elseif ($legalSlug === 'security'): ?>
      <p>All sessions use encrypted HTTPS cookies (`HttpOnly`, `SameSite=Lax`), passwords are hashed with strong one-way algorithms (`password_hash`), and payments are processed through PCI-DSS compliant Paystack endpoints with HMAC-SHA512 webhook verification.</p>
    <?php else: ?>
      <p>Unopened, sealed fragrances in original packaging may be returned within 7 days of delivery. Contact our team via the <a href="/contact" style="color:var(--wa-plum);text-decoration:underline;">Contact page</a> with your order number.</p>
    <?php endif; ?>
  </div>
</main>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
