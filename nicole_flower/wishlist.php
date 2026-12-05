<?php
$pageTitle = 'My Wishlist';
require_once 'includes/header.php';
requireLogin();

$stmt = $pdo->prepare("SELECT b.* FROM wishlist w JOIN bouquets b ON b.id=w.bouquet_id WHERE w.user_id=? ORDER BY w.created_at DESC");
$stmt->execute([$_SESSION['user_id']]);
$items = $stmt->fetchAll();
?>
<div class="page-shell">
  <div class="page-topline">
    <a href="products.php" class="back-link"><i class="fa-solid fa-arrow-left"></i> Continue shopping</a>
  </div>
  <div class="page-intro">
    <span class="eyebrow">Saved bouquets</span>
    <h1>Wishlist</h1>
    <p>The bouquets you've set aside for later.</p>
  </div>

  <?php if (empty($items)): ?>
    <div class="cart-empty">
      <i class="fa-regular fa-heart"></i>
      <h2>Your wishlist is empty</h2>
      <a href="products.php" class="btn btn-primary">Shop fresh flowers</a>
    </div>
  <?php else: ?>
    <div class="bouquet-grid">
      <?php foreach ($items as $row): ?>
      <article class="bouquet-card">
        <div class="bouquet-media">
          <a href="products.php?id=<?php echo $row['id']; ?>"><img src="assets/images/<?php echo htmlspecialchars($row['image']); ?>" alt="<?php echo htmlspecialchars($row['name']); ?>"></a>
        </div>
        <div class="bouquet-title-row">
          <h3><a href="products.php?id=<?php echo $row['id']; ?>"><?php echo htmlspecialchars($row['name']); ?></a></h3>
          <span class="bouquet-price">₱<?php echo number_format((float)$row['price']); ?></span>
        </div>
        <form action="wishlist_action.php" method="post" style="margin-top:8px;">
          <?php echo csrfField(); ?>
          <input type="hidden" name="action" value="remove">
          <input type="hidden" name="bouquet_id" value="<?php echo $row['id']; ?>">
          <input type="hidden" name="redirect" value="wishlist.php">
          <button type="submit" class="btn btn-outline-green btn-sm">Remove</button>
        </form>
      </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>
<?php require_once 'includes/footer.php'; ?>