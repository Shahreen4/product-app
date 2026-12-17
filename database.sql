-- ============================================================
-- Product Management Web Application Database Schema
-- Database: product_db
-- ============================================================

CREATE DATABASE IF NOT EXISTS `product_db`
  DEFAULT CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `product_db`;

-- ------------------------------------------------------------
-- Table structure for `admin`
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `admin`;
CREATE TABLE `admin` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(100) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_admin_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Hardcoded admin account (username: admin, password: password123)
INSERT INTO `admin` (`username`, `password`) VALUES
('admin', 'password123');

-- ------------------------------------------------------------
-- Table structure for `products`
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `products`;
CREATE TABLE `products` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(150) NOT NULL,
  `price` DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
  `description` TEXT NOT NULL,
  `image_url` VARCHAR(500) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Sample products
INSERT INTO `products` (`name`, `price`, `description`, `image_url`) VALUES
(
  'Studio Wireless Headphones',
  149.99,
  'Active noise-canceling over-ear headphones with 40-hour battery life, plush memory foam cushions, and crystal-clear call quality.',
  'https://placehold.co/600x400/E8F0FE/1A73E8?text=Wireless+Headphones'
),
(
  'Mechanical Tactile Keyboard',
  119.00,
  'Compact 75% aluminum mechanical keyboard featuring hot-swappable tactile switches, PBT keycaps, and subtle white backlighting.',
  'https://placehold.co/600x400/E6F4EA/137333?text=Mechanical+Keyboard'
),
(
  'Minimalist Desk Lamp',
  64.50,
  'Adjustable anodized aluminum LED desk lamp with stepless dimming, warm-to-cool color presets, and integrated USB-C charging port.',
  'https://placehold.co/600x400/FEF7E0/B06000?text=Minimalist+Lamp'
),
(
  '4K USB-C Hub Adapter',
  49.95,
  'Ultra-slim 7-in-1 aluminum hub with 4K HDMI output, 100W Power Delivery passthrough, Gigabit Ethernet, and dual SD card readers.',
  'https://placehold.co/600x400/FCE8E6/C5221F?text=USB-C+Hub+Adapter'
);
