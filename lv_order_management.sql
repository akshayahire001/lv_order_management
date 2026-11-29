-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Nov 29, 2026 at 05:05 PM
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
-- Database: `lv_order_management`
--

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

--
-- Dumping data for table `jobs`
--

INSERT INTO `jobs` (`id`, `queue`, `payload`, `attempts`, `reserved_at`, `available_at`, `created_at`) VALUES
(7, 'default', '{\"uuid\":\"27452d6c-8835-43f7-b8ee-4d0f0e76efe0\",\"displayName\":\"App\\\\Jobs\\\\SendOrderConfirmationEmail\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":3,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":\"10,60\",\"timeout\":30,\"retryUntil\":null,\"data\":{\"commandName\":\"App\\\\Jobs\\\\SendOrderConfirmationEmail\",\"command\":\"O:35:\\\"App\\\\Jobs\\\\SendOrderConfirmationEmail\\\":1:{s:5:\\\"order\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:16:\\\"App\\\\Models\\\\Order\\\";s:2:\\\"id\\\";i:7;s:9:\\\"relations\\\";a:1:{i:0;s:5:\\\"items\\\";}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}}\"}}', 0, NULL, 1795967923, 1795967923);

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
(1, '2014_10_12_000000_create_users_table', 1),
(2, '2014_10_12_100000_create_password_reset_tokens_table', 1),
(3, '2019_08_19_000000_create_failed_jobs_table', 1),
(4, '2019_12_14_000001_create_personal_access_tokens_table', 1),
(5, '2026_11_29_000001_add_role_to_users_table', 1),
(6, '2026_11_29_000002_create_products_table', 1),
(7, '2026_11_29_000003_create_orders_table', 1),
(8, '2026_11_29_000004_create_order_items_table', 1),
(9, '2026_11_29_082630_create_jobs_table', 1),
(10, '2026_11_29_000005_create_payments_table', 2);

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'pending',
  `total` decimal(12,2) UNSIGNED NOT NULL,
  `paid_at` timestamp NULL DEFAULT NULL,
  `cancelled_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `orders`
--

INSERT INTO `orders` (`id`, `user_id`, `status`, `total`, `paid_at`, `cancelled_at`, `created_at`, `updated_at`) VALUES
(1, 2, 'pending', 1451.83, NULL, NULL, '2026-11-29 02:58:27', '2026-11-29 02:58:27'),
(2, 2, 'pending', 1316.13, NULL, NULL, '2026-11-29 02:58:27', '2026-11-29 02:58:27'),
(3, 2, 'pending', 796.93, NULL, NULL, '2026-11-29 02:58:27', '2026-11-29 02:58:27'),
(4, 3, 'pending', 1903.24, NULL, NULL, '2026-11-29 02:58:27', '2026-11-29 02:58:27'),
(5, 3, 'pending', 1382.30, NULL, NULL, '2026-11-29 02:58:27', '2026-11-29 02:58:27'),
(6, 3, 'pending', 825.36, NULL, NULL, '2026-11-29 02:58:27', '2026-11-29 02:58:27'),
(7, 2, 'pending', 1000.00, NULL, NULL, '2026-11-29 10:28:43', '2026-11-29 10:28:43');

-- --------------------------------------------------------

--
-- Table structure for table `order_items`
--

CREATE TABLE `order_items` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `order_id` bigint(20) UNSIGNED NOT NULL,
  `product_id` bigint(20) UNSIGNED NOT NULL,
  `product_name` varchar(255) NOT NULL,
  `product_sku` varchar(64) NOT NULL,
  `unit_price` decimal(10,2) UNSIGNED NOT NULL,
  `quantity` int(10) UNSIGNED NOT NULL,
  `line_total` decimal(12,2) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `order_items`
--

INSERT INTO `order_items` (`id`, `order_id`, `product_id`, `product_name`, `product_sku`, `unit_price`, `quantity`, `line_total`, `created_at`, `updated_at`) VALUES
(1, 1, 5, 'In Quia Officiis', 'SKU-5209-AIV', 234.83, 2, 469.66, '2026-11-29 02:58:27', '2026-11-29 02:58:27'),
(2, 1, 7, 'Accusamus Delectus Autem', 'SKU-1945-PXM', 102.77, 3, 308.31, '2026-11-29 02:58:27', '2026-11-29 02:58:27'),
(3, 1, 8, 'Quasi Inventore Quas', 'SKU-7650-JBF', 336.93, 2, 673.86, '2026-11-29 02:58:27', '2026-11-29 02:58:27'),
(4, 2, 11, 'Dolor Aliquam Quia', 'SKU-0688-WHI', 354.33, 3, 1062.99, '2026-11-29 02:58:27', '2026-11-29 02:58:27'),
(5, 2, 13, 'Ut Quos Quis', 'SKU-9134-GNG', 218.26, 1, 218.26, '2026-11-29 02:58:27', '2026-11-29 02:58:27'),
(6, 2, 18, 'Iste Cum Est', 'SKU-5831-LTS', 34.88, 1, 34.88, '2026-11-29 02:58:27', '2026-11-29 02:58:27'),
(7, 3, 16, 'Aut Velit Qui', 'SKU-0300-GTX', 199.35, 2, 398.70, '2026-11-29 02:58:27', '2026-11-29 02:58:27'),
(8, 3, 20, 'Aut Molestiae Quis', 'SKU-7057-EAV', 221.56, 1, 221.56, '2026-11-29 02:58:27', '2026-11-29 02:58:27'),
(9, 3, 21, 'Quos Facilis Asperiores', 'SKU-2665-DSN', 58.89, 3, 176.67, '2026-11-29 02:58:27', '2026-11-29 02:58:27'),
(10, 4, 5, 'In Quia Officiis', 'SKU-5209-AIV', 234.83, 3, 704.49, '2026-11-29 02:58:27', '2026-11-29 02:58:27'),
(11, 4, 8, 'Quasi Inventore Quas', 'SKU-7650-JBF', 336.93, 3, 1010.79, '2026-11-29 02:58:27', '2026-11-29 02:58:27'),
(12, 4, 15, 'Assumenda Ducimus Enim', 'SKU-1285-UYD', 187.96, 1, 187.96, '2026-11-29 02:58:27', '2026-11-29 02:58:27'),
(13, 5, 13, 'Ut Quos Quis', 'SKU-9134-GNG', 218.26, 2, 436.52, '2026-11-29 02:58:27', '2026-11-29 02:58:27'),
(14, 5, 14, 'Dolor Eum Est', 'SKU-1679-SXS', 122.40, 2, 244.80, '2026-11-29 02:58:27', '2026-11-29 02:58:27'),
(15, 5, 22, 'Assumenda Temporibus Sit', 'SKU-5665-KSZ', 233.66, 3, 700.98, '2026-11-29 02:58:27', '2026-11-29 02:58:27'),
(16, 6, 2, 'Mechanical Keyboard', 'SKU-KEYB-001', 89.50, 1, 89.50, '2026-11-29 02:58:27', '2026-11-29 02:58:27'),
(17, 6, 18, 'Iste Cum Est', 'SKU-5831-LTS', 34.88, 1, 34.88, '2026-11-29 02:58:27', '2026-11-29 02:58:27'),
(18, 6, 22, 'Assumenda Temporibus Sit', 'SKU-5665-KSZ', 233.66, 3, 700.98, '2026-11-29 02:58:27', '2026-11-29 02:58:27'),
(19, 7, 28, 'WEEE Monitor', 'SKU-MON-WEEE', 100.00, 10, 1000.00, '2026-11-29 10:28:43', '2026-11-29 10:28:43');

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
-- Table structure for table `payments`
--

CREATE TABLE `payments` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `order_id` bigint(20) UNSIGNED NOT NULL,
  `transaction_id` varchar(191) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `personal_access_tokens`
--

CREATE TABLE `personal_access_tokens` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `tokenable_type` varchar(255) NOT NULL,
  `tokenable_id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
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
(1, 'App\\Models\\User', 1, 'api-token', '458d6ce65e76b2adb489ebcfed0922c29d1fa2ffcfe782b460140f34e6cc18d9', '[\"admin\"]', '2026-11-29 10:23:43', NULL, '2026-11-29 10:21:13', '2026-11-29 10:23:43'),
(2, 'App\\Models\\User', 2, 'api-token', 'f11ddcc6ba8377278ec5e726ba0629025bb9a0a09a9a8260fb9c7643ac4d3f32', '[\"customer\"]', NULL, NULL, '2026-11-29 10:21:37', '2026-11-29 10:21:37'),
(3, 'App\\Models\\User', 2, 'api-token', '2e95ffab225e4fefee0ffc5b79afd47859def9740999ca6baace0a3a94dd3574', '[\"customer\"]', '2026-11-29 10:29:51', NULL, '2026-11-29 10:22:16', '2026-11-29 10:29:51');

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `sku` varchar(64) NOT NULL,
  `price` decimal(10,2) UNSIGNED NOT NULL,
  `stock_quantity` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `status` varchar(20) NOT NULL DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`id`, `name`, `sku`, `price`, `stock_quantity`, `status`, `created_at`, `updated_at`, `deleted_at`) VALUES
