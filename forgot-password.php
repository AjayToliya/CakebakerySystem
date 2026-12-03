<?php
session_start();
require __DIR__ . '/includes/dbconnection.php';

$message = '';
$success = false;

if (isset($_GET['restart'])) {
    unset(
        $_SESSION['password_reset_user_id'],
        $_SESSION['password_reset_step'],
        $_SESSION['password_reset_verified'],
        $_SESSION['otp_preview']
    );
}

$step = $_SESSION['password_reset_step'] ?? 'account';
if ($step === 'password' && empty($_SESSION['password_reset_verified'])) {
    $step = 'account';
    $_SESSION['password_reset_step'] = 'account';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['find_account'])) {
        $account = trim($_POST['account'] ?? '');
        $email = strtolower($account);
        $stmt = $con->prepare('SELECT id, email, first_name FROM users WHERE email = ? OR mobile = ? LIMIT 1');
        $stmt->bind_param('ss', $email, $account);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();

        if ($user) {
            $otp = (string) random_int(100000, 999999);
            $hash = password_hash($otp, PASSWORD_DEFAULT);
            $userId = (int) $user['id'];
            $expires = date('Y-m-d H:i:s', time() + 600);
            $delete = $con->prepare('DELETE FROM password_resets WHERE user_id = ?');
            $delete->bind_param('i', $userId);
            $delete->execute();
            $insert = $con->prepare('INSERT INTO password_resets (user_id, otp_hash, expires_at) VALUES (?, ?, ?)');
            $insert->bind_param('iss', $userId, $hash, $expires);
            $insert->execute();

            $sent = bakery_send_mail(
                $user['email'],
                'Your Sweet Cake password code',
                "Hello {$user['first_name']},\n\nYour password code is {$otp}. It expires in 10 minutes.\n\nSweet Cake Bakery"
            );
            $_SESSION['password_reset_user_id'] = $userId;
            $_SESSION['password_reset_step'] = 'otp';
            $_SESSION['password_reset_verified'] = false;
            $_SESSION['otp_preview'] = $sent ? '' : $otp;
            header('Location: forgot-password.php');
            exit;
        }

        $message = 'No account was found with that email address or mobile number.';
        $step = 'account';
    } elseif (isset($_POST['verify_otp']) && $step === 'otp') {
        $otp = trim($_POST['otp'] ?? '');
        $userId = (int) ($_SESSION['password_reset_user_id'] ?? 0);
        $lookup = $con->prepare(
            'SELECT otp_hash, expires_at FROM password_resets WHERE user_id = ? ORDER BY id DESC LIMIT 1'
        );
        $lookup->bind_param('i', $userId);
        $lookup->execute();
        $reset = $lookup->get_result()->fetch_assoc();
        if (!preg_match('/^[0-9]{6}$/', $otp) || !$reset || strtotime($reset['expires_at']) < time() || !password_verify($otp, $reset['otp_hash'])) {
            $message = 'That code is incorrect or it has expired. Request a new code if you need one.';
        } else {
            $_SESSION['password_reset_verified'] = true;
            $_SESSION['password_reset_step'] = 'password';
            unset($_SESSION['otp_preview']);
            header('Location: forgot-password.php');
            exit;
        }
    } elseif (isset($_POST['change_password']) && $step === 'password' && !empty($_SESSION['password_reset_verified'])) {
        $password = $_POST['password'] ?? '';
        $confirm = $_POST['confirmPassword'] ?? '';

        if ($password !== $confirm) {
            $message = 'Passwords do not match.';
        } elseif (strlen($password) < 6) {
            $message = 'Password must contain at least 6 characters.';
        } else {
            $userId = (int) ($_SESSION['password_reset_user_id'] ?? 0);
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $con->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
            $stmt->bind_param('si', $hash, $userId);
            $stmt->execute();

            if ($stmt->affected_rows > 0) {
                $clear = $con->prepare('DELETE FROM password_resets WHERE user_id = ?');
                $clear->bind_param('i', $userId);
                $clear->execute();
                unset(
                    $_SESSION['password_reset_user_id'],
                    $_SESSION['password_reset_step'],
                    $_SESSION['password_reset_verified'],
                    $_SESSION['otp_preview']
                );
                $success = true;
                $step = 'complete';
            } else {
                $message = 'Unable to update the password. Please start again.';
                unset(
                    $_SESSION['password_reset_user_id'],
                    $_SESSION['password_reset_step'],
                    $_SESSION['password_reset_verified'],
                    $_SESSION['otp_preview']
                );
                $step = 'account';
            }
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Forgot Password | Sweet Cake</title>
    <link rel="stylesheet" href="assets/css/simple.css">
</head>
<body>
    <?php include __DIR__ . '/includes/site-nav.php'; ?>

    <div class="banner">
        <h1>Reset Password</h1>
        <div class="crumb"><a href="home.php">Home</a> › Forgot Password</div>
    </div>

    <main class="section">
        <div class="container form-layout">
            <form class="form-card" method="post">
                <h2>Forgot password?</h2>
                <?php if ($success): ?>
                    <p>Your password has been changed.</p>
                    <div class="notice">
                        Password updated. <a href="login.php">Sign in</a> with your new password.
                    </div>
                <?php else: ?>
                    <?php if ($step === 'account'): ?>
                        <p>Enter your registered email address or mobile number.</p>
                    <?php elseif ($step === 'otp'): ?>
                        <p>Enter the 6-digit code sent to your email. It expires in 10 minutes.</p>
                        <?php if (!empty($_SESSION['otp_preview'])): ?>
                            <div class="notice">Email is not set up on this computer. Your code is <?= bakery_h($_SESSION['otp_preview']) ?>.</div>
                        <?php endif; ?>
                    <?php else: ?>
                        <p>Choose a new password for your account.</p>
                    <?php endif; ?>

                    <?php if ($message): ?>
                        <div class="notice error">
                            <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>
                        </div>
                    <?php endif; ?>

                    <?php if ($step === 'account'): ?>
                        <div class="field">
                            <label for="account">Email address or mobile number</label>
                            <input id="account" name="account" type="text" autocomplete="username" required value="<?= htmlspecialchars($_POST['account'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                        </div>
                        <button class="button" type="submit" name="find_account" value="1">Continue</button>
                    <?php elseif ($step === 'otp'): ?>
                        <div class="field">
                            <label for="otp">OTP</label>
                            <input id="otp" name="otp" type="text" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" required>
                        </div>
                        <button class="button" type="submit" name="verify_otp" value="1">Verify OTP</button>
                    <?php else: ?>
                        <div class="row">
                            <div class="field">
                                <label for="password">New password</label>
                                <div class="password-field">
                                    <input id="password" name="password" type="password" minlength="6" required>
                                    <button class="password-toggle" type="button" data-target="password">Show</button>
                                </div>
                            </div>
                            <div class="field">
                                <label for="confirmPassword">Confirm password</label>
                                <div class="password-field">
                                    <input id="confirmPassword" name="confirmPassword" type="password" minlength="6" required>
                                    <button class="password-toggle" type="button" data-target="confirmPassword">Show</button>
                                </div>
                            </div>
                        </div>
                        <button class="button" type="submit" name="change_password" value="1">Change Password</button>
                    <?php endif; ?>
                    <p>
                        <?php if ($step !== 'account'): ?>
                            <a href="forgot-password.php?restart=1">Start over</a> ·
                        <?php endif; ?>
                        Remembered it? <a href="login.php">Sign in</a>
                    </p>
                <?php endif; ?>
            </form>

            <aside class="info-card">
                <h2>Need help?</h2>
                <p>☎ <?= bakery_h(BAKERY_PHONE) ?></p>
                <p>✉ <?= bakery_h(BAKERY_EMAIL) ?></p>
            </aside>
        </div>
    </main>
    <?php include __DIR__ . '/includes/site-footer.php'; ?>
</body>
</html>
