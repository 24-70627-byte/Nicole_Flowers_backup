<?php
$pageTitle = 'Pick Your Bouquet';
require_once 'includes/header.php';

$product = null;
if (isset($_GET['id'])) {
  $stmt = $pdo->prepare("SELECT * FROM bouquets WHERE id=? AND status='active'");
  $stmt->execute([$_GET['id']]);
  $product = $stmt->fetch();
}

$reviews = [];
$avgRating = 0;
if ($product) {
  $stmt = $pdo->prepare("SELECT r.*, u.full_name FROM reviews r JOIN users u ON u.id=r.user_id WHERE r.bouquet_id=? ORDER BY r.created_at DESC");
  $stmt->execute([$product['id']]);
  $reviews = $stmt->fetchAll();
  if ($reviews) {
    $sum = array_sum(array_column($reviews, 'rating'));
    $avgRating = round($sum / count($reviews), 1);
  }
}

// Handle review submission
if ($product && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'review') {
  if (verifyCsrf($_POST['csrf_token'] ?? '') && isLoggedIn()) {
    $rating = max(1, min(5, (int)($_POST['rating'] ?? 5)));
    $comment = trim($_POST['comment'] ?? '');
    $pdo->prepare("INSERT INTO reviews (bouquet_id, user_id, rating, comment) VALUES (?,?,?,?)")
      ->execute([$product['id'], $_SESSION['user_id'], $rating, $comment]);
    setFlash('success', 'Review submitted.');
    redirect('products.php?id=' . $product['id']);
  }
}

$q = trim($_GET['q'] ?? '');
?>
<div class="page-shell">

<?php if ($product): ?>
  <div class="page-topline">
    <a href="products.php" class="back-link"><i class="fa-solid fa-arrow-left"></i> Back to bouquets</a>
  </div>

  <section class="product-detail">
    <div class="product-detail-media">
      <img src="assets/images/<?php echo htmlspecialchars($product['image']); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>">
    </div>
    <div class="product-detail-info">
      <span class="eyebrow">The flower counter</span>
      <h1><?php echo htmlspecialchars($product['name']); ?></h1>
      <p class="detail-desc"><?php echo htmlspecialchars($product['description']); ?></p>
      <div class="detail-price">₱<?php echo number_format((float)$product['price']); ?></div>
      <?php if ($product['status'] === 'active' && (int)$product['stock'] > 0): ?>
      <form action="cart_action.php" method="post" class="detail-form">
        <?php echo csrfField(); ?>
        <input type="hidden" name="action" value="add">
        <input type="hidden" name="bouquet_id" value="<?php echo $product['id']; ?>">
        <input type="number" name="quantity" value="1" min="1" max="<?php echo max(1, (int)$product['stock']); ?>" class="form-control" aria-label="Quantity">
        <button type="submit" class="btn btn-primary">Add to cart</button>
      </form>
      <?php else: ?>
        <p class="sold-note">Currently sold out</p>
      <?php endif; ?>
      <a href="products.php" class="btn btn-secondary">Continue shopping</a>

      <div class="reviews-section" style="margin-top:24px;">
        <h3>Reviews <?php if ($reviews): ?>(<?php echo count($reviews); ?> · <?php echo $avgRating; ?>/5)<?php endif; ?></h3>
        <?php if ($reviews): ?>
          <?php foreach ($reviews as $r): ?>
            <div class="review-item" style="border-top:1px solid var(--border,#ddd);padding:10px 0;">
              <strong><?php echo htmlspecialchars($r['full_name']); ?></strong>
              <span style="color:#f59e0b;"><?php echo str_repeat('★', (int)$r['rating']) . str_repeat('☆', 5-(int)$r['rating']); ?></span>
              <p style="margin:4px 0;"><?php echo nl2br(htmlspecialchars($r['comment'])); ?></p>
              <small><?php echo date('j M Y', strtotime($r['created_at'])); ?></small>
            </div>
          <?php endforeach; ?>
        <?php else: ?>
          <p>No reviews yet.</p>
        <?php endif; ?>

        <?php if (isLoggedIn()): ?>
          <form method="post" style="margin-top:16px;">
            <?php echo csrfField(); ?>
            <input type="hidden" name="action" value="review">
            <div class="form-group">
              <label class="form-label">Rating</label>
              <select name="rating" class="form-control" style="max-width:120px;">
                <?php for ($i=5;$i>=1;$i--): ?>
                  <option value="<?php echo $i; ?>"><?php echo $i; ?> stars</option>
                <?php endfor; ?>
              </select>
            </div>
            <div class="form-group">
              <label class="form-label">Comment</label>
              <textarea name="comment" class="form-control" rows="3" placeholder="Share your experience..."></textarea>
            </div>
            <button type="submit" class="btn btn-primary btn-sm">Submit review</button>
          </form>
        <?php else: ?>
          <p><a href="login.php">Log in</a> to leave a review.</p>
        <?php endif; ?>
      </div>
    </div>
  </section>

