<?php
$pageTitle = 'Set New Password';
require_once 'includes/header.php';

$token = $_GET['token'] ?? '';
$error = '';
$valid = false;
$reset = null;
if ($token) {
  $stmt = $pdo->prepare("SELECT * FROM password_resets WHERE token=? AND used=0 AND expires_at > NOW()");
  $stmt->execute([$token]);
  $reset = $stmt->fetch();
  if ($reset) { $valid = true; }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $valid) {
  if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
    $error = 'Invalid security token.';
  } else {
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';
    if (strlen($password) < 6) {
      $error = 'Password must be at least 6 characters.';
    } elseif ($password !== $confirm) {
      $error = 'Passwords do not match.';
    } else {
      $hash = password_hash($password, PASSWORD_DEFAULT);
      $pdo->prepare("UPDATE users SET password=? WHERE id=?")->execute([$hash, $reset['user_id']]);
      $pdo->prepare("UPDATE password_resets SET used=1 WHERE id=?")->execute([$reset['id']]);
      setFlash('success', 'Password updated. Please log in.');
      redirect('login.php');
    }
  }
}
?>
<div class="page-shell">
  <div class="page-intro">
    <span class="eyebrow">Account</span>
    <h1>Set new password</h1>
  </div>
  <?php if ($error): ?>
    <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
  <?php endif; ?>
  <?php if (!$valid): ?>
    <div class="alert alert-error">This reset link is invalid or expired.</div>
  <?php else: ?>
    <form method="post" class="checkout-card" style="max-width:480px;">
      <?php echo csrfField(); ?>
      <div class="form-group">
        <label class="form-label" for="password">New password</label>
        <input type="password" id="password" name="password" class="form-control" required>
      </div>
      <div class="form-group">
        <label class="form-label" for="confirm_password">Confirm password</label>
        <input type="password" id="confirm_password" name="confirm_password" class="form-control" required>
      </div>
      <button type="submit" class="btn btn-primary btn-block">Update password</button>
    </form>
  <?php endif; ?>
</div>
<?php require_once 'includes/footer.php'; ?>