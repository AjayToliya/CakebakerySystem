<?php
session_start();
require __DIR__ . '/includes/dbconnection.php';
require __DIR__ . '/includes/cart.php';

$return = bakery_safe_return($_POST['return'] ?? 'menu.php', 'menu.php');
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !bakery_csrf_ok()) {
    bakery_flash('The cart form expired. Please try again.', 'error');
    header('Location: ' . $return);
    exit;
}

$productId = filter_var($_POST['product_id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$quantity = filter_var($_POST['quantity'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 20]]);
if (!$productId || !$quantity) {
    bakery_flash('Choose a cake and a quantity from 1 to 20.', 'error');
    header('Location: ' . $return);
    exit;
}

$statement = $con->prepare(
    'SELECT id, name, needs_photo, stock FROM products WHERE id = ? AND is_available = 1 LIMIT 1'
);
$statement->bind_param('i', $productId);
$statement->execute();
$product = $statement->get_result()->fetch_assoc();
if (!$product) {
    bakery_flash('That cake is not on the menu right now.', 'error');
    header('Location: menu.php');
    exit;
}

$customImage = null;
if ((int) $product['needs_photo'] === 1) {
    $saved = bakery_save_image($_FILES['photo'] ?? [], 'assets/images/custom');
    if ($saved['error'] !== '') {
        bakery_flash($saved['error'], 'error');
        header('Location: product.php?id=' . (int) $product['id']);
        exit;
    }
    $customImage = $saved['path'];
}

$key = bakery_cart_key();
$existing = $con->prepare('SELECT quantity FROM cart_items WHERE cart_key = ? AND product_id = ? LIMIT 1');
$existing->bind_param('si', $key, $productId);
$existing->execute();
$already = (int) ($existing->get_result()->fetch_assoc()['quantity'] ?? 0);
if ($already + $quantity > (int) $product['stock']) {
    bakery_flash('Only ' . (int) $product['stock'] . ' left for ' . $product['name'] . '.', 'error');
    header('Location: ' . $return);
    exit;
}
$imageValue = $customImage ?? '';
$save = $con->prepare(
    'INSERT INTO cart_items (cart_key, product_id, quantity, custom_image)
     VALUES (?, ?, ?, NULLIF(?, \'\'))
     ON DUPLICATE KEY UPDATE
        quantity = LEAST(20, quantity + VALUES(quantity)),
        custom_image = COALESCE(NULLIF(VALUES(custom_image), \'\'), custom_image)'
);
$save->bind_param('siis', $key, $productId, $quantity, $imageValue);
$save->execute();

bakery_flash($product['name'] . ' was added to your cart.');
header('Location: cart.php');
exit;
