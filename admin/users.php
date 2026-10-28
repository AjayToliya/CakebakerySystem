<?php
session_start();
if (empty($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}
require __DIR__ . '/../includes/dbconnection.php';

if (empty($_SESSION['user_management_token'])) {
    $_SESSION['user_management_token'] = bin2hex(random_bytes(32));
}

$message = '';
$success = isset($_GET['saved']) || isset($_GET['deleted']);
$editingUser = null;
$editId = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    $action = $_POST['action'] ?? '';

    if (!is_string($token) || !hash_equals($_SESSION['user_management_token'], $token)) {
        $message = 'Your form expired. Reload the page and try again.';
    } elseif ($action === 'save') {
        $id = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $first = trim(is_string($_POST['first_name'] ?? null) ? $_POST['first_name'] : '');
        $last = trim(is_string($_POST['last_name'] ?? null) ? $_POST['last_name'] : '');
        $email = strtolower(trim(is_string($_POST['email'] ?? null) ? $_POST['email'] : ''));
        $mobile = trim(is_string($_POST['mobile'] ?? null) ? $_POST['mobile'] : '');

        if (!$id) {
            $message = 'Select a valid user to update.';
        } elseif ($first === '' || mb_strlen($first) > 100 || $last === '' || mb_strlen($last) > 100) {
            $message = 'Enter first and last names of up to 100 characters.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 190) {
            $message = 'Enter a valid email address of up to 190 characters.';
        } elseif (!preg_match('/^[0-9]{10}$/', $mobile)) {
            $message = 'Enter a valid 10-digit mobile number.';
        } else {
            try {
                $statement = $con->prepare(
                    'UPDATE users SET first_name = ?, last_name = ?, email = ?, mobile = ? WHERE id = ?'
                );
                $statement->bind_param('ssssi', $first, $last, $email, $mobile, $id);
                $statement->execute();
                if ($statement->affected_rows === 0) {
                    $check = $con->prepare('SELECT id FROM users WHERE id = ? LIMIT 1');
                    $check->bind_param('i', $id);
                    $check->execute();
                    if (!$check->get_result()->fetch_assoc()) {
                        $message = 'That user no longer exists.';
                    } else {
                        $_SESSION['user_management_token'] = bin2hex(random_bytes(32));
                        header('Location: users.php?saved=1');
                        exit;
                    }
                } else {
                    $_SESSION['user_management_token'] = bin2hex(random_bytes(32));
                    header('Location: users.php?saved=1');
                    exit;
                }
            } catch (mysqli_sql_exception $exception) {
                if ($exception->getCode() === 1062) {
                    $message = 'That email or mobile number is already registered to another account.';
                } else {
                    error_log('Admin user update failed: ' . $exception->getMessage());
                    $message = 'The user could not be updated. Please try again.';
                }
            }
        }
        $editId = $id ?: null;
    } elseif ($action === 'delete') {
        $id = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if (!$id) {
            $message = 'Select a valid user to delete.';
        } else {
            try {
                $statement = $con->prepare('DELETE FROM users WHERE id = ?');
                $statement->bind_param('i', $id);
                $statement->execute();
                if ($statement->affected_rows !== 1) {
                    $message = 'That user no longer exists.';
                } else {
                    $_SESSION['user_management_token'] = bin2hex(random_bytes(32));
                    header('Location: users.php?deleted=1');
                    exit;
                }
            } catch (mysqli_sql_exception $exception) {
                error_log('Admin user deletion failed: ' . $exception->getMessage());
                $message = 'The user could not be deleted. Please try again.';
            }
        }
    } else {
        $message = 'Choose a valid user action.';
    }
}

if ($editId) {
    $statement = $con->prepare(
        'SELECT id, first_name, last_name, email, mobile FROM users WHERE id = ? LIMIT 1'
    );
    $statement->bind_param('i', $editId);
    $statement->execute();
    $editingUser = $statement->get_result()->fetch_assoc();
}

