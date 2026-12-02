<?php
require __DIR__ . '/includes/dbconnection.php';

$message = '';
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $body = trim($_POST['message'] ?? '');

    if ($name === '' || $body === '') {
        $message = 'Please fill in all fields.';
    } else {
        $stmt = $con->prepare(
            'INSERT INTO contact_messages (name, email, message) VALUES (?, ?, ?)'
        );
        $stmt->bind_param('sss', $name, $email, $body);
        $success = $stmt->execute();

        if (!$success) {
            $message = 'Your message could not be saved. Please try again.';
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Contact | Sweet Cake</title>
    <link rel="stylesheet" href="assets/css/simple.css">
</head>
<body>
    <?php include __DIR__ . '/includes/site-nav.php'; ?>

    <div class="banner">
        <h1>Contact Us</h1>
        <div class="crumb"><a href="home.php">Home</a> › Contact</div>
    </div>

    <main class="section">
        <div class="container form-layout">
            <form class="form-card" method="post">
                <h2>Share a suggestion</h2>
                <p>Tell us how we can improve your bakery experience.</p>

                <?php if ($success): ?>
                    <div class="notice">Your suggestion was sent successfully. Thank you!</div>
                <?php elseif ($message): ?>
                    <div class="notice error">
                        <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>
                    </div>
                <?php endif; ?>

                <div class="field">
                    <label for="name">Your name</label>
                    <input
                        id="name"
                        name="name"
                        required
                        value="<?= htmlspecialchars($_POST['name'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                    >
                </div>
                <div class="field">
                    <label for="email">Email address</label>
                    <input
                        id="email"
                        name="email"
                        type="email"
                        required
                        value="<?= htmlspecialchars($_POST['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                    >
                    
                </div>
                <div class="field">
                    <label for="message">Suggestion</label>
                    <textarea id="message" name="message" required><?= htmlspecialchars($_POST['message'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
                </div>
                <button class="button">Send Suggestion</button>
            </form>

            <aside class="info-card">
                <h2>Visit our bakery</h2>
                <p>☎ +91 98765 43210</p>
                <p>✉ info@cakebakery.com</p>
                <p>⌖ #890 Bakery Street, Mumbai, India </p>
            </aside>
        </div>
    </main>
</body>
</html>
