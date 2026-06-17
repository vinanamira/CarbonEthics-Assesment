-- =============================================================
--  CarbonEthics E-Commerce REST API
--  Schema  : carbonethics_ecommerce
--  Engine  : MySQL 8 / MariaDB 10.4+
--  Charset : utf8mb4 / utf8mb4_unicode_ci
--
--  Catatan:
--  - Skema ini ekuivalen dengan migration di database/migrations/.
--  - Disarankan tetap pakai `php artisan migrate --seed` agar
--    versioning Laravel berjalan. File ini disediakan untuk
--    keperluan import cepat via phpMyAdmin / mysql CLI.
-- =============================================================

CREATE DATABASE IF NOT EXISTS `carbonethics_ecommerce`
    DEFAULT CHARACTER SET utf8mb4
    DEFAULT COLLATE utf8mb4_unicode_ci;

USE `carbonethics_ecommerce`;

SET FOREIGN_KEY_CHECKS = 0;

-- -------------------------------------------------------------
-- Table: users
-- -------------------------------------------------------------
DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
    `id`                BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name`              VARCHAR(255) NOT NULL,
    `email`             VARCHAR(255) NOT NULL,
    `email_verified_at` TIMESTAMP NULL DEFAULT NULL,
    `password`          VARCHAR(255) NOT NULL,
    `role`              ENUM('admin','user') NOT NULL DEFAULT 'user',
    `remember_token`    VARCHAR(100) NULL DEFAULT NULL,
    `created_at`        TIMESTAMP NULL DEFAULT NULL,
    `updated_at`        TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `users_email_unique` (`email`),
    KEY `users_role_index` (`role`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------------
-- Table: password_reset_tokens
-- -------------------------------------------------------------
DROP TABLE IF EXISTS `password_reset_tokens`;
CREATE TABLE `password_reset_tokens` (
    `email`      VARCHAR(255) NOT NULL,
    `token`      VARCHAR(255) NOT NULL,
    `created_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------------
