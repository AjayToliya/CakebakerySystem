<?php
session_start();
require __DIR__ . '/includes/dbconnection.php';
require __DIR__ . '/includes/cart.php';

$slots = ['10:00–12:00', '12:00–14:00', '16:00–18:00', '18:00–20:00'];
$cartMessage = '';
$key = bakery_cart_key();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if (!bakery_csrf_ok()) {
        $cartMessage = 'The form expired. Reload the page and try again.';
    } elseif ($action === 'update') {
        $productId = filter_var($_POST['product_id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $quantity = filter_var($_POST['quantity'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 20]]);
        $stockCheck = $con->prepare('SELECT stock, name FROM products WHERE id = ? LIMIT 1');
        $stockCheck->bind_param('i', $productId);
        $stockCheck->execute();
        $stockRow = $productId ? $stockCheck->get_result()->fetch_assoc() : null;
        if (!$productId || !$quantity) {
            $cartMessage = 'Quantity must be from 1 to 20.';
        } elseif (!$stockRow || $quantity > (int) $stockRow['stock']) {
            $cartMessage = 'Only ' . (int) ($stockRow['stock'] ?? 0) . ' are in stock.';
        } else {
            $statement = $con->prepare('UPDATE cart_items SET quantity = ? WHERE cart_key = ? AND product_id = ?');
            $statement->bind_param('isi', $quantity, $key, $productId);
            $statement->execute();
            bakery_flash('Cart quantity updated.');
            header('Location: cart.php');
            exit;
        }
    } elseif ($action === 'remove') {
        $productId = filter_var($_POST['product_id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($productId) {
            $statement = $con->prepare('DELETE FROM cart_items WHERE cart_key = ? AND product_id = ?');
            $statement->bind_param('si', $key, $productId);
            $statement->execute();
            bakery_flash('The cake was removed from your cart.');
            header('Location: cart.php');
            exit;
        }
    } elseif ($action === 'place') {
        if (empty($_SESSION['user_id'])) {
            header('Location: login.php');
            exit;
        }
        $lines = bakery_cart_lines($con);
        $name = trim($_POST['customer_name'] ?? '');
        $mobile = trim($_POST['mobile'] ?? '');
        $address = trim($_POST['address_line'] ?? '');
        $city = trim($_POST['city'] ?? '');
        $pincode = trim($_POST['pincode'] ?? '');
        $date = $_POST['delivery_date'] ?? '';
        $slot = $_POST['delivery_slot'] ?? '';
        $paymentMethod = $_POST['payment_method'] ?? '';
        $paymentMethods = ['Cash on Delivery', 'Online/UPI'];
        $tomorrow = date('Y-m-d', strtotime('+1 day'));
        $missingPhoto = false;
        foreach ($lines as $line) {
            if ((int) $line['needs_photo'] === 1 && empty($line['custom_image'])) {
                $missingPhoto = true;
            }
            if ((int) $line['is_available'] !== 1) {
                $cartMessage = 'A cake in your cart is no longer available.';
            }
            if ((int) $line['quantity'] > (int) $line['stock']) {
                $cartMessage = $line['name'] . ' only has ' . (int) $line['stock'] . ' left.';
            }
        }
        if (!$lines) {
            $cartMessage = 'Your cart is empty.';
        } elseif ($missingPhoto) {
            $cartMessage = 'Add a photo for the custom cake before placing the order.';
        } elseif ($cartMessage !== '') {
            // Availability message is already set.
        } elseif ($name === '' || $address === '' || $city === '') {
            $cartMessage = 'Enter the name, address, and city for delivery.';
        } elseif (!preg_match('/^[0-9]{10}$/', $mobile)) {
            $cartMessage = 'Enter a 10-digit mobile number for delivery.';
        } elseif (!preg_match('/^[0-9]{6}$/', $pincode)) {
            $cartMessage = 'Enter a 6-digit PIN code.';
        } elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || $date < $tomorrow) {
            $cartMessage = 'Choose a delivery date from tomorrow onward.';
        } elseif (!in_array($slot, $slots, true)) {
            $cartMessage = 'Choose a delivery time.';
        } elseif (!in_array($paymentMethod, $paymentMethods, true)) {
            $cartMessage = 'Choose Cash on Delivery or Online/UPI.';
        } else {
            $userId = (int) $_SESSION['user_id'];
            $account = $con->prepare('SELECT email FROM users WHERE id = ? LIMIT 1');
            $account->bind_param('i', $userId);
            $account->execute();
            $user = $account->get_result()->fetch_assoc();
            $total = 0;
            foreach ($lines as $line) {
                $total += (float) $line['price'] * (int) $line['quantity'];
            }
            $totalText = number_format($total, 2, '.', '');
            $orderCode = 'SC-' . date('ymd') . '-' . random_int(1000, 9999);
            $paymentStatus = $paymentMethod === 'Online/UPI' ? 'Paid' : 'Unpaid';

            $con->begin_transaction();
            try {
                $order = $con->prepare(
                    'INSERT INTO orders (user_id, order_code, customer_name, email, mobile, address_line, city, pincode, delivery_date, delivery_slot, total, payment_method, payment_status)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $order->bind_param(
                    'issssssssssss',
                    $userId,
                    $orderCode,
                    $name,
                    $user['email'],
                    $mobile,
                    $address,
                    $city,
                    $pincode,
                    $date,
                    $slot,
                    $totalText,
                    $paymentMethod,
                    $paymentStatus
                );
                $order->execute();
                $orderId = (int) $con->insert_id;
                $item = $con->prepare(
                    'INSERT INTO order_items (order_id, product_id, product_name, unit_price, quantity, custom_image)
                     VALUES (?, ?, ?, ?, ?, NULLIF(?, \'\'))'
                );
                $take = $con->prepare('UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?');
                foreach ($lines as $line) {
                    $lineProductId = (int) $line['product_id'];
                    $lineName = $line['name'];
                    $linePrice = number_format((float) $line['price'], 2, '.', '');
                    $lineQty = (int) $line['quantity'];
                    $lineImage = $line['custom_image'] ?? '';
                    $take->bind_param('iii', $lineQty, $lineProductId, $lineQty);
                    $take->execute();
                    if ($take->affected_rows !== 1) {
                        throw new RuntimeException('stock');
                    }
                    $item->bind_param('iissis', $orderId, $lineProductId, $lineName, $linePrice, $lineQty, $lineImage);
                    $item->execute();
                }
                $clear = $con->prepare('DELETE FROM cart_items WHERE cart_key = ?');
                $clear->bind_param('s', $key);
                $clear->execute();
                if (isset($_POST['save_address'])) {
                    $saveAddress = $con->prepare('UPDATE users SET address_line = ?, city = ?, pincode = ? WHERE id = ?');
                    $saveAddress->bind_param('sssi', $address, $city, $pincode, $userId);
                    $saveAddress->execute();
                }
                $con->commit();
                bakery_flash('Order ' . $orderCode . ' is placed. You can follow it on this page.');
                header('Location: orders.php');
                exit;
            } catch (Throwable $exception) {
                $con->rollback();
                $cartMessage = $exception->getMessage() === 'stock'
                    ? 'A cake in your cart is out of stock. Update the quantity and try again.'
                    : 'The order could not be saved. Please try again.';
            }
        }
    }
}

$lines = bakery_cart_lines($con);
$total = 0;
foreach ($lines as $line) {
    $total += (float) $line['price'] * (int) $line['quantity'];
}
$account = null;
if (!empty($_SESSION['user_id'])) {
    $userId = (int) $_SESSION['user_id'];
    $statement = $con->prepare('SELECT first_name, last_name, email, mobile, address_line, city, pincode FROM users WHERE id = ? LIMIT 1');
    $statement->bind_param('i', $userId);
    $statement->execute();
    $account = $statement->get_result()->fetch_assoc();
}
$tomorrow = date('Y-m-d', strtotime('+1 day'));
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Your Cart | Sweet Cake Bakery</title>
    <link rel="stylesheet" href="assets/css/simple.css">
</head>
<body>
    <?php include __DIR__ . '/includes/site-nav.php'; ?>
    <main>
        <div class="banner">
            <h1>Your Cart</h1>
            <div class="crumb"><a href="home.php">Home</a> › Cart</div>
        </div>
        <section class="section">
            <div class="container">
                <?php if ($cartMessage): ?>
                    <div class="notice error"><?= bakery_h($cartMessage) ?></div>
                <?php endif; ?>
                <?php if (!$lines): ?>
                    <div class="cart-empty">
                        <div class="eyebrow">A little something sweet</div>
                        <h2>Your cart is empty</h2>
                        <p>Add a cake from the menu. The cart count updates after it is saved.</p>
                        <a class="button" href="menu.php">Browse the menu</a>
                    </div>
                <?php else: ?>
                    <div class="cart-layout">
                        <div>
                            <?php foreach ($lines as $line): ?>
                                <article class="cart-line">
                                    <img src="<?= bakery_h($line['custom_image'] ?: $line['image_path']) ?>" alt="">
                                    <div>
                                        <h2><?= bakery_h($line['name']) ?></h2>
                                        <p>₹<?= number_format((float) $line['price'], 2) ?> each · <?= (int) $line['stock'] ?> in stock</p>
                                        <?php if (!empty($line['custom_image'])): ?>
                                            <p>Your photo is attached.</p>
                                        <?php endif; ?>
                                        <form class="cart-qty" method="post">
                                            <input type="hidden" name="csrf" value="<?= bakery_h(bakery_csrf()) ?>">
                                            <input type="hidden" name="action" value="update">
                                            <input type="hidden" name="product_id" value="<?= (int) $line['product_id'] ?>">
                                            <label>
                                                Qty
                                                <input name="quantity" type="number" min="1" max="20" value="<?= (int) $line['quantity'] ?>">
                                            </label>
                                            <button class="button" type="submit">Update</button>
                                        </form>
                                        <form method="post">
                                            <input type="hidden" name="csrf" value="<?= bakery_h(bakery_csrf()) ?>">
                                            <input type="hidden" name="action" value="remove">
                                            <input type="hidden" name="product_id" value="<?= (int) $line['product_id'] ?>">
                                            <button class="text-button" type="submit">Remove</button>
                                        </form>
                                    </div>
                                    <strong class="cart-line-total">₹<?= number_format((float) $line['price'] * (int) $line['quantity'], 2) ?></strong>
                                </article>
                            <?php endforeach; ?>
                        </div>
                        <aside class="form-card">
                            <h2>Delivery</h2>
                            <p class="product-price">Total ₹<?= number_format($total, 2) ?></p>
                            <?php if (!$account): ?>
                                <p>Sign in to place this order and track it later. Your cart stays saved.</p>
                                <a class="button" href="login.php?return=cart.php">Sign in</a>
                                <p><a href="registration.php?return=cart.php">Create an account</a></p>
                            <?php else: ?>
                                <form method="post">
                                    <input type="hidden" name="csrf" value="<?= bakery_h(bakery_csrf()) ?>">
                                    <input type="hidden" name="action" value="place">
                                    <div class="field">
                                        <label for="customer_name">Name</label>
                                        <input id="customer_name" name="customer_name" required maxlength="200" value="<?= bakery_h($_POST['customer_name'] ?? trim($account['first_name'] . ' ' . $account['last_name'])) ?>">
                                    </div>
                                    <div class="field">
                                        <label for="mobile">Mobile</label>
                                        <input id="mobile" name="mobile" inputmode="numeric" pattern="[0-9]{10}" maxlength="10" required value="<?= bakery_h($_POST['mobile'] ?? $account['mobile']) ?>">
                                    </div>
                                    <div class="field">
                                        <label for="address_line">Address</label>
                                        <textarea id="address_line" name="address_line" required maxlength="255"><?= bakery_h($_POST['address_line'] ?? $account['address_line']) ?></textarea>
                                    </div>
                                    <div class="row">
                                        <div class="field">
                                            <label for="city">City</label>
                                            <input id="city" name="city" required maxlength="100" value="<?= bakery_h($_POST['city'] ?? $account['city']) ?>">
                                        </div>
                                        <div class="field">
                                            <label for="pincode">PIN code</label>
                                            <input id="pincode" name="pincode" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required value="<?= bakery_h($_POST['pincode'] ?? $account['pincode']) ?>">
                                        </div>
                                    </div>
                                    <div class="field">
                                        <label for="delivery_date">Delivery date</label>
                                        <input id="delivery_date" name="delivery_date" type="date" min="<?= bakery_h($tomorrow) ?>" required value="<?= bakery_h($_POST['delivery_date'] ?? $tomorrow) ?>">
                                    </div>
                                    <div class="field">
                                        <label for="delivery_slot">Delivery time</label>
                                        <select id="delivery_slot" name="delivery_slot" required>
                                            <?php foreach ($slots as $slot): ?>
                                                <option value="<?= bakery_h($slot) ?>" <?= ($_POST['delivery_slot'] ?? '') === $slot ? 'selected' : '' ?>><?= bakery_h($slot) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <fieldset class="field">
                                        <legend>Payment</legend>
                                        <label class="check-line">
                                            <input type="radio" name="payment_method" value="Cash on Delivery" <?= ($_POST['payment_method'] ?? 'Cash on Delivery') === 'Cash on Delivery' ? 'checked' : '' ?>>
                                            Cash on Delivery
                                        </label>
                                        <label class="check-line">
                                            <input type="radio" name="payment_method" value="Online/UPI" <?= ($_POST['payment_method'] ?? '') === 'Online/UPI' ? 'checked' : '' ?>>
                                            Online / UPI (simulated, marked paid)
                                        </label>
                                    </fieldset>
                                    <label class="check-line">
                                        <input type="checkbox" name="save_address" value="1" checked>
                                        Save this address on my profile
                                    </label>
                                    <button class="button" type="submit">Place order</button>
                                </form>
                            <?php endif; ?>
                        </aside>
                    </div>
                <?php endif; ?>
            </div>
        </section>
    </main>
    <?php include __DIR__ . '/includes/site-footer.php'; ?>
</body>
</html>
