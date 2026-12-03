<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
$footerSignedIn = !empty($_SESSION['user_id']);
$footerReturn = basename($_SERVER['SCRIPT_NAME'] ?? 'home.php');
if (!empty($_SERVER['QUERY_STRING'])) {
    $footerReturn .= '?' . $_SERVER['QUERY_STRING'];
}
$newsletterMessage = $_GET['newsletter'] ?? '';
?>
<footer class="footer">
    <div class="container">
        <form class="newsletter" method="post" action="newsletter.php">
            <h2>Join our newsletter</h2>
            <p>Get new cakes and bakery news. No payment messages.</p>
            <?php if ($newsletterMessage === 'ok'): ?>
                <div class="notice">You are subscribed. We saved your email address.</div>
            <?php elseif ($newsletterMessage === 'invalid'): ?>
                <div class="notice error">Enter a valid email address to subscribe.</div>
            <?php endif; ?>
            <div class="newsletter-row">
                <label class="visually-hidden" for="newsletter-email">Email address</label>
                <input id="newsletter-email" name="email" type="email" maxlength="190" required placeholder="Enter your email address">
                <input type="hidden" name="return" value="<?= bakery_h($footerReturn) ?>">
                <input type="hidden" name="csrf" value="<?= bakery_h(bakery_csrf()) ?>">
                <button class="button" type="submit">Subscribe now</button>
            </div>
        </form>
        <div class="footer-grid">
            <div>
                <a class="brand" href="home.php">Sweet<span> Cake</span></a>
                <p>Beautiful cakes for life's sweetest moments.</p>
                <p class="footer-social">
                    <a href="https://www.facebook.com/" target="_blank" rel="noopener noreferrer">Facebook</a>
                    <a href="https://x.com/" target="_blank" rel="noopener noreferrer">X</a>
                    <a href="https://www.instagram.com/" target="_blank" rel="noopener noreferrer">Instagram</a>
                </p>
            </div>
            <div>
                <h3>Quick Links</h3>
                <p>
                    <a href="home.php">Home</a><br>
                    <a href="menu.php">Menu</a><br>
                    <a href="contact.php">Contact</a><br>
                    <a href="cart.php">Cart</a><br>
                    <?php if ($footerSignedIn): ?>
                        <a href="orders.php">Orders</a><br>
                        <a href="my-messages.php">Replies</a><br>
                        <a href="profile.php">Profile</a><br>
                        <a href="logout.php">Logout</a>
                    <?php else: ?>
                        <a href="registration.php">Register</a><br>
                        <a href="login.php">Sign In</a><br>
                        <a href="forgot-password.php">Forgot Password</a>
                    <?php endif; ?>
                </p>
            </div>
            <div>
                <h3>Contact</h3>
                <p>
                    <?= bakery_h(BAKERY_PHONE) ?><br>
                    <?= bakery_h(BAKERY_EMAIL) ?><br>
                    <?= bakery_h(BAKERY_ADDRESS) ?><br>
                    <?= bakery_h(BAKERY_HOURS) ?>
                </p>
            </div>
        </div>
        <div class="copyright">© <?= date('Y') ?> Sweet Cake Bakery</div>
    </div>
</footer>
<script>
document.querySelectorAll('.password-toggle').forEach(function (button) {
    button.addEventListener('click', function () {
        const input = document.getElementById(button.getAttribute('data-target'));
        if (!input) return;
        const showing = input.type === 'text';
        input.type = showing ? 'password' : 'text';
        button.textContent = showing ? 'Show' : 'Hide';
    });
});
</script>
