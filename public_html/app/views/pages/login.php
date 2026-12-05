<?php
declare(strict_types=1);

if (current_user() !== null) {
    redirect_to('/account');
}

$error = '';
$next = (string) ($_GET['next'] ?? $_POST['next'] ?? '/cart');
if (!str_starts_with($next, '/') || str_starts_with($next, '//')) {
    $next = '/cart';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    if (!check_rate_limit('login', 10, 300)) {
        $error = 'Too many sign-in attempts. Please wait 5 minutes.';
    } else {
        $email = filter_var(trim((string) ($_POST['email'] ?? '')), FILTER_VALIDATE_EMAIL);
        $pass = (string) ($_POST['password'] ?? '');
        if (!$email || $pass === '') {
            $error = 'Please enter a valid email and password.';
        } else {
            try {
                $stmt = db()->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
                $stmt->execute([$email]);
                $user = $stmt->fetch();
                if ($user && password_verify($pass, (string) $user['password_hash'])) {
                    login_user($user);
                    $guestItems = json_decode((string) ($_POST['guest_cart_json'] ?? '[]'), true);
                    if (is_array($guestItems) && !empty($guestItems)) {
                        CartModel::mergeGuestItems((int) $user['id'], $guestItems);
                    }
                    audit_log((int) $user['id'], 'USER_LOGIN', 'user', (string) $user['id']);
                    $cartItems = CartModel::getForUser((int) $user['id']);
                    if ($user['role'] === 'ADMIN') {
                        redirect_to('/wasiliadmin');
                    }
                    redirect_to(!empty($cartItems) ? '/cart' : '/shop');
                } else {
                    $error = 'Invalid email or password.';
                }
            } catch (Throwable $e) {
                $error = 'Database unavailable. Import sql/schema.sql and configure .env.';
            }
        }
    }
}

require __DIR__ . '/../layouts/header.php';
?>
<main class="page-main container" style="padding-bottom:96px;max-width:480px;">
  <div class="panel-box">
    <h1 class="h2-editorial" style="margin-bottom:8px;">Sign In</h1>
    <p style="font-size:0.875rem;color:var(--ink-muted);margin:0 0 24px;">
      Sign in to complete your WanaAsili purchase or manage your orders.
    </p>

    <?php if ($error !== ''): ?>
      <div style="padding:12px;border:1px solid var(--wa-plum);background:var(--wa-blush);color:var(--wa-plum);font-size:0.875rem;margin-bottom:16px;">
        <?= e($error) ?>
      </div>
    <?php endif; ?>

    <form method="POST" action="/login">
      <?= csrf_field() ?>
      <input type="hidden" name="next" value="<?= e($next) ?>">
      <input type="hidden" name="guest_cart_json" value="[]">
      <div class="form-field">
        <label class="form-label" for="login_email">Email</label>
        <input class="form-input" id="login_email" type="email" name="email" required autocomplete="email">
      </div>
      <div class="form-field">
        <label class="form-label" for="login_pass">Password</label>
        <div class="password-wrap">
          <input class="form-input" id="login_pass" type="password" name="password" required autocomplete="current-password">
          <button type="button" class="password-toggle" data-password-toggle="login_pass" aria-label="Show password" aria-pressed="false">Show</button>
        </div>
      </div>
      <button type="submit" class="btn-primary" style="width:100%;margin-top:8px;">Sign In</button>
    </form>

    <p style="font-size:0.8125rem;color:var(--ink-muted);margin:20px 0 0;text-align:center;">
      New to WanaAsili? <a href="/register?next=<?= urlencode($next) ?>" style="color:var(--wa-plum);text-decoration:underline;">Create an account</a>
    </p>
  </div>
</main>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
