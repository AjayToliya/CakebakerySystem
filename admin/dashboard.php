<?php
session_start();
error_reporting(0);
if (!isset($_SESSION['auid']) || $_SESSION['auid'] == '') {
    header('location:index.php');
    exit();
}
include('includes/dbconnection.php');

// Count users
$userCount = mysqli_num_rows(mysqli_query($con, "SELECT ID FROM tbluser"));
// Count messages
$msgCount = mysqli_num_rows(mysqli_query($con, "SELECT ID FROM tblcontact"));
$activePage = 'dashboard';
$adminPageTitle = 'Dashboard';
$adminPageSubtitle = 'A quick look at your bakery website activity.';
?>
<?php include('includes/header.php'); ?>

<section class="stats-grid">
    <article class="stat-card">
        <span class="stat-icon">♙</span>
        <div class="stat-label">Registered users</div>
        <div class="stat-value"><?= (int) $userCount ?></div>
        <a class="text-link" href="manage-users.php">View users →</a>
    </article>
    <article class="stat-card">
        <span class="stat-icon">✉</span>
        <div class="stat-label">Contact messages</div>
        <div class="stat-value"><?= (int) $msgCount ?></div>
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
        <a class="admin-action" href="manage-users.php">Manage users</a>
        <a class="admin-action" href="view-messages.php">View messages</a>
        <a class="admin-action" href="../home.php" target="_blank" rel="noopener">View website</a>
        <a class="admin-action" href="logout.php">Sign out</a>
    </div>
</section>

<?php include('includes/footer.php'); ?>
