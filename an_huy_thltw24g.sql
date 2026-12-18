-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1:3306
-- Generation Time: Dec 18, 2026 at 04:12 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `an_huy_thltw24g`
--

-- --------------------------------------------------------

--
-- Table structure for table `banners`
--

CREATE TABLE `banners` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `title` varchar(200) NOT NULL,
  `image` varchar(255) NOT NULL,
  `link` varchar(255) DEFAULT NULL,
  `position` int(11) NOT NULL DEFAULT 0,
  `starts_at` datetime DEFAULT NULL,
  `ends_at` datetime DEFAULT NULL,
  `status` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `banners`
--

INSERT INTO `banners` (`id`, `title`, `image`, `link`, `position`, `starts_at`, `ends_at`, `status`, `created_at`, `updated_at`) VALUES
(1, 'Khai trương - Giảm 10% toàn menu', 'banners/khai-truong.png', '/san-pham', 1, '2026-12-01 00:00:00', '2026-12-31 23:59:59', 1, '2026-12-01 11:10:00', '2026-12-01 11:10:00'),
(2, 'Trà sữa trân châu mới nấu mỗi ngày', 'banners/tra-sua-tran-chau.png', '/danh-muc/tra-sua', 2, '2026-12-01 00:00:00', NULL, 1, '2026-12-01 11:10:00', '2026-12-01 11:10:00'),
(3, 'Cà phê sáng - Tỉnh táo cả ngày', 'banners/ca-phe-sang.png', '/danh-muc/ca-phe-truyen-thong', 3, '2026-12-01 00:00:00', NULL, 1, '2026-12-01 11:10:00', '2026-12-01 11:10:00'),
(4, 'Giáng sinh ấm áp cùng Matcha Latte', 'banners/giang-sinh.png', '/san-pham/matcha-latte-da', 4, '2026-12-15 00:00:00', '2026-12-26 23:59:59', 0, '2026-12-01 11:10:00', '2026-12-01 11:10:00');

-- --------------------------------------------------------

--
-- Table structure for table `brands`
--

CREATE TABLE `brands` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(150) NOT NULL,
  `slug` varchar(180) NOT NULL,
  `description` text DEFAULT NULL,
  `logo` varchar(255) DEFAULT NULL,
  `status` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `brands`
--

INSERT INTO `brands` (`id`, `name`, `slug`, `description`, `logo`, `status`, `created_at`, `updated_at`) VALUES
(1, 'Ngô Gia Tea', 'ngo-gia-tea', 'Thương hiệu hồng trà, trà trái cây và trà sữa phong cách Đài Loan giá bình dân', 'brands/ngo-gia-tea.png', 1, '2026-12-01 11:07:37', '2026-12-01 11:07:37'),
(2, 'Phố Cà Phê', 'pho-ca-phe', 'Cà phê rang xay đậm đà, cà phê sữa đá và bạc xỉu truyền thống', 'brands/pho-ca-phe.png', 1, '2026-12-01 11:07:37', '2026-12-01 11:07:37'),
(3, 'Mộc Trà Quán', 'moc-tra-quan', 'Các dòng trà thảo mộc, trà đào cam sả và trà chanh thanh mát', 'brands/moc-tra-quan.png', 1, '2026-12-01 11:07:37', '2026-12-01 11:07:37'),
(4, 'Kopi House', 'kopi-house', 'Cà phê máy hiện đại, latte, americano và cold brew mát lạnh', 'brands/kopi-house.png', 1, '2026-12-01 11:07:37', '2026-12-01 11:07:37'),
(5, 'Sữa & Trân Châu', 'sua-va-tran-chau', 'Chuyên các món trà sữa béo ngậy, sữa tươi trân châu đường đen', 'brands/sua-va-tran-chau.png', 1, '2026-12-01 11:07:37', '2026-12-01 11:07:37');

-- --------------------------------------------------------

--
-- Table structure for table `cache`
--

