-- NewsNest Hub - Complete Database Schema (InnoDB, utf8mb4)
-- Unified schema matching Root Frontend, Admin Panel, Author Portal, and AJAX endpoints.

CREATE DATABASE IF NOT EXISTS `newsnest_hub` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `newsnest_hub`;

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

-- --------------------------------------------------------
-- Table: admin
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `admin` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('superadmin','admin','moderator') NOT NULL DEFAULT 'admin',
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `is_main_admin` tinyint(1) NOT NULL DEFAULT 0,
  `reset_token` varchar(255) DEFAULT NULL,
  `reset_token_expiry` datetime DEFAULT NULL,
  `reset_expires` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `admin` (`id`, `name`, `email`, `password`, `role`, `status`, `is_main_admin`, `created_at`) VALUES
(1, 'Admin', 'admin@newsnest.com', '$2y$10$.T9bdwlaHdLtQVyXkXeUb.lDzqwi0PyIHzLAWnFiFII8ceoDteh/K', 'superadmin', 'active', 1, '2025-10-22 06:13:46'),
(2, 'Amardip', 'admin@example.com', '$2y$10$2CfwlZpjh9Hea6au.LeUjuulUwh0K1hnvs.XTDa0iEZTDtpACvnue', 'admin', 'active', 0, '2025-10-22 09:35:15');

