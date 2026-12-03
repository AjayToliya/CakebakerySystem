<?php
session_start();
if (empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

require __DIR__ . '/includes/dbconnection.php';
$userId = (int) $_SESSION['user_id'];
$profileMessage = '';
$profileSuccess = false;
$passwordMessage = '';
$passwordSuccess = false;

$stmt = $con->prepare('SELECT email, password_hash FROM users WHERE id = ? LIMIT 1');
$stmt->bind_param('i', $userId);
$stmt->execute();
$accountUser = $stmt->get_result()->fetch_assoc();
if (!$accountUser) {
    unset($_SESSION['user_id'], $_SESSION['user_name'], $_SESSION['uid'], $_SESSION['uname']);
    header('Location: login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (($_POST['action'] ?? '') === 'change_password') {
        $currentPassword = $_POST['current_password'] ?? '';
        $newPassword = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        if ($currentPassword === '' || $newPassword === '' || $confirmPassword === '') {
            $passwordMessage = 'Please complete all password fields.';
        } elseif (strlen($newPassword) < 6) {
            $passwordMessage = 'New password must contain at least 6 characters.';
        } elseif ($newPassword !== $confirmPassword) {
            $passwordMessage = 'New passwords do not match.';
        } elseif (!password_verify($currentPassword, $accountUser['password_hash'])) {
            $passwordMessage = 'Your current password is incorrect.';
        } else {
            $passwordHash = password_hash($newPassword, PASSWORD_DEFAULT);
            $stmt = $con->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
            $stmt->bind_param('si', $passwordHash, $userId);
            if ($stmt->execute()) {
                $passwordSuccess = true;
            } else {
                $passwordMessage = 'Your password could not be updated. Please try again.';
            }
        }
    } else {
        $first = trim($_POST['first_name'] ?? '');
        $last = trim($_POST['last_name'] ?? '');
        $email = strtolower(trim($_POST['email'] ?? ''));
        $mobile = trim($_POST['mobile'] ?? '');
        $extraEmail = strtolower(trim($_POST['extra_email'] ?? ''));
        $address = trim($_POST['address_line'] ?? '');
        $city = trim($_POST['city'] ?? '');
        $pincode = trim($_POST['pincode'] ?? '');

        if ($first === '' || $last === '') {
            $profileMessage = 'Please enter your first and last name.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
            $profileMessage = 'Please enter a valid account email address.';
        } elseif (!preg_match('/^[0-9]{10}$/', $mobile)) {
            $profileMessage = 'Enter a valid 10-digit mobile number.';
        } elseif (strlen($extraEmail) > 190) {
            $profileMessage = 'The extra email address must be no longer than 190 characters.';
        } elseif ($extraEmail !== '' && !filter_var($extraEmail, FILTER_VALIDATE_EMAIL)) {
            $profileMessage = 'Please enter a valid extra email address.';
        } elseif ($extraEmail !== '' && $extraEmail === $email) {
            $profileMessage = 'Primary and secondary email addresses must be different.';
        } elseif (strlen($address) > 255 || strlen($city) > 100) {
            $profileMessage = 'Shorten the address or city and try again.';
        } elseif ($pincode !== '' && !preg_match('/^[0-9]{6}$/', $pincode)) {
            $profileMessage = 'Enter a 6-digit PIN code, or leave it blank.';
        } else {
            $extraEmailValue = $extraEmail !== '' ? $extraEmail : null;
            $addressValue = $address !== '' ? $address : null;
            $cityValue = $city !== '' ? $city : null;
            $pincodeValue = $pincode !== '' ? $pincode : null;
            try {
                $stmt = $con->prepare(
                    'UPDATE users
                     SET first_name = ?, last_name = ?, email = ?, mobile = ?, extra_email = ?, address_line = ?, city = ?, pincode = ?
                     WHERE id = ?'
                );
                $stmt->bind_param(
                    'ssssssssi',
                    $first,
                    $last,
                    $email,
                    $mobile,
                    $extraEmailValue,
                    $addressValue,
                    $cityValue,
                    $pincodeValue,
                    $userId
                );
                if ($stmt->execute()) {
                    $profileSuccess = true;
                    $_SESSION['user_name'] = $first;
                    $_SESSION['uname'] = $first;
                } else {
                    $profileMessage = 'Your profile could not be saved. Please try again.';
                }
            } catch (mysqli_sql_exception $exception) {
                $profileMessage = $exception->getCode() === 1062
                    ? 'That email or mobile number is already registered to another account.'
                    : 'Your profile could not be saved. Please try again.';
            }
        }
    }
}

$stmt = $con->prepare('SELECT first_name, last_name, email, mobile, extra_email, address_line, city, pincode FROM users WHERE id = ? LIMIT 1');
$stmt->bind_param('i', $userId);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
if (!$user) {
    unset($_SESSION['user_id'], $_SESSION['user_name'], $_SESSION['uid'], $_SESSION['uname']);
    header('Location: login.php');
    exit;
}
$h = static fn($value) => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>My Profile | Sweet Cake</title>
    <link rel="stylesheet" href="assets/css/simple.css">
</head>
<body>
    
    <?php include __DIR__ . '/includes/site-nav.php'; ?>

    
    
    
    <div class="banner">
        <h1>My Profile</h1>
        <div class="crumb"><a href="home.php">Home</a> › Profile</div>
    </div>

    <main class="section">
        <div class="container form-layout profile-layout">
            <div class="profile-forms">
                <form class="form-card" method="post">
                    <input type="hidden" name="action" value="update_profile">
                    <h2>Your details</h2>
                    <p>Update the information linked to your account.</p>
                    <?php if ($profileSuccess): ?>
                        <div class="notice">Your profile has been updated.</div>
                    <?php elseif ($profileMessage): ?>
                        <div class="notice error"><?= $h($profileMessage) ?></div>
                    <?php endif; ?>

                    <div class="row">
                        <div class="field">
                            <label for="first_name">First name</label>
                            <input
                                id="first_name"
                                name="first_name"
                                required
                                maxlength="100"
                                value="<?= $h($_POST['first_name'] ?? $user['first_name']) ?>"
                            >
                        </div>
                        <div class="field">
                            <label for="last_name">Last name</label>
                            <input
                                id="last_name"
                                name="last_name"
                                required
                                maxlength="100"
                                value="<?= $h($_POST['last_name'] ?? $user['last_name']) ?>"
                            >
                        </div>
                    </div>
                    <div class="field">
                        <label for="email">Account email</label>
                        <input
                            id="email"
                            name="email"
                            type="email"
                            required
                            maxlength="190"
                            value="<?= $h($_POST['email'] ?? $user['email']) ?>"
                        >
                    </div>
                    <div class="field">
                        <label for="mobile">Mobile number</label>
                        <input
                            id="mobile"
                            name="mobile"
                            inputmode="numeric"
                            pattern="[0-9]{10}"
                            maxlength="10"
                            required
                            value="<?= $h($_POST['mobile'] ?? $user['mobile']) ?>"
                        >
                    </div>
                    <div class="field">
                        <label for="address_line">Delivery address</label>
                        <textarea id="address_line" name="address_line" maxlength="255"><?= $h($_POST['address_line'] ?? $user['address_line']) ?></textarea>
                    </div>
                    <div class="row">
                        <div class="field">
                            <label for="city">City</label>
                            <input id="city" name="city" maxlength="100" value="<?= $h($_POST['city'] ?? $user['city']) ?>">
                        </div>
                        <div class="field">
                            <label for="pincode">PIN code</label>
                            <input id="pincode" name="pincode" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" value="<?= $h($_POST['pincode'] ?? $user['pincode']) ?>">
                        </div>
                    </div>
                    <div class="field">
                        <label for="extra_email">Secondary email address (optional)</label>
                        <input
                            id="extra_email"
                            name="extra_email"
                            type="email"
                            maxlength="190"
                            value="<?= $h($_POST['extra_email'] ?? $user['extra_email']) ?>"
                        >
                    </div>
                    <button class="button" type="submit">Save changes</button>
                </form>

                <form class="form-card" method="post">
                    <input type="hidden" name="action" value="change_password">
                    <h2>Update password</h2>
                    <p>Enter your current password before choosing a new one.</p>
                    <?php if ($passwordSuccess): ?>
                        <div class="notice">Your password has been updated.</div>
                    <?php elseif ($passwordMessage): ?>
                        <div class="notice error"><?= $h($passwordMessage) ?></div>
                    <?php endif; ?>

                    <div class="field">
                        <label for="current_password">Current password</label>
                        <div class="password-field">
                            <input
                                id="current_password"
                                name="current_password"
                                type="password"
                                autocomplete="current-password"
                                required
                            >
                            <button class="password-toggle" type="button" data-target="current_password">Show</button>
                        </div>
                    </div>
                    <div class="field">
                        <label for="new_password">New password</label>
                        <div class="password-field">
                            <input
                                id="new_password"
                                name="new_password"
                                type="password"
                                minlength="6"
                                autocomplete="new-password"
                                required
                            >
                            <button class="password-toggle" type="button" data-target="new_password">Show</button>
                        </div>
                    </div>
                    <div class="field">
                        <label for="confirm_password">Confirm new password</label>
                        <div class="password-field">
                            <input
                                id="confirm_password"
                                name="confirm_password"
                                type="password"
                                minlength="6"
                                autocomplete="new-password"
                                required
                            >
                            <button class="password-toggle" type="button" data-target="confirm_password">Show</button>
                        </div>
                    </div>
                    <button class="button" type="submit">Update password</button>
                </form>
            </div>

            <aside class="info-card profile-account">
                <div class="profile-avatar" aria-hidden="true">
                    <?= $h(strtoupper(substr($user['first_name'], 0, 1))) ?>
                </div>
                <h2><?= $h($user['first_name'] . ' ' . $user['last_name']) ?></h2>
              
              
              
                <p><?= $h($user['email']) ?></p>
                <p><?= $h($user['mobile']) ?></p>
                <?php if (!empty($user['extra_email'])): ?>
                    <p><?= $h($user['extra_email']) ?></p>
                <?php endif; ?>
                <?php if (!empty($user['address_line'])): ?>
                    <p><?= $h($user['address_line']) ?>, <?= $h($user['city']) ?> <?= $h($user['pincode']) ?></p>
                <?php endif; ?>
                <a class="button outline" href="logout.php">Logout</a>
            </aside>
        </div>
    </main>
    <?php include __DIR__ . '/includes/site-footer.php'; ?>
</body>
</html>