(1, 'Wireless Mouse', 'SKU-MOUSE-001', 25.99, 50, 'active', '2026-11-29 02:58:27', '2026-11-29 02:58:27', NULL),
(2, 'Mechanical Keyboard', 'SKU-KEYB-001', 89.50, 19, 'active', '2026-11-29 02:58:27', '2026-11-29 02:58:27', NULL),
(3, 'USB-C Hub', 'SKU-HUB-001', 45.00, 1, 'active', '2026-11-29 02:58:27', '2026-11-29 02:58:27', NULL),
(4, 'Legacy VGA Cable', 'SKU-VGA-001', 5.00, 10, 'inactive', '2026-11-29 02:58:27', '2026-11-29 02:58:27', NULL),
(5, 'In Quia Officiis', 'SKU-5209-AIV', 234.83, 47, 'active', '2026-11-29 02:58:27', '2026-11-29 02:58:27', NULL),
(6, 'Quibusdam Similique Commodi', 'SKU-5684-TYY', 323.69, 43, 'active', '2026-11-29 02:58:27', '2026-11-29 02:58:27', NULL),
(7, 'Accusamus Delectus Autem', 'SKU-1945-PXM', 102.77, 42, 'active', '2026-11-29 02:58:27', '2026-11-29 02:58:27', NULL),
(8, 'Quasi Inventore Quas', 'SKU-7650-JBF', 336.93, 69, 'active', '2026-11-29 02:58:27', '2026-11-29 02:58:27', NULL),
(9, 'Consequatur Aliquam Dicta', 'SKU-1823-RTP', 10.83, 71, 'active', '2026-11-29 02:58:27', '2026-11-29 02:58:27', NULL),
(10, 'Voluptatum Aliquam Temporibus', 'SKU-2234-FJC', 115.47, 50, 'active', '2026-11-29 02:58:27', '2026-11-29 02:58:27', NULL),
(11, 'Dolor Aliquam Quia', 'SKU-0688-WHI', 354.33, 23, 'active', '2026-11-29 02:58:27', '2026-11-29 02:58:27', NULL),
(12, 'Vel Et Facere', 'SKU-1745-JKU', 318.45, 48, 'active', '2026-11-29 02:58:27', '2026-11-29 02:58:27', NULL),
(13, 'Ut Quos Quis', 'SKU-9134-GNG', 218.26, 37, 'active', '2026-11-29 02:58:27', '2026-11-29 02:58:27', NULL),
(14, 'Dolor Eum Est', 'SKU-1679-SXS', 122.40, 43, 'active', '2026-11-29 02:58:27', '2026-11-29 02:58:27', NULL),
(15, 'Assumenda Ducimus Enim', 'SKU-1285-UYD', 187.96, 28, 'active', '2026-11-29 02:58:27', '2026-11-29 02:58:27', NULL),
(16, 'Aut Velit Qui', 'SKU-0300-GTX', 199.35, 38, 'active', '2026-11-29 02:58:27', '2026-11-29 02:58:27', NULL),
(17, 'Voluptas Sequi Et', 'SKU-3528-YJF', 346.10, 30, 'active', '2026-11-29 02:58:27', '2026-11-29 02:58:27', NULL),
(18, 'Iste Cum Est', 'SKU-5831-LTS', 34.88, 59, 'active', '2026-11-29 02:58:27', '2026-11-29 02:58:27', NULL),
(19, 'Et Voluptatum Nostrum', 'SKU-9122-KER', 10.26, 21, 'active', '2026-11-29 02:58:27', '2026-11-29 02:58:27', NULL),
(20, 'Aut Molestiae Quis', 'SKU-7057-EAV', 221.56, 97, 'active', '2026-11-29 02:58:27', '2026-11-29 02:58:27', NULL),
(21, 'Quos Facilis Asperiores', 'SKU-2665-DSN', 58.89, 68, 'active', '2026-11-29 02:58:27', '2026-11-29 02:58:27', NULL),
(22, 'Assumenda Temporibus Sit', 'SKU-5665-KSZ', 233.66, 30, 'active', '2026-11-29 02:58:27', '2026-11-29 02:58:27', NULL),
(23, 'Dolorum Velit Soluta', 'SKU-0284-JLS', 148.66, 77, 'active', '2026-11-29 02:58:27', '2026-11-29 02:58:27', NULL),
(24, 'Necessitatibus Deleniti Amet', 'SKU-6799-NQO', 359.07, 66, 'active', '2026-11-29 02:58:27', '2026-11-29 02:58:27', NULL),
(25, 'Explicabo Nostrum Rerum', 'SKU-6940-RJG', 224.91, 83, 'inactive', '2026-11-29 02:58:27', '2026-11-29 02:58:27', NULL),
(26, 'Quos Veritatis Nesciunt', 'SKU-2893-OJP', 226.21, 70, 'inactive', '2026-11-29 02:58:27', '2026-11-29 02:58:27', NULL),
(27, 'Id Repudiandae Eius', 'SKU-5818-LVW', 142.11, 32, 'inactive', '2026-11-29 02:58:27', '2026-11-29 02:58:27', NULL),
(28, 'WEEE Monitor', 'SKU-MON-WEEE', 100.00, 5, 'active', '2026-11-29 10:23:43', '2026-11-29 10:28:43', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `role` varchar(20) NOT NULL DEFAULT 'customer',
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `remember_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `role`, `email_verified_at`, `password`, `remember_token`, `created_at`, `updated_at`) VALUES
(1, 'Admin User', 'admin@example.com', 'admin', '2026-11-29 02:58:26', '$2y$12$FalRCT8Urv45x1c0a49tg.lENxN0CvgGJT/bx8Qgrzh0i0mLu3t5K', 'eiGbKReANp', '2026-11-29 02:58:27', '2026-11-29 02:58:27'),
(2, 'Customer One', 'customer1@example.com', 'customer', '2026-11-29 02:58:27', '$2y$12$QVSxBSpbaSXOEDsp5DWMdeD9JPu86MYtdGVctVTyd0XMM2VQwRec2', 'PwlUcR6sYG', '2026-11-29 02:58:27', '2026-11-29 02:58:27'),
(3, 'Customer Two', 'customer2@example.com', 'customer', '2026-11-29 02:58:27', '$2y$12$YWviGQ1SKr5trB.8DXFFgecMSyi1NDgZHB8sHG8.PbogyEN0paoO2', 'XTzoHKXkyi', '2026-11-29 02:58:27', '2026-11-29 02:58:27');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `failed_jobs`
--
ALTER TABLE `failed_jobs`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`);

