<?php
session_start();
require __DIR__ . '/includes/dbconnection.php';
require __DIR__ . '/includes/cart.php';
$return = bakery_safe_return($_POST['return'] ?? $_GET['return'] ?? 'home.php', 'home.php');
if (!empty($_SESSION['user_id'])) { header('Location: ' . $return); exit; }
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $account = trim($_POST['account'] ?? '');
    $email = strtolower(trim($account));
    $password = $_POST['password'] ?? '';
    $stmt = $con->prepare('SELECT id, first_name, password_hash FROM users WHERE email = ? OR mobile = ? LIMIT 1');
    $stmt->bind_param('ss', $email, $account);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    if ($user && password_verify($password, $user['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['first_name'];
        $_SESSION['uid'] = $user['id'];
        $_SESSION['uname'] = $user['first_name'];
        bakery_merge_guest_cart($con);
        header('Location: ' . $return); exit;
    }
    $message = 'Email/mobile number or password is incorrect.';
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sign In | Sweet Cake</title>
    <link rel="stylesheet" href="assets/css/simple.css">
</head>
<body>
    <?php include __DIR__ . '/includes/site-nav.php'; ?>

    <div class="banner">
        <h1>Sign In</h1>
        <div class="crumb"><a href="home.php">Home</a> › Sign In</div>
    </div>

    <main class="section">
        <div class="container form-layout">
            <form class="form-card" method="post">
                <input type="hidden" name="return" value="<?= bakery_h($return) ?>">
                <h2>Welcome back</h2>
                <p>Sign in to your account.</p>
                <?php if ($message): ?>
                    <div class="notice error">
                        <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>
                    </div>
                <?php endif; ?>

                <div class="field">
                    <label for="account">Email or mobile number</label>
                    <input
                        id="account"
                        name="account"
                        required
                        value="<?= htmlspecialchars($_POST['account'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                    >
                </div>
                <div class="field">
                    <label for="password">Password</label>
                    <div class="password-field">
                        <input id="password" name="password" type="password" required>
                        <button class="password-toggle" type="button" data-target="password">Show</button>
                    </div>
                </div>
                <p><a href="forgot-password.php">Forgot password?</a></p>
                <button class="button">Sign In</button>
                <p>New here? <a href="registration.php">Create an account</a></p>
            </form>

            <aside class="info-card">
                <h2>Bakery details</h2>
                <p>☎ +91 98765 43210</p>
                <p>✉ info@cakebakery.com</p>
                <p>⌖ <?= bakery_h(BAKERY_ADDRESS) ?></p>
            </aside>
        </div>
    </main>
    <?php include __DIR__ . '/includes/site-footer.php'; ?>
</body>
</html>
