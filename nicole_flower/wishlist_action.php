<?php
require_once 'config.php';
if (!isLoggedIn()) { redirect('login.php'); }
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verifyCsrf($_POST['csrf_token'] ?? '')) {
  redirect('products.php');
}
$action = $_POST['action'] ?? '';
$bid = (int)($_POST['bouquet_id'] ?? 0);
if ($bid > 0) {
  if ($action === 'add') {
    $pdo->prepare("INSERT IGNORE INTO wishlist (user_id, bouquet_id) VALUES (?,?)")->execute([$_SESSION['user_id'], $bid]);
    setFlash('success', 'Added to wishlist.');
  } elseif ($action === 'remove') {
    $pdo->prepare("DELETE FROM wishlist WHERE user_id=? AND bouquet_id=?")->execute([$_SESSION['user_id'], $bid]);
    setFlash('success', 'Removed from wishlist.');
  }
}
$redirect = $_POST['redirect'] ?? 'products.php';
redirect($redirect);
?>