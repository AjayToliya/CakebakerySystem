<?php
session_start();
if (empty($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}
require __DIR__ . '/../includes/dbconnection.php';

$adminId = (int) $_SESSION['admin_id'];
$message = '';
$successMessage = $_SESSION['admin_profile_flash'] ?? '';
unset($_SESSION['admin_profile_flash']);
$h = static fn($value) => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');

if (empty($_SESSION['admin_profile_token'])) {
    $_SESSION['admin_profile_token'] = bin2hex(random_bytes(32));
}

$adminStatement = $con->prepare('SELECT id, username, password_hash, created_at FROM admins WHERE id = ? LIMIT 1');
$adminStatement->bind_param('i', $adminId);
$adminStatement->execute();
$admin = $adminStatement->get_result()->fetch_assoc();

if (!$admin) {
    unset($_SESSION['admin_id']);
    header('Location: login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usernameInput = $_POST['username'] ?? '';
    $username = is_string($usernameInput) ? trim($usernameInput) : '';
    $currentPassword = is_string($_POST['current_password'] ?? null) ? $_POST['current_password'] : '';
    $newPassword = is_string($_POST['new_password'] ?? null) ? $_POST['new_password'] : '';
    $confirmPassword = is_string($_POST['confirm_password'] ?? null) ? $_POST['confirm_password'] : '';
    $token = is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : '';

    if (!hash_equals($_SESSION['admin_profile_token'], $token)) {
        $message = 'Your session expired. Reload the page and try again.';
    } elseif (!preg_match('/^[A-Za-z0-9_-]{3,40}$/', $username)) {
        $message = 'Username must be 3–40 letters, numbers, underscores or hyphens.';
    } elseif (!password_verify($currentPassword, $admin['password_hash'])) {
        $message = 'The current password is incorrect.';
    } elseif ($newPassword !== '' && strlen($newPassword) < 8) {
        $message = 'A new password must contain at least 8 characters.';
    } elseif ($newPassword !== '' && $newPassword !== $confirmPassword) {
        $message = 'The new passwords do not match.';
    } else {
        $duplicateStatement = $con->prepare('SELECT id FROM admins WHERE username = ? AND id <> ? LIMIT 1');
        $duplicateStatement->bind_param('si', $username, $adminId);
        $duplicateStatement->execute();

        if ($duplicateStatement->get_result()->fetch_assoc()) {
            $message = 'That username is already in use.';
        } else {
            $passwordHash = $newPassword === ''
                ? $admin['password_hash']
                : password_hash($newPassword, PASSWORD_DEFAULT);
            $updateStatement = $con->prepare('UPDATE admins SET username = ?, password_hash = ? WHERE id = ?');
            $updateStatement->bind_param('ssi', $username, $passwordHash, $adminId);

            try {
                $updateStatement->execute();
                $admin['username'] = $username;
                $admin['password_hash'] = $passwordHash;
                $_SESSION['admin_profile_token'] = bin2hex(random_bytes(32));
                $_SESSION['admin_username'] = $username;
                $_SESSION['admin_profile_flash'] = 'Profile updated successfully.';
                header('Location: profile.php');
                exit;
            } catch (mysqli_sql_exception $exception) {
                $message = 'Profile could not be updated. Please try again.';
            }
        }
    }

}

$activePage = 'profile';
$adminPageTitle = 'Admin profile';
$adminPageSubtitle = 'Update your administrator username and password.';
include __DIR__ . '/includes/admin-header.php';
?>
<div class="profile-layout">
    <section class="admin-card profile-summary">
        <div class="profile-avatar"><?= $h(strtoupper(substr($admin['username'], 0, 1))) ?></div>
        <h2><?= $h($admin['username']) ?></h2>
        <p>Sweet Cake Bakery</p>
        <span class="status-badge status-complete">Active account</span>
        <dl class="profile-facts">
            <div><dt>Admin ID</dt><dd>#<?= (int) $admin['id'] ?></dd></div>
            <div><dt>Created</dt><dd><?= $h(date('M j, Y', strtotime($admin['created_at']))) ?></dd></div>
        </dl>
    </section>
    <section class="admin-card">
        <div class="card-heading">
            <div><h2>Account details</h2><p>Confirm your current password to save profile changes.</p></div>
        </div>
        <?php if ($successMessage !== ''): ?>
            <div class="form-notice form-notice-success"><?= $h($successMessage) ?></div>
        <?php elseif ($message !== ''): ?>
            <div class="form-notice form-notice-error"><?= $h($message) ?></div>
        <?php endif; ?>
        <form class="product-form" method="post">
            <input type="hidden" name="csrf_token" value="<?= $h($_SESSION['admin_profile_token']) ?>">
            <div class="profile-fields">
                <div class="admin-field">
                    <label for="admin-username">Username</label>
                    <input id="admin-username" name="username" type="text" minlength="3" maxlength="40" pattern="[A-Za-z0-9_-]{3,40}" autocomplete="username" required value="<?= $h($_POST['username'] ?? $admin['username']) ?>">
                </div>
                <div class="admin-field">
                    <label for="current-password">Current password</label>
                    <input id="current-password" name="current_password" type="password" autocomplete="current-password" required>
                </div>
                <div class="admin-field">
                    <label for="new-password">New password <span class="field-help">Leave blank to keep your current password.</span></label>
                    <input id="new-password" name="new_password" type="password" minlength="8" autocomplete="new-password">
                </div>
                <div class="admin-field">
                    <label for="confirm-password">Confirm new password</label>
                    <input id="confirm-password" name="confirm_password" type="password" minlength="8" autocomplete="new-password">
                </div>
            </div>
            <button class="admin-submit product-submit" type="submit">Save profile</button>
        </form>
    </section>
</div>
<?php include __DIR__ . '/includes/admin-footer.php'; ?>