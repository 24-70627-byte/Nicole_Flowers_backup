<?php
require_once __DIR__ . '/../config.php';
requireOwner();
$pageTitle = isset($pageTitle) ? $pageTitle : 'Admin';
$active = isset($active) ? $active : 'bouquets';

$orderCount = (int)$pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn();
$unreadCount = (int)$pdo->query("SELECT COUNT(*) FROM messages WHERE sender='customer' AND is_read=0")->fetchColumn();
$pendingOrderCount = (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE fulfillment_status IN ('pending','late')")->fetchColumn();
$lowStockCount = (int)$pdo->query("SELECT COUNT(*) FROM bouquets WHERE status='active' AND stock <= 5")->fetchColumn();
$notifCount = $unreadCount + $pendingOrderCount + $lowStockCount;

$lowStockItems = $pdo->query("SELECT id, name, stock FROM bouquets WHERE status='active' AND stock <= 5 ORDER BY stock ASC, id DESC LIMIT 5")->fetchAll();

// Recent items needing attention
$notifMessages = $pdo->query("SELECT id, name, message, created_at FROM messages WHERE sender='customer' AND is_read=0 ORDER BY created_at DESC, id DESC LIMIT 5")->fetchAll();
$notifOrders = $pdo->query("SELECT id, order_number, full_name_placeholder, fulfillment_status, created_at FROM (SELECT o.id, o.order_number, u.full_name AS full_name_placeholder, o.fulfillment_status, o.created_at FROM orders o JOIN users u ON u.id=o.user_id WHERE o.fulfillment_status IN ('pending','late') ORDER BY o.created_at DESC, o.id DESC LIMIT 5) t")->fetchAll();

$ownerName = $_SESSION['user_full_name'] ?? 'Owner';
$ownerFirst = preg_split('/\s+/', trim($ownerName))[0] ?: 'Owner';
$ownerInitial = strtoupper(mb_substr($ownerName, 0, 1));

$navItems = [
  'analytics' => ['analytics.php', 'fa-solid fa-chart-line', 'Dashboard', null],
  'orders' => ['orders.php', 'fa-regular fa-clipboard', 'Orders', $orderCount],
  'bouquets' => ['bouquets.php', 'fa-solid fa-seedling', 'Bouquets', null],
  'customers' => ['customers.php', 'fa-regular fa-user', 'Customers', null],
  'settings' => ['settings.php', 'fa-solid fa-gear', 'Shop settings', null],
  'inbox' => ['inbox.php', 'fa-regular fa-envelope', 'Inbox', $unreadCount ?: null],
  'dashboard' => ['dashboard.php', 'fa-solid fa-chart-simple', 'Overview', null],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?php echo htmlspecialchars($pageTitle); ?> | <?php echo SITE_NAME; ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Playfair+Display:ital,wght@0,400;0,500;0,600;0,700;1,400;1,500&display=swap" rel="stylesheet">
  <link href="../assets/css/style.css" rel="stylesheet">
</head>
<body class="admin-body">
<div class="admin-shell">
  <div class="admin-top-strip"></div>

  <header class="admin-topbar">
    <div class="admin-topbar-inner">
      <a href="../index.php" class="admin-view-store"><i class="fa-solid fa-arrow-up-right-from-square"></i> View storefront</a>

      <a href="orders.php" class="admin-logo" aria-label="Nicole's Flowers and Greens admin">
        <span class="line-1">Nicole's</span>
        <span class="line-2">Flowers &amp; Greens</span>
      </a>

      <div class="admin-topbar-right">
        <div class="admin-notif" id="adminNotif">
          <button type="button" class="admin-notif-btn" id="adminNotifBtn" aria-label="Notifications">
            <i class="fa-regular fa-bell"></i>
            <?php if ($notifCount > 0): ?>
              <span class="admin-notif-badge"><?php echo $notifCount > 9 ? '9+' : $notifCount; ?></span>
            <?php endif; ?>
          </button>
          <div class="admin-notif-dropdown" id="adminNotifDropdown">
            <div class="admin-notif-head">Notifications</div>
            <?php if ($notifCount === 0): ?>
              <div class="admin-notif-empty">You're all caught up.</div>
            <?php else: ?>
              <?php if ($notifMessages): ?>
                <div class="admin-notif-section">Unread messages</div>
                <?php foreach ($notifMessages as $m): ?>
                  <a class="admin-notif-item" href="inbox.php">
                    <span class="admin-notif-title"><?php echo htmlspecialchars($m['name']); ?></span>
                    <span class="admin-notif-meta"><?php echo htmlspecialchars(mb_strimwidth($m['message'], 0, 40, '…')); ?></span>
                  </a>
                <?php endforeach; ?>
              <?php endif; ?>
              <?php if ($notifOrders): ?>
                <div class="admin-notif-section">Orders needing attention</div>
                <?php foreach ($notifOrders as $o): ?>
                  <a class="admin-notif-item" href="orders.php?selected=<?php echo (int)$o['id']; ?>">
                    <span class="admin-notif-title">Order #<?php echo htmlspecialchars($o['order_number']); ?> · <?php echo htmlspecialchars($o['full_name_placeholder']); ?></span>
                    <span class="admin-notif-meta"><?php echo htmlspecialchars(ucfirst($o['fulfillment_status'])); ?> pickup</span>
                  </a>
                <?php endforeach; ?>
              <?php endif; ?>
            <?php endif; ?>
            <?php if ($lowStockItems): ?>
              <div class="admin-notif-section">Low stock</div>
              <?php foreach ($lowStockItems as $b): ?>
                <a class="admin-notif-item" href="bouquets.php">
                  <span class="admin-notif-title"><?php echo htmlspecialchars($b['name']); ?></span>
                  <span class="admin-notif-meta">Only <?php echo (int)$b['stock']; ?> left in stock</span>
                </a>
              <?php endforeach; ?>
            <?php endif; ?>
          </div>
        </div>

        <div class="admin-owner">
          <span class="avatar"><?php echo htmlspecialchars($ownerInitial); ?></span>
          <span class="owner-name"><?php echo htmlspecialchars($ownerFirst); ?></span>
          <span class="owner-role">· Owner</span>
        </div>
      </div>

      <script>
      (function () {
        var btn = document.getElementById('adminNotifBtn');
        var dd = document.getElementById('adminNotifDropdown');
        if (!btn || !dd) return;
        btn.addEventListener('click', function (e) {
          e.stopPropagation();
          dd.classList.toggle('open');
        });
        document.addEventListener('click', function () { dd.classList.remove('open'); });
      })();
      </script>
    </div>
  </header>

  <nav class="admin-navbar" aria-label="Admin navigation">
    <div class="admin-navbar-inner">
      <div class="admin-tabs">
        <?php foreach ($navItems as $key => [$href, $icon, $label, $count]): ?>
          <a href="<?php echo $href; ?>" class="admin-tab <?php echo $active === $key ? 'active' : ''; ?>">
            <i class="<?php echo $icon; ?>"></i>
            <?php echo htmlspecialchars($label); ?>
            <?php if ($count !== null): ?><span class="tab-count"><?php echo (int)$count; ?></span><?php endif; ?>
          </a>
        <?php endforeach; ?>
      </div>
      <a href="../logout.php" class="admin-signout"><i class="fa-solid fa-arrow-right-from-bracket"></i> Sign out</a>
    </div>
  </nav>

  <main class="admin-main">
    <?php
    $flashError = getFlash('error');
    $flashSuccess = getFlash('success');
    if ($flashError): ?>
      <div class="admin-container" style="padding-top:18px;">
        <div class="alert alert-error"><?php echo htmlspecialchars($flashError); ?></div>
      </div>
    <?php endif; ?>
    <?php if ($flashSuccess): ?>
      <div class="admin-container" style="padding-top:18px;">
        <div class="alert alert-success"><?php echo htmlspecialchars($flashSuccess); ?></div>
      </div>
    <?php endif; ?>
