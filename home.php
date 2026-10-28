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
                <?php if (!empty($_SESSION['user_id'])): ?>
                    <a class="button" href="profile.php">View your profile</a>
                <?php else: ?>
                    <a class="button" href="registration.php">Create an account</a>
                <?php endif; ?>
            </div>
        </section>

        <section class="section">
            <div class="container intro">
                <div>
                    <div class="eyebrow">Welcome to our bakery</div>
                    <h2>Baked with love, shared with joy</h2>
                    <p>We believe every celebration deserves something delicious. Our bakers prepare each cake with fresh ingredients and a little extra care.</p>
                    <p>Visit our menu to discover bakery favourites. This website focuses on account registration, sign in, password reset and contact messages.</p>
                    <a class="button outline" href="menu.php">Explore the menu</a>
                </div>
                <img src="assets/images/cake-feature/welcome-right.jpg" alt="Fresh cakes from our bakery">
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
                        <a href="menu.php">Menu</a><br>
                        <a href="login.php">Sign In</a><br>
                        <a href="registration.php">Register</a><br>
                        <a href="forgot-password.php">Forgot Password</a><br>
                        <a href="admin/login.php">Admin panel</a>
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
