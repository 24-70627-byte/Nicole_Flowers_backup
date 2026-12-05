<?php
$pageTitle = 'Dashboard';
$active = 'analytics';
require_once 'header.php';
markLateOrders($pdo);

$totalRevenue = (float)$pdo->query("SELECT COALESCE(SUM(total),0) FROM orders WHERE status <> 'cancelled'")->fetchColumn();
$totalOrders = (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE status <> 'cancelled'")->fetchColumn();
$avgOrder = $totalOrders > 0 ? $totalRevenue / $totalOrders : 0;
$pendingCount = (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE fulfillment_status IN ('pending','late')")->fetchColumn();
$completeCount = (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE fulfillment_status='complete'")->fetchColumn();

// Revenue by payment method
$payRows = $pdo->query("SELECT payment_method, COALESCE(SUM(total),0) AS revenue, COUNT(*) AS cnt FROM orders WHERE status <> 'cancelled' GROUP BY payment_method")->fetchAll();

// Top bouquets
$topBouquets = $pdo->query("SELECT b.name, COALESCE(SUM(oi.quantity),0) AS qty, COALESCE(SUM(oi.quantity*oi.price),0) AS revenue
  FROM order_items oi JOIN bouquets b ON b.id=oi.bouquet_id JOIN orders o ON o.id=oi.order_id
  WHERE o.status <> 'cancelled' GROUP BY b.id, b.name ORDER BY qty DESC LIMIT 8")->fetchAll();

// Fulfillment distribution
$fulfillRows = $pdo->query("SELECT fulfillment_status, COUNT(*) AS cnt FROM orders GROUP BY fulfillment_status")->fetchAll();
$fulfillMap = [];
foreach ($fulfillRows as $r) { $fulfillMap[$r['fulfillment_status']] = (int)$r['cnt']; }

// Daily orders last 14 days
$daily = $pdo->query("SELECT DATE(created_at) AS d, COUNT(*) AS cnt, COALESCE(SUM(total),0) AS rev FROM orders WHERE status <> 'cancelled' AND created_at >= DATE_SUB(CURDATE(), INTERVAL 13 DAY) GROUP BY DATE(created_at) ORDER BY d ASC")->fetchAll();
$labels = [];
$counts = [];
$revs = [];
for ($i = 13; $i >= 0; $i--) {
  $day = date('Y-m-d', strtotime("-$i days"));
  $labels[] = date('j M', strtotime($day));
  $found = false;
  foreach ($daily as $r) {
    if ($r['d'] === $day) { $counts[] = (int)$r['cnt']; $revs[] = (float)$r['rev']; $found = true; break; }
  }
  if (!$found) { $counts[] = 0; $revs[] = 0; }
}
?>
<div class="admin-page-head">
  <div class="admin-title-block">
    <span class="eyebrow">Shop performance</span>
    <h1>Dashboard</h1>
    <p class="desc">Revenue, orders, and fulfillment insights.</p>
  </div>
  <div class="admin-date"><?php echo date('l, j F Y'); ?></div>
  <a href="analytics_export.php" class="btn btn-outline-green btn-sm" style="margin-left:12px;">Export CSV</a>
</div>

<div class="admin-container">
  <div class="stats-grid">
    <div class="stat-tile"><span>Total revenue</span><strong>₱<?php echo number_format($totalRevenue); ?></strong></div>
    <div class="stat-tile"><span>Total orders</span><strong><?php echo $totalOrders; ?></strong></div>
    <div class="stat-tile"><span>Avg order value</span><strong>₱<?php echo number_format($avgOrder); ?></strong></div>
    <div class="stat-tile"><span>Pending / late</span><strong><?php echo $pendingCount; ?></strong></div>
    <div class="stat-tile"><span>Completed</span><strong><?php echo $completeCount; ?></strong></div>
  </div>

  <div style="display:grid;grid-template-columns:2fr 1fr;gap:18px;margin-bottom:18px;">
    <div class="admin-card" style="background:var(--bg-card);border:1px solid var(--border);border-radius:8px;padding:16px;">
      <h3 style="margin:0 0 12px;">Orders & revenue (last 14 days)</h3>
      <canvas id="dailyChart" height="120"></canvas>
    </div>
    <div class="admin-card" style="background:var(--bg-card);border:1px solid var(--border);border-radius:8px;padding:16px;">
      <h3 style="margin:0 0 12px;">Fulfillment status</h3>
      <canvas id="fulfillChart" height="120"></canvas>
    </div>
  </div>

  <div style="display:grid;grid-template-columns:1fr 1fr;gap:18px;margin-bottom:18px;">
    <div class="admin-card" style="background:var(--bg-card);border:1px solid var(--border);border-radius:8px;padding:16px;">
      <h3 style="margin:0 0 12px;">Revenue by payment method</h3>
      <table class="data-table">
        <thead><tr><th>Method</th><th>Orders</th><th>Revenue</th></tr></thead>
        <tbody>
          <?php foreach ($payRows as $r): ?>
          <tr>
            <td><?php echo htmlspecialchars($r['payment_method']); ?></td>
            <td><?php echo (int)$r['cnt']; ?></td>
            <td>₱<?php echo number_format((float)$r['revenue']); ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <div class="admin-card" style="background:var(--bg-card);border:1px solid var(--border);border-radius:8px;padding:16px;">
      <h3 style="margin:0 0 12px;">Top bouquets</h3>
      <table class="data-table">
        <thead><tr><th>Bouquet</th><th>Qty</th><th>Revenue</th></tr></thead>
        <tbody>
          <?php foreach ($topBouquets as $b): ?>
          <tr>
            <td><?php echo htmlspecialchars($b['name']); ?></td>
            <td><?php echo (int)$b['qty']; ?></td>
            <td>₱<?php echo number_format((float)$b['revenue']); ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
(function () {
  var dailyLabels = <?php echo json_encode($labels); ?>;
  var dailyCounts = <?php echo json_encode($counts); ?>;
  var dailyRevs = <?php echo json_encode($revs); ?>;

  new Chart(document.getElementById('dailyChart'), {
    type: 'bar',
    data: {
      labels: dailyLabels,
      datasets: [
        { label: 'Orders', data: dailyCounts, backgroundColor: 'rgba(236,72,153,0.6)', yAxisID: 'y' },
        { label: 'Revenue', data: dailyRevs, type: 'line', borderColor: '#22c55e', yAxisID: 'y1' }
      ]
    },
    options: { responsive: true, scales: { y: { beginAtZero: true }, y1: { beginAtZero: true, position: 'right' } } }
  });

  var fulfillLabels = <?php echo json_encode(array_keys($fulfillMap)); ?>;
  var fulfillData = <?php echo json_encode(array_values($fulfillMap)); ?>;
  new Chart(document.getElementById('fulfillChart'), {
    type: 'doughnut',
    data: { labels: fulfillLabels, datasets: [{ data: fulfillData, backgroundColor: ['#fbbf24','#f97316','#2dd4bf','#22c55e','#ef4444'] }] },
    options: { responsive: true }
  });
})();
</script>

<?php require_once 'footer.php'; ?>