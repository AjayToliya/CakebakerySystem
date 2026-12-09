<?php
session_start();
if (empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
require __DIR__ . '/includes/dbconnection.php';

$userId = (int) $_SESSION['user_id'];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'cancel') {
    $orderId = filter_var($_POST['order_id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if (!bakery_csrf_ok() || !$orderId) {
        bakery_flash('That order could not be cancelled. Reload the page and try again.', 'error');
    } else {
        $cancel = $con->prepare(
            'UPDATE orders SET status = \'Cancelled\' WHERE id = ? AND user_id = ? AND status = \'Pending\''
        );
        $cancel->bind_param('ii', $orderId, $userId);
        $cancel->execute();
        bakery_flash($cancel->affected_rows > 0
            ? 'The pending order was cancelled.'
            : 'Only a pending order can be cancelled.');
    }
    header('Location: orders.php');
    exit;
}
$orders = $con->prepare(
    'SELECT id, order_code, total, status, delivery_date, delivery_slot, address_line, city, pincode, created_at
     FROM orders WHERE user_id = ? ORDER BY id DESC'
);
$orders->bind_param('i', $userId);
$orders->execute();
$orderRows = $orders->get_result()->fetch_all(MYSQLI_ASSOC);

$items = $con->prepare(
    'SELECT oi.order_id, oi.product_id, oi.product_name, oi.quantity, oi.unit_price, oi.custom_image
     FROM order_items oi
     JOIN orders o ON o.id = oi.order_id
     WHERE o.user_id = ?
     ORDER BY oi.id'
);
$items->bind_param('i', $userId);
$items->execute();
$itemsByOrder = [];
foreach ($items->get_result() as $item) {
    $itemsByOrder[(int) $item['order_id']][] = $item;
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>My Orders | Sweet Cake</title>
    <link rel="stylesheet" href="assets/css/simple.css">
</head>
<body>
    <?php include __DIR__ . '/includes/site-nav.php'; ?>
    <main>
        <div class="banner">
            <h1>My Orders</h1>
            <div class="crumb"><a href="home.php">Home</a> › Orders</div>
        </div>
        <section class="section">
            <div class="container">
                <?php if (!$orderRows): ?>
                    <div class="cart-empty">
                        <h2>No orders yet</h2>
                        <p>When you place an order, its status will show here.</p>
                        <a class="button" href="menu.php">Browse the menu</a>
                    </div>
                <?php else: ?>
                    <div class="order-list">
                        <?php foreach ($orderRows as $order): ?>
                            <article class="order-card">
                                <div class="order-card-head">
                                    <div>
                                        <h2><?= bakery_h($order['order_code']) ?></h2>
                                        <p><?= bakery_h(date('d M Y, h:i A', strtotime($order['created_at']))) ?></p>
                                    </div>
                                    <span class="status-pill <?= bakery_h(bakery_status_class($order['status'])) ?>"><?= bakery_h($order['status']) ?></span>
                                </div>
                                <ul>
                                    <?php foreach ($itemsByOrder[(int) $order['id']] ?? [] as $item): ?>
                                        <li>
                                            <?= (int) $item['quantity'] ?> × <?= bakery_h($item['product_name']) ?>
                                            · ₹<?= number_format((float) $item['unit_price'], 2) ?>
                                            <?php if (!empty($item['custom_image'])): ?>
                                                · photo attached
                                            <?php endif; ?>
                                            <?php if ($order['status'] === 'Completed' && !empty($item['product_id'])): ?>
                                                · <a href="product.php?id=<?= (int) $item['product_id'] ?>#review">Write a review</a>
                                            <?php endif; ?>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                                <p>
                                    Deliver <?= bakery_h(date('d M Y', strtotime($order['delivery_date']))) ?>,
                                    <?= bakery_h($order['delivery_slot']) ?><br>
                                    <?= bakery_h($order['address_line']) ?>, <?= bakery_h($order['city']) ?> <?= bakery_h($order['pincode']) ?>
                                </p>
                                <p class="product-price">Total ₹<?= number_format((float) $order['total'], 2) ?></p>
                                <?php if ($order['status'] === 'Pending'): ?>
                                    <form method="post">
                                        <input type="hidden" name="csrf" value="<?= bakery_h(bakery_csrf()) ?>">
                                        <input type="hidden" name="action" value="cancel">
                                        <input type="hidden" name="order_id" value="<?= (int) $order['id'] ?>">
                                        <button class="text-button" type="submit">Cancel this order</button>
                                    </form>
                                <?php endif; ?>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </section>
    </main>
    <?php include __DIR__ . '/includes/site-footer.php'; ?>
</body>
</html>
