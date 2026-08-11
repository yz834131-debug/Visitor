-- ============================================================
-- Gated Community Visitor Management System
-- Database: gated_community
-- Import this into XAMPP phpMyAdmin
-- ============================================================

CREATE DATABASE IF NOT EXISTS `gated_community`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `gated_community`;

-- ------------------------------------------------------------
-- Table: users (admin, owner, guard)
-- ------------------------------------------------------------
CREATE TABLE `users` (
  `id`           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `name`         VARCHAR(100) NOT NULL,
  `email`        VARCHAR(150) NOT NULL UNIQUE,
  `phone`        VARCHAR(30)  DEFAULT NULL,
  `password`     VARCHAR(255) NOT NULL,
  `role`         ENUM('admin','owner','guard') NOT NULL DEFAULT 'owner',
  `house_number` VARCHAR(50)  DEFAULT NULL,
  `is_active`    TINYINT(1)   NOT NULL DEFAULT 1,
  `created_at`   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Default admin account  (password: Admin@1234)
INSERT INTO `users` (`name`, `email`, `phone`, `password`, `role`, `house_number`) VALUES
('System Admin', 'admin@gated.com', '0100000000',
 '$2y$12$oZ.1XZ9pGklTY0D3t4f.nOD4MuGOtnUkF1.ygK84/5BqvL4KjfFfm',
 'admin', NULL);

-- ------------------------------------------------------------
-- Table: visitors
-- ------------------------------------------------------------
CREATE TABLE `visitors` (
  `id`              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `owner_id`        INT UNSIGNED NOT NULL,
  `visitor_name`    VARCHAR(100) NOT NULL,
  `visitor_phone`   VARCHAR(30)  NOT NULL,
  `vehicle_plate`   VARCHAR(30)  DEFAULT NULL,
  `purpose`         VARCHAR(255) DEFAULT NULL,
  `visit_start`     DATETIME     NOT NULL,
  `visit_end`       DATETIME     NOT NULL,
  `qr_token`        VARCHAR(64)  NOT NULL UNIQUE,
  `qr_generated_at` DATETIME     DEFAULT NULL,
  `qr_expires_at`   DATETIME     DEFAULT NULL,
  `status`          ENUM('pending','checked_in','checked_out','expired') NOT NULL DEFAULT 'pending',
  `created_at`      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`owner_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- Table: visit_logs (check-in / check-out records)
-- ------------------------------------------------------------
CREATE TABLE `visit_logs` (
  `id`          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `visitor_id`  INT UNSIGNED NOT NULL,
  `guard_id`    INT UNSIGNED DEFAULT NULL,
  `action`      ENUM('check_in','check_out') NOT NULL,
  `scanned_at`  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `notes`       TEXT DEFAULT NULL,
  FOREIGN KEY (`visitor_id`) REFERENCES `visitors`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`guard_id`)   REFERENCES `users`(`id`)    ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- Table: owner_access_logs (owner personal QR gate access)
-- ------------------------------------------------------------
CREATE TABLE `owner_access_logs` (
  `id`         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `owner_id`   INT UNSIGNED NOT NULL,
  `guard_id`   INT UNSIGNED DEFAULT NULL,
  `action`     ENUM('entry','exit') NOT NULL,
  `scanned_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`owner_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`guard_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- Table: chat_messages
-- ------------------------------------------------------------
CREATE TABLE `chat_messages` (
  `id`          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `sender_id`   INT UNSIGNED NOT NULL,
  `receiver_id` INT UNSIGNED NOT NULL,
  `message`     TEXT NOT NULL,
  `is_read`     TINYINT(1) NOT NULL DEFAULT 0,
  `sent_at`     DATETIME   NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`sender_id`)   REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`receiver_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- Indexes for performance
-- ------------------------------------------------------------
CREATE INDEX idx_visitors_owner   ON `visitors`(`owner_id`);
CREATE INDEX idx_visitors_token   ON `visitors`(`qr_token`);
CREATE INDEX idx_visitors_status  ON `visitors`(`status`);
CREATE INDEX idx_visit_logs_visitor ON `visit_logs`(`visitor_id`);
CREATE INDEX idx_chat_receiver    ON `chat_messages`(`receiver_id`);
CREATE INDEX idx_chat_sender      ON `chat_messages`(`sender_id`);