-- --------------------------------------------------------
-- Table: admin_logs
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `admin_logs` (
  `id` int NOT NULL AUTO_INCREMENT,
  `admin_id` int NOT NULL,
  `action` varchar(255) NOT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_admin_logs_admin` (`admin_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: admin_notifications
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `admin_notifications` (
  `id` int NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `type` varchar(50) DEFAULT 'info',
  `ref_id` int DEFAULT NULL,
  `ref_table` varchar(50) DEFAULT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: users
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','user','author') DEFAULT 'user',
  `profile_picture` varchar(255) DEFAULT 'default_avatar.jpg',
  `phone` varchar(20) DEFAULT NULL,
  `bio` text DEFAULT NULL,
  `email_verified` tinyint(1) DEFAULT 0,
  `last_login` datetime DEFAULT NULL,
  `profile_views` int DEFAULT 0,
  `reset_token` varchar(255) DEFAULT NULL,
  `reset_expires` datetime DEFAULT NULL,
  `otp_code` varchar(10) DEFAULT NULL,
  `otp_expire` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `users` (`id`, `name`, `email`, `password`, `role`, `profile_picture`, `phone`, `email_verified`, `last_login`, `profile_views`, `created_at`) VALUES
(2, 'Amardip', 'admin@example.com', '$2y$10$.T9bdwlaHdLtQVyXkXeUb.lDzqwi0PyIHzLAWnFiFII8ceoDteh/K', 'user', 'user_2_1761374305.jpg', '', 0, '2025-10-27 13:17:35', 0, '2025-10-22 10:02:10'),
(4, 'Amardip', 'kingamardip007@gmail.com', '$2y$10$FPURUa1ATyLgzLb.tEMseOB3BVtSgkSkCTv7zj7xuBIdMUnI5nY2O', 'admin', 'default_avatar.jpg', '', 0, '2025-10-25 09:41:28', 0, '2025-10-25 04:11:15'),
(5, 'mr', 'mr@01.com', '$2y$10$R7yxxDV1BFS/t39kVeWuLuZwCDyYY6H8W4HztWbgcVpes6zYZ4rSy', 'user', 'default_avatar.jpg', NULL, 0, '2025-10-27 20:36:23', 0, '2025-10-27 15:06:10');

-- --------------------------------------------------------
-- Table: authors
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `authors` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int DEFAULT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `author_bio` text DEFAULT NULL,
  `expertise` varchar(255) DEFAULT NULL,
  `portfolio` varchar(255) DEFAULT NULL,
  `linkedin` varchar(255) DEFAULT NULL,
  `twitter` varchar(255) DEFAULT NULL,
  `profile_picture` varchar(255) DEFAULT 'author_default.jpg',
  `author_status` enum('pending','approved','rejected','suspended') NOT NULL DEFAULT 'pending',
  `approved_at` datetime DEFAULT NULL,
  `approved_by` int DEFAULT NULL,
  `rejection_reason` text DEFAULT NULL,
  `total_articles` int NOT NULL DEFAULT 0,
  `rating` decimal(3,2) NOT NULL DEFAULT 0.00,
  `otp_code` varchar(10) DEFAULT NULL,
  `otp_expire` datetime DEFAULT NULL,
  `email_notifications` tinyint(1) NOT NULL DEFAULT 1,
  `comment_notifications` tinyint(1) NOT NULL DEFAULT 1,
  `article_approval_notifications` tinyint(1) NOT NULL DEFAULT 1,
  `weekly_digest` tinyint(1) NOT NULL DEFAULT 1,
  `promotional_emails` tinyint(1) NOT NULL DEFAULT 0,
  `profile_visibility` varchar(20) NOT NULL DEFAULT 'public',
  `show_email` tinyint(1) NOT NULL DEFAULT 0,
  `show_phone` tinyint(1) NOT NULL DEFAULT 0,
  `show_articles_count` tinyint(1) NOT NULL DEFAULT 1,
  `show_last_seen` tinyint(1) NOT NULL DEFAULT 1,
  `session_timeout` int NOT NULL DEFAULT 30,
  `login_attempts` int NOT NULL DEFAULT 5,
  `two_factor_auth` tinyint(1) NOT NULL DEFAULT 0,
  `deactivated_at` datetime DEFAULT NULL,
  `password_changed_at` datetime DEFAULT NULL,
  `last_login` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`),
  KEY `idx_authors_user` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: categories
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `categories` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(50) NOT NULL,
  `slug` varchar(60) DEFAULT NULL,
  `description` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `categories` (`name`, `slug`, `description`) VALUES
('World', 'world', 'Global headlines and international affairs'),
('Business', 'business', 'Markets, economy, and enterprise'),
('Technology', 'technology', 'Software, AI, gadgets, and innovation'),
('Health', 'health', 'Medicine, wellness, and public health'),
('Sports', 'sports', 'Cricket, football, athletics, and more'),
('Entertainment', 'entertainment', 'Cinema, music, and culture'),
('Science', 'science', 'Space, research, and discoveries'),
('Environment', 'environment', 'Climate, nature, and sustainability'),
('Politics', 'politics', 'Governance, elections, and public policy');

-- --------------------------------------------------------
-- Table: news
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `news` (
  `id` int NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `short_desc` text DEFAULT NULL,
  `summary` text DEFAULT NULL,
  `content` text NOT NULL,
  `category` varchar(50) NOT NULL,
  `tags` varchar(255) DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `image_url` varchar(255) DEFAULT NULL,
  `author` varchar(100) DEFAULT NULL,
  `author_id` int DEFAULT NULL,
  `status` enum('published','pending','draft','rejected') NOT NULL DEFAULT 'published',
  `featured` tinyint(1) NOT NULL DEFAULT 0,
  `breaking` tinyint(1) NOT NULL DEFAULT 0,
  `view_count` int NOT NULL DEFAULT 0,
  `rating` decimal(3,2) NOT NULL DEFAULT 0.00,
  `approved_by` int DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `rejected_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_news_category` (`category`),
  KEY `idx_news_status` (`status`),
  KEY `idx_news_author` (`author_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `news` (`id`, `title`, `content`, `category`, `image`, `status`, `created_at`) VALUES
(4, 'Bihar Assembly election LIVE: Top INDIA bloc leaders missing from poster at press conference', 'Full briefing and political developments from Patna ahead of the upcoming assembly polls.', 'World', 'uploads/news/1.jpg', 'published', '2025-10-23 06:04:27'),
(5, 'Community Social Initiative Honors 51 Families Across Region', 'Local civic leaders highlighted community welfare programs and outreach milestones at the annual ceremony.', 'Business', 'uploads/news/1.jpg', 'published', '2025-10-23 06:12:55'),
(21, 'Monsoon Shifts Bring Early Rain Across Coastal Districts', 'Meteorologists report unseasonal coastal showers driven by shifting Bay of Bengal pressure patterns.', 'Technology', 'uploads/news/68ff2341edb93.png', 'published', '2025-10-27 07:46:09'),
(22, 'Regional Cultural Festival Draws Record Weekend Attendance', 'Artists, musicians, and food stalls welcomed thousands of visitors at the weekend cultural showcase.', 'Entertainment', 'uploads/news/68ff2514e6981.jpg', 'published', '2025-10-27 07:53:56');

-- --------------------------------------------------------
-- Table: comments
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `comments` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `news_id` int NOT NULL,
  `comment` text NOT NULL,
  `status` enum('approved','pending','rejected') NOT NULL DEFAULT 'approved',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_comments_user` (`user_id`),
  KEY `idx_comments_news` (`news_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: bookmarks
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `bookmarks` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `news_id` int NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_user_news_bookmark` (`user_id`, `news_id`),
  KEY `idx_bookmarks_news` (`news_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: views
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `views` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int DEFAULT NULL,
  `news_id` int NOT NULL,
  `viewed_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_views_news` (`news_id`),
  KEY `idx_views_user` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: reading_history
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `reading_history` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `news_id` int NOT NULL,
  `read_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_user_news_history` (`user_id`, `news_id`),
  KEY `idx_history_read_at` (`read_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: login_history
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `login_history` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` varchar(255) DEFAULT NULL,
  `location` varchar(100) DEFAULT 'Unknown',
  `status` enum('success','failed') NOT NULL DEFAULT 'success',
  `login_time` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `logout_time` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_login_history_user` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: notifications
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `notifications` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `news_id` int DEFAULT NULL,
  `title` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `type` varchar(50) DEFAULT 'news',
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_notifications_user` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: author_notifications
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `author_notifications` (
  `id` int NOT NULL AUTO_INCREMENT,
  `author_id` int NOT NULL,
  `title` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_author_notifications_author` (`author_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: author_sessions
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `author_sessions` (
  `id` int NOT NULL AUTO_INCREMENT,
  `author_id` int NOT NULL,
  `session_id` varchar(128) NOT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` varchar(255) DEFAULT NULL,
  `last_active` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_author_sessions_author` (`author_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: data_exports
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `data_exports` (
  `id` int NOT NULL AUTO_INCREMENT,
  `author_id` int NOT NULL,
  `export_type` varchar(50) NOT NULL,
  `status` varchar(30) NOT NULL DEFAULT 'pending',
  `requested_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_data_exports_author` (`author_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: article_ratings
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `article_ratings` (
  `id` int NOT NULL AUTO_INCREMENT,
  `news_id` int NOT NULL,
  `user_id` int NOT NULL,
  `rating` tinyint NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_news_user_rating` (`news_id`, `user_id`),
  KEY `idx_rating_news` (`news_id`),
  KEY `idx_rating_user` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: contact_messages
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `contact_messages` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(120) NOT NULL,
  `email` varchar(150) NOT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `subject` varchar(200) NOT NULL,
  `category` varchar(60) DEFAULT 'general',
  `message` text NOT NULL,
  `source` varchar(30) DEFAULT 'public',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: activity
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `activity` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int DEFAULT NULL,
  `activity_text` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_activity_user` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: login_attempts
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `login_attempts` (
  `id` int NOT NULL AUTO_INCREMENT,
  `portal` enum('user','author','admin') NOT NULL DEFAULT 'user',
  `identifier` varchar(191) NOT NULL,
  `ip_address` varchar(45) NOT NULL,
  `attempted_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_portal_ip_time` (`portal`, `ip_address`, `attempted_at`),
  KEY `idx_portal_ident_time` (`portal`, `identifier`, `attempted_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: author_sessions
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `author_sessions` (
  `id` int NOT NULL AUTO_INCREMENT,
  `author_id` int NOT NULL,
  `session_id` varchar(128) NOT NULL,
  `ip_address` varchar(45) NOT NULL,
  `user_agent` varchar(255) DEFAULT NULL,
  `last_active` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_author_session` (`author_id`, `session_id`),
  KEY `idx_author_active` (`author_id`, `last_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

COMMIT;
