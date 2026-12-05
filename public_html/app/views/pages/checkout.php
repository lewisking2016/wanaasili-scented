<?php
declare(strict_types=1);

$user = require_auth('/checkout');
$currency = active_currency();
$items = [];
$error = '';
$orderCreated = null;

try {
    $items = CartModel::getForUser((int) $user['id']);
} catch (Throwable $e) {
    $error = 'Database unavailable.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $city = trim((string) ($_POST['city'] ?? ''));
    $street = trim((string) ($_POST['street'] ?? ''));
    $phone = trim((string) ($_POST['phone'] ?? ''));

    if ($city === '' || $street === '' || $phone === '') {
        $error = 'Please fill in your delivery city, address, and phone number.';
    } else {
        $res = OrderModel::createFromCart((int) $user['id'], $currency, [
            'city'   => $city,
            'street' => $street,
            'phone'  => $phone,
        ]);
        if (!$res['ok']) {
            $error = (string) $res['error'];
        } else {
            audit_log((int) $user['id'], 'ORDER_CREATED', 'order', $res['order_number']);
            $callback = env_val('APP_URL', 'http://localhost:8000') . '/account';
            $pay = PaystackService::initialize($user['email'], (int) $res['total_minor'], $currency, $res['payment_ref'], $callback);
            if (!empty($pay['authorization_url'])) {
                header('Location: ' . $pay['authorization_url'], true, 302);
                exit;
            }
            $orderCreated = $res;
            $items = [];
        }
    }
}

$subtotalKes = 0;
$subtotalUsd = 0;
foreach ($items as $it) {
    $subtotalKes += (int) $it['price_kes'] * (int) $it['quantity'];
    $subtotalUsd += (int) $it['price_usd_cents'] * (int) $it['quantity'];
}

require __DIR__ . '/../layouts/header.php';
?>
<main class="page-main container" style="padding-bottom:96px;max-width:860px;">
  <h1 class="h2-editorial" style="margin-bottom:28px;">Checkout</h1>

  <?php if ($orderCreated): ?>
    <div class="panel-box">
      <h2 class="h3-section" style="margin-bottom:10px;">Order Confirmed — <?= e($orderCreated['order_number']) ?></h2>
      <p style="font-size:0.9375rem;color:var(--ink-muted);margin:0 0 20px;">
        Your order is saved with reference <strong><?= e($orderCreated['payment_ref']) ?></strong>.
        Paystack gateway is ready for live keys in <code>.env</code>.
      </p>
      <a href="/account" class="btn-primary">View in My Account</a>
    </div>
  <?php elseif (empty($items)): ?>
    <div class="panel-box">
      <p style="margin:0 0 16px;color:var(--ink-muted);">Your bag is empty.</p>
      <a href="/shop" class="btn-primary">Return to Shop</a>
    </div>
  <?php else: ?>
    <?php if ($error !== ''): ?>
      <div style="padding:12px;border:1px solid var(--wa-plum);background:var(--wa-blush);color:var(--wa-plum);font-size:0.875rem;margin-bottom:16px;">
        <?= e($error) ?>
      </div>
    <?php endif; ?>

    <div class="formula-grid">
      <form method="POST" action="/checkout" class="panel-box">
        <?= csrf_field() ?>
        <h2 class="h3-section" style="margin-bottom:18px;">Delivery Details</h2>
        <div class="form-field">
          <label class="form-label" for="chk_city">City / Town</label>
          <input class="form-input" id="chk_city" type="text" name="city" required placeholder="Nairobi">
        </div>
        <div class="form-field">
          <label class="form-label" for="chk_street">Street / Estate / Building</label>
          <input class="form-input" id="chk_street" type="text" name="street" required>
        </div>
        <div class="form-field">
          <label class="form-label" for="chk_phone">Phone / M-Pesa Number</label>
          <input class="form-input" id="chk_phone" type="tel" name="phone" required placeholder="+2547...">
        </div>
        <button type="submit" class="btn-primary" style="width:100%;margin-top:8px;">
          <?= PaystackService::isConfigured() ? 'Pay with Paystack' : 'Place Order (Paystack Ready)' ?>
        </button>
      </form>

      <div class="panel-box">
        <h2 class="h3-section" style="margin-bottom:18px;">Order Summary</h2>
        <?php foreach ($items as $it): ?>
          <div style="display:flex;justify-content:space-between;padding:10px 0;border-bottom:1px solid var(--border-hairline);font-size:0.875rem;">
            <span><?= e($it['name']) ?> (<?= e($it['variant_label']) ?>) × <?= (int) $it['quantity'] ?></span>
            <span><?= e(format_price((int) $it['price_kes'] * (int) $it['quantity'], (int) $it['price_usd_cents'] * (int) $it['quantity'], $currency)) ?></span>
          </div>
        <?php endforeach; ?>
        <div style="display:flex;justify-content:space-between;padding-top:16px;font-size:1rem;">
          <strong>Total</strong>
          <strong><?= e(format_price($subtotalKes, $subtotalUsd, $currency)) ?></strong>
        </div>
      </div>
    </div>
  <?php endif; ?>
</main>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
