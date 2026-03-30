-- ============================================================
--  HRMS Database Fix — Run this FIRST in phpMyAdmin
--  cPanel → phpMyAdmin → select your HRMS database → SQL tab → Go
-- ============================================================

-- FIX 1: notifications table (caused "Table hrms_db.notifications doesn't exist"
--         logged 30+ times in error_log from Jan–Feb 2026)
CREATE TABLE IF NOT EXISTS `notifications` (
    `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `title`      VARCHAR(255) NOT NULL,
    `message`    TEXT         NOT NULL,
    `is_active`  TINYINT(1)   NOT NULL DEFAULT 1,
    `created_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- FIX 2: announcements table (employee_dashboard.php queries this)
CREATE TABLE IF NOT EXISTS `announcements` (
    `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `title`         VARCHAR(255) NOT NULL,
    `message`       TEXT         NOT NULL,
    `audience_role` VARCHAR(50)  NOT NULL DEFAULT 'all',
    `start_date`    DATE         NULL,
    `end_date`      DATE         NULL,
    `created_at`    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- FIX 3: payslips table (employee_dashboard.php queries this)
CREATE TABLE IF NOT EXISTS `payslips` (
    `id`          INT UNSIGNED  NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `employee_id` INT UNSIGNED  NOT NULL,
    `month`       TINYINT       NOT NULL COMMENT '1=Jan...12=Dec',
    `year`        YEAR          NOT NULL,
    `net_pay`     DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `file_path`   VARCHAR(500)  NULL,
    `created_at`  DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_employee_id (`employee_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- FIX 4: Add mobile column to employees (used in register, profile, list pages)
ALTER TABLE `employees`
    ADD COLUMN IF NOT EXISTS `mobile` VARCHAR(20) NULL AFTER `eaddress`;

-- FIX 5: Add status column to employees (active/inactive toggle in employees_list.php)
ALTER TABLE `employees`
    ADD COLUMN IF NOT EXISTS `status` ENUM('active','inactive') NOT NULL DEFAULT 'active';

-- FIX 6: Add approved_by column to leave_requests (leave_approve.php uses this)
ALTER TABLE `leave_requests`
    ADD COLUMN IF NOT EXISTS `approved_by` INT UNSIGNED NULL AFTER `status`;

-- Verify: Run this after to confirm tables exist
-- SHOW TABLES;
