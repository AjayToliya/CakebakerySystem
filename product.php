<?php
session_start();
require __DIR__ . '/includes/dbconnection.php';

$productId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$productId) {
    header('Location: menu.php');
    exit;
}

$statement = $con->prepare(
    'SELECT id, name, description, price, stock, image_path, category, needs_photo
     FROM products WHERE id = ? AND is_available = 1 LIMIT 1'
);
$statement->bind_param('i', $productId);
$statement->execute();
$product = $statement->get_result()->fetch_assoc();
if (!$product) {
    bakery_flash('That cake is not on the menu right now.', 'error');
    header('Location: menu.php');
    exit;
}

$reviewMessage = '';
$canReview = false;
$existingReview = null;
if (!empty($_SESSION['user_id'])) {
    $userId = (int) $_SESSION['user_id'];
    $eligible = $con->prepare(
        'SELECT 1
         FROM orders o
         JOIN order_items oi ON oi.order_id = o.id
         WHERE o.user_id = ? AND o.status = \'Completed\' AND oi.product_id = ?
         LIMIT 1'
    );
    $eligible->bind_param('ii', $userId, $productId);
    $eligible->execute();
    $canReview = (bool) $eligible->get_result()->fetch_row();

    $previous = $con->prepare('SELECT rating, review_text, status FROM reviews WHERE user_id = ? AND product_id = ? LIMIT 1');
    $previous->bind_param('ii', $userId, $productId);
    $previous->execute();
    $existingReview = $previous->get_result()->fetch_assoc();

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'review') {
        $rating = filter_var($_POST['rating'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 5]]);
        $text = trim($_POST['review_text'] ?? '');
        if (!bakery_csrf_ok()) {
            $reviewMessage = 'The form expired. Reload the page and try again.';
        } elseif (!$canReview) {
            $reviewMessage = 'You can review this cake after a completed order.';
        } elseif ($existingReview) {
            $reviewMessage = 'You have already reviewed this cake.';
        } elseif (!$rating || $text === '' || mb_strlen($text) > 1000) {
            $reviewMessage = 'Choose a rating from 1 to 5 and write a review of up to 1,000 characters.';
        } else {
            $insert = $con->prepare(
                'INSERT INTO reviews (user_id, product_id, rating, review_text) VALUES (?, ?, ?, ?)'
            );
            $insert->bind_param('iiis', $userId, $productId, $rating, $text);
            $insert->execute();
            bakery_flash('Your review was sent. It appears on the menu after the bakery publishes it.');
            header('Location: product.php?id=' . $productId . '#review');
            exit;
        }
    }
}

$reviews = $con->prepare(
    'SELECT r.rating, r.review_text, r.created_at, u.first_name
     FROM reviews r
     JOIN users u ON u.id = r.user_id
     WHERE r.product_id = ? AND r.status = \'Published\'
     ORDER BY r.id DESC'
);
$reviews->bind_param('i', $productId);
$reviews->execute();
$publishedReviews = $reviews->get_result();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= bakery_h($product['name']) ?> | Sweet Cake</title>
    <link rel="stylesheet" href="assets/css/simple.css">
