USE cakeweb_db;

CREATE TABLE IF NOT EXISTS products (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(120) NOT NULL,
  description TEXT NOT NULL,
  price DECIMAL(10,2) UNSIGNED NOT NULL,
  image_path VARCHAR(255) NOT NULL,
  is_available TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY products_available_created (is_available, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO products (name, description, price, image_path)
SELECT 'Black Forest Cake', 'Chocolate sponge, cherries and smooth cream for a timeless celebration cake.', 500.00, 'assets/images/portfolio/portfolio-1.jpg'
WHERE NOT EXISTS (SELECT 1 FROM products WHERE name = 'Black Forest Cake');

INSERT INTO products (name, description, price, image_path)
SELECT 'Chocolate Cake', 'Rich chocolate layers finished with a silky chocolate frosting.', 650.00, 'assets/images/portfolio/portfolio-2.jpg'
WHERE NOT EXISTS (SELECT 1 FROM products WHERE name = 'Chocolate Cake');

INSERT INTO products (name, description, price, image_path)
SELECT 'Pineapple Cake', 'Light sponge, fresh pineapple and soft whipped cream.', 450.00, 'assets/images/portfolio/portfolio-3.jpg'
WHERE NOT EXISTS (SELECT 1 FROM products WHERE name = 'Pineapple Cake');

INSERT INTO products (name, description, price, image_path)
SELECT 'Cup Cakes · 4 pcs', 'A box of four freshly baked cupcakes topped with cream.', 250.00, 'assets/images/portfolio/portfolio-4.jpg'
WHERE NOT EXISTS (SELECT 1 FROM products WHERE name = 'Cup Cakes · 4 pcs');

INSERT INTO products (name, description, price, image_path)
SELECT 'Custom Photo Cake', 'A celebration cake finished with your custom edible photo design.', 800.00, 'assets/images/portfolio/portfolio-5.jpg'
WHERE NOT EXISTS (SELECT 1 FROM products WHERE name = 'Custom Photo Cake');

INSERT INTO products (name, description, price, image_path)
SELECT 'Red Velvet Cake', 'Soft red velvet sponge layered with tangy cream cheese frosting.', 700.00, 'assets/images/portfolio/portfolio-6.jpg'
WHERE NOT EXISTS (SELECT 1 FROM products WHERE name = 'Red Velvet Cake');