$users = $con->query(
    'SELECT id, first_name, last_name, email, mobile, registered_at FROM users ORDER BY id DESC'
);
$activePage = 'users';
$adminPageTitle = 'Users';
$adminPageSubtitle = 'Browse customer accounts and manage their contact details.';
include __DIR__ . '/includes/admin-header.php';
$h = static fn($value) => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
?>
<?php if ($success): ?>
    <div class="form-notice form-notice-success"><?= isset($_GET['deleted']) ? 'User deleted.' : 'User details updated.' ?></div>
<?php elseif ($message !== ''): ?>
    <div class="form-notice form-notice-error"><?= $h($message) ?></div>
<?php endif; ?>

<?php if ($editingUser): ?>
    <section class="admin-card">
        <div class="card-heading">
            <div>
                <h2>Edit user</h2>
                <p>Update the selected customer's contact details.</p>
            </div>
        </div>
        <form class="product-form" method="post">
            <input type="hidden" name="csrf_token" value="<?= $h($_SESSION['user_management_token']) ?>">
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" value="<?= (int) $editingUser['id'] ?>">
            <div class="product-form-grid">
                <div class="admin-field">
                    <label for="user-first-name">First name</label>
                    <input id="user-first-name" name="first_name" type="text" maxlength="100" required value="<?= $h($_POST['first_name'] ?? $editingUser['first_name']) ?>">
                </div>
                <div class="admin-field">
                    <label for="user-last-name">Last name</label>
                    <input id="user-last-name" name="last_name" type="text" maxlength="100" required value="<?= $h($_POST['last_name'] ?? $editingUser['last_name']) ?>">
                </div>
            </div>
            <div class="product-form-grid">
                <div class="admin-field">
                    <label for="user-email">Email</label>
                    <input id="user-email" name="email" type="email" maxlength="190" required value="<?= $h($_POST['email'] ?? $editingUser['email']) ?>">
                </div>
                <div class="admin-field">
                    <label for="user-mobile">Mobile</label>
                    <input id="user-mobile" name="mobile" type="text" maxlength="20" required value="<?= $h($_POST['mobile'] ?? $editingUser['mobile']) ?>">
                </div>
            </div>
            <button class="admin-submit product-submit" type="submit">Save user</button>
            <a class="admin-action" href="users.php">Cancel</a>
        </form>
    </section>
<?php elseif ($editId): ?>
    <div class="form-notice form-notice-error">That user no longer exists.</div>
<?php endif; ?>

<section class="admin-card">
    <div class="card-heading">
        <div>
            <h2>All registered users</h2>
            <p><?= (int) $users->num_rows ?> customer account<?= $users->num_rows === 1 ? '' : 's' ?></p>
        </div>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr><th>Name</th><th>Email</th><th>Mobile</th><th>Registered</th><th>Actions</th></tr>
            </thead>
            <tbody>
                <?php if ($users->num_rows): ?>
                    <?php while ($row = $users->fetch_assoc()): ?>
                        <tr>
                            <td class="table-primary"><?= $h($row['first_name'] . ' ' . $row['last_name']) ?></td>
                            <td><?= $h($row['email']) ?></td>
                            <td><?= $h($row['mobile']) ?></td>
                            <td><?= $h($row['registered_at']) ?></td>
                            <td>
                                <div class="table-actions">
                                    <a class="admin-action" href="users.php?edit=<?= (int) $row['id'] ?>">Edit</a>
                                    <form method="post" onsubmit="return confirm('Delete this user account? This cannot be undone.');">
                                        <input type="hidden" name="csrf_token" value="<?= $h($_SESSION['user_management_token']) ?>">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                                        <button class="admin-action admin-action-danger" type="submit">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="5" class="empty-state">No users have registered yet.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
<?php include __DIR__ . '/includes/admin-footer.php'; ?>
