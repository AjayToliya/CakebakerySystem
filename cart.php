<?php
session_start();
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
                <div class="cart-empty">
                    <div class="eyebrow">A little something sweet</div>
                    <h2>Your cart is empty</h2>
                    <p>Cart and checkout are not available yet. Browse our menu to see today's cakes.</p>
                    <a class="button" href="menu.php">Browse the menu</a>
                </div>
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
                        <a href="menu.php">Menu</a><br>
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
