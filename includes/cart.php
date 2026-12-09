<?php

function bakery_cart_key(): string
{
    if (!empty($_SESSION['user_id'])) {
        return 'user:' . (int) $_SESSION['user_id'];
    }
    if (empty($_SESSION['cart_key']) || !is_string($_SESSION['cart_key'])) {
        $_SESSION['cart_key'] = bin2hex(random_bytes(16));
    }

    return 'guest:' . $_SESSION['cart_key'];
}

function bakery_cart_count(mysqli $con): int
{
    $key = bakery_cart_key();
    $statement = $con->prepare('SELECT COALESCE(SUM(quantity), 0) AS total FROM cart_items WHERE cart_key = ?');
    $statement->bind_param('s', $key);
    $statement->execute();

    return (int) $statement->get_result()->fetch_assoc()['total'];
}

function bakery_merge_guest_cart(mysqli $con): void
{
    if (empty($_SESSION['user_id']) || empty($_SESSION['cart_key']) || !is_string($_SESSION['cart_key'])) {
        return;
    }

    $guest = 'guest:' . $_SESSION['cart_key'];
    $user = 'user:' . (int) $_SESSION['user_id'];
    $statement = $con->prepare('SELECT product_id, quantity, custom_image FROM cart_items WHERE cart_key = ?');
    $statement->bind_param('s', $guest);
    $statement->execute();
    $items = $statement->get_result()->fetch_all(MYSQLI_ASSOC);
    if (!$items) {
        return;
    }

    $save = $con->prepare(
        'INSERT INTO cart_items (cart_key, product_id, quantity, custom_image)
         VALUES (?, ?, ?, NULLIF(?, \'\'))
         ON DUPLICATE KEY UPDATE
            quantity = LEAST(20, quantity + VALUES(quantity)),
            custom_image = COALESCE(NULLIF(VALUES(custom_image), \'\'), custom_image)'
    );
    foreach ($items as $item) {
        $productId = (int) $item['product_id'];
        $quantity = (int) $item['quantity'];
        $image = $item['custom_image'] ?? '';
        $save->bind_param('siis', $user, $productId, $quantity, $image);
        $save->execute();
    }

    $delete = $con->prepare('DELETE FROM cart_items WHERE cart_key = ?');
    $delete->bind_param('s', $guest);
    $delete->execute();
}

function bakery_cart_lines(mysqli $con): array
{
    $key = bakery_cart_key();
    $statement = $con->prepare(
        'SELECT c.product_id, c.quantity, c.custom_image, p.name, p.price, p.image_path, p.needs_photo, p.is_available, p.stock
         FROM cart_items c
         JOIN products p ON p.id = c.product_id
         WHERE c.cart_key = ?
         ORDER BY c.id DESC'
    );
    $statement->bind_param('s', $key);
    $statement->execute();

    return $statement->get_result()->fetch_all(MYSQLI_ASSOC);
}
