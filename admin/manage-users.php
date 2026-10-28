<?php
session_start();
error_reporting(0);
if (!isset($_SESSION['auid']) || $_SESSION['auid'] == '') {
    header('location:index.php');
    exit();
}
include('includes/dbconnection.php');

$users = mysqli_query($con, "SELECT * FROM tbluser ORDER BY RegDate DESC");
$activePage = 'users';
$adminPageTitle = 'Registered users';
$adminPageSubtitle = 'Browse customer accounts and their contact details.';
?>
<?php include('includes/header.php'); ?>

<section class="admin-card">
    <div class="card-heading">
        <div><h2>All registered users</h2><p><?= (int) mysqli_num_rows($users) ?> customer account<?= mysqli_num_rows($users) === 1 ? '' : 's' ?></p></div>
    </div>
    <div class="table-wrap"><table>
        <thead><tr><th>#</th><th>First name</th><th>Last name</th><th>Email</th><th>Mobile number</th><th>Registration date</th></tr></thead>
        <tbody>
        <?php $count = 1; while ($row = mysqli_fetch_assoc($users)): ?>
            <tr>
                <td><?= $count++ ?></td>
                <td class="table-primary"><?= htmlspecialchars($row['FirstName'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($row['LastName'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($row['Email'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($row['MobileNumber'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($row['RegDate'], ENT_QUOTES, 'UTF-8') ?></td>
            </tr>
        <?php endwhile; ?>
        <?php if ($count === 1): ?><tr><td colspan="6" class="empty-state">No users have registered yet.</td></tr><?php endif; ?>
        </tbody>
    </table></div>
</section>

<?php include('includes/footer.php'); ?>
