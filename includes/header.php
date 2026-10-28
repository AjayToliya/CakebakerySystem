<?php
if (session_status() == PHP_SESSION_NONE) { session_start(); }
?>
<!-- Top Bar -->
<div class="top-bar">
    <div class="container">
        <div>
            <a href="tel:+919876543210">&#128222; +91 98765 43210</a>
            <a href="mailto:info@cakebakery.com">&#9993; info@cakebakery.com</a>
        </div>
        <div>
            <a href="admin/index.php" style="color:#f5e0c0;">Admin Panel</a>
        </div>
    </div>
</div>

<!-- Main Navbar -->
<nav class="main-nav">
    <div class="container">
        <a class="nav-logo" href="index.php">
            <img src="assets/images/logo.png" alt="Cake Bakery">
        </a>
        <!-- Mobile Toggle -->
        <div class="menu-toggle" onclick="toggleMenu()" id="menuToggle">
            <span></span><span></span><span></span>
        </div>
        <div class="nav-links" id="navLinks">
            <a href="index.php">Home</a>
            <a href="contact.php">Contact Us</a>
            <?php if (empty($_SESSION['uid'])) { ?>
                <a href="registration.php">Sign Up</a>
                <a href="login.php" class="btn">Sign In</a>
            <?php } else { ?>
                <span style="color:#888; font-size:14px;">Hello, <?php echo htmlspecialchars($_SESSION['uname']); ?>!</span>
                <a href="logout.php" class="btn btn-outline">Logout</a>
            <?php } ?>
        </div>
    </div>
</nav>
<script>
function toggleMenu() {
    document.getElementById('navLinks').classList.toggle('open');
}
</script>
