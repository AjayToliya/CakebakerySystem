<?php

function bakery_has_column(mysqli $con, string $table, string $column): bool
{
    $statement = $con->prepare(
        'SELECT COUNT(*) AS total
         FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?'
    );
    $statement->bind_param('ss', $table, $column);
    $statement->execute();

    return (int) $statement->get_result()->fetch_assoc()['total'] > 0;
}

function bakery_ensure_schema(mysqli $con): void
{
    static $ready = false;
    if ($ready) {
        return;
    }

    if (!bakery_has_column($con, 'products', 'category')) {
        $con->query("ALTER TABLE products ADD COLUMN category VARCHAR(80) NOT NULL DEFAULT 'Cakes' AFTER description");
    }
    if (!bakery_has_column($con, 'products', 'needs_photo')) {
        $con->query('ALTER TABLE products ADD COLUMN needs_photo TINYINT(1) NOT NULL DEFAULT 0 AFTER image_path');
    }
    if (!bakery_has_column($con, 'users', 'address_line')) {
        $con->query('ALTER TABLE users ADD COLUMN address_line VARCHAR(255) DEFAULT NULL AFTER mobile');
    }
    if (!bakery_has_column($con, 'users', 'city')) {
        $con->query('ALTER TABLE users ADD COLUMN city VARCHAR(100) DEFAULT NULL AFTER address_line');
    }
    if (!bakery_has_column($con, 'users', 'pincode')) {
        $con->query('ALTER TABLE users ADD COLUMN pincode VARCHAR(12) DEFAULT NULL AFTER city');
    }
    if (!bakery_has_column($con, 'products', 'stock')) {
        $con->query('ALTER TABLE products ADD COLUMN stock INT UNSIGNED NOT NULL DEFAULT 25 AFTER price');
    }
    if (!bakery_has_column($con, 'orders', 'payment_method')) {
        $con->query("ALTER TABLE orders ADD COLUMN payment_method VARCHAR(30) NOT NULL DEFAULT 'Cash on Delivery' AFTER total");
    }
    if (!bakery_has_column($con, 'orders', 'payment_status')) {
        $con->query("ALTER TABLE orders ADD COLUMN payment_status VARCHAR(20) NOT NULL DEFAULT 'Unpaid' AFTER payment_method");
    }

    $con->query(
        "UPDATE products
         SET category = CASE
            WHEN name LIKE '%Cup Cake%' THEN 'Cupcakes'
            WHEN name LIKE '%Photo%' THEN 'Custom'
            ELSE category
         END,
         needs_photo = CASE WHEN name LIKE '%Photo%' THEN 1 ELSE needs_photo END"
    );

    $con->query(
        'CREATE TABLE IF NOT EXISTS cart_items (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            cart_key VARCHAR(80) NOT NULL,
            product_id INT UNSIGNED NOT NULL,
            quantity INT UNSIGNED NOT NULL DEFAULT 1,
            custom_image VARCHAR(255) DEFAULT NULL,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY cart_product (cart_key, product_id),
            KEY cart_key_lookup (cart_key)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );

    $con->query(
        "CREATE TABLE IF NOT EXISTS orders (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            user_id INT UNSIGNED NOT NULL,
            order_code VARCHAR(24) NOT NULL,
            customer_name VARCHAR(200) NOT NULL,
            email VARCHAR(190) NOT NULL,
            mobile VARCHAR(20) NOT NULL,
            address_line VARCHAR(255) NOT NULL,
            city VARCHAR(100) NOT NULL,
            pincode VARCHAR(12) NOT NULL,
            delivery_date DATE NOT NULL,
            delivery_slot VARCHAR(40) NOT NULL,
            total DECIMAL(10,2) UNSIGNED NOT NULL,
            status ENUM('Pending','Preparing','Out for delivery','Completed','Cancelled') NOT NULL DEFAULT 'Pending',
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY unique_order_code (order_code),
            KEY orders_user (user_id),
            KEY orders_status (status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    $con->query(
        'CREATE TABLE IF NOT EXISTS order_items (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            order_id INT UNSIGNED NOT NULL,
            product_id INT UNSIGNED DEFAULT NULL,
            product_name VARCHAR(120) NOT NULL,
            unit_price DECIMAL(10,2) UNSIGNED NOT NULL,
            quantity INT UNSIGNED NOT NULL,
            custom_image VARCHAR(255) DEFAULT NULL,
            PRIMARY KEY (id),
            KEY order_items_order (order_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );

    $con->query(
        "CREATE TABLE IF NOT EXISTS reviews (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            user_id INT UNSIGNED NOT NULL,
            product_id INT UNSIGNED NOT NULL,
            rating TINYINT UNSIGNED NOT NULL,
            review_text TEXT NOT NULL,
            status ENUM('Pending','Published','Hidden') NOT NULL DEFAULT 'Pending',
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY one_review_per_product (user_id, product_id),
            KEY reviews_product_status (product_id, status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    $con->query(
        'CREATE TABLE IF NOT EXISTS subscribers (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            email VARCHAR(190) NOT NULL,
            subscribed_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY unique_subscriber_email (email)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );

    $con->query(
        'CREATE TABLE IF NOT EXISTS mail_log (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            recipient VARCHAR(190) NOT NULL,
            subject VARCHAR(190) NOT NULL,
            body TEXT NOT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );

    $con->query(
        'CREATE TABLE IF NOT EXISTS password_resets (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            user_id INT UNSIGNED NOT NULL,
            otp_hash VARCHAR(255) NOT NULL,
            expires_at DATETIME NOT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY password_reset_user (user_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );

    $ready = true;
}
