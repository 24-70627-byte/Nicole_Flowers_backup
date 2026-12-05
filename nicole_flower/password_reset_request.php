<?php
$pageTitle = 'Reset Password';
require_once 'includes/header.php';

$resetLink = '';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
    $error = 'Invalid security token.';
  } else {
    $email = trim($_POST['email'] ?? '');
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email=?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    if ($user) {
      $token = bin2hex(random_bytes(32));
      $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));
      $pdo->prepare("INSERT INTO password_resets (user_id, token, expires_at) VALUES (?,?,?)")
        ->execute([$user['id'], $token, $expires]);
      $resetLink = SITE_URL . '/reset_password.php?token=' . $token;
    }
    // Always show generic message
    setFlash('success', 'If an account exists for that email, a reset link has been generated.');
  }
}
?>
<div class="page-shell">
  <div class="page-intro">
    <span class="eyebrow">Account</span>
    <h1>Reset password</h1>
    <p>Enter your email to generate a password reset link.</p>
  </div>
  <?php if ($error): ?>
    <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
  <?php endif; ?>
  <?php $flashSuccess = getFlash('success'); if ($flashSuccess): ?>
    <div class="alert alert-success"><?php echo htmlspecialchars($flashSuccess); ?></div>
  <?php endif; ?>
  <?php if ($resetLink): ?>
    <div class="alert alert-success">Reset link (demo): <a href="<?php echo htmlspecialchars($resetLink); ?>"><?php echo htmlspecialchars($resetLink); ?></a></div>
  <?php endif; ?>
  <form method="post" class="checkout-card" style="max-width:480px;">
    <?php echo csrfField(); ?>
    <div class="form-group">
      <label class="form-label" for="email">Email address</label>
      <input type="email" id="email" name="email" class="form-control" required>
    </div>
    <button type="submit" class="btn btn-primary btn-block">Generate reset link</button>
  </form>
</div>
<?php require_once 'includes/footer.php'; ?>