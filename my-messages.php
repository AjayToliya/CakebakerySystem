<?php
session_start();
if (empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
require __DIR__ . '/includes/dbconnection.php';

$userId = (int) $_SESSION['user_id'];
$account = $con->prepare('SELECT email FROM users WHERE id = ? LIMIT 1');
$account->bind_param('i', $userId);
$account->execute();
$email = $account->get_result()->fetch_assoc()['email'] ?? '';

$messages = $con->prepare(
    'SELECT cm.name, cm.message, cm.received_at, sr.reply_text, sr.replied_at
     FROM contact_messages cm
     LEFT JOIN suggestion_replies sr ON sr.message_id = cm.id
     WHERE cm.email = ?
     ORDER BY cm.id DESC'
);
$messages->bind_param('s', $email);
$messages->execute();
$rows = $messages->get_result();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Replies | Sweet Cake</title>
    <link rel="stylesheet" href="assets/css/simple.css">
</head>
<body>
    <?php include __DIR__ . '/includes/site-nav.php'; ?>
    <main>
        <div class="banner">
            <h1>Suggestion replies</h1>
            <div class="crumb"><a href="home.php">Home</a> › Replies</div>
        </div>
        <section class="section">
            <div class="container">
                <p>Replies are matched to the email on your account, <?= bakery_h($email) ?>.</p>
                <?php if (!$rows->num_rows): ?>
                    <div class="cart-empty">
                        <h2>No suggestions yet</h2>
                        <p>Send a note from the contact page. A reply from the bakery will show here.</p>
                        <a class="button" href="contact.php">Contact us</a>
                    </div>
                <?php else: ?>
                    <div class="order-list">
                        <?php while ($row = $rows->fetch_assoc()): ?>
                            <article class="order-card">
                                <h2>Your suggestion</h2>
                                <p><?= bakery_h($row['message']) ?></p>
                                <p><?= bakery_h(date('d M Y, h:i A', strtotime($row['received_at']))) ?></p>
                                <?php if ($row['reply_text']): ?>
                                    <div class="notice">
                                        <strong>Bakery reply</strong>
                                        <p><?= bakery_h($row['reply_text']) ?></p>
                                        <p><?= bakery_h(date('d M Y, h:i A', strtotime($row['replied_at']))) ?></p>
                                    </div>
                                <?php else: ?>
                                    <p>Waiting for a reply.</p>
                                <?php endif; ?>
                            </article>
                        <?php endwhile; ?>
                    </div>
                <?php endif; ?>
            </div>
        </section>
    </main>
    <?php include __DIR__ . '/includes/site-footer.php'; ?>
</body>
</html>
