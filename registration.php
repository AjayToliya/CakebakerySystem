<?php
require __DIR__ . '/includes/dbconnection.php';
if (session_status() !== PHP_SESSION_ACTIVE) { session_start(); }
$return = bakery_safe_return($_POST['return'] ?? $_GET['return'] ?? 'home.php', 'home.php');
if (!empty($_SESSION['user_id'])) { header('Location: ' . $return); exit; }
$message = ''; $success = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $first = trim($_POST['firstName'] ?? '');
    $last = trim($_POST['lastName'] ?? '');
    $mobile = trim($_POST['mobile'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirmPassword'] ?? '';

    if ($password !== $confirm) {
        $message = 'Passwords do not match.';
    } elseif (!preg_match('/^[0-9]{10}$/', $mobile)) {
        $message = 'Enter a valid 10-digit mobile number.';
    } elseif (strlen($password) < 6) {
        $message = 'Password must contain at least 6 characters.';
    } else {
        $check = $con->prepare('SELECT email, mobile FROM users WHERE email = ? OR mobile = ? LIMIT 1');
        $check->bind_param('ss', $email, $mobile);
        $check->execute();
        $existingUser = $check->get_result()->fetch_assoc();

        if ($existingUser && strcasecmp($existingUser['email'], $email) === 0) {
            $message = 'This email is already registered. Please sign in or use another email.';
        } elseif ($existingUser && $existingUser['mobile'] === $mobile) {
            $message = 'This mobile number is already registered. Please use another number.';
        } else {
            $stmt = $con->prepare('INSERT INTO users (first_name, last_name, email, mobile, password_hash) VALUES (?, ?, ?, ?, ?)');
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt->bind_param('sssss', $first, $last, $email, $mobile, $hash);

            try {
                $success = $stmt->execute();
                if (!$success) {
                    $message = 'Registration failed. Please try again.';
                }
            } catch (mysqli_sql_exception $exception) {
                if ($exception->getCode() === 1062) {
                    $message = strpos($exception->getMessage(), 'unique_user_email') !== false
                        ? 'This email is already registered. Please sign in or use another email.'
                        : 'This mobile number is already registered. Please use another number.';
                } else {
                    $message = 'Registration failed. Please try again.';
                }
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
    <title>Create Account | Sweet Cake</title>
    <link rel="stylesheet" href="assets/css/simple.css">
</head>
<body>
    <?php include __DIR__ . '/includes/site-nav.php'; ?>

    <div class="banner">
        <h1>Create Account</h1>
        <div class="crumb"><a href="home.php">Home</a> › Register</div>
    </div>

    <main class="section">
        <div class="container form-layout">
            <form class="form-card" method="post">
                <input type="hidden" name="return" value="<?= htmlspecialchars($return, ENT_QUOTES, 'UTF-8') ?>">
                <h2>Join our bakery</h2>
                <p>Enter your details to create an account.</p>
                <?php if ($success): ?>
                    <div class="notice">
                        Registration complete. <a href="login.php?return=<?= urlencode($return) ?>">Sign in now</a>.
                    </div>
                <?php elseif ($message): ?>
                    <div class="notice error">
                        <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>
                    </div>
                <?php endif; ?>

                <div class="row">
                    <div class="field">
                        <label for="firstName">First name</label>
                        <input id="firstName" name="firstName" required value="<?= htmlspecialchars($_POST['firstName'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                    <div class="field">
                        <label for="lastName">Last name</label>
                        <input id="lastName" name="lastName" required value="<?= htmlspecialchars($_POST['lastName'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                </div>
                <div class="row">
                    <div class="field">
                        <label for="mobile">Mobile number</label>
                        <input
                            id="mobile"
                            name="mobile"
                            inputmode="numeric"
                            pattern="[0-9]{10}"
                            maxlength="10"
                            required
                            value="<?= htmlspecialchars($_POST['mobile'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                        >
                    </div>
                    <div class="field">
                        <label for="email">Email address</label>
                        <input id="email" name="email" type="email" required value="<?= htmlspecialchars($_POST['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                </div>
                <div class="row">
                    <div class="field">
                        <label for="password">Password</label>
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
                <button class="button">Register</button>
                <p>Already registered? <a href="login.php">Sign in</a></p>
            </form>

            <aside class="info-card">
                <h2>Made for sweet moments</h2>
                <p>Create an account with your bakery details.</p>
                <p>☎ <?= bakery_h(BAKERY_PHONE) ?></p>
                <p>✉ <?= bakery_h(BAKERY_EMAIL) ?></p>
                <p>⌖ <?= bakery_h(BAKERY_ADDRESS) ?></p>
            </aside>
        </div>
    </main>
    <?php include __DIR__ . '/includes/site-footer.php'; ?>
</body>
</html>
