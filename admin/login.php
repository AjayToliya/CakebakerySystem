<?php
session_start();
require __DIR__ . '/../includes/dbconnection.php';

if (!empty($_SESSION['admin_id'])) {
    header('Location: overview.php');
    exit;
}

$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $stmt = $con->prepare('SELECT id, username, password_hash FROM admins WHERE username = ? LIMIT 1');
    $stmt->bind_param('s', $username);
    $stmt->execute();
    $admin = $stmt->get_result()->fetch_assoc();

    if ($admin && password_verify($password, $admin['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['admin_id'] = $admin['id'];
        $_SESSION['admin_username'] = $admin['username'];
        header('Location: overview.php');
        exit;
    }

    $message = 'Username or password is incorrect.';
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin Sign In | Sweet Cake</title>
    <link rel="stylesheet" href="assets/css/admin-panel.css">
</head>
<body class="admin-login-page">
    <main class="login-wrap">
        <a class="login-brand" href="../home.php">
            <span class="brand-mark">S</span>
            Sweet Cake
            <span style="font: 12px var(--admin-font); color: #827a76">ADMIN</span>
        </a>

        <form class="login-card" method="post">
            <div class="eyebrow">ADMIN WORKSPACE</div>
            <h1>Welcome back</h1>
            <p>Sign in to manage your bakery website.</p>
            <?php if ($message): ?>
                <div class="admin-error">
                    <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>
                </div>
            <?php endif; ?>
            <div class="admin-field">
                <label for="username">Username</label>
                <input id="username" name="username" autocomplete="username" required>
            </div>
            <div class="admin-field">
                <label for="password">Password</label>
                <input id="password" name="password" type="password" autocomplete="current-password" required>
            </div>
            <button class="admin-submit" type="submit">Sign in to admin</button>
            <div class="login-links">
                First time? <a href="setup.php">Create the first admin account</a>
            </div>
        </form>

        <div class="login-back">
            <a href="../home.php">← Back to Sweet Cake website</a>
        </div>
    </main>
</body>
</html>
