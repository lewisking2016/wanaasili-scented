<?php
declare(strict_types=1);

$user = require_auth('/account');
$orders = [];
try {
    $orders = OrderModel::listForUser((int) $user['id']);
} catch (Throwable $e) {
}

require __DIR__ . '/../layouts/header.php';
?>
<main class="page-main container" style="padding-bottom:96px;max-width:960px;">
  <div style="display:flex;justify-content:space-between;align-items:baseline;flex-wrap:wrap;gap:16px;margin-bottom:28px;">
    <div>
      <h1 class="h2-editorial">My Account</h1>
      <p style="font-size:0.875rem;color:var(--ink-muted);margin:6px 0 0;">
        <?= e($user['full_name']) ?> · <?= e($user['email']) ?>
      </p>
    </div>
    <div style="display:flex;gap:10px;">
      <a href="/shop" class="btn-outline">Shop Fragrances</a>
      <a href="/logout" class="btn-outline">Sign Out</a>
    </div>
  </div>

  <div class="panel-box">
    <h2 class="h3-section" style="margin-bottom:16px;">Order History</h2>
    <?php if (empty($orders)): ?>
      <p style="font-size:0.875rem;color:var(--ink-muted);margin:0;">You have not placed any orders yet.</p>
    <?php else: ?>
      <div style="overflow-x:auto;">
        <table class="data-table">
          <thead>
            <tr>
              <th>Order #</th>
              <th>Date</th>
              <th>Status</th>
              <th>Total</th>
              <th>Reference</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($orders as $o):
              $cur = (string) $o['currency'];
              $tot = $cur === 'USD'
                ? '$' . number_format(((int) $o['total_minor']) / 100, 2)
                : 'KES ' . number_format((int) round(((int) $o['total_minor']) / 100));
            ?>
              <tr>
                <td><?= e($o['order_number']) ?></td>
                <td><?= e(substr((string) $o['created_at'], 0, 10)) ?></td>
                <td><?= e($o['status']) ?></td>
                <td><?= e($tot) ?></td>
                <td style="font-size:0.75rem;color:var(--ink-muted);"><?= e((string) $o['payment_reference']) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</main>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
