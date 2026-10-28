<?php
require __DIR__ . '/../includes/dbconnection.php';
$count = (int) $con->query('SELECT COUNT(*) AS total FROM admins')->fetch_assoc()['total'];
$message = '';
$created = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $count === 0) {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirmPassword'] ?? '';

    if (!preg_match('/^[A-Za-z0-9_-]{3,40}$/', $username)) {
        $message = 'Use 3–40 letters, numbers, underscores or hyphens for the username.';
    } elseif (strlen($password) < 8) {
        $message = 'Admin password must contain at least 8 characters.';
    } elseif ($password !== $confirm) {
        $message = 'Passwords do not match.';
    } else {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $con->prepare('INSERT INTO admins (username, password_hash) VALUES (?, ?)');
        $stmt->bind_param('ss', $username, $hash);
        $created = $stmt->execute();

        if (!$created) {
            $message = 'Admin could not be created. Please try again.';
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Set Up Admin | Sweet Cake</title>
    <link rel="stylesheet" href="../assets/css/simple.css">
</head>
<body>
    <header class="header">
        <nav class="container nav">
            <a class="brand" href="../index.php">Sweet<span> Cake</span> · Admin setup</a>
        </nav>
    </header>

    <main class="section">
        <div class="container" style="max-width: 560px">
            <form class="form-card" method="post">
                <h2>Create first admin account</h2>
                <?php if ($count > 0 || $created): ?>
                    <div class="notice">
                        Admin setup is complete. <a href="login.php">Go to admin sign in</a>.
                    </div>
                <?php else: ?>
                    <p>Choose your own username and password. This setup page locks after the first admin is created.</p>
                    <?php if ($message): ?>
                        <div class="notice error">
                            <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>
                        </div>
                    <?php endif; ?>
                    <div class="field">
                        <label for="username">Username</label>
                        <input id="username" name="username" pattern="[A-Za-z0-9_-]{3,40}" required>
                    </div>
                    <div class="field">
                        <label for="password">Password (at least 8 characters)</label>
                        <input id="password" name="password" type="password" minlength="8" required>
                    </div>
                    <div class="field">
                        <label for="confirmPassword">Confirm password</label>
                        <input id="confirmPassword" name="confirmPassword" type="password" minlength="8" required>
                    </div>
                    <button class="button">Create Admin</button>
                <?php endif; ?>
            </form>
        </div>
    </main>
</body>
</html>
