<?php
session_start();
error_reporting(0);
if (!isset($_SESSION['auid']) || $_SESSION['auid'] == '') {
    header('location:index.php');
    exit();
}
include('includes/dbconnection.php');

$messages = mysqli_query($con, "SELECT * FROM tblcontact ORDER BY EnquiryDate DESC");
$activePage = 'messages';
$adminPageTitle = 'Contact messages';
$adminPageSubtitle = 'Read enquiries sent through the contact form.';
?>
<?php include('includes/header.php'); ?>

<section class="admin-card">
    <div class="card-heading">
        <div><h2>All contact messages</h2><p><?= (int) mysqli_num_rows($messages) ?> message<?= mysqli_num_rows($messages) === 1 ? '' : 's' ?></p></div>
    </div>
    <div class="table-wrap"><table>
        <thead><tr><th>#</th><th>Name</th><th>Email</th><th>Message</th><th>Date &amp; time</th></tr></thead>
        <tbody>
        <?php $count = 1; while ($row = mysqli_fetch_assoc($messages)): ?>
            <tr>
                <td><?= $count++ ?></td>
                <td class="table-primary"><?= htmlspecialchars($row['Name'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($row['Email'], ENT_QUOTES, 'UTF-8') ?></td>
                <td class="message-cell"><?= htmlspecialchars($row['Message'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($row['EnquiryDate'], ENT_QUOTES, 'UTF-8') ?></td>
            </tr>
        <?php endwhile; ?>
        <?php if ($count === 1): ?><tr><td colspan="5" class="empty-state">No messages found.</td></tr><?php endif; ?>
        </tbody>
    </table></div>
</section>

<?php include('includes/footer.php'); ?>