<?php else: ?>
  <div class="catalog-head">
    <div class="catalog-copy">
      <span class="eyebrow">The flower counter</span>
      <h1>Pick your bouquet</h1>
      <p>Designed around the most beautiful stems at market this week. Each bouquet is unique, but the feeling remains.</p>
    </div>
    <a class="shop-all" href="products.php">Shop all flowers <i class="fa-solid fa-arrow-right"></i></a>
  </div>

  <?php if ($q !== ''): ?>
    <p class="catalog-search-note">Showing results for “<?php echo htmlspecialchars($q); ?>” · <a href="products.php">Clear search</a></p>
  <?php endif; ?>

  <?php
  $perPage = 12;
  $page = max(1, (int)($_GET['page'] ?? 1));
  $offset = ($page - 1) * $perPage;
  if ($q !== '') {
    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM bouquets WHERE status='active' AND (name LIKE ? OR description LIKE ?)");
    $countStmt->execute(['%' . $q . '%', '%' . $q . '%']);
    $total = (int)$countStmt->fetchColumn();
    $stmt = $pdo->prepare("SELECT * FROM bouquets WHERE status='active' AND (name LIKE ? OR description LIKE ?) ORDER BY created_at ASC, id ASC LIMIT ? OFFSET ?");
    $stmt->bindValue(1, '%' . $q . '%', PDO::PARAM_STR);
    $stmt->bindValue(2, '%' . $q . '%', PDO::PARAM_STR);
    $stmt->bindValue(3, $perPage, PDO::PARAM_INT);
    $stmt->bindValue(4, $offset, PDO::PARAM_INT);
    $stmt->execute();
  } else {
    $total = (int)$pdo->query("SELECT COUNT(*) FROM bouquets WHERE status='active'")->fetchColumn();
    $stmt = $pdo->prepare("SELECT * FROM bouquets WHERE status='active' ORDER BY created_at ASC, id ASC LIMIT ? OFFSET ?");
    $stmt->bindValue(1, $perPage, PDO::PARAM_INT);
    $stmt->bindValue(2, $offset, PDO::PARAM_INT);
    $stmt->execute();
  }
  $bouquets = $stmt->fetchAll();
  $totalPages = max(1, (int)ceil($total / $perPage));
  if ($page > $totalPages) { $page = $totalPages; }
  ?>

  <?php if (empty($bouquets)): ?>
    <div class="cart-empty">
      <i class="fa-solid fa-seedling"></i>
      <h2>No bouquets found</h2>
      <a href="products.php" class="btn btn-primary">Shop all flowers</a>
    </div>
  <?php else: ?>
  <div class="bouquet-grid">
    <?php foreach ($bouquets as $row): ?>
    <article class="bouquet-card">
      <div class="bouquet-media">
        <a href="products.php?id=<?php echo $row['id']; ?>" aria-label="<?php echo htmlspecialchars($row['name']); ?>">
          <img src="assets/images/<?php echo htmlspecialchars($row['image']); ?>" alt="<?php echo htmlspecialchars($row['name']); ?>">
        </a>
        <?php if (!empty($row['featured'])): ?>
          <span class="badge-pill">Bestseller</span>
        <?php elseif (!empty($row['is_new'])): ?>
          <span class="badge-pill new">New</span>
        <?php endif; ?>
        <?php if ($row['status'] === 'active' && (int)$row['stock'] > 0): ?>
        <form action="cart_action.php" method="post">
          <?php echo csrfField(); ?>
          <input type="hidden" name="action" value="add">
          <input type="hidden" name="bouquet_id" value="<?php echo $row['id']; ?>">
          <input type="hidden" name="quantity" value="1">
          <button type="submit" class="cart-orb" aria-label="Add <?php echo htmlspecialchars($row['name']); ?> to cart">
            <i class="fa-solid fa-bag-shopping"></i>
          </button>
        </form>
        <?php else: ?>
          <span class="cart-orb" aria-hidden="true"><i class="fa-solid fa-ban"></i></span>
        <?php endif; ?>
      </div>
      <div class="bouquet-title-row">
        <h3><a href="products.php?id=<?php echo $row['id']; ?>"><?php echo htmlspecialchars($row['name']); ?></a></h3>
        <span class="bouquet-price">₱<?php echo number_format((float)$row['price']); ?></span>
      </div>
      <p class="bouquet-desc"><?php echo htmlspecialchars($row['description']); ?></p>
    </article>
    <?php endforeach; ?>
  </div>
  <?php if ($totalPages > 1): ?>
  <div class="admin-pagination" style="margin-top:18px;">
    <?php for ($p = 1; $p <= $totalPages; $p++): ?>
      <a class="page-btn <?php echo $p === $page ? 'active' : ''; ?>" href="products.php?<?php echo http_build_query(array_merge($_GET, ['page' => $p])); ?>"><?php echo $p; ?></a>
    <?php endfor; ?>
  </div>
  <?php endif; ?>
  <?php endif; ?>
<?php endif; ?>

</div>

<?php require_once 'includes/footer.php'; ?>
