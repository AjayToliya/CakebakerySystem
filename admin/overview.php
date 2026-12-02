<?php
session_start();
if (empty($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}
require __DIR__ . '/../includes/dbconnection.php';
$userCount = (int) $con->query('SELECT COUNT(*) AS total FROM users')->fetch_assoc()['total'];
$messageCount = (int) $con->query('SELECT COUNT(*) AS total FROM contact_messages')->fetch_assoc()['total'];
$productCount = (int) $con->query('SELECT COUNT(*) AS total FROM products WHERE is_available = 1')->fetch_assoc()['total'];
$recentUsers = $con->query('SELECT first_name, last_name, email, registered_at FROM users ORDER BY id DESC LIMIT 5');
$recentMessages = $con->query('SELECT name, email, message, received_at FROM contact_messages ORDER BY id DESC LIMIT 5');
$activePage = 'dashboard';
$adminPageTitle = 'Dashboard';
$adminPageSubtitle = 'A quick look at your bakery website activity.';
include __DIR__ . '/includes/admin-header.php';
$h = static fn($value) => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
?>
<section class="stats-grid">
    <article class="stat-card">
        <span class="stat-icon">♙</span>
        <div class="stat-label">Registered users</div>
        <div class="stat-value"><?= $userCount ?></div>
    </article>
    <article class="stat-card">
        <span class="stat-icon">✉</span>
        <div class="stat-label">Suggestions</div>
        <div class="stat-value"><?= $messageCount ?></div>
    </article>
    <article class="stat-card">
        <span class="stat-icon">♧</span>
        <div class="stat-label">Products</div>
        <div class="stat-value"><?= $productCount ?></div>
    </article>
    <article class="stat-card">
        <span class="stat-icon">▤</span>
        <div class="stat-label">Orders</div>
        <div class="stat-value">—</div>
    </article>
</section>

<section class="admin-card">
    <div class="card-heading">
        <div>
            <h2>Recent users</h2>
            <p>Latest customer accounts created on the website</p>
        </div>
        <a class="text-link" href="users.php">View all users →</a>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr><th>Name</th><th>Email</th><th>Joined</th></tr>
            </thead>
            <tbody>
                <?php if ($recentUsers->num_rows): ?>
                    <?php while ($row = $recentUsers->fetch_assoc()): ?>
                        <tr>
                            <td class="table-primary"><?= $h($row['first_name'] . ' ' . $row['last_name']) ?></td>
                            <td><?= $h($row['email']) ?></td>
                            <td><?= $h($row['registered_at']) ?></td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="3" class="empty-state">No users have registered yet.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<section class="admin-card">
    <div class="card-heading">
        <div>
            <h2>Recent suggestions</h2>
            <p>Latest feedback sent through Contact Us</p>
        </div>
        <a class="text-link" href="messages.php">View all suggestions →</a>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr><th>From</th><th>Message</th><th>Received</th></tr>
            </thead>
            <tbody>
                <?php if ($recentMessages->num_rows): ?>
                    <?php while ($row = $recentMessages->fetch_assoc()): ?>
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
                    <tr><td colspan="3" class="empty-state">No contact messages yet.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
<?php include __DIR__ . '/includes/admin-footer.php'; ?>
