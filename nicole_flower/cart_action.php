<?php
require_once 'config.php';

$isAjax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  if ($isAjax) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Invalid request.']);
    exit;
  }
  redirect('cart.php');
}

if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
  if ($isAjax) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Invalid security token.']);
    exit;
  }
  setFlash('error', 'Invalid security token.');
  redirect('cart.php');
}

if (!isLoggedIn()) {
  if ($isAjax) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'redirect' => 'login.php', 'message' => 'Please log in.']);
    exit;
  }
  redirect('login.php');
}

$action = $_POST['action'] ?? '';
$redirectTo = $_POST['redirect'] ?? 'cart.php';

if (!isset($_SESSION['cart'])) {
  $_SESSION['cart'] = [];
}

switch ($action) {
  case 'add':
    $bouquetId = (int)($_POST['bouquet_id'] ?? 0);
    $quantity = max(1, (int)($_POST['quantity'] ?? 1));
    $added = false;
    if ($bouquetId > 0) {
      $stmt = $pdo->prepare("SELECT id, name, price, image, stock FROM bouquets WHERE id=? AND status='active'");
      $stmt->execute([$bouquetId]);
      $bouquet = $stmt->fetch();
      if ($bouquet) {
        $key = $bouquetId;
        if (isset($_SESSION['cart'][$key])) {
          $_SESSION['cart'][$key]['quantity'] += $quantity;
        } else {
          $_SESSION['cart'][$key] = [
            'name' => $bouquet['name'],
            'price' => (float)$bouquet['price'],
            'image' => $bouquet['image'],
            'quantity' => $quantity,
          ];
        }
        setFlash('success', 'Added to cart.');
        $added = true;
      }
    }
    if ($isAjax) {
      $cartCount = isset($_SESSION['cart']) ? array_sum(array_column($_SESSION['cart'], 'quantity')) : 0;
      header('Content-Type: application/json');
      echo json_encode([
        'success' => $added,
        'message' => $added ? 'Added to cart.' : 'Could not add to cart.',
        'cartCount' => $cartCount,
      ]);
      exit;
    }
    // Stay on the page the user was on instead of auto-going to cart/checkout.
    $back = $_SERVER['HTTP_REFERER'] ?? 'products.php';
    $parsedBack = parse_url($back);
    $backHost = $parsedBack['host'] ?? '';
    if (!empty($parsedBack['port'])) {
      $backHost .= ':' . $parsedBack['port'];
    }
    $backPath = basename($parsedBack['path'] ?? 'products.php');
    if ($backHost !== '' && $backHost !== ($_SERVER['HTTP_HOST'] ?? '') || in_array($backPath, ['cart.php', 'checkout.php'], true)) {
      $back = 'products.php';
    }
    redirect($back);
    break;

  case 'update':
    $key = (int)($_POST['key'] ?? 0);
    $updatedQty = 0;
    if (isset($_SESSION['cart'][$key])) {
      if (isset($_POST['delta'])) {
        $quantity = (int)$_SESSION['cart'][$key]['quantity'] + (int)$_POST['delta'];
      } else {
        $quantity = (int)($_POST['quantity'] ?? 1);
      }
      $_SESSION['cart'][$key]['quantity'] = max(1, min(99, $quantity));
      $updatedQty = $_SESSION['cart'][$key]['quantity'];
      setFlash('success', 'Cart updated.');
    }
    if ($isAjax) {
      $cartCount = isset($_SESSION['cart']) ? array_sum(array_column($_SESSION['cart'], 'quantity')) : 0;
      $subtotal = 0;
      foreach ($_SESSION['cart'] as $it) { $subtotal += $it['price'] * $it['quantity']; }
      header('Content-Type: application/json');
      echo json_encode([
        'success' => true,
        'message' => 'Cart updated.',
        'cartCount' => $cartCount,
        'quantity' => $updatedQty,
        'subtotal' => $subtotal,
      ]);
      exit;
    }
    redirect('cart.php');
    break;

  case 'remove':
    $key = (int)($_POST['key'] ?? 0);
    if (isset($_SESSION['cart'][$key])) {
      unset($_SESSION['cart'][$key]);
      setFlash('success', 'Item removed.');
    }
    if ($isAjax) {
      $cartCount = isset($_SESSION['cart']) ? array_sum(array_column($_SESSION['cart'], 'quantity')) : 0;
      $subtotal = 0;
      foreach ($_SESSION['cart'] as $it) { $subtotal += $it['price'] * $it['quantity']; }
      header('Content-Type: application/json');
      echo json_encode([
        'success' => true,
        'message' => 'Item removed.',
        'cartCount' => $cartCount,
        'subtotal' => $subtotal,
      ]);
      exit;
    }
    redirect('cart.php');
    break;

  case 'notes':
    $_SESSION['cart_notes'] = [
      'gift_note' => trim($_POST['gift_note'] ?? ''),
      'florist_note' => trim($_POST['florist_note'] ?? ''),
    ];
    setFlash('success', 'Finishing touches saved.');
    redirect($redirectTo === 'checkout.php' ? 'checkout.php' : 'cart.php');
    break;

  case 'clear':
    $_SESSION['cart'] = [];
    unset($_SESSION['cart_notes']);
    setFlash('success', 'Cart cleared.');
    redirect('cart.php');
    break;

  default:
    redirect('cart.php');
}
