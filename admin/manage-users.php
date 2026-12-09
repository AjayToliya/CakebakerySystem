<?php
session_start();
if (empty($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}
require __DIR__ . '/../includes/dbconnection.php';

$users = $con->query('SELECT first_name, last_name, email, mobile, registered_at FROM users ORDER BY id DESC');
$activePage = 'users';
$adminPageTitle = 'Registered users';
$adminPageSubtitle = 'Browse customer accounts and their contact details.';
include __DIR__ . '/includes/header.php';
$h = static fn($value) => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
?>
<section class="admin-card">
    <div class="card-heading">
        <div><h2>All registered users</h2><p><?= (int) $users->num_rows ?> customer account<?= $users->num_rows === 1 ? '' : 's' ?></p></div>
    </div>
    <div class="table-wrap"><table>
        <thead><tr><th>#</th><th>First name</th><th>Last name</th><th>Email</th><th>Mobile number</th><th>Registration date</th></tr></thead>
        <tbody>
        <?php $count = 1; while ($row = $users->fetch_assoc()): ?>
            <tr>
                <td><?= $count++ ?></td>
                <td class="table-primary"><?= $h($row['first_name']) ?></td>
                <td><?= $h($row['last_name']) ?></td>
                <td><?= $h($row['email']) ?></td>
                <td><?= $h($row['mobile']) ?></td>
                <td><?= $h($row['registered_at']) ?></td>
            </tr>
        <?php endwhile; ?>
        <?php if ($count === 1): ?><tr><td colspan="6" class="empty-state">No users have registered yet.</td></tr><?php endif; ?>
        </tbody>
    </table></div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
