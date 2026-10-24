-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1:3306
-- Generation Time: Oct 28, 2025 at 03:34 AM
-- Server version: 9.1.0
-- PHP Version: 8.3.14

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `newsnest_hub`
--

-- --------------------------------------------------------

--
-- Table structure for table `activity`
--

DROP TABLE IF EXISTS `activity`;
CREATE TABLE IF NOT EXISTS `activity` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int DEFAULT NULL,
  `activity_text` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `admin`
--

DROP TABLE IF EXISTS `admin`;
CREATE TABLE IF NOT EXISTS `admin` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `reset_token` varchar(255) DEFAULT NULL,
  `reset_token_expiry` datetime DEFAULT NULL,
  `reset_expires` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=MyISAM AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `admin`
--

INSERT INTO `admin` (`id`, `name`, `email`, `password`, `created_at`, `reset_token`, `reset_token_expiry`, `reset_expires`) VALUES
(1, 'Admin', 'admin@newsnest.com', '$2y$10$.T9bdwlaHdLtQVyXkXeUb.lDzqwi0PyIHzLAWnFiFII8ceoDteh/K', '2025-10-22 06:13:46', 'e538ab2babc7eae5c291cd4921e438383156e628ec7c2fc046814fb83ae8f364', NULL, '2025-10-25 06:38:02'),
(2, 'amardip', 'admin@example.com', '$2y$10$2CfwlZpjh9Hea6au.LeUjuulUwh0K1hnvs.XTDa0iEZTDtpACvnue', '2025-10-22 09:35:15', 'e937359ff9055c0aabfecf932d308d600a7058b06f8f383df856d489115f8373', NULL, '2025-10-24 07:55:46');

-- --------------------------------------------------------

--
-- Table structure for table `bookmarks`
--

DROP TABLE IF EXISTS `bookmarks`;
CREATE TABLE IF NOT EXISTS `bookmarks` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `news_id` int NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `news_id` (`news_id`)
) ENGINE=MyISAM AUTO_INCREMENT=20 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `bookmarks`
--

INSERT INTO `bookmarks` (`id`, `user_id`, `news_id`, `created_at`) VALUES
(16, 2, 18, '2025-10-23 15:14:07'),
(18, 2, 19, '2025-10-27 07:23:55'),
(19, 5, 22, '2025-10-27 15:06:35');

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

DROP TABLE IF EXISTS `categories`;
CREATE TABLE IF NOT EXISTS `categories` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(50) NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `comments`
--

DROP TABLE IF EXISTS `comments`;
CREATE TABLE IF NOT EXISTS `comments` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `news_id` int NOT NULL,
  `comment` text NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `news_id` (`news_id`)
) ENGINE=MyISAM AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `comments`
--

INSERT INTO `comments` (`id`, `user_id`, `news_id`, `comment`, `created_at`) VALUES
(1, 2, 3, 'ds', '2025-10-22 13:14:08'),
(2, 2, 3, 'ds', '2025-10-22 13:14:13'),
(3, 2, 3, 'grd', '2025-10-22 15:45:19'),
(4, 2, 3, 'xvcf', '2025-10-22 16:20:34'),
(5, 2, 3, 'hthd', '2025-10-23 04:57:34'),
(6, 2, 18, 'sdfghjk', '2025-10-23 15:15:44'),
(7, 2, 19, 'rctvgyhnjk', '2025-10-24 15:18:06'),
(8, 2, 19, 'rertyuh', '2025-10-24 15:18:15'),
(10, 2, 18, 'wertyu', '2025-10-25 06:37:32'),
(11, 2, 19, 'wertyui', '2025-10-27 07:24:06'),
(12, 2, 6, 'hjkgtf', '2025-10-27 07:28:14'),
(13, 2, 6, '7tiuoy', '2025-10-27 07:32:12');

-- --------------------------------------------------------

--
-- Table structure for table `news`
--

