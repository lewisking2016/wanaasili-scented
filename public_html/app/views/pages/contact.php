<?php
declare(strict_types=1);

$sent = false;
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $name = trim((string) ($_POST['name'] ?? ''));
    $email = filter_var(trim((string) ($_POST['email'] ?? '')), FILTER_VALIDATE_EMAIL);
    $subject = trim((string) ($_POST['subject'] ?? ''));
    $msg = trim((string) ($_POST['message'] ?? ''));
    if ($name === '' || !$email || $subject === '' || $msg === '') {
        $error = 'Please complete all fields.';
    } else {
        try {
            $stmt = db()->prepare('INSERT INTO contact_messages (name, email, subject, message) VALUES (?, ?, ?, ?)');
            $stmt->execute([$name, $email, $subject, $msg]);
        } catch (Throwable $ignored) {
        }
        $sent = true;
    }
}

require __DIR__ . '/../layouts/header.php';
?>
<main class="page-main container" style="padding-bottom:96px;max-width:680px;">
  <h1 class="h2-editorial" style="margin-bottom:10px;">Contact WanaAsili</h1>
  <p style="font-size:0.9375rem;color:var(--ink-muted);margin:0 0 28px;">
    Questions about our perfumes, fragrance sprays, wholesale, or your order? Write to us below.
  </p>
  <div class="panel-box">
    <?php if ($sent): ?>
      <p style="margin:0;color:var(--wa-plum);">Thank you — your message has been received. Our concierge team will respond shortly.</p>
    <?php else: ?>
      <?php if ($error !== ''): ?>
        <div style="padding:10px;background:var(--wa-blush);color:var(--wa-plum);margin-bottom:16px;font-size:0.875rem;"><?= e($error) ?></div>
      <?php endif; ?>
      <form method="POST" action="/contact">
        <?= csrf_field() ?>
        <div class="form-field"><label class="form-label" for="c_name">Name</label><input class="form-input" id="c_name" name="name" required></div>
        <div class="form-field"><label class="form-label" for="c_email">Email</label><input class="form-input" id="c_email" type="email" name="email" required></div>
        <div class="form-field"><label class="form-label" for="c_sub">Subject</label><input class="form-input" id="c_sub" name="subject" required></div>
        <div class="form-field"><label class="form-label" for="c_msg">Message</label><textarea class="form-input" id="c_msg" name="message" rows="5" required></textarea></div>
        <button type="submit" class="btn-primary">Send Message</button>
      </form>
    <?php endif; ?>
  </div>
</main>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
