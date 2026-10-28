<?php
session_start();
if (empty($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}
require __DIR__ . '/../includes/dbconnection.php';
$messages = $con->query('SELECT name, email, message, received_at FROM contact_messages ORDER BY id DESC');
$activePage = 'messages';
$adminPageTitle = 'Messages';
$adminPageSubtitle = 'Read enquiries customers have sent to your bakery.';
include __DIR__ . '/includes/admin-header.php';
$h = static fn($value) => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
?>
<section class="admin-card">
    <div class="card-heading">
        <div>
            <h2>Contact enquiries</h2>
            <p><?= (int) $messages->num_rows ?> message<?= $messages->num_rows === 1 ? '' : 's' ?> received</p>
        </div>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr><th>From</th><th>Message</th><th>Date received</th></tr>
            </thead>
            <tbody>
                <?php if ($messages->num_rows): ?>
                    <?php while ($row = $messages->fetch_assoc()): ?>
                        <tr>
                            <td>
                                <span class="table-primary"><?= $h($row['name']) ?></span>
                                <span class="table-sub"><?= $h($row['email']) ?></span>
                            </td>
                            <td class="message-cell"><?= $h($row['message']) ?></td>
                            <td><?= $h($row['received_at']) ?></td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="3" class="empty-state">No contact messages have arrived yet.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
<?php include __DIR__ . '/includes/admin-footer.php'; ?>