-- Table: sessions
-- -------------------------------------------------------------
DROP TABLE IF EXISTS `sessions`;
CREATE TABLE `sessions` (
    `id`            VARCHAR(255) NOT NULL,
    `user_id`       BIGINT UNSIGNED NULL DEFAULT NULL,
    `ip_address`    VARCHAR(45) NULL DEFAULT NULL,
    `user_agent`    TEXT NULL DEFAULT NULL,
    `payload`       LONGTEXT NOT NULL,
    `last_activity` INT NOT NULL,
    PRIMARY KEY (`id`),
    KEY `sessions_user_id_index` (`user_id`),
    KEY `sessions_last_activity_index` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------------
-- Table: personal_access_tokens  (Sanctum)
-- -------------------------------------------------------------
DROP TABLE IF EXISTS `personal_access_tokens`;
CREATE TABLE `personal_access_tokens` (
    `id`             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `tokenable_type` VARCHAR(255) NOT NULL,
    `tokenable_id`   BIGINT UNSIGNED NOT NULL,
    `name`           VARCHAR(255) NOT NULL,
    `token`          VARCHAR(64) NOT NULL,
    `abilities`      TEXT NULL DEFAULT NULL,
    `last_used_at`   TIMESTAMP NULL DEFAULT NULL,
    `expires_at`     TIMESTAMP NULL DEFAULT NULL,
    `created_at`     TIMESTAMP NULL DEFAULT NULL,
    `updated_at`     TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `personal_access_tokens_token_unique` (`token`),
    KEY `personal_access_tokens_tokenable_type_tokenable_id_index`
        (`tokenable_type`, `tokenable_id`),
    KEY `personal_access_tokens_expires_at_index` (`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------------
-- Table: products
-- -------------------------------------------------------------
DROP TABLE IF EXISTS `products`;
CREATE TABLE `products` (
    `id`          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name`        VARCHAR(255) NOT NULL,
    `description` TEXT NULL DEFAULT NULL,
    `price`       DECIMAL(15,2) NOT NULL,
    `status`      ENUM('active','inactive') NOT NULL DEFAULT 'active',
    `created_at`  TIMESTAMP NULL DEFAULT NULL,
    `updated_at`  TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `products_status_index` (`status`),
    KEY `products_name_index` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------------
-- Table: orders
-- -------------------------------------------------------------
DROP TABLE IF EXISTS `orders`;
CREATE TABLE `orders` (
    `id`             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `customer_name`  VARCHAR(255) NOT NULL,
    `customer_email` VARCHAR(255) NOT NULL,
    `status`         ENUM('pending','paid','cancelled') NOT NULL DEFAULT 'pending',
    `total_price`    DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `created_at`     TIMESTAMP NULL DEFAULT NULL,
    `updated_at`     TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `orders_status_index` (`status`),
    KEY `orders_customer_email_index` (`customer_email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------------
-- Table: order_items
--   - order_id   → CASCADE delete (order dihapus → item ikut hilang)
--   - product_id → RESTRICT delete (produk tidak bisa dihapus
--                   selama masih punya order historis)
-- -------------------------------------------------------------
DROP TABLE IF EXISTS `order_items`;
CREATE TABLE `order_items` (
    `id`         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `order_id`   BIGINT UNSIGNED NOT NULL,
    `product_id` BIGINT UNSIGNED NOT NULL,
    `qty`        INT UNSIGNED NOT NULL,
    `price`      DECIMAL(15,2) NOT NULL COMMENT 'snapshot harga saat order dibuat',
    `subtotal`   DECIMAL(15,2) NOT NULL COMMENT 'qty * price',
    `created_at` TIMESTAMP NULL DEFAULT NULL,
    `updated_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `order_items_order_id_foreign`   (`order_id`),
    KEY `order_items_product_id_foreign` (`product_id`),
    CONSTRAINT `order_items_order_id_foreign`
        FOREIGN KEY (`order_id`)   REFERENCES `orders`   (`id`) ON DELETE CASCADE,
    CONSTRAINT `order_items_product_id_foreign`
        FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------------
-- Table: migrations  (dipakai Laravel untuk track migration)
-- -------------------------------------------------------------
DROP TABLE IF EXISTS `migrations`;
CREATE TABLE `migrations` (
    `id`        INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `migration` VARCHAR(255) NOT NULL,
    `batch`     INT NOT NULL,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `migrations` (`migration`, `batch`) VALUES
('2024_01_01_000000_create_users_table',                  1),
('2024_01_01_000001_create_personal_access_tokens_table', 1),
('2024_01_01_000002_create_products_table',               1),
('2024_01_01_000003_create_orders_table',                 1),
('2024_01_01_000004_create_order_items_table',            1);

-- =============================================================
--  Seed data
--  Password bcrypt untuk plaintext "password":
--    $2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi
-- =============================================================
INSERT INTO `users` (`name`, `email`, `email_verified_at`, `password`, `role`, `created_at`, `updated_at`) VALUES
('Admin CarbonEthics', 'admin@carbonethics.com', NOW(),
 '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', NOW(), NOW()),
('User CarbonEthics',  'user@carbonethics.com',  NOW(),
 '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user',  NOW(), NOW());

INSERT INTO `products` (`name`, `description`, `price`, `status`, `created_at`, `updated_at`) VALUES
('Tumbler Bambu',          'Tumbler ramah lingkungan dari bambu',          75000.00,  'active',   NOW(), NOW()),
('Tote Bag Canvas',        'Tote bag organic cotton',                      45000.00,  'active',   NOW(), NOW()),
('Sedotan Stainless',      'Sedotan stainless steel + sikat',              25000.00,  'active',   NOW(), NOW()),
('Sabun Organik',          'Sabun mandi organik tanpa SLS',                30000.00,  'active',   NOW(), NOW()),
('Tas Belanja Lipat',      'Tas belanja lipat reusable',                   20000.00,  'active',   NOW(), NOW()),
('Lilin Aromaterapi',      'Lilin soy wax aromaterapi',                    55000.00,  'active',   NOW(), NOW()),
('Sikat Gigi Bambu',       'Sikat gigi gagang bambu biodegradable',        15000.00,  'active',   NOW(), NOW()),
('Botol Minum Kaca',       'Botol minum kaca borosilikat 500ml',           65000.00,  'active',   NOW(), NOW()),
('Produk Discontinued',    'Produk lama yang sudah tidak dijual',         100000.00,  'inactive', NOW(), NOW()),
('Sampel Promo',           'Sampel produk untuk promo internal',                0.00,  'inactive', NOW(), NOW());

SET FOREIGN_KEY_CHECKS = 1;
