<?php
$pageTitle = 'Notifications';
require_once 'includes/header.php';
requireLogin();

if (isset($_GET['read']) && (int)$_GET['read'] > 0) {
  $pdo->prepare("UPDATE notifications SET is_read=1 WHERE id=? AND user_id=?")->execute([(int)$_GET['read'], $_SESSION['user_id']]);
  redirect('notifications.php');
}

$stmt = $pdo->prepare("SELECT * FROM notifications WHERE user_id=? ORDER BY created_at DESC, id DESC");
$stmt->execute([$_SESSION['user_id']]);
$items = $stmt->fetchAll();
$pdo->prepare("UPDATE notifications SET is_read=1 WHERE user_id=?")->execute([$_SESSION['user_id']]);
?>
<div class="page-shell">
  <div class="page-topline">
    <a href="products.php" class="back-link"><i class="fa-solid fa-arrow-left"></i> Continue shopping</a>
  </div>
  <div class="page-intro">
    <span class="eyebrow">Updates</span>
    <h1>Notifications</h1>
    <p>Order updates and shop messages.</p>
  </div>
  <?php if (empty($items)): ?>
    <div class="cart-empty">
      <i class="fa-regular fa-bell"></i>
      <h2>No notifications yet</h2>
    </div>
  <?php else: ?>
    <div class="checkout-card">
      <?php foreach ($items as $n): ?>
        <div style="padding:10px 0;border-bottom:1px solid var(--border,#ddd);">
          <p style="margin:0;"><?php echo htmlspecialchars($n['message']); ?></p>
          <small><?php echo date('j M, g:i a', strtotime($n['created_at'])); ?></small>
          <?php if (!empty($n['link'])): ?>
            · <a href="<?php echo htmlspecialchars($n['link']); ?>">View</a>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>
<?php require_once 'includes/footer.php'; ?>