-- ============================================================
-- Product Document QR Portal – Database Schema
-- MySQL 5.7+ / MariaDB 10.3+
-- ============================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- -------------------------------------------------------
-- Admin users
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
  `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`          VARCHAR(120) NOT NULL,
  `email`         VARCHAR(180) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `role`          ENUM('admin','viewer') NOT NULL DEFAULT 'admin',
  `is_active`     TINYINT(1) NOT NULL DEFAULT 1,
  `last_login_at` DATETIME DEFAULT NULL,
  `created_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- -------------------------------------------------------
-- Clients
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS `clients` (
  `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`         VARCHAR(200) NOT NULL,
  `email`        VARCHAR(180) DEFAULT NULL,
  `phone`        VARCHAR(40)  DEFAULT NULL,
  `company`      VARCHAR(200) DEFAULT NULL,
  `address`      TEXT         DEFAULT NULL,
  `created_at`   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_clients_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- -------------------------------------------------------
-- Products
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS `products` (
  `id`                INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `public_id`         CHAR(12)     NOT NULL COMMENT 'URL-safe public identifier',
  `product_name`      VARCHAR(200) NOT NULL,
  `model`             VARCHAR(100) DEFAULT NULL,
  `serial_number`     VARCHAR(100) DEFAULT NULL,
  `batch_lot`         VARCHAR(100) DEFAULT NULL,
  `order_id`          VARCHAR(100) DEFAULT NULL,
  `delivery_location` VARCHAR(300) DEFAULT NULL,
  `delivery_date`     DATE         DEFAULT NULL,
  `client_id`         INT UNSIGNED NOT NULL,
  `created_by`        INT UNSIGNED NOT NULL,
  `is_active`         TINYINT(1)   NOT NULL DEFAULT 1,
  `notes`             TEXT         DEFAULT NULL,
  `created_at`        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_products_public_id` (`public_id`),
  UNIQUE KEY `uq_products_serial` (`serial_number`),
  KEY `idx_products_client` (`client_id`),
  KEY `idx_products_order` (`order_id`),
  CONSTRAINT `fk_products_client` FOREIGN KEY (`client_id`) REFERENCES `clients`(`id`),
  CONSTRAINT `fk_products_user`   FOREIGN KEY (`created_by`) REFERENCES `users`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- -------------------------------------------------------
-- Access tokens (QR tokens per product)
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS `access_tokens` (
  `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `product_id`   INT UNSIGNED NOT NULL,
  `token`        VARCHAR(128) NOT NULL,
  `password_hash`VARCHAR(255) DEFAULT NULL COMMENT 'optional per-product password',
  `is_active`    TINYINT(1)   NOT NULL DEFAULT 1,
  `expires_at`   DATETIME     DEFAULT NULL COMMENT 'NULL = never expires',
  `created_at`   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_access_tokens_token` (`token`),
  KEY `idx_access_tokens_product` (`product_id`),
  CONSTRAINT `fk_tokens_product` FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- -------------------------------------------------------
-- Documents
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS `documents` (
  `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `product_id`   INT UNSIGNED NOT NULL,
  `doc_type`     ENUM('Test Report','Compliance','Certificate','Manual','Warranty','MSDS','Other') NOT NULL DEFAULT 'Other',
  `original_name`VARCHAR(255) NOT NULL,
  `stored_name`  VARCHAR(255) NOT NULL COMMENT 'server-side filename (hashed)',
  `mime_type`    VARCHAR(100) NOT NULL,
  `file_size`    INT UNSIGNED NOT NULL DEFAULT 0,
  `is_active`    TINYINT(1)   NOT NULL DEFAULT 1,
  `uploaded_by`  INT UNSIGNED NOT NULL,
  `created_at`   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_documents_product` (`product_id`),
  CONSTRAINT `fk_documents_product`  FOREIGN KEY (`product_id`)  REFERENCES `products`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_documents_uploader` FOREIGN KEY (`uploaded_by`) REFERENCES `users`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- -------------------------------------------------------
-- OTP codes (one-time verification for client access)
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS `otp_codes` (
  `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `product_id`   INT UNSIGNED NOT NULL,
  `token_id`     INT UNSIGNED NOT NULL,
  `code`         VARCHAR(10)  NOT NULL,
  `ip_address`   VARCHAR(45)  DEFAULT NULL,
  `is_used`      TINYINT(1)   NOT NULL DEFAULT 0,
  `expires_at`   DATETIME     NOT NULL,
  `created_at`   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_otp_product` (`product_id`),
  CONSTRAINT `fk_otp_product` FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_otp_token`   FOREIGN KEY (`token_id`)   REFERENCES `access_tokens`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- -------------------------------------------------------
-- Audit / access logs
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS `audit_logs` (
  `id`           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `event_type`   ENUM('admin_login','admin_logout','admin_login_fail',
                      'product_created','product_updated','product_deactivated',
                      'document_uploaded','document_deleted',
                      'client_access','doc_download','zip_download',
                      'token_regenerated','otp_sent','otp_verified','otp_fail') NOT NULL,
  `user_id`      INT UNSIGNED DEFAULT NULL COMMENT 'admin user if applicable',
  `product_id`   INT UNSIGNED DEFAULT NULL,
  `document_id`  INT UNSIGNED DEFAULT NULL,
  `ip_address`   VARCHAR(45)  DEFAULT NULL,
  `user_agent`   VARCHAR(500) DEFAULT NULL,
  `detail`       TEXT         DEFAULT NULL,
  `created_at`   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_logs_event`   (`event_type`),
  KEY `idx_logs_product` (`product_id`),
  KEY `idx_logs_user`    (`user_id`),
  KEY `idx_logs_time`    (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

SET FOREIGN_KEY_CHECKS = 1;