</head>
<body>
    <?php include __DIR__ . '/includes/site-nav.php'; ?>
    <main>
        <div class="banner">
            <h1><?= bakery_h($product['name']) ?></h1>
            <div class="crumb"><a href="home.php">Home</a> › <a href="menu.php">Menu</a> › <?= bakery_h($product['name']) ?></div>
        </div>
        <section class="section">
            <div class="container detail">
                <img src="<?= bakery_h($product['image_path']) ?>" alt="<?= bakery_h($product['name']) ?>">
                <div>
                    <p class="product-category"><?= bakery_h($product['category']) ?></p>
                    <p><?= bakery_h($product['description']) ?></p>
                    <p class="product-price">₹<?= number_format((float) $product['price'], 2) ?></p>
                    <p class="product-rating"><?= (int) $product['stock'] > 0 ? (int) $product['stock'] . ' in stock' : 'Out of stock' ?></p>
                    <?php if ((int) $product['stock'] < 1): ?>
                        <p>This cake cannot be added until stock is available.</p>
                        <a class="button outline" href="menu.php">Back to menu</a>
                    <?php else: ?>
                    <form method="post" action="cart-add.php" enctype="multipart/form-data">
                        <input type="hidden" name="csrf" value="<?= bakery_h(bakery_csrf()) ?>">
                        <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
                        <input type="hidden" name="return" value="product.php?id=<?= (int) $product['id'] ?>">
                        <div class="field">
                            <label for="quantity">Quantity</label>
                            <input id="quantity" name="quantity" type="number" min="1" max="<?= (int) min(20, (int) $product['stock']) ?>" value="1" required>
                        </div>
                        <?php if ((int) $product['needs_photo'] === 1): ?>
                            <div class="field">
                                <label for="photo">Photo for the cake</label>
                                <input id="photo" name="photo" type="file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" required>
                                <small>JPG, PNG, or WebP. Maximum 5 MB. This photo is printed on the cake.</small>
                                <img id="photo-preview" class="photo-preview" alt="Preview of the photo for this cake">
                            </div>
                        <?php endif; ?>
                        <button class="button" type="submit">Add to cart</button>
                        <a class="button outline" href="menu.php">Back to menu</a>
                    </form>
                    <?php endif; ?>
                </div>
            </div>
        </section>
        <section class="section products" id="review">
            <div class="container review-layout">
                <div>
                    <h2>Reviews</h2>
                    <?php if ($publishedReviews->num_rows): ?>
                        <?php while ($review = $publishedReviews->fetch_assoc()): ?>
                            <article class="review-card">
                                <strong><?= bakery_h($review['first_name']) ?></strong>
                                <span><?= (int) $review['rating'] ?> / 5</span>
                                <p><?= bakery_h($review['review_text']) ?></p>
                            </article>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <p class="empty">No published reviews for this cake yet.</p>
                    <?php endif; ?>
                </div>
                <div class="form-card">
                    <h2>Write a review</h2>
                    <?php if (empty($_SESSION['user_id'])): ?>
                        <p><a href="login.php">Sign in</a> after a completed order to review this cake.</p>
                    <?php elseif ($existingReview): ?>
                        <p>Your review is <?= bakery_h(strtolower($existingReview['status'])) ?>.</p>
                        <p><?= (int) $existingReview['rating'] ?> / 5 — <?= bakery_h($existingReview['review_text']) ?></p>
                    <?php elseif (!$canReview): ?>
                        <p>Reviews open after this cake is in a completed order.</p>
                    <?php else: ?>
                        <?php if ($reviewMessage): ?>
                            <div class="notice error"><?= bakery_h($reviewMessage) ?></div>
                        <?php endif; ?>
                        <form method="post">
                            <input type="hidden" name="csrf" value="<?= bakery_h(bakery_csrf()) ?>">
                            <input type="hidden" name="action" value="review">
                            <div class="field">
                                <label for="rating">Rating</label>
                                <select id="rating" name="rating" required>
                                    <option value="">Choose</option>
                                    <?php for ($star = 5; $star >= 1; $star--): ?>
                                        <option value="<?= $star ?>"><?= $star ?> star<?= $star === 1 ? '' : 's' ?></option>
                                    <?php endfor; ?>
                                </select>
                            </div>
                            <div class="field">
                                <label for="review_text">Your review</label>
                                <textarea id="review_text" name="review_text" maxlength="1000" required></textarea>
                            </div>
                            <button class="button" type="submit">Send review</button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </section>
    </main>
    <?php include __DIR__ . '/includes/site-footer.php'; ?>
    <script>
    const cakePhoto = document.querySelector('#photo');
    const cakePreview = document.querySelector('#photo-preview');
    if (cakePhoto && cakePreview) {
        cakePhoto.addEventListener('change', function () {
            const file = cakePhoto.files && cakePhoto.files[0];
            if (!file) {
                cakePreview.style.display = 'none';
                return;
            }
            cakePreview.src = URL.createObjectURL(file);
            cakePreview.style.display = 'block';
        });
    }
    </script>
</body>
</html>