DROP TABLE IF EXISTS `news`;
CREATE TABLE IF NOT EXISTS `news` (
  `id` int NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `content` text NOT NULL,
  `category` varchar(50) NOT NULL,
  `image` varchar(255) DEFAULT NULL,
  `image_url` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM AUTO_INCREMENT=23 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `news`
--

INSERT INTO `news` (`id`, `title`, `content`, `category`, `image`, `image_url`, `created_at`, `updated_at`) VALUES
(4, 'Bihar Assembly election LIVE: Top INDIA bloc leaders missing from poster at Mahagathbandhan press conference, sparks row', '“The INDIA alliance in Bihar is fully united and is contesting the elections with strength. Tomorrow (October 23 [today]), the full situation will be clarified in the Mahagathbandhan’s press conference,” Mr. Gehlot said.\r\n\r\nEarlier, Congress rushed Mr Gehlot to Bihar. A lack of public announcement endorsing the Leader of the Opposition in the Bihar Assembly and senior RJD leader Tejashwi Yadav as the Chief Ministerial face has worsened the situation. \r\n\r\nAlso Read | Internal rift in grand alliance in Bihar, says BJP\r\n\r\nNotably, while there are five seats where candidates of both RJD and Congress are in the fray, in three others, the grand old party is pitted against a smaller alliance partner, the CPI.', 'Home', '/new/uploads/news/1.jpg', NULL, '2025-10-23 06:04:27', '2025-10-23 14:37:44'),
(5, 'Nilesh Jikadra, a social worker, explained that while many s ..  Read more at: http://timesofindia.indiatimes.com/articleshow/124720422.cms?utm_source=contentofinterest&utm_medium=text&utm_campaign=cppst', 'area. In this inspiring ceremony, 51 daughters-in-law who li ..\r\n\r\nRead more at:\r\nhttp://timesofindia.indiatimes.com/articleshow/124720422.cms?utm_source=contentofinterest&utm_medium=text&utm_campaign=cppst', 'Business', '/new/uploads/news/1.jpg', NULL, '2025-10-23 06:12:55', '2025-10-23 14:47:41'),
(6, 'kykguy', 'iuuyu', 'Home', '/new/uploads/news/1.jpg', NULL, '2025-10-23 06:20:25', '2025-10-23 14:47:41'),
(7, 'Nilesh Jikadra, a social worker, explained that while many s .. Read more at: http://timesofindia.indiatimes.com/articleshow/124720422.cms?utm_source=contentofinterest&utm_medium=text&utm_campaign=cppst', 'Nilesh Jikadra, a social worker, explained that while many s .. Read more at: http://timesofindia.indiatimes.com/articleshow/124720422.cms?utm_source=contentofinterest&utm_medium=text&utm_campaign=cppst', 'Business', '/new/uploads/news/1.jpg', NULL, '2025-10-23 14:41:38', '2025-10-23 14:47:41'),
(18, 'zxdfcghbjnhgfhzxfcghgjhb', 'zwewredtfgyuhuwertyuiopasdfhjklzxcvbnm,asghjkl', 'Home', '/new/uploads/news/68fa460c92533.jpg', NULL, '2025-10-23 15:11:46', '2025-10-23 15:13:16'),
(22, 'ek bihari jiski sab ne mari', 'ek jo  saBse bada bhondu tha \r\njo amardip ka dost he', 'Entertainment', '/new/uploads/news/68ff2514e6981.jpg', NULL, '2025-10-27 07:53:56', '2025-10-27 07:53:56'),
(21, 'bin mosam barsad', ';hro0-ifsdguhQ3 jopgibiwhar 08]y 9rho;l;\r\neg8df98erurf0ggtwrfgocvj8rbhefdugyeh3h 2jfg yie3k\r\n\'wkuiweyf 8ebejrfi dj03hrr9 ur9n849o5tihhturhj niott i32\r\n3ty82YEF90TR4NIT VYI RJGN8J RKLPOHWUJEK-TKT;RY\r\n]ERT4IO3TIHRIGNU8RUIH90UHJIU YTGMYYOIHTPGOJG\r\nO4U34T0-TOO5HJTIOGTIK KLBUHIOR8TTTUFIMHT99.', 'Technology', '/new/uploads/news/68ff2341edb93.png', NULL, '2025-10-27 07:46:09', '2025-10-27 07:46:09');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
CREATE TABLE IF NOT EXISTS `users` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','user') DEFAULT 'user',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `reset_token` varchar(255) DEFAULT NULL,
  `reset_expires` datetime DEFAULT NULL,
  `profile_picture` varchar(255) DEFAULT 'default_avatar.jpg',
  `phone` varchar(20) DEFAULT NULL,
  `email_verified` tinyint(1) DEFAULT '0',
  `last_login` datetime DEFAULT NULL,
  `profile_views` int DEFAULT '0',
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=MyISAM AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `password`, `role`, `created_at`, `reset_token`, `reset_expires`, `profile_picture`, `phone`, `email_verified`, `last_login`, `profile_views`, `updated_at`) VALUES
(2, 'amardip', 'admin@example.com', '$2y$10$.T9bdwlaHdLtQVyXkXeUb.lDzqwi0PyIHzLAWnFiFII8ceoDteh/K', 'user', '2025-10-22 10:02:10', 'cc5253ef283226b775ecacbf16c908c233b2e622c5b718446ffcea21b52dd7fb', '2025-10-24 08:16:28', 'user_2_1761374305.jpg', '', 0, '2025-10-27 13:17:35', 0, '2025-10-27 07:47:35'),
(4, 'Amardip', 'kingamardip007@gmail.com', '$2y$10$FPURUa1ATyLgzLb.tEMseOB3BVtSgkSkCTv7zj7xuBIdMUnI5nY2O', 'admin', '2025-10-25 04:11:15', NULL, NULL, 'default_avatar.jpg', '', 0, '2025-10-25 09:41:28', 0, '2025-10-27 16:24:06'),
(5, 'mr', 'mr@01.com', '$2y$10$R7yxxDV1BFS/t39kVeWuLuZwCDyYY6H8W4HztWbgcVpes6zYZ4rSy', 'user', '2025-10-27 15:06:10', NULL, NULL, 'default_avatar.jpg', NULL, 0, '2025-10-27 20:36:23', 0, '2025-10-27 15:06:23');
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
