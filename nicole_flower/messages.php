<?php
$pageTitle = 'My Messages';
require_once 'includes/header.php';
requireLogin();

$stmt = $pdo->prepare("SELECT * FROM users WHERE id=?");
$stmt->execute([$_SESSION['user_id']]);
$currentUser = $stmt->fetch();

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
    $error = 'Invalid security token.';
  } else {
    $message = trim($_POST['message'] ?? '');
    if ($message === '') {
      $error = 'Please enter a message.';
    } else {
      $pdo->prepare("INSERT INTO messages (user_id, name, email, sender, message, is_read) VALUES (?,?,?,?, 'customer', 0)")
        ->execute([
          $_SESSION['user_id'],
          $currentUser['full_name'] ?? 'Customer',
          $currentUser['email'] ?? '',
          $message,
        ]);
      setFlash('success', 'Message sent. We will reply shortly.');
      redirect('messages.php');
    }
  }
}

// Mark owner replies as read for this user
$pdo->prepare("UPDATE messages SET is_read=1 WHERE user_id=? AND sender='owner'")->execute([$_SESSION['user_id']]);

$stmt = $pdo->prepare("SELECT * FROM messages WHERE user_id=? ORDER BY created_at ASC, id ASC");
$stmt->execute([$_SESSION['user_id']]);
$thread = $stmt->fetchAll();
?>
<div class="page-shell">
  <div class="page-topline">
    <a href="products.php" class="back-link"><i class="fa-solid fa-arrow-left"></i> Continue shopping</a>
    <a href="orders.php" class="back-link"><i class="fa-solid fa-box-open"></i> My orders</a>
  </div>

  <div class="page-intro">
    <span class="eyebrow">Your conversation</span>
    <h1>Messages</h1>
    <p>Chat with the florist about your bouquets, customizations, and pickups.</p>
  </div>

  <?php if ($error): ?>
    <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
  <?php endif; ?>

  <div class="inbox-layout" style="grid-template-columns:1fr;">
    <section class="thread-view">
      <div class="thread-body" style="min-height:200px;">
        <?php if (empty($thread)): ?>
          <p class="checkout-help">No messages yet. Send your first note below.</p>
        <?php else: ?>
          <?php foreach ($thread as $m): ?>
            <div class="bubble-wrap <?php echo $m['sender'] === 'customer' ? 'out' : 'in'; ?>">
              <div class="bubble <?php echo $m['sender'] === 'customer' ? 'out' : 'in'; ?>"><?php echo nl2br(htmlspecialchars($m['message'])); ?></div>
              <div class="bubble-time"><?php echo date('j M, g:i a', strtotime($m['created_at'])); ?></div>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>

      <form method="post" class="reply-row" style="margin-top:12px;">
        <?php echo csrfField(); ?>
        <input type="text" name="message" class="form-control" placeholder="Write a message..." aria-label="Message" required>
        <button type="submit" class="btn-save" aria-label="Send message"><i class="fa-solid fa-arrow-right"></i></button>
      </form>
    </section>
  </div>
</div>
<?php require_once 'includes/footer.php'; ?>