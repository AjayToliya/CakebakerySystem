<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
if (!function_exists('bakery_csrf')) {
    require_once __DIR__ . '/app.php';
}
$legacyReturn = basename($_SERVER['SCRIPT_NAME'] ?? 'index.php');
?>
<section class="newsletter">
    <div class="container">
        <h4>Join our Newsletter to get the latest offers &amp; discounts</h4>
        <form class="newsletter-form" method="post" action="newsletter.php">
            <input type="hidden" name="csrf" value="<?= bakery_h(bakery_csrf()) ?>">
            <input type="hidden" name="return" value="<?= bakery_h($legacyReturn) ?>">
            <input type="email" name="email" maxlength="190" required placeholder="Enter your email address">
            <button type="submit">Subscribe Now</button>
        </form>
    </div>
</section>

<!-- Footer -->
<footer class="footer">
    <div class="container">
        <div class="footer-inner">
            <div class="footer-brand">
                <img src="assets/images/footer-logo.png" alt="Cake Bakery">
                <p>We provide a trustworthy platform to choose the best cake for every occasion — birthdays, anniversaries, and many more moments worth celebrating.</p>
                <div class="footer-social">
                    <a href="https://www.facebook.com/" target="_blank" rel="noopener noreferrer" title="Facebook">f</a>
                    <a href="https://x.com/" target="_blank" rel="noopener noreferrer" title="X">t</a>
                    <a href="https://www.instagram.com/" target="_blank" rel="noopener noreferrer" title="Instagram">in</a>
                </div>
            </div>
            <div class="footer-col">
                <h3>Quick Links</h3>
                <ul>
                    <li><a href="index.php">Home</a></li>
                    <li><a href="contact.php">Contact Us</a></li>
                    <li><a href="registration.php">Sign Up</a></li>
                    <li><a href="login.php">Sign In</a></li>
                    <li><a href="forgot-password.php">Forgot Password</a></li>
                </ul>
            </div>
            <div class="footer-col">
                <h3>Contact Info</h3>
                <p>
                    &#128222; +91 98765 43210<br><br>
                    &#9993; info@cakebakery.com<br><br>
                    &#128205; #890 Bakery Street,<br>Mumbai, India.<br><br>
                    <strong>Hours:</strong><br>
                    Mon–Fri: 8am – 8pm<br>
                    Sat: 9am – 4pm<br>
                    Sun: Closed
                </p>
            </div>
        </div>
        <div class="footer-bottom">
            <span>&copy; 2024 Cake Bakery System. All rights reserved.</span>
            <a href="index.php">Home Page</a>
        </div>
    </div>
</footer>
