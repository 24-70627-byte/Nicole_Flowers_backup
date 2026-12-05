<?php
require_once __DIR__ . '/../config.php';
if (empty($_SESSION['user_role']) || $_SESSION['user_role'] !== 'owner') {
  redirect(SITE_URL . '/owner_login.php');
}
markLateOrders($pdo);

$totalRevenue = (float)$pdo->query("SELECT COALESCE(SUM(total),0) FROM orders WHERE status <> 'cancelled'")->fetchColumn();
$totalOrders = (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE status <> 'cancelled'")->fetchColumn();
$avgOrder = $totalOrders > 0 ? $totalRevenue / $totalOrders : 0;
$pendingCount = (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE fulfillment_status IN ('pending','late')")->fetchColumn();
$completeCount = (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE fulfillment_status='complete'")->fetchColumn();
$payRows = $pdo->query("SELECT payment_method, COALESCE(SUM(total),0) AS revenue, COUNT(*) AS cnt FROM orders WHERE status <> 'cancelled' GROUP BY payment_method")->fetchAll();
$topBouquets = $pdo->query("SELECT b.name, COALESCE(SUM(oi.quantity),0) AS qty, COALESCE(SUM(oi.quantity*oi.price),0) AS revenue FROM order_items oi JOIN bouquets b ON b.id=oi.bouquet_id JOIN orders o ON o.id=oi.order_id WHERE o.status <> 'cancelled' GROUP BY b.id, b.name ORDER BY qty DESC LIMIT 8")->fetchAll();

header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="analytics_export.csv"');
$out = fopen('php://output', 'w');
fputcsv($out, ['Metric', 'Value']);
fputcsv($out, ['Total revenue', $totalRevenue]);
fputcsv($out, ['Total orders', $totalOrders]);
fputcsv($out, ['Average order value', round($avgOrder, 2)]);
fputcsv($out, ['Pending/late', $pendingCount]);
fputcsv($out, ['Completed', $completeCount]);
fputcsv($out, []);
fputcsv($out, ['Payment method', 'Orders', 'Revenue']);
foreach ($payRows as $r) { fputcsv($out, [$r['payment_method'], $r['cnt'], $r['revenue']]); }
fputcsv($out, []);
fputcsv($out, ['Bouquet', 'Qty', 'Revenue']);
foreach ($topBouquets as $b) { fputcsv($out, [$b['name'], $b['qty'], $b['revenue']]); }
fclose($out);
exit;