<?php
session_start();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sweet Cake Bakery | Home</title>
    <link rel="stylesheet" href="assets/css/simple.css">
</head>
<body class="home-page">

    <?php include __DIR__ . '/includes/site-nav.php'; ?>

    <main>
        <section class="hero">
            <div class="container hero-copy">
                <div class="eyebrow">Made fresh every day</div>
                <h1>A little sweetness<br>for every moment</h1>
                <p>Handcrafted cakes made with care for birthdays, celebrations and all the lovely moments in between.</p>
                <a class="button" href="menu.php">Explore the menu</a>
                <?php if (empty($_SESSION['user_id'])): ?>
                    <a class="button outline hero-second" href="registration.php">Create an account</a>
                <?php endif; ?>
            </div>
        </section>

        <section class="section">
            <div class="container intro">
                <div>
                    <div class="eyebrow">Welcome to our bakery</div>
                    <h2>Baked with love, shared with joy</h2>
                    <p>We believe every celebration deserves something delicious. Our bakers prepare each cake with fresh ingredients and a little extra care.</p>
                    <p>Visit the menu to choose a cake, add it to your cart, and place a delivery order.</p>
                    <a class="button outline" href="menu.php">Explore the menu</a>
                </div>
                <img src="assets/images/cake-feature/welcome-right.jpg" alt="Fresh cakes from our bakery">
            </div>
        </section>
    </main>

    <?php include __DIR__ . '/includes/site-footer.php'; ?>
</body>
</html>
