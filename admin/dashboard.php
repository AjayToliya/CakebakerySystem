<?php
session_start();
if (empty($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}
require __DIR__ . '/../includes/dbconnection.php';

$userCount = (int) $con->query('SELECT COUNT(*) AS total FROM users')->fetch_assoc()['total'];
$msgCount = (int) $con->query('SELECT COUNT(*) AS total FROM contact_messages')->fetch_assoc()['total'];
$activePage = 'dashboard';
$adminPageTitle = 'Dashboard';
$adminPageSubtitle = 'A quick look at your bakery website activity.';
include __DIR__ . '/includes/header.php';
?>
<section class="stats-grid">
    <article class="stat-card">
        <span class="stat-icon">♙</span>
        <div class="stat-label">Registered users</div>
        <div class="stat-value"><?= $userCount ?></div>
        <a class="text-link" href="manage-users.php">View users →</a>
    </article>
    <article class="stat-card">
        <span class="stat-icon">✉</span>
        <div class="stat-label">Contact messages</div>
        <div class="stat-value"><?= $msgCount ?></div>
        <a class="text-link" href="view-messages.php">View messages →</a>
    </article>
</section>
<section class="admin-card">
    <div class="card-heading">
        <div>
            <h2>Quick actions</h2>
            <p>Manage the activity on your bakery website.</p>
        </div>
    </div>
    <div class="action-links">
        <a class="admin-action" href="users.php">Manage users</a>
        <a class="admin-action" href="messages.php">View messages</a>
        <a class="admin-action" href="orders.php">View orders</a>
        <a class="admin-action" href="../home.php" target="_blank" rel="noopener">View website</a>
        <a class="admin-action" href="logout.php">Sign out</a>
    </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