--
-- Indexes for table `jobs`
--
ALTER TABLE `jobs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `jobs_queue_index` (`queue`);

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
  ADD KEY `orders_user_id_created_at_index` (`user_id`,`created_at`),
  ADD KEY `orders_status_created_at_index` (`status`,`created_at`);

--
-- Indexes for table `order_items`
--
ALTER TABLE `order_items`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `order_items_order_id_product_id_unique` (`order_id`,`product_id`),
  ADD KEY `order_items_product_id_quantity_index` (`product_id`,`quantity`);

--
-- Indexes for table `password_reset_tokens`
--
ALTER TABLE `password_reset_tokens`
  ADD PRIMARY KEY (`email`);

--
-- Indexes for table `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `payments_transaction_id_unique` (`transaction_id`),
  ADD KEY `payments_order_id_index` (`order_id`);

--
-- Indexes for table `personal_access_tokens`
--
ALTER TABLE `personal_access_tokens`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `personal_access_tokens_token_unique` (`token`),
  ADD KEY `personal_access_tokens_tokenable_type_tokenable_id_index` (`tokenable_type`,`tokenable_id`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `products_sku_unique` (`sku`),
  ADD KEY `products_name_index` (`name`),
  ADD KEY `products_status_deleted_at_index` (`status`,`deleted_at`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `users_email_unique` (`email`),
  ADD KEY `users_role_index` (`role`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `failed_jobs`
--
ALTER TABLE `failed_jobs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `jobs`
--
ALTER TABLE `jobs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `migrations`
--
ALTER TABLE `migrations`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `order_items`
--
ALTER TABLE `order_items`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- AUTO_INCREMENT for table `payments`
--
ALTER TABLE `payments`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `personal_access_tokens`
--
ALTER TABLE `personal_access_tokens`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=29;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `orders_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `order_items`
--
ALTER TABLE `order_items`
  ADD CONSTRAINT `order_items_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `order_items_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`);

--
-- Constraints for table `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `payments_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
