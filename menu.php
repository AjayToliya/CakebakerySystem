<?php
session_start();
require __DIR__ . '/includes/dbconnection.php';

$search = trim($_GET['q'] ?? '');
$category = trim($_GET['category'] ?? 'all');
$sort = $_GET['sort'] ?? 'newest';
$categories = ['Cakes', 'Cupcakes', 'Pastries', 'Custom'];
if (!in_array($category, $categories, true)) {
    $category = 'all';
}
$orderBy = match ($sort) {
    'price_asc' => 'p.price ASC',
    'price_desc' => 'p.price DESC',
    'name' => 'p.name ASC',
    default => 'p.id DESC',
};
$sort = array_key_exists($sort, ['price_asc' => 1, 'price_desc' => 1, 'name' => 1]) ? $sort : 'newest';

$sql = 'SELECT p.id, p.name, p.description, p.price, p.stock, p.image_path, p.category, p.needs_photo,
            ROUND(AVG(r.rating), 1) AS avg_rating, COUNT(r.id) AS review_count
        FROM products p
        LEFT JOIN reviews r ON r.product_id = p.id AND r.status = \'Published\'
        WHERE p.is_available = 1';
$types = '';
$params = [];
if ($search !== '') {
    $sql .= ' AND (p.name LIKE ? OR p.description LIKE ?)';
    $types .= 'ss';
    $like = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
}
if ($category !== 'all') {
    $sql .= ' AND p.category = ?';
    $types .= 's';
    $params[] = $category;
}
$sql .= ' GROUP BY p.id, p.name, p.description, p.price, p.stock, p.image_path, p.category, p.needs_photo ORDER BY ' . $orderBy;

$statement = $con->prepare($sql);
if ($types !== '') {
    $statement->bind_param($types, ...$params);
}
$statement->execute();
$products = $statement->get_result();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Our Menu | Sweet Cake Bakery</title>
    <link rel="stylesheet" href="assets/css/simple.css">
</head>
<body>
    <?php include __DIR__ . '/includes/site-nav.php'; ?>

    <main>
        <div class="banner">
            <h1>Our Cake Menu</h1>
            <div class="crumb"><a href="home.php">Home</a> › Menu</div>
        </div>
        <section class="section products">
            <div class="container">
                <div class="section-title">
                    <div class="eyebrow">Fresh from our bakery</div>
                    <h2>Choose a favourite</h2>
                    <p>Made with care and baked fresh every day.</p>
                </div>
                <form class="menu-tools" method="get">
                    <label>
                        Search
                        <input type="search" name="q" value="<?= bakery_h($search) ?>" placeholder="Search cakes">
                    </label>
                    <label>
                        Category
                        <select name="category">
                            <option value="all">All categories</option>
                            <?php foreach ($categories as $option): ?>
                                <option value="<?= bakery_h($option) ?>" <?= $category === $option ? 'selected' : '' ?>><?= bakery_h($option) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label>
                        Sort
                        <select name="sort">
                            <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Newest</option>
                            <option value="name" <?= $sort === 'name' ? 'selected' : '' ?>>Name</option>
                            <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>Price: low to high</option>
                            <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>Price: high to low</option>
                        </select>
                    </label>
                    <button class="button" type="submit">Apply</button>
                </form>
                <?php if ($products->num_rows): ?>
                    <div class="product-grid">
                        <?php while ($product = $products->fetch_assoc()): ?>
                            <article class="product">
                                <a href="product.php?id=<?= (int) $product['id'] ?>">
                                    <img
                                        src="<?= bakery_h($product['image_path']) ?>"
                                        alt="<?= bakery_h($product['name']) ?>"
                                        loading="lazy"
                                    >
                                </a>
                                <div class="product-copy">
                                    <p class="product-category"><?= bakery_h($product['category']) ?></p>
                                    <h3><?= bakery_h($product['name']) ?></h3>
                                    <?php if ($product['description'] !== ''): ?>
                                        <p class="product-description"><?= bakery_h($product['description']) ?></p>
                                    <?php endif; ?>
                                    <?php if ((int) $product['review_count'] > 0): ?>
                                        <p class="product-rating"><?= bakery_h($product['avg_rating']) ?> / 5 · <?= (int) $product['review_count'] ?> review<?= (int) $product['review_count'] === 1 ? '' : 's' ?></p>
                                    <?php endif; ?>
                                    <p class="product-price">₹<?= number_format((float) $product['price'], 2) ?></p>
                                    <p class="product-rating"><?= (int) $product['stock'] > 0 ? (int) $product['stock'] . ' in stock' : 'Out of stock' ?></p>
                                    <div class="product-actions">
                                        <?php if ((int) $product['stock'] < 1): ?>
                                            <span class="button outline">Unavailable</span>
                                        <?php elseif ((int) $product['needs_photo'] === 1): ?>
                                            <a class="button add-to-cart" href="product.php?id=<?= (int) $product['id'] ?>">Add photo and cart</a>
                                        <?php else: ?>
                                            <form method="post" action="cart-add.php">
                                                <input type="hidden" name="csrf" value="<?= bakery_h(bakery_csrf()) ?>">
                                                <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
                                                <input type="hidden" name="return" value="<?= bakery_h('menu.php' . ($search !== '' || $category !== 'all' || $sort !== 'newest' ? '?' . http_build_query(['q' => $search, 'category' => $category, 'sort' => $sort]) : '')) ?>">
                                                <button class="button add-to-cart" type="submit">Add to cart</button>
                                            </form>
                                        <?php endif; ?>
                                        <a class="button outline" href="product.php?id=<?= (int) $product['id'] ?>">View details</a>
                                    </div>
                                </div>
                            </article>
                        <?php endwhile; ?>
                    </div>
                <?php else: ?>
                    <p class="empty">No cakes match that search. Try another name or category.</p>
                <?php endif; ?>
            </div>
        </section>
    </main>
    <?php include __DIR__ . '/includes/site-footer.php'; ?>
</body>
</html>
