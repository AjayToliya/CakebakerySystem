<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
if (!isset($con)) {
    require_once __DIR__ . '/dbconnection.php';
}
require_once __DIR__ . '/cart.php';

$isSignedIn = !empty($_SESSION['user_id']);
$currentPage = basename($_SERVER['SCRIPT_NAME'] ?? '');
$cartCount = bakery_cart_count($con);
$navClass = static function (string $page) use ($currentPage): string {
    return $currentPage === $page ? ' class="active"' : '';
};
?>
<header class="header">
    <nav class="container nav">
        <a class="brand" href="home.php">Sweet<span> Cake</span></a>
        <button class="menu-toggle" type="button" aria-label="Open navigation menu" aria-expanded="false" aria-controls="siteLinks">
            <span></span>
            <span></span>
            <span></span>
        </button>
        <div class="links" id="siteLinks">
            <a<?= $navClass('home.php') ?> href="home.php">Home</a>
            <a<?= $navClass('menu.php') ?> href="menu.php">Menu</a>
            <a<?= $navClass('contact.php') ?> href="contact.php">Contact</a>
            <a class="button outline cart-nav<?= $currentPage === 'cart.php' ? ' active' : '' ?>" href="cart.php">Cart <span><?= (int) $cartCount ?></span></a>
            <?php if ($isSignedIn): ?>
                <a<?= $navClass('orders.php') ?> href="orders.php">Orders</a>
                <a<?= $navClass('my-messages.php') ?> href="my-messages.php">Replies</a>
                <a class="profile-link<?= $currentPage === 'profile.php' ? ' active' : '' ?>" href="profile.php" aria-label="My profile" title="My profile">
                    <svg viewBox="0 0 24 24" aria-hidden="true">
                        <circle cx="12" cy="12" r="10"/>
                        <circle class="profile-icon-cutout" cx="12" cy="9" r="3"/>
                        <path
                            class="profile-icon-cutout"
                            d="M6.8 18.2c.8-2.4 2.7-3.7 5.2-3.7s4.4 1.3 5.2 3.7"
                        />
                    </svg>
                    <span>Profile</span>
                </a>
                <a class="button outline" href="logout.php">Logout</a>
            <?php else: ?>
                <a<?= $navClass('registration.php') ?> href="registration.php">Register</a>
                <a class="button outline<?= $currentPage === 'login.php' ? ' active' : '' ?>" href="login.php">Sign In</a>
            <?php endif; ?>
        </div>
    </nav>
</header>
<?php if (!empty($_SESSION['flash']['message'])): ?>
    <div class="container">
        <div class="notice flash-notice<?= ($_SESSION['flash']['type'] ?? '') === 'error' ? ' error' : '' ?>">
            <?= bakery_h($_SESSION['flash']['message']) ?>
        </div>
    </div>
    <?php unset($_SESSION['flash']); ?>
<?php endif; ?>
<?php if (!empty($_SESSION['mail_preview'])): ?>
    <div class="container">
        <div class="notice flash-notice"><?= bakery_h($_SESSION['mail_preview']) ?></div>
    </div>
    <?php unset($_SESSION['mail_preview']); ?>
<?php endif; ?>
<script>
document.querySelector('.menu-toggle').addEventListener('click', function () {
    const isExpanded = this.getAttribute('aria-expanded') === 'true';
    this.setAttribute('aria-expanded', String(!isExpanded));
    this.setAttribute('aria-label', isExpanded ? 'Open navigation menu' : 'Close navigation menu');
    document.getElementById('siteLinks').classList.toggle('is-open', !isExpanded);
});
</script>
