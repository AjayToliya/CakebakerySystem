<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
$isSignedIn = !empty($_SESSION['user_id']);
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
            <a href="home.php">Home</a>
            <a href="menu.php">Menu</a>
            <a href="contact.php">Contact</a>
            <a class="button outline cart-nav" href="cart.php">Cart <span>0</span></a>
            <?php if ($isSignedIn): ?>
                <a class="profile-link" href="profile.php" aria-label="My profile" title="My profile">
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
                <a href="registration.php">Register</a>
                <a class="button outline" href="login.php">Sign In</a>
            <?php endif; ?>
        </div>
    </nav>
</header>
<script>
document.querySelector('.menu-toggle').addEventListener('click', function () {
    const isExpanded = this.getAttribute('aria-expanded') === 'true';
    this.setAttribute('aria-expanded', String(!isExpanded));
    this.setAttribute('aria-label', isExpanded ? 'Open navigation menu' : 'Close navigation menu');
    document.getElementById('siteLinks').classList.toggle('is-open', !isExpanded);
});
</script>
