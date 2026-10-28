<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
if (empty($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}
$activePage = $activePage ?? 'dashboard';
$adminPageTitle = $adminPageTitle ?? 'Dashboard';
$adminPageSubtitle = $adminPageSubtitle ?? 'Here is what is happening at your bakery.';
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($adminPageTitle, ENT_QUOTES, 'UTF-8') ?> | Sweet Cake Admin</title>
    <link rel="stylesheet" href="assets/css/admin-panel.css">
</head>
<body class="admin-body">
<aside class="admin-sidebar">
    <a class="admin-brand" href="overview.php">
        <span class="brand-mark">S</span>
        <span>Sweet Cake<small>ADMIN PANEL</small></span>
    </a>
    <div class="sidebar-label">WORKSPACE</div>
    <nav class="admin-menu" aria-label="Admin navigation">
        <a class="<?= $activePage === 'dashboard' ? 'active' : '' ?>" href="overview.php">
            <span>▦</span> Dashboard
        </a>
        <a class="<?= $activePage === 'users' ? 'active' : '' ?>" href="users.php">
            <span>♙</span> Users
        </a>
        <a class="<?= $activePage === 'messages' ? 'active' : '' ?>" href="messages.php">
            <span>✉</span> Messages
        </a>
        <a class="<?= $activePage === 'products' ? 'active' : '' ?>" href="products.php">
            <span>♧</span> Products
        </a>
        <a class="<?= $activePage === 'orders' ? 'active' : '' ?>" href="orders.php">
            <span>▤</span> Orders <small>SOON</small>
        </a>
    </nav>
    <div class="sidebar-bottom">
        <a href="../home.php" target="_blank" rel="noopener">↗ <span>View website</span></a>
        <a href="sign-out.php">⇥ <span>Sign out</span></a>
    </div>
</aside>
<div class="admin-main">
    <header class="admin-topbar">
        <div><span class="topbar-kicker">SWEET CAKE BAKERY</span><strong>Management</strong></div>
        <div class="admin-account"><span class="account-avatar">A</span><span>Administrator</span></div>
    </header>
    <main class="admin-content">
        <div class="page-heading">
            <div>
                <div class="eyebrow">ADMINISTRATION</div>
                <h1><?= htmlspecialchars($adminPageTitle, ENT_QUOTES, 'UTF-8') ?></h1>
                <p><?= htmlspecialchars($adminPageSubtitle, ENT_QUOTES, 'UTF-8') ?></p>
            </div>
        </div>
