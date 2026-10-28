<?php
session_start();
if (empty($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}
$activePage = 'orders';
$adminPageTitle = 'Orders';
$adminPageSubtitle = 'Review and manage customer orders.';
include __DIR__ . '/includes/admin-header.php';
?>
<section class="admin-card coming-soon">
    <div class="coming-mark">▤</div>
    


    <h1> Coming sooooooooooon </h1>




    </div>
</section>
<?php include __DIR__ . '/includes/admin-footer.php'; ?>
