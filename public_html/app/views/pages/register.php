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
    if (!check_rate_limit('register', 8, 600)) {
        $error = 'Too many registration attempts. Please try again later.';
    } else {
        $fullName = trim((string) ($_POST['full_name'] ?? ''));
        $email = filter_var(trim((string) ($_POST['email'] ?? '')), FILTER_VALIDATE_EMAIL);
        $phone = trim((string) ($_POST['phone'] ?? ''));
        $pass = (string) ($_POST['password'] ?? '');

        if ($fullName === '' || !$email || strlen($pass) < 8) {
            $error = 'Please provide your name, a valid email, and a password of at least 8 characters.';
        } else {
            try {
                $pdo = db();
                $chk = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
                $chk->execute([$email]);
                if ($chk->fetch()) {
                    $error = 'An account with that email already exists.';
                } else {
                    $hash = password_hash($pass, PASSWORD_DEFAULT);
                    $ins = $pdo->prepare('INSERT INTO users (email, password_hash, full_name, phone, role) VALUES (?, ?, ?, ?, ?)');
                    $ins->execute([$email, $hash, $fullName, $phone ?: null, 'CUSTOMER']);
                    $uid = (int) $pdo->lastInsertId();

                    login_user([
                        'id'        => $uid,
                        'email'     => $email,
                        'full_name' => $fullName,
                        'role'      => 'CUSTOMER',
                    ]);

                    $guestItems = json_decode((string) ($_POST['guest_cart_json'] ?? '[]'), true);
                    if (is_array($guestItems) && !empty($guestItems)) {
                        CartModel::mergeGuestItems($uid, $guestItems);
                    }
                    audit_log($uid, 'USER_REGISTER', 'user', (string) $uid);
                    $cartItems = CartModel::getForUser($uid);
                    redirect_to(!empty($cartItems) ? '/cart' : '/shop');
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
    <h1 class="h2-editorial" style="margin-bottom:8px;">Create Account</h1>
    <p style="font-size:0.875rem;color:var(--ink-muted);margin:0 0 24px;">
      Create your WanaAsili profile to order fragrances and track deliveries.
    </p>

    <?php if ($error !== ''): ?>
      <div style="padding:12px;border:1px solid var(--wa-plum);background:var(--wa-blush);color:var(--wa-plum);font-size:0.875rem;margin-bottom:16px;">
        <?= e($error) ?>
      </div>
    <?php endif; ?>

    <form method="POST" action="/register">
      <?= csrf_field() ?>
      <input type="hidden" name="next" value="<?= e($next) ?>">
      <input type="hidden" name="guest_cart_json" value="[]">
      <div class="form-field">
        <label class="form-label" for="reg_name">Full Name</label>
        <input class="form-input" id="reg_name" type="text" name="full_name" required>
      </div>
      <div class="form-field">
        <label class="form-label" for="reg_email">Email</label>
        <input class="form-input" id="reg_email" type="email" name="email" required autocomplete="email">
      </div>
      <div class="form-field">
        <label class="form-label" for="reg_phone">Phone / M-Pesa Number</label>
        <input class="form-input" id="reg_phone" type="tel" name="phone" placeholder="+2547...">
      </div>
      <div class="form-field">
        <label class="form-label" for="reg_pass">Password (min 8 characters)</label>
        <div class="password-wrap">
          <input class="form-input" id="reg_pass" type="password" name="password" required minlength="8" autocomplete="new-password">
          <button type="button" class="password-toggle" data-password-toggle="reg_pass" aria-label="Show password" aria-pressed="false">Show</button>
        </div>
      </div>
      <button type="submit" class="btn-primary" style="width:100%;margin-top:8px;">Create Account</button>
    </form>

    <p style="font-size:0.8125rem;color:var(--ink-muted);margin:20px 0 0;text-align:center;">
      Already have an account? <a href="/login?next=<?= urlencode($next) ?>" style="color:var(--wa-plum);text-decoration:underline;">Sign in</a>
    </p>
  </div>
</main>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