CREATE TABLE `cache` (
  `key` varchar(255) NOT NULL,
  `value` mediumtext NOT NULL,
  `expiration` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `cache`
--

INSERT INTO `cache` (`key`, `value`, `expiration`) VALUES
('laravel-cache-5c785c036466adea360111aa28563bfd556b5fba', 'i:1;', 1796832547),
('laravel-cache-5c785c036466adea360111aa28563bfd556b5fba:timer', 'i:1796832547;', 1796832547);

-- --------------------------------------------------------

--
-- Table structure for table `cache_locks`
--

CREATE TABLE `cache_locks` (
  `key` varchar(255) NOT NULL,
  `owner` varchar(255) NOT NULL,
  `expiration` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `carts`
--

CREATE TABLE `carts` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `member_id` bigint(20) UNSIGNED DEFAULT NULL,
  `guest_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `carts`
--

INSERT INTO `carts` (`id`, `member_id`, `guest_token`, `created_at`, `updated_at`) VALUES
(1, 3, NULL, '2026-12-01 12:00:00', '2026-12-01 12:00:00'),
(2, NULL, 'guest-7f3a9c2e5b1d4a68b0c1e2f3a4b5c6d7', '2026-12-01 12:30:00', '2026-12-01 12:30:00'),
(3, 4, NULL, '2026-12-01 13:00:00', '2026-12-01 13:00:00'),
(4, 6, NULL, '2026-12-09 09:07:58', '2026-12-09 09:08:41');

-- --------------------------------------------------------

--
-- Table structure for table `cart_items`
--

CREATE TABLE `cart_items` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `cart_id` bigint(20) UNSIGNED NOT NULL,
  `product_id` bigint(20) UNSIGNED NOT NULL,
  `quantity` int(10) UNSIGNED NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `cart_items`
--

INSERT INTO `cart_items` (`id`, `cart_id`, `product_id`, `quantity`, `created_at`, `updated_at`) VALUES
(1, 1, 3, 1, '2026-12-01 12:00:00', '2026-12-01 12:00:00'),
(2, 1, 13, 2, '2026-12-01 12:01:00', '2026-12-01 12:01:00'),
(3, 2, 7, 2, '2026-12-01 12:30:00', '2026-12-01 12:30:00'),
(4, 2, 19, 1, '2026-12-01 12:31:00', '2026-12-01 12:31:00'),
(5, 3, 20, 1, '2026-12-01 13:00:00', '2026-12-01 13:00:00'),
(7, 4, 13, 5, '2026-12-09 16:08:41', '2026-12-09 16:08:41');

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `parent_id` bigint(20) UNSIGNED DEFAULT NULL,
  `name` varchar(150) NOT NULL,
  `slug` varchar(180) NOT NULL,
  `description` text DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `status` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`id`, `parent_id`, `name`, `slug`, `description`, `image`, `status`, `created_at`, `updated_at`) VALUES
(1, NULL, 'Hồng Trà & Trà Trái Cây', 'hong-tra-tra-trai-cay', 'Hồng trà bí đao, hồng trà chanh, trà đào và trà vải giải nhiệt', 'categories/hong-tra.png', 1, '2026-12-01 11:07:58', '2026-12-01 11:07:58'),
(2, NULL, 'Trà Sữa', 'tra-sua', 'Trà sữa truyền thống, trà sữa trân châu và trà sữa ô long', 'categories/tra-sua.png', 1, '2026-12-01 11:07:58', '2026-12-01 11:07:58'),
(3, NULL, 'Cà Phê Truyền Thống', 'ca-phe-truyen-thong', 'Cà phê đen, cà phê sữa đá, bạc xỉu và cà phê muối', 'categories/ca-phe-truyen-thong.png', 1, '2026-12-01 11:07:58', '2026-12-01 11:07:58'),
(4, NULL, 'Cà Phê Máy & Hiện Đại', 'ca-phe-may-hien-dai', 'Americano, latte, cappuccino và cold brew', 'categories/ca-phe-may.png', 1, '2026-12-01 11:07:58', '2026-12-01 11:07:58'),
(5, NULL, 'Sữa Tươi & Đá Xay', 'sua-tuoi-da-xay', 'Sữa tươi trân châu đường đen, matcha latte và cacao đá xay', 'categories/sua-tuoi-da-xay.png', 1, '2026-12-01 11:07:58', '2026-12-01 11:07:58');

-- --------------------------------------------------------

--
-- Table structure for table `contacts`
--

CREATE TABLE `contacts` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `member_id` bigint(20) UNSIGNED DEFAULT NULL,
  `full_name` varchar(150) NOT NULL,
  `email` varchar(150) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `subject` varchar(255) DEFAULT NULL,
  `message` text NOT NULL,
  `status` enum('new','processing','resolved') NOT NULL DEFAULT 'new',
  `admin_reply` text DEFAULT NULL,
  `replied_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `contacts`
--

INSERT INTO `contacts` (`id`, `member_id`, `full_name`, `email`, `phone`, `subject`, `message`, `status`, `admin_reply`, `replied_at`, `created_at`, `updated_at`) VALUES
(1, 3, 'Nguyễn Văn An', 'an.nguyen@gmail.com', '0912345678', 'Hỏi về thời gian giao hàng', 'Cho mình hỏi đơn hàng đặt lúc 10h thì khoảng bao lâu sẽ được giao tới quận 1 ạ?', 'resolved', 'Chào bạn, đơn hàng nội thành thường được giao trong 30-45 phút. Cảm ơn bạn đã quan tâm!', '2026-11-26 09:30:00', '2026-11-26 08:15:00', '2026-11-26 09:30:00'),
(2, NULL, 'Phạm Thu Hà', 'thuha.pham@gmail.com', '0987654321', 'Góp ý về món Cà Phê Muối', 'Mình thấy lớp kem muối hơi mặn, shop có thể giảm bớt được không?', 'processing', NULL, NULL, '2026-11-29 14:20:00', '2026-11-29 14:20:00'),
(3, 4, 'Trần Minh Khoa', 'khoa.tran@gmail.com', '0933222111', 'Đặt số lượng lớn cho văn phòng', 'Công ty mình cần đặt khoảng 30 ly trà sữa cho buổi họp, shop có ưu đãi không ạ?', 'new', NULL, NULL, '2026-12-01 10:05:00', '2026-12-01 10:05:00');

-- --------------------------------------------------------

--
-- Table structure for table `failed_jobs`
--

CREATE TABLE `failed_jobs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `uuid` varchar(255) NOT NULL,
  `connection` text NOT NULL,
  `queue` text NOT NULL,
  `payload` longtext NOT NULL,
  `exception` longtext NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `inventory_transactions`
--

CREATE TABLE `inventory_transactions` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `product_id` bigint(20) UNSIGNED NOT NULL,
  `member_id` bigint(20) UNSIGNED DEFAULT NULL,
  `transaction_type` enum('receipt','issue','order','order_cancel','adjustment') NOT NULL,
  `reference_type` varchar(50) DEFAULT NULL,
  `reference_id` bigint(20) UNSIGNED DEFAULT NULL,
  `quantity_change` int(11) NOT NULL,
  `quantity_before` int(10) UNSIGNED NOT NULL,
  `quantity_after` int(10) UNSIGNED NOT NULL,
  `note` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `inventory_transactions`
--

INSERT INTO `inventory_transactions` (`id`, `product_id`, `member_id`, `transaction_type`, `reference_type`, `reference_id`, `quantity_change`, `quantity_before`, `quantity_after`, `note`, `created_at`) VALUES
(1, 1, 2, 'receipt', 'stock_receipts', 1, 50, 70, 120, 'Nhập hàng đợt 1', '2026-11-20 09:00:00'),
(2, 2, 2, 'receipt', 'stock_receipts', 1, 50, 50, 100, 'Nhập hàng đợt 1', '2026-11-20 09:00:00'),
(3, 3, 3, 'order', 'orders', 1, -2, 92, 90, 'Trừ kho đơn ORD-20261125-0001', '2026-11-25 10:15:00'),
(4, 7, 3, 'order', 'orders', 1, -1, 131, 130, 'Trừ kho đơn ORD-20261125-0001', '2026-11-25 10:15:00'),
(5, 11, 4, 'order', 'orders', 2, -2, 162, 160, 'Trừ kho đơn ORD-20261128-0002', '2026-11-28 15:40:00'),
(6, 4, 2, 'issue', 'stock_issues', 1, -3, 88, 85, 'Xuất hủy hàng hết hạn', '2026-11-29 16:00:00'),
(7, 12, 2, 'issue', 'stock_issues', 1, -2, 112, 110, 'Xuất hủy hàng hết hạn', '2026-11-29 16:00:00'),
(8, 20, 1, 'adjustment', NULL, NULL, 2, 88, 90, 'Điều chỉnh sau kiểm kê cuối tháng', '2026-11-30 21:00:00');

-- --------------------------------------------------------

--
-- Table structure for table `jobs`
--

CREATE TABLE `jobs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `queue` varchar(255) NOT NULL,
  `payload` longtext NOT NULL,
  `attempts` tinyint(3) UNSIGNED NOT NULL,
  `reserved_at` int(10) UNSIGNED DEFAULT NULL,
  `available_at` int(10) UNSIGNED NOT NULL,
  `created_at` int(10) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `job_batches`
--

CREATE TABLE `job_batches` (
  `id` varchar(255) NOT NULL,
  `name` varchar(255) NOT NULL,
  `total_jobs` int(11) NOT NULL,
  `pending_jobs` int(11) NOT NULL,
  `failed_jobs` int(11) NOT NULL,
  `failed_job_ids` longtext NOT NULL,
  `options` mediumtext DEFAULT NULL,
  `cancelled_at` int(11) DEFAULT NULL,
  `created_at` int(11) NOT NULL,
  `finished_at` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `members`
--

CREATE TABLE `members` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `role_id` bigint(20) UNSIGNED NOT NULL,
  `full_name` varchar(150) NOT NULL,
  `email` varchar(150) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `address` text DEFAULT NULL,
  `status` tinyint(1) NOT NULL DEFAULT 1,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `remember_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `reset_token` varchar(255) DEFAULT NULL,
  `reset_expires` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `members`
--

INSERT INTO `members` (`id`, `role_id`, `full_name`, `email`, `phone`, `password`, `address`, `status`, `email_verified_at`, `remember_token`, `created_at`, `updated_at`, `reset_token`, `reset_expires`) VALUES
(1, 1, 'Quản Trị Viên', 'admin@tradaquan.vn', '0900000001', '$2y$12$o5Il0NkwvBUwT/8vjx.tx.xaDQotH7K5T3eBNxTDx.2/spLzY/3y6', '12 Nguyễn Huệ, Quận 1, TP.HCM', 1, '2026-11-17 11:45:00', NULL, '2026-11-17 11:45:00', '2026-11-17 11:45:00', NULL, NULL),
(2, 2, 'Lê Thị Mai', 'mai.le@tradaquan.vn', '0900000002', '$2y$12$o5Il0NkwvBUwT/8vjx.tx.xaDQotH7K5T3eBNxTDx.2/spLzY/3y6', '45 Lê Lợi, Quận 1, TP.HCM', 1, '2026-11-17 11:46:00', NULL, '2026-11-17 11:46:00', '2026-11-17 11:46:00', NULL, NULL),
(3, 3, 'Nguyễn Văn An', 'an.nguyen@gmail.com', '0912345678', '$2y$12$o5Il0NkwvBUwT/8vjx.tx.xaDQotH7K5T3eBNxTDx.2/spLzY/3y6', '88 Trần Hưng Đạo, Quận 5, TP.HCM', 1, '2026-11-18 08:00:00', NULL, '2026-11-18 08:00:00', '2026-11-18 08:00:00', NULL, NULL),
(4, 3, 'Trần Minh Khoa', 'khoa.tran@gmail.com', '0933222111', '$2y$12$o5Il0NkwvBUwT/8vjx.tx.xaDQotH7K5T3eBNxTDx.2/spLzY/3y6', '23 Võ Văn Tần, Quận 3, TP.HCM', 1, '2026-11-19 09:30:00', NULL, '2026-11-19 09:30:00', '2026-11-19 09:30:00', NULL, NULL),
(5, 3, 'Phạm Thu Hà', 'thuha.pham@gmail.com', '0987654321', '$2y$12$o5Il0NkwvBUwT/8vjx.tx.xaDQotH7K5T3eBNxTDx.2/spLzY/3y6', '150 Cách Mạng Tháng 8, Quận 10, TP.HCM', 1, NULL, NULL, '2026-11-22 14:00:00', '2026-11-22 14:00:00', NULL, NULL),
(6, 3, 'Customer', 'nhathuyvo2204@gmail.com', '0900000000', '$2y$12$exFvH3OnmWPszvsKVFhZ6ewzDlMPKtlWruTxHNrc5lEp1hIUxQzBK', 'TP. Ho Chi Minh', 1, NULL, NULL, '2026-12-09 09:02:31', '2026-12-09 09:02:31', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `menus`
--

CREATE TABLE `menus` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `parent_id` bigint(20) UNSIGNED DEFAULT NULL,
  `name` varchar(150) NOT NULL,
  `url` varchar(255) DEFAULT NULL,
  `position` int(11) NOT NULL DEFAULT 0,
  `status` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `menus`
--

INSERT INTO `menus` (`id`, `parent_id`, `name`, `url`, `position`, `status`, `created_at`, `updated_at`) VALUES
(1, NULL, 'Trang chủ', '/', 1, 1, '2026-12-01 11:15:00', '2026-12-01 11:15:00'),
(2, NULL, 'Thực đơn', '/san-pham', 2, 1, '2026-12-01 11:15:00', '2026-12-01 11:15:00'),
(3, 2, 'Trà & Trà Sữa', '/danh-muc/tra-sua', 1, 1, '2026-12-01 11:15:00', '2026-12-01 11:15:00'),
(4, 2, 'Cà Phê', '/danh-muc/ca-phe-truyen-thong', 2, 1, '2026-12-01 11:15:00', '2026-12-01 11:15:00'),
(5, NULL, 'Tin tức', '/bai-viet', 3, 1, '2026-12-01 11:15:00', '2026-12-01 11:15:00'),
(6, NULL, 'Giới thiệu', '/trang/gioi-thieu', 4, 1, '2026-12-01 11:15:00', '2026-12-01 11:15:00'),
(7, NULL, 'Liên hệ', '/lien-he', 5, 1, '2026-12-01 11:15:00', '2026-12-01 11:15:00');

-- --------------------------------------------------------

--
-- Table structure for table `migrations`
--

CREATE TABLE `migrations` (
  `id` int(10) UNSIGNED NOT NULL,
  `migration` varchar(255) NOT NULL,
  `batch` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `migrations`
--

INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES
(1, '0001_01_01_000001_create_cache_table', 1),
(2, '0001_01_01_000002_create_jobs_table', 2),
(3, '2026_11_17_151308_create_personal_access_tokens_table', 3),
(4, '0001_01_01_000000_create_users_table', 4),
(5, '2026_12_07_102431_add_otp_columns_to_members_table', 5),
(6, '2026_12_09_153224_create_order_status_history_table', 5);

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `member_id` bigint(20) UNSIGNED DEFAULT NULL,
  `promotion_id` bigint(20) UNSIGNED DEFAULT NULL,
  `order_code` varchar(50) NOT NULL,
  `customer_name` varchar(150) NOT NULL,
  `customer_phone` varchar(20) NOT NULL,
  `customer_email` varchar(150) DEFAULT NULL,
  `delivery_address` text NOT NULL,
  `note` text DEFAULT NULL,
  `subtotal` decimal(12,2) NOT NULL DEFAULT 0.00,
  `discount_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `shipping_fee` decimal(12,2) NOT NULL DEFAULT 0.00,
  `total_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `payment_method` enum('cod','bank_transfer','e_wallet') NOT NULL DEFAULT 'cod',
  `payment_status` enum('unpaid','paid','refunded') NOT NULL DEFAULT 'unpaid',
  `status` enum('pending','confirmed','preparing','shipping','completed','cancelled') NOT NULL DEFAULT 'pending',
  `ordered_at` datetime NOT NULL DEFAULT current_timestamp(),
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `orders`
--

INSERT INTO `orders` (`id`, `member_id`, `promotion_id`, `order_code`, `customer_name`, `customer_phone`, `customer_email`, `delivery_address`, `note`, `subtotal`, `discount_amount`, `shipping_fee`, `total_amount`, `payment_method`, `payment_status`, `status`, `ordered_at`, `created_at`, `updated_at`) VALUES
(1, 3, 1, 'ORD-20261125-0001', 'Nguyễn Văn An', '0912345678', 'an.nguyen@gmail.com', '88 Trần Hưng Đạo, Quận 5, TP.HCM', 'Ít đá giúp mình', 69000.00, 6900.00, 15000.00, 77100.00, 'cod', 'paid', 'completed', '2026-11-25 10:15:00', '2026-11-25 10:15:00', '2026-11-25 11:00:00'),
(2, 4, NULL, 'ORD-20261128-0002', 'Trần Minh Khoa', '0933222111', 'khoa.tran@gmail.com', '23 Võ Văn Tần, Quận 3, TP.HCM', NULL, 63000.00, 0.00, 15000.00, 78000.00, 'e_wallet', 'paid', 'shipping', '2026-11-28 15:40:00', '2026-11-28 15:40:00', '2026-11-28 15:50:00'),
(3, NULL, 2, 'ORD-20261130-0003', 'Lê Hoàng Nam', '0977123456', 'nam.le@gmail.com', '9 Pasteur, Quận 1, TP.HCM', 'Gọi trước khi giao', 79000.00, 15000.00, 15000.00, 79000.00, 'bank_transfer', 'unpaid', 'pending', '2026-11-30 18:20:00', '2026-11-30 18:20:00', '2026-11-30 18:20:00'),
(4, 3, 1, 'ORD-20261201-0004', 'Nguyễn Văn An', '0912345678', 'an.nguyen@gmail.com', '88 Trần Hưng Đạo, Quận 5, TP.HCM', NULL, 87000.00, 8700.00, 15000.00, 93300.00, 'cod', 'unpaid', 'confirmed', '2026-12-01 09:10:00', '2026-12-01 09:10:00', '2026-12-01 09:20:00'),
(5, 5, NULL, 'ORD-20261201-0005', 'Phạm Thu Hà', '0987654321', 'thuha.pham@gmail.com', '150 Cách Mạng Tháng 8, Quận 10, TP.HCM', 'Khách hủy do đổi lịch', 59000.00, 0.00, 15000.00, 74000.00, 'cod', 'unpaid', 'cancelled', '2026-12-01 10:30:00', '2026-12-01 10:30:00', '2026-12-01 10:45:00'),
(6, 6, NULL, 'DH2612090001', 'Nguyễn Văn An', '0901234567', 'an.nguyen@example.com', '12 Lê Lợi, Quận 1, TP. HCM', 'Giao giờ hành chính', 125000.00, 0.00, 30000.00, 155000.00, 'cod', 'unpaid', 'pending', '2026-12-09 23:08:07', '2026-12-09 09:08:07', '2026-12-09 09:08:07');

-- --------------------------------------------------------

--
-- Table structure for table `order_items`
--

CREATE TABLE `order_items` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `order_id` bigint(20) UNSIGNED NOT NULL,
  `member_id` bigint(20) UNSIGNED DEFAULT NULL,
  `product_id` bigint(20) UNSIGNED NOT NULL,
  `product_name` varchar(200) NOT NULL,
  `product_price` decimal(12,2) NOT NULL,
  `quantity` int(10) UNSIGNED NOT NULL,
  `subtotal` decimal(12,2) NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `order_items`
--

INSERT INTO `order_items` (`id`, `order_id`, `member_id`, `product_id`, `product_name`, `product_price`, `quantity`, `subtotal`, `created_at`, `updated_at`) VALUES
(1, 1, 3, 3, 'Trà Đào Cam Sả', 22000.00, 2, 44000.00, '2026-11-25 10:15:00', '2026-11-25 10:15:00'),
(2, 1, 3, 7, 'Trà Sữa Trân Châu Đen', 25000.00, 1, 25000.00, '2026-11-25 10:15:00', '2026-11-25 10:15:00'),
(3, 2, 4, 11, 'Cà Phê Sữa Đá', 19000.00, 2, 38000.00, '2026-11-28 15:40:00', '2026-11-28 15:40:00'),
(4, 2, 4, 13, 'Cà Phê Muối', 25000.00, 1, 25000.00, '2026-11-28 15:40:00', '2026-11-28 15:40:00'),
(5, 3, NULL, 19, 'Sữa Tươi Trân Châu Đường Đen', 25000.00, 2, 50000.00, '2026-11-30 18:20:00', '2026-11-30 18:20:00'),
(6, 3, NULL, 16, 'Latte Đá', 29000.00, 1, 29000.00, '2026-11-30 18:20:00', '2026-11-30 18:20:00'),
(7, 4, 3, 6, 'Trà Sữa Truyền Thống', 19000.00, 3, 57000.00, '2026-12-01 09:10:00', '2026-12-01 09:10:00'),
(8, 4, 3, 1, 'Hồng Trà Bí Đao', 15000.00, 2, 30000.00, '2026-12-01 09:10:00', '2026-12-01 09:10:00'),
(9, 5, 5, 15, 'Americano Đá', 27000.00, 1, 27000.00, '2026-12-01 10:30:00', '2026-12-01 10:30:00'),
(10, 5, 5, 18, 'Cappuccino', 32000.00, 1, 32000.00, '2026-12-01 10:30:00', '2026-12-01 10:30:00'),
(11, 6, NULL, 13, 'Cà Phê Muối', 25000.00, 5, 125000.00, '2026-12-09 16:08:07', '2026-12-09 16:08:07');

-- --------------------------------------------------------

--
-- Table structure for table `order_status_history`
--

CREATE TABLE `order_status_history` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `order_id` bigint(20) UNSIGNED NOT NULL,
  `status` enum('pending','confirmed','preparing','shipping') NOT NULL DEFAULT 'pending',
  `note` text DEFAULT NULL,
  `changed_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `order_status_history`
--

INSERT INTO `order_status_history` (`id`, `order_id`, `status`, `note`, `changed_by`, `created_at`) VALUES
(1, 6, 'pending', 'Khách đặt hàng', NULL, '2026-12-09 09:08:07');

-- --------------------------------------------------------

--
-- Table structure for table `pages`
--

CREATE TABLE `pages` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `title` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `content` longtext DEFAULT NULL,
  `status` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `pages`
--

INSERT INTO `pages` (`id`, `title`, `slug`, `content`, `status`, `created_at`, `updated_at`) VALUES
(1, 'Giới thiệu', 'gioi-thieu', '<h2>Về chúng tôi</h2><p>Chuỗi cửa hàng trà và cà phê giá bình dân, nguyên liệu tươi mới, pha chế mỗi ngày với mong muốn mang đến ly nước ngon cho mọi nhà.</p>', 1, '2026-12-01 11:20:00', '2026-12-01 11:20:00'),
(2, 'Chính sách giao hàng', 'chinh-sach-giao-hang', '<h2>Chính sách giao hàng</h2><p>Giao hàng nội thành trong 30-45 phút. Phí ship đồng giá 15.000đ cho mọi đơn hàng.</p>', 1, '2026-12-01 11:20:00', '2026-12-01 11:20:00'),
(3, 'Chính sách bảo mật', 'chinh-sach-bao-mat', '<h2>Chính sách bảo mật</h2><p>Chúng tôi cam kết bảo mật thông tin cá nhân của khách hàng và chỉ sử dụng cho mục đích xử lý đơn hàng.</p>', 1, '2026-12-01 11:20:00', '2026-12-01 11:20:00');

-- --------------------------------------------------------

--
-- Table structure for table `password_reset_tokens`
--

CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) NOT NULL,
  `token` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `personal_access_tokens`
--

CREATE TABLE `personal_access_tokens` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `tokenable_type` varchar(255) NOT NULL,
  `tokenable_id` bigint(20) UNSIGNED NOT NULL,
  `name` text NOT NULL,
  `token` varchar(64) NOT NULL,
  `abilities` text DEFAULT NULL,
  `last_used_at` timestamp NULL DEFAULT NULL,
  `expires_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `personal_access_tokens`
--

INSERT INTO `personal_access_tokens` (`id`, `tokenable_type`, `tokenable_id`, `name`, `token`, `abilities`, `last_used_at`, `expires_at`, `created_at`, `updated_at`) VALUES
(1, 'App\\Models\\Member', 6, 'member-token', '0b895e1a200eb074d4325e88ea3734fc6e2f911aa3bb9a001bddabafbb6d5a12', '[\"*\"]', NULL, NULL, '2026-12-09 09:02:31', '2026-12-09 09:02:31'),
(2, 'App\\Models\\Member', 6, 'member-token', '8e3dde92461de48bcc98c10dbf3df9dbbd64e8d209d5240d38a29642004832e8', '[\"*\"]', NULL, NULL, '2026-12-09 09:02:35', '2026-12-09 09:02:35'),
(3, 'App\\Models\\Member', 6, 'member-token', '65e5543515b204412cad01ac355b68f4561e9469875b539835080b57200f3d2e', '[\"*\"]', '2026-12-09 09:09:43', NULL, '2026-12-09 09:04:53', '2026-12-09 09:09:43');

-- --------------------------------------------------------

--
-- Table structure for table `posts`
--

CREATE TABLE `posts` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `category_id` bigint(20) UNSIGNED DEFAULT NULL,
  `member_id` bigint(20) UNSIGNED DEFAULT NULL,
  `title` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `summary` text DEFAULT NULL,
  `content` longtext DEFAULT NULL,
  `thumbnail` varchar(255) DEFAULT NULL,
  `status` enum('draft','published','hidden') NOT NULL DEFAULT 'draft',
  `published_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `posts`
--

INSERT INTO `posts` (`id`, `category_id`, `member_id`, `title`, `slug`, `summary`, `content`, `thumbnail`, `status`, `published_at`, `created_at`, `updated_at`) VALUES
(1, 1, 1, 'Khai trương cửa hàng - Giảm 10% toàn menu', 'khai-truong-cua-hang-giam-10-toan-menu', 'Mừng khai trương, giảm 10% cho tất cả đồ uống trong tháng 12.', '<p>Nhân dịp khai trương, cửa hàng giảm 10% toàn bộ menu khi nhập mã WELCOME10 trong suốt tháng 12/2026.</p>', 'posts/khai-truong.png', 'published', '2026-12-01 08:00:00', '2026-12-01 08:00:00', '2026-12-01 08:00:00'),
(2, 2, 1, '5 cách pha trà sữa ngon tại nhà', '5-cach-pha-tra-sua-ngon-tai-nha', 'Chia sẻ bí quyết pha trà sữa chuẩn vị Đài Loan ngay tại nhà.', '<p>Chọn trà đen đậm vị, ủ đúng nhiệt độ, dùng sữa béo và trân châu nấu mới là chìa khóa cho ly trà sữa ngon.</p>', 'posts/pha-tra-sua.png', 'published', '2026-12-01 09:00:00', '2026-12-01 09:00:00', '2026-12-01 09:00:00'),
(3, 3, 2, 'Cà phê muối - Vì sao được yêu thích?', 'ca-phe-muoi-vi-sao-duoc-yeu-thich', 'Khám phá hương vị đặc biệt của cà phê muối đang làm mưa làm gió.', '<p>Lớp kem muối béo mịn trung hòa vị đắng của cà phê, tạo nên trải nghiệm vị giác độc đáo.</p>', 'posts/ca-phe-muoi.png', 'published', '2026-12-01 10:00:00', '2026-12-01 10:00:00', '2026-12-01 10:00:00'),
(4, 1, 2, 'Menu Giáng sinh 2026 (sắp ra mắt)', 'menu-giang-sinh-2026', 'Bản nháp thông tin menu đặc biệt mùa Giáng sinh.', '<p>Nội dung đang được cập nhật.</p>', 'posts/giang-sinh.png', 'draft', NULL, '2026-12-01 11:00:00', '2026-12-01 11:00:00');

-- --------------------------------------------------------

--
-- Table structure for table `post_categories`
--

CREATE TABLE `post_categories` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(150) NOT NULL,
  `slug` varchar(180) NOT NULL,
  `description` text DEFAULT NULL,
  `status` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `post_categories`
--

INSERT INTO `post_categories` (`id`, `name`, `slug`, `description`, `status`, `created_at`, `updated_at`) VALUES
(1, 'Tin khuyến mãi', 'tin-khuyen-mai', 'Các chương trình ưu đãi và khuyến mãi của cửa hàng', 1, '2026-12-01 07:50:00', '2026-12-01 07:50:00'),
(2, 'Công thức pha chế', 'cong-thuc-pha-che', 'Chia sẻ công thức và mẹo pha chế đồ uống', 1, '2026-12-01 07:50:00', '2026-12-01 07:50:00'),
(3, 'Kiến thức cà phê & trà', 'kien-thuc-ca-phe-tra', 'Những kiến thức thú vị về cà phê và trà', 1, '2026-12-01 07:50:00', '2026-12-01 07:50:00');

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `category_id` bigint(20) UNSIGNED NOT NULL,
  `brand_id` bigint(20) UNSIGNED DEFAULT NULL,
  `name` varchar(200) NOT NULL,
  `slug` varchar(220) NOT NULL,
  `sku` varchar(100) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `price` decimal(12,2) NOT NULL DEFAULT 0.00,
  `sale_price` decimal(12,2) DEFAULT NULL,
  `stock_quantity` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `status` tinyint(1) NOT NULL DEFAULT 1,
  `is_featured` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`id`, `category_id`, `brand_id`, `name`, `slug`, `sku`, `description`, `image`, `price`, `sale_price`, `stock_quantity`, `status`, `is_featured`, `created_at`, `updated_at`, `deleted_at`) VALUES
(1, 1, 1, 'Hồng Trà Bí Đao', 'hong-tra-bi-dao', 'SP-HTBD-01', 'Hồng trà thơm dịu kết hợp nước bí đao thanh mát, dễ uống quanh năm', 'products/hong-tra-bi-dao.png', 18000.00, 15000.00, 120, 1, 1, '2026-12-01 11:08:21', '2026-12-01 11:08:21', NULL),
(2, 1, 1, 'Hồng Trà Chanh Tươi', 'hong-tra-chanh-tuoi', 'SP-HTCT-02', 'Hồng trà đậm vị hòa quyện chanh tươi chua nhẹ, giải khát tức thì', 'products/hong-tra-chanh-tuoi.png', 18000.00, NULL, 100, 1, 1, '2026-12-01 11:08:21', '2026-12-01 11:08:21', NULL),
(3, 1, 3, 'Trà Đào Cam Sả', 'tra-dao-cam-sa', 'SP-TDCS-03', 'Trà thanh hương đào miếng giòn ngọt, cam tươi và sả thơm dịu', 'products/tra-dao-cam-sa.png', 25000.00, 22000.00, 90, 1, 1, '2026-12-01 11:08:21', '2026-12-01 11:08:21', NULL),
(4, 1, 3, 'Hồng Trà Vải Thiều', 'hong-tra-vai-thieu', 'SP-HTVT-04', 'Hồng trà mát lạnh kèm vải ngọt thơm, chuẩn vị giải nhiệt', 'products/hong-tra-vai-thieu.png', 24000.00, NULL, 85, 1, 0, '2026-12-01 11:08:21', '2026-12-01 11:08:21', NULL),
(5, 1, 1, 'Trà Chanh Dây Hạt É', 'tra-chanh-day-hat-e', 'SP-TCDHE-05', 'Chanh dây chua ngọt đậm đà thêm hạt é giòn mát', 'products/tra-chanh-day-hat-e.png', 20000.00, NULL, 95, 1, 0, '2026-12-01 11:08:21', '2026-12-01 11:08:21', NULL),
(6, 2, 1, 'Trà Sữa Truyền Thống', 'tra-sua-truyen-thong', 'SP-TSTT-06', 'Vị trà đậm đà cân bằng với sữa béo nhẹ, hợp khẩu vị số đông', 'products/tra-sua-truyen-thong.png', 22000.00, 19000.00, 150, 1, 1, '2026-12-01 11:08:21', '2026-12-01 11:08:21', NULL),
(7, 2, 5, 'Trà Sữa Trân Châu Đen', 'tra-sua-tran-chau-den', 'SP-TSTCD-07', 'Trà sữa thơm béo kèm trân châu đen dai mềm nấu mới mỗi ngày', 'products/tra-sua-tran-chau-den.png', 25000.00, NULL, 130, 1, 1, '2026-12-01 11:08:21', '2026-12-01 11:08:21', NULL),
(8, 2, 1, 'Trà Sữa Ô Long Rang', 'tra-sua-o-long-rang', 'SP-TSOLR-08', 'Hương trà ô long rang thơm sâu lắng, hậu vị ngọt thanh', 'products/tra-sua-o-long-rang.png', 26000.00, 23000.00, 80, 1, 0, '2026-12-01 11:08:21', '2026-12-01 11:08:21', NULL),
(9, 2, 5, 'Trà Sữa Khoai Môn', 'tra-sua-khoai-mon', 'SP-TSKM-09', 'Trà sữa béo mịn hương khoai môn bùi nhẹ, dễ gây nghiện', 'products/tra-sua-khoai-mon.png', 25000.00, NULL, 75, 1, 0, '2026-12-01 11:08:21', '2026-12-01 11:08:21', NULL),
(10, 3, 2, 'Cà Phê Đen Đá', 'ca-phe-den-da', 'SP-CPDD-10', 'Cà phê rang xay nguyên chất, vị đắng đậm đà, đánh thức tỉnh táo', 'products/ca-phe-den-da.png', 18000.00, NULL, 140, 1, 1, '2026-12-01 11:08:21', '2026-12-01 11:08:21', NULL),
(11, 3, 2, 'Cà Phê Sữa Đá', 'ca-phe-sua-da', 'SP-CPSD-11', 'Cà phê đậm vị hòa quyện sữa đặc béo ngọt, món quốc dân mỗi sáng', 'products/ca-phe-sua-da.png', 22000.00, 19000.00, 160, 1, 1, '2026-12-01 11:08:21', '2026-12-01 11:08:21', NULL),
(12, 3, 2, 'Bạc Xỉu Đá', 'bac-xiu-da', 'SP-BXDA-12', 'Nhiều sữa béo thơm, điểm xuyết chút cà phê nhẹ nhàng, dễ uống', 'products/bac-xiu-da.png', 24000.00, NULL, 110, 1, 0, '2026-12-01 11:08:21', '2026-12-01 11:08:21', NULL),
(13, 3, 2, 'Cà Phê Muối', 'ca-phe-muoi', 'SP-CPMU-13', 'Cà phê đậm đà kết hợp lớp kem muối mặn nhẹ béo mịn độc đáo', 'products/ca-phe-muoi.png', 28000.00, 25000.00, 90, 1, 1, '2026-12-01 11:08:21', '2026-12-09 09:08:07', NULL),
(14, 3, 2, 'Cà Phê Sữa Tươi Không Đường', 'ca-phe-sua-tuoi-khong-duong', 'SP-CPSTKD-14', 'Cà phê nguyên chất phối cùng sữa tươi thanh nhẹ, ít ngọt', 'products/ca-phe-sua-tuoi-khong-duong.png', 25000.00, NULL, 70, 1, 0, '2026-12-01 11:08:21', '2026-12-01 11:08:21', NULL),
(15, 4, 4, 'Americano Đá', 'americano-da', 'SP-AMDA-15', 'Espresso chiết xuất áp suất cao pha cùng nước lạnh, vị thanh sạch', 'products/americano-da.png', 27000.00, NULL, 85, 1, 0, '2026-12-01 11:08:21', '2026-12-01 11:08:21', NULL),
(16, 4, 4, 'Latte Đá', 'latte-da', 'SP-LTDA-16', 'Espresso cân bằng với sữa tươi đánh mịn, vị êm dịu dễ uống', 'products/latte-da.png', 32000.00, 29000.00, 80, 1, 1, '2026-12-01 11:08:21', '2026-12-01 11:08:21', NULL),
(17, 4, 4, 'Cold Brew Cam Vàng', 'cold-brew-cam-vang', 'SP-CBCV-17', 'Cà phê ủ lạnh 16 giờ ít chua gắt, kết hợp hương cam tươi sảng khoái', 'products/cold-brew-cam-vang.png', 35000.00, NULL, 60, 1, 0, '2026-12-01 11:08:21', '2026-12-01 11:08:21', NULL),
(18, 4, 4, 'Cappuccino', 'cappuccino', 'SP-CPCN-18', 'Sự kết hợp hài hòa giữa espresso đậm vị và lớp bọt sữa dày mịn', 'products/cappuccino.png', 32000.00, NULL, 65, 1, 0, '2026-12-01 11:08:21', '2026-12-01 11:08:21', NULL),
(19, 5, 5, 'Sữa Tươi Trân Châu Đường Đen', 'sua-tuoi-tran-chau-duong-den', 'SP-STTCDD-19', 'Sữa tươi mát lạnh hòa cùng trân châu đường đen dẻo thơm', 'products/sua-tuoi-tran-chau-duong-den.png', 28000.00, 25000.00, 115, 1, 1, '2026-12-01 11:08:21', '2026-12-01 11:08:21', NULL),
(20, 5, 3, 'Matcha Latte Đá', 'matcha-latte-da', 'SP-MLDA-20', 'Bột trà xanh thơm dịu hòa quyện sữa tươi mát lành, hợp gu giới trẻ', 'products/matcha-latte-da.png', 30000.00, NULL, 90, 1, 0, '2026-12-01 11:08:21', '2026-12-01 11:08:21', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `promotions`
--

CREATE TABLE `promotions` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `code` varchar(100) NOT NULL,
  `name` varchar(200) NOT NULL,
  `description` text DEFAULT NULL,
  `discount_type` enum('percentage','fixed') NOT NULL,
  `discount_value` decimal(12,2) NOT NULL,
  `max_discount` decimal(12,2) DEFAULT NULL,
  `min_order_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `usage_limit` int(10) UNSIGNED DEFAULT NULL,
  `usage_count` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `starts_at` datetime DEFAULT NULL,
  `ends_at` datetime DEFAULT NULL,
  `status` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `promotions`
--

INSERT INTO `promotions` (`id`, `code`, `name`, `description`, `discount_type`, `discount_value`, `max_discount`, `min_order_amount`, `usage_limit`, `usage_count`, `starts_at`, `ends_at`, `status`, `created_at`, `updated_at`) VALUES
(1, 'WELCOME10', 'Chào mừng khách mới', 'Giảm 10% cho đơn từ 50.000đ, tối đa 20.000đ', 'percentage', 10.00, 20000.00, 50000.00, 500, 2, '2026-11-20 00:00:00', '2026-12-31 23:59:59', 1, '2026-11-20 08:00:00', '2026-12-01 09:10:00'),
(2, 'GIAM15K', 'Giảm 15.000đ', 'Giảm trực tiếp 15.000đ cho đơn từ 70.000đ', 'fixed', 15000.00, NULL, 70000.00, 200, 1, '2026-11-25 00:00:00', '2026-12-31 23:59:59', 1, '2026-11-25 08:00:00', '2026-11-30 18:20:00'),
(3, 'NOEL15', 'Mừng Giáng sinh', 'Giảm 15% cho đơn từ 100.000đ, tối đa 30.000đ', 'percentage', 15.00, 30000.00, 100000.00, 300, 0, '2026-12-20 00:00:00', '2026-12-26 23:59:59', 1, '2026-12-01 08:00:00', '2026-12-01 08:00:00'),
(4, 'HETHAN20', 'Khuyến mãi đã hết hạn', 'Mã mẫu đã hết hạn để kiểm thử', 'percentage', 20.00, 25000.00, 80000.00, 100, 15, '2026-10-01 00:00:00', '2026-10-31 23:59:59', 0, '2026-09-25 08:00:00', '2026-11-01 00:00:00');

-- --------------------------------------------------------

--
-- Table structure for table `roles`
--

CREATE TABLE `roles` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(50) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `roles`
--

INSERT INTO `roles` (`id`, `name`, `description`, `created_at`, `updated_at`) VALUES
(1, 'Admin', 'Quản trị viên hệ thống', '2026-11-17 11:43:01', '2026-11-17 11:43:01'),
(2, 'Staff', 'Nhân viên cửa hàng', '2026-11-17 11:43:01', '2026-11-17 11:43:01'),
(3, 'Customer', 'Khách hàng', '2026-11-17 11:43:01', '2026-11-17 11:43:01');

-- --------------------------------------------------------

--
-- Table structure for table `sessions`
--

CREATE TABLE `sessions` (
  `id` varchar(255) NOT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `payload` longtext NOT NULL,
  `last_activity` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `settings`
--

CREATE TABLE `settings` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `setting_key` varchar(150) NOT NULL,
  `setting_value` text DEFAULT NULL,
  `description` varchar(255) DEFAULT NULL,
  `updated_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `settings`
--

INSERT INTO `settings` (`id`, `setting_key`, `setting_value`, `description`, `updated_by`, `created_at`, `updated_at`) VALUES
(1, 'site_name', 'Trà & Cà Phê Quán', 'Tên website', 1, '2026-11-17 12:00:00', '2026-11-17 12:00:00'),
(2, 'site_email', 'lienhe@tradaquan.vn', 'Email liên hệ', 1, '2026-11-17 12:00:00', '2026-11-17 12:00:00'),
(3, 'site_phone', '0900 000 001', 'Số điện thoại hotline', 1, '2026-11-17 12:00:00', '2026-11-17 12:00:00'),
(4, 'site_address', '12 Nguyễn Huệ, Quận 1, TP.HCM', 'Địa chỉ cửa hàng', 1, '2026-11-17 12:00:00', '2026-11-17 12:00:00'),
(5, 'shipping_fee_default', '15000', 'Phí vận chuyển mặc định (VNĐ)', 1, '2026-11-17 12:00:00', '2026-11-17 12:00:00'),
(6, 'open_hours', '07:00 - 22:00', 'Giờ mở cửa', 2, '2026-11-17 12:00:00', '2026-11-17 12:00:00');

-- --------------------------------------------------------

--
-- Table structure for table `stock_issues`
--

CREATE TABLE `stock_issues` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `issue_code` varchar(50) NOT NULL,
  `member_id` bigint(20) UNSIGNED DEFAULT NULL,
  `reason` varchar(255) DEFAULT NULL,
  `note` text DEFAULT NULL,
  `status` enum('draft','completed','cancelled') NOT NULL DEFAULT 'draft',
  `issued_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `stock_issues`
--

INSERT INTO `stock_issues` (`id`, `issue_code`, `member_id`, `reason`, `note`, `status`, `issued_at`, `created_at`, `updated_at`) VALUES
(1, 'SI-20261129-001', 2, 'Hàng hết hạn / hư hỏng', 'Kiểm kho phát hiện nguyên liệu hết hạn', 'completed', '2026-11-29 16:00:00', '2026-11-29 15:30:00', '2026-11-29 16:00:00'),
(2, 'SI-20261130-002', 2, 'Dùng làm mẫu thử', 'Xuất mẫu thử cho chương trình giới thiệu sản phẩm mới', 'draft', NULL, '2026-11-30 10:00:00', '2026-11-30 10:00:00'),
(3, 'SI-20261130-003', 1, 'Xuất nhầm', 'Phiếu tạo nhầm sản phẩm, đã hủy', 'cancelled', NULL, '2026-11-30 11:00:00', '2026-11-30 11:30:00');

-- --------------------------------------------------------

--
-- Table structure for table `stock_issue_items`
--

CREATE TABLE `stock_issue_items` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `stock_issue_id` bigint(20) UNSIGNED NOT NULL,
  `product_id` bigint(20) UNSIGNED NOT NULL,
  `quantity` int(10) UNSIGNED NOT NULL,
  `note` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `stock_issue_items`
--

INSERT INTO `stock_issue_items` (`id`, `stock_issue_id`, `product_id`, `quantity`, `note`, `created_at`, `updated_at`) VALUES
(1, 1, 4, 3, 'Vải hết hạn sử dụng', '2026-11-29 15:30:00', '2026-11-29 15:30:00'),
(2, 1, 12, 2, 'Sữa bị hỏng', '2026-11-29 15:30:00', '2026-11-29 15:30:00'),
(3, 2, 17, 2, 'Mẫu thử cold brew', '2026-11-30 10:00:00', '2026-11-30 10:00:00'),
(4, 2, 20, 2, 'Mẫu thử matcha', '2026-11-30 10:00:00', '2026-11-30 10:00:00'),
(5, 3, 9, 1, 'Phiếu tạo nhầm', '2026-11-30 11:00:00', '2026-11-30 11:00:00');

-- --------------------------------------------------------

--
-- Table structure for table `stock_receipts`
--

CREATE TABLE `stock_receipts` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `receipt_code` varchar(50) NOT NULL,
  `member_id` bigint(20) UNSIGNED DEFAULT NULL,
  `note` text DEFAULT NULL,
  `total_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `status` enum('draft','completed','cancelled') NOT NULL DEFAULT 'draft',
  `received_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `stock_receipts`
--

INSERT INTO `stock_receipts` (`id`, `receipt_code`, `member_id`, `note`, `total_amount`, `status`, `received_at`, `created_at`, `updated_at`) VALUES
(1, 'RC-20261120-001', 2, 'Nhập hàng đợt 1 cho ngày khai trương', 880000.00, 'completed', '2026-11-20 09:00:00', '2026-11-20 08:30:00', '2026-11-20 09:00:00'),
(2, 'RC-20261125-002', 2, 'Nhập bổ sung trà sữa và cà phê sữa', 1240000.00, 'completed', '2026-11-25 08:30:00', '2026-11-25 08:00:00', '2026-11-25 08:30:00'),
(3, 'RC-20261128-003', 2, 'Dự kiến nhập dòng cà phê máy', 640000.00, 'draft', NULL, '2026-11-28 09:00:00', '2026-11-28 09:00:00');

-- --------------------------------------------------------

--
-- Table structure for table `stock_receipt_items`
--

CREATE TABLE `stock_receipt_items` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `stock_receipt_id` bigint(20) UNSIGNED NOT NULL,
  `product_id` bigint(20) UNSIGNED NOT NULL,
  `quantity` int(10) UNSIGNED NOT NULL,
  `unit_cost` decimal(12,2) NOT NULL DEFAULT 0.00,
  `subtotal` decimal(12,2) NOT NULL DEFAULT 0.00,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `stock_receipt_items`
--

INSERT INTO `stock_receipt_items` (`id`, `stock_receipt_id`, `product_id`, `quantity`, `unit_cost`, `subtotal`, `created_at`, `updated_at`) VALUES
(1, 1, 1, 50, 6000.00, 300000.00, '2026-11-20 08:30:00', '2026-11-20 08:30:00'),
(2, 1, 2, 50, 6000.00, 300000.00, '2026-11-20 08:30:00', '2026-11-20 08:30:00'),
(3, 1, 10, 40, 7000.00, 280000.00, '2026-11-20 08:30:00', '2026-11-20 08:30:00'),
(4, 2, 6, 60, 8000.00, 480000.00, '2026-11-25 08:00:00', '2026-11-25 08:00:00'),
(5, 2, 7, 40, 9000.00, 360000.00, '2026-11-25 08:00:00', '2026-11-25 08:00:00'),
(6, 2, 11, 50, 8000.00, 400000.00, '2026-11-25 08:00:00', '2026-11-25 08:00:00'),
(7, 3, 16, 30, 12000.00, 360000.00, '2026-11-28 09:00:00', '2026-11-28 09:00:00'),
(8, 3, 17, 20, 14000.00, 280000.00, '2026-11-28 09:00:00', '2026-11-28 09:00:00');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `banners`
--
ALTER TABLE `banners`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `brands`
--
ALTER TABLE `brands`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `slug` (`slug`);

--
-- Indexes for table `cache`
--
ALTER TABLE `cache`
  ADD PRIMARY KEY (`key`),
  ADD KEY `cache_expiration_index` (`expiration`);

--
-- Indexes for table `cache_locks`
--
ALTER TABLE `cache_locks`
  ADD PRIMARY KEY (`key`),
  ADD KEY `cache_locks_expiration_index` (`expiration`);

--
-- Indexes for table `carts`
--
ALTER TABLE `carts`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `guest_token` (`guest_token`),
  ADD UNIQUE KEY `uq_carts_member` (`member_id`);

--
-- Indexes for table `cart_items`
--
ALTER TABLE `cart_items`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_cart_product` (`cart_id`,`product_id`),
  ADD KEY `fk_cart_items_product` (`product_id`);

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `slug` (`slug`),
  ADD KEY `fk_categories_parent` (`parent_id`);

--
-- Indexes for table `contacts`
--
ALTER TABLE `contacts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_contacts_member` (`member_id`);

--
-- Indexes for table `failed_jobs`
--
ALTER TABLE `failed_jobs`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`);

--
-- Indexes for table `inventory_transactions`
--
ALTER TABLE `inventory_transactions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_inventory_member` (`member_id`),
  ADD KEY `idx_inventory_product` (`product_id`),
  ADD KEY `idx_inventory_created` (`created_at`);

--
-- Indexes for table `jobs`
--
ALTER TABLE `jobs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `jobs_queue_index` (`queue`);

--
-- Indexes for table `job_batches`
--
ALTER TABLE `job_batches`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `members`
--
ALTER TABLE `members`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `fk_members_role` (`role_id`);

--
-- Indexes for table `menus`
--
ALTER TABLE `menus`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_menus_parent` (`parent_id`);

--
-- Indexes for table `migrations`
--
ALTER TABLE `migrations`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `order_code` (`order_code`),
  ADD KEY `fk_orders_member` (`member_id`),
  ADD KEY `fk_orders_promotion` (`promotion_id`),
  ADD KEY `idx_orders_status` (`status`),
  ADD KEY `idx_orders_phone` (`customer_phone`);

--
-- Indexes for table `order_items`
--
ALTER TABLE `order_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_order_items_order` (`order_id`),
  ADD KEY `fk_order_items_product` (`product_id`),
  ADD KEY `fk_order_items_member` (`member_id`);

--
-- Indexes for table `order_status_history`
--
ALTER TABLE `order_status_history`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_status_history_order_id_foreign` (`order_id`),
  ADD KEY `order_status_history_changed_by_foreign` (`changed_by`);

--
-- Indexes for table `pages`
--
ALTER TABLE `pages`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `slug` (`slug`);

--
-- Indexes for table `password_reset_tokens`
--
ALTER TABLE `password_reset_tokens`
  ADD PRIMARY KEY (`email`);

--
-- Indexes for table `personal_access_tokens`
--
ALTER TABLE `personal_access_tokens`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `personal_access_tokens_token_unique` (`token`),
  ADD KEY `personal_access_tokens_tokenable_type_tokenable_id_index` (`tokenable_type`,`tokenable_id`),
  ADD KEY `personal_access_tokens_expires_at_index` (`expires_at`);

--
-- Indexes for table `posts`
--
ALTER TABLE `posts`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `slug` (`slug`),
  ADD KEY `fk_posts_category` (`category_id`),
  ADD KEY `fk_posts_member` (`member_id`);

--
-- Indexes for table `post_categories`
--
ALTER TABLE `post_categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `slug` (`slug`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `slug` (`slug`),
  ADD UNIQUE KEY `sku` (`sku`),
  ADD KEY `fk_products_category` (`category_id`),
  ADD KEY `fk_products_brand` (`brand_id`),
  ADD KEY `idx_products_name` (`name`),
  ADD KEY `idx_products_status` (`status`);

--
-- Indexes for table `promotions`
--
ALTER TABLE `promotions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `code` (`code`);

--
-- Indexes for table `roles`
--
ALTER TABLE `roles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Indexes for table `sessions`
--
ALTER TABLE `sessions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `sessions_user_id_index` (`user_id`),
  ADD KEY `sessions_last_activity_index` (`last_activity`);

--
-- Indexes for table `settings`
--
ALTER TABLE `settings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `setting_key` (`setting_key`),
  ADD KEY `fk_settings_member` (`updated_by`);

--
-- Indexes for table `stock_issues`
--
ALTER TABLE `stock_issues`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `issue_code` (`issue_code`),
  ADD KEY `fk_stock_issues_member` (`member_id`);

--
-- Indexes for table `stock_issue_items`
--
ALTER TABLE `stock_issue_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_issue_items_issue` (`stock_issue_id`),
  ADD KEY `fk_issue_items_product` (`product_id`);

--
-- Indexes for table `stock_receipts`
--
ALTER TABLE `stock_receipts`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `receipt_code` (`receipt_code`),
  ADD KEY `fk_stock_receipts_member` (`member_id`);

--
-- Indexes for table `stock_receipt_items`
--
ALTER TABLE `stock_receipt_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_receipt_items_receipt` (`stock_receipt_id`),
  ADD KEY `fk_receipt_items_product` (`product_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `banners`
--
ALTER TABLE `banners`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `brands`
--
ALTER TABLE `brands`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `carts`
--
ALTER TABLE `carts`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `cart_items`
--
ALTER TABLE `cart_items`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `contacts`
--
ALTER TABLE `contacts`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `failed_jobs`
--
ALTER TABLE `failed_jobs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `inventory_transactions`
--
ALTER TABLE `inventory_transactions`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `jobs`
--
ALTER TABLE `jobs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `members`
--
ALTER TABLE `members`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `menus`
--
ALTER TABLE `menus`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `migrations`
--
ALTER TABLE `migrations`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `order_items`
--
ALTER TABLE `order_items`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `order_status_history`
--
ALTER TABLE `order_status_history`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `pages`
--
ALTER TABLE `pages`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `personal_access_tokens`
--
ALTER TABLE `personal_access_tokens`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `posts`
--
ALTER TABLE `posts`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `post_categories`
--
ALTER TABLE `post_categories`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT for table `promotions`
--
ALTER TABLE `promotions`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `roles`
--
ALTER TABLE `roles`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `settings`
--
ALTER TABLE `settings`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `stock_issues`
--
ALTER TABLE `stock_issues`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `stock_issue_items`
--
ALTER TABLE `stock_issue_items`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `stock_receipts`
--
ALTER TABLE `stock_receipts`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `stock_receipt_items`
--
ALTER TABLE `stock_receipt_items`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `carts`
--
ALTER TABLE `carts`
  ADD CONSTRAINT `fk_carts_member` FOREIGN KEY (`member_id`) REFERENCES `members` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `cart_items`
--
ALTER TABLE `cart_items`
  ADD CONSTRAINT `fk_cart_items_cart` FOREIGN KEY (`cart_id`) REFERENCES `carts` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_cart_items_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON UPDATE CASCADE;

--
-- Constraints for table `categories`
--
ALTER TABLE `categories`
  ADD CONSTRAINT `fk_categories_parent` FOREIGN KEY (`parent_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `contacts`
--
ALTER TABLE `contacts`
  ADD CONSTRAINT `fk_contacts_member` FOREIGN KEY (`member_id`) REFERENCES `members` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `inventory_transactions`
--
ALTER TABLE `inventory_transactions`
  ADD CONSTRAINT `fk_inventory_member` FOREIGN KEY (`member_id`) REFERENCES `members` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_inventory_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON UPDATE CASCADE;

--
-- Constraints for table `members`
--
ALTER TABLE `members`
  ADD CONSTRAINT `fk_members_role` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON UPDATE CASCADE;

--
-- Constraints for table `menus`
--
ALTER TABLE `menus`
  ADD CONSTRAINT `fk_menus_parent` FOREIGN KEY (`parent_id`) REFERENCES `menus` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `fk_orders_member` FOREIGN KEY (`member_id`) REFERENCES `members` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_orders_promotion` FOREIGN KEY (`promotion_id`) REFERENCES `promotions` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `order_items`
--
ALTER TABLE `order_items`
  ADD CONSTRAINT `fk_order_items_member` FOREIGN KEY (`member_id`) REFERENCES `members` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_order_items_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_order_items_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON UPDATE CASCADE;

--
-- Constraints for table `order_status_history`
--
ALTER TABLE `order_status_history`
  ADD CONSTRAINT `order_status_history_changed_by_foreign` FOREIGN KEY (`changed_by`) REFERENCES `members` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `order_status_history_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `posts`
--
ALTER TABLE `posts`
  ADD CONSTRAINT `fk_posts_category` FOREIGN KEY (`category_id`) REFERENCES `post_categories` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_posts_member` FOREIGN KEY (`member_id`) REFERENCES `members` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `products`
--
ALTER TABLE `products`
  ADD CONSTRAINT `fk_products_brand` FOREIGN KEY (`brand_id`) REFERENCES `brands` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_products_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON UPDATE CASCADE;

--
-- Constraints for table `settings`
--
ALTER TABLE `settings`
  ADD CONSTRAINT `fk_settings_member` FOREIGN KEY (`updated_by`) REFERENCES `members` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `stock_issues`
--
ALTER TABLE `stock_issues`
  ADD CONSTRAINT `fk_stock_issues_member` FOREIGN KEY (`member_id`) REFERENCES `members` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `stock_issue_items`
--
ALTER TABLE `stock_issue_items`
  ADD CONSTRAINT `fk_issue_items_issue` FOREIGN KEY (`stock_issue_id`) REFERENCES `stock_issues` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_issue_items_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON UPDATE CASCADE;

--
-- Constraints for table `stock_receipts`
--
ALTER TABLE `stock_receipts`
  ADD CONSTRAINT `fk_stock_receipts_member` FOREIGN KEY (`member_id`) REFERENCES `members` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `stock_receipt_items`
--
ALTER TABLE `stock_receipt_items`
  ADD CONSTRAINT `fk_receipt_items_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_receipt_items_receipt` FOREIGN KEY (`stock_receipt_id`) REFERENCES `stock_receipts` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
