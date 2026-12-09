<?php
session_start();
if (empty($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}
require __DIR__ . '/../includes/dbconnection.php';

$messages = $con->query('SELECT name, email, message, received_at FROM contact_messages ORDER BY id DESC');
$activePage = 'messages';
$adminPageTitle = 'Contact messages';
$adminPageSubtitle = 'Read suggestions sent through the contact form.';
include __DIR__ . '/includes/header.php';
$h = static fn($value) => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
?>
<section class="admin-card">
    <div class="card-heading">
        <div><h2>All contact messages</h2><p><?= (int) $messages->num_rows ?> message<?= $messages->num_rows === 1 ? '' : 's' ?></p></div>
    </div>
    <div class="table-wrap"><table>
        <thead><tr><th>#</th><th>Name</th><th>Email</th><th>Message</th><th>Date &amp; time</th></tr></thead>
        <tbody>
        <?php $count = 1; while ($row = $messages->fetch_assoc()): ?>
            <tr>
                <td><?= $count++ ?></td>
                <td class="table-primary"><?= $h($row['name']) ?></td>
                <td><?= $h($row['email']) ?></td>
                <td class="message-cell"><?= $h($row['message']) ?></td>
                <td><?= $h($row['received_at']) ?></td>
            </tr>
        <?php endwhile; ?>
        <?php if ($count === 1): ?><tr><td colspan="5" class="empty-state">No messages found.</td></tr><?php endif; ?>
        </tbody>
    </table></div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
