<?php
session_start();
if (empty($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

require __DIR__ . '/../includes/dbconnection.php';

if (empty($_SESSION['product_form_token'])) {
    $_SESSION['product_form_token'] = bin2hex(random_bytes(32));
}

$message = '';
$successMessage = '';
$editingProduct = null;
$editId = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

if (isset($_GET['created'])) {
    $successMessage = 'Product added to the menu.';
} elseif (isset($_GET['saved'])) {
    $successMessage = 'Product details updated.';
} elseif (isset($_GET['deleted'])) {
    $successMessage = 'Product deleted.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    $action = $_POST['action'] ?? '';

    if (!is_string($token) || !hash_equals($_SESSION['product_form_token'], $token)) {
        $message = 'Your form expired. Reload the page and try again.';
    } elseif ($action === 'delete') {
        $id = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if (!$id) {
            $message = 'Select a valid product to delete.';
        } else {
            try {
                $lookup = $con->prepare('SELECT image_path FROM products WHERE id = ? LIMIT 1');
                $lookup->bind_param('i', $id);
                $lookup->execute();
                $existingProduct = $lookup->get_result()->fetch_assoc();
                if (!$existingProduct) {
                    $message = 'That product no longer exists.';
                } else {
                    $statement = $con->prepare('DELETE FROM products WHERE id = ?');
                    $statement->bind_param('i', $id);
                    $statement->execute();
                    $_SESSION['product_form_token'] = bin2hex(random_bytes(32));
                    $imagePath = $existingProduct['image_path'];
                    header('Location: products.php?deleted=1');
                    if (preg_match('~\Aassets/images/products/[a-f0-9]{32}\.(?:jpg|png|webp)\z~', $imagePath)) {
                        $imageFile = __DIR__ . '/../' . $imagePath;
                        if (is_file($imageFile) && !unlink($imageFile)) {
                            error_log('Could not remove deleted product image: ' . $imageFile);
                        }
                    }
                    exit;
                }
            } catch (mysqli_sql_exception $exception) {
                error_log('Admin product deletion failed: ' . $exception->getMessage());
                $message = 'The product could not be deleted. Please try again.';
            }
        }
    } elseif ($action === 'add' || $action === 'save') {
        $id = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $nameInput = $_POST['name'] ?? '';
        $descriptionInput = $_POST['description'] ?? '';
        $pricePost = $_POST['price'] ?? '';
        $name = '';
        $description = '';
        $priceInput = '';
        $newImagePath = '';
        $oldImagePath = '';
        $isAvailable = isset($_POST['is_available']) ? 1 : 0;
        $needsPhoto = isset($_POST['needs_photo']) ? 1 : 0;
        $stock = filter_var($_POST['stock'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 9999]]);
        $categoryOptions = ['Cakes', 'Cupcakes', 'Pastries', 'Custom'];
        $category = is_string($_POST['category'] ?? null) ? $_POST['category'] : 'Cakes';
        $image = $_FILES['image'] ?? null;
        $hasImage = is_array($image) && ($image['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;

        if ($action === 'save' && !$id) {
            $message = 'Select a valid product to update.';
        } elseif (!is_string($nameInput) || !is_string($descriptionInput) || !is_string($pricePost)) {
            $message = 'Enter valid product details and try again.';
        } elseif (($name = trim($nameInput)) === '' || mb_strlen($name) > 120) {
            $message = 'Enter a product name of up to 120 characters.';
        } elseif (($description = trim($descriptionInput)) && mb_strlen($description) > 2000) {
            $message = 'Product descriptions must be 2,000 characters or fewer.';
        } elseif (($priceInput = trim($pricePost)) === '' || !is_numeric($priceInput) || (float) $priceInput < 0 || (float) $priceInput > 99999999.99) {
            $message = 'Enter a valid price between 0 and 99,999,999.99.';
        } elseif (!in_array($category, $categoryOptions, true)) {
            $message = 'Choose a product category.';
        } elseif ($stock === false) {
            $message = 'Enter a stock quantity from 0 to 9999.';
        } elseif ($action === 'add' && !$hasImage) {
            $message = 'Choose a product image smaller than 5 MB.';
        } elseif ($hasImage && (($image['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || ($image['size'] ?? 0) > 5 * 1024 * 1024)) {
            $message = 'Choose a product image smaller than 5 MB.';
        } else {
            if ($action === 'save') {
                $lookup = $con->prepare('SELECT image_path FROM products WHERE id = ? LIMIT 1');
                $lookup->bind_param('i', $id);
                $lookup->execute();
                $existingProduct = $lookup->get_result()->fetch_assoc();
                if (!$existingProduct) {
                    $message = 'That product no longer exists.';
                } else {
                    $oldImagePath = $existingProduct['image_path'];
                }
            }

            if ($message === '' && $hasImage) {
                $fileInfo = new finfo(FILEINFO_MIME_TYPE);
                $mimeType = $fileInfo->file($image['tmp_name']);
                $allowedTypes = [
                    'image/jpeg' => 'jpg',
                    'image/png' => 'png',
                    'image/webp' => 'webp',
                ];

                if (!isset($allowedTypes[$mimeType])) {
                    $message = 'Use a JPG, PNG, or WebP image.';
                } else {
                    $uploadDirectory = __DIR__ . '/../assets/images/products';
                    if (!is_dir($uploadDirectory) && !mkdir($uploadDirectory, 0755, true) && !is_dir($uploadDirectory)) {
                        throw new RuntimeException('Could not create the product image folder.');
                    }

                    $filename = bin2hex(random_bytes(16)) . '.' . $allowedTypes[$mimeType];
                    $destination = $uploadDirectory . '/' . $filename;
                    if (!move_uploaded_file($image['tmp_name'], $destination)) {
                        throw new RuntimeException('Could not save the uploaded product image.');
                    }
                    $newImagePath = 'assets/images/products/' . $filename;
                }
            }

            if ($message === '') {
                try {
                    $price = number_format((float) $priceInput, 2, '.', '');
                    if ($action === 'add') {
                        $statement = $con->prepare(
                            'INSERT INTO products (name, description, category, price, stock, image_path, needs_photo) VALUES (?, ?, ?, ?, ?, ?, ?)'
                        );
                        $statement->bind_param('ssssisi', $name, $description, $category, $price, $stock, $newImagePath, $needsPhoto);
                        $statement->execute();
                        $redirect = 'products.php?created=1';
                    } elseif ($hasImage) {
                        $statement = $con->prepare(
                            'UPDATE products SET name = ?, description = ?, category = ?, price = ?, stock = ?, image_path = ?, needs_photo = ?, is_available = ? WHERE id = ?'
                        );
                        $statement->bind_param('ssssisiii', $name, $description, $category, $price, $stock, $newImagePath, $needsPhoto, $isAvailable, $id);
                        $statement->execute();
                        $redirect = 'products.php?saved=1';
                    } else {
                        $statement = $con->prepare(
                            'UPDATE products SET name = ?, description = ?, category = ?, price = ?, stock = ?, needs_photo = ?, is_available = ? WHERE id = ?'
                        );
                        $statement->bind_param('ssssiiii', $name, $description, $category, $price, $stock, $needsPhoto, $isAvailable, $id);
                        $statement->execute();
                        $redirect = 'products.php?saved=1';
                    }

                    $_SESSION['product_form_token'] = bin2hex(random_bytes(32));
                    header('Location: ' . $redirect);
                    if ($newImagePath !== '' && $oldImagePath !== $newImagePath
                        && preg_match('~\Aassets/images/products/[a-f0-9]{32}\.(?:jpg|png|webp)\z~', $oldImagePath)) {
                        $oldImageFile = __DIR__ . '/../' . $oldImagePath;
                        if (is_file($oldImageFile) && !unlink($oldImageFile)) {
                            error_log('Could not remove replaced product image: ' . $oldImageFile);
                        }
                    }
                    exit;
                } catch (mysqli_sql_exception $exception) {
                    if ($newImagePath !== '') {
                        $newImageFile = __DIR__ . '/../' . $newImagePath;
                        if (is_file($newImageFile) && !unlink($newImageFile)) {
                            error_log('Could not remove an unreferenced product image: ' . $newImageFile);
                        }
                    }
                    error_log('Admin product save failed: ' . $exception->getMessage());
                    $message = 'The product could not be saved. Please try again.';
                }
            }
        }
        $editId = $action === 'save' ? $id : null;
    } else {
        $message = 'Choose a valid product action.';
    }
}

if ($editId) {
    $statement = $con->prepare(
        'SELECT id, name, description, category, price, stock, image_path, needs_photo, is_available FROM products WHERE id = ? LIMIT 1'
    );
    $statement->bind_param('i', $editId);
    $statement->execute();
    $editingProduct = $statement->get_result()->fetch_assoc();
}

$products = $con->query(
    'SELECT id, name, description, category, price, stock, image_path, needs_photo, is_available, created_at FROM products ORDER BY id DESC'
);
$activePage = 'products';
$adminPageTitle = 'Products';
$adminPageSubtitle = 'Add cakes and bakery items to the public menu, or update existing products.';
include __DIR__ . '/includes/admin-header.php';
$h = static fn($value) => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$formName = $_POST['name'] ?? ($editingProduct['name'] ?? '');
$formDescription = $_POST['description'] ?? ($editingProduct['description'] ?? '');
$formPrice = $_POST['price'] ?? ($editingProduct['price'] ?? '');
$formStock = $_POST['stock'] ?? ($editingProduct['stock'] ?? 25);
$formCategory = $_POST['category'] ?? ($editingProduct['category'] ?? 'Cakes');
$formNeedsPhoto = $_SERVER['REQUEST_METHOD'] === 'POST'
    ? (isset($_POST['needs_photo']) ? 1 : 0)
    : (int) ($editingProduct['needs_photo'] ?? 0);
$categoryOptions = ['Cakes', 'Cupcakes', 'Pastries', 'Custom'];
?>
<?php if ($successMessage !== ''): ?>
    <div class="form-notice form-notice-success"><?= $h($successMessage) ?></div>
<?php elseif ($message !== ''): ?>
    <div class="form-notice form-notice-error"><?= $h($message) ?></div>
<?php endif; ?>

<?php if ($editingProduct): ?>
    <section class="admin-card product-form-card">
        <div class="card-heading">
            <div>
                <h2>Edit product</h2>
                <p>Update product details, image, and menu availability.</p>
            </div>
        </div>
        <form class="product-form" method="post" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= $h($_SESSION['product_form_token']) ?>">
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" value="<?= (int) $editingProduct['id'] ?>">
            <div class="product-form-grid">
                <div class="admin-field">
                    <label for="product-name">Product name</label>
                    <input id="product-name" name="name" type="text" maxlength="120" required value="<?= $h($formName) ?>">
                </div>
                <div class="admin-field">
                    <label for="product-price">Price (₹)</label>
                    <input id="product-price" name="price" type="number" min="0" max="99999999.99" step="0.01" required value="<?= $h($formPrice) ?>">
                </div>
                <div class="admin-field">
                    <label for="product-stock">Stock</label>
                    <input id="product-stock" name="stock" type="number" min="0" max="9999" step="1" required value="<?= $h($formStock) ?>">
                </div>
            </div>
            <div class="admin-field">
                <label for="product-category">Category</label>
                <select id="product-category" name="category">
                    <?php foreach ($categoryOptions as $option): ?>
                        <option value="<?= $h($option) ?>" <?= $formCategory === $option ? 'selected' : '' ?>><?= $h($option) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="admin-field">
                <label for="product-description">Description</label>
                <textarea id="product-description" name="description" rows="4" maxlength="2000"><?= $h($formDescription) ?></textarea>
            </div>
            <div class="admin-field">
                <label for="product-image">Replace product image (optional)</label>
                <input id="product-image" name="image" type="file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
                <small class="field-help">Current image: <?= $h(basename($editingProduct['image_path'])) ?>. JPG, PNG, or WebP; maximum file size 5 MB.</small>
            </div>
            <label class="availability-field">
                <input type="checkbox" name="needs_photo" value="1" <?= $formNeedsPhoto === 1 ? 'checked' : '' ?>>
                Customer must upload a photo (custom cake)
            </label>
            <label class="availability-field">
                <input type="checkbox" name="is_available" value="1" <?= (int) $editingProduct['is_available'] === 1 ? 'checked' : '' ?>>
                Show this product on the public menu
            </label>
            <button class="admin-submit product-submit" type="submit">Save product</button>
            <a class="admin-action" href="products.php">Cancel</a>
        </form>
    </section>
<?php elseif ($editId): ?>
    <div class="form-notice form-notice-error">That product no longer exists.</div>
<?php else: ?>
    <section class="admin-card product-form-card">
        <div class="card-heading">
            <div>
                <h2>Add a product</h2>
                <p>Products are shown on the public menu as soon as they are saved.</p>
            </div>
        </div>
        <form class="product-form" method="post" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= $h($_SESSION['product_form_token']) ?>">
            <input type="hidden" name="action" value="add">
            <div class="product-form-grid">
                <div class="admin-field">
                    <label for="product-name">Product name</label>
                    <input id="product-name" name="name" type="text" maxlength="120" required value="<?= $h($formName) ?>">
                </div>
                <div class="admin-field">
                    <label for="product-price">Price (₹)</label>
                    <input id="product-price" name="price" type="number" min="0" max="99999999.99" step="0.01" required value="<?= $h($formPrice) ?>">
                </div>
                <div class="admin-field">
                    <label for="add-product-stock">Stock</label>
                    <input id="add-product-stock" name="stock" type="number" min="0" max="9999" step="1" required value="<?= $h($formStock) ?>">
                </div>
            </div>
            <div class="admin-field">
                <label for="add-product-category">Category</label>
                <select id="add-product-category" name="category">
                    <?php foreach ($categoryOptions as $option): ?>
                        <option value="<?= $h($option) ?>" <?= $formCategory === $option ? 'selected' : '' ?>><?= $h($option) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="admin-field">
                <label for="product-description">Description</label>
                <textarea id="product-description" name="description" rows="4" maxlength="2000"><?= $h($formDescription) ?></textarea>
            </div>
            <div class="admin-field">
                <label for="product-image">Product image</label>
                <input id="product-image" name="image" type="file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" required>
                <small class="field-help">JPG, PNG, or WebP; maximum file size 5 MB.</small>
            </div>
            <label class="availability-field">
                <input type="checkbox" name="needs_photo" value="1" <?= $formNeedsPhoto === 1 ? 'checked' : '' ?>>
                Customer must upload a photo (custom cake)
            </label>
            <button class="admin-submit product-submit" type="submit">Add product</button>
        </form>
    </section>
<?php endif; ?>

<section class="admin-card">
    <div class="card-heading">
        <div>
            <h2>Products on the menu</h2>
            <p><?= (int) $products->num_rows ?> product<?= $products->num_rows === 1 ? '' : 's' ?></p>
        </div>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr><th>Product</th><th>Category</th><th>Price</th><th>Stock</th><th>Availability</th><th>Added</th><th>Actions</th></tr>
            </thead>
            <tbody>
                <?php if ($products->num_rows): ?>
                    <?php while ($product = $products->fetch_assoc()): ?>
                        <tr>
                            <td>
                                <div class="admin-product-cell">
                                    <img src="../<?= $h($product['image_path']) ?>" alt="" loading="lazy">
                                    <span class="table-primary"><?= $h($product['name']) ?></span>
                                </div>
                            </td>
                            <td><?= $h($product['category']) ?><?= (int) $product['needs_photo'] === 1 ? ' · photo' : '' ?></td>
                            <td>₹<?= number_format((float) $product['price'], 2) ?></td>
                            <td><?= (int) $product['stock'] ?></td>
                            <td><?= (int) $product['is_available'] === 1 ? 'Available' : 'Hidden' ?></td>
                            <td><?= $h($product['created_at']) ?></td>
                            <td>
                                <div class="table-actions">
                                    <a class="admin-action" href="products.php?edit=<?= (int) $product['id'] ?>">Edit</a>
                                    <form method="post" onsubmit="return confirm('Delete this product from the menu? This cannot be undone.');">
                                        <input type="hidden" name="csrf_token" value="<?= $h($_SESSION['product_form_token']) ?>">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= (int) $product['id'] ?>">
                                        <button class="admin-action admin-action-danger" type="submit">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="7" class="empty-state">No products have been added yet.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
<?php include __DIR__ . '/includes/admin-footer.php'; ?>
