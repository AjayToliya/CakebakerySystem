<?php
session_start();
require __DIR__ . '/includes/dbconnection.php';

$products = $con->query(
    'SELECT name, description, price, image_path FROM products WHERE is_available = 1 ORDER BY id DESC'
);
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
                <?php if ($products->num_rows): ?>
                    <div class="product-grid">
                        <?php while ($product = $products->fetch_assoc()): ?>
                            <article class="product">
                                <img
                                    src="<?= htmlspecialchars($product['image_path'], ENT_QUOTES, 'UTF-8') ?>"
                                    alt="<?= htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8') ?>"
                                    loading="lazy"
                                >
                                <div class="product-copy">
                                    <h3><?= htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8') ?></h3>
                                    <?php if ($product['description'] !== ''): ?>
                                        <p class="product-description">
                                            <?= htmlspecialchars($product['description'], ENT_QUOTES, 'UTF-8') ?>
                                        </p>
                                    <?php endif; ?>
                                    <p class="product-price">₹<?= number_format((float) $product['price'], 2) ?></p>
                                    <div class="product-actions">
                                        <button class="button add-to-cart" type="button">Add to cart</button>
                                        <button class="button outline" type="button">View details</button>
                                    </div>
                                </div>
                            </article>
                        <?php endwhile; ?>
                    </div>
                <?php else: ?>
                    <p class="empty">There are no cakes on the menu right now. Please check back soon.</p>
                <?php endif; ?>
            </div>
        </section>
    </main>

    <footer class="footer">
        <div class="container">
            <div class="footer-grid">
                <div>
                    <a class="brand" href="home.php" style="color: white">Sweet<span> Cake</span></a>
                    <p>Beautiful cakes for life's sweetest moments.</p>
                </div>
                <div>
                    <h3>Quick Links</h3>
                    <p>
                        <a href="home.php">Home</a><br>
                        <a href="login.php">Sign In</a><br>
                        <a href="registration.php">Register</a><br>
                        <a href="contact.php">Contact</a>
                    </p>
                </div>
                <div>
                    <h3>Contact</h3>
                    <p>+91 98765 43210<br>info@cakebakery.com<br>Mumbai, India</p>
                </div>
            </div>
            <div class="copyright">© 2026 Sweet Cake Bakery</div>
        </div>
    </footer>
</body>
</html>
