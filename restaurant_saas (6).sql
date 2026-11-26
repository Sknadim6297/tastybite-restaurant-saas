-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Nov 26, 2026 at 09:42 AM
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
-- Database: `restaurant_saas`
--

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
('laravel_cache_bcc4d075b29b88384f4d986a63b2cba2', 'i:1;', 1793005610),
('laravel_cache_bcc4d075b29b88384f4d986a63b2cba2:timer', 'i:1793005610;', 1793005610);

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
-- Table structure for table `inventory_adjustments`
--

CREATE TABLE `inventory_adjustments` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `restaurant_id` bigint(20) UNSIGNED NOT NULL,
  `inventory_item_id` bigint(20) UNSIGNED NOT NULL,
  `location_id` bigint(20) UNSIGNED NOT NULL,
  `movement_id` bigint(20) UNSIGNED DEFAULT NULL,
  `performed_by` bigint(20) UNSIGNED DEFAULT NULL,
  `adjustment_number` varchar(32) NOT NULL,
  `expected_quantity` decimal(18,6) NOT NULL,
  `actual_quantity` decimal(18,6) NOT NULL,
  `difference` decimal(18,6) NOT NULL,
  `reason` varchar(32) NOT NULL,
  `idempotency_key` varchar(120) NOT NULL,
  `adjusted_at` datetime NOT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `inventory_categories`
--

CREATE TABLE `inventory_categories` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `restaurant_id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `status` varchar(16) NOT NULL DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `inventory_items`
--

CREATE TABLE `inventory_items` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `restaurant_id` bigint(20) UNSIGNED NOT NULL,
  `category_id` bigint(20) UNSIGNED NOT NULL,
  `base_unit_id` bigint(20) UNSIGNED NOT NULL,
  `purchase_unit_id` bigint(20) UNSIGNED DEFAULT NULL,
  `consumption_unit_id` bigint(20) UNSIGNED DEFAULT NULL,
  `preferred_vendor_id` bigint(20) UNSIGNED DEFAULT NULL,
  `default_location_id` bigint(20) UNSIGNED DEFAULT NULL,
  `item_code` varchar(24) NOT NULL,
  `name` varchar(180) NOT NULL,
  `sku` varchar(80) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `reorder_level` decimal(18,6) NOT NULL DEFAULT 0.000000,
  `reorder_quantity` decimal(18,6) NOT NULL DEFAULT 0.000000,
  `standard_cost` decimal(18,6) NOT NULL DEFAULT 0.000000,
  `tax_rate` decimal(5,2) NOT NULL DEFAULT 0.00,
  `track_expiry` tinyint(1) NOT NULL DEFAULT 0,
  `track_batches` tinyint(1) NOT NULL DEFAULT 0,
  `status` varchar(16) NOT NULL DEFAULT 'active',
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `inventory_item_batches`
--

CREATE TABLE `inventory_item_batches` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `restaurant_id` bigint(20) UNSIGNED NOT NULL,
  `inventory_item_id` bigint(20) UNSIGNED NOT NULL,
  `location_id` bigint(20) UNSIGNED NOT NULL,
  `vendor_id` bigint(20) UNSIGNED DEFAULT NULL,
  `batch_number` varchar(80) NOT NULL,
  `manufactured_at` date DEFAULT NULL,
  `expires_at` date DEFAULT NULL,
  `received_quantity` decimal(18,6) NOT NULL,
  `available_quantity` decimal(18,6) NOT NULL,
  `unit_cost` decimal(18,6) NOT NULL DEFAULT 0.000000,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `inventory_locations`
--

CREATE TABLE `inventory_locations` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `restaurant_id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL,
  `code` varchar(24) NOT NULL,
  `description` text DEFAULT NULL,
  `status` varchar(16) NOT NULL DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `inventory_movements`
--

CREATE TABLE `inventory_movements` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `restaurant_id` bigint(20) UNSIGNED NOT NULL,
  `inventory_item_id` bigint(20) UNSIGNED NOT NULL,
  `location_id` bigint(20) UNSIGNED NOT NULL,
  `batch_id` bigint(20) UNSIGNED DEFAULT NULL,
  `performed_by` bigint(20) UNSIGNED DEFAULT NULL,
  `reversal_of_id` bigint(20) UNSIGNED DEFAULT NULL,
  `movement_number` varchar(32) NOT NULL,
  `movement_type` varchar(32) NOT NULL,
  `reason` varchar(64) DEFAULT NULL,
  `quantity_in` decimal(18,6) NOT NULL DEFAULT 0.000000,
  `quantity_out` decimal(18,6) NOT NULL DEFAULT 0.000000,
  `balance_after` decimal(18,6) NOT NULL,
  `unit_cost` decimal(18,6) NOT NULL DEFAULT 0.000000,
  `value` decimal(18,6) NOT NULL DEFAULT 0.000000,
  `source_type` varchar(64) DEFAULT NULL,
  `source_id` bigint(20) UNSIGNED DEFAULT NULL,
  `source_line_id` bigint(20) UNSIGNED DEFAULT NULL,
  `idempotency_key` varchar(120) NOT NULL,
  `reference` varchar(120) DEFAULT NULL,
  `occurred_at` datetime NOT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `inventory_settings`
--

CREATE TABLE `inventory_settings` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `restaurant_id` bigint(20) UNSIGNED NOT NULL,
  `default_location_id` bigint(20) UNSIGNED DEFAULT NULL,
  `expiry_warning_days` smallint(5) UNSIGNED NOT NULL DEFAULT 30,
  `deduction_event` varchar(24) NOT NULL DEFAULT 'sale_completed',
  `allow_negative_stock` tinyint(1) NOT NULL DEFAULT 0,
  `valuation_method` varchar(24) NOT NULL DEFAULT 'weighted_average',
  `consume_recipes` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `low_stock_alerts_enabled` tinyint(1) NOT NULL DEFAULT 1,
  `expiry_alerts_enabled` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `inventory_stock_balances`
--

CREATE TABLE `inventory_stock_balances` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `restaurant_id` bigint(20) UNSIGNED NOT NULL,
  `inventory_item_id` bigint(20) UNSIGNED NOT NULL,
  `location_id` bigint(20) UNSIGNED NOT NULL,
  `quantity` decimal(18,6) NOT NULL DEFAULT 0.000000,
  `average_unit_cost` decimal(18,6) NOT NULL DEFAULT 0.000000,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `inventory_stock_counts`
--

CREATE TABLE `inventory_stock_counts` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `restaurant_id` bigint(20) UNSIGNED NOT NULL,
  `location_id` bigint(20) UNSIGNED NOT NULL,
  `created_by` bigint(20) UNSIGNED DEFAULT NULL,
  `posted_by` bigint(20) UNSIGNED DEFAULT NULL,
  `count_number` varchar(32) NOT NULL,
  `status` varchar(16) NOT NULL DEFAULT 'draft',
  `idempotency_key` varchar(120) NOT NULL,
  `counted_at` datetime NOT NULL,
  `posted_at` datetime DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `inventory_stock_count_items`
--

CREATE TABLE `inventory_stock_count_items` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `restaurant_id` bigint(20) UNSIGNED NOT NULL,
  `stock_count_id` bigint(20) UNSIGNED NOT NULL,
  `inventory_item_id` bigint(20) UNSIGNED NOT NULL,
  `expected_quantity` decimal(18,6) NOT NULL,
  `actual_quantity` decimal(18,6) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `inventory_stock_transfers`
--

CREATE TABLE `inventory_stock_transfers` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `restaurant_id` bigint(20) UNSIGNED NOT NULL,
  `inventory_item_id` bigint(20) UNSIGNED NOT NULL,
  `source_location_id` bigint(20) UNSIGNED NOT NULL,
  `destination_location_id` bigint(20) UNSIGNED NOT NULL,
  `performed_by` bigint(20) UNSIGNED DEFAULT NULL,
  `transfer_number` varchar(32) NOT NULL,
  `idempotency_key` varchar(120) NOT NULL,
  `quantity` decimal(18,6) NOT NULL,
  `transferred_at` datetime NOT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `inventory_units`
--

CREATE TABLE `inventory_units` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `restaurant_id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(80) NOT NULL,
  `abbreviation` varchar(16) NOT NULL,
  `dimension` varchar(32) NOT NULL,
  `status` varchar(16) NOT NULL DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `inventory_unit_conversions`
--

CREATE TABLE `inventory_unit_conversions` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `restaurant_id` bigint(20) UNSIGNED NOT NULL,
  `from_unit_id` bigint(20) UNSIGNED NOT NULL,
  `to_unit_id` bigint(20) UNSIGNED NOT NULL,
  `factor` decimal(18,9) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `inventory_vendor_item_mappings`
--

CREATE TABLE `inventory_vendor_item_mappings` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `restaurant_id` bigint(20) UNSIGNED NOT NULL,
  `purchase_order_item_id` bigint(20) UNSIGNED NOT NULL,
  `inventory_item_id` bigint(20) UNSIGNED NOT NULL,
  `location_id` bigint(20) UNSIGNED NOT NULL,
  `unit_id` bigint(20) UNSIGNED NOT NULL,
  `base_quantity_per_unit` decimal(18,9) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `inventory_wastage_records`
--

CREATE TABLE `inventory_wastage_records` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `restaurant_id` bigint(20) UNSIGNED NOT NULL,
  `inventory_item_id` bigint(20) UNSIGNED NOT NULL,
  `location_id` bigint(20) UNSIGNED NOT NULL,
  `batch_id` bigint(20) UNSIGNED DEFAULT NULL,
  `movement_id` bigint(20) UNSIGNED DEFAULT NULL,
  `recorded_by` bigint(20) UNSIGNED DEFAULT NULL,
  `wastage_number` varchar(32) NOT NULL,
  `quantity` decimal(18,6) NOT NULL,
  `cost` decimal(18,6) NOT NULL DEFAULT 0.000000,
  `reason` varchar(32) NOT NULL,
  `idempotency_key` varchar(120) NOT NULL,
  `wasted_at` datetime NOT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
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
-- Table structure for table `menu_recipes`
--

CREATE TABLE `menu_recipes` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `restaurant_id` bigint(20) UNSIGNED NOT NULL,
  `menu_item_id` bigint(20) UNSIGNED NOT NULL,
  `version` int(10) UNSIGNED NOT NULL,
  `yield_quantity` decimal(18,6) NOT NULL DEFAULT 1.000000,
  `is_active` tinyint(1) NOT NULL DEFAULT 0,
  `preparation_notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `menu_recipe_ingredients`
--

CREATE TABLE `menu_recipe_ingredients` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `restaurant_id` bigint(20) UNSIGNED NOT NULL,
  `menu_recipe_id` bigint(20) UNSIGNED NOT NULL,
  `inventory_item_id` bigint(20) UNSIGNED NOT NULL,
  `unit_id` bigint(20) UNSIGNED NOT NULL,
  `quantity` decimal(18,6) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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
(1, '0001_01_01_000000_create_users_table', 1),
(2, '0001_01_01_000001_create_cache_table', 1),
(3, '0001_01_01_000002_create_jobs_table', 1),
(4, '2026_10_13_000000_create_super_admin_tables', 1),
(5, '2026_10_13_000001_create_restaurants_and_update_users_table', 1),
(6, '2026_10_13_000002_create_restaurant_audit_logs_table', 1),
(7, '2026_10_13_000003_create_subscription_management_tables', 1),
(8, '2026_10_13_000004_add_last_login_at_to_users_table', 1),
(9, '2026_10_13_000005_create_manual_payment_tables', 1),
(10, '2026_10_13_000006_create_super_admin_platform_feature_tables', 1),
(11, '2026_10_13_000007_create_feature_management_tables', 1),
(12, '2026_10_13_000008_create_support_ticket_tables', 1),
(13, '2026_10_13_000009_create_subscription_invoices_table', 1),
(14, '2026_10_13_000010_add_restaurant_approval_workflow', 1),
(15, '2026_10_13_000011_create_platform_announcements_tables', 1),
(16, '2026_10_13_000012_create_support_access_request_tables', 1),
(17, '2026_10_13_000013_create_restaurant_pos_menu_tables', 1),
(18, '2026_10_14_000001_add_icon_and_image_path_to_restaurant_menu_categories_table', 1),
(19, '2026_10_14_000002_add_logo_path_to_restaurants_table', 1),
(20, '2026_10_22_000001_add_mobile_to_users_table', 2),
(21, '2026_10_22_000002_add_timed_support_access_to_requests', 3),
(22, '2026_10_22_000002_create_vendor_management_tables', 4),
(23, '2026_10_22_000003_create_inventory_management_tables', 5),
(24, '2026_10_22_000004_add_alert_flags_to_inventory_settings_table', 6),
(25, '2026_10_23_000001_extend_restaurant_pos_orders_for_management', 6),
(26, '2026_10_23_000002_create_restaurant_table_management', 7),
(27, '2026_10_23_000003_add_group_id_to_restaurant_table_occupancies', 8),
(28, '2026_10_26_000001_add_pos_invoices_kots_and_payment_details', 9);

-- --------------------------------------------------------

--
-- Table structure for table `password_reset_tokens`
--

CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) NOT NULL,
  `token` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `password_reset_tokens`
--

INSERT INTO `password_reset_tokens` (`email`, `token`, `created_at`) VALUES
('owner@example.com', '$2y$12$Xt9SPsUiZUvgtTY3ZdjMHORzKACaZ0huWAnHPywbADNBQyEn2tgm.', '2026-10-14 06:02:40'),
('rahul@gmail.com', '$2y$12$Wo8qVPMfekqOyxtOM5uJNeesFxASF3Rgh9TslCunrvq30QZ217nHG', '2026-10-21 23:34:29'),
('sknadimsk8509@gmail.com', '$2y$12$mW1MmnTEqS8IjmKGQ45MP.XU0r1.8DVNTyYT2szITWNW31MCXm6.6', '2026-10-14 23:33:13');

-- --------------------------------------------------------

--
-- Table structure for table `platform_announcements`
--

CREATE TABLE `platform_announcements` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `created_by` bigint(20) UNSIGNED DEFAULT NULL,
  `title` varchar(180) NOT NULL,
  `body` text NOT NULL,
  `audience` varchar(20) NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'draft',
  `published_at` timestamp NULL DEFAULT NULL,
  `expires_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `platform_announcement_restaurants`
--

CREATE TABLE `platform_announcement_restaurants` (
  `platform_announcement_id` bigint(20) UNSIGNED NOT NULL,
  `restaurant_id` bigint(20) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `platform_settings`
--

CREATE TABLE `platform_settings` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `group` varchar(40) NOT NULL,
  `key` varchar(80) NOT NULL,
  `value` longtext NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `platform_settings`
--

INSERT INTO `platform_settings` (`id`, `group`, `key`, `value`, `created_at`, `updated_at`) VALUES
(1, 'general', 'general.platform_name', '\"TastyBite\"', '2026-10-15 00:13:19', '2026-10-15 00:13:19'),
(2, 'general', 'general.support_email', '\"info@jeepci.com\"', '2026-10-15 00:13:19', '2026-10-15 00:13:19'),
(3, 'general', 'general.support_phone', '\"1234567890\"', '2026-10-15 00:13:19', '2026-10-15 00:13:37'),
(4, 'general', 'general.timezone', '\"Asia\\/Kolkata\"', '2026-10-15 00:13:19', '2026-10-15 00:13:19'),
(5, 'general', 'general.currency', '\"INR\"', '2026-10-15 00:13:19', '2026-10-15 00:13:19'),
(6, 'general', 'general.date_format', '\"M j, Y\"', '2026-10-15 00:13:19', '2026-10-15 00:13:19'),
(7, 'subscription', 'subscription.expiry_reminder_days', '[7,3,1]', '2026-10-15 00:13:48', '2026-10-15 00:13:48'),
(8, 'subscription', 'subscription.expiry_alerts_enabled', 'true', '2026-10-15 00:13:48', '2026-10-15 00:13:51'),
(9, 'payment', 'payment.currency', '\"INR\"', '2026-10-15 00:14:03', '2026-10-15 00:14:03'),
(10, 'payment', 'payment.instructions', 'null', '2026-10-15 00:14:03', '2026-10-15 00:14:03'),
(11, 'payment', 'payment.allowed_methods', '[\"cash\",\"bank_transfer\",\"upi\"]', '2026-10-15 00:14:03', '2026-10-15 00:14:03'),
(12, 'payment', 'payment.manual_enabled', 'true', '2026-10-15 00:14:03', '2026-10-15 00:14:03'),
(13, 'payment', 'payment.proof_required', 'true', '2026-10-15 00:14:03', '2026-10-15 00:14:03');

-- --------------------------------------------------------

--
-- Table structure for table `restaurants`
--

CREATE TABLE `restaurants` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `email` varchar(255) DEFAULT NULL,
  `phone` varchar(255) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `status` varchar(30) NOT NULL DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `approval_status` varchar(32) NOT NULL DEFAULT 'approved',
  `logo_path` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `restaurants`
--

INSERT INTO `restaurants` (`id`, `name`, `slug`, `email`, `phone`, `address`, `status`, `created_at`, `updated_at`, `approval_status`, `logo_path`) VALUES
(1, 'Royal Bengal Kitchen', 'royal-bengal-kitchen', 'restaurant@example.com', '9876543210', '45, Prince Anwar Shah Road, Kolkata, West Bengal 700033', 'active', '2026-10-14 06:02:40', '2026-10-14 06:06:01', 'approved', NULL),
(2, 'Test resturent', 'test-restaurant', 'sknadimsk8509@gmail.com', '9876543210', 'BOHIC', 'active', '2026-10-14 23:21:01', '2026-10-22 00:27:05', 'approved', 'restaurant-branding/2/Qs2qi9s66Xfc24JmoCjX2F2l2XfOD4tQpj4bg2sh.jpg'),
(11, 'The Saffron Table', 'demo-tb-2026-saffron-table', 'restaurant.09@demo-tb-2026.example.test', '+91-90000-2008', 'Sample address for local demo data.', 'active', '2026-10-15 00:59:13', '2026-10-15 00:59:13', 'approved', NULL),
(18, 'Restaurant name', 'restaurant-slug', 'restaurant@gmail.com', '9332016918', 'AddressAddressAddressAddress', 'active', '2026-10-21 23:34:28', '2026-10-21 23:34:28', 'approved', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `restaurant_announcement_reads`
--

CREATE TABLE `restaurant_announcement_reads` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `platform_announcement_id` bigint(20) UNSIGNED NOT NULL,
  `restaurant_id` bigint(20) UNSIGNED NOT NULL,
  `read_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `restaurant_approval_history`
--

CREATE TABLE `restaurant_approval_history` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `restaurant_id` bigint(20) UNSIGNED NOT NULL,
  `actor_id` bigint(20) UNSIGNED DEFAULT NULL,
  `previous_status` varchar(32) DEFAULT NULL,
  `new_status` varchar(32) NOT NULL,
  `reason` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `restaurant_audit_logs`
--

CREATE TABLE `restaurant_audit_logs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `actor_id` bigint(20) UNSIGNED DEFAULT NULL,
  `actor_type` varchar(255) NOT NULL DEFAULT 'super_admin',
  `action` varchar(255) NOT NULL,
  `target_type` varchar(255) NOT NULL,
  `target_id` bigint(20) UNSIGNED DEFAULT NULL,
  `details` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`details`)),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `restaurant_id` bigint(20) UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `restaurant_audit_logs`
--

INSERT INTO `restaurant_audit_logs` (`id`, `actor_id`, `actor_type`, `action`, `target_type`, `target_id`, `details`, `created_at`, `updated_at`, `ip_address`, `restaurant_id`) VALUES
(1, NULL, 'guest', 'super_admin_login_failed', 'super_admin', NULL, '{\"account_fingerprint\":\"523416198ea58fb4cde92a714d48fd777e3f971ff1d844bb2079eb889d394a23\"}', '2026-10-14 05:56:57', '2026-10-14 05:56:57', '127.0.0.1', NULL),
(2, NULL, 'guest', 'super_admin_login_failed', 'super_admin', NULL, '{\"account_fingerprint\":\"523416198ea58fb4cde92a714d48fd777e3f971ff1d844bb2079eb889d394a23\"}', '2026-10-14 05:57:09', '2026-10-14 05:57:09', '127.0.0.1', NULL),
(3, NULL, 'guest', 'super_admin_login_failed', 'super_admin', NULL, '{\"account_fingerprint\":\"523416198ea58fb4cde92a714d48fd777e3f971ff1d844bb2079eb889d394a23\"}', '2026-10-14 05:57:22', '2026-10-14 05:57:22', '127.0.0.1', NULL),
(4, NULL, 'guest', 'super_admin_login_failed', 'super_admin', NULL, '{\"account_fingerprint\":\"523416198ea58fb4cde92a714d48fd777e3f971ff1d844bb2079eb889d394a23\"}', '2026-10-14 05:58:41', '2026-10-14 05:58:41', '127.0.0.1', NULL),
(5, NULL, 'guest', 'super_admin_login_failed', 'super_admin', NULL, '{\"account_fingerprint\":\"523416198ea58fb4cde92a714d48fd777e3f971ff1d844bb2079eb889d394a23\"}', '2026-10-14 05:58:53', '2026-10-14 05:58:53', '127.0.0.1', NULL),
(6, 1, 'super_admin', 'super_admin_login', 'super_admin', 1, '[]', '2026-10-14 06:01:27', '2026-10-14 06:01:27', '127.0.0.1', NULL),
(7, 1, 'super_admin', 'restaurant_created', 'restaurant', 1, '{\"restaurant_name\":\"Royal Bengal Kitchen\",\"owner_email\":\"owner@example.com\"}', '2026-10-14 06:02:40', '2026-10-14 06:02:40', '127.0.0.1', 1),
(8, 1, 'super_admin', 'owner_setup_link_sent', 'restaurant_user', 1, '{\"mailer\":\"smtp\",\"result\":\"accepted_by_transport\"}', '2026-10-14 06:02:47', '2026-10-14 06:02:47', '127.0.0.1', 1),
(9, 1, 'super_admin', 'restaurant_suspended', 'restaurant', 1, '{\"from\":\"active\",\"to\":\"suspended\"}', '2026-10-14 06:05:48', '2026-10-14 06:05:48', '127.0.0.1', 1),
(10, 1, 'super_admin', 'restaurant_reactivated', 'restaurant', 1, '{\"from\":\"suspended\",\"to\":\"active\"}', '2026-10-14 06:06:01', '2026-10-14 06:06:01', '127.0.0.1', 1),
(11, 1, 'super_admin', 'owner_disabled', 'restaurant_user', 1, '{\"restaurant_id\":1,\"from\":\"active\",\"to\":\"inactive\"}', '2026-10-14 06:07:19', '2026-10-14 06:07:19', '127.0.0.1', 1),
(12, 1, 'super_admin', 'owner_enabled', 'restaurant_user', 1, '{\"restaurant_id\":1,\"from\":\"inactive\",\"to\":\"active\"}', '2026-10-14 06:07:22', '2026-10-14 06:07:22', '127.0.0.1', 1),
(13, 1, 'super_admin', 'subscription_plan_created', 'subscription_plan', 1, '{\"plan_code\":\"STARTER\",\"plan_name\":\"Starter Plan\"}', '2026-10-14 06:09:45', '2026-10-14 06:09:45', '127.0.0.1', NULL),
(14, 1, 'super_admin', 'payment_recorded', 'subscription_payment', 1, '{\"restaurant_id\":\"1\",\"amount\":\"499.00\",\"currency\":\"INR\",\"payment_method\":\"upi\",\"status\":\"pending\"}', '2026-10-14 06:12:57', '2026-10-14 06:12:57', '127.0.0.1', 1),
(15, 1, 'super_admin', 'payment_approved', 'subscription_payment', 1, '{\"subscription_id\":2,\"amount\":\"499.00\",\"currency\":\"INR\"}', '2026-10-14 06:13:02', '2026-10-14 06:13:02', '127.0.0.1', 1),
(16, NULL, 'guest', 'restaurant_login_failed', 'restaurant_user', NULL, '{\"account_fingerprint\":\"f7765c4e7c6362569663b50983d60dba8a29624913cf96dcc4ecac2a2f7d76a3\"}', '2026-10-14 06:53:23', '2026-10-14 06:53:23', '127.0.0.1', NULL),
(17, NULL, 'guest', 'restaurant_login_failed', 'restaurant_user', NULL, '{\"account_fingerprint\":\"f7765c4e7c6362569663b50983d60dba8a29624913cf96dcc4ecac2a2f7d76a3\"}', '2026-10-14 06:53:39', '2026-10-14 06:53:39', '127.0.0.1', NULL),
(18, NULL, 'guest', 'restaurant_login_failed', 'restaurant_user', NULL, '{\"account_fingerprint\":\"f7765c4e7c6362569663b50983d60dba8a29624913cf96dcc4ecac2a2f7d76a3\"}', '2026-10-14 06:53:49', '2026-10-14 06:53:49', '127.0.0.1', NULL),
(19, NULL, 'guest', 'restaurant_login_failed', 'restaurant_user', NULL, '{\"account_fingerprint\":\"523416198ea58fb4cde92a714d48fd777e3f971ff1d844bb2079eb889d394a23\"}', '2026-10-14 06:59:50', '2026-10-14 06:59:50', '127.0.0.1', NULL),
(20, NULL, 'guest', 'restaurant_login_failed', 'restaurant_user', NULL, '{\"account_fingerprint\":\"523416198ea58fb4cde92a714d48fd777e3f971ff1d844bb2079eb889d394a23\"}', '2026-10-14 07:00:16', '2026-10-14 07:00:16', '127.0.0.1', NULL),
(21, NULL, 'guest', 'restaurant_login_failed', 'restaurant_user', NULL, '{\"account_fingerprint\":\"523416198ea58fb4cde92a714d48fd777e3f971ff1d844bb2079eb889d394a23\"}', '2026-10-14 07:01:00', '2026-10-14 07:01:00', '127.0.0.1', NULL),
(22, NULL, 'guest', 'restaurant_login_failed', 'restaurant_user', NULL, '{\"account_fingerprint\":\"1d6d96cc8dcfa2fdd14ba20d3c3b7f1a36b7c35dddabd633b7da06f947d7f844\"}', '2026-10-14 07:01:17', '2026-10-14 07:01:17', '127.0.0.1', NULL),
(23, NULL, 'guest', 'restaurant_login_failed', 'restaurant_user', NULL, '{\"account_fingerprint\":\"f7765c4e7c6362569663b50983d60dba8a29624913cf96dcc4ecac2a2f7d76a3\"}', '2026-10-14 07:01:35', '2026-10-14 07:01:35', '127.0.0.1', NULL),
(24, NULL, 'guest', 'restaurant_login_failed', 'restaurant_user', NULL, '{\"account_fingerprint\":\"1d6d96cc8dcfa2fdd14ba20d3c3b7f1a36b7c35dddabd633b7da06f947d7f844\"}', '2026-10-14 07:10:11', '2026-10-14 07:10:11', '127.0.0.1', NULL),
(25, NULL, 'guest', 'restaurant_login_failed', 'restaurant_user', NULL, '{\"account_fingerprint\":\"1d6d96cc8dcfa2fdd14ba20d3c3b7f1a36b7c35dddabd633b7da06f947d7f844\"}', '2026-10-14 07:10:21', '2026-10-14 07:10:21', '127.0.0.1', NULL),
(26, NULL, 'guest', 'restaurant_login_failed', 'restaurant_user', NULL, '{\"account_fingerprint\":\"1d6d96cc8dcfa2fdd14ba20d3c3b7f1a36b7c35dddabd633b7da06f947d7f844\"}', '2026-10-14 22:53:28', '2026-10-14 22:53:28', '127.0.0.1', NULL),
(27, NULL, 'guest', 'restaurant_login_failed', 'restaurant_user', NULL, '{\"account_fingerprint\":\"1d6d96cc8dcfa2fdd14ba20d3c3b7f1a36b7c35dddabd633b7da06f947d7f844\"}', '2026-10-14 23:03:29', '2026-10-14 23:03:29', '127.0.0.1', NULL),
(28, NULL, 'guest', 'restaurant_login_failed', 'restaurant_user', NULL, '{\"account_fingerprint\":\"1d6d96cc8dcfa2fdd14ba20d3c3b7f1a36b7c35dddabd633b7da06f947d7f844\"}', '2026-10-14 23:04:00', '2026-10-14 23:04:00', '127.0.0.1', NULL),
(29, NULL, 'guest', 'restaurant_login_failed', 'restaurant_user', NULL, '{\"account_fingerprint\":\"f7765c4e7c6362569663b50983d60dba8a29624913cf96dcc4ecac2a2f7d76a3\"}', '2026-10-14 23:04:16', '2026-10-14 23:04:16', '127.0.0.1', NULL),
(30, 1, 'super_admin', 'super_admin_login', 'super_admin', 1, '[]', '2026-10-14 23:18:25', '2026-10-14 23:18:25', '127.0.0.1', NULL),
(31, 1, 'super_admin', 'restaurant_created', 'restaurant', 2, '{\"restaurant_name\":\"Test resturent\",\"owner_email\":\"sknadimsk8509@gmail.com\"}', '2026-10-14 23:21:02', '2026-10-14 23:21:02', '127.0.0.1', 2),
(32, 1, 'super_admin', 'owner_setup_link_sent', 'restaurant_user', 2, '{\"mailer\":\"smtp\",\"result\":\"accepted_by_transport\"}', '2026-10-14 23:21:08', '2026-10-14 23:21:08', '127.0.0.1', 2),
(33, NULL, 'restaurant_owner', 'owner_login_success', 'restaurant_user', 2, '[]', '2026-10-14 23:21:52', '2026-10-14 23:21:52', '127.0.0.1', 2),
(34, NULL, 'restaurant_owner', 'owner_login_success', 'restaurant_user', 2, '[]', '2026-10-14 23:33:43', '2026-10-14 23:33:43', '127.0.0.1', 2),
(35, 1, 'super_admin', 'super_admin_login', 'super_admin', 1, '[]', '2026-10-14 23:44:49', '2026-10-14 23:44:49', '127.0.0.1', NULL),
(36, NULL, 'restaurant_owner', 'owner_login_success', 'restaurant_user', 2, '[]', '2026-10-14 23:54:48', '2026-10-14 23:54:48', '127.0.0.1', 2),
(37, 1, 'super_admin', 'payment_recorded', 'subscription_payment', 2, '{\"restaurant_id\":\"2\",\"amount\":\"499.00\",\"currency\":\"INR\",\"payment_method\":\"cash\",\"status\":\"pending\"}', '2026-10-15 00:00:52', '2026-10-15 00:00:52', '127.0.0.1', 2),
(38, 1, 'super_admin', 'payment_approved', 'subscription_payment', 2, '{\"subscription_id\":3,\"amount\":\"499.00\",\"currency\":\"INR\"}', '2026-10-15 00:01:11', '2026-10-15 00:01:11', '127.0.0.1', 2),
(39, 1, 'super_admin', 'platform_settings_updated', 'platform_settings', NULL, '{\"group\":\"general\",\"before\":{\"platform_name\":\"TastyBite\",\"support_email\":\"\",\"support_phone\":\"\",\"timezone\":\"Asia\\/Kolkata\",\"currency\":\"INR\",\"date_format\":\"M j, Y\"},\"after\":{\"platform_name\":\"TastyBite\",\"support_email\":\"info@jeepci.com\",\"support_phone\":null,\"timezone\":\"Asia\\/Kolkata\",\"currency\":\"INR\",\"date_format\":\"M j, Y\"}}', '2026-10-15 00:13:19', '2026-10-15 00:13:19', '127.0.0.1', NULL),
(40, 1, 'super_admin', 'platform_settings_updated', 'platform_settings', NULL, '{\"group\":\"general\",\"before\":{\"platform_name\":\"TastyBite\",\"support_email\":\"info@jeepci.com\",\"support_phone\":null,\"timezone\":\"Asia\\/Kolkata\",\"currency\":\"INR\",\"date_format\":\"M j, Y\"},\"after\":{\"platform_name\":\"TastyBite\",\"support_email\":\"info@jeepci.com\",\"support_phone\":\"1234567890\",\"timezone\":\"Asia\\/Kolkata\",\"currency\":\"INR\",\"date_format\":\"M j, Y\"}}', '2026-10-15 00:13:37', '2026-10-15 00:13:37', '127.0.0.1', NULL),
(41, 1, 'super_admin', 'platform_settings_updated', 'platform_settings', NULL, '{\"group\":\"subscription\",\"before\":{\"expiry_reminder_days\":[7,3,1],\"expiry_alerts_enabled\":true},\"after\":{\"expiry_reminder_days\":[7,3,1],\"expiry_alerts_enabled\":false}}', '2026-10-15 00:13:48', '2026-10-15 00:13:48', '127.0.0.1', NULL),
(42, 1, 'super_admin', 'platform_settings_updated', 'platform_settings', NULL, '{\"group\":\"subscription\",\"before\":{\"expiry_reminder_days\":[7,3,1],\"expiry_alerts_enabled\":false},\"after\":{\"expiry_reminder_days\":[7,3,1],\"expiry_alerts_enabled\":true}}', '2026-10-15 00:13:51', '2026-10-15 00:13:51', '127.0.0.1', NULL),
(43, 1, 'super_admin', 'platform_settings_updated', 'platform_settings', NULL, '{\"group\":\"payment\",\"before\":{\"manual_enabled\":true,\"currency\":\"INR\",\"allowed_methods\":[\"cash\",\"bank_transfer\",\"upi\",\"other\"],\"instructions\":\"\",\"proof_required\":false},\"after\":{\"manual_enabled\":true,\"currency\":\"INR\",\"allowed_methods\":[\"cash\",\"bank_transfer\",\"upi\"],\"instructions\":null,\"proof_required\":true}}', '2026-10-15 00:14:03', '2026-10-15 00:14:03', '127.0.0.1', NULL),
(44, 1, 'super_admin', 'saas_feature_access_updated', 'saas_feature', 1, '{\"feature_code\":\"pos\",\"before\":{\"enabled\":true,\"plans\":{\"1\":{\"enabled\":false,\"limit\":null,\"created_at\":null}}},\"after\":{\"enabled\":true,\"plans\":{\"1\":{\"enabled\":true,\"limit\":null}}}}', '2026-10-15 00:26:22', '2026-10-15 00:26:22', '127.0.0.1', NULL),
(45, 1, 'super_admin', 'super_admin_login', 'super_admin', 1, '[]', '2026-10-15 00:53:37', '2026-10-15 00:53:37', '127.0.0.1', NULL),
(46, 1, 'super_admin', 'saas_feature_access_updated', 'saas_feature', 1, '{\"feature_code\":\"pos\",\"before\":{\"enabled\":true,\"plans\":{\"1\":{\"enabled\":true,\"limit\":null,\"created_at\":\"2026-10-15 05:56:22\"}}},\"after\":{\"enabled\":false,\"plans\":{\"1\":{\"enabled\":true,\"limit\":null}}}}', '2026-10-15 00:56:14', '2026-10-15 00:56:14', '127.0.0.1', NULL),
(97, 1, 'super_admin', 'support_access_requested', 'support_access_request', 1, '{\"restaurant_id\":\"11\",\"requested_scope\":\"technical\",\"requested_duration_minutes\":30}', '2026-10-15 01:13:15', '2026-10-15 01:13:15', '127.0.0.1', 11),
(98, 1, 'super_admin', 'support_access_cancelled', 'support_access_request', 1, '{\"restaurant_id\":11,\"requested_scope\":\"technical\",\"reason\":null}', '2026-10-15 01:13:24', '2026-10-15 01:13:24', '127.0.0.1', 11),
(99, NULL, 'restaurant_owner', 'owner_login_success', 'restaurant_user', 2, '[]', '2026-10-21 22:53:50', '2026-10-21 22:53:50', '127.0.0.1', 2),
(100, 1, 'super_admin', 'super_admin_login', 'super_admin', 1, '[]', '2026-10-21 22:57:25', '2026-10-21 22:57:25', '127.0.0.1', NULL),
(101, NULL, 'guest', 'super_admin_login_failed', 'super_admin', NULL, '{\"account_fingerprint\":\"523416198ea58fb4cde92a714d48fd777e3f971ff1d844bb2079eb889d394a23\"}', '2026-10-21 23:07:03', '2026-10-21 23:07:03', '127.0.0.1', NULL),
(102, 1, 'super_admin', 'super_admin_login', 'super_admin', 1, '[]', '2026-10-21 23:07:28', '2026-10-21 23:07:28', '127.0.0.1', NULL),
(103, NULL, 'guest', 'super_admin_login_failed', 'super_admin', NULL, '{\"account_fingerprint\":\"523416198ea58fb4cde92a714d48fd777e3f971ff1d844bb2079eb889d394a23\"}', '2026-10-21 23:32:10', '2026-10-21 23:32:10', '127.0.0.1', NULL),
(104, 1, 'super_admin', 'super_admin_login', 'super_admin', 1, '[]', '2026-10-21 23:33:12', '2026-10-21 23:33:12', '127.0.0.1', NULL),
(105, 1, 'super_admin', 'restaurant_created', 'restaurant', 18, '{\"restaurant_name\":\"Restaurant name\",\"owner_email\":\"rahul@gmail.com\"}', '2026-10-21 23:34:28', '2026-10-21 23:34:28', '127.0.0.1', 18),
(106, 1, 'super_admin', 'owner_setup_link_sent', 'restaurant_user', 18, '{\"mailer\":\"smtp\",\"result\":\"accepted_by_transport\"}', '2026-10-21 23:34:37', '2026-10-21 23:34:37', '127.0.0.1', 18),
(107, 1, 'super_admin', 'saas_feature_access_updated', 'saas_feature', 1, '{\"feature_code\":\"pos\",\"before\":{\"enabled\":false,\"plans\":{\"4\":{\"enabled\":false,\"limit\":null,\"created_at\":null},\"5\":{\"enabled\":false,\"limit\":null,\"created_at\":null},\"2\":{\"enabled\":false,\"limit\":null,\"created_at\":null},\"3\":{\"enabled\":false,\"limit\":null,\"created_at\":null},\"1\":{\"enabled\":true,\"limit\":null,\"created_at\":\"2026-10-15 05:56:22\"}}},\"after\":{\"enabled\":true,\"plans\":{\"4\":{\"enabled\":false,\"limit\":null},\"5\":{\"enabled\":false,\"limit\":null},\"2\":{\"enabled\":false,\"limit\":null},\"3\":{\"enabled\":false,\"limit\":null},\"1\":{\"enabled\":true,\"limit\":null}}}}', '2026-10-22 00:05:22', '2026-10-22 00:05:22', '127.0.0.1', NULL),
(108, 1, 'super_admin', 'payment_recorded', 'subscription_payment', 63, '{\"restaurant_id\":\"18\",\"amount\":\"499.00\",\"currency\":\"INR\",\"payment_method\":\"upi\",\"status\":\"pending\"}', '2026-10-22 00:33:34', '2026-10-22 00:33:34', '127.0.0.1', 18),
(109, 1, 'super_admin', 'payment_approved', 'subscription_payment', 63, '{\"subscription_id\":44,\"amount\":\"499.00\",\"currency\":\"INR\"}', '2026-10-22 00:33:44', '2026-10-22 00:33:44', '127.0.0.1', 18),
(110, 1, 'super_admin', 'support_access_requested', 'support_access_request', 2, '{\"restaurant_id\":\"18\",\"requested_scope\":\"billing\",\"requested_duration_minutes\":120}', '2026-10-22 01:01:33', '2026-10-22 01:01:33', '127.0.0.1', 18),
(111, 1, 'super_admin', 'super_admin_restaurant_access_started', 'restaurant', 18, '{\"restaurant_id\":18,\"expires_at\":\"2026-10-22T07:49:19+00:00\"}', '2026-10-22 01:19:19', '2026-10-22 01:19:19', '127.0.0.1', 18),
(112, 1, 'super_admin', 'super_admin_restaurant_dashboard_viewed', 'restaurant', 18, '{\"restaurant_id\":18,\"route\":\"restaurant.dashboard\",\"method\":\"GET\",\"http_status\":200,\"resource_id\":null,\"access_started_at\":1792651759}', '2026-10-22 01:19:19', '2026-10-22 01:19:19', '127.0.0.1', 18),
(113, 1, 'super_admin', 'super_admin_restaurant_pos_viewed', 'restaurant', 18, '{\"restaurant_id\":18,\"route\":\"pos.index\",\"method\":\"GET\",\"http_status\":200,\"resource_id\":null,\"access_started_at\":1792651759}', '2026-10-22 01:19:45', '2026-10-22 01:19:45', '127.0.0.1', 18),
(114, 1, 'super_admin', 'super_admin_restaurant_access_ended', 'restaurant', 18, '{\"restaurant_id\":18,\"reason\":\"returned_to_super_admin\",\"started_at\":1792651759}', '2026-10-22 01:19:51', '2026-10-22 01:19:51', '127.0.0.1', 18),
(115, 1, 'super_admin', 'super_admin_restaurant_access_started', 'restaurant', 1, '{\"restaurant_id\":1,\"expires_at\":\"2026-10-22T07:50:02+00:00\"}', '2026-10-22 01:20:02', '2026-10-22 01:20:02', '127.0.0.1', 1),
(116, 1, 'super_admin', 'super_admin_restaurant_dashboard_viewed', 'restaurant', 1, '{\"restaurant_id\":1,\"route\":\"restaurant.dashboard\",\"method\":\"GET\",\"http_status\":200,\"resource_id\":null,\"access_started_at\":1792651802}', '2026-10-22 01:20:03', '2026-10-22 01:20:03', '127.0.0.1', 1),
(117, 1, 'super_admin', 'super_admin_restaurant_pos_viewed', 'restaurant', 1, '{\"restaurant_id\":1,\"route\":\"pos.index\",\"method\":\"GET\",\"http_status\":200,\"resource_id\":null,\"access_started_at\":1792651802}', '2026-10-22 01:20:05', '2026-10-22 01:20:05', '127.0.0.1', 1),
(118, 1, 'super_admin', 'super_admin_restaurant_dashboard_viewed', 'restaurant', 1, '{\"restaurant_id\":1,\"route\":\"restaurant.dashboard\",\"method\":\"GET\",\"http_status\":200,\"resource_id\":null,\"access_started_at\":1792651802}', '2026-10-22 01:20:11', '2026-10-22 01:20:11', '127.0.0.1', 1),
(119, 1, 'super_admin', 'super_admin_restaurant_categories_viewed', 'restaurant', 1, '{\"restaurant_id\":1,\"route\":\"restaurant.menu.categories.index\",\"method\":\"GET\",\"http_status\":200,\"resource_id\":null,\"access_started_at\":1792651802}', '2026-10-22 01:20:12', '2026-10-22 01:20:12', '127.0.0.1', 1),
(120, 1, 'super_admin', 'super_admin_restaurant_products_viewed', 'restaurant', 1, '{\"restaurant_id\":1,\"route\":\"restaurant.menu.products.index\",\"method\":\"GET\",\"http_status\":200,\"resource_id\":null,\"access_started_at\":1792651802}', '2026-10-22 01:20:15', '2026-10-22 01:20:15', '127.0.0.1', 1),
(121, 1, 'super_admin', 'super_admin_restaurant_categories_viewed', 'restaurant', 1, '{\"restaurant_id\":1,\"route\":\"restaurant.menu.categories.index\",\"method\":\"GET\",\"http_status\":200,\"resource_id\":null,\"access_started_at\":1792651802}', '2026-10-22 01:20:17', '2026-10-22 01:20:17', '127.0.0.1', 1),
(122, 1, 'super_admin', 'super_admin_restaurant_category_form_viewed', 'restaurant', 1, '{\"restaurant_id\":1,\"route\":\"restaurant.menu.categories.create\",\"method\":\"GET\",\"http_status\":200,\"resource_id\":null,\"access_started_at\":1792651802}', '2026-10-22 01:20:19', '2026-10-22 01:20:19', '127.0.0.1', 1),
(123, 1, 'super_admin', 'super_admin_restaurant_category_created', 'restaurant', 1, '{\"restaurant_id\":1,\"route\":\"restaurant.menu.categories.store\",\"method\":\"POST\",\"http_status\":302,\"resource_id\":null,\"access_started_at\":1792651802}', '2026-10-22 01:20:26', '2026-10-22 01:20:26', '127.0.0.1', 1),
(124, 1, 'super_admin', 'super_admin_restaurant_categories_viewed', 'restaurant', 1, '{\"restaurant_id\":1,\"route\":\"restaurant.menu.categories.index\",\"method\":\"GET\",\"http_status\":200,\"resource_id\":null,\"access_started_at\":1792651802}', '2026-10-22 01:20:27', '2026-10-22 01:20:27', '127.0.0.1', 1),
(125, 1, 'super_admin', 'super_admin_restaurant_pos_viewed', 'restaurant', 1, '{\"restaurant_id\":1,\"route\":\"pos.index\",\"method\":\"GET\",\"http_status\":200,\"resource_id\":null,\"access_started_at\":1792651802}', '2026-10-22 01:20:35', '2026-10-22 01:20:35', '127.0.0.1', 1),
(126, 1, 'super_admin', 'super_admin_restaurant_access_ended', 'restaurant', 1, '{\"restaurant_id\":1,\"reason\":\"returned_to_super_admin\",\"started_at\":1792651802}', '2026-10-22 01:20:39', '2026-10-22 01:20:39', '127.0.0.1', 1),
(127, NULL, 'restaurant_owner', 'owner_login_success', 'restaurant_user', 2, '[]', '2026-10-22 01:27:47', '2026-10-22 01:27:47', '127.0.0.1', 2),
(128, 1, 'super_admin', 'super_admin_login', 'super_admin', 1, '[]', '2026-10-22 03:13:32', '2026-10-22 03:13:32', '::1', NULL),
(129, 1, 'super_admin', 'super_admin_login', 'super_admin', 1, '[]', '2026-10-22 04:22:21', '2026-10-22 04:22:21', '127.0.0.1', NULL),
(130, 1, 'super_admin', 'super_admin_restaurant_access_started', 'restaurant', 2, '{\"restaurant_id\":2,\"expires_at\":\"2026-10-22T12:51:13+00:00\"}', '2026-10-22 06:21:13', '2026-10-22 06:21:13', '127.0.0.1', 2),
(131, 1, 'super_admin', 'super_admin_restaurant_dashboard_viewed', 'restaurant', 2, '{\"restaurant_id\":2,\"route\":\"restaurant.dashboard\",\"method\":\"GET\",\"http_status\":200,\"resource_id\":null,\"admin_access_started_at\":1792669873}', '2026-10-22 06:21:13', '2026-10-22 06:21:13', '127.0.0.1', 2),
(132, 1, 'super_admin', 'super_admin_restaurant_access_ended', 'restaurant', 2, '{\"restaurant_id\":2,\"reason\":\"switched_restaurant\"}', '2026-10-22 06:38:26', '2026-10-22 06:38:26', '127.0.0.1', 2),
(133, 1, 'super_admin', 'super_admin_restaurant_access_started', 'restaurant', 2, '{\"restaurant_id\":2,\"expires_at\":\"2026-10-22T13:08:26+00:00\"}', '2026-10-22 06:38:26', '2026-10-22 06:38:26', '127.0.0.1', 2),
(134, 1, 'super_admin', 'super_admin_restaurant_dashboard_viewed', 'restaurant', 2, '{\"restaurant_id\":2,\"route\":\"restaurant.dashboard\",\"method\":\"GET\",\"http_status\":200,\"resource_id\":null,\"admin_access_started_at\":1792670906}', '2026-10-22 06:38:26', '2026-10-22 06:38:26', '127.0.0.1', 2),
(135, 1, 'super_admin', 'super_admin_login', 'super_admin', 1, '[]', '2026-10-22 06:44:52', '2026-10-22 06:44:52', '127.0.0.1', NULL),
(136, 1, 'super_admin', 'super_admin_restaurant_access_started', 'restaurant', 18, '{\"restaurant_id\":18,\"expires_at\":\"2026-10-22T13:28:58+00:00\"}', '2026-10-22 06:58:58', '2026-10-22 06:58:58', '127.0.0.1', 18),
(137, 1, 'super_admin', 'super_admin_restaurant_dashboard_viewed', 'restaurant', 18, '{\"restaurant_id\":18,\"route\":\"restaurant.dashboard\",\"method\":\"GET\",\"http_status\":200,\"resource_id\":null,\"admin_access_started_at\":1792672138}', '2026-10-22 06:58:58', '2026-10-22 06:58:58', '127.0.0.1', 18),
(138, 1, 'super_admin', 'super_admin_restaurant_dashboard_viewed', 'restaurant', 18, '{\"restaurant_id\":18,\"route\":\"restaurant.dashboard\",\"method\":\"GET\",\"http_status\":200,\"resource_id\":null,\"admin_access_started_at\":1792672138}', '2026-10-22 06:59:05', '2026-10-22 06:59:05', '127.0.0.1', 18),
(139, 1, 'super_admin', 'super_admin_restaurant_pos_viewed', 'restaurant', 18, '{\"restaurant_id\":18,\"route\":\"pos.index\",\"method\":\"GET\",\"http_status\":200,\"resource_id\":null,\"admin_access_started_at\":1792672138}', '2026-10-22 06:59:06', '2026-10-22 06:59:06', '127.0.0.1', 18),
(140, 1, 'super_admin', 'super_admin_restaurant_access_ended', 'restaurant', 18, '{\"restaurant_id\":18,\"reason\":\"returned_to_super_admin\",\"started_at\":1792672138}', '2026-10-22 06:59:09', '2026-10-22 06:59:09', '127.0.0.1', 18),
(141, NULL, 'restaurant_owner', 'owner_login_success', 'restaurant_user', 2, '[]', '2026-10-22 22:38:25', '2026-10-22 22:38:25', '127.0.0.1', 2),
(142, NULL, 'restaurant_owner', 'pos_order_completed', 'pos_order', 1, '{\"order_number\":\"POS000001\",\"total\":\"756.00\",\"owner_id\":2}', '2026-10-22 22:46:40', '2026-10-22 22:46:40', '127.0.0.1', 2),
(143, NULL, 'restaurant_owner', 'pos_order_cancelled', 'pos_order', 1, '{\"order_number\":\"POS000001\",\"owner_id\":2}', '2026-10-22 22:46:49', '2026-10-22 22:46:49', '127.0.0.1', 2),
(144, NULL, 'restaurant_owner', 'pos_payment_recorded', 'pos_order', 2, '{\"payment_reference\":\"POSPAY0000000002\",\"method\":\"upi\",\"amount\":\"257.25\",\"owner_id\":2}', '2026-10-22 23:33:01', '2026-10-22 23:33:01', '127.0.0.1', 2),
(145, NULL, 'restaurant_owner', 'pos_order_completed', 'pos_order', 2, '{\"order_number\":\"POS000002\",\"total\":\"257.25\",\"owner_id\":2}', '2026-10-22 23:33:01', '2026-10-22 23:33:01', '127.0.0.1', 2),
(146, 1, 'super_admin', 'super_admin_login', 'super_admin', 1, '[]', '2026-10-23 01:18:41', '2026-10-23 01:18:41', '127.0.0.1', NULL),
(147, 1, 'super_admin', 'super_admin_restaurant_access_started', 'restaurant', 2, '{\"restaurant_id\":2,\"expires_at\":\"2026-10-23T07:48:46+00:00\"}', '2026-10-23 01:18:46', '2026-10-23 01:18:46', '127.0.0.1', 2),
(148, 1, 'super_admin', 'super_admin_restaurant_dashboard_viewed', 'restaurant', 2, '{\"restaurant_id\":2,\"route\":\"restaurant.dashboard\",\"method\":\"GET\",\"http_status\":200,\"resource_id\":null,\"admin_access_started_at\":1792738126}', '2026-10-23 01:18:46', '2026-10-23 01:18:46', '127.0.0.1', 2),
(149, NULL, 'restaurant_owner', 'owner_login_success', 'restaurant_user', 2, '[]', '2026-10-23 03:50:54', '2026-10-23 03:50:54', '127.0.0.1', 2),
(150, NULL, 'restaurant_owner', 'owner_login_success', 'restaurant_user', 19, '[]', '2026-10-23 06:37:14', '2026-10-23 06:37:14', '127.0.0.1', 1),
(151, NULL, 'restaurant_owner', 'owner_login_success', 'restaurant_user', 20, '[]', '2026-10-23 06:55:19', '2026-10-23 06:55:19', '127.0.0.1', 2),
(152, NULL, 'restaurant_owner', 'owner_login_success', 'restaurant_user', 21, '[]', '2026-10-23 07:06:34', '2026-10-23 07:06:34', '127.0.0.1', 2),
(153, NULL, 'restaurant_owner', 'owner_login_success', 'restaurant_user', 2, '[]', '2026-10-25 22:40:52', '2026-10-25 22:40:52', '127.0.0.1', 2),
(154, NULL, 'restaurant_owner', 'owner_login_success', 'restaurant_user', 22, '[]', '2026-10-25 23:04:37', '2026-10-25 23:04:37', '127.0.0.1', 2),
(155, NULL, 'restaurant_owner', 'pos_held_bill_deleted', 'pos_order', 54, '{\"order_number\":\"HB-20261026-QLLG7A\",\"owner_id\":22}', '2026-10-25 23:10:18', '2026-10-25 23:10:18', '127.0.0.1', 2),
(156, NULL, 'restaurant_owner', 'owner_login_success', 'restaurant_user', 23, '[]', '2026-10-25 23:34:30', '2026-10-25 23:34:30', '127.0.0.1', 2),
(157, NULL, 'super_admin', 'super_admin_login', 'super_admin', 2, '[]', '2026-10-25 23:35:25', '2026-10-25 23:35:25', '127.0.0.1', NULL),
(158, NULL, 'guest', 'restaurant_login_failed', 'restaurant_user', NULL, '{\"account_fingerprint\":\"f7765c4e7c6362569663b50983d60dba8a29624913cf96dcc4ecac2a2f7d76a3\"}', '2026-10-26 02:01:55', '2026-10-26 02:01:55', '127.0.0.1', NULL),
(159, NULL, 'guest', 'restaurant_login_failed', 'restaurant_user', NULL, '{\"account_fingerprint\":\"03a05635e392c53c09409eb2a2dad3cfee04cc58970b05c225ec3663a31e785d\"}', '2026-10-26 02:02:03', '2026-10-26 02:02:03', '127.0.0.1', NULL),
(160, NULL, 'restaurant_owner', 'owner_login_success', 'restaurant_user', 2, '[]', '2026-10-26 02:02:17', '2026-10-26 02:02:17', '127.0.0.1', 2),
(161, NULL, 'restaurant_owner', 'pos_payment_recorded', 'pos_order', 58, '{\"payment_reference\":\"POSPAY0000000058\",\"method\":\"cash\",\"amount\":\"399.00\",\"owner_id\":2}', '2026-10-26 02:48:58', '2026-10-26 02:48:58', '127.0.0.1', 2),
(162, NULL, 'restaurant_owner', 'pos_order_completed', 'pos_order', 58, '{\"order_number\":\"POS000058\",\"total\":\"399.00\",\"owner_id\":2}', '2026-10-26 02:48:58', '2026-10-26 02:48:58', '127.0.0.1', 2),
(163, NULL, 'restaurant_owner', 'owner_login_success', 'restaurant_user', 2, '[]', '2026-10-26 03:35:53', '2026-10-26 03:35:53', '127.0.0.1', 2),
(164, NULL, 'restaurant_owner', 'order_status_changed', 'restaurant_pos_order', 58, '{\"from\":\"pending\",\"to\":\"confirmed\",\"reason\":null,\"order_number\":\"POS000058\"}', '2026-10-26 03:36:39', '2026-10-26 03:36:39', '127.0.0.1', 2),
(165, NULL, 'restaurant_owner', 'pos_kot_printed', 'pos_order', 59, '{\"kot_number\":\"KOT000001\",\"owner_id\":2}', '2026-10-26 03:49:32', '2026-10-26 03:49:32', '127.0.0.1', 2);

-- --------------------------------------------------------

--
-- Table structure for table `restaurant_floors`
--

CREATE TABLE `restaurant_floors` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `restaurant_id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL,
  `code` varchar(32) NOT NULL,
  `display_order` smallint(5) UNSIGNED NOT NULL DEFAULT 0,
  `description` text DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `archived_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `restaurant_floors`
--

INSERT INTO `restaurant_floors` (`id`, `restaurant_id`, `name`, `code`, `display_order`, `description`, `is_active`, `archived_at`, `created_at`, `updated_at`) VALUES
(1, 2, 'Ground Flooe', 'GF1', 1, NULL, 1, NULL, '2026-10-23 00:35:30', '2026-10-23 00:35:30'),
(2, 2, 'Demo Dining Room', 'DEMO-POS', 90, 'Isolated sample floor created by RestaurantPosDemoSeeder.', 1, NULL, '2026-10-23 04:17:33', '2026-10-23 04:17:33');

-- --------------------------------------------------------

--
-- Table structure for table `restaurant_menu_categories`
--

CREATE TABLE `restaurant_menu_categories` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `restaurant_id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `sort_order` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `icon` varchar(100) DEFAULT NULL,
  `image_path` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `restaurant_menu_categories`
--

INSERT INTO `restaurant_menu_categories` (`id`, `restaurant_id`, `name`, `slug`, `description`, `is_active`, `sort_order`, `created_at`, `updated_at`, `icon`, `image_path`) VALUES
(4, 2, 'Chinese & Indo-Chinese', 'chinese-indo-chinese', 'Popular Chinese and Indo-Chinese favourites.', 1, 3, '2026-10-15 00:33:28', '2026-10-15 00:33:28', 'noodles', NULL),
(5, 2, 'Fast Food & Snacks', 'fast-food-snacks', 'Burgers, snacks and quick bites.', 1, 4, '2026-10-15 00:33:28', '2026-10-15 00:33:28', 'snacks', NULL),
(6, 2, 'South Indian', 'south-indian', 'Dosa, idli and South Indian classics.', 1, 5, '2026-10-15 00:33:28', '2026-10-15 00:33:28', 'stars', NULL),
(7, 2, 'Breakfast', 'breakfast', 'A filling start to the day.', 1, 6, '2026-10-15 00:33:28', '2026-10-15 00:33:28', 'egg-fried', NULL),
(8, 2, 'Vegetarian Specials', 'vegetarian-specials', 'Rich and satisfying vegetarian dishes.', 1, 7, '2026-10-15 00:33:28', '2026-10-15 00:33:28', 'leaf', NULL),
(9, 2, 'Desserts', 'desserts', 'Traditional sweets and indulgent desserts.', 1, 8, '2026-10-15 00:33:28', '2026-10-15 00:33:28', 'cake2', NULL),
(10, 2, 'Beverages', 'beverages', 'Hot and chilled drinks.', 1, 9, '2026-10-15 00:33:28', '2026-10-15 00:33:28', 'cup-straw', NULL),
(11, 1, 'dsdsd', 'dsdsd', 'sdsd', 1, 0, '2026-10-22 01:20:26', '2026-10-22 01:20:26', 'basket2', NULL),
(12, 2, 'Biryani', 'biryani', NULL, 1, 0, '2026-10-22 22:46:15', '2026-10-22 22:46:15', 'rice', NULL),
(13, 2, 'Rice', 'rice', NULL, 1, 1, '2026-10-22 22:46:15', '2026-10-22 22:46:15', 'rice', NULL),
(14, 2, 'Chicken', 'chicken', NULL, 1, 2, '2026-10-22 22:46:15', '2026-10-22 22:46:15', 'chicken', NULL),
(15, 2, 'Mutton', 'mutton', NULL, 1, 3, '2026-10-22 22:46:15', '2026-10-22 22:46:15', 'meat', NULL),
(16, 2, 'Vegetarian', 'vegetarian', NULL, 1, 4, '2026-10-22 22:46:15', '2026-10-22 22:46:15', 'leaf', NULL),
(17, 2, 'Chinese', 'chinese', NULL, 1, 5, '2026-10-22 22:46:15', '2026-10-22 22:46:15', 'noodles', NULL),
(18, 2, 'Starters', 'starters', NULL, 1, 6, '2026-10-22 22:46:15', '2026-10-22 22:46:15', 'starters', NULL),
(19, 2, 'Fast Food', 'fast-food', NULL, 1, 7, '2026-10-22 22:46:15', '2026-10-22 22:46:15', 'snacks', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `restaurant_menu_items`
--

CREATE TABLE `restaurant_menu_items` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `restaurant_id` bigint(20) UNSIGNED NOT NULL,
  `category_id` bigint(20) UNSIGNED DEFAULT NULL,
  `name` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `price` decimal(10,2) NOT NULL,
  `image_path` varchar(255) DEFAULT NULL,
  `food_type` varchar(30) NOT NULL DEFAULT 'veg',
  `is_available` tinyint(1) NOT NULL DEFAULT 1,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `sort_order` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `restaurant_menu_items`
--

INSERT INTO `restaurant_menu_items` (`id`, `restaurant_id`, `category_id`, `name`, `description`, `price`, `image_path`, `food_type`, `is_available`, `is_active`, `sort_order`, `created_at`, `updated_at`) VALUES
(51, 2, 12, 'Chicken Biryani', NULL, 200.00, 'restaurant-menu/2/pos-demo-biryani.webp', 'non_veg', 1, 1, 0, '2026-10-22 22:46:15', '2026-10-23 04:17:34'),
(52, 2, 12, 'Mutton Biryani', NULL, 280.00, 'restaurant-menu/2/pos-demo-biryani.webp', 'non_veg', 1, 1, 1, '2026-10-22 22:46:15', '2026-10-23 04:17:34'),
(53, 2, 12, 'Egg Biryani', NULL, 150.00, 'restaurant-menu/2/pos-demo-biryani.webp', 'non_veg', 1, 1, 2, '2026-10-22 22:46:15', '2026-10-23 04:17:34'),
(54, 2, 12, 'Veg Biryani', NULL, 130.00, 'restaurant-menu/2/pos-demo-biryani.webp', 'veg', 1, 1, 3, '2026-10-22 22:46:15', '2026-10-23 04:17:34'),
(55, 2, 12, 'Special Chicken Biryani', NULL, 250.00, 'restaurant-menu/2/pos-demo-biryani.webp', 'non_veg', 1, 1, 4, '2026-10-22 22:46:15', '2026-10-23 04:17:34'),
(56, 2, 13, 'Plain Rice', NULL, 70.00, 'restaurant-menu/2/pos-demo-rice.webp', 'veg', 1, 1, 0, '2026-10-22 22:46:15', '2026-10-23 04:17:34'),
(57, 2, 13, 'Jeera Rice', NULL, 110.00, 'restaurant-menu/2/pos-demo-rice.webp', 'veg', 1, 1, 1, '2026-10-22 22:46:15', '2026-10-23 04:17:34'),
(58, 2, 13, 'Fried Rice', NULL, 140.00, 'restaurant-menu/2/pos-demo-rice.webp', 'veg', 1, 1, 2, '2026-10-22 22:46:15', '2026-10-23 04:17:34'),
(59, 2, 13, 'Egg Fried Rice', NULL, 160.00, 'restaurant-menu/2/pos-demo-rice.webp', 'non_veg', 1, 1, 3, '2026-10-22 22:46:15', '2026-10-23 04:17:34'),
(60, 2, 13, 'Chicken Fried Rice', NULL, 190.00, 'restaurant-menu/2/pos-demo-rice.webp', 'non_veg', 1, 1, 4, '2026-10-22 22:46:15', '2026-10-23 04:17:34'),
(61, 2, 14, 'Chicken Curry', NULL, 180.00, 'restaurant-menu/2/pos-demo-chicken.webp', 'non_veg', 1, 1, 0, '2026-10-22 22:46:15', '2026-10-23 04:17:34'),
(62, 2, 14, 'Chicken Butter Masala', NULL, 240.00, 'restaurant-menu/2/pos-demo-chicken.webp', 'non_veg', 1, 1, 1, '2026-10-22 22:46:15', '2026-10-23 04:17:34'),
(63, 2, 14, 'Chicken Kasha', NULL, 220.00, 'restaurant-menu/2/pos-demo-chicken.webp', 'non_veg', 1, 1, 2, '2026-10-22 22:46:15', '2026-10-23 04:17:34'),
(64, 2, 14, 'Chicken Tikka', NULL, 260.00, 'restaurant-menu/2/pos-demo-chicken.webp', 'non_veg', 1, 1, 3, '2026-10-22 22:46:15', '2026-10-23 04:17:34'),
(65, 2, 14, 'Chilli Chicken', NULL, 210.00, 'restaurant-menu/2/pos-demo-chicken.webp', 'non_veg', 1, 1, 4, '2026-10-22 22:46:15', '2026-10-23 04:17:34'),
(66, 2, 15, 'Mutton Curry', NULL, 300.00, 'restaurant-menu/2/pos-demo-mutton.webp', 'non_veg', 1, 1, 0, '2026-10-22 22:46:15', '2026-10-23 04:17:34'),
(67, 2, 15, 'Mutton Kasha', NULL, 330.00, 'restaurant-menu/2/pos-demo-mutton.webp', 'non_veg', 1, 1, 1, '2026-10-22 22:46:15', '2026-10-23 04:17:34'),
(68, 2, 15, 'Mutton Rogan Josh', NULL, 350.00, 'restaurant-menu/2/pos-demo-mutton.webp', 'non_veg', 1, 1, 2, '2026-10-22 22:46:15', '2026-10-23 04:17:34'),
(69, 2, 15, 'Mutton Rezala', NULL, 340.00, 'restaurant-menu/2/pos-demo-mutton.webp', 'non_veg', 1, 1, 3, '2026-10-22 22:46:15', '2026-10-23 04:17:34'),
(70, 2, 15, 'Mutton Keema', NULL, 270.00, 'restaurant-menu/2/pos-demo-mutton.webp', 'non_veg', 1, 1, 4, '2026-10-22 22:46:15', '2026-10-23 04:17:34'),
(71, 2, 16, 'Paneer Butter Masala', NULL, 220.00, 'restaurant-menu/2/pos-demo-vegetarian.webp', 'veg', 1, 1, 0, '2026-10-22 22:46:15', '2026-10-23 04:17:34'),
(72, 2, 16, 'Shahi Paneer', NULL, 240.00, 'restaurant-menu/2/pos-demo-vegetarian.webp', 'veg', 1, 1, 1, '2026-10-22 22:46:15', '2026-10-23 04:17:34'),
(73, 2, 16, 'Mixed Veg', NULL, 140.00, 'restaurant-menu/2/pos-demo-vegetarian.webp', 'veg', 1, 1, 2, '2026-10-22 22:46:15', '2026-10-23 04:17:34'),
(74, 2, 16, 'Dal Tadka', NULL, 120.00, 'restaurant-menu/2/pos-demo-vegetarian.webp', 'veg', 1, 1, 3, '2026-10-22 22:46:15', '2026-10-23 04:17:34'),
(75, 2, 16, 'Aloo Gobi', NULL, 130.00, 'restaurant-menu/2/pos-demo-vegetarian.webp', 'veg', 1, 1, 4, '2026-10-22 22:46:15', '2026-10-23 04:17:34'),
(76, 2, 17, 'Veg Chowmein', NULL, 130.00, 'restaurant-menu/2/pos-demo-chinese.webp', 'veg', 1, 1, 0, '2026-10-22 22:46:15', '2026-10-23 04:17:34'),
(77, 2, 17, 'Egg Chowmein', NULL, 150.00, 'restaurant-menu/2/pos-demo-chinese.webp', 'non_veg', 1, 1, 1, '2026-10-22 22:46:15', '2026-10-23 04:17:34'),
(78, 2, 17, 'Chicken Chowmein', NULL, 190.00, 'restaurant-menu/2/pos-demo-chinese.webp', 'non_veg', 1, 1, 2, '2026-10-22 22:46:15', '2026-10-23 04:17:34'),
(79, 2, 17, 'Veg Manchurian', NULL, 180.00, 'restaurant-menu/2/pos-demo-chinese.webp', 'veg', 1, 1, 3, '2026-10-22 22:46:15', '2026-10-23 04:17:34'),
(80, 2, 17, 'Chicken Manchurian', NULL, 220.00, 'restaurant-menu/2/pos-demo-chinese.webp', 'non_veg', 1, 1, 4, '2026-10-22 22:46:15', '2026-10-23 04:17:34'),
(81, 2, 18, 'Chicken Pakora', NULL, 170.00, 'restaurant-menu/2/pos-demo-starters.webp', 'non_veg', 1, 1, 0, '2026-10-22 22:46:15', '2026-10-23 04:17:34'),
(82, 2, 18, 'Paneer Pakora', NULL, 150.00, 'restaurant-menu/2/pos-demo-starters.webp', 'veg', 1, 1, 1, '2026-10-22 22:46:15', '2026-10-23 04:17:34'),
(83, 2, 18, 'French Fries', NULL, 100.00, 'restaurant-menu/2/pos-demo-starters.webp', 'veg', 1, 1, 2, '2026-10-22 22:46:15', '2026-10-23 04:17:34'),
(84, 2, 18, 'Chicken Lollipop', NULL, 240.00, 'restaurant-menu/2/pos-demo-starters.webp', 'non_veg', 1, 1, 3, '2026-10-22 22:46:15', '2026-10-23 04:17:34'),
(85, 2, 18, 'Veg Spring Roll', NULL, 130.00, 'restaurant-menu/2/pos-demo-starters.webp', 'veg', 1, 1, 4, '2026-10-22 22:46:15', '2026-10-23 04:17:34'),
(86, 2, 19, 'Veg Burger', NULL, 90.00, 'restaurant-menu/2/pos-demo-fast-food.webp', 'veg', 1, 1, 0, '2026-10-22 22:46:15', '2026-10-23 04:17:34'),
(87, 2, 19, 'Chicken Burger', NULL, 140.00, 'restaurant-menu/2/pos-demo-fast-food.webp', 'non_veg', 1, 1, 1, '2026-10-22 22:46:15', '2026-10-23 04:17:34'),
(88, 2, 19, 'Veg Sandwich', NULL, 80.00, 'restaurant-menu/2/pos-demo-fast-food.webp', 'veg', 1, 1, 2, '2026-10-22 22:46:15', '2026-10-23 04:17:34'),
(89, 2, 19, 'Chicken Sandwich', NULL, 120.00, 'restaurant-menu/2/pos-demo-fast-food.webp', 'non_veg', 1, 1, 3, '2026-10-22 22:46:15', '2026-10-23 04:17:34'),
(90, 2, 19, 'Chicken Pizza', NULL, 280.00, 'restaurant-menu/2/pos-demo-fast-food.webp', 'non_veg', 1, 1, 4, '2026-10-22 22:46:15', '2026-10-23 04:17:34'),
(91, 2, 10, 'Tea', NULL, 30.00, 'restaurant-menu/2/pos-demo-beverages.webp', 'veg', 1, 1, 0, '2026-10-22 22:46:15', '2026-10-23 04:17:34'),
(92, 2, 10, 'Coffee', NULL, 50.00, 'restaurant-menu/2/pos-demo-beverages.webp', 'veg', 1, 1, 1, '2026-10-22 22:46:15', '2026-10-23 04:17:34'),
(93, 2, 10, 'Cold Coffee', NULL, 100.00, 'restaurant-menu/2/pos-demo-beverages.webp', 'veg', 1, 1, 2, '2026-10-22 22:46:15', '2026-10-23 04:17:34'),
(94, 2, 10, 'Cola', NULL, 40.00, 'restaurant-menu/2/pos-demo-beverages.webp', 'veg', 1, 1, 3, '2026-10-22 22:46:15', '2026-10-23 04:17:34'),
(95, 2, 10, 'Fresh Lime Soda', NULL, 70.00, 'restaurant-menu/2/pos-demo-beverages.webp', 'veg', 1, 1, 4, '2026-10-22 22:46:15', '2026-10-23 04:17:34'),
(96, 2, 9, 'Gulab Jamun', NULL, 80.00, 'restaurant-menu/2/pos-demo-desserts.webp', 'veg', 1, 1, 0, '2026-10-22 22:46:15', '2026-10-23 04:17:34'),
(97, 2, 9, 'Rasgulla', NULL, 60.00, 'restaurant-menu/2/pos-demo-desserts.webp', 'veg', 1, 1, 1, '2026-10-22 22:46:15', '2026-10-23 04:17:34'),
(98, 2, 9, 'Ice Cream', NULL, 90.00, 'restaurant-menu/2/pos-demo-desserts.webp', 'veg', 1, 1, 2, '2026-10-22 22:46:15', '2026-10-23 04:17:34'),
(99, 2, 9, 'Mishti Doi', NULL, 70.00, 'restaurant-menu/2/pos-demo-desserts.webp', 'veg', 1, 1, 3, '2026-10-22 22:46:15', '2026-10-23 04:17:34'),
(100, 2, 9, 'Chocolate Brownie', NULL, 150.00, 'restaurant-menu/2/pos-demo-desserts.webp', 'veg', 1, 1, 4, '2026-10-22 22:46:15', '2026-10-23 04:17:34');

-- --------------------------------------------------------

--
-- Table structure for table `restaurant_pos_invoices`
--

CREATE TABLE `restaurant_pos_invoices` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `restaurant_id` bigint(20) UNSIGNED NOT NULL,
  `pos_order_id` bigint(20) UNSIGNED NOT NULL,
  `invoice_number` varchar(32) NOT NULL,
  `issued_at` datetime NOT NULL,
  `restaurant_name` varchar(255) NOT NULL,
  `restaurant_address` text DEFAULT NULL,
  `restaurant_phone` varchar(255) DEFAULT NULL,
  `subtotal` decimal(18,2) NOT NULL,
  `discount` decimal(18,2) NOT NULL,
  `tax` decimal(18,2) NOT NULL,
  `total` decimal(18,2) NOT NULL,
  `payment_method` varchar(16) NOT NULL,
  `payment_reference` varchar(48) NOT NULL,
  `cash_received` decimal(18,2) DEFAULT NULL,
  `change_amount` decimal(18,2) DEFAULT NULL,
  `upi_reference` varchar(100) DEFAULT NULL,
  `card_last_four` varchar(4) DEFAULT NULL,
  `card_reference` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `restaurant_pos_kots`
--

CREATE TABLE `restaurant_pos_kots` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `restaurant_id` bigint(20) UNSIGNED NOT NULL,
  `pos_order_id` bigint(20) UNSIGNED NOT NULL,
  `kot_number` varchar(32) NOT NULL,
  `restaurant_name` varchar(255) NOT NULL,
  `order_number` varchar(32) NOT NULL,
  `items` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`items`)),
  `order_type` varchar(16) NOT NULL,
  `table_number` varchar(32) DEFAULT NULL,
  `reprint_count` smallint(5) UNSIGNED NOT NULL DEFAULT 0,
  `printed_at` datetime NOT NULL,
  `last_printed_at` datetime NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `restaurant_pos_kots`
--

INSERT INTO `restaurant_pos_kots` (`id`, `restaurant_id`, `pos_order_id`, `kot_number`, `restaurant_name`, `order_number`, `items`, `order_type`, `table_number`, `reprint_count`, `printed_at`, `last_printed_at`, `created_at`, `updated_at`) VALUES
(1, 2, 59, 'KOT000001', 'Test resturent', 'POS000059', '[{\"name\":\"Gulab Jamun\",\"quantity\":1,\"instructions\":null}]', 'dine_in', 'DEMO-03', 0, '2026-10-26 09:19:32', '2026-10-26 09:19:32', '2026-10-26 03:49:32', '2026-10-26 03:49:32');

-- --------------------------------------------------------

--
-- Table structure for table `restaurant_pos_orders`
--

CREATE TABLE `restaurant_pos_orders` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `restaurant_id` bigint(20) UNSIGNED NOT NULL,
  `created_by` bigint(20) UNSIGNED DEFAULT NULL,
  `updated_by` bigint(20) UNSIGNED DEFAULT NULL,
  `order_number` varchar(32) NOT NULL,
  `status` varchar(16) NOT NULL DEFAULT 'draft',
  `order_type` varchar(16) NOT NULL DEFAULT 'dine_in',
  `table_number` varchar(32) DEFAULT NULL,
  `floor_id` bigint(20) UNSIGNED DEFAULT NULL,
  `section_id` bigint(20) UNSIGNED DEFAULT NULL,
  `table_id` bigint(20) UNSIGNED DEFAULT NULL,
  `original_table_id` bigint(20) UNSIGNED DEFAULT NULL,
  `guest_count` smallint(5) UNSIGNED DEFAULT NULL,
  `customer_name` varchar(160) DEFAULT NULL,
  `customer_mobile` varchar(32) DEFAULT NULL,
  `delivery_address` text DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `idempotency_key` varchar(120) NOT NULL,
  `subtotal` decimal(18,2) NOT NULL DEFAULT 0.00,
  `discount` decimal(18,2) NOT NULL DEFAULT 0.00,
  `tax` decimal(18,2) NOT NULL DEFAULT 0.00,
  `total` decimal(18,2) NOT NULL DEFAULT 0.00,
  `payment_status` varchar(24) NOT NULL DEFAULT 'unpaid',
  `payment_method` varchar(16) DEFAULT NULL,
  `fulfillment_status` varchar(24) NOT NULL DEFAULT 'completed',
  `completed_at` datetime DEFAULT NULL,
  `cancelled_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `restaurant_pos_orders`
--

INSERT INTO `restaurant_pos_orders` (`id`, `restaurant_id`, `created_by`, `updated_by`, `order_number`, `status`, `order_type`, `table_number`, `floor_id`, `section_id`, `table_id`, `original_table_id`, `guest_count`, `customer_name`, `customer_mobile`, `delivery_address`, `notes`, `idempotency_key`, `subtotal`, `discount`, `tax`, `total`, `payment_status`, `payment_method`, `fulfillment_status`, `completed_at`, `cancelled_at`, `created_at`, `updated_at`) VALUES
(1, 2, 2, NULL, 'POS000001', 'cancelled', 'dine_in', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '611bb1d5-1957-482f-a10c-3c9084fcb437', 720.00, 0.00, 36.00, 756.00, 'unpaid', NULL, 'completed', '2026-10-23 04:16:40', '2026-10-23 04:16:49', '2026-10-22 22:46:40', '2026-10-22 22:46:49'),
(2, 2, 2, NULL, 'POS000002', 'completed', 'delivery', NULL, NULL, NULL, NULL, NULL, 2, NULL, NULL, NULL, 'Okkkk', '9105df6f-e053-4dda-8849-bef6988d3a82', 250.00, 5.00, 12.25, 257.25, 'paid', 'upi', 'pending', '2026-10-23 05:03:01', NULL, '2026-10-22 23:33:01', '2026-10-22 23:33:01'),
(3, 2, 2, NULL, 'DEMO-POS-0001', 'completed', 'dine_in', 'DEMO-01', 2, 2, 1, 1, 1, NULL, NULL, NULL, 'Serve the drinks first.', 'demo-pos:2:0001', 1400.00, 140.00, 63.00, 1323.00, 'paid', 'cash', 'confirmed', '2026-08-04 16:43:03', NULL, '2026-08-04 10:18:03', '2026-08-04 11:13:03'),
(4, 2, 2, NULL, 'DEMO-POS-0002', 'completed', 'dine_in', 'DEMO-02', 2, 2, 2, 2, 1, NULL, NULL, NULL, 'Pack sauces separately.', 'demo-pos:2:0002', 1260.00, 0.00, 63.00, 1323.00, 'paid', 'card', 'preparing', '2026-08-06 13:57:48', NULL, '2026-08-06 07:32:48', '2026-08-06 08:27:48'),
(5, 2, 2, NULL, 'DEMO-POS-0003', 'completed', 'takeaway', NULL, NULL, NULL, NULL, NULL, NULL, 'Kalyani Walla', '9773482964', NULL, NULL, 'demo-pos:2:0003', 880.00, 132.00, 37.40, 785.40, 'paid', 'upi', 'confirmed', '2026-08-21 21:43:37', NULL, '2026-08-21 15:18:37', '2026-08-21 16:13:37'),
(6, 2, 2, NULL, 'DEMO-POS-0004', 'completed', 'dine_in', 'DEMO-04', 2, 2, 4, 4, 4, NULL, NULL, NULL, NULL, 'demo-pos:2:0004', 200.00, 0.00, 10.00, 210.00, 'unpaid', NULL, 'served', '2026-08-05 06:55:45', NULL, '2026-08-05 00:30:45', '2026-08-05 01:25:45'),
(7, 2, 2, NULL, 'DEMO-POS-0005', 'completed', 'delivery', NULL, NULL, NULL, NULL, NULL, NULL, 'Charandeep Rao', '9770300557', '88, Hema Nagar, Gurgaon - 409970', 'No cutlery needed.', 'demo-pos:2:0005', 210.00, 25.20, 9.24, 194.04, 'paid', 'card', 'completed', '2026-08-17 06:00:40', NULL, '2026-08-16 23:35:40', '2026-08-17 00:30:40'),
(8, 2, 2, NULL, 'DEMO-POS-0006', 'completed', 'takeaway', NULL, NULL, NULL, NULL, NULL, NULL, 'Akshay Dayal', '9563616650', NULL, NULL, 'demo-pos:2:0006', 240.00, 12.00, 11.40, 239.40, 'paid', 'cash', 'preparing', '2026-08-11 23:39:33', NULL, '2026-08-11 17:14:33', '2026-08-11 18:09:33'),
(9, 2, 2, NULL, 'DEMO-POS-0007', 'completed', 'dine_in', 'DEMO-07', 2, 2, 7, 7, 1, NULL, NULL, NULL, NULL, 'demo-pos:2:0007', 500.00, 25.00, 23.75, 498.75, 'paid', 'upi', 'confirmed', '2026-10-01 10:10:47', NULL, '2026-10-01 03:45:47', '2026-10-01 04:40:47'),
(10, 2, 2, NULL, 'DEMO-POS-0008', 'completed', 'delivery', NULL, NULL, NULL, NULL, NULL, NULL, 'Preet Sarma', '9684560812', '72, Ruchi Apartments, Sodala Nashik - 568151', 'Call on arrival.', 'demo-pos:2:0008', 1260.00, 100.80, 57.96, 1217.16, 'unpaid', NULL, 'preparing', '2026-08-11 04:55:51', NULL, '2026-08-10 22:30:51', '2026-08-10 23:25:51'),
(11, 2, 2, NULL, 'DEMO-POS-0009', 'completed', 'dine_in', 'DEMO-09', 2, 2, 9, 9, 1, NULL, NULL, NULL, 'Less spicy, please.', 'demo-pos:2:0009', 1640.00, 82.00, 77.90, 1635.90, 'paid', 'upi', 'ready', '2026-08-29 13:08:40', NULL, '2026-08-29 06:43:40', '2026-08-29 07:38:40'),
(12, 2, 2, NULL, 'DEMO-POS-0010', 'completed', 'takeaway', NULL, NULL, NULL, NULL, NULL, NULL, 'Gayatri Mand', '9204887230', NULL, NULL, 'demo-pos:2:0010', 590.00, 70.80, 25.96, 545.16, 'paid', 'cash', 'pending', '2026-10-11 22:45:37', NULL, '2026-10-11 16:20:37', '2026-10-11 17:15:37'),
(13, 2, 2, NULL, 'DEMO-POS-0011', 'completed', 'dine_in', 'DEMO-11', 2, 2, 11, 11, 3, NULL, NULL, NULL, 'Call on arrival.', 'demo-pos:2:0011', 860.00, 0.00, 43.00, 903.00, 'paid', 'card', 'completed', '2026-07-31 21:39:49', NULL, '2026-07-31 15:14:49', '2026-07-31 16:09:49'),
(14, 2, 2, NULL, 'DEMO-POS-0012', 'completed', 'dine_in', 'DEMO-12', 2, 2, 12, 12, 2, NULL, NULL, NULL, 'Serve the drinks first.', 'demo-pos:2:0012', 1270.00, 152.40, 55.88, 1173.48, 'unpaid', NULL, 'pending', '2026-08-09 10:58:26', NULL, '2026-08-09 04:33:26', '2026-08-09 05:28:26'),
(15, 2, 2, NULL, 'DEMO-POS-0013', 'completed', 'takeaway', NULL, NULL, NULL, NULL, NULL, NULL, 'Malik Feroz More', '9201113025', NULL, NULL, 'demo-pos:2:0013', 1050.00, 84.00, 48.30, 1014.30, 'paid', 'card', 'confirmed', '2026-08-20 12:42:42', NULL, '2026-08-20 06:17:42', '2026-08-20 07:12:42'),
(16, 2, 2, NULL, 'DEMO-POS-0014', 'completed', 'dine_in', 'DEMO-02', 2, 2, 2, 2, 2, NULL, NULL, NULL, 'Call on arrival.', 'demo-pos:2:0014', 720.00, 36.00, 34.20, 718.20, 'paid', 'cash', 'preparing', '2026-10-18 21:34:20', NULL, '2026-10-18 15:09:20', '2026-10-18 16:04:20'),
(17, 2, 2, NULL, 'DEMO-POS-0015', 'completed', 'delivery', NULL, NULL, NULL, NULL, NULL, NULL, 'Rupesh Thakur', '9766549278', '77, JaswantGunj, Bhubhaneshwar - 335336', 'No cutlery needed.', 'demo-pos:2:0015', 660.00, 99.00, 28.05, 589.05, 'paid', 'cash', 'ready', '2026-08-27 11:54:24', NULL, '2026-08-27 05:29:24', '2026-08-27 06:24:24'),
(18, 2, 2, NULL, 'DEMO-POS-0016', 'completed', 'takeaway', NULL, NULL, NULL, NULL, NULL, NULL, 'Qabeel Kushal Barad', '9403111963', NULL, 'No cutlery needed.', 'demo-pos:2:0016', 1350.00, 108.00, 62.10, 1304.10, 'unpaid', NULL, 'preparing', '2026-08-23 17:48:41', NULL, '2026-08-23 11:23:41', '2026-08-23 12:18:41'),
(19, 2, 2, NULL, 'DEMO-POS-0017', 'completed', 'dine_in', 'DEMO-05', 2, 2, 5, 5, 2, NULL, NULL, NULL, NULL, 'demo-pos:2:0017', 1520.00, 0.00, 76.00, 1596.00, 'paid', 'card', 'completed', '2026-08-17 08:43:37', NULL, '2026-08-17 02:18:37', '2026-08-17 03:13:37'),
(20, 2, 2, NULL, 'DEMO-POS-0018', 'completed', 'delivery', NULL, NULL, NULL, NULL, NULL, NULL, 'Mukti Sampath', '9304374319', '49, Nishtha Nagar, Meerut - 481991', 'Call on arrival.', 'demo-pos:2:0018', 580.00, 87.00, 24.65, 517.65, 'paid', 'cash', 'pending', '2026-09-28 12:56:49', NULL, '2026-09-28 06:31:49', '2026-09-28 07:26:49'),
(21, 2, 2, NULL, 'DEMO-POS-0019', 'completed', 'dine_in', 'DEMO-07', 2, 2, 7, 7, 5, NULL, NULL, NULL, NULL, 'demo-pos:2:0019', 400.00, 60.00, 17.00, 357.00, 'paid', 'cash', 'confirmed', '2026-10-08 05:44:26', NULL, '2026-10-07 23:19:26', '2026-10-08 00:14:26'),
(22, 2, 2, NULL, 'DEMO-POS-0020', 'completed', 'takeaway', NULL, NULL, NULL, NULL, NULL, NULL, 'Sharad Agarwal', '9532225325', NULL, NULL, 'demo-pos:2:0020', 870.00, 130.50, 36.98, 776.48, 'unpaid', NULL, 'pending', '2026-08-05 22:59:33', NULL, '2026-08-05 16:34:33', '2026-08-05 17:29:33'),
(23, 2, 2, NULL, 'DEMO-POS-0021', 'completed', 'dine_in', 'DEMO-09', 2, 2, 9, 9, 3, NULL, NULL, NULL, NULL, 'demo-pos:2:0021', 790.00, 79.00, 35.55, 746.55, 'paid', 'cash', 'ready', '2026-07-27 23:16:08', NULL, '2026-07-27 16:51:08', '2026-07-27 17:46:08'),
(24, 2, 2, NULL, 'DEMO-POS-0022', 'completed', 'dine_in', 'DEMO-10', 2, 2, 10, 10, 2, NULL, NULL, NULL, 'Pack sauces separately.', 'demo-pos:2:0022', 1210.00, 181.50, 51.43, 1079.93, 'paid', 'card', 'served', '2026-07-30 02:12:48', NULL, '2026-07-29 19:47:48', '2026-07-29 20:42:48'),
(25, 2, 2, NULL, 'DEMO-POS-0023', 'completed', 'takeaway', NULL, NULL, NULL, NULL, NULL, NULL, 'Naresh Bhai Rout', '9471285687', NULL, 'Less spicy, please.', 'demo-pos:2:0023', 910.00, 45.50, 43.23, 907.73, 'paid', 'card', 'confirmed', '2026-09-12 05:09:19', NULL, '2026-09-11 22:44:19', '2026-09-11 23:39:19'),
(26, 2, 2, NULL, 'DEMO-POS-0024', 'completed', 'dine_in', 'DEMO-12', 2, 2, 12, 12, 3, NULL, NULL, NULL, 'Serve the drinks first.', 'demo-pos:2:0024', 930.00, 46.50, 44.18, 927.68, 'unpaid', NULL, 'pending', '2026-08-08 00:51:19', NULL, '2026-08-07 18:26:19', '2026-08-07 19:21:19'),
(27, 2, 2, NULL, 'DEMO-POS-0025', 'completed', 'delivery', NULL, NULL, NULL, NULL, NULL, NULL, 'Binoya Satishwar Toor', '9439638182', '51, Kamini Apartments, Bandra Darjeeling - 334211', 'Call on arrival.', 'demo-pos:2:0025', 750.00, 112.50, 31.88, 669.38, 'paid', 'cash', 'confirmed', '2026-10-21 05:58:41', NULL, '2026-10-20 23:33:41', '2026-10-21 00:28:41'),
(28, 2, 2, NULL, 'DEMO-POS-0026', 'completed', 'takeaway', NULL, NULL, NULL, NULL, NULL, NULL, 'Subhash Dani', '9920882944', NULL, NULL, 'demo-pos:2:0026', 720.00, 108.00, 30.60, 642.60, 'paid', 'upi', 'preparing', '2026-08-06 16:26:38', NULL, '2026-08-06 10:01:38', '2026-08-06 10:56:38'),
(29, 2, 2, NULL, 'DEMO-POS-0027', 'completed', 'dine_in', 'DEMO-03', 2, 2, 3, 3, 2, NULL, NULL, NULL, 'No cutlery needed.', 'demo-pos:2:0027', 1380.00, 69.00, 65.55, 1376.55, 'paid', 'cash', 'ready', '2026-08-13 07:54:28', NULL, '2026-08-13 01:29:28', '2026-08-13 02:24:28'),
(30, 2, 2, NULL, 'DEMO-POS-0028', 'completed', 'delivery', NULL, NULL, NULL, NULL, NULL, NULL, 'Indira Raval', '9780491529', '21, Vikhroli, Mumbai - 245672', 'Less spicy, please.', 'demo-pos:2:0028', 1360.00, 204.00, 57.80, 1213.80, 'unpaid', NULL, 'dispatched', '2026-09-07 04:27:08', NULL, '2026-09-06 22:02:08', '2026-09-06 22:57:08'),
(31, 2, 2, NULL, 'DEMO-POS-0029', 'completed', 'dine_in', 'DEMO-05', 2, 2, 5, 5, 3, NULL, NULL, NULL, NULL, 'demo-pos:2:0029', 240.00, 0.00, 12.00, 252.00, 'paid', 'cash', 'completed', '2026-09-27 22:13:11', NULL, '2026-09-27 15:48:11', '2026-09-27 16:43:11'),
(32, 2, 2, NULL, 'DEMO-POS-0030', 'completed', 'takeaway', NULL, NULL, NULL, NULL, NULL, NULL, 'Amrit Singh Zacharia', '9560989488', NULL, NULL, 'demo-pos:2:0030', 210.00, 21.00, 9.45, 198.45, 'paid', 'cash', 'pending', '2026-09-24 03:17:05', NULL, '2026-09-23 20:52:05', '2026-09-23 21:47:05'),
(33, 2, 2, NULL, 'DEMO-POS-0031', 'completed', 'dine_in', 'DEMO-07', 2, 2, 7, 7, 1, NULL, NULL, NULL, NULL, 'demo-pos:2:0031', 540.00, 64.80, 23.76, 498.96, 'paid', 'upi', 'confirmed', '2026-08-19 01:05:46', NULL, '2026-08-18 18:40:46', '2026-08-18 19:35:46'),
(34, 2, 2, NULL, 'DEMO-POS-0032', 'completed', 'dine_in', 'DEMO-08', 2, 2, 8, 8, 4, NULL, NULL, NULL, NULL, 'demo-pos:2:0032', 1050.00, 126.00, 46.20, 970.20, 'unpaid', NULL, 'preparing', '2026-09-07 07:53:49', NULL, '2026-09-07 01:28:49', '2026-09-07 02:23:49'),
(35, 2, 2, NULL, 'DEMO-POS-0033', 'completed', 'takeaway', NULL, NULL, NULL, NULL, NULL, NULL, 'Suraj Dev Persaud', '9283034607', NULL, 'Serve the drinks first.', 'demo-pos:2:0033', 160.00, 0.00, 8.00, 168.00, 'paid', 'card', 'confirmed', '2026-08-07 06:38:15', NULL, '2026-08-07 00:13:15', '2026-08-07 01:08:15'),
(36, 2, 2, NULL, 'DEMO-POS-0034', 'completed', 'dine_in', 'DEMO-10', 2, 2, 10, 10, 1, NULL, NULL, NULL, 'Call on arrival.', 'demo-pos:2:0034', 380.00, 30.40, 17.48, 367.08, 'paid', 'cash', 'served', '2026-10-12 12:52:03', NULL, '2026-10-12 06:27:03', '2026-10-12 07:22:03'),
(37, 2, 2, NULL, 'DEMO-POS-0035', 'completed', 'delivery', NULL, NULL, NULL, NULL, NULL, NULL, 'Nancy Jha', '9001687992', '82, Manoj Society, Tanay Nagar Patna - 414130', NULL, 'demo-pos:2:0035', 1450.00, 145.00, 65.25, 1370.25, 'paid', 'card', 'completed', '2026-08-14 16:17:10', NULL, '2026-08-14 09:52:10', '2026-08-14 10:47:10'),
(38, 2, 2, NULL, 'DEMO-POS-0036', 'completed', 'takeaway', NULL, NULL, NULL, NULL, NULL, NULL, 'Chitranjan Ram Rajan', '9540902378', NULL, NULL, 'demo-pos:2:0036', 1830.00, 0.00, 91.50, 1921.50, 'unpaid', NULL, 'preparing', '2026-08-01 01:44:08', NULL, '2026-07-31 19:19:08', '2026-07-31 20:14:08'),
(39, 2, 2, NULL, 'DEMO-POS-0037', 'completed', 'dine_in', 'DEMO-01', 2, 2, 1, 1, 1, NULL, NULL, NULL, 'Less spicy, please.', 'demo-pos:2:0037', 180.00, 9.00, 8.55, 179.55, 'paid', 'card', 'confirmed', '2026-08-19 11:27:09', NULL, '2026-08-19 05:02:09', '2026-08-19 05:57:09'),
(40, 2, 2, NULL, 'DEMO-POS-0038', 'completed', 'delivery', NULL, NULL, NULL, NULL, NULL, NULL, 'Mehul D’Alia', '9743271520', '15, Dipti Chowk, Noida - 439000', NULL, 'demo-pos:2:0038', 890.00, 71.20, 40.94, 859.74, 'paid', 'upi', 'preparing', '2026-08-07 13:28:24', NULL, '2026-08-07 07:03:24', '2026-08-07 07:58:24'),
(41, 2, 2, NULL, 'DEMO-POS-0039', 'completed', 'dine_in', 'DEMO-03', 2, 2, 3, 3, 3, NULL, NULL, NULL, 'No cutlery needed.', 'demo-pos:2:0039', 870.00, 69.60, 40.02, 840.42, 'paid', 'cash', 'ready', '2026-08-15 11:01:35', NULL, '2026-08-15 04:36:35', '2026-08-15 05:31:35'),
(42, 2, 2, NULL, 'DEMO-POS-0040', 'completed', 'takeaway', NULL, NULL, NULL, NULL, NULL, NULL, 'Alex Sen', '9064277223', NULL, 'Call on arrival.', 'demo-pos:2:0040', 880.00, 70.40, 40.48, 850.08, 'unpaid', NULL, 'pending', '2026-10-01 05:19:44', NULL, '2026-09-30 22:54:44', '2026-09-30 23:49:44'),
(43, 2, 2, NULL, 'DEMO-POS-0041', 'completed', 'dine_in', 'DEMO-05', 2, 2, 5, 5, 3, NULL, NULL, NULL, NULL, 'demo-pos:2:0041', 1200.00, 180.00, 51.00, 1071.00, 'paid', 'card', 'completed', '2026-09-04 18:45:55', NULL, '2026-09-04 12:20:55', '2026-09-04 13:15:55'),
(44, 2, 2, NULL, 'DEMO-POS-0042', 'completed', 'dine_in', 'DEMO-06', 2, 2, 6, 6, 4, NULL, NULL, NULL, NULL, 'demo-pos:2:0042', 260.00, 20.80, 11.96, 251.16, 'paid', 'cash', 'pending', '2026-10-12 01:28:07', NULL, '2026-10-11 19:03:07', '2026-10-11 19:58:07'),
(45, 2, 2, NULL, 'DEMO-POS-0043', 'completed', 'takeaway', NULL, NULL, NULL, NULL, NULL, NULL, 'Subhash Prasad Gagrani', '9225639326', NULL, 'No cutlery needed.', 'demo-pos:2:0043', 1210.00, 0.00, 60.50, 1270.50, 'paid', 'card', 'confirmed', '2026-08-10 08:43:55', NULL, '2026-08-10 02:18:55', '2026-08-10 03:13:55'),
(46, 2, 2, NULL, 'DEMO-POS-0044', 'completed', 'dine_in', 'DEMO-08', 2, 2, 8, 8, 5, NULL, NULL, NULL, 'No cutlery needed.', 'demo-pos:2:0044', 400.00, 0.00, 20.00, 420.00, 'unpaid', NULL, 'preparing', '2026-08-25 09:54:12', NULL, '2026-08-25 03:29:12', '2026-08-25 04:24:12'),
(47, 2, 2, NULL, 'DEMO-POS-0045', 'completed', 'delivery', NULL, NULL, NULL, NULL, NULL, NULL, 'Prabha Faraz Palan', '9408836723', '71, Vikhroli, Gurgaon - 559951', 'No cutlery needed.', 'demo-pos:2:0045', 1350.00, 108.00, 62.10, 1304.10, 'paid', 'upi', 'ready', '2026-07-27 18:04:48', NULL, '2026-07-27 11:39:48', '2026-07-27 12:34:48'),
(48, 2, 2, NULL, 'DEMO-POS-0046', 'completed', 'takeaway', NULL, NULL, NULL, NULL, NULL, NULL, 'Meghana Baber Oak', '9400107153', NULL, NULL, 'demo-pos:2:0046', 590.00, 88.50, 25.08, 526.58, 'paid', 'card', 'preparing', '2026-10-12 16:39:27', NULL, '2026-10-12 10:14:27', '2026-10-12 11:09:27'),
(49, 2, 2, NULL, 'DEMO-POS-0047', 'completed', 'dine_in', 'DEMO-11', 2, 2, 11, 11, 3, NULL, NULL, NULL, NULL, 'demo-pos:2:0047', 980.00, 147.00, 41.65, 874.65, 'paid', 'card', 'completed', '2026-09-07 17:59:14', NULL, '2026-09-07 11:34:14', '2026-09-07 12:29:14'),
(50, 2, 2, NULL, 'DEMO-POS-0048', 'completed', 'delivery', NULL, NULL, NULL, NULL, NULL, NULL, 'Amrit Banerjee', '9034641584', '41, ManishGarh, Jabalpur - 233187', NULL, 'demo-pos:2:0048', 880.00, 132.00, 37.40, 785.40, 'unpaid', NULL, 'pending', '2026-09-18 04:41:09', NULL, '2026-09-17 22:16:09', '2026-09-17 23:11:09'),
(51, 2, 2, NULL, 'DEMO-POS-0049', 'completed', 'dine_in', 'DEMO-01', 2, 2, 1, 1, 1, NULL, NULL, NULL, 'No cutlery needed.', 'demo-pos:2:0049', 570.00, 57.00, 25.65, 538.65, 'paid', 'upi', 'confirmed', '2026-10-11 09:27:17', NULL, '2026-10-11 03:02:17', '2026-10-11 03:57:17'),
(52, 2, 2, NULL, 'DEMO-POS-0050', 'completed', 'takeaway', NULL, NULL, NULL, NULL, NULL, NULL, 'Radhika Buch', '9707805550', NULL, NULL, 'demo-pos:2:0050', 670.00, 100.50, 28.48, 597.98, 'paid', 'cash', 'pending', '2026-09-30 14:35:58', NULL, '2026-09-30 08:10:58', '2026-09-30 09:05:58'),
(56, 2, 2, 2, 'HB-20261026-UK5SOK', 'draft', 'dine_in', NULL, NULL, NULL, NULL, NULL, 2, NULL, NULL, NULL, NULL, '799c3fe6-50da-48b7-822f-e20c3759ecd2', 850.00, 0.00, 42.50, 892.50, 'unpaid', 'cash', 'resumed', NULL, NULL, '2026-10-25 23:11:14', '2026-10-25 23:12:25'),
(58, 2, 2, 2, 'POS000058', 'completed', 'dine_in', 'DEMO-02', 2, 2, 2, 2, 2, NULL, NULL, NULL, NULL, '4180c658-7154-4f27-be94-44c5085b38cd', 380.00, 0.00, 19.00, 399.00, 'paid', 'cash', 'confirmed', '2026-10-26 08:18:57', NULL, '2026-10-26 02:48:57', '2026-10-26 03:36:39'),
(59, 2, 2, 2, 'POS000059', 'draft', 'dine_in', 'DEMO-03', 2, 2, 3, 3, 2, NULL, NULL, NULL, NULL, 'c6793e45-70d8-4172-8536-f036be4e43ca', 80.00, 0.00, 4.00, 84.00, 'unpaid', NULL, 'kot', NULL, NULL, '2026-10-26 03:49:32', '2026-10-26 03:49:32');

-- --------------------------------------------------------

--
-- Table structure for table `restaurant_pos_order_items`
--

CREATE TABLE `restaurant_pos_order_items` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `restaurant_id` bigint(20) UNSIGNED NOT NULL,
  `pos_order_id` bigint(20) UNSIGNED NOT NULL,
  `menu_item_id` bigint(20) UNSIGNED DEFAULT NULL,
  `menu_recipe_id` bigint(20) UNSIGNED DEFAULT NULL,
  `recipe_version` int(10) UNSIGNED DEFAULT NULL,
  `item_name` varchar(180) NOT NULL,
  `quantity` int(10) UNSIGNED NOT NULL,
  `unit_price` decimal(18,2) NOT NULL,
  `special_instructions` varchar(200) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `restaurant_pos_order_items`
--

INSERT INTO `restaurant_pos_order_items` (`id`, `restaurant_id`, `pos_order_id`, `menu_item_id`, `menu_recipe_id`, `recipe_version`, `item_name`, `quantity`, `unit_price`, `special_instructions`, `created_at`, `updated_at`) VALUES
(1, 2, 1, 64, NULL, NULL, 'Chicken Tikka', 1, 260.00, NULL, '2026-10-22 22:46:40', '2026-10-22 22:46:40'),
(2, 2, 1, 63, NULL, NULL, 'Chicken Kasha', 1, 220.00, NULL, '2026-10-22 22:46:40', '2026-10-22 22:46:40'),
(3, 2, 1, 62, NULL, NULL, 'Chicken Butter Masala', 1, 240.00, NULL, '2026-10-22 22:46:40', '2026-10-22 22:46:40'),
(4, 2, 2, 53, NULL, NULL, 'Egg Biryani', 1, 150.00, NULL, '2026-10-22 23:33:01', '2026-10-22 23:33:01'),
(5, 2, 2, 93, NULL, NULL, 'Cold Coffee', 1, 100.00, NULL, '2026-10-22 23:33:01', '2026-10-22 23:33:01'),
(6, 2, 3, 71, NULL, NULL, 'Paneer Butter Masala', 2, 220.00, NULL, '2026-08-04 10:18:03', '2026-08-04 10:18:03'),
(7, 2, 3, 51, NULL, NULL, 'Chicken Biryani', 3, 200.00, NULL, '2026-08-04 10:18:03', '2026-08-04 10:18:03'),
(8, 2, 3, 79, NULL, NULL, 'Veg Manchurian', 2, 180.00, NULL, '2026-08-04 10:18:03', '2026-08-04 10:18:03'),
(9, 2, 4, 66, NULL, NULL, 'Mutton Curry', 3, 300.00, NULL, '2026-08-06 07:32:48', '2026-08-06 07:32:48'),
(10, 2, 4, 98, NULL, NULL, 'Ice Cream', 1, 90.00, NULL, '2026-08-06 07:32:48', '2026-08-06 07:32:48'),
(11, 2, 4, 86, NULL, NULL, 'Veg Burger', 3, 90.00, NULL, '2026-08-06 07:32:48', '2026-08-06 07:32:48'),
(12, 2, 5, 70, NULL, NULL, 'Mutton Keema', 1, 270.00, NULL, '2026-08-21 15:18:37', '2026-08-21 15:18:37'),
(13, 2, 5, 58, NULL, NULL, 'Fried Rice', 2, 140.00, NULL, '2026-08-21 15:18:37', '2026-08-21 15:18:37'),
(14, 2, 5, 67, NULL, NULL, 'Mutton Kasha', 1, 330.00, NULL, '2026-08-21 15:18:37', '2026-08-21 15:18:37'),
(15, 2, 6, 56, NULL, NULL, 'Plain Rice', 1, 70.00, NULL, '2026-08-05 00:30:45', '2026-08-05 00:30:45'),
(16, 2, 6, 85, NULL, NULL, 'Veg Spring Roll', 1, 130.00, NULL, '2026-08-05 00:30:45', '2026-08-05 00:30:45'),
(17, 2, 7, 56, NULL, NULL, 'Plain Rice', 3, 70.00, NULL, '2026-08-16 23:35:40', '2026-08-16 23:35:40'),
(18, 2, 8, 74, NULL, NULL, 'Dal Tadka', 2, 120.00, NULL, '2026-08-11 17:14:33', '2026-08-11 17:14:33'),
(19, 2, 9, 55, NULL, NULL, 'Special Chicken Biryani', 2, 250.00, NULL, '2026-10-01 03:45:47', '2026-10-01 03:45:47'),
(20, 2, 10, 84, NULL, NULL, 'Chicken Lollipop', 3, 240.00, NULL, '2026-08-10 22:30:51', '2026-08-10 22:30:51'),
(21, 2, 10, 61, NULL, NULL, 'Chicken Curry', 3, 180.00, NULL, '2026-08-10 22:30:51', '2026-08-10 22:30:51'),
(22, 2, 11, 55, NULL, NULL, 'Special Chicken Biryani', 2, 250.00, NULL, '2026-08-29 06:43:40', '2026-08-29 06:43:40'),
(23, 2, 11, 61, NULL, NULL, 'Chicken Curry', 3, 180.00, NULL, '2026-08-29 06:43:40', '2026-08-29 06:43:40'),
(24, 2, 11, 66, NULL, NULL, 'Mutton Curry', 2, 300.00, NULL, '2026-08-29 06:43:40', '2026-08-29 06:43:40'),
(25, 2, 12, 87, NULL, NULL, 'Chicken Burger', 1, 140.00, NULL, '2026-10-11 16:20:37', '2026-10-11 16:20:37'),
(26, 2, 12, 100, NULL, NULL, 'Chocolate Brownie', 3, 150.00, NULL, '2026-10-11 16:20:37', '2026-10-11 16:20:37'),
(27, 2, 13, 56, NULL, NULL, 'Plain Rice', 2, 70.00, NULL, '2026-07-31 15:14:49', '2026-07-31 15:14:49'),
(28, 2, 13, 72, NULL, NULL, 'Shahi Paneer', 3, 240.00, NULL, '2026-07-31 15:14:49', '2026-07-31 15:14:49'),
(29, 2, 14, 64, NULL, NULL, 'Chicken Tikka', 2, 260.00, NULL, '2026-08-09 04:33:26', '2026-08-09 04:33:26'),
(30, 2, 14, 52, NULL, NULL, 'Mutton Biryani', 1, 280.00, NULL, '2026-08-09 04:33:26', '2026-08-09 04:33:26'),
(31, 2, 14, 70, NULL, NULL, 'Mutton Keema', 1, 270.00, NULL, '2026-08-09 04:33:26', '2026-08-09 04:33:26'),
(32, 2, 14, 51, NULL, NULL, 'Chicken Biryani', 1, 200.00, NULL, '2026-08-09 04:33:26', '2026-08-09 04:33:26'),
(33, 2, 15, 53, NULL, NULL, 'Egg Biryani', 1, 150.00, NULL, '2026-08-20 06:17:42', '2026-08-20 06:17:42'),
(34, 2, 15, 66, NULL, NULL, 'Mutton Curry', 3, 300.00, NULL, '2026-08-20 06:17:42', '2026-08-20 06:17:42'),
(35, 2, 16, 72, NULL, NULL, 'Shahi Paneer', 3, 240.00, NULL, '2026-10-18 15:09:20', '2026-10-18 15:09:20'),
(36, 2, 17, 67, NULL, NULL, 'Mutton Kasha', 2, 330.00, NULL, '2026-08-27 05:29:24', '2026-08-27 05:29:24'),
(37, 2, 18, 85, NULL, NULL, 'Veg Spring Roll', 3, 130.00, NULL, '2026-08-23 11:23:41', '2026-08-23 11:23:41'),
(38, 2, 18, 61, NULL, NULL, 'Chicken Curry', 1, 180.00, NULL, '2026-08-23 11:23:41', '2026-08-23 11:23:41'),
(39, 2, 18, 72, NULL, NULL, 'Shahi Paneer', 3, 240.00, NULL, '2026-08-23 11:23:41', '2026-08-23 11:23:41'),
(40, 2, 18, 91, NULL, NULL, 'Tea', 2, 30.00, NULL, '2026-08-23 11:23:41', '2026-08-23 11:23:41'),
(41, 2, 19, 53, NULL, NULL, 'Egg Biryani', 3, 150.00, NULL, '2026-08-17 02:18:37', '2026-08-17 02:18:37'),
(42, 2, 19, 75, NULL, NULL, 'Aloo Gobi', 3, 130.00, NULL, '2026-08-17 02:18:37', '2026-08-17 02:18:37'),
(43, 2, 19, 69, NULL, NULL, 'Mutton Rezala', 2, 340.00, NULL, '2026-08-17 02:18:37', '2026-08-17 02:18:37'),
(44, 2, 20, 77, NULL, NULL, 'Egg Chowmein', 3, 150.00, NULL, '2026-09-28 06:31:49', '2026-09-28 06:31:49'),
(45, 2, 20, 85, NULL, NULL, 'Veg Spring Roll', 1, 130.00, NULL, '2026-09-28 06:31:49', '2026-09-28 06:31:49'),
(46, 2, 21, 52, NULL, NULL, 'Mutton Biryani', 1, 280.00, NULL, '2026-10-07 23:19:26', '2026-10-07 23:19:26'),
(47, 2, 21, 94, NULL, NULL, 'Cola', 3, 40.00, NULL, '2026-10-07 23:19:26', '2026-10-07 23:19:26'),
(48, 2, 22, 67, NULL, NULL, 'Mutton Kasha', 1, 330.00, NULL, '2026-08-05 16:34:33', '2026-08-05 16:34:33'),
(49, 2, 22, 70, NULL, NULL, 'Mutton Keema', 2, 270.00, NULL, '2026-08-05 16:34:33', '2026-08-05 16:34:33'),
(50, 2, 23, 54, NULL, NULL, 'Veg Biryani', 3, 130.00, NULL, '2026-07-27 16:51:08', '2026-07-27 16:51:08'),
(51, 2, 23, 51, NULL, NULL, 'Chicken Biryani', 2, 200.00, NULL, '2026-07-27 16:51:08', '2026-07-27 16:51:08'),
(52, 2, 24, 70, NULL, NULL, 'Mutton Keema', 3, 270.00, NULL, '2026-07-29 19:47:48', '2026-07-29 19:47:48'),
(53, 2, 24, 67, NULL, NULL, 'Mutton Kasha', 1, 330.00, NULL, '2026-07-29 19:47:48', '2026-07-29 19:47:48'),
(54, 2, 24, 95, NULL, NULL, 'Fresh Lime Soda', 1, 70.00, NULL, '2026-07-29 19:47:48', '2026-07-29 19:47:48'),
(55, 2, 25, 72, NULL, NULL, 'Shahi Paneer', 3, 240.00, NULL, '2026-09-11 22:44:19', '2026-09-11 22:44:19'),
(56, 2, 25, 78, NULL, NULL, 'Chicken Chowmein', 1, 190.00, NULL, '2026-09-11 22:44:19', '2026-09-11 22:44:19'),
(57, 2, 26, 94, NULL, NULL, 'Cola', 2, 40.00, NULL, '2026-08-07 18:26:19', '2026-08-07 18:26:19'),
(58, 2, 26, 51, NULL, NULL, 'Chicken Biryani', 2, 200.00, NULL, '2026-08-07 18:26:19', '2026-08-07 18:26:19'),
(59, 2, 26, 97, NULL, NULL, 'Rasgulla', 3, 60.00, NULL, '2026-08-07 18:26:19', '2026-08-07 18:26:19'),
(60, 2, 26, 70, NULL, NULL, 'Mutton Keema', 1, 270.00, NULL, '2026-08-07 18:26:19', '2026-08-07 18:26:19'),
(61, 2, 27, 84, NULL, NULL, 'Chicken Lollipop', 2, 240.00, NULL, '2026-10-20 23:33:41', '2026-10-20 23:33:41'),
(62, 2, 27, 85, NULL, NULL, 'Veg Spring Roll', 1, 130.00, NULL, '2026-10-20 23:33:41', '2026-10-20 23:33:41'),
(63, 2, 27, 56, NULL, NULL, 'Plain Rice', 2, 70.00, NULL, '2026-10-20 23:33:41', '2026-10-20 23:33:41'),
(64, 2, 28, 84, NULL, NULL, 'Chicken Lollipop', 3, 240.00, NULL, '2026-08-06 10:01:38', '2026-08-06 10:01:38'),
(65, 2, 29, 97, NULL, NULL, 'Rasgulla', 3, 60.00, NULL, '2026-08-13 01:29:28', '2026-08-13 01:29:28'),
(66, 2, 29, 88, NULL, NULL, 'Veg Sandwich', 3, 80.00, NULL, '2026-08-13 01:29:28', '2026-08-13 01:29:28'),
(67, 2, 29, 52, NULL, NULL, 'Mutton Biryani', 3, 280.00, NULL, '2026-08-13 01:29:28', '2026-08-13 01:29:28'),
(68, 2, 29, 74, NULL, NULL, 'Dal Tadka', 1, 120.00, NULL, '2026-08-13 01:29:28', '2026-08-13 01:29:28'),
(69, 2, 30, 68, NULL, NULL, 'Mutton Rogan Josh', 2, 350.00, NULL, '2026-09-06 22:02:08', '2026-09-06 22:02:08'),
(70, 2, 30, 91, NULL, NULL, 'Tea', 3, 30.00, NULL, '2026-09-06 22:02:08', '2026-09-06 22:02:08'),
(71, 2, 30, 60, NULL, NULL, 'Chicken Fried Rice', 3, 190.00, NULL, '2026-09-06 22:02:08', '2026-09-06 22:02:08'),
(72, 2, 31, 84, NULL, NULL, 'Chicken Lollipop', 1, 240.00, NULL, '2026-09-27 15:48:11', '2026-09-27 15:48:11'),
(73, 2, 32, 99, NULL, NULL, 'Mishti Doi', 3, 70.00, NULL, '2026-09-23 20:52:05', '2026-09-23 20:52:05'),
(74, 2, 33, 61, NULL, NULL, 'Chicken Curry', 3, 180.00, NULL, '2026-08-18 18:40:46', '2026-08-18 18:40:46'),
(75, 2, 34, 84, NULL, NULL, 'Chicken Lollipop', 1, 240.00, NULL, '2026-09-07 01:28:49', '2026-09-07 01:28:49'),
(76, 2, 34, 70, NULL, NULL, 'Mutton Keema', 3, 270.00, NULL, '2026-09-07 01:28:49', '2026-09-07 01:28:49'),
(77, 2, 35, 98, NULL, NULL, 'Ice Cream', 1, 90.00, NULL, '2026-08-07 00:13:15', '2026-08-07 00:13:15'),
(78, 2, 35, 56, NULL, NULL, 'Plain Rice', 1, 70.00, NULL, '2026-08-07 00:13:15', '2026-08-07 00:13:15'),
(79, 2, 36, 99, NULL, NULL, 'Mishti Doi', 2, 70.00, NULL, '2026-10-12 06:27:03', '2026-10-12 06:27:03'),
(80, 2, 36, 72, NULL, NULL, 'Shahi Paneer', 1, 240.00, NULL, '2026-10-12 06:27:03', '2026-10-12 06:27:03'),
(81, 2, 37, 67, NULL, NULL, 'Mutton Kasha', 3, 330.00, NULL, '2026-08-14 09:52:10', '2026-08-14 09:52:10'),
(82, 2, 37, 83, NULL, NULL, 'French Fries', 3, 100.00, NULL, '2026-08-14 09:52:10', '2026-08-14 09:52:10'),
(83, 2, 37, 96, NULL, NULL, 'Gulab Jamun', 2, 80.00, NULL, '2026-08-14 09:52:10', '2026-08-14 09:52:10'),
(84, 2, 38, 55, NULL, NULL, 'Special Chicken Biryani', 3, 250.00, NULL, '2026-07-31 19:19:08', '2026-07-31 19:19:08'),
(85, 2, 38, 79, NULL, NULL, 'Veg Manchurian', 2, 180.00, NULL, '2026-07-31 19:19:08', '2026-07-31 19:19:08'),
(86, 2, 38, 84, NULL, NULL, 'Chicken Lollipop', 3, 240.00, NULL, '2026-07-31 19:19:08', '2026-07-31 19:19:08'),
(87, 2, 39, 86, NULL, NULL, 'Veg Burger', 2, 90.00, NULL, '2026-08-19 05:02:09', '2026-08-19 05:02:09'),
(88, 2, 40, 86, NULL, NULL, 'Veg Burger', 2, 90.00, NULL, '2026-08-07 07:03:24', '2026-08-07 07:03:24'),
(89, 2, 40, 73, NULL, NULL, 'Mixed Veg', 2, 140.00, NULL, '2026-08-07 07:03:24', '2026-08-07 07:03:24'),
(90, 2, 40, 66, NULL, NULL, 'Mutton Curry', 1, 300.00, NULL, '2026-08-07 07:03:24', '2026-08-07 07:03:24'),
(91, 2, 40, 75, NULL, NULL, 'Aloo Gobi', 1, 130.00, NULL, '2026-08-07 07:03:24', '2026-08-07 07:03:24'),
(92, 2, 41, 68, NULL, NULL, 'Mutton Rogan Josh', 1, 350.00, NULL, '2026-08-15 04:36:35', '2026-08-15 04:36:35'),
(93, 2, 41, 83, NULL, NULL, 'French Fries', 3, 100.00, NULL, '2026-08-15 04:36:35', '2026-08-15 04:36:35'),
(94, 2, 41, 63, NULL, NULL, 'Chicken Kasha', 1, 220.00, NULL, '2026-08-15 04:36:35', '2026-08-15 04:36:35'),
(95, 2, 42, 57, NULL, NULL, 'Jeera Rice', 1, 110.00, NULL, '2026-09-30 22:54:44', '2026-09-30 22:54:44'),
(96, 2, 42, 55, NULL, NULL, 'Special Chicken Biryani', 1, 250.00, NULL, '2026-09-30 22:54:44', '2026-09-30 22:54:44'),
(97, 2, 42, 64, NULL, NULL, 'Chicken Tikka', 2, 260.00, NULL, '2026-09-30 22:54:44', '2026-09-30 22:54:44'),
(98, 2, 43, 84, NULL, NULL, 'Chicken Lollipop', 2, 240.00, NULL, '2026-09-04 12:20:55', '2026-09-04 12:20:55'),
(99, 2, 43, 72, NULL, NULL, 'Shahi Paneer', 3, 240.00, NULL, '2026-09-04 12:20:55', '2026-09-04 12:20:55'),
(100, 2, 44, 75, NULL, NULL, 'Aloo Gobi', 2, 130.00, NULL, '2026-10-11 19:03:07', '2026-10-11 19:03:07'),
(101, 2, 45, 96, NULL, NULL, 'Gulab Jamun', 3, 80.00, NULL, '2026-08-10 02:18:55', '2026-08-10 02:18:55'),
(102, 2, 45, 95, NULL, NULL, 'Fresh Lime Soda', 1, 70.00, NULL, '2026-08-10 02:18:55', '2026-08-10 02:18:55'),
(103, 2, 45, 72, NULL, NULL, 'Shahi Paneer', 1, 240.00, NULL, '2026-08-10 02:18:55', '2026-08-10 02:18:55'),
(104, 2, 45, 67, NULL, NULL, 'Mutton Kasha', 2, 330.00, NULL, '2026-08-10 02:18:55', '2026-08-10 02:18:55'),
(105, 2, 46, 51, NULL, NULL, 'Chicken Biryani', 2, 200.00, NULL, '2026-08-25 03:29:12', '2026-08-25 03:29:12'),
(106, 2, 47, 89, NULL, NULL, 'Chicken Sandwich', 3, 120.00, NULL, '2026-07-27 11:39:48', '2026-07-27 11:39:48'),
(107, 2, 47, 65, NULL, NULL, 'Chilli Chicken', 3, 210.00, NULL, '2026-07-27 11:39:48', '2026-07-27 11:39:48'),
(108, 2, 47, 61, NULL, NULL, 'Chicken Curry', 2, 180.00, NULL, '2026-07-27 11:39:48', '2026-07-27 11:39:48'),
(109, 2, 48, 59, NULL, NULL, 'Egg Fried Rice', 2, 160.00, NULL, '2026-10-12 10:14:27', '2026-10-12 10:14:27'),
(110, 2, 48, 70, NULL, NULL, 'Mutton Keema', 1, 270.00, NULL, '2026-10-12 10:14:27', '2026-10-12 10:14:27'),
(111, 2, 49, 97, NULL, NULL, 'Rasgulla', 3, 60.00, NULL, '2026-09-07 11:34:14', '2026-09-07 11:34:14'),
(112, 2, 49, 100, NULL, NULL, 'Chocolate Brownie', 3, 150.00, NULL, '2026-09-07 11:34:14', '2026-09-07 11:34:14'),
(113, 2, 49, 75, NULL, NULL, 'Aloo Gobi', 1, 130.00, NULL, '2026-09-07 11:34:14', '2026-09-07 11:34:14'),
(114, 2, 49, 80, NULL, NULL, 'Chicken Manchurian', 1, 220.00, NULL, '2026-09-07 11:34:14', '2026-09-07 11:34:14'),
(115, 2, 50, 75, NULL, NULL, 'Aloo Gobi', 1, 130.00, NULL, '2026-09-17 22:16:09', '2026-09-17 22:16:09'),
(116, 2, 50, 55, NULL, NULL, 'Special Chicken Biryani', 3, 250.00, NULL, '2026-09-17 22:16:09', '2026-09-17 22:16:09'),
(117, 2, 51, 91, NULL, NULL, 'Tea', 3, 30.00, NULL, '2026-10-11 03:02:17', '2026-10-11 03:02:17'),
(118, 2, 51, 62, NULL, NULL, 'Chicken Butter Masala', 2, 240.00, NULL, '2026-10-11 03:02:17', '2026-10-11 03:02:17'),
(119, 2, 52, 58, NULL, NULL, 'Fried Rice', 2, 140.00, NULL, '2026-09-30 08:10:58', '2026-09-30 08:10:58'),
(120, 2, 52, 91, NULL, NULL, 'Tea', 1, 30.00, NULL, '2026-09-30 08:10:58', '2026-09-30 08:10:58'),
(121, 2, 52, 93, NULL, NULL, 'Cold Coffee', 2, 100.00, NULL, '2026-09-30 08:10:58', '2026-09-30 08:10:58'),
(122, 2, 52, 88, NULL, NULL, 'Veg Sandwich', 2, 80.00, NULL, '2026-09-30 08:10:58', '2026-09-30 08:10:58'),
(128, 2, 56, 92, NULL, NULL, 'Coffee', 1, 50.00, NULL, '2026-10-25 23:11:14', '2026-10-25 23:11:14'),
(129, 2, 56, 77, NULL, NULL, 'Egg Chowmein', 1, 150.00, NULL, '2026-10-25 23:11:14', '2026-10-25 23:11:14'),
(130, 2, 56, 57, NULL, NULL, 'Jeera Rice', 1, 110.00, NULL, '2026-10-25 23:11:14', '2026-10-25 23:11:14'),
(131, 2, 56, 82, NULL, NULL, 'Paneer Pakora', 1, 150.00, NULL, '2026-10-25 23:11:14', '2026-10-25 23:11:14'),
(132, 2, 56, 67, NULL, NULL, 'Mutton Kasha', 1, 330.00, NULL, '2026-10-25 23:11:14', '2026-10-25 23:11:14'),
(133, 2, 56, 97, NULL, NULL, 'Rasgulla', 1, 60.00, NULL, '2026-10-25 23:11:14', '2026-10-25 23:11:14'),
(138, 2, 58, 66, NULL, NULL, 'Mutton Curry', 1, 300.00, NULL, '2026-10-26 02:48:57', '2026-10-26 02:48:57'),
(139, 2, 58, 96, NULL, NULL, 'Gulab Jamun', 1, 80.00, NULL, '2026-10-26 02:48:57', '2026-10-26 02:48:57'),
(140, 2, 59, 96, NULL, NULL, 'Gulab Jamun', 1, 80.00, NULL, '2026-10-26 03:49:32', '2026-10-26 03:49:32');

-- --------------------------------------------------------

--
-- Table structure for table `restaurant_pos_order_item_ingredients`
--

CREATE TABLE `restaurant_pos_order_item_ingredients` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `restaurant_id` bigint(20) UNSIGNED NOT NULL,
  `order_item_id` bigint(20) UNSIGNED NOT NULL,
  `inventory_item_id` bigint(20) UNSIGNED NOT NULL,
  `unit_id` bigint(20) UNSIGNED NOT NULL,
  `quantity_per_serving` decimal(18,6) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `restaurant_pos_order_status_history`
--

CREATE TABLE `restaurant_pos_order_status_history` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `restaurant_id` bigint(20) UNSIGNED NOT NULL,
  `pos_order_id` bigint(20) UNSIGNED NOT NULL,
  `actor_id` bigint(20) UNSIGNED DEFAULT NULL,
  `actor_type` varchar(24) NOT NULL,
  `from_status` varchar(24) DEFAULT NULL,
  `to_status` varchar(24) NOT NULL,
  `reason` text DEFAULT NULL,
  `changed_at` datetime NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `restaurant_pos_order_status_history`
--

INSERT INTO `restaurant_pos_order_status_history` (`id`, `restaurant_id`, `pos_order_id`, `actor_id`, `actor_type`, `from_status`, `to_status`, `reason`, `changed_at`, `created_at`, `updated_at`) VALUES
(1, 2, 2, 2, 'restaurant_user', NULL, 'pending', NULL, '2026-10-23 05:03:01', '2026-10-22 23:33:01', '2026-10-22 23:33:01'),
(2, 2, 3, 2, 'restaurant_user', NULL, 'pending', 'Demo POS order lifecycle.', '2026-08-04 15:48:03', '2026-08-04 10:18:03', '2026-08-04 10:18:03'),
(3, 2, 3, 2, 'restaurant_user', 'pending', 'confirmed', 'Demo POS order lifecycle.', '2026-08-04 15:56:03', '2026-08-04 10:26:03', '2026-08-04 10:26:03'),
(4, 2, 4, 2, 'restaurant_user', NULL, 'pending', 'Demo POS order lifecycle.', '2026-08-06 13:02:48', '2026-08-06 07:32:48', '2026-08-06 07:32:48'),
(5, 2, 4, 2, 'restaurant_user', 'pending', 'confirmed', 'Demo POS order lifecycle.', '2026-08-06 13:10:48', '2026-08-06 07:40:48', '2026-08-06 07:40:48'),
(6, 2, 4, 2, 'restaurant_user', 'confirmed', 'preparing', 'Demo POS order lifecycle.', '2026-08-06 13:18:48', '2026-08-06 07:48:48', '2026-08-06 07:48:48'),
(7, 2, 5, 2, 'restaurant_user', NULL, 'pending', 'Demo POS order lifecycle.', '2026-08-21 20:48:37', '2026-08-21 15:18:37', '2026-08-21 15:18:37'),
(8, 2, 5, 2, 'restaurant_user', 'pending', 'confirmed', 'Demo POS order lifecycle.', '2026-08-21 20:56:37', '2026-08-21 15:26:37', '2026-08-21 15:26:37'),
(9, 2, 6, 2, 'restaurant_user', NULL, 'pending', 'Demo POS order lifecycle.', '2026-08-05 06:00:45', '2026-08-05 00:30:45', '2026-08-05 00:30:45'),
(10, 2, 6, 2, 'restaurant_user', 'pending', 'confirmed', 'Demo POS order lifecycle.', '2026-08-05 06:08:45', '2026-08-05 00:38:45', '2026-08-05 00:38:45'),
(11, 2, 6, 2, 'restaurant_user', 'confirmed', 'preparing', 'Demo POS order lifecycle.', '2026-08-05 06:16:45', '2026-08-05 00:46:45', '2026-08-05 00:46:45'),
(12, 2, 6, 2, 'restaurant_user', 'preparing', 'ready', 'Demo POS order lifecycle.', '2026-08-05 06:24:45', '2026-08-05 00:54:45', '2026-08-05 00:54:45'),
(13, 2, 6, 2, 'restaurant_user', 'ready', 'served', 'Demo POS order lifecycle.', '2026-08-05 06:32:45', '2026-08-05 01:02:45', '2026-08-05 01:02:45'),
(14, 2, 7, 2, 'restaurant_user', NULL, 'pending', 'Demo POS order lifecycle.', '2026-08-17 05:05:40', '2026-08-16 23:35:40', '2026-08-16 23:35:40'),
(15, 2, 7, 2, 'restaurant_user', 'pending', 'confirmed', 'Demo POS order lifecycle.', '2026-08-17 05:13:40', '2026-08-16 23:43:40', '2026-08-16 23:43:40'),
(16, 2, 7, 2, 'restaurant_user', 'confirmed', 'preparing', 'Demo POS order lifecycle.', '2026-08-17 05:21:40', '2026-08-16 23:51:40', '2026-08-16 23:51:40'),
(17, 2, 7, 2, 'restaurant_user', 'preparing', 'ready', 'Demo POS order lifecycle.', '2026-08-17 05:29:40', '2026-08-16 23:59:40', '2026-08-16 23:59:40'),
(18, 2, 7, 2, 'restaurant_user', 'ready', 'dispatched', 'Demo POS order lifecycle.', '2026-08-17 05:37:40', '2026-08-17 00:07:40', '2026-08-17 00:07:40'),
(19, 2, 7, 2, 'restaurant_user', 'dispatched', 'completed', 'Demo POS order lifecycle.', '2026-08-17 05:45:40', '2026-08-17 00:15:40', '2026-08-17 00:15:40'),
(20, 2, 8, 2, 'restaurant_user', NULL, 'pending', 'Demo POS order lifecycle.', '2026-08-11 22:44:33', '2026-08-11 17:14:33', '2026-08-11 17:14:33'),
(21, 2, 8, 2, 'restaurant_user', 'pending', 'confirmed', 'Demo POS order lifecycle.', '2026-08-11 22:52:33', '2026-08-11 17:22:33', '2026-08-11 17:22:33'),
(22, 2, 8, 2, 'restaurant_user', 'confirmed', 'preparing', 'Demo POS order lifecycle.', '2026-08-11 23:00:33', '2026-08-11 17:30:33', '2026-08-11 17:30:33'),
(23, 2, 9, 2, 'restaurant_user', NULL, 'pending', 'Demo POS order lifecycle.', '2026-10-01 09:15:47', '2026-10-01 03:45:47', '2026-10-01 03:45:47'),
(24, 2, 9, 2, 'restaurant_user', 'pending', 'confirmed', 'Demo POS order lifecycle.', '2026-10-01 09:23:47', '2026-10-01 03:53:47', '2026-10-01 03:53:47'),
(25, 2, 10, 2, 'restaurant_user', NULL, 'pending', 'Demo POS order lifecycle.', '2026-08-11 04:00:51', '2026-08-10 22:30:51', '2026-08-10 22:30:51'),
(26, 2, 10, 2, 'restaurant_user', 'pending', 'confirmed', 'Demo POS order lifecycle.', '2026-08-11 04:08:51', '2026-08-10 22:38:51', '2026-08-10 22:38:51'),
(27, 2, 10, 2, 'restaurant_user', 'confirmed', 'preparing', 'Demo POS order lifecycle.', '2026-08-11 04:16:51', '2026-08-10 22:46:51', '2026-08-10 22:46:51'),
(28, 2, 11, 2, 'restaurant_user', NULL, 'pending', 'Demo POS order lifecycle.', '2026-08-29 12:13:40', '2026-08-29 06:43:40', '2026-08-29 06:43:40'),
(29, 2, 11, 2, 'restaurant_user', 'pending', 'confirmed', 'Demo POS order lifecycle.', '2026-08-29 12:21:40', '2026-08-29 06:51:40', '2026-08-29 06:51:40'),
(30, 2, 11, 2, 'restaurant_user', 'confirmed', 'preparing', 'Demo POS order lifecycle.', '2026-08-29 12:29:40', '2026-08-29 06:59:40', '2026-08-29 06:59:40'),
(31, 2, 11, 2, 'restaurant_user', 'preparing', 'ready', 'Demo POS order lifecycle.', '2026-08-29 12:37:40', '2026-08-29 07:07:40', '2026-08-29 07:07:40'),
(32, 2, 12, 2, 'restaurant_user', NULL, 'pending', 'Demo POS order lifecycle.', '2026-10-11 21:50:37', '2026-10-11 16:20:37', '2026-10-11 16:20:37'),
(33, 2, 13, 2, 'restaurant_user', NULL, 'pending', 'Demo POS order lifecycle.', '2026-07-31 20:44:49', '2026-07-31 15:14:49', '2026-07-31 15:14:49'),
(34, 2, 13, 2, 'restaurant_user', 'pending', 'confirmed', 'Demo POS order lifecycle.', '2026-07-31 20:52:49', '2026-07-31 15:22:49', '2026-07-31 15:22:49'),
(35, 2, 13, 2, 'restaurant_user', 'confirmed', 'preparing', 'Demo POS order lifecycle.', '2026-07-31 21:00:49', '2026-07-31 15:30:49', '2026-07-31 15:30:49'),
(36, 2, 13, 2, 'restaurant_user', 'preparing', 'ready', 'Demo POS order lifecycle.', '2026-07-31 21:08:49', '2026-07-31 15:38:49', '2026-07-31 15:38:49'),
(37, 2, 13, 2, 'restaurant_user', 'ready', 'served', 'Demo POS order lifecycle.', '2026-07-31 21:16:49', '2026-07-31 15:46:49', '2026-07-31 15:46:49'),
(38, 2, 13, 2, 'restaurant_user', 'served', 'completed', 'Demo POS order lifecycle.', '2026-07-31 21:24:49', '2026-07-31 15:54:49', '2026-07-31 15:54:49'),
(39, 2, 14, 2, 'restaurant_user', NULL, 'pending', 'Demo POS order lifecycle.', '2026-08-09 10:03:26', '2026-08-09 04:33:26', '2026-08-09 04:33:26'),
(40, 2, 15, 2, 'restaurant_user', NULL, 'pending', 'Demo POS order lifecycle.', '2026-08-20 11:47:42', '2026-08-20 06:17:42', '2026-08-20 06:17:42'),
(41, 2, 15, 2, 'restaurant_user', 'pending', 'confirmed', 'Demo POS order lifecycle.', '2026-08-20 11:55:42', '2026-08-20 06:25:42', '2026-08-20 06:25:42'),
(42, 2, 16, 2, 'restaurant_user', NULL, 'pending', 'Demo POS order lifecycle.', '2026-10-18 20:39:20', '2026-10-18 15:09:20', '2026-10-18 15:09:20'),
(43, 2, 16, 2, 'restaurant_user', 'pending', 'confirmed', 'Demo POS order lifecycle.', '2026-10-18 20:47:20', '2026-10-18 15:17:20', '2026-10-18 15:17:20'),
(44, 2, 16, 2, 'restaurant_user', 'confirmed', 'preparing', 'Demo POS order lifecycle.', '2026-10-18 20:55:20', '2026-10-18 15:25:20', '2026-10-18 15:25:20'),
(45, 2, 17, 2, 'restaurant_user', NULL, 'pending', 'Demo POS order lifecycle.', '2026-08-27 10:59:24', '2026-08-27 05:29:24', '2026-08-27 05:29:24'),
(46, 2, 17, 2, 'restaurant_user', 'pending', 'confirmed', 'Demo POS order lifecycle.', '2026-08-27 11:07:24', '2026-08-27 05:37:24', '2026-08-27 05:37:24'),
(47, 2, 17, 2, 'restaurant_user', 'confirmed', 'preparing', 'Demo POS order lifecycle.', '2026-08-27 11:15:24', '2026-08-27 05:45:24', '2026-08-27 05:45:24'),
(48, 2, 17, 2, 'restaurant_user', 'preparing', 'ready', 'Demo POS order lifecycle.', '2026-08-27 11:23:24', '2026-08-27 05:53:24', '2026-08-27 05:53:24'),
(49, 2, 18, 2, 'restaurant_user', NULL, 'pending', 'Demo POS order lifecycle.', '2026-08-23 16:53:41', '2026-08-23 11:23:41', '2026-08-23 11:23:41'),
(50, 2, 18, 2, 'restaurant_user', 'pending', 'confirmed', 'Demo POS order lifecycle.', '2026-08-23 17:01:41', '2026-08-23 11:31:41', '2026-08-23 11:31:41'),
(51, 2, 18, 2, 'restaurant_user', 'confirmed', 'preparing', 'Demo POS order lifecycle.', '2026-08-23 17:09:41', '2026-08-23 11:39:41', '2026-08-23 11:39:41'),
(52, 2, 19, 2, 'restaurant_user', NULL, 'pending', 'Demo POS order lifecycle.', '2026-08-17 07:48:37', '2026-08-17 02:18:37', '2026-08-17 02:18:37'),
(53, 2, 19, 2, 'restaurant_user', 'pending', 'confirmed', 'Demo POS order lifecycle.', '2026-08-17 07:56:37', '2026-08-17 02:26:37', '2026-08-17 02:26:37'),
(54, 2, 19, 2, 'restaurant_user', 'confirmed', 'preparing', 'Demo POS order lifecycle.', '2026-08-17 08:04:37', '2026-08-17 02:34:37', '2026-08-17 02:34:37'),
(55, 2, 19, 2, 'restaurant_user', 'preparing', 'ready', 'Demo POS order lifecycle.', '2026-08-17 08:12:37', '2026-08-17 02:42:37', '2026-08-17 02:42:37'),
(56, 2, 19, 2, 'restaurant_user', 'ready', 'served', 'Demo POS order lifecycle.', '2026-08-17 08:20:37', '2026-08-17 02:50:37', '2026-08-17 02:50:37'),
(57, 2, 19, 2, 'restaurant_user', 'served', 'completed', 'Demo POS order lifecycle.', '2026-08-17 08:28:37', '2026-08-17 02:58:37', '2026-08-17 02:58:37'),
(58, 2, 20, 2, 'restaurant_user', NULL, 'pending', 'Demo POS order lifecycle.', '2026-09-28 12:01:49', '2026-09-28 06:31:49', '2026-09-28 06:31:49'),
(59, 2, 21, 2, 'restaurant_user', NULL, 'pending', 'Demo POS order lifecycle.', '2026-10-08 04:49:26', '2026-10-07 23:19:26', '2026-10-07 23:19:26'),
(60, 2, 21, 2, 'restaurant_user', 'pending', 'confirmed', 'Demo POS order lifecycle.', '2026-10-08 04:57:26', '2026-10-07 23:27:26', '2026-10-07 23:27:26'),
(61, 2, 22, 2, 'restaurant_user', NULL, 'pending', 'Demo POS order lifecycle.', '2026-08-05 22:04:33', '2026-08-05 16:34:33', '2026-08-05 16:34:33'),
(62, 2, 23, 2, 'restaurant_user', NULL, 'pending', 'Demo POS order lifecycle.', '2026-07-27 22:21:08', '2026-07-27 16:51:08', '2026-07-27 16:51:08'),
(63, 2, 23, 2, 'restaurant_user', 'pending', 'confirmed', 'Demo POS order lifecycle.', '2026-07-27 22:29:08', '2026-07-27 16:59:08', '2026-07-27 16:59:08'),
(64, 2, 23, 2, 'restaurant_user', 'confirmed', 'preparing', 'Demo POS order lifecycle.', '2026-07-27 22:37:08', '2026-07-27 17:07:08', '2026-07-27 17:07:08'),
(65, 2, 23, 2, 'restaurant_user', 'preparing', 'ready', 'Demo POS order lifecycle.', '2026-07-27 22:45:08', '2026-07-27 17:15:08', '2026-07-27 17:15:08'),
(66, 2, 24, 2, 'restaurant_user', NULL, 'pending', 'Demo POS order lifecycle.', '2026-07-30 01:17:48', '2026-07-29 19:47:48', '2026-07-29 19:47:48'),
(67, 2, 24, 2, 'restaurant_user', 'pending', 'confirmed', 'Demo POS order lifecycle.', '2026-07-30 01:25:48', '2026-07-29 19:55:48', '2026-07-29 19:55:48'),
(68, 2, 24, 2, 'restaurant_user', 'confirmed', 'preparing', 'Demo POS order lifecycle.', '2026-07-30 01:33:48', '2026-07-29 20:03:48', '2026-07-29 20:03:48'),
(69, 2, 24, 2, 'restaurant_user', 'preparing', 'ready', 'Demo POS order lifecycle.', '2026-07-30 01:41:48', '2026-07-29 20:11:48', '2026-07-29 20:11:48'),
(70, 2, 24, 2, 'restaurant_user', 'ready', 'served', 'Demo POS order lifecycle.', '2026-07-30 01:49:48', '2026-07-29 20:19:48', '2026-07-29 20:19:48'),
(71, 2, 25, 2, 'restaurant_user', NULL, 'pending', 'Demo POS order lifecycle.', '2026-09-12 04:14:19', '2026-09-11 22:44:19', '2026-09-11 22:44:19'),
(72, 2, 25, 2, 'restaurant_user', 'pending', 'confirmed', 'Demo POS order lifecycle.', '2026-09-12 04:22:19', '2026-09-11 22:52:19', '2026-09-11 22:52:19'),
(73, 2, 26, 2, 'restaurant_user', NULL, 'pending', 'Demo POS order lifecycle.', '2026-08-07 23:56:19', '2026-08-07 18:26:19', '2026-08-07 18:26:19'),
(74, 2, 27, 2, 'restaurant_user', NULL, 'pending', 'Demo POS order lifecycle.', '2026-10-21 05:03:41', '2026-10-20 23:33:41', '2026-10-20 23:33:41'),
(75, 2, 27, 2, 'restaurant_user', 'pending', 'confirmed', 'Demo POS order lifecycle.', '2026-10-21 05:11:41', '2026-10-20 23:41:41', '2026-10-20 23:41:41'),
(76, 2, 28, 2, 'restaurant_user', NULL, 'pending', 'Demo POS order lifecycle.', '2026-08-06 15:31:38', '2026-08-06 10:01:38', '2026-08-06 10:01:38'),
(77, 2, 28, 2, 'restaurant_user', 'pending', 'confirmed', 'Demo POS order lifecycle.', '2026-08-06 15:39:38', '2026-08-06 10:09:38', '2026-08-06 10:09:38'),
(78, 2, 28, 2, 'restaurant_user', 'confirmed', 'preparing', 'Demo POS order lifecycle.', '2026-08-06 15:47:38', '2026-08-06 10:17:38', '2026-08-06 10:17:38'),
(79, 2, 29, 2, 'restaurant_user', NULL, 'pending', 'Demo POS order lifecycle.', '2026-08-13 06:59:28', '2026-08-13 01:29:28', '2026-08-13 01:29:28'),
(80, 2, 29, 2, 'restaurant_user', 'pending', 'confirmed', 'Demo POS order lifecycle.', '2026-08-13 07:07:28', '2026-08-13 01:37:28', '2026-08-13 01:37:28'),
(81, 2, 29, 2, 'restaurant_user', 'confirmed', 'preparing', 'Demo POS order lifecycle.', '2026-08-13 07:15:28', '2026-08-13 01:45:28', '2026-08-13 01:45:28'),
(82, 2, 29, 2, 'restaurant_user', 'preparing', 'ready', 'Demo POS order lifecycle.', '2026-08-13 07:23:28', '2026-08-13 01:53:28', '2026-08-13 01:53:28'),
(83, 2, 30, 2, 'restaurant_user', NULL, 'pending', 'Demo POS order lifecycle.', '2026-09-07 03:32:08', '2026-09-06 22:02:08', '2026-09-06 22:02:08'),
(84, 2, 30, 2, 'restaurant_user', 'pending', 'confirmed', 'Demo POS order lifecycle.', '2026-09-07 03:40:08', '2026-09-06 22:10:08', '2026-09-06 22:10:08'),
(85, 2, 30, 2, 'restaurant_user', 'confirmed', 'preparing', 'Demo POS order lifecycle.', '2026-09-07 03:48:08', '2026-09-06 22:18:08', '2026-09-06 22:18:08'),
(86, 2, 30, 2, 'restaurant_user', 'preparing', 'ready', 'Demo POS order lifecycle.', '2026-09-07 03:56:08', '2026-09-06 22:26:08', '2026-09-06 22:26:08'),
(87, 2, 30, 2, 'restaurant_user', 'ready', 'dispatched', 'Demo POS order lifecycle.', '2026-09-07 04:04:08', '2026-09-06 22:34:08', '2026-09-06 22:34:08'),
(88, 2, 31, 2, 'restaurant_user', NULL, 'pending', 'Demo POS order lifecycle.', '2026-09-27 21:18:11', '2026-09-27 15:48:11', '2026-09-27 15:48:11'),
(89, 2, 31, 2, 'restaurant_user', 'pending', 'confirmed', 'Demo POS order lifecycle.', '2026-09-27 21:26:11', '2026-09-27 15:56:11', '2026-09-27 15:56:11'),
(90, 2, 31, 2, 'restaurant_user', 'confirmed', 'preparing', 'Demo POS order lifecycle.', '2026-09-27 21:34:11', '2026-09-27 16:04:11', '2026-09-27 16:04:11'),
(91, 2, 31, 2, 'restaurant_user', 'preparing', 'ready', 'Demo POS order lifecycle.', '2026-09-27 21:42:11', '2026-09-27 16:12:11', '2026-09-27 16:12:11'),
(92, 2, 31, 2, 'restaurant_user', 'ready', 'served', 'Demo POS order lifecycle.', '2026-09-27 21:50:11', '2026-09-27 16:20:11', '2026-09-27 16:20:11'),
(93, 2, 31, 2, 'restaurant_user', 'served', 'completed', 'Demo POS order lifecycle.', '2026-09-27 21:58:11', '2026-09-27 16:28:11', '2026-09-27 16:28:11'),
(94, 2, 32, 2, 'restaurant_user', NULL, 'pending', 'Demo POS order lifecycle.', '2026-09-24 02:22:05', '2026-09-23 20:52:05', '2026-09-23 20:52:05'),
(95, 2, 33, 2, 'restaurant_user', NULL, 'pending', 'Demo POS order lifecycle.', '2026-08-19 00:10:46', '2026-08-18 18:40:46', '2026-08-18 18:40:46'),
(96, 2, 33, 2, 'restaurant_user', 'pending', 'confirmed', 'Demo POS order lifecycle.', '2026-08-19 00:18:46', '2026-08-18 18:48:46', '2026-08-18 18:48:46'),
(97, 2, 34, 2, 'restaurant_user', NULL, 'pending', 'Demo POS order lifecycle.', '2026-09-07 06:58:49', '2026-09-07 01:28:49', '2026-09-07 01:28:49'),
(98, 2, 34, 2, 'restaurant_user', 'pending', 'confirmed', 'Demo POS order lifecycle.', '2026-09-07 07:06:49', '2026-09-07 01:36:49', '2026-09-07 01:36:49'),
(99, 2, 34, 2, 'restaurant_user', 'confirmed', 'preparing', 'Demo POS order lifecycle.', '2026-09-07 07:14:49', '2026-09-07 01:44:49', '2026-09-07 01:44:49'),
(100, 2, 35, 2, 'restaurant_user', NULL, 'pending', 'Demo POS order lifecycle.', '2026-08-07 05:43:15', '2026-08-07 00:13:15', '2026-08-07 00:13:15'),
(101, 2, 35, 2, 'restaurant_user', 'pending', 'confirmed', 'Demo POS order lifecycle.', '2026-08-07 05:51:15', '2026-08-07 00:21:15', '2026-08-07 00:21:15'),
(102, 2, 36, 2, 'restaurant_user', NULL, 'pending', 'Demo POS order lifecycle.', '2026-10-12 11:57:03', '2026-10-12 06:27:03', '2026-10-12 06:27:03'),
(103, 2, 36, 2, 'restaurant_user', 'pending', 'confirmed', 'Demo POS order lifecycle.', '2026-10-12 12:05:03', '2026-10-12 06:35:03', '2026-10-12 06:35:03'),
(104, 2, 36, 2, 'restaurant_user', 'confirmed', 'preparing', 'Demo POS order lifecycle.', '2026-10-12 12:13:03', '2026-10-12 06:43:03', '2026-10-12 06:43:03'),
(105, 2, 36, 2, 'restaurant_user', 'preparing', 'ready', 'Demo POS order lifecycle.', '2026-10-12 12:21:03', '2026-10-12 06:51:03', '2026-10-12 06:51:03'),
(106, 2, 36, 2, 'restaurant_user', 'ready', 'served', 'Demo POS order lifecycle.', '2026-10-12 12:29:03', '2026-10-12 06:59:03', '2026-10-12 06:59:03'),
(107, 2, 37, 2, 'restaurant_user', NULL, 'pending', 'Demo POS order lifecycle.', '2026-08-14 15:22:10', '2026-08-14 09:52:10', '2026-08-14 09:52:10'),
(108, 2, 37, 2, 'restaurant_user', 'pending', 'confirmed', 'Demo POS order lifecycle.', '2026-08-14 15:30:10', '2026-08-14 10:00:10', '2026-08-14 10:00:10'),
(109, 2, 37, 2, 'restaurant_user', 'confirmed', 'preparing', 'Demo POS order lifecycle.', '2026-08-14 15:38:10', '2026-08-14 10:08:10', '2026-08-14 10:08:10'),
(110, 2, 37, 2, 'restaurant_user', 'preparing', 'ready', 'Demo POS order lifecycle.', '2026-08-14 15:46:10', '2026-08-14 10:16:10', '2026-08-14 10:16:10'),
(111, 2, 37, 2, 'restaurant_user', 'ready', 'dispatched', 'Demo POS order lifecycle.', '2026-08-14 15:54:10', '2026-08-14 10:24:10', '2026-08-14 10:24:10'),
(112, 2, 37, 2, 'restaurant_user', 'dispatched', 'completed', 'Demo POS order lifecycle.', '2026-08-14 16:02:10', '2026-08-14 10:32:10', '2026-08-14 10:32:10'),
(113, 2, 38, 2, 'restaurant_user', NULL, 'pending', 'Demo POS order lifecycle.', '2026-08-01 00:49:08', '2026-07-31 19:19:08', '2026-07-31 19:19:08'),
(114, 2, 38, 2, 'restaurant_user', 'pending', 'confirmed', 'Demo POS order lifecycle.', '2026-08-01 00:57:08', '2026-07-31 19:27:08', '2026-07-31 19:27:08'),
(115, 2, 38, 2, 'restaurant_user', 'confirmed', 'preparing', 'Demo POS order lifecycle.', '2026-08-01 01:05:08', '2026-07-31 19:35:08', '2026-07-31 19:35:08'),
(116, 2, 39, 2, 'restaurant_user', NULL, 'pending', 'Demo POS order lifecycle.', '2026-08-19 10:32:09', '2026-08-19 05:02:09', '2026-08-19 05:02:09'),
(117, 2, 39, 2, 'restaurant_user', 'pending', 'confirmed', 'Demo POS order lifecycle.', '2026-08-19 10:40:09', '2026-08-19 05:10:09', '2026-08-19 05:10:09'),
(118, 2, 40, 2, 'restaurant_user', NULL, 'pending', 'Demo POS order lifecycle.', '2026-08-07 12:33:24', '2026-08-07 07:03:24', '2026-08-07 07:03:24'),
(119, 2, 40, 2, 'restaurant_user', 'pending', 'confirmed', 'Demo POS order lifecycle.', '2026-08-07 12:41:24', '2026-08-07 07:11:24', '2026-08-07 07:11:24'),
(120, 2, 40, 2, 'restaurant_user', 'confirmed', 'preparing', 'Demo POS order lifecycle.', '2026-08-07 12:49:24', '2026-08-07 07:19:24', '2026-08-07 07:19:24'),
(121, 2, 41, 2, 'restaurant_user', NULL, 'pending', 'Demo POS order lifecycle.', '2026-08-15 10:06:35', '2026-08-15 04:36:35', '2026-08-15 04:36:35'),
(122, 2, 41, 2, 'restaurant_user', 'pending', 'confirmed', 'Demo POS order lifecycle.', '2026-08-15 10:14:35', '2026-08-15 04:44:35', '2026-08-15 04:44:35'),
(123, 2, 41, 2, 'restaurant_user', 'confirmed', 'preparing', 'Demo POS order lifecycle.', '2026-08-15 10:22:35', '2026-08-15 04:52:35', '2026-08-15 04:52:35'),
(124, 2, 41, 2, 'restaurant_user', 'preparing', 'ready', 'Demo POS order lifecycle.', '2026-08-15 10:30:35', '2026-08-15 05:00:35', '2026-08-15 05:00:35'),
(125, 2, 42, 2, 'restaurant_user', NULL, 'pending', 'Demo POS order lifecycle.', '2026-10-01 04:24:44', '2026-09-30 22:54:44', '2026-09-30 22:54:44'),
(126, 2, 43, 2, 'restaurant_user', NULL, 'pending', 'Demo POS order lifecycle.', '2026-09-04 17:50:55', '2026-09-04 12:20:55', '2026-09-04 12:20:55'),
(127, 2, 43, 2, 'restaurant_user', 'pending', 'confirmed', 'Demo POS order lifecycle.', '2026-09-04 17:58:55', '2026-09-04 12:28:55', '2026-09-04 12:28:55'),
(128, 2, 43, 2, 'restaurant_user', 'confirmed', 'preparing', 'Demo POS order lifecycle.', '2026-09-04 18:06:55', '2026-09-04 12:36:55', '2026-09-04 12:36:55'),
(129, 2, 43, 2, 'restaurant_user', 'preparing', 'ready', 'Demo POS order lifecycle.', '2026-09-04 18:14:55', '2026-09-04 12:44:55', '2026-09-04 12:44:55'),
(130, 2, 43, 2, 'restaurant_user', 'ready', 'served', 'Demo POS order lifecycle.', '2026-09-04 18:22:55', '2026-09-04 12:52:55', '2026-09-04 12:52:55'),
(131, 2, 43, 2, 'restaurant_user', 'served', 'completed', 'Demo POS order lifecycle.', '2026-09-04 18:30:55', '2026-09-04 13:00:55', '2026-09-04 13:00:55'),
(132, 2, 44, 2, 'restaurant_user', NULL, 'pending', 'Demo POS order lifecycle.', '2026-10-12 00:33:07', '2026-10-11 19:03:07', '2026-10-11 19:03:07'),
(133, 2, 45, 2, 'restaurant_user', NULL, 'pending', 'Demo POS order lifecycle.', '2026-08-10 07:48:55', '2026-08-10 02:18:55', '2026-08-10 02:18:55'),
(134, 2, 45, 2, 'restaurant_user', 'pending', 'confirmed', 'Demo POS order lifecycle.', '2026-08-10 07:56:55', '2026-08-10 02:26:55', '2026-08-10 02:26:55'),
(135, 2, 46, 2, 'restaurant_user', NULL, 'pending', 'Demo POS order lifecycle.', '2026-08-25 08:59:12', '2026-08-25 03:29:12', '2026-08-25 03:29:12'),
(136, 2, 46, 2, 'restaurant_user', 'pending', 'confirmed', 'Demo POS order lifecycle.', '2026-08-25 09:07:12', '2026-08-25 03:37:12', '2026-08-25 03:37:12'),
(137, 2, 46, 2, 'restaurant_user', 'confirmed', 'preparing', 'Demo POS order lifecycle.', '2026-08-25 09:15:12', '2026-08-25 03:45:12', '2026-08-25 03:45:12'),
(138, 2, 47, 2, 'restaurant_user', NULL, 'pending', 'Demo POS order lifecycle.', '2026-07-27 17:09:48', '2026-07-27 11:39:48', '2026-07-27 11:39:48'),
(139, 2, 47, 2, 'restaurant_user', 'pending', 'confirmed', 'Demo POS order lifecycle.', '2026-07-27 17:17:48', '2026-07-27 11:47:48', '2026-07-27 11:47:48'),
(140, 2, 47, 2, 'restaurant_user', 'confirmed', 'preparing', 'Demo POS order lifecycle.', '2026-07-27 17:25:48', '2026-07-27 11:55:48', '2026-07-27 11:55:48'),
(141, 2, 47, 2, 'restaurant_user', 'preparing', 'ready', 'Demo POS order lifecycle.', '2026-07-27 17:33:48', '2026-07-27 12:03:48', '2026-07-27 12:03:48'),
(142, 2, 48, 2, 'restaurant_user', NULL, 'pending', 'Demo POS order lifecycle.', '2026-10-12 15:44:27', '2026-10-12 10:14:27', '2026-10-12 10:14:27'),
(143, 2, 48, 2, 'restaurant_user', 'pending', 'confirmed', 'Demo POS order lifecycle.', '2026-10-12 15:52:27', '2026-10-12 10:22:27', '2026-10-12 10:22:27'),
(144, 2, 48, 2, 'restaurant_user', 'confirmed', 'preparing', 'Demo POS order lifecycle.', '2026-10-12 16:00:27', '2026-10-12 10:30:27', '2026-10-12 10:30:27'),
(145, 2, 49, 2, 'restaurant_user', NULL, 'pending', 'Demo POS order lifecycle.', '2026-09-07 17:04:14', '2026-09-07 11:34:14', '2026-09-07 11:34:14'),
(146, 2, 49, 2, 'restaurant_user', 'pending', 'confirmed', 'Demo POS order lifecycle.', '2026-09-07 17:12:14', '2026-09-07 11:42:14', '2026-09-07 11:42:14'),
(147, 2, 49, 2, 'restaurant_user', 'confirmed', 'preparing', 'Demo POS order lifecycle.', '2026-09-07 17:20:14', '2026-09-07 11:50:14', '2026-09-07 11:50:14'),
(148, 2, 49, 2, 'restaurant_user', 'preparing', 'ready', 'Demo POS order lifecycle.', '2026-09-07 17:28:14', '2026-09-07 11:58:14', '2026-09-07 11:58:14'),
(149, 2, 49, 2, 'restaurant_user', 'ready', 'served', 'Demo POS order lifecycle.', '2026-09-07 17:36:14', '2026-09-07 12:06:14', '2026-09-07 12:06:14'),
(150, 2, 49, 2, 'restaurant_user', 'served', 'completed', 'Demo POS order lifecycle.', '2026-09-07 17:44:14', '2026-09-07 12:14:14', '2026-09-07 12:14:14'),
(151, 2, 50, 2, 'restaurant_user', NULL, 'pending', 'Demo POS order lifecycle.', '2026-09-18 03:46:09', '2026-09-17 22:16:09', '2026-09-17 22:16:09'),
(152, 2, 51, 2, 'restaurant_user', NULL, 'pending', 'Demo POS order lifecycle.', '2026-10-11 08:32:17', '2026-10-11 03:02:17', '2026-10-11 03:02:17'),
(153, 2, 51, 2, 'restaurant_user', 'pending', 'confirmed', 'Demo POS order lifecycle.', '2026-10-11 08:40:17', '2026-10-11 03:10:17', '2026-10-11 03:10:17'),
(154, 2, 52, 2, 'restaurant_user', NULL, 'pending', 'Demo POS order lifecycle.', '2026-09-30 13:40:58', '2026-09-30 08:10:58', '2026-09-30 08:10:58'),
(156, 2, 58, 2, 'restaurant_user', NULL, 'pending', NULL, '2026-10-26 08:18:57', '2026-10-26 02:48:57', '2026-10-26 02:48:57'),
(157, 2, 58, 2, 'restaurant_user', 'pending', 'confirmed', NULL, '2026-10-26 09:06:39', '2026-10-26 03:36:39', '2026-10-26 03:36:39');

-- --------------------------------------------------------

--
-- Table structure for table `restaurant_pos_payments`
--

CREATE TABLE `restaurant_pos_payments` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `restaurant_id` bigint(20) UNSIGNED NOT NULL,
  `pos_order_id` bigint(20) UNSIGNED NOT NULL,
  `recorded_by` bigint(20) UNSIGNED DEFAULT NULL,
  `payment_reference` varchar(48) NOT NULL,
  `idempotency_key` varchar(120) NOT NULL,
  `amount` decimal(18,2) NOT NULL,
  `cash_received` decimal(18,2) DEFAULT NULL,
  `change_amount` decimal(18,2) DEFAULT NULL,
  `method` varchar(16) NOT NULL,
  `external_reference` varchar(100) DEFAULT NULL,
  `card_last_four` varchar(4) DEFAULT NULL,
  `status` varchar(16) NOT NULL DEFAULT 'recorded',
  `recorded_at` datetime NOT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `restaurant_pos_payments`
--

INSERT INTO `restaurant_pos_payments` (`id`, `restaurant_id`, `pos_order_id`, `recorded_by`, `payment_reference`, `idempotency_key`, `amount`, `cash_received`, `change_amount`, `method`, `external_reference`, `card_last_four`, `status`, `recorded_at`, `notes`, `created_at`, `updated_at`) VALUES
(1, 2, 2, 2, 'POSPAY0000000002', 'pos-payment:2', 257.25, NULL, NULL, 'upi', NULL, NULL, 'recorded', '2026-10-23 05:03:01', 'Manually recorded at POS; no external payment was processed.', '2026-10-22 23:33:01', '2026-10-22 23:33:01'),
(2, 2, 3, 2, 'DEMO-PAY-0001', 'demo-pos-payment:2:0001', 1323.00, NULL, NULL, 'cash', NULL, NULL, 'recorded', '2026-08-04 16:43:03', 'Demo payment record; no external payment was processed.', '2026-08-04 11:13:03', '2026-08-04 11:13:03'),
(3, 2, 4, 2, 'DEMO-PAY-0002', 'demo-pos-payment:2:0002', 1323.00, NULL, NULL, 'card', NULL, NULL, 'recorded', '2026-08-06 13:57:48', 'Demo payment record; no external payment was processed.', '2026-08-06 08:27:48', '2026-08-06 08:27:48'),
(4, 2, 5, 2, 'DEMO-PAY-0003', 'demo-pos-payment:2:0003', 785.40, NULL, NULL, 'upi', NULL, NULL, 'recorded', '2026-08-21 21:43:37', 'Demo payment record; no external payment was processed.', '2026-08-21 16:13:37', '2026-08-21 16:13:37'),
(5, 2, 7, 2, 'DEMO-PAY-0005', 'demo-pos-payment:2:0005', 194.04, NULL, NULL, 'card', NULL, NULL, 'recorded', '2026-08-17 06:00:40', 'Demo payment record; no external payment was processed.', '2026-08-17 00:30:40', '2026-08-17 00:30:40'),
(6, 2, 8, 2, 'DEMO-PAY-0006', 'demo-pos-payment:2:0006', 239.40, NULL, NULL, 'cash', NULL, NULL, 'recorded', '2026-08-11 23:39:33', 'Demo payment record; no external payment was processed.', '2026-08-11 18:09:33', '2026-08-11 18:09:33'),
(7, 2, 9, 2, 'DEMO-PAY-0007', 'demo-pos-payment:2:0007', 498.75, NULL, NULL, 'upi', NULL, NULL, 'recorded', '2026-10-01 10:10:47', 'Demo payment record; no external payment was processed.', '2026-10-01 04:40:47', '2026-10-01 04:40:47'),
(8, 2, 11, 2, 'DEMO-PAY-0009', 'demo-pos-payment:2:0009', 1635.90, NULL, NULL, 'upi', NULL, NULL, 'recorded', '2026-08-29 13:08:40', 'Demo payment record; no external payment was processed.', '2026-08-29 07:38:40', '2026-08-29 07:38:40'),
(9, 2, 12, 2, 'DEMO-PAY-0010', 'demo-pos-payment:2:0010', 545.16, NULL, NULL, 'cash', NULL, NULL, 'recorded', '2026-10-11 22:45:37', 'Demo payment record; no external payment was processed.', '2026-10-11 17:15:37', '2026-10-11 17:15:37'),
(10, 2, 13, 2, 'DEMO-PAY-0011', 'demo-pos-payment:2:0011', 903.00, NULL, NULL, 'card', NULL, NULL, 'recorded', '2026-07-31 21:39:49', 'Demo payment record; no external payment was processed.', '2026-07-31 16:09:49', '2026-07-31 16:09:49'),
(11, 2, 15, 2, 'DEMO-PAY-0013', 'demo-pos-payment:2:0013', 1014.30, NULL, NULL, 'card', NULL, NULL, 'recorded', '2026-08-20 12:42:42', 'Demo payment record; no external payment was processed.', '2026-08-20 07:12:42', '2026-08-20 07:12:42'),
(12, 2, 16, 2, 'DEMO-PAY-0014', 'demo-pos-payment:2:0014', 718.20, NULL, NULL, 'cash', NULL, NULL, 'recorded', '2026-10-18 21:34:20', 'Demo payment record; no external payment was processed.', '2026-10-18 16:04:20', '2026-10-18 16:04:20'),
(13, 2, 17, 2, 'DEMO-PAY-0015', 'demo-pos-payment:2:0015', 589.05, NULL, NULL, 'cash', NULL, NULL, 'recorded', '2026-08-27 11:54:24', 'Demo payment record; no external payment was processed.', '2026-08-27 06:24:24', '2026-08-27 06:24:24'),
(14, 2, 19, 2, 'DEMO-PAY-0017', 'demo-pos-payment:2:0017', 1596.00, NULL, NULL, 'card', NULL, NULL, 'recorded', '2026-08-17 08:43:37', 'Demo payment record; no external payment was processed.', '2026-08-17 03:13:37', '2026-08-17 03:13:37'),
(15, 2, 20, 2, 'DEMO-PAY-0018', 'demo-pos-payment:2:0018', 517.65, NULL, NULL, 'cash', NULL, NULL, 'recorded', '2026-09-28 12:56:49', 'Demo payment record; no external payment was processed.', '2026-09-28 07:26:49', '2026-09-28 07:26:49'),
(16, 2, 21, 2, 'DEMO-PAY-0019', 'demo-pos-payment:2:0019', 357.00, NULL, NULL, 'cash', NULL, NULL, 'recorded', '2026-10-08 05:44:26', 'Demo payment record; no external payment was processed.', '2026-10-08 00:14:26', '2026-10-08 00:14:26'),
(17, 2, 23, 2, 'DEMO-PAY-0021', 'demo-pos-payment:2:0021', 746.55, NULL, NULL, 'cash', NULL, NULL, 'recorded', '2026-07-27 23:16:08', 'Demo payment record; no external payment was processed.', '2026-07-27 17:46:08', '2026-07-27 17:46:08'),
(18, 2, 24, 2, 'DEMO-PAY-0022', 'demo-pos-payment:2:0022', 1079.93, NULL, NULL, 'card', NULL, NULL, 'recorded', '2026-07-30 02:12:48', 'Demo payment record; no external payment was processed.', '2026-07-29 20:42:48', '2026-07-29 20:42:48'),
(19, 2, 25, 2, 'DEMO-PAY-0023', 'demo-pos-payment:2:0023', 907.73, NULL, NULL, 'card', NULL, NULL, 'recorded', '2026-09-12 05:09:19', 'Demo payment record; no external payment was processed.', '2026-09-11 23:39:19', '2026-09-11 23:39:19'),
(20, 2, 27, 2, 'DEMO-PAY-0025', 'demo-pos-payment:2:0025', 669.38, NULL, NULL, 'cash', NULL, NULL, 'recorded', '2026-10-21 05:58:41', 'Demo payment record; no external payment was processed.', '2026-10-21 00:28:41', '2026-10-21 00:28:41'),
(21, 2, 28, 2, 'DEMO-PAY-0026', 'demo-pos-payment:2:0026', 642.60, NULL, NULL, 'upi', NULL, NULL, 'recorded', '2026-08-06 16:26:38', 'Demo payment record; no external payment was processed.', '2026-08-06 10:56:38', '2026-08-06 10:56:38'),
(22, 2, 29, 2, 'DEMO-PAY-0027', 'demo-pos-payment:2:0027', 1376.55, NULL, NULL, 'cash', NULL, NULL, 'recorded', '2026-08-13 07:54:28', 'Demo payment record; no external payment was processed.', '2026-08-13 02:24:28', '2026-08-13 02:24:28'),
(23, 2, 31, 2, 'DEMO-PAY-0029', 'demo-pos-payment:2:0029', 252.00, NULL, NULL, 'cash', NULL, NULL, 'recorded', '2026-09-27 22:13:11', 'Demo payment record; no external payment was processed.', '2026-09-27 16:43:11', '2026-09-27 16:43:11'),
(24, 2, 32, 2, 'DEMO-PAY-0030', 'demo-pos-payment:2:0030', 198.45, NULL, NULL, 'cash', NULL, NULL, 'recorded', '2026-09-24 03:17:05', 'Demo payment record; no external payment was processed.', '2026-09-23 21:47:05', '2026-09-23 21:47:05'),
(25, 2, 33, 2, 'DEMO-PAY-0031', 'demo-pos-payment:2:0031', 498.96, NULL, NULL, 'upi', NULL, NULL, 'recorded', '2026-08-19 01:05:46', 'Demo payment record; no external payment was processed.', '2026-08-18 19:35:46', '2026-08-18 19:35:46'),
(26, 2, 35, 2, 'DEMO-PAY-0033', 'demo-pos-payment:2:0033', 168.00, NULL, NULL, 'card', NULL, NULL, 'recorded', '2026-08-07 06:38:15', 'Demo payment record; no external payment was processed.', '2026-08-07 01:08:15', '2026-08-07 01:08:15'),
(27, 2, 36, 2, 'DEMO-PAY-0034', 'demo-pos-payment:2:0034', 367.08, NULL, NULL, 'cash', NULL, NULL, 'recorded', '2026-10-12 12:52:03', 'Demo payment record; no external payment was processed.', '2026-10-12 07:22:03', '2026-10-12 07:22:03'),
(28, 2, 37, 2, 'DEMO-PAY-0035', 'demo-pos-payment:2:0035', 1370.25, NULL, NULL, 'card', NULL, NULL, 'recorded', '2026-08-14 16:17:10', 'Demo payment record; no external payment was processed.', '2026-08-14 10:47:10', '2026-08-14 10:47:10'),
(29, 2, 39, 2, 'DEMO-PAY-0037', 'demo-pos-payment:2:0037', 179.55, NULL, NULL, 'card', NULL, NULL, 'recorded', '2026-08-19 11:27:09', 'Demo payment record; no external payment was processed.', '2026-08-19 05:57:09', '2026-08-19 05:57:09'),
(30, 2, 40, 2, 'DEMO-PAY-0038', 'demo-pos-payment:2:0038', 859.74, NULL, NULL, 'upi', NULL, NULL, 'recorded', '2026-08-07 13:28:24', 'Demo payment record; no external payment was processed.', '2026-08-07 07:58:24', '2026-08-07 07:58:24'),
(31, 2, 41, 2, 'DEMO-PAY-0039', 'demo-pos-payment:2:0039', 840.42, NULL, NULL, 'cash', NULL, NULL, 'recorded', '2026-08-15 11:01:35', 'Demo payment record; no external payment was processed.', '2026-08-15 05:31:35', '2026-08-15 05:31:35'),
(32, 2, 43, 2, 'DEMO-PAY-0041', 'demo-pos-payment:2:0041', 1071.00, NULL, NULL, 'card', NULL, NULL, 'recorded', '2026-09-04 18:45:55', 'Demo payment record; no external payment was processed.', '2026-09-04 13:15:55', '2026-09-04 13:15:55'),
(33, 2, 44, 2, 'DEMO-PAY-0042', 'demo-pos-payment:2:0042', 251.16, NULL, NULL, 'cash', NULL, NULL, 'recorded', '2026-10-12 01:28:07', 'Demo payment record; no external payment was processed.', '2026-10-11 19:58:07', '2026-10-11 19:58:07'),
(34, 2, 45, 2, 'DEMO-PAY-0043', 'demo-pos-payment:2:0043', 1270.50, NULL, NULL, 'card', NULL, NULL, 'recorded', '2026-08-10 08:43:55', 'Demo payment record; no external payment was processed.', '2026-08-10 03:13:55', '2026-08-10 03:13:55'),
(35, 2, 47, 2, 'DEMO-PAY-0045', 'demo-pos-payment:2:0045', 1304.10, NULL, NULL, 'upi', NULL, NULL, 'recorded', '2026-07-27 18:04:48', 'Demo payment record; no external payment was processed.', '2026-07-27 12:34:48', '2026-07-27 12:34:48'),
(36, 2, 48, 2, 'DEMO-PAY-0046', 'demo-pos-payment:2:0046', 526.58, NULL, NULL, 'card', NULL, NULL, 'recorded', '2026-10-12 16:39:27', 'Demo payment record; no external payment was processed.', '2026-10-12 11:09:27', '2026-10-12 11:09:27'),
(37, 2, 49, 2, 'DEMO-PAY-0047', 'demo-pos-payment:2:0047', 874.65, NULL, NULL, 'card', NULL, NULL, 'recorded', '2026-09-07 17:59:14', 'Demo payment record; no external payment was processed.', '2026-09-07 12:29:14', '2026-09-07 12:29:14'),
(38, 2, 51, 2, 'DEMO-PAY-0049', 'demo-pos-payment:2:0049', 538.65, NULL, NULL, 'upi', NULL, NULL, 'recorded', '2026-10-11 09:27:17', 'Demo payment record; no external payment was processed.', '2026-10-11 03:57:17', '2026-10-11 03:57:17'),
(39, 2, 52, 2, 'DEMO-PAY-0050', 'demo-pos-payment:2:0050', 597.98, NULL, NULL, 'cash', NULL, NULL, 'recorded', '2026-09-30 14:35:58', 'Demo payment record; no external payment was processed.', '2026-09-30 09:05:58', '2026-09-30 09:05:58'),
(40, 2, 58, 2, 'POSPAY0000000058', 'pos-payment:58', 399.00, NULL, NULL, 'cash', NULL, NULL, 'recorded', '2026-10-26 08:18:58', 'Cash received INR 399.00; change INR 0.00. Operator confirmed cash received.', '2026-10-26 02:48:58', '2026-10-26 02:48:58');

-- --------------------------------------------------------

--
-- Table structure for table `restaurant_pos_refunds`
--

CREATE TABLE `restaurant_pos_refunds` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `restaurant_id` bigint(20) UNSIGNED NOT NULL,
  `pos_order_id` bigint(20) UNSIGNED NOT NULL,
  `payment_id` bigint(20) UNSIGNED DEFAULT NULL,
  `recorded_by` bigint(20) UNSIGNED DEFAULT NULL,
  `refund_reference` varchar(48) NOT NULL,
  `idempotency_key` varchar(120) NOT NULL,
  `amount` decimal(18,2) NOT NULL,
  `status` varchar(16) NOT NULL DEFAULT 'recorded',
  `reason` text NOT NULL,
  `recorded_at` datetime NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `restaurant_sections`
--

CREATE TABLE `restaurant_sections` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `restaurant_id` bigint(20) UNSIGNED NOT NULL,
  `floor_id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL,
  `code` varchar(32) NOT NULL,
  `description` text DEFAULT NULL,
  `sort_order` smallint(5) UNSIGNED NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `archived_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `restaurant_sections`
--

INSERT INTO `restaurant_sections` (`id`, `restaurant_id`, `floor_id`, `name`, `code`, `description`, `sort_order`, `is_active`, `archived_at`, `created_at`, `updated_at`) VALUES
(1, 2, 1, 'Left Section', 'LEFT45', NULL, 1, 0, '2026-10-23 00:49:19', '2026-10-23 00:35:53', '2026-10-23 00:49:19'),
(2, 2, 2, 'Demo Dining Section', 'DEMO-POS', 'Isolated sample section created by RestaurantPosDemoSeeder.', 90, 1, NULL, '2026-10-23 04:17:33', '2026-10-23 04:17:33');

-- --------------------------------------------------------

--
-- Table structure for table `restaurant_subscriptions`
--

CREATE TABLE `restaurant_subscriptions` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `restaurant_id` bigint(20) UNSIGNED NOT NULL,
  `subscription_plan_id` bigint(20) UNSIGNED NOT NULL,
  `plan_name` varchar(255) NOT NULL,
  `plan_code` varchar(255) NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `currency` char(3) NOT NULL,
  `billing_period` varchar(30) NOT NULL,
  `duration_months` smallint(5) UNSIGNED DEFAULT NULL,
  `duration_days` smallint(5) UNSIGNED DEFAULT NULL,
  `status` varchar(20) NOT NULL,
  `is_trial` tinyint(1) NOT NULL DEFAULT 0,
  `starts_at` datetime NOT NULL,
  `expires_at` datetime NOT NULL,
  `created_by` bigint(20) UNSIGNED DEFAULT NULL,
  `renewal_of_id` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `restaurant_subscriptions`
--

INSERT INTO `restaurant_subscriptions` (`id`, `restaurant_id`, `subscription_plan_id`, `plan_name`, `plan_code`, `price`, `currency`, `billing_period`, `duration_months`, `duration_days`, `status`, `is_trial`, `starts_at`, `expires_at`, `created_by`, `renewal_of_id`, `created_at`, `updated_at`) VALUES
(1, 1, 1, 'Starter Plan', 'STARTER', 499.00, 'INR', 'monthly', 1, NULL, 'active', 0, '2026-10-13 18:30:00', '2026-11-13 18:29:59', 1, NULL, '2026-10-14 06:10:57', '2026-10-14 06:10:57'),
(2, 1, 1, 'Starter Plan', 'STARTER', 499.00, 'INR', 'monthly', 1, NULL, 'active', 0, '2026-11-13 18:30:00', '2026-12-13 18:29:59', 1, 1, '2026-10-14 06:11:09', '2026-10-14 06:11:09'),
(3, 2, 1, 'Starter Plan', 'STARTER', 499.00, 'INR', 'monthly', 1, NULL, 'active', 0, '2026-10-14 18:30:00', '2026-11-14 18:29:59', 1, NULL, '2026-10-14 23:45:44', '2026-10-14 23:45:44'),
(44, 18, 1, 'Starter Plan', 'STARTER', 499.00, 'INR', 'monthly', 1, NULL, 'active', 0, '2026-10-21 18:30:00', '2026-11-21 18:29:59', 1, NULL, '2026-10-22 00:23:22', '2026-10-22 00:33:44');

-- --------------------------------------------------------

--
-- Table structure for table `restaurant_subscription_events`
--

CREATE TABLE `restaurant_subscription_events` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `restaurant_id` bigint(20) UNSIGNED NOT NULL,
  `restaurant_subscription_id` bigint(20) UNSIGNED DEFAULT NULL,
  `subscription_plan_id` bigint(20) UNSIGNED DEFAULT NULL,
  `actor_id` bigint(20) UNSIGNED DEFAULT NULL,
  `action` varchar(40) NOT NULL,
  `previous_status` varchar(20) DEFAULT NULL,
  `new_status` varchar(20) DEFAULT NULL,
  `starts_at` datetime DEFAULT NULL,
  `expires_at` datetime DEFAULT NULL,
  `details` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`details`)),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `restaurant_subscription_events`
--

INSERT INTO `restaurant_subscription_events` (`id`, `restaurant_id`, `restaurant_subscription_id`, `subscription_plan_id`, `actor_id`, `action`, `previous_status`, `new_status`, `starts_at`, `expires_at`, `details`, `created_at`) VALUES
(1, 1, 1, 1, 1, 'assigned', NULL, 'active', '2026-10-13 18:30:00', '2026-11-13 18:29:59', '{\"price\":\"499.00\",\"currency\":\"INR\"}', '2026-10-14 06:10:57'),
(2, 1, 2, 1, 1, 'renewed', 'active', 'active', '2026-11-13 18:30:00', '2026-12-13 18:29:59', '{\"renewed_from_id\":1,\"price\":\"499.00\",\"currency\":\"INR\"}', '2026-10-14 06:11:09'),
(3, 2, 3, 1, 1, 'assigned', NULL, 'active', '2026-10-14 18:30:00', '2026-11-14 18:29:59', '{\"price\":\"499.00\",\"currency\":\"INR\"}', '2026-10-14 23:45:44'),
(84, 18, 44, 1, 1, 'assigned', NULL, 'pending_payment', '2026-10-21 18:30:00', '2026-11-21 18:29:59', '{\"price\":\"499.00\",\"currency\":\"INR\"}', '2026-10-22 00:23:22'),
(85, 18, 44, 1, 1, 'payment_submitted', 'pending_payment', 'pending_approval', '2026-10-21 18:30:00', '2026-11-21 18:29:59', '{\"payment_id\":63}', '2026-10-22 00:33:34'),
(86, 18, 44, 1, 1, 'payment_activated', 'pending_approval', 'active', '2026-10-21 18:30:00', '2026-11-21 18:29:59', '[]', '2026-10-22 00:33:44');

-- --------------------------------------------------------

--
-- Table structure for table `restaurant_support_ticket_notifications`
--

CREATE TABLE `restaurant_support_ticket_notifications` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `support_ticket_id` bigint(20) UNSIGNED NOT NULL,
  `event_key` varchar(191) NOT NULL,
  `title` varchar(180) NOT NULL,
  `description` text NOT NULL,
  `read_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `restaurant_tables`
--

CREATE TABLE `restaurant_tables` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `restaurant_id` bigint(20) UNSIGNED NOT NULL,
  `floor_id` bigint(20) UNSIGNED NOT NULL,
  `section_id` bigint(20) UNSIGNED DEFAULT NULL,
  `table_number` varchar(32) NOT NULL,
  `name` varchar(100) DEFAULT NULL,
  `capacity` smallint(5) UNSIGNED NOT NULL,
  `shape` varchar(16) NOT NULL DEFAULT 'rectangle',
  `type` varchar(16) NOT NULL DEFAULT 'standard',
  `description` text DEFAULT NULL,
  `sort_order` smallint(5) UNSIGNED NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `status` varchar(24) NOT NULL DEFAULT 'available',
  `archived_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `restaurant_tables`
--

INSERT INTO `restaurant_tables` (`id`, `restaurant_id`, `floor_id`, `section_id`, `table_number`, `name`, `capacity`, `shape`, `type`, `description`, `sort_order`, `is_active`, `status`, `archived_at`, `created_at`, `updated_at`) VALUES
(1, 2, 2, 2, 'DEMO-01', 'Demo Table 1', 2, 'rectangle', 'standard', NULL, 1, 1, 'available', NULL, '2026-10-23 04:17:33', '2026-10-23 04:17:33'),
(2, 2, 2, 2, 'DEMO-02', 'Demo Table 2', 2, 'rectangle', 'standard', NULL, 2, 1, 'occupied', NULL, '2026-10-23 04:17:33', '2026-10-26 02:48:57'),
(3, 2, 2, 2, 'DEMO-03', 'Demo Table 3', 4, 'round', 'standard', NULL, 3, 1, 'available', NULL, '2026-10-23 04:17:33', '2026-10-23 04:17:33'),
(4, 2, 2, 2, 'DEMO-04', 'Demo Table 4', 4, 'rectangle', 'standard', NULL, 4, 1, 'available', NULL, '2026-10-23 04:17:33', '2026-10-23 04:17:33'),
(5, 2, 2, 2, 'DEMO-05', 'Demo Table 5', 4, 'rectangle', 'standard', NULL, 5, 1, 'available', NULL, '2026-10-23 04:17:33', '2026-10-23 04:17:33'),
(6, 2, 2, 2, 'DEMO-06', 'Demo Table 6', 4, 'round', 'standard', NULL, 6, 1, 'available', NULL, '2026-10-23 04:17:33', '2026-10-23 04:17:33'),
(7, 2, 2, 2, 'DEMO-07', 'Demo Table 7', 6, 'rectangle', 'standard', NULL, 7, 1, 'available', NULL, '2026-10-23 04:17:33', '2026-10-23 04:17:33'),
(8, 2, 2, 2, 'DEMO-08', 'Demo Table 8', 6, 'rectangle', 'standard', NULL, 8, 1, 'available', NULL, '2026-10-23 04:17:33', '2026-10-23 04:17:33'),
(9, 2, 2, 2, 'DEMO-09', 'Demo Table 9', 6, 'round', 'standard', NULL, 9, 1, 'available', NULL, '2026-10-23 04:17:33', '2026-10-23 04:17:33'),
(10, 2, 2, 2, 'DEMO-10', 'Demo Table 10', 2, 'rectangle', 'standard', NULL, 10, 1, 'available', NULL, '2026-10-23 04:17:34', '2026-10-23 04:17:34'),
(11, 2, 2, 2, 'DEMO-11', 'Demo Table 11', 4, 'rectangle', 'standard', NULL, 11, 1, 'available', NULL, '2026-10-23 04:17:34', '2026-10-23 04:17:34'),
(12, 2, 2, 2, 'DEMO-12', 'Demo Table 12', 6, 'round', 'standard', NULL, 12, 1, 'available', NULL, '2026-10-23 04:17:34', '2026-10-23 04:17:34');

-- --------------------------------------------------------

--
-- Table structure for table `restaurant_table_groups`
--

CREATE TABLE `restaurant_table_groups` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `restaurant_id` bigint(20) UNSIGNED NOT NULL,
  `created_by` bigint(20) UNSIGNED DEFAULT NULL,
  `ended_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `restaurant_table_group_members`
--

CREATE TABLE `restaurant_table_group_members` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `group_id` bigint(20) UNSIGNED NOT NULL,
  `table_id` bigint(20) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `restaurant_table_occupancies`
--

CREATE TABLE `restaurant_table_occupancies` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `restaurant_id` bigint(20) UNSIGNED NOT NULL,
  `table_id` bigint(20) UNSIGNED NOT NULL,
  `group_id` bigint(20) UNSIGNED DEFAULT NULL,
  `pos_order_id` bigint(20) UNSIGNED DEFAULT NULL,
  `started_by` bigint(20) UNSIGNED DEFAULT NULL,
  `ended_by` bigint(20) UNSIGNED DEFAULT NULL,
  `guest_count` smallint(5) UNSIGNED NOT NULL,
  `started_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `ended_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `restaurant_table_occupancies`
--

INSERT INTO `restaurant_table_occupancies` (`id`, `restaurant_id`, `table_id`, `group_id`, `pos_order_id`, `started_by`, `ended_by`, `guest_count`, `started_at`, `ended_at`, `created_at`, `updated_at`) VALUES
(2, 2, 2, NULL, 58, 2, NULL, 2, '2026-10-26 02:48:57', NULL, '2026-10-26 02:48:57', '2026-10-26 02:48:57');

-- --------------------------------------------------------

--
-- Table structure for table `restaurant_table_reservations`
--

CREATE TABLE `restaurant_table_reservations` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `restaurant_id` bigint(20) UNSIGNED NOT NULL,
  `floor_id` bigint(20) UNSIGNED DEFAULT NULL,
  `section_id` bigint(20) UNSIGNED DEFAULT NULL,
  `table_id` bigint(20) UNSIGNED DEFAULT NULL,
  `created_by` bigint(20) UNSIGNED DEFAULT NULL,
  `reference` varchar(32) NOT NULL,
  `customer_name` varchar(160) NOT NULL,
  `phone` varchar(32) NOT NULL,
  `email` varchar(190) DEFAULT NULL,
  `starts_at` datetime NOT NULL,
  `duration_minutes` smallint(5) UNSIGNED NOT NULL DEFAULT 120,
  `party_size` smallint(5) UNSIGNED NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'pending',
  `special_requests` text DEFAULT NULL,
  `internal_notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `restaurant_table_status_history`
--

CREATE TABLE `restaurant_table_status_history` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `restaurant_id` bigint(20) UNSIGNED NOT NULL,
  `table_id` bigint(20) UNSIGNED NOT NULL,
  `actor_id` bigint(20) UNSIGNED DEFAULT NULL,
  `from_status` varchar(24) DEFAULT NULL,
  `to_status` varchar(24) NOT NULL,
  `reason` text DEFAULT NULL,
  `changed_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `restaurant_table_status_history`
--

INSERT INTO `restaurant_table_status_history` (`id`, `restaurant_id`, `table_id`, `actor_id`, `from_status`, `to_status`, `reason`, `changed_at`) VALUES
(2, 2, 2, 2, 'available', 'occupied', 'Dine-in POS order POS000058', '2026-10-26 02:48:57');

-- --------------------------------------------------------

--
-- Table structure for table `restaurant_table_transfers`
--

CREATE TABLE `restaurant_table_transfers` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `restaurant_id` bigint(20) UNSIGNED NOT NULL,
  `source_table_id` bigint(20) UNSIGNED NOT NULL,
  `destination_table_id` bigint(20) UNSIGNED NOT NULL,
  `pos_order_id` bigint(20) UNSIGNED DEFAULT NULL,
  `actor_id` bigint(20) UNSIGNED DEFAULT NULL,
  `reason` text NOT NULL,
  `transferred_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `saas_features`
--

CREATE TABLE `saas_features` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `code` varchar(80) NOT NULL,
  `name` varchar(120) NOT NULL,
  `description` text DEFAULT NULL,
  `implemented` tinyint(1) NOT NULL DEFAULT 0,
  `is_enabled` tinyint(1) NOT NULL DEFAULT 0,
  `sort_order` smallint(5) UNSIGNED NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `saas_features`
--

INSERT INTO `saas_features` (`id`, `code`, `name`, `description`, `implemented`, `is_enabled`, `sort_order`, `created_at`, `updated_at`) VALUES
(1, 'pos', 'Point of Sale', 'Restaurant point-of-sale page. This is the only implemented restaurant operational module.', 1, 1, 10, '2026-10-14 05:56:20', '2026-10-22 00:05:22'),
(2, 'orders', 'Orders', 'Order management is not implemented yet.', 0, 0, 20, '2026-10-14 05:56:20', '2026-10-14 05:56:20'),
(3, 'tables', 'Tables', 'Table management is not implemented yet.', 0, 0, 30, '2026-10-14 05:56:20', '2026-10-14 05:56:20'),
(4, 'menu-management', 'Menu Management', 'Restaurant menu management is not implemented yet.', 0, 0, 40, '2026-10-14 05:56:20', '2026-10-14 05:56:20'),
(5, 'kitchen', 'Kitchen / KOT', 'Kitchen and KOT workflows are not implemented yet.', 0, 0, 50, '2026-10-14 05:56:20', '2026-10-14 05:56:20'),
(6, 'staff-management', 'Staff Management', 'Restaurant staff management is not implemented yet.', 0, 0, 60, '2026-10-14 05:56:20', '2026-10-14 05:56:20'),
(7, 'inventory', 'Inventory', 'Inventory management is not implemented yet.', 0, 0, 70, '2026-10-14 05:56:20', '2026-10-14 05:56:20'),
(8, 'customers', 'Customers', 'Customer management is not implemented yet.', 0, 0, 80, '2026-10-14 05:56:20', '2026-10-14 05:56:20'),
(9, 'expenses', 'Expenses', 'Expense management is not implemented yet.', 0, 0, 90, '2026-10-14 05:56:20', '2026-10-14 05:56:20'),
(10, 'reports', 'Restaurant Reports', 'Restaurant reporting is not implemented yet.', 0, 0, 100, '2026-10-14 05:56:20', '2026-10-14 05:56:20'),
(11, 'multi-branch', 'Multi-Branch', 'Multi-branch management is not implemented yet.', 0, 0, 110, '2026-10-14 05:56:20', '2026-10-14 05:56:20');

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

--
-- Dumping data for table `sessions`
--

INSERT INTO `sessions` (`id`, `user_id`, `ip_address`, `user_agent`, `payload`, `last_activity`) VALUES
('2WfEYKLt5eLx3UbFZDzPXJsyKK28sTTJgq12eIEq', NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Cursor/3.27.14 Chrome/148.0.7778.280 Electron/42.11.16 Safari/537.36', 'YTozOntzOjY6Il90b2tlbiI7czo0MDoiZmVWc1lwVFhLV1NGSXI3aWlLcGNTaXJhSW41cmJBMXEyNFhpUFdWSiI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6Mzg6Imh0dHA6Ly8xMjcuMC4wLjE6ODAwMC9yZXN0YXVyYW50L2xvZ2luIjtzOjU6InJvdXRlIjtzOjE2OiJyZXN0YXVyYW50LmxvZ2luIjt9czo2OiJfZmxhc2giO2E6Mjp7czozOiJvbGQiO2E6MDp7fXM6MzoibmV3IjthOjA6e319fQ==', 1792996118),
('5Syktoq2rJ4ylb7PhuQTV1BTBQaY6ZYRti6PJLFw', NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Cursor/3.27.14 Chrome/148.0.7778.280 Electron/42.11.16 Safari/537.36', 'YTozOntzOjY6Il90b2tlbiI7czo0MDoiZVZLMmdHQURDSFdwMUxRRVdOaTNjNEZucXl5eHNEMFplRHlSa25McyI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6Mzg6Imh0dHA6Ly8xMjcuMC4wLjE6ODAwMC9yZXN0YXVyYW50L2xvZ2luIjtzOjU6InJvdXRlIjtzOjE2OiJyZXN0YXVyYW50LmxvZ2luIjt9czo2OiJfZmxhc2giO2E6Mjp7czozOiJvbGQiO2E6MDp7fXM6MzoibmV3IjthOjA6e319fQ==', 1792996114),
('8pVYNtoDkLfihfB1brbwWkeDc3mmi6Soevc5hnZO', NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Cursor/3.27.14 Chrome/148.0.7778.280 Electron/42.11.16 Safari/537.36', 'YTozOntzOjY6Il90b2tlbiI7czo0MDoiOWxFeHRGSDFVTTd2eEwyY0ZhbmludlVmT3phSDJJUE85dUNMT0h1ViI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6Mzg6Imh0dHA6Ly8xMjcuMC4wLjE6ODAwMC9yZXN0YXVyYW50L2xvZ2luIjtzOjU6InJvdXRlIjtzOjE2OiJyZXN0YXVyYW50LmxvZ2luIjt9czo2OiJfZmxhc2giO2E6Mjp7czozOiJvbGQiO2E6MDp7fXM6MzoibmV3IjthOjA6e319fQ==', 1792996116),
('9EIFYpHBUPNOfsdwrCV65VXSpFUvXhRpLRVkIifX', NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Cursor/3.27.14 Chrome/148.0.7778.280 Electron/42.11.16 Safari/537.36', 'YTozOntzOjY6Il90b2tlbiI7czo0MDoiaUdrWDZKWVVKRmE5dmExRndVdjJRa0NGZVR5SDNvWldpNVZHeVQ4RCI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6Mzg6Imh0dHA6Ly8xMjcuMC4wLjE6ODAwMC9yZXN0YXVyYW50L2xvZ2luIjtzOjU6InJvdXRlIjtzOjE2OiJyZXN0YXVyYW50LmxvZ2luIjt9czo2OiJfZmxhc2giO2E6Mjp7czozOiJvbGQiO2E6MDp7fXM6MzoibmV3IjthOjA6e319fQ==', 1792996117),
('9xG58Q5S8MA4qyYeybrk7l72RFH0EHQJLGuxeT8R', NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Cursor/3.27.14 Chrome/148.0.7778.280 Electron/42.11.16 Safari/537.36', 'YTozOntzOjY6Il90b2tlbiI7czo0MDoiYzlKMnhWSmxqdXh4QUZ2VEJLNWZaaFRpOWJNcXg4M3BNWVNDT0t0QyI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6MjE6Imh0dHA6Ly8xMjcuMC4wLjE6ODAwMCI7czo1OiJyb3V0ZSI7Tjt9czo2OiJfZmxhc2giO2E6Mjp7czozOiJvbGQiO2E6MDp7fXM6MzoibmV3IjthOjA6e319fQ==', 1793005443),
('H7hepFhhbSJbp0T9WQxZiOxrDIJohzdKetC9cJ57', NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Cursor/3.27.14 Chrome/148.0.7778.280 Electron/42.11.16 Safari/537.36', 'YTozOntzOjY6Il90b2tlbiI7czo0MDoiWVZEbjlKSTVlTnhmdjdjWkRhaElSUExqaHhxc0k2WFZSTnRydHlMTyI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6MjE6Imh0dHA6Ly8xMjcuMC4wLjE6ODAwMCI7czo1OiJyb3V0ZSI7Tjt9czo2OiJfZmxhc2giO2E6Mjp7czozOiJvbGQiO2E6MDp7fXM6MzoibmV3IjthOjA6e319fQ==', 1792996115),
('Knu2grHF6fPJabmYqLAvxsya6L7kMBVcX1c2zUhB', NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Cursor/3.27.14 Chrome/148.0.7778.280 Electron/42.11.16 Safari/537.36', 'YTozOntzOjY6Il90b2tlbiI7czo0MDoiVEdxOEo0YmpwUkVQeTZMbEROMDV4bEZ2SGVTUGZuaVJwWDZlNWZUYSI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6Mzg6Imh0dHA6Ly8xMjcuMC4wLjE6ODAwMC9yZXN0YXVyYW50L2xvZ2luIjtzOjU6InJvdXRlIjtzOjE2OiJyZXN0YXVyYW50LmxvZ2luIjt9czo2OiJfZmxhc2giO2E6Mjp7czozOiJvbGQiO2E6MDp7fXM6MzoibmV3IjthOjA6e319fQ==', 1793005444),
('MlfIm2UENvGZBmg3VJGEH2bEtDpatmkgwYVJN5s6', NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Code/1.143.1 Chrome/150.0.7871.250 Electron/43.7.7 Safari/537.36', 'YTozOntzOjY6Il90b2tlbiI7czo0MDoicWU3OG5KMU1NQ3BESlg2WGtkZVR3Z1ZxMmZvemZWOTN0TW9jQVViUyI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6Mzg6Imh0dHA6Ly8xMjcuMC4wLjE6ODAwMC9yZXN0YXVyYW50L2xvZ2luIjtzOjU6InJvdXRlIjtzOjE2OiJyZXN0YXVyYW50LmxvZ2luIjt9czo2OiJfZmxhc2giO2E6Mjp7czozOiJvbGQiO2E6MDp7fXM6MzoibmV3IjthOjA6e319fQ==', 1792999901),
('O05QI2VjLKLYZtj5hxmqNMmARlVUVusOdgx988Mv', NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Cursor/3.27.14 Chrome/148.0.7778.280 Electron/42.11.16 Safari/537.36', 'YTozOntzOjY6Il90b2tlbiI7czo0MDoiN2tpakdwOVRqbXpXaHJDRkxvWW43YUZ1eEFwblFTZGQ2c2ZtZ0NlbCI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6MjE6Imh0dHA6Ly8xMjcuMC4wLjE6ODAwMCI7czo1OiJyb3V0ZSI7Tjt9czo2OiJfZmxhc2giO2E6Mjp7czozOiJvbGQiO2E6MDp7fXM6MzoibmV3IjthOjA6e319fQ==', 1792996112),
('poiXEkMdDbXV5x1siFSkbauBUvykjsnYYzkwEPv7', NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Cursor/3.27.14 Chrome/148.0.7778.280 Electron/42.11.16 Safari/537.36', 'YTozOntzOjY6Il90b2tlbiI7czo0MDoieWpBR2xlV0NGSG5tNHlub01yaVdibnVXVHpIZXBPZjc1QmltTnM0OSI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6Mzg6Imh0dHA6Ly8xMjcuMC4wLjE6ODAwMC9yZXN0YXVyYW50L2xvZ2luIjtzOjU6InJvdXRlIjtzOjE2OiJyZXN0YXVyYW50LmxvZ2luIjt9czo2OiJfZmxhc2giO2E6Mjp7czozOiJvbGQiO2E6MDp7fXM6MzoibmV3IjthOjA6e319fQ==', 1793005445),
('QV9OM3B3MtjviFCh6ITukMNw8T6D07cNGoYuHpYN', NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Cursor/3.27.14 Chrome/148.0.7778.280 Electron/42.11.16 Safari/537.36', 'YTozOntzOjY6Il90b2tlbiI7czo0MDoiN3ZCOUpPUjZNTHY5c0FnZWFSWXZEY1V2QktiRmVXdHFPb3JOSGp6VSI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6MjE6Imh0dHA6Ly8xMjcuMC4wLjE6ODAwMCI7czo1OiJyb3V0ZSI7Tjt9czo2OiJfZmxhc2giO2E6Mjp7czozOiJvbGQiO2E6MDp7fXM6MzoibmV3IjthOjA6e319fQ==', 1793005444),
('RnGZf1voFtl5A3vd7hZhA3sMYKZzsTHjbGzmLdDt', NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Cursor/3.27.14 Chrome/148.0.7778.280 Electron/42.11.16 Safari/537.36', 'YTozOntzOjY6Il90b2tlbiI7czo0MDoickxXYlEyZ2ZncDhsbkRNUVA0ZUdIRlhmdGhqMlhOemlkU2YxRnRDZiI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6Mzg6Imh0dHA6Ly8xMjcuMC4wLjE6ODAwMC9yZXN0YXVyYW50L2xvZ2luIjtzOjU6InJvdXRlIjtzOjE2OiJyZXN0YXVyYW50LmxvZ2luIjt9czo2OiJfZmxhc2giO2E6Mjp7czozOiJvbGQiO2E6MDp7fXM6MzoibmV3IjthOjA6e319fQ==', 1793005446),
('tuhAatgSnoSL4UScsMnuVr1kj4t6db9q25pVcrFn', NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Cursor/3.27.14 Chrome/148.0.7778.280 Electron/42.11.16 Safari/537.36', 'YTozOntzOjY6Il90b2tlbiI7czo0MDoibFRaMmRwRHNHQllBbXh0Tmx6Mldrem0zdzhHZDlNemwxWkhrT3FQSiI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6MjE6Imh0dHA6Ly8xMjcuMC4wLjE6ODAwMCI7czo1OiJyb3V0ZSI7Tjt9czo2OiJfZmxhc2giO2E6Mjp7czozOiJvbGQiO2E6MDp7fXM6MzoibmV3IjthOjA6e319fQ==', 1793005440),
('VePKcA42yhQrRmXlCZPv6GPC060pOhdqpDs95QAT', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Cursor/3.27.14 Chrome/148.0.7778.280 Electron/42.11.16 Safari/537.36', 'YTozOntzOjY6Il90b2tlbiI7czo0MDoiN3ZHa1NQRVBGdkJuTTJRZlpaR0ZIQ0NWcHpZR0xLWkl4b1V1TE55eCI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6NTY6Imh0dHA6Ly9sb2NhbGhvc3QvcmVzdGF1cmFudC1zYWFzL3B1YmxpYy9yZXN0YXVyYW50L2xvZ2luIjtzOjU6InJvdXRlIjtzOjE2OiJyZXN0YXVyYW50LmxvZ2luIjt9czo2OiJfZmxhc2giO2E6Mjp7czozOiJvbGQiO2E6MDp7fXM6MzoibmV3IjthOjA6e319fQ==', 1793006748),
('WQvBjK1xF3a1DRH520O0FQA5cOKivZWvjOVC35yK', 2, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', 'YTo2OntzOjY6Il90b2tlbiI7czo0MDoienRSdWhmWDUyUVp5RUNsTDMyRFlSaXhSOUtKSmhwOEZLMkd3S3piQyI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6MjU6Imh0dHA6Ly8xMjcuMC4wLjE6ODAwMC9wb3MiO3M6NToicm91dGUiO3M6OToicG9zLmluZGV4Ijt9czo2OiJfZmxhc2giO2E6Mjp7czozOiJvbGQiO2E6MDp7fXM6MzoibmV3IjthOjA6e319czo1MDoibG9naW5fd2ViXzU5YmEzNmFkZGMyYjJmOTQwMTU4MGYwMTRjN2Y1OGVhNGUzMDk4OWQiO2k6MjtzOjE3OiJwYXNzd29yZF9oYXNoX3dlYiI7czo2NDoiODVhNjUyOTE5ZmViY2RjZmI1NTZmNjg0ZjFkYWYyZDIzNTNjYTc4NjI4ZjQxZjA5ZmQ5MDZiNzYzY2VkN2M2ZiI7czozMjoicmVzdGF1cmFudF91c2VyX3Bhc3N3b3JkX3ZlcnNpb24iO3M6NjQ6ImFmOTFkN2E1ZjM0Y2I2ZjBhNjdmNDkzZjExYzM4MGI4M2EzNmY3OTExNmQxNDZjNmE1MTY4NjZlYWE4MzYyNzIiO30=', 1793006443),
('wTbT6DgKNNXWdqcCZsK4GA1HBf0H98JlBsWQtryP', NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Cursor/3.27.14 Chrome/148.0.7778.280 Electron/42.11.16 Safari/537.36', 'YTozOntzOjY6Il90b2tlbiI7czo0MDoibGRLWWlZSWRwbjZGdkhjUzFob3pCWW1TbGVOdGh5dU9xcEMxalgwbSI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6MjE6Imh0dHA6Ly8xMjcuMC4wLjE6ODAwMCI7czo1OiJyb3V0ZSI7Tjt9czo2OiJfZmxhc2giO2E6Mjp7czozOiJvbGQiO2E6MDp7fXM6MzoibmV3IjthOjA6e319fQ==', 1793005442),
('YNtFwmC6Z0mo6qpGJbq3WjlducX2EMKqGNzuYajM', NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Cursor/3.27.14 Chrome/148.0.7778.280 Electron/42.11.16 Safari/537.36', 'YTozOntzOjY6Il90b2tlbiI7czo0MDoieEhvWDBTZU56ZE1TelR1dklSYW5YcEw2bUxkVDhOTE9OZG9NUzZLbSI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6MjE6Imh0dHA6Ly8xMjcuMC4wLjE6ODAwMCI7czo1OiJyb3V0ZSI7Tjt9czo2OiJfZmxhc2giO2E6Mjp7czozOiJvbGQiO2E6MDp7fXM6MzoibmV3IjthOjA6e319fQ==', 1792996116),
('zvPNCdgyvwcQCNeQyWj2Tf0BQpBNKQkTOLTROuZ1', 2, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36 Edg/156.0.0.0', 'YTo2OntzOjY6Il90b2tlbiI7czo0MDoiVXVmOFdKcFU3dkU0MWhlSVdiN2h1VEJOZlo0R2xsY1p4ZGNCSVZJaiI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6MzI6Imh0dHA6Ly8xMjcuMC4wLjE6ODAwMC9wb3Mvb3JkZXJzIjtzOjU6InJvdXRlIjtzOjE2OiJwb3Mub3JkZXJzLmluZGV4Ijt9czo2OiJfZmxhc2giO2E6Mjp7czozOiJvbGQiO2E6MDp7fXM6MzoibmV3IjthOjA6e319czo1MDoibG9naW5fd2ViXzU5YmEzNmFkZGMyYjJmOTQwMTU4MGYwMTRjN2Y1OGVhNGUzMDk4OWQiO2k6MjtzOjE3OiJwYXNzd29yZF9oYXNoX3dlYiI7czo2NDoiODVhNjUyOTE5ZmViY2RjZmI1NTZmNjg0ZjFkYWYyZDIzNTNjYTc4NjI4ZjQxZjA5ZmQ5MDZiNzYzY2VkN2M2ZiI7czozMjoicmVzdGF1cmFudF91c2VyX3Bhc3N3b3JkX3ZlcnNpb24iO3M6NjQ6ImFmOTFkN2E1ZjM0Y2I2ZjBhNjdmNDkzZjExYzM4MGI4M2EzNmY3OTExNmQxNDZjNmE1MTY4NjZlYWE4MzYyNzIiO30=', 1793002759);

-- --------------------------------------------------------

--
-- Table structure for table `subscription_invoices`
--

CREATE TABLE `subscription_invoices` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `subscription_payment_id` bigint(20) UNSIGNED NOT NULL,
  `restaurant_id` bigint(20) UNSIGNED NOT NULL,
  `subscription_plan_id` bigint(20) UNSIGNED NOT NULL,
  `restaurant_subscription_id` bigint(20) UNSIGNED DEFAULT NULL,
  `created_by` bigint(20) UNSIGNED DEFAULT NULL,
  `invoice_number` varchar(40) NOT NULL,
  `document_type` varchar(32) NOT NULL DEFAULT 'non_tax_payment_receipt',
  `subtotal` decimal(10,2) NOT NULL,
  `tax_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `total` decimal(10,2) NOT NULL,
  `issue_date` datetime NOT NULL,
  `billing_period_start` datetime DEFAULT NULL,
  `billing_period_end` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `subscription_invoices`
--

INSERT INTO `subscription_invoices` (`id`, `subscription_payment_id`, `restaurant_id`, `subscription_plan_id`, `restaurant_subscription_id`, `created_by`, `invoice_number`, `document_type`, `subtotal`, `tax_amount`, `total`, `issue_date`, `billing_period_start`, `billing_period_end`, `created_at`, `updated_at`) VALUES
(1, 1, 1, 1, 2, 1, 'TB-RCT-202610-00000001', 'non_tax_payment_receipt', 499.00, 0.00, 499.00, '2026-10-14 11:43:01', '2026-11-13 18:30:00', '2026-12-13 18:29:59', '2026-10-14 06:13:02', '2026-10-14 06:13:02'),
(2, 2, 2, 1, 3, 1, 'TB-RCT-202610-00000002', 'non_tax_payment_receipt', 499.00, 0.00, 499.00, '2026-10-15 05:31:11', '2026-10-14 18:30:00', '2026-11-14 18:29:59', '2026-10-15 00:01:11', '2026-10-15 00:01:11'),
(43, 63, 18, 1, 44, 1, 'TB-RCT-202610-00000063', 'non_tax_payment_receipt', 499.00, 0.00, 499.00, '2026-10-22 06:03:44', '2026-10-21 18:30:00', '2026-11-21 18:29:59', '2026-10-22 00:33:44', '2026-10-22 00:33:44');

-- --------------------------------------------------------

--
-- Table structure for table `subscription_payments`
--

CREATE TABLE `subscription_payments` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `restaurant_id` bigint(20) UNSIGNED NOT NULL,
  `subscription_plan_id` bigint(20) UNSIGNED NOT NULL,
  `created_by` bigint(20) UNSIGNED DEFAULT NULL,
  `approved_by` bigint(20) UNSIGNED DEFAULT NULL,
  `rejected_by` bigint(20) UNSIGNED DEFAULT NULL,
  `restaurant_subscription_id` bigint(20) UNSIGNED DEFAULT NULL,
  `plan_name` varchar(255) NOT NULL,
  `plan_code` varchar(255) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `currency` char(3) NOT NULL DEFAULT 'INR',
  `payment_method` varchar(30) NOT NULL,
  `transaction_reference` varchar(255) DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'pending',
  `paid_at` datetime NOT NULL,
  `notes` text DEFAULT NULL,
  `proof_path` varchar(255) DEFAULT NULL,
  `rejection_reason` text DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `rejected_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `subscription_payments`
--

INSERT INTO `subscription_payments` (`id`, `restaurant_id`, `subscription_plan_id`, `created_by`, `approved_by`, `rejected_by`, `restaurant_subscription_id`, `plan_name`, `plan_code`, `amount`, `currency`, `payment_method`, `transaction_reference`, `status`, `paid_at`, `notes`, `proof_path`, `rejection_reason`, `approved_at`, `rejected_at`, `created_at`, `updated_at`) VALUES
(1, 1, 1, 1, 1, NULL, 2, 'Starter Plan', 'STARTER', 499.00, 'INR', 'upi', 'Transaction reference', 'approved', '2026-10-14 11:42:00', NULL, 'payment-proofs/NQr6OZp2ddtONGL2klrQJ8RNGtdHzkD4YAIPvuak.pdf', NULL, '2026-10-14 11:43:01', NULL, '2026-10-14 06:12:57', '2026-10-14 06:13:01'),
(2, 2, 1, 1, 1, NULL, 3, 'Starter Plan', 'STARTER', 499.00, 'INR', 'cash', 'yuuhuii', 'approved', '2026-10-15 05:30:00', NULL, 'payment-proofs/BBDt6FNnDYu7k6QxRj8Lqvjxdy6bDvEdwmtekMRR.jpg', NULL, '2026-10-15 05:31:11', NULL, '2026-10-15 00:00:52', '2026-10-15 00:01:11'),
(63, 18, 1, 1, 1, NULL, 44, 'Starter Plan', 'STARTER', 499.00, 'INR', 'upi', 'hjhhgjggjgjg', 'approved', '2026-10-22 06:03:00', NULL, 'payment-proofs/af98KjyJ9hDO7xwA9je5ZteobyeHAB9Ydyy92Vmg.jpg', NULL, '2026-10-22 06:03:44', NULL, '2026-10-22 00:33:34', '2026-10-22 00:33:44');

-- --------------------------------------------------------

--
-- Table structure for table `subscription_payment_refunds`
--

CREATE TABLE `subscription_payment_refunds` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `subscription_payment_id` bigint(20) UNSIGNED NOT NULL,
  `admin_id` bigint(20) UNSIGNED DEFAULT NULL,
  `amount` decimal(10,2) NOT NULL,
  `method` varchar(30) NOT NULL,
  `reference` varchar(255) DEFAULT NULL,
  `refunded_at` datetime NOT NULL,
  `reason` text NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `subscription_plans`
--

CREATE TABLE `subscription_plans` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `code` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `price` decimal(10,2) NOT NULL,
  `currency` char(3) NOT NULL DEFAULT 'INR',
  `billing_period` varchar(30) NOT NULL,
  `duration_months` smallint(5) UNSIGNED DEFAULT NULL,
  `duration_days` smallint(5) UNSIGNED DEFAULT NULL,
  `trial_available` tinyint(1) NOT NULL DEFAULT 0,
  `trial_duration_days` smallint(5) UNSIGNED DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `subscription_plans`
--

INSERT INTO `subscription_plans` (`id`, `name`, `code`, `description`, `price`, `currency`, `billing_period`, `duration_months`, `duration_days`, `trial_available`, `trial_duration_days`, `status`, `created_at`, `updated_at`) VALUES
(1, 'Starter Plan', 'STARTER', 'Ideal for small restaurants starting with digital billing, menu management and basic POS operations.', 499.00, 'INR', 'monthly', 1, NULL, 0, NULL, 'active', '2026-10-14 06:09:45', '2026-10-14 06:09:45');

-- --------------------------------------------------------

--
-- Table structure for table `subscription_plan_features`
--

CREATE TABLE `subscription_plan_features` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `subscription_plan_id` bigint(20) UNSIGNED NOT NULL,
  `saas_feature_id` bigint(20) UNSIGNED NOT NULL,
  `is_enabled` tinyint(1) NOT NULL DEFAULT 0,
  `limit_value` int(10) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `subscription_plan_features`
--

INSERT INTO `subscription_plan_features` (`id`, `subscription_plan_id`, `saas_feature_id`, `is_enabled`, `limit_value`, `created_at`, `updated_at`) VALUES
(1, 1, 1, 1, NULL, '2026-10-15 00:26:22', '2026-10-22 00:05:22');

-- --------------------------------------------------------

--
-- Table structure for table `super_admins`
--

CREATE TABLE `super_admins` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `remember_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `super_admins`
--

INSERT INTO `super_admins` (`id`, `name`, `email`, `password`, `is_active`, `remember_token`, `created_at`, `updated_at`) VALUES
(1, 'Super Admin', 'superadmin@gmail.com', '$2y$12$IvcCYzk2xY795csgdKIao.D5BefuFHGTK3f4GpMqh69eC0HJ0XzVG', 1, NULL, '2026-10-14 06:00:43', '2026-10-14 06:00:43');

-- --------------------------------------------------------

--
-- Table structure for table `super_admin_notifications`
--

CREATE TABLE `super_admin_notifications` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `super_admin_id` bigint(20) UNSIGNED NOT NULL,
  `event_key` varchar(191) NOT NULL,
  `category` varchar(40) NOT NULL,
  `title` varchar(180) NOT NULL,
  `description` text NOT NULL,
  `url` varchar(500) DEFAULT NULL,
  `read_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `super_admin_notifications`
--

INSERT INTO `super_admin_notifications` (`id`, `super_admin_id`, `event_key`, `category`, `title`, `description`, `url`, `read_at`, `created_at`, `updated_at`) VALUES
(1, 1, 'restaurant-created:1', 'restaurant_registered', 'New restaurant registered', 'Royal Bengal Kitchen was added to the platform.', 'http://127.0.0.1:8000/super-admin/restaurants/1', '2026-10-15 00:12:45', '2026-10-14 06:02:47', '2026-10-15 00:12:45'),
(2, 1, 'restaurant-owner-created:1', 'owner_created', 'Restaurant owner created', 'An owner account was created for Royal Bengal Kitchen.', 'http://127.0.0.1:8000/super-admin/restaurant-owners/1', '2026-10-15 00:12:45', '2026-10-14 06:02:47', '2026-10-15 00:12:45'),
(3, 1, 'restaurant-status:1:1791977748', 'restaurant_status', 'Restaurant status changed', 'Royal Bengal Kitchen status was changed to suspended.', 'http://127.0.0.1:8000/super-admin/restaurants/1', '2026-10-15 00:12:45', '2026-10-14 06:05:48', '2026-10-15 00:12:45'),
(4, 1, 'restaurant-status:1:1791977761', 'restaurant_status', 'Restaurant status changed', 'Royal Bengal Kitchen status was changed to active.', 'http://127.0.0.1:8000/super-admin/restaurants/1', '2026-10-15 00:12:45', '2026-10-14 06:06:01', '2026-10-15 00:12:45'),
(5, 1, 'subscription_activated:1', 'subscription_activated', 'Subscription activated', 'Royal Bengal Kitchen subscription is active through Nov 13, 2026.', 'http://127.0.0.1:8000/super-admin/subscriptions/1', '2026-10-15 00:12:45', '2026-10-14 06:10:57', '2026-10-15 00:12:45'),
(6, 1, 'subscription_renewed:2', 'subscription_renewed', 'Subscription renewed', 'Royal Bengal Kitchen subscription is active through Dec 13, 2026.', 'http://127.0.0.1:8000/super-admin/subscriptions/2', '2026-10-15 00:12:45', '2026-10-14 06:11:09', '2026-10-15 00:12:45'),
(7, 1, 'payment_submitted:1', 'payment_submitted', 'Payment submitted', 'Royal Bengal Kitchen: A manual payment was submitted for review.', 'http://127.0.0.1:8000/super-admin/payments/1', '2026-10-15 00:12:45', '2026-10-14 06:12:57', '2026-10-15 00:12:45'),
(8, 1, 'payment_approved:1', 'payment_approved', 'Payment approved', 'Royal Bengal Kitchen: A manual payment was approved.', 'http://127.0.0.1:8000/super-admin/payments/1', '2026-10-15 00:12:45', '2026-10-14 06:13:02', '2026-10-15 00:12:45'),
(9, 1, 'restaurant-created:2', 'restaurant_registered', 'New restaurant registered', 'Test resturent was added to the platform.', 'http://127.0.0.1:8000/super-admin/restaurants/2', '2026-10-15 00:12:45', '2026-10-14 23:21:08', '2026-10-15 00:12:45'),
(10, 1, 'restaurant-owner-created:2', 'owner_created', 'Restaurant owner created', 'An owner account was created for Test resturent.', 'http://127.0.0.1:8000/super-admin/restaurant-owners/2', '2026-10-15 00:12:45', '2026-10-14 23:21:08', '2026-10-15 00:12:45'),
(11, 1, 'subscription_activated:3', 'subscription_activated', 'Subscription activated', 'Test resturent subscription is active through Nov 14, 2026.', 'http://127.0.0.1:8000/super-admin/subscriptions/3', '2026-10-15 00:12:45', '2026-10-14 23:45:44', '2026-10-15 00:12:45'),
(12, 1, 'payment_submitted:2', 'payment_submitted', 'Payment submitted', 'Test resturent: A manual payment was submitted for review.', 'http://127.0.0.1:8000/super-admin/payments/2', '2026-10-15 00:12:45', '2026-10-15 00:00:52', '2026-10-15 00:12:45'),
(13, 1, 'payment_approved:2', 'payment_approved', 'Payment approved', 'Test resturent: A manual payment was approved.', 'http://127.0.0.1:8000/super-admin/payments/2', '2026-10-15 00:12:45', '2026-10-15 00:01:11', '2026-10-15 00:12:45'),
(44, 1, 'restaurant-created:18', 'restaurant_registered', 'New restaurant registered', 'Restaurant name was added to the platform.', 'http://127.0.0.1:8000/super-admin/restaurants/18', '2026-10-22 02:36:44', '2026-10-21 23:34:37', '2026-10-22 02:36:44'),
(45, 1, 'restaurant-owner-created:18', 'owner_created', 'Restaurant owner created', 'An owner account was created for Restaurant name.', 'http://127.0.0.1:8000/super-admin/restaurant-owners/18', '2026-10-22 02:36:44', '2026-10-21 23:34:37', '2026-10-22 02:36:44'),
(46, 1, 'payment_submitted:63', 'payment_submitted', 'Payment submitted', 'Restaurant name: A manual payment was submitted for review.', 'http://127.0.0.1:8000/super-admin/payments/63', '2026-10-22 02:36:44', '2026-10-22 00:33:34', '2026-10-22 02:36:44'),
(47, 1, 'subscription_activated:44', 'subscription_activated', 'Subscription activated', 'Restaurant name subscription is active through Nov 21, 2026.', 'http://127.0.0.1:8000/super-admin/subscriptions/44', '2026-10-22 02:36:44', '2026-10-22 00:33:44', '2026-10-22 02:36:44'),
(48, 1, 'payment_approved:63', 'payment_approved', 'Payment approved', 'Restaurant name: A manual payment was approved.', 'http://127.0.0.1:8000/super-admin/payments/63', '2026-10-22 02:36:44', '2026-10-22 00:33:44', '2026-10-22 02:36:44');

-- --------------------------------------------------------

--
-- Table structure for table `super_admin_password_reset_tokens`
--

CREATE TABLE `super_admin_password_reset_tokens` (
  `email` varchar(255) NOT NULL,
  `token` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `support_access_requests`
--

CREATE TABLE `support_access_requests` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `restaurant_id` bigint(20) UNSIGNED NOT NULL,
  `requester_admin_id` bigint(20) UNSIGNED NOT NULL,
  `reviewer_admin_id` bigint(20) UNSIGNED DEFAULT NULL,
  `requested_scope` varchar(40) NOT NULL,
  `reason` text NOT NULL,
  `requested_duration_minutes` smallint(5) UNSIGNED NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'pending',
  `review_reason` text DEFAULT NULL,
  `reviewed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `access_started_at` timestamp NULL DEFAULT NULL,
  `access_expires_at` timestamp NULL DEFAULT NULL,
  `access_ended_at` timestamp NULL DEFAULT NULL,
  `access_revoked_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `support_access_requests`
--

INSERT INTO `support_access_requests` (`id`, `restaurant_id`, `requester_admin_id`, `reviewer_admin_id`, `requested_scope`, `reason`, `requested_duration_minutes`, `status`, `review_reason`, `reviewed_at`, `created_at`, `updated_at`, `access_started_at`, `access_expires_at`, `access_ended_at`, `access_revoked_at`) VALUES
(1, 11, 1, NULL, 'technical', 'sdfdfdfdfdfdfdfdfdfdfdfd', 30, 'cancelled', NULL, NULL, '2026-10-15 01:13:15', '2026-10-15 01:13:24', NULL, NULL, NULL, NULL),
(2, 18, 1, NULL, 'billing', 'dfdfddfdfdfdfdfddfdfdfdfdfd', 120, 'pending', NULL, NULL, '2026-10-22 01:01:33', '2026-10-22 01:01:33', NULL, NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `support_access_request_events`
--

CREATE TABLE `support_access_request_events` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `support_access_request_id` bigint(20) UNSIGNED NOT NULL,
  `actor_admin_id` bigint(20) UNSIGNED DEFAULT NULL,
  `action` varchar(24) NOT NULL,
  `previous_status` varchar(20) DEFAULT NULL,
  `new_status` varchar(20) NOT NULL,
  `reason` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `support_access_request_events`
--

INSERT INTO `support_access_request_events` (`id`, `support_access_request_id`, `actor_admin_id`, `action`, `previous_status`, `new_status`, `reason`, `created_at`) VALUES
(1, 1, 1, 'requested', NULL, 'pending', 'sdfdfdfdfdfdfdfdfdfdfdfd', '2026-10-15 01:13:15'),
(2, 1, 1, 'cancelled', 'pending', 'cancelled', NULL, '2026-10-15 01:13:24'),
(3, 2, 1, 'requested', NULL, 'pending', 'dfdfddfdfdfdfdfddfdfdfdfdfd', '2026-10-22 01:01:33');

-- --------------------------------------------------------

--
-- Table structure for table `support_tickets`
--

CREATE TABLE `support_tickets` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `ticket_number` varchar(36) NOT NULL,
  `restaurant_id` bigint(20) UNSIGNED NOT NULL,
  `created_by_user_id` bigint(20) UNSIGNED NOT NULL,
  `assigned_admin_id` bigint(20) UNSIGNED DEFAULT NULL,
  `subject` varchar(180) NOT NULL,
  `category` varchar(40) NOT NULL,
  `priority` varchar(20) NOT NULL DEFAULT 'normal',
  `status` varchar(32) NOT NULL DEFAULT 'open',
  `last_activity_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `support_ticket_messages`
--

CREATE TABLE `support_ticket_messages` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `support_ticket_id` bigint(20) UNSIGNED NOT NULL,
  `author_user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `author_super_admin_id` bigint(20) UNSIGNED DEFAULT NULL,
  `visibility` varchar(16) NOT NULL DEFAULT 'public',
  `body` text NOT NULL,
  `attachment_path` varchar(500) DEFAULT NULL,
  `attachment_name` varchar(255) DEFAULT NULL,
  `attachment_mime` varchar(120) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `support_ticket_status_history`
--

CREATE TABLE `support_ticket_status_history` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `support_ticket_id` bigint(20) UNSIGNED NOT NULL,
  `actor_user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `actor_super_admin_id` bigint(20) UNSIGNED DEFAULT NULL,
  `previous_status` varchar(32) DEFAULT NULL,
  `new_status` varchar(32) NOT NULL,
  `reason` varchar(500) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `restaurant_id` bigint(20) UNSIGNED DEFAULT NULL,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `mobile` varchar(32) DEFAULT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `role` varchar(30) NOT NULL DEFAULT 'owner',
  `status` varchar(30) NOT NULL DEFAULT 'active',
  `remember_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `last_login_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `restaurant_id`, `name`, `email`, `mobile`, `email_verified_at`, `password`, `role`, `status`, `remember_token`, `created_at`, `updated_at`, `last_login_at`) VALUES
(1, 1, 'Arindam Sen', 'owner@example.com', NULL, NULL, '$2y$12$IOezS5HZjLVJB4Chc/kKB.WWDZRT7dhl6LWb8ZydGvsg4V/lX3FfO', 'owner', 'active', NULL, '2026-10-14 06:02:40', '2026-10-14 06:07:22', NULL),
(2, 2, 'Sk Nadim', 'sknadimsk8509@gmail.com', NULL, NULL, '$2y$12$16Odxr089sn3I5K8W575PuFzfEPIr68p1XLrxbHXsnft1FPQ8yobm', 'owner', 'active', 'XnwGk4LQqnicm4Icrn2UguM9h8K71LO7aGK7v5kSL32G3EANN9HtX4HDbAuK', '2026-10-14 23:21:02', '2026-10-26 03:35:53', '2026-10-26 03:35:53'),
(11, 11, 'Vihaan Mehta', 'owner.09@demo-tb-2026.example.test', NULL, NULL, '$2y$12$6AqhmV76n6GlxDMCCOD3je0dGHUNIjz1R4NgghxI.5Afd3Ko9w0Ji', 'owner', 'active', NULL, '2026-10-15 00:59:13', '2026-10-15 00:59:13', NULL),
(18, 18, 'Rahul', 'rahul@gmail.com', NULL, NULL, '$2y$12$1Oetu0XCcC/tPa20SROT4OwKvhagoi0f1aXWfAXKTboaj/OwlBM6O', 'owner', 'active', NULL, '2026-10-21 23:34:28', '2026-10-21 23:34:28', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `vendors`
--

CREATE TABLE `vendors` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `restaurant_id` bigint(20) UNSIGNED NOT NULL,
  `vendor_code` varchar(24) DEFAULT NULL,
  `name` varchar(180) NOT NULL,
  `contact_person` varchar(120) DEFAULT NULL,
  `mobile` varchar(32) NOT NULL,
  `alternate_mobile` varchar(32) DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `category` varchar(80) DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'active',
  `business_name` varchar(180) DEFAULT NULL,
  `gstin` varchar(32) DEFAULT NULL,
  `pan_number` varchar(20) DEFAULT NULL,
  `registration_number` varchar(80) DEFAULT NULL,
  `payment_terms_days` smallint(5) UNSIGNED NOT NULL DEFAULT 0,
  `credit_limit` decimal(12,2) DEFAULT NULL,
  `address_line_1` varchar(180) DEFAULT NULL,
  `address_line_2` varchar(180) DEFAULT NULL,
  `city` varchar(100) DEFAULT NULL,
  `state` varchar(100) DEFAULT NULL,
  `postal_code` varchar(20) DEFAULT NULL,
  `country` varchar(100) NOT NULL DEFAULT 'India',
  `account_holder_name` varchar(180) DEFAULT NULL,
  `bank_name` varchar(120) DEFAULT NULL,
  `account_number` text DEFAULT NULL,
  `ifsc_code` varchar(20) DEFAULT NULL,
  `bank_branch` varchar(120) DEFAULT NULL,
  `upi_id` varchar(120) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `vendors`
--

INSERT INTO `vendors` (`id`, `restaurant_id`, `vendor_code`, `name`, `contact_person`, `mobile`, `alternate_mobile`, `email`, `category`, `status`, `business_name`, `gstin`, `pan_number`, `registration_number`, `payment_terms_days`, `credit_limit`, `address_line_1`, `address_line_2`, `city`, `state`, `postal_code`, `country`, `account_holder_name`, `bank_name`, `account_number`, `ifsc_code`, `bank_branch`, `upi_id`, `notes`, `created_by`, `created_at`, `updated_at`, `deleted_at`) VALUES
(1, 2, 'DEMO-VND-0001', 'Ghosh, Yohannan and Vasa Suppliers', 'Padmini Date', '+919262819770', '+918911844342', 'udewan@example.org', 'Produce', 'active', 'Ghosh, Yohannan and Vasa Suppliers', '29NFBCH4896O1Z9', 'NFBCH4896O', 'REG-NFBCH4896O', 7, 50000.00, '86, Chandpole,', 'Near Market Road 59', 'Bengaluru', 'Karnataka', '527418', 'India', 'Ghosh, Yohannan and Vasa Suppliers', 'State Bank of India', 'eyJpdiI6IlNRSEUyejNwQmZtejZ6OXBpLzJIY0E9PSIsInZhbHVlIjoiNDMvK1JJRnF0YjAvUHk3bm40aFZ3UT09IiwibWFjIjoiZjc2NWRhYjE3MzQ2ZmQ5Mjc3MmM0Y2FmYTI2YTFjYWEwZjA4MDYwM2ZjNTYzYzlmYzczZTg2OWY4YzczNTU5ZCIsInRhZyI6IiJ9', 'SBIN0711682', 'Bengaluru Main Branch', 'payments1@upi', 'Sint quae asperiores ut culpa odio.', NULL, '2026-10-22 06:05:12', '2026-10-22 06:05:12', NULL),
(2, 2, 'DEMO-VND-0002', 'Buch-Karan Suppliers', 'Somnath Madan', '+919761684699', '+918070063518', 'somnath.baria@example.com', 'Grains & Pulses', 'active', 'Buch-Karan Suppliers', '27MNGHH4725B1Z3', 'MNGHH4725B', 'REG-MNGHH4725B', 15, 62500.00, '85, Rita Heights, Kharadi', 'Near Market Road 04', 'Pune', 'Maharashtra', '415863', 'India', 'Buch-Karan Suppliers', 'HDFC Bank', 'eyJpdiI6IldyU05NOENYanRQLzVBTng0ZTJ6Z3c9PSIsInZhbHVlIjoiNGEzZWVESzRBVkVuZjAzRW02Rm00dz09IiwibWFjIjoiNDBlMTA2NjE0Mjc2ZDIxOWEzMjUzYTBlMDBiMDIwNDJhMjZjNmExM2I3ZTM5ODMxYjA0ZmQyNTYxNmU0MmRlNyIsInRhZyI6IiJ9', 'HDFC0177771', 'Pune Main Branch', 'payments2@upi', 'Et omnis minima aut est et et.', NULL, '2026-10-22 06:05:12', '2026-10-22 06:05:12', NULL),
(3, 2, 'DEMO-VND-0003', 'Krish-Nagar Foods', 'Neha Tandon', '+919449296208', '+918522507725', 'zaad.kumer@example.com', 'Dairy', 'active', 'Krish-Nagar Foods', '07SIAQX6015B1Z0', 'SIAQX6015B', 'REG-SIAQX6015B', 30, 75000.00, '72, Rohini Heights, Yeshwanthpura', 'Near Market Road 50', 'New Delhi', 'Delhi', '141098', 'India', 'Krish-Nagar Foods', 'ICICI Bank', 'eyJpdiI6IlpWTjNDaUxPU3FLeUh2a0lna3hoUUE9PSIsInZhbHVlIjoibVQwQzN1NVF6Ni9KQktjb0tGR1NtUT09IiwibWFjIjoiZjUwMTNkNTgxNDU3ZDI3YjgyYzlhZjgyYmY3Y2RjMmU3NDMzMmFhNTQzYTM3YzE5YzdiMjkzODBhNTJlNTIxYSIsInRhZyI6IiJ9', 'ICIC0127029', 'New Delhi Main Branch', 'payments3@upi', 'Pariatur qui unde ut eaque.', NULL, '2026-10-22 06:05:12', '2026-10-22 06:05:12', NULL),
(4, 2, 'DEMO-VND-0004', 'Dani LLC Suppliers', 'Daanish Lal Arya', '+919806275426', '+918055294005', 'csamuel@example.com', 'Poultry & Meat', 'active', 'Dani LLC Suppliers', '33THEPR7621G1Z1', 'THEPR7621G', 'REG-THEPR7621G', 45, 87500.00, '28, Suresh Heights, Rita Nagar', 'Near Market Road 58', 'Chennai', 'Tamil Nadu', '617408', 'India', 'Dani LLC Suppliers', 'Axis Bank', 'eyJpdiI6ImRlWHRBb3MyK28xanFIWVBDVkRjMHc9PSIsInZhbHVlIjoiZ0ZxSnlVbWxsMDNDNm1wbWUzcVppQT09IiwibWFjIjoiZDE2MWQ5OTAxZWQ2MjlkZTYyMWYzZWMyZjBiYjJkNGY0MzZjMmQ2ZTVhMGVlMGMyYTY0MjE3MGYyMTllZGVjYiIsInRhZyI6IiJ9', 'UTIB0301365', 'Chennai Main Branch', 'payments4@upi', 'Perspiciatis ut vitae magnam cum ut rerum.', NULL, '2026-10-22 06:05:12', '2026-10-22 06:05:12', NULL),
(5, 2, 'DEMO-VND-0005', 'Lad Inc Foods', 'Padmini Mustafa Deo', '+919648012021', '+918312964174', 'tripathi.smriti@example.org', 'Spices', 'active', 'Lad Inc Foods', '36ECUSI1329A1Z9', 'ECUSI1329A', 'REG-ECUSI1329A', 60, 100000.00, '55, Usha Heights, YadunandanPur', 'Near Market Road 24', 'Hyderabad', 'Telangana', '546717', 'India', 'Lad Inc Foods', 'Punjab National Bank', 'eyJpdiI6InhzdGxjMjVRL1ZaYWdMa2t5elZ0bmc9PSIsInZhbHVlIjoic1RsVlp0VDZ3S1BrOGFEek9ndFhZUT09IiwibWFjIjoiNWM1ZmNhZDg5NDE2YWFmZmM3M2VkZWM3MTQ2NjRiNjI3ODgxYjU4ODNiNzVlMmFhM2E4YzAwYTU2M2ZiOTVkNyIsInRhZyI6IiJ9', 'PUNB0533257', 'Hyderabad Main Branch', 'payments5@upi', 'Voluptatem enim temporibus quia ducimus tempora totam.', NULL, '2026-10-22 06:05:12', '2026-10-22 06:05:12', NULL),
(6, 2, 'DEMO-VND-0006', 'Maraj LLC Suppliers', 'Balaji Nazir Kaur', '+919906721463', '+918108540738', 'qabeel.ramroop@example.org', 'Cooking Oil', 'active', 'Maraj LLC Suppliers', '09FSUGX0119Z1Z8', 'FSUGX0119Z', 'REG-FSUGX0119Z', 7, 112500.00, '89, Dinesh Heights, Mohan Chowk', 'Near Market Road 62', 'Lucknow', 'Uttar Pradesh', '214731', 'India', 'Maraj LLC Suppliers', 'State Bank of India', 'eyJpdiI6InIvaWtEak4xanQ5ZjkwOStzZUJzM1E9PSIsInZhbHVlIjoiMWdKNmpPVFEwbVBoeCsxTEp5RW10QT09IiwibWFjIjoiMTZjYjU2MDYxOGJlNTliMzA5ZWFlMTE2ZWM0NDY0NmNlODEyMDYzNTA4N2IxMmQ3Y2RjOWZjNjY5Yzc2NTA2ZSIsInRhZyI6IiJ9', 'SBIN0384164', 'Lucknow Main Branch', 'payments6@upi', 'Veritatis quidem sit numquam aut et hic.', NULL, '2026-10-22 06:05:12', '2026-10-22 06:05:12', NULL),
(7, 2, 'DEMO-VND-0007', 'Sehgal, Deshpande and Bajwa Distributors', 'Diya Mohanty', '+919137244086', '+918557701595', 'charlie77@example.org', 'Bakery', 'active', 'Sehgal, Deshpande and Bajwa Distributors', '24MCLDK1356M1Z2', 'MCLDK1356M', 'REG-MCLDK1356M', 15, 125000.00, '64, Kharadi,', 'Near Market Road 99', 'Ahmedabad', 'Gujarat', '366880', 'India', 'Sehgal, Deshpande and Bajwa Distributors', 'HDFC Bank', 'eyJpdiI6IjB4VW9jZ2xJb3BPUmliRUdFQXVhQ1E9PSIsInZhbHVlIjoianJJQ3VhTG9oZ1ZOdG1NcEl6di9HUT09IiwibWFjIjoiNDIzYjY2OTQ0M2M5NTg0ZjM5MGZhOTgyYzIwMjFkOTYxYmY3YWE3Zjc3NTQ0ODk3YTQwNGVhNjliODdjOTkxMiIsInRhZyI6IiJ9', 'HDFC0527862', 'Ahmedabad Main Branch', 'payments7@upi', 'Nam unde rem placeat.', NULL, '2026-10-22 06:05:12', '2026-10-22 06:05:12', NULL),
(8, 2, 'DEMO-VND-0008', 'Tella-Dial Suppliers', 'Farah Krishnan', '+919564115727', '+918390127317', 'yasmin10@example.net', 'Beverages', 'active', 'Tella-Dial Suppliers', '06UTNJJ7061S1Z3', 'UTNJJ7061S', 'REG-UTNJJ7061S', 30, 137500.00, '45, Neha Nagar,', 'Near Market Road 78', 'Gurugram', 'Haryana', '171981', 'India', 'Tella-Dial Suppliers', 'ICICI Bank', 'eyJpdiI6Im1lWjVoRXJIVnFxTEhOTkNtQVErRHc9PSIsInZhbHVlIjoiTkx2Mk9WbGpJdlFDTjhobm5ZcTIwdz09IiwibWFjIjoiMzViMjY0YWEzM2Y2ZTc3NmFhOGYxYmFjOThmOTcyNDI4YjM5NDQyMDBhMWY3ZjkxYTNhODIyZmJmZjkxZmM0YiIsInRhZyI6IiJ9', 'ICIC0188001', 'Gurugram Main Branch', 'payments8@upi', 'Illo quia error ut quis voluptatum.', NULL, '2026-10-22 06:05:12', '2026-10-22 06:05:12', NULL),
(9, 2, 'DEMO-VND-0009', 'Subramaniam-Masih Distributors', 'Wafa Rao Mistry', '+919698931875', '+918926176436', 'vsrinivasan@example.org', 'Packaging', 'inactive', 'Subramaniam-Masih Distributors', NULL, 'LESPU7699W', NULL, 45, 150000.00, '48, Leela Nagar,', 'Near Market Road 99', 'Kochi', 'Kerala', '627212', 'India', 'Subramaniam-Masih Distributors', 'Axis Bank', 'eyJpdiI6Ims4YWNFSFdFK2dsVWVUc3U5UkVkSFE9PSIsInZhbHVlIjoiZmEyY2JZZmhYdHZFbzUrdGtieFhKZz09IiwibWFjIjoiOGJmY2RmNjcyYWI4ZTFjOWE4MDIxNzY3OTBiOGViMjFkMTRjNWMxM2FjZGIwMTIxNTFmODM4MzM5NmM0YTg1MiIsInRhZyI6IiJ9', 'UTIB0431696', 'Kochi Main Branch', 'payments9@upi', 'Ut nisi laboriosam eum non et facilis.', NULL, '2026-10-22 06:05:12', '2026-10-22 06:05:12', NULL),
(10, 2, 'DEMO-VND-0010', 'Banik-Master Distributors', 'Ishat Samuel', '+919413574182', '+918510970975', 'radheshyam56@example.net', 'Cleaning Supplies', 'inactive', 'Banik-Master Distributors', NULL, 'XZPZR5504Q', NULL, 60, 162500.00, '30, Chinchwad,', 'Near Market Road 76', 'Kolkata', 'West Bengal', '722003', 'India', 'Banik-Master Distributors', 'Punjab National Bank', 'eyJpdiI6IjBJLzQ2YWtJRTNBSG9zM0NNVjRxYWc9PSIsInZhbHVlIjoiVHp0Sk1SV1BsOXU2QnNkNXozYjZsQT09IiwibWFjIjoiYmIyN2ZmY2JhYmVlYzQzODg5YTE3ZDA4YjA1YTNjMzQ4YjMxYWFiZDVkMzU0NTA3YzhlOTk0NDEzMWRhOGNiMyIsInRhZyI6IiJ9', 'PUNB0026740', 'Kolkata Main Branch', 'payments10@upi', 'Exercitationem qui excepturi ipsum.', NULL, '2026-10-22 06:05:12', '2026-10-22 06:05:12', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `vendor_bills`
--

CREATE TABLE `vendor_bills` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `restaurant_id` bigint(20) UNSIGNED NOT NULL,
  `vendor_id` bigint(20) UNSIGNED NOT NULL,
  `purchase_order_id` bigint(20) UNSIGNED DEFAULT NULL,
  `goods_receipt_id` bigint(20) UNSIGNED DEFAULT NULL,
  `bill_number` varchar(24) DEFAULT NULL,
  `vendor_invoice_number` varchar(100) DEFAULT NULL,
  `invoice_date` date NOT NULL,
  `due_date` date DEFAULT NULL,
  `taxable_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `tax_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `total_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `status` varchar(24) NOT NULL DEFAULT 'draft',
  `attachment_path` varchar(255) DEFAULT NULL,
  `created_by` bigint(20) UNSIGNED DEFAULT NULL,
  `posted_by` bigint(20) UNSIGNED DEFAULT NULL,
  `posted_at` timestamp NULL DEFAULT NULL,
  `cancelled_at` timestamp NULL DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `vendor_bill_items`
--

CREATE TABLE `vendor_bill_items` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `restaurant_id` bigint(20) UNSIGNED NOT NULL,
  `vendor_bill_id` bigint(20) UNSIGNED NOT NULL,
  `item_name` varchar(180) NOT NULL,
  `quantity` decimal(12,3) NOT NULL,
  `unit` varchar(32) NOT NULL,
  `unit_price` decimal(12,2) NOT NULL,
  `discount_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `tax_rate` decimal(5,2) NOT NULL DEFAULT 0.00,
  `tax_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `line_total` decimal(12,2) NOT NULL DEFAULT 0.00,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `vendor_financial_adjustments`
--

CREATE TABLE `vendor_financial_adjustments` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `restaurant_id` bigint(20) UNSIGNED NOT NULL,
  `vendor_id` bigint(20) UNSIGNED NOT NULL,
  `adjustment_reference` varchar(32) NOT NULL,
  `entry_type` varchar(24) NOT NULL,
  `amount` decimal(12,2) NOT NULL,
  `entry_date` date NOT NULL,
  `description` varchar(255) NOT NULL,
  `created_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `vendor_goods_receipts`
--

CREATE TABLE `vendor_goods_receipts` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `restaurant_id` bigint(20) UNSIGNED NOT NULL,
  `purchase_order_id` bigint(20) UNSIGNED NOT NULL,
  `vendor_id` bigint(20) UNSIGNED NOT NULL,
  `grn_number` varchar(24) DEFAULT NULL,
  `idempotency_key` varchar(64) DEFAULT NULL,
  `received_date` date NOT NULL,
  `received_by` bigint(20) UNSIGNED DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `vendor_goods_receipts`
--

INSERT INTO `vendor_goods_receipts` (`id`, `restaurant_id`, `purchase_order_id`, `vendor_id`, `grn_number`, `idempotency_key`, `received_date`, `received_by`, `notes`, `created_at`, `updated_at`) VALUES
(1, 2, 1, 1, 'DEMO-GRN-0001', 'vendor-demo-grn-0001', '2026-09-26', 2, 'Demo delivery received against DEMO-PO-0001.', '2026-10-22 06:05:12', '2026-10-22 06:05:12'),
(2, 2, 3, 3, 'DEMO-GRN-0002', 'vendor-demo-grn-0002', '2026-09-28', 2, 'Demo delivery received against DEMO-PO-0003.', '2026-10-22 06:05:12', '2026-10-22 06:05:12'),
(3, 2, 4, 4, 'DEMO-GRN-0003', 'vendor-demo-grn-0003', '2026-09-29', 2, 'Demo delivery received against DEMO-PO-0004.', '2026-10-22 06:05:12', '2026-10-22 06:05:12'),
(4, 2, 5, 5, 'DEMO-GRN-0004', 'vendor-demo-grn-0004', '2026-09-30', 2, 'Demo delivery received against DEMO-PO-0005.', '2026-10-22 06:05:12', '2026-10-22 06:05:12'),
(5, 2, 6, 6, 'DEMO-GRN-0005', 'vendor-demo-grn-0005', '2026-10-01', 2, 'Demo delivery received against DEMO-PO-0006.', '2026-10-22 06:05:12', '2026-10-22 06:05:12'),
(6, 2, 7, 7, 'DEMO-GRN-0006', 'vendor-demo-grn-0006', '2026-10-02', 2, 'Demo delivery received against DEMO-PO-0007.', '2026-10-22 06:05:12', '2026-10-22 06:05:12'),
(7, 2, 8, 8, 'DEMO-GRN-0007', 'vendor-demo-grn-0007', '2026-10-03', 2, 'Demo delivery received against DEMO-PO-0008.', '2026-10-22 06:05:12', '2026-10-22 06:05:12'),
(8, 2, 9, 1, 'DEMO-GRN-0008', 'vendor-demo-grn-0008', '2026-10-04', 2, 'Demo delivery received against DEMO-PO-0009.', '2026-10-22 06:05:12', '2026-10-22 06:05:12');

-- --------------------------------------------------------

--
-- Table structure for table `vendor_goods_receipt_items`
--

CREATE TABLE `vendor_goods_receipt_items` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `restaurant_id` bigint(20) UNSIGNED NOT NULL,
  `goods_receipt_id` bigint(20) UNSIGNED NOT NULL,
  `purchase_order_item_id` bigint(20) UNSIGNED NOT NULL,
  `item_name` varchar(180) NOT NULL,
  `unit` varchar(32) NOT NULL,
  `ordered_quantity` decimal(12,3) NOT NULL,
  `previously_received_quantity` decimal(12,3) NOT NULL DEFAULT 0.000,
  `received_quantity` decimal(12,3) NOT NULL,
  `rejected_quantity` decimal(12,3) NOT NULL DEFAULT 0.000,
  `accepted_quantity` decimal(12,3) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `vendor_goods_receipt_items`
--

INSERT INTO `vendor_goods_receipt_items` (`id`, `restaurant_id`, `goods_receipt_id`, `purchase_order_item_id`, `item_name`, `unit`, `ordered_quantity`, `previously_received_quantity`, `received_quantity`, `rejected_quantity`, `accepted_quantity`, `created_at`, `updated_at`) VALUES
(1, 2, 1, 1, 'Tomatoes', 'kg', 40.000, 0.000, 40.000, 0.000, 40.000, '2026-10-22 06:05:12', '2026-10-22 06:05:12'),
(2, 2, 1, 2, 'Onions', 'kg', 30.000, 0.000, 30.000, 0.000, 30.000, '2026-10-22 06:05:12', '2026-10-22 06:05:12'),
(3, 2, 1, 3, 'Potatoes', 'kg', 25.000, 0.000, 25.000, 0.000, 25.000, '2026-10-22 06:05:12', '2026-10-22 06:05:12'),
(4, 2, 2, 7, 'Full Cream Milk', 'litre', 40.000, 0.000, 40.000, 0.000, 40.000, '2026-10-22 06:05:12', '2026-10-22 06:05:12'),
(5, 2, 2, 8, 'Paneer', 'kg', 12.000, 0.000, 12.000, 0.000, 12.000, '2026-10-22 06:05:12', '2026-10-22 06:05:12'),
(6, 2, 2, 9, 'Butter', 'kg', 8.000, 0.000, 8.000, 0.000, 8.000, '2026-10-22 06:05:12', '2026-10-22 06:05:12'),
(7, 2, 3, 10, 'Chicken', 'kg', 35.000, 0.000, 17.500, 0.000, 17.500, '2026-10-22 06:05:12', '2026-10-22 06:05:12'),
(8, 2, 3, 11, 'Eggs', 'dozen', 20.000, 0.000, 10.000, 0.000, 10.000, '2026-10-22 06:05:12', '2026-10-22 06:05:12'),
(9, 2, 3, 12, 'Mutton', 'kg', 10.000, 0.000, 5.000, 0.000, 5.000, '2026-10-22 06:05:12', '2026-10-22 06:05:12'),
(10, 2, 4, 13, 'Turmeric Powder', 'kg', 5.000, 0.000, 5.000, 0.000, 5.000, '2026-10-22 06:05:12', '2026-10-22 06:05:12'),
(11, 2, 4, 14, 'Red Chilli Powder', 'kg', 5.000, 0.000, 5.000, 0.000, 5.000, '2026-10-22 06:05:12', '2026-10-22 06:05:12'),
(12, 2, 4, 15, 'Cumin Seeds', 'kg', 3.000, 0.000, 3.000, 0.000, 3.000, '2026-10-22 06:05:12', '2026-10-22 06:05:12'),
(13, 2, 5, 16, 'Sunflower Oil', 'litre', 30.000, 0.000, 15.000, 0.000, 15.000, '2026-10-22 06:05:12', '2026-10-22 06:05:12'),
(14, 2, 5, 17, 'Groundnut Oil', 'litre', 15.000, 0.000, 7.500, 0.000, 7.500, '2026-10-22 06:05:12', '2026-10-22 06:05:12'),
(15, 2, 5, 18, 'Ghee', 'kg', 8.000, 0.000, 4.000, 0.000, 4.000, '2026-10-22 06:05:12', '2026-10-22 06:05:12'),
(16, 2, 6, 19, 'Burger Buns', 'piece', 120.000, 0.000, 120.000, 0.000, 120.000, '2026-10-22 06:05:12', '2026-10-22 06:05:12'),
(17, 2, 6, 20, 'Brown Bread', 'loaf', 30.000, 0.000, 30.000, 0.000, 30.000, '2026-10-22 06:05:12', '2026-10-22 06:05:12'),
(18, 2, 6, 21, 'Pizza Base', 'piece', 50.000, 0.000, 50.000, 0.000, 50.000, '2026-10-22 06:05:12', '2026-10-22 06:05:12'),
(19, 2, 7, 22, 'Mineral Water', 'bottle', 100.000, 0.000, 50.000, 0.000, 50.000, '2026-10-22 06:05:12', '2026-10-22 06:05:12'),
(20, 2, 7, 23, 'Mango Pulp', 'litre', 20.000, 0.000, 10.000, 0.000, 10.000, '2026-10-22 06:05:12', '2026-10-22 06:05:12'),
(21, 2, 7, 24, 'Tea Leaves', 'kg', 5.000, 0.000, 2.500, 0.000, 2.500, '2026-10-22 06:05:12', '2026-10-22 06:05:12'),
(22, 2, 8, 25, 'Tomatoes', 'kg', 40.000, 0.000, 40.000, 0.000, 40.000, '2026-10-22 06:05:12', '2026-10-22 06:05:12'),
(23, 2, 8, 26, 'Onions', 'kg', 30.000, 0.000, 30.000, 0.000, 30.000, '2026-10-22 06:05:12', '2026-10-22 06:05:12'),
(24, 2, 8, 27, 'Potatoes', 'kg', 25.000, 0.000, 25.000, 0.000, 25.000, '2026-10-22 06:05:12', '2026-10-22 06:05:12');

-- --------------------------------------------------------

--
-- Table structure for table `vendor_payments`
--

CREATE TABLE `vendor_payments` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `restaurant_id` bigint(20) UNSIGNED NOT NULL,
  `vendor_id` bigint(20) UNSIGNED NOT NULL,
  `payment_reference` varchar(32) DEFAULT NULL,
  `payment_type` varchar(16) NOT NULL DEFAULT 'payment',
  `reverses_payment_id` bigint(20) UNSIGNED DEFAULT NULL,
  `payment_date` date NOT NULL,
  `amount` decimal(12,2) NOT NULL,
  `payment_method` varchar(24) NOT NULL,
  `transaction_reference` varchar(120) DEFAULT NULL,
  `proof_path` varchar(255) DEFAULT NULL,
  `idempotency_key` varchar(64) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `recorded_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `vendor_payment_allocations`
--

CREATE TABLE `vendor_payment_allocations` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `restaurant_id` bigint(20) UNSIGNED NOT NULL,
  `vendor_payment_id` bigint(20) UNSIGNED NOT NULL,
  `vendor_bill_id` bigint(20) UNSIGNED NOT NULL,
  `amount` decimal(12,2) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `vendor_purchase_orders`
--

CREATE TABLE `vendor_purchase_orders` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `restaurant_id` bigint(20) UNSIGNED NOT NULL,
  `vendor_id` bigint(20) UNSIGNED NOT NULL,
  `po_number` varchar(24) DEFAULT NULL,
  `order_date` date NOT NULL,
  `expected_delivery_date` date DEFAULT NULL,
  `status` varchar(24) NOT NULL DEFAULT 'draft',
  `subtotal` decimal(12,2) NOT NULL DEFAULT 0.00,
  `discount_total` decimal(12,2) NOT NULL DEFAULT 0.00,
  `tax_total` decimal(12,2) NOT NULL DEFAULT 0.00,
  `grand_total` decimal(12,2) NOT NULL DEFAULT 0.00,
  `notes` text DEFAULT NULL,
  `created_by` bigint(20) UNSIGNED DEFAULT NULL,
  `confirmed_at` timestamp NULL DEFAULT NULL,
  `cancelled_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `vendor_purchase_orders`
--

INSERT INTO `vendor_purchase_orders` (`id`, `restaurant_id`, `vendor_id`, `po_number`, `order_date`, `expected_delivery_date`, `status`, `subtotal`, `discount_total`, `tax_total`, `grand_total`, `notes`, `created_by`, `confirmed_at`, `cancelled_at`, `created_at`, `updated_at`) VALUES
(1, 2, 1, 'DEMO-PO-0001', '2026-09-22', '2026-09-29', 'received', 2770.00, 0.00, 138.50, 2908.50, 'Demo purchase order for vendor module review.', 2, '2026-09-21 18:30:00', NULL, '2026-10-22 06:05:12', '2026-10-22 06:05:12'),
(2, 2, 2, 'DEMO-PO-0002', '2026-09-23', '2026-09-30', 'draft', 8210.00, 0.00, 410.50, 8620.50, 'Demo purchase order for vendor module review.', 2, NULL, NULL, '2026-10-22 06:05:12', '2026-10-22 06:05:12'),
(3, 2, 3, 'DEMO-PO-0003', '2026-09-24', '2026-10-01', 'received', 10400.00, 0.00, 520.00, 10920.00, 'Demo purchase order for vendor module review.', 2, '2026-09-23 18:30:00', NULL, '2026-10-22 06:05:12', '2026-10-22 06:05:12'),
(4, 2, 4, 'DEMO-PO-0004', '2026-09-25', '2026-10-02', 'partially_received', 17735.00, 0.00, 886.75, 18621.75, 'Demo purchase order for vendor module review.', 2, '2026-09-24 18:30:00', NULL, '2026-10-22 06:05:12', '2026-10-22 06:05:12'),
(5, 2, 5, 'DEMO-PO-0005', '2026-09-26', '2026-10-03', 'received', 3910.00, 0.00, 195.50, 4105.50, 'Demo purchase order for vendor module review.', 2, '2026-09-25 18:30:00', NULL, '2026-10-22 06:05:12', '2026-10-22 06:05:12'),
(6, 2, 6, 'DEMO-PO-0006', '2026-09-27', '2026-10-04', 'partially_received', 11860.00, 0.00, 593.00, 12453.00, 'Demo purchase order for vendor module review.', 2, '2026-09-26 18:30:00', NULL, '2026-10-22 06:05:12', '2026-10-22 06:05:12'),
(7, 2, 7, 'DEMO-PO-0007', '2026-09-28', '2026-10-05', 'received', 3500.00, 0.00, 175.00, 3675.00, 'Demo purchase order for vendor module review.', 2, '2026-09-27 18:30:00', NULL, '2026-10-22 06:05:12', '2026-10-22 06:05:12'),
(8, 2, 8, 'DEMO-PO-0008', '2026-09-29', '2026-10-06', 'partially_received', 5450.00, 0.00, 272.50, 5722.50, 'Demo purchase order for vendor module review.', 2, '2026-09-28 18:30:00', NULL, '2026-10-22 06:05:12', '2026-10-22 06:05:12'),
(9, 2, 1, 'DEMO-PO-0009', '2026-09-30', '2026-10-07', 'received', 2770.00, 0.00, 138.50, 2908.50, 'Demo purchase order for vendor module review.', 2, '2026-09-29 18:30:00', NULL, '2026-10-22 06:05:12', '2026-10-22 06:05:12'),
(10, 2, 2, 'DEMO-PO-0010', '2026-10-01', '2026-10-08', 'confirmed', 8210.00, 0.00, 410.50, 8620.50, 'Demo purchase order for vendor module review.', 2, '2026-09-30 18:30:00', NULL, '2026-10-22 06:05:12', '2026-10-22 06:05:12'),
(11, 2, 3, 'DEMO-PO-0011', '2026-10-02', '2026-10-09', 'cancelled', 10400.00, 0.00, 520.00, 10920.00, 'Demo purchase order for vendor module review.', 2, NULL, '2026-10-02 18:30:00', '2026-10-22 06:05:12', '2026-10-22 06:05:12'),
(12, 2, 4, 'DEMO-PO-0012', '2026-10-03', '2026-10-10', 'draft', 17735.00, 0.00, 886.75, 18621.75, 'Demo purchase order for vendor module review.', 2, NULL, NULL, '2026-10-22 06:05:12', '2026-10-22 06:05:12'),
(13, 2, 5, 'DEMO-PO-0013', '2026-10-04', '2026-10-11', 'cancelled', 3910.00, 0.00, 195.50, 4105.50, 'Demo purchase order for vendor module review.', 2, NULL, '2026-10-04 18:30:00', '2026-10-22 06:05:12', '2026-10-22 06:05:12'),
(14, 2, 6, 'DEMO-PO-0014', '2026-10-05', '2026-10-12', 'confirmed', 11860.00, 0.00, 593.00, 12453.00, 'Demo purchase order for vendor module review.', 2, '2026-10-04 18:30:00', NULL, '2026-10-22 06:05:12', '2026-10-22 06:05:12'),
(15, 2, 7, 'DEMO-PO-0015', '2026-10-06', '2026-10-13', 'cancelled', 3500.00, 0.00, 175.00, 3675.00, 'Demo purchase order for vendor module review.', 2, NULL, '2026-10-06 18:30:00', '2026-10-22 06:05:12', '2026-10-22 06:05:12');

-- --------------------------------------------------------

--
-- Table structure for table `vendor_purchase_order_items`
--

CREATE TABLE `vendor_purchase_order_items` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `restaurant_id` bigint(20) UNSIGNED NOT NULL,
  `purchase_order_id` bigint(20) UNSIGNED NOT NULL,
  `item_name` varchar(180) NOT NULL,
  `quantity` decimal(12,3) NOT NULL,
  `unit` varchar(32) NOT NULL,
  `unit_price` decimal(12,2) NOT NULL,
  `discount_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `tax_rate` decimal(5,2) NOT NULL DEFAULT 0.00,
  `tax_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `line_total` decimal(12,2) NOT NULL DEFAULT 0.00,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `vendor_purchase_order_items`
--

INSERT INTO `vendor_purchase_order_items` (`id`, `restaurant_id`, `purchase_order_id`, `item_name`, `quantity`, `unit`, `unit_price`, `discount_amount`, `tax_rate`, `tax_amount`, `line_total`, `created_at`, `updated_at`) VALUES
(1, 2, 1, 'Tomatoes', 40.000, 'kg', 32.00, 0.00, 5.00, 64.00, 1344.00, '2026-10-22 06:05:12', '2026-10-22 06:05:12'),
(2, 2, 1, 'Onions', 30.000, 'kg', 28.00, 0.00, 5.00, 42.00, 882.00, '2026-10-22 06:05:12', '2026-10-22 06:05:12'),
(3, 2, 1, 'Potatoes', 25.000, 'kg', 26.00, 0.00, 5.00, 32.50, 682.50, '2026-10-22 06:05:12', '2026-10-22 06:05:12'),
(4, 2, 2, 'Basmati Rice', 50.000, 'kg', 92.00, 0.00, 5.00, 230.00, 4830.00, '2026-10-22 06:05:12', '2026-10-22 06:05:12'),
(5, 2, 2, 'Toor Dal', 20.000, 'kg', 128.00, 0.00, 5.00, 128.00, 2688.00, '2026-10-22 06:05:12', '2026-10-22 06:05:12'),
(6, 2, 2, 'Wheat Flour', 25.000, 'kg', 42.00, 0.00, 5.00, 52.50, 1102.50, '2026-10-22 06:05:12', '2026-10-22 06:05:12'),
(7, 2, 3, 'Full Cream Milk', 40.000, 'litre', 62.00, 0.00, 5.00, 124.00, 2604.00, '2026-10-22 06:05:12', '2026-10-22 06:05:12'),
(8, 2, 3, 'Paneer', 12.000, 'kg', 340.00, 0.00, 5.00, 204.00, 4284.00, '2026-10-22 06:05:12', '2026-10-22 06:05:12'),
(9, 2, 3, 'Butter', 8.000, 'kg', 480.00, 0.00, 5.00, 192.00, 4032.00, '2026-10-22 06:05:12', '2026-10-22 06:05:12'),
(10, 2, 4, 'Chicken', 35.000, 'kg', 245.00, 0.00, 5.00, 428.75, 9003.75, '2026-10-22 06:05:12', '2026-10-22 06:05:12'),
(11, 2, 4, 'Eggs', 20.000, 'dozen', 78.00, 0.00, 5.00, 78.00, 1638.00, '2026-10-22 06:05:12', '2026-10-22 06:05:12'),
(12, 2, 4, 'Mutton', 10.000, 'kg', 760.00, 0.00, 5.00, 380.00, 7980.00, '2026-10-22 06:05:12', '2026-10-22 06:05:12'),
(13, 2, 5, 'Turmeric Powder', 5.000, 'kg', 220.00, 0.00, 5.00, 55.00, 1155.00, '2026-10-22 06:05:12', '2026-10-22 06:05:12'),
(14, 2, 5, 'Red Chilli Powder', 5.000, 'kg', 310.00, 0.00, 5.00, 77.50, 1627.50, '2026-10-22 06:05:12', '2026-10-22 06:05:12'),
(15, 2, 5, 'Cumin Seeds', 3.000, 'kg', 420.00, 0.00, 5.00, 63.00, 1323.00, '2026-10-22 06:05:12', '2026-10-22 06:05:12'),
(16, 2, 6, 'Sunflower Oil', 30.000, 'litre', 148.00, 0.00, 5.00, 222.00, 4662.00, '2026-10-22 06:05:12', '2026-10-22 06:05:12'),
(17, 2, 6, 'Groundnut Oil', 15.000, 'litre', 196.00, 0.00, 5.00, 147.00, 3087.00, '2026-10-22 06:05:12', '2026-10-22 06:05:12'),
(18, 2, 6, 'Ghee', 8.000, 'kg', 560.00, 0.00, 5.00, 224.00, 4704.00, '2026-10-22 06:05:12', '2026-10-22 06:05:12'),
(19, 2, 7, 'Burger Buns', 120.000, 'piece', 8.00, 0.00, 5.00, 48.00, 1008.00, '2026-10-22 06:05:12', '2026-10-22 06:05:12'),
(20, 2, 7, 'Brown Bread', 30.000, 'loaf', 48.00, 0.00, 5.00, 72.00, 1512.00, '2026-10-22 06:05:12', '2026-10-22 06:05:12'),
(21, 2, 7, 'Pizza Base', 50.000, 'piece', 22.00, 0.00, 5.00, 55.00, 1155.00, '2026-10-22 06:05:12', '2026-10-22 06:05:12'),
(22, 2, 8, 'Mineral Water', 100.000, 'bottle', 12.00, 0.00, 5.00, 60.00, 1260.00, '2026-10-22 06:05:12', '2026-10-22 06:05:12'),
(23, 2, 8, 'Mango Pulp', 20.000, 'litre', 115.00, 0.00, 5.00, 115.00, 2415.00, '2026-10-22 06:05:12', '2026-10-22 06:05:12'),
(24, 2, 8, 'Tea Leaves', 5.000, 'kg', 390.00, 0.00, 5.00, 97.50, 2047.50, '2026-10-22 06:05:12', '2026-10-22 06:05:12'),
(25, 2, 9, 'Tomatoes', 40.000, 'kg', 32.00, 0.00, 5.00, 64.00, 1344.00, '2026-10-22 06:05:12', '2026-10-22 06:05:12'),
(26, 2, 9, 'Onions', 30.000, 'kg', 28.00, 0.00, 5.00, 42.00, 882.00, '2026-10-22 06:05:12', '2026-10-22 06:05:12'),
(27, 2, 9, 'Potatoes', 25.000, 'kg', 26.00, 0.00, 5.00, 32.50, 682.50, '2026-10-22 06:05:12', '2026-10-22 06:05:12'),
(28, 2, 10, 'Basmati Rice', 50.000, 'kg', 92.00, 0.00, 5.00, 230.00, 4830.00, '2026-10-22 06:05:12', '2026-10-22 06:05:12'),
(29, 2, 10, 'Toor Dal', 20.000, 'kg', 128.00, 0.00, 5.00, 128.00, 2688.00, '2026-10-22 06:05:12', '2026-10-22 06:05:12'),
(30, 2, 10, 'Wheat Flour', 25.000, 'kg', 42.00, 0.00, 5.00, 52.50, 1102.50, '2026-10-22 06:05:12', '2026-10-22 06:05:12'),
(31, 2, 11, 'Full Cream Milk', 40.000, 'litre', 62.00, 0.00, 5.00, 124.00, 2604.00, '2026-10-22 06:05:12', '2026-10-22 06:05:12'),
(32, 2, 11, 'Paneer', 12.000, 'kg', 340.00, 0.00, 5.00, 204.00, 4284.00, '2026-10-22 06:05:12', '2026-10-22 06:05:12'),
(33, 2, 11, 'Butter', 8.000, 'kg', 480.00, 0.00, 5.00, 192.00, 4032.00, '2026-10-22 06:05:12', '2026-10-22 06:05:12'),
(34, 2, 12, 'Chicken', 35.000, 'kg', 245.00, 0.00, 5.00, 428.75, 9003.75, '2026-10-22 06:05:12', '2026-10-22 06:05:12'),
(35, 2, 12, 'Eggs', 20.000, 'dozen', 78.00, 0.00, 5.00, 78.00, 1638.00, '2026-10-22 06:05:12', '2026-10-22 06:05:12'),
(36, 2, 12, 'Mutton', 10.000, 'kg', 760.00, 0.00, 5.00, 380.00, 7980.00, '2026-10-22 06:05:12', '2026-10-22 06:05:12'),
(37, 2, 13, 'Turmeric Powder', 5.000, 'kg', 220.00, 0.00, 5.00, 55.00, 1155.00, '2026-10-22 06:05:12', '2026-10-22 06:05:12'),
(38, 2, 13, 'Red Chilli Powder', 5.000, 'kg', 310.00, 0.00, 5.00, 77.50, 1627.50, '2026-10-22 06:05:12', '2026-10-22 06:05:12'),
(39, 2, 13, 'Cumin Seeds', 3.000, 'kg', 420.00, 0.00, 5.00, 63.00, 1323.00, '2026-10-22 06:05:12', '2026-10-22 06:05:12'),
(40, 2, 14, 'Sunflower Oil', 30.000, 'litre', 148.00, 0.00, 5.00, 222.00, 4662.00, '2026-10-22 06:05:12', '2026-10-22 06:05:12'),
(41, 2, 14, 'Groundnut Oil', 15.000, 'litre', 196.00, 0.00, 5.00, 147.00, 3087.00, '2026-10-22 06:05:12', '2026-10-22 06:05:12'),
(42, 2, 14, 'Ghee', 8.000, 'kg', 560.00, 0.00, 5.00, 224.00, 4704.00, '2026-10-22 06:05:12', '2026-10-22 06:05:12'),
(43, 2, 15, 'Burger Buns', 120.000, 'piece', 8.00, 0.00, 5.00, 48.00, 1008.00, '2026-10-22 06:05:12', '2026-10-22 06:05:12'),
(44, 2, 15, 'Brown Bread', 30.000, 'loaf', 48.00, 0.00, 5.00, 72.00, 1512.00, '2026-10-22 06:05:12', '2026-10-22 06:05:12'),
(45, 2, 15, 'Pizza Base', 50.000, 'piece', 22.00, 0.00, 5.00, 55.00, 1155.00, '2026-10-22 06:05:12', '2026-10-22 06:05:12');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `cache`
--
ALTER TABLE `cache`
  ADD PRIMARY KEY (`key`);

--
-- Indexes for table `cache_locks`
--
ALTER TABLE `cache_locks`
  ADD PRIMARY KEY (`key`);

--
-- Indexes for table `failed_jobs`
--
ALTER TABLE `failed_jobs`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`);

--
-- Indexes for table `inventory_adjustments`
--
ALTER TABLE `inventory_adjustments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `inventory_adjustments_rest_idempotency_unique` (`restaurant_id`,`idempotency_key`),
  ADD UNIQUE KEY `inventory_adjustments_rest_number_unique` (`restaurant_id`,`adjustment_number`),
  ADD KEY `inventory_adjustments_inventory_item_id_foreign` (`inventory_item_id`),
  ADD KEY `inventory_adjustments_location_id_foreign` (`location_id`),
  ADD KEY `inventory_adjustments_movement_id_foreign` (`movement_id`),
  ADD KEY `inventory_adjustments_performed_by_foreign` (`performed_by`);

--
-- Indexes for table `inventory_categories`
--
ALTER TABLE `inventory_categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `inventory_categories_rest_name_unique` (`restaurant_id`,`name`),
  ADD KEY `inventory_categories_rest_status_name_idx` (`restaurant_id`,`status`,`name`);

--
-- Indexes for table `inventory_items`
--
ALTER TABLE `inventory_items`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `inventory_items_rest_code_unique` (`restaurant_id`,`item_code`),
  ADD UNIQUE KEY `inventory_items_rest_sku_unique` (`restaurant_id`,`sku`),
  ADD KEY `inventory_items_category_id_foreign` (`category_id`),
  ADD KEY `inventory_items_base_unit_id_foreign` (`base_unit_id`),
  ADD KEY `inventory_items_purchase_unit_id_foreign` (`purchase_unit_id`),
  ADD KEY `inventory_items_consumption_unit_id_foreign` (`consumption_unit_id`),
  ADD KEY `inventory_items_preferred_vendor_id_foreign` (`preferred_vendor_id`),
  ADD KEY `inventory_items_default_location_id_foreign` (`default_location_id`),
  ADD KEY `inventory_items_rest_category_status_idx` (`restaurant_id`,`category_id`,`status`);

--
-- Indexes for table `inventory_item_batches`
--
ALTER TABLE `inventory_item_batches`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `inventory_batch_scope_number_unique` (`restaurant_id`,`inventory_item_id`,`location_id`,`batch_number`),
  ADD KEY `inventory_item_batches_inventory_item_id_foreign` (`inventory_item_id`),
  ADD KEY `inventory_item_batches_location_id_foreign` (`location_id`),
  ADD KEY `inventory_item_batches_vendor_id_foreign` (`vendor_id`),
  ADD KEY `inventory_batches_expiry_qty_idx` (`restaurant_id`,`expires_at`,`available_quantity`);

--
-- Indexes for table `inventory_locations`
--
ALTER TABLE `inventory_locations`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `inventory_locations_rest_code_unique` (`restaurant_id`,`code`),
  ADD UNIQUE KEY `inventory_locations_rest_name_unique` (`restaurant_id`,`name`);

--
-- Indexes for table `inventory_movements`
--
ALTER TABLE `inventory_movements`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `inventory_movements_rest_idempotency_unique` (`restaurant_id`,`idempotency_key`),
  ADD UNIQUE KEY `inventory_movements_rest_number_unique` (`restaurant_id`,`movement_number`),
  ADD UNIQUE KEY `inventory_movements_reversal_once_unique` (`reversal_of_id`),
  ADD KEY `inventory_movements_inventory_item_id_foreign` (`inventory_item_id`),
  ADD KEY `inventory_movements_location_id_foreign` (`location_id`),
  ADD KEY `inventory_movements_batch_id_foreign` (`batch_id`),
  ADD KEY `inventory_movements_performed_by_foreign` (`performed_by`),
  ADD KEY `inventory_movements_rest_item_date_idx` (`restaurant_id`,`inventory_item_id`,`occurred_at`),
  ADD KEY `inventory_movements_rest_location_date_idx` (`restaurant_id`,`location_id`,`occurred_at`),
  ADD KEY `inventory_movements_rest_source_idx` (`restaurant_id`,`source_type`,`source_id`);

--
-- Indexes for table `inventory_settings`
--
ALTER TABLE `inventory_settings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `inventory_settings_restaurant_id_unique` (`restaurant_id`),
  ADD KEY `inventory_settings_default_location_id_foreign` (`default_location_id`);

--
-- Indexes for table `inventory_stock_balances`
--
ALTER TABLE `inventory_stock_balances`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `inventory_balance_scope_unique` (`restaurant_id`,`inventory_item_id`,`location_id`),
  ADD KEY `inventory_stock_balances_inventory_item_id_foreign` (`inventory_item_id`),
  ADD KEY `inventory_stock_balances_location_id_foreign` (`location_id`),
  ADD KEY `inventory_balance_location_qty_idx` (`restaurant_id`,`location_id`,`quantity`);

--
-- Indexes for table `inventory_stock_counts`
--
ALTER TABLE `inventory_stock_counts`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `inventory_counts_rest_idempotency_unique` (`restaurant_id`,`idempotency_key`),
  ADD UNIQUE KEY `inventory_counts_rest_number_unique` (`restaurant_id`,`count_number`),
  ADD KEY `inventory_stock_counts_location_id_foreign` (`location_id`),
  ADD KEY `inventory_stock_counts_created_by_foreign` (`created_by`),
  ADD KEY `inventory_stock_counts_posted_by_foreign` (`posted_by`);

--
-- Indexes for table `inventory_stock_count_items`
--
ALTER TABLE `inventory_stock_count_items`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `inventory_count_item_unique` (`stock_count_id`,`inventory_item_id`),
  ADD KEY `inventory_stock_count_items_restaurant_id_foreign` (`restaurant_id`),
  ADD KEY `inventory_stock_count_items_inventory_item_id_foreign` (`inventory_item_id`);

--
-- Indexes for table `inventory_stock_transfers`
--
ALTER TABLE `inventory_stock_transfers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `inventory_transfer_rest_idempotency_unique` (`restaurant_id`,`idempotency_key`),
  ADD UNIQUE KEY `inventory_transfer_rest_number_unique` (`restaurant_id`,`transfer_number`),
  ADD KEY `inventory_stock_transfers_inventory_item_id_foreign` (`inventory_item_id`),
  ADD KEY `inventory_stock_transfers_source_location_id_foreign` (`source_location_id`),
  ADD KEY `inventory_stock_transfers_destination_location_id_foreign` (`destination_location_id`),
  ADD KEY `inventory_stock_transfers_performed_by_foreign` (`performed_by`);

--
-- Indexes for table `inventory_units`
--
ALTER TABLE `inventory_units`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `inventory_units_rest_code_unique` (`restaurant_id`,`abbreviation`),
  ADD KEY `inventory_units_rest_dimension_idx` (`restaurant_id`,`dimension`);

--
-- Indexes for table `inventory_unit_conversions`
--
ALTER TABLE `inventory_unit_conversions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `inventory_conversion_pair_unique` (`restaurant_id`,`from_unit_id`,`to_unit_id`),
  ADD KEY `inventory_unit_conversions_from_unit_id_foreign` (`from_unit_id`),
  ADD KEY `inventory_unit_conversions_to_unit_id_foreign` (`to_unit_id`);

--
-- Indexes for table `inventory_vendor_item_mappings`
--
ALTER TABLE `inventory_vendor_item_mappings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `inventory_vendor_mapping_po_item_unique` (`restaurant_id`,`purchase_order_item_id`),
  ADD KEY `inventory_vendor_item_mappings_purchase_order_item_id_foreign` (`purchase_order_item_id`),
  ADD KEY `inventory_vendor_item_mappings_inventory_item_id_foreign` (`inventory_item_id`),
  ADD KEY `inventory_vendor_item_mappings_location_id_foreign` (`location_id`),
  ADD KEY `inventory_vendor_item_mappings_unit_id_foreign` (`unit_id`);

--
-- Indexes for table `inventory_wastage_records`
--
ALTER TABLE `inventory_wastage_records`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `inventory_wastage_rest_idempotency_unique` (`restaurant_id`,`idempotency_key`),
  ADD UNIQUE KEY `inventory_wastage_rest_number_unique` (`restaurant_id`,`wastage_number`),
  ADD KEY `inventory_wastage_records_inventory_item_id_foreign` (`inventory_item_id`),
  ADD KEY `inventory_wastage_records_location_id_foreign` (`location_id`),
  ADD KEY `inventory_wastage_records_batch_id_foreign` (`batch_id`),
  ADD KEY `inventory_wastage_records_movement_id_foreign` (`movement_id`),
  ADD KEY `inventory_wastage_records_recorded_by_foreign` (`recorded_by`);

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
-- Indexes for table `menu_recipes`
--
ALTER TABLE `menu_recipes`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `menu_recipes_rest_product_version_unique` (`restaurant_id`,`menu_item_id`,`version`),
  ADD KEY `menu_recipes_menu_item_id_foreign` (`menu_item_id`),
  ADD KEY `menu_recipes_rest_active_idx` (`restaurant_id`,`menu_item_id`,`is_active`);

--
-- Indexes for table `menu_recipe_ingredients`
--
ALTER TABLE `menu_recipe_ingredients`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `menu_recipe_ingredient_unique` (`menu_recipe_id`,`inventory_item_id`),
  ADD KEY `menu_recipe_ingredients_restaurant_id_foreign` (`restaurant_id`),
  ADD KEY `menu_recipe_ingredients_inventory_item_id_foreign` (`inventory_item_id`),
  ADD KEY `menu_recipe_ingredients_unit_id_foreign` (`unit_id`);

--
-- Indexes for table `migrations`
--
ALTER TABLE `migrations`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `password_reset_tokens`
--
ALTER TABLE `password_reset_tokens`
  ADD PRIMARY KEY (`email`);

--
-- Indexes for table `platform_announcements`
--
ALTER TABLE `platform_announcements`
  ADD PRIMARY KEY (`id`),
  ADD KEY `platform_announcements_created_by_foreign` (`created_by`),
  ADD KEY `platform_announcements_visibility_idx` (`status`,`published_at`,`expires_at`),
  ADD KEY `platform_announcements_status_index` (`status`);

--
-- Indexes for table `platform_announcement_restaurants`
--
ALTER TABLE `platform_announcement_restaurants`
  ADD PRIMARY KEY (`platform_announcement_id`,`restaurant_id`),
  ADD KEY `announcement_restaurants_restaurant_fk` (`restaurant_id`);

--
-- Indexes for table `platform_settings`
--
ALTER TABLE `platform_settings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `platform_settings_key_unique` (`key`),
  ADD KEY `platform_settings_group_key_idx` (`group`,`key`);

--
-- Indexes for table `restaurants`
--
ALTER TABLE `restaurants`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `restaurants_slug_unique` (`slug`),
  ADD KEY `restaurants_status_index` (`status`),
  ADD KEY `restaurants_approval_status_index` (`approval_status`);

--
-- Indexes for table `restaurant_announcement_reads`
--
ALTER TABLE `restaurant_announcement_reads`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `announcement_restaurant_read_unique` (`platform_announcement_id`,`restaurant_id`),
  ADD KEY `announcement_reads_restaurant_fk` (`restaurant_id`);

--
-- Indexes for table `restaurant_approval_history`
--
ALTER TABLE `restaurant_approval_history`
  ADD PRIMARY KEY (`id`),
  ADD KEY `restaurant_approval_history_actor_id_foreign` (`actor_id`),
  ADD KEY `restaurant_approval_history_idx` (`restaurant_id`,`created_at`);

--
-- Indexes for table `restaurant_audit_logs`
--
ALTER TABLE `restaurant_audit_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `restaurant_audit_logs_actor_id_foreign` (`actor_id`),
  ADD KEY `restaurant_audit_logs_target_type_target_id_index` (`target_type`,`target_id`),
  ADD KEY `restaurant_audit_logs_actor_type_actor_id_index` (`actor_type`,`actor_id`),
  ADD KEY `restaurant_audit_logs_restaurant_id_foreign` (`restaurant_id`),
  ADD KEY `restaurant_audit_created_at_idx` (`created_at`),
  ADD KEY `restaurant_audit_action_idx` (`action`);

--
-- Indexes for table `restaurant_floors`
--
ALTER TABLE `restaurant_floors`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `restaurant_floor_code_unique` (`restaurant_id`,`code`),
  ADD KEY `restaurant_floor_order_idx` (`restaurant_id`,`is_active`,`display_order`);

--
-- Indexes for table `restaurant_menu_categories`
--
ALTER TABLE `restaurant_menu_categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `restaurant_menu_categories_restaurant_id_slug_unique` (`restaurant_id`,`slug`),
  ADD KEY `restaurant_menu_categories_rest_active_sort_idx` (`restaurant_id`,`is_active`,`sort_order`);

--
-- Indexes for table `restaurant_menu_items`
--
ALTER TABLE `restaurant_menu_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `restaurant_menu_items_rest_active_avail_idx` (`restaurant_id`,`is_active`,`is_available`),
  ADD KEY `restaurant_menu_items_category_active_idx` (`category_id`,`is_active`);

--
-- Indexes for table `restaurant_pos_invoices`
--
ALTER TABLE `restaurant_pos_invoices`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `pos_invoices_rest_number_unique` (`restaurant_id`,`invoice_number`),
  ADD UNIQUE KEY `pos_invoices_order_unique` (`pos_order_id`);

--
-- Indexes for table `restaurant_pos_kots`
--
ALTER TABLE `restaurant_pos_kots`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `pos_kots_rest_number_unique` (`restaurant_id`,`kot_number`),
  ADD UNIQUE KEY `pos_kots_order_unique` (`pos_order_id`);

--
-- Indexes for table `restaurant_pos_orders`
--
ALTER TABLE `restaurant_pos_orders`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `pos_orders_rest_idempotency_unique` (`restaurant_id`,`idempotency_key`),
  ADD UNIQUE KEY `pos_orders_rest_number_unique` (`restaurant_id`,`order_number`),
  ADD KEY `restaurant_pos_orders_created_by_foreign` (`created_by`),
  ADD KEY `restaurant_pos_orders_updated_by_foreign` (`updated_by`),
  ADD KEY `pos_orders_rest_type_status_date_idx` (`restaurant_id`,`order_type`,`status`,`created_at`),
  ADD KEY `pos_orders_rest_payment_date_idx` (`restaurant_id`,`payment_status`,`created_at`),
  ADD KEY `restaurant_pos_orders_floor_id_foreign` (`floor_id`),
  ADD KEY `restaurant_pos_orders_section_id_foreign` (`section_id`),
  ADD KEY `restaurant_pos_orders_table_id_foreign` (`table_id`),
  ADD KEY `restaurant_pos_orders_original_table_id_foreign` (`original_table_id`),
  ADD KEY `pos_orders_restaurant_table_idx` (`restaurant_id`,`table_id`,`status`);

--
-- Indexes for table `restaurant_pos_order_items`
--
ALTER TABLE `restaurant_pos_order_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `restaurant_pos_order_items_pos_order_id_foreign` (`pos_order_id`),
  ADD KEY `restaurant_pos_order_items_menu_item_id_foreign` (`menu_item_id`),
  ADD KEY `restaurant_pos_order_items_menu_recipe_id_foreign` (`menu_recipe_id`),
  ADD KEY `pos_order_items_rest_order_idx` (`restaurant_id`,`pos_order_id`);

--
-- Indexes for table `restaurant_pos_order_item_ingredients`
--
ALTER TABLE `restaurant_pos_order_item_ingredients`
  ADD PRIMARY KEY (`id`),
  ADD KEY `restaurant_pos_order_item_ingredients_order_item_id_foreign` (`order_item_id`),
  ADD KEY `restaurant_pos_order_item_ingredients_inventory_item_id_foreign` (`inventory_item_id`),
  ADD KEY `restaurant_pos_order_item_ingredients_unit_id_foreign` (`unit_id`),
  ADD KEY `pos_order_ingredients_rest_order_idx` (`restaurant_id`,`order_item_id`);

--
-- Indexes for table `restaurant_pos_order_status_history`
--
ALTER TABLE `restaurant_pos_order_status_history`
  ADD PRIMARY KEY (`id`),
  ADD KEY `restaurant_pos_order_status_history_pos_order_id_foreign` (`pos_order_id`),
  ADD KEY `restaurant_pos_order_status_history_actor_id_foreign` (`actor_id`),
  ADD KEY `pos_order_status_history_order_idx` (`restaurant_id`,`pos_order_id`,`changed_at`);

--
-- Indexes for table `restaurant_pos_payments`
--
ALTER TABLE `restaurant_pos_payments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `pos_payments_rest_idempotency_unique` (`restaurant_id`,`idempotency_key`),
  ADD UNIQUE KEY `pos_payments_rest_reference_unique` (`restaurant_id`,`payment_reference`),
  ADD KEY `restaurant_pos_payments_pos_order_id_foreign` (`pos_order_id`),
  ADD KEY `restaurant_pos_payments_recorded_by_foreign` (`recorded_by`),
  ADD KEY `pos_payments_rest_date_idx` (`restaurant_id`,`recorded_at`),
  ADD KEY `pos_payments_rest_order_idx` (`restaurant_id`,`pos_order_id`);

--
-- Indexes for table `restaurant_pos_refunds`
--
ALTER TABLE `restaurant_pos_refunds`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `pos_refunds_rest_idempotency_unique` (`restaurant_id`,`idempotency_key`),
  ADD UNIQUE KEY `pos_refunds_rest_reference_unique` (`restaurant_id`,`refund_reference`),
  ADD KEY `restaurant_pos_refunds_pos_order_id_foreign` (`pos_order_id`),
  ADD KEY `restaurant_pos_refunds_payment_id_foreign` (`payment_id`),
  ADD KEY `restaurant_pos_refunds_recorded_by_foreign` (`recorded_by`),
  ADD KEY `pos_refunds_rest_order_idx` (`restaurant_id`,`pos_order_id`);

--
-- Indexes for table `restaurant_sections`
--
ALTER TABLE `restaurant_sections`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `restaurant_section_code_unique` (`restaurant_id`,`floor_id`,`code`),
  ADD KEY `restaurant_sections_floor_id_foreign` (`floor_id`),
  ADD KEY `restaurant_section_floor_idx` (`restaurant_id`,`floor_id`,`is_active`);

--
-- Indexes for table `restaurant_subscriptions`
--
ALTER TABLE `restaurant_subscriptions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `restaurant_subscriptions_subscription_plan_id_foreign` (`subscription_plan_id`),
  ADD KEY `restaurant_subscriptions_created_by_foreign` (`created_by`),
  ADD KEY `restaurant_subscriptions_renewal_of_id_foreign` (`renewal_of_id`),
  ADD KEY `restaurant_subscription_access_idx` (`restaurant_id`,`status`,`starts_at`,`expires_at`),
  ADD KEY `restaurant_subscriptions_status_index` (`status`);

--
-- Indexes for table `restaurant_subscription_events`
--
ALTER TABLE `restaurant_subscription_events`
  ADD PRIMARY KEY (`id`),
  ADD KEY `restaurant_subscription_events_subscription_plan_id_foreign` (`subscription_plan_id`),
  ADD KEY `restaurant_subscription_events_actor_id_foreign` (`actor_id`),
  ADD KEY `restaurant_subscription_events_history_idx` (`restaurant_id`,`created_at`),
  ADD KEY `subscription_events_history_idx` (`restaurant_subscription_id`,`created_at`);

--
-- Indexes for table `restaurant_support_ticket_notifications`
--
ALTER TABLE `restaurant_support_ticket_notifications`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `restaurant_support_notice_event_unique` (`user_id`,`event_key`),
  ADD KEY `restaurant_support_notice_ticket_fk` (`support_ticket_id`),
  ADD KEY `restaurant_support_notice_inbox_idx` (`user_id`,`read_at`,`created_at`);

--
-- Indexes for table `restaurant_tables`
--
ALTER TABLE `restaurant_tables`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `restaurant_table_number_unique` (`restaurant_id`,`table_number`),
  ADD KEY `restaurant_tables_floor_id_foreign` (`floor_id`),
  ADD KEY `restaurant_tables_section_id_foreign` (`section_id`),
  ADD KEY `restaurant_table_floor_status_idx` (`restaurant_id`,`floor_id`,`status`,`is_active`),
  ADD KEY `restaurant_table_section_idx` (`restaurant_id`,`section_id`);

--
-- Indexes for table `restaurant_table_groups`
--
ALTER TABLE `restaurant_table_groups`
  ADD PRIMARY KEY (`id`),
  ADD KEY `restaurant_table_groups_created_by_foreign` (`created_by`),
  ADD KEY `restaurant_table_group_active_idx` (`restaurant_id`,`ended_at`);

--
-- Indexes for table `restaurant_table_group_members`
--
ALTER TABLE `restaurant_table_group_members`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `restaurant_table_group_members_group_id_table_id_unique` (`group_id`,`table_id`),
  ADD KEY `restaurant_table_group_members_table_id_foreign` (`table_id`);

--
-- Indexes for table `restaurant_table_occupancies`
--
ALTER TABLE `restaurant_table_occupancies`
  ADD PRIMARY KEY (`id`),
  ADD KEY `restaurant_table_occupancies_table_id_foreign` (`table_id`),
  ADD KEY `restaurant_table_occupancies_pos_order_id_foreign` (`pos_order_id`),
  ADD KEY `restaurant_table_occupancies_started_by_foreign` (`started_by`),
  ADD KEY `restaurant_table_occupancies_ended_by_foreign` (`ended_by`),
  ADD KEY `restaurant_table_occupancy_active_idx` (`restaurant_id`,`table_id`,`ended_at`),
  ADD KEY `restaurant_table_occupancy_date_idx` (`restaurant_id`,`started_at`,`ended_at`),
  ADD KEY `restaurant_table_occupancies_group_id_foreign` (`group_id`);

--
-- Indexes for table `restaurant_table_reservations`
--
ALTER TABLE `restaurant_table_reservations`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `restaurant_reservation_reference_unique` (`restaurant_id`,`reference`),
  ADD KEY `restaurant_table_reservations_floor_id_foreign` (`floor_id`),
  ADD KEY `restaurant_table_reservations_section_id_foreign` (`section_id`),
  ADD KEY `restaurant_table_reservations_table_id_foreign` (`table_id`),
  ADD KEY `restaurant_table_reservations_created_by_foreign` (`created_by`),
  ADD KEY `restaurant_reservation_schedule_idx` (`restaurant_id`,`starts_at`,`status`),
  ADD KEY `restaurant_reservation_table_idx` (`restaurant_id`,`table_id`,`starts_at`);

--
-- Indexes for table `restaurant_table_status_history`
--
ALTER TABLE `restaurant_table_status_history`
  ADD PRIMARY KEY (`id`),
  ADD KEY `restaurant_table_status_history_table_id_foreign` (`table_id`),
  ADD KEY `restaurant_table_status_history_actor_id_foreign` (`actor_id`),
  ADD KEY `restaurant_table_history_idx` (`restaurant_id`,`table_id`,`changed_at`);

--
-- Indexes for table `restaurant_table_transfers`
--
ALTER TABLE `restaurant_table_transfers`
  ADD PRIMARY KEY (`id`),
  ADD KEY `restaurant_table_transfers_source_table_id_foreign` (`source_table_id`),
  ADD KEY `restaurant_table_transfers_destination_table_id_foreign` (`destination_table_id`),
  ADD KEY `restaurant_table_transfers_pos_order_id_foreign` (`pos_order_id`),
  ADD KEY `restaurant_table_transfers_actor_id_foreign` (`actor_id`),
  ADD KEY `restaurant_table_transfer_date_idx` (`restaurant_id`,`transferred_at`);

--
-- Indexes for table `saas_features`
--
ALTER TABLE `saas_features`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `saas_features_code_unique` (`code`);

--
-- Indexes for table `sessions`
--
ALTER TABLE `sessions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `sessions_user_id_index` (`user_id`),
  ADD KEY `sessions_last_activity_index` (`last_activity`);

--
-- Indexes for table `subscription_invoices`
--
ALTER TABLE `subscription_invoices`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `subscription_invoices_subscription_payment_id_unique` (`subscription_payment_id`),
  ADD UNIQUE KEY `subscription_invoices_invoice_number_unique` (`invoice_number`),
  ADD KEY `subscription_invoices_subscription_plan_id_foreign` (`subscription_plan_id`),
  ADD KEY `subscription_invoices_restaurant_subscription_id_foreign` (`restaurant_subscription_id`),
  ADD KEY `subscription_invoices_created_by_foreign` (`created_by`),
  ADD KEY `subscription_invoice_restaurant_date_idx` (`restaurant_id`,`issue_date`),
  ADD KEY `subscription_invoice_issue_date_idx` (`issue_date`);

--
-- Indexes for table `subscription_payments`
--
ALTER TABLE `subscription_payments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `subscription_payments_method_reference_unique` (`payment_method`,`transaction_reference`),
  ADD KEY `subscription_payments_created_by_foreign` (`created_by`),
  ADD KEY `subscription_payments_approved_by_foreign` (`approved_by`),
  ADD KEY `subscription_payments_rejected_by_foreign` (`rejected_by`),
  ADD KEY `subscription_payments_restaurant_subscription_id_foreign` (`restaurant_subscription_id`),
  ADD KEY `subscription_payments_restaurant_status_date_idx` (`restaurant_id`,`status`,`paid_at`),
  ADD KEY `subscription_payments_plan_status_idx` (`subscription_plan_id`,`status`),
  ADD KEY `subscription_payments_status_index` (`status`);

--
-- Indexes for table `subscription_payment_refunds`
--
ALTER TABLE `subscription_payment_refunds`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `subscription_payment_refunds_method_reference_unique` (`method`,`reference`),
  ADD KEY `subscription_payment_refunds_admin_id_foreign` (`admin_id`),
  ADD KEY `subscription_payment_refunds_payment_date_idx` (`subscription_payment_id`,`refunded_at`);

--
-- Indexes for table `subscription_plans`
--
ALTER TABLE `subscription_plans`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `subscription_plans_code_unique` (`code`),
  ADD KEY `subscription_plans_status_index` (`status`);

--
-- Indexes for table `subscription_plan_features`
--
ALTER TABLE `subscription_plan_features`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `plan_feature_unique` (`subscription_plan_id`,`saas_feature_id`),
  ADD KEY `plan_feature_access_idx` (`saas_feature_id`,`is_enabled`);

--
-- Indexes for table `super_admins`
--
ALTER TABLE `super_admins`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `super_admins_email_unique` (`email`);

--
-- Indexes for table `super_admin_notifications`
--
ALTER TABLE `super_admin_notifications`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `super_admin_notification_event_unique` (`super_admin_id`,`event_key`),
  ADD KEY `super_admin_notification_inbox_idx` (`super_admin_id`,`read_at`,`created_at`);

--
-- Indexes for table `super_admin_password_reset_tokens`
--
ALTER TABLE `super_admin_password_reset_tokens`
  ADD PRIMARY KEY (`email`);

--
-- Indexes for table `support_access_requests`
--
ALTER TABLE `support_access_requests`
  ADD PRIMARY KEY (`id`),
  ADD KEY `support_access_requests_reviewer_admin_id_foreign` (`reviewer_admin_id`),
  ADD KEY `support_access_restaurant_date_idx` (`restaurant_id`,`created_at`),
  ADD KEY `support_access_requester_status_idx` (`requester_admin_id`,`status`),
  ADD KEY `support_access_requests_status_index` (`status`),
  ADD KEY `support_access_session_lookup_idx` (`requester_admin_id`,`restaurant_id`,`status`,`access_expires_at`);

--
-- Indexes for table `support_access_request_events`
--
ALTER TABLE `support_access_request_events`
  ADD PRIMARY KEY (`id`),
  ADD KEY `support_access_request_events_actor_admin_id_foreign` (`actor_admin_id`),
  ADD KEY `support_access_events_history_idx` (`support_access_request_id`,`created_at`);

--
-- Indexes for table `support_tickets`
--
ALTER TABLE `support_tickets`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `support_tickets_ticket_number_unique` (`ticket_number`),
  ADD KEY `support_tickets_created_by_user_id_foreign` (`created_by_user_id`),
  ADD KEY `support_tenant_status_activity_idx` (`restaurant_id`,`status`,`last_activity_at`),
  ADD KEY `support_queue_status_priority_idx` (`status`,`priority`,`last_activity_at`),
  ADD KEY `support_assignee_status_idx` (`assigned_admin_id`,`status`);

--
-- Indexes for table `support_ticket_messages`
--
ALTER TABLE `support_ticket_messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `support_ticket_messages_author_user_id_foreign` (`author_user_id`),
  ADD KEY `support_ticket_messages_author_super_admin_id_foreign` (`author_super_admin_id`),
  ADD KEY `support_message_thread_idx` (`support_ticket_id`,`visibility`,`created_at`);

--
-- Indexes for table `support_ticket_status_history`
--
ALTER TABLE `support_ticket_status_history`
  ADD PRIMARY KEY (`id`),
  ADD KEY `support_ticket_status_history_actor_user_id_foreign` (`actor_user_id`),
  ADD KEY `support_ticket_status_history_actor_super_admin_id_foreign` (`actor_super_admin_id`),
  ADD KEY `support_status_history_idx` (`support_ticket_id`,`created_at`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `users_email_unique` (`email`),
  ADD KEY `users_restaurant_id_foreign` (`restaurant_id`),
  ADD KEY `users_role_index` (`role`),
  ADD KEY `users_status_index` (`status`);

--
-- Indexes for table `vendors`
--
ALTER TABLE `vendors`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `vendors_restaurant_mobile_unique` (`restaurant_id`,`mobile`),
  ADD UNIQUE KEY `vendors_restaurant_code_unique` (`restaurant_id`,`vendor_code`),
  ADD KEY `vendors_created_by_foreign` (`created_by`),
  ADD KEY `vendors_restaurant_status_name_idx` (`restaurant_id`,`status`,`name`),
  ADD KEY `vendors_restaurant_category_idx` (`restaurant_id`,`category`);

--
-- Indexes for table `vendor_bills`
--
ALTER TABLE `vendor_bills`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `vendor_bill_restaurant_number_unique` (`restaurant_id`,`bill_number`),
  ADD UNIQUE KEY `vendor_bill_invoice_unique` (`restaurant_id`,`vendor_id`,`vendor_invoice_number`),
  ADD KEY `vendor_bills_vendor_id_foreign` (`vendor_id`),
  ADD KEY `vendor_bills_purchase_order_id_foreign` (`purchase_order_id`),
  ADD KEY `vendor_bills_goods_receipt_id_foreign` (`goods_receipt_id`),
  ADD KEY `vendor_bills_created_by_foreign` (`created_by`),
  ADD KEY `vendor_bills_posted_by_foreign` (`posted_by`),
  ADD KEY `vendor_bill_rest_status_due_idx` (`restaurant_id`,`status`,`due_date`),
  ADD KEY `vendor_bill_rest_vendor_date_idx` (`restaurant_id`,`vendor_id`,`invoice_date`);

--
-- Indexes for table `vendor_bill_items`
--
ALTER TABLE `vendor_bill_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `vendor_bill_items_vendor_bill_id_foreign` (`vendor_bill_id`),
  ADD KEY `vendor_bill_items_rest_bill_idx` (`restaurant_id`,`vendor_bill_id`);

--
-- Indexes for table `vendor_financial_adjustments`
--
ALTER TABLE `vendor_financial_adjustments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `vendor_financial_adjustments_adjustment_reference_unique` (`adjustment_reference`),
  ADD KEY `vendor_financial_adjustments_vendor_id_foreign` (`vendor_id`),
  ADD KEY `vendor_financial_adjustments_created_by_foreign` (`created_by`),
  ADD KEY `vendor_adj_rest_vendor_date_idx` (`restaurant_id`,`vendor_id`,`entry_date`);

--
-- Indexes for table `vendor_goods_receipts`
--
ALTER TABLE `vendor_goods_receipts`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `vendor_grn_restaurant_number_unique` (`restaurant_id`,`grn_number`),
  ADD UNIQUE KEY `vendor_grn_restaurant_idempotency_unique` (`restaurant_id`,`idempotency_key`),
  ADD KEY `vendor_goods_receipts_purchase_order_id_foreign` (`purchase_order_id`),
  ADD KEY `vendor_goods_receipts_vendor_id_foreign` (`vendor_id`),
  ADD KEY `vendor_goods_receipts_received_by_foreign` (`received_by`),
  ADD KEY `vendor_grn_rest_vendor_date_idx` (`restaurant_id`,`vendor_id`,`received_date`),
  ADD KEY `vendor_grn_rest_order_idx` (`restaurant_id`,`purchase_order_id`);

--
-- Indexes for table `vendor_goods_receipt_items`
--
ALTER TABLE `vendor_goods_receipt_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `vendor_goods_receipt_items_goods_receipt_id_foreign` (`goods_receipt_id`),
  ADD KEY `vendor_goods_receipt_items_purchase_order_item_id_foreign` (`purchase_order_item_id`),
  ADD KEY `vendor_grn_item_rest_po_item_idx` (`restaurant_id`,`purchase_order_item_id`);

--
-- Indexes for table `vendor_payments`
--
ALTER TABLE `vendor_payments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `vendor_payments_rest_ref_unique` (`restaurant_id`,`payment_reference`),
  ADD UNIQUE KEY `vendor_payments_rest_idem_unique` (`restaurant_id`,`idempotency_key`),
  ADD UNIQUE KEY `vendor_payments_reversal_once_unique` (`reverses_payment_id`),
  ADD KEY `vendor_payments_vendor_id_foreign` (`vendor_id`),
  ADD KEY `vendor_payments_recorded_by_foreign` (`recorded_by`),
  ADD KEY `vendor_payments_rest_vendor_date_idx` (`restaurant_id`,`vendor_id`,`payment_date`);

--
-- Indexes for table `vendor_payment_allocations`
--
ALTER TABLE `vendor_payment_allocations`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `vendor_payment_bill_allocation_unique` (`vendor_payment_id`,`vendor_bill_id`),
  ADD KEY `vendor_payment_allocations_vendor_bill_id_foreign` (`vendor_bill_id`),
  ADD KEY `vendor_allocations_rest_bill_idx` (`restaurant_id`,`vendor_bill_id`);

--
-- Indexes for table `vendor_purchase_orders`
--
ALTER TABLE `vendor_purchase_orders`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `vendor_po_restaurant_number_unique` (`restaurant_id`,`po_number`),
  ADD KEY `vendor_purchase_orders_vendor_id_foreign` (`vendor_id`),
  ADD KEY `vendor_purchase_orders_created_by_foreign` (`created_by`),
  ADD KEY `vendor_po_rest_status_date_idx` (`restaurant_id`,`status`,`order_date`),
  ADD KEY `vendor_po_rest_vendor_date_idx` (`restaurant_id`,`vendor_id`,`order_date`);

--
-- Indexes for table `vendor_purchase_order_items`
--
ALTER TABLE `vendor_purchase_order_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `vendor_purchase_order_items_restaurant_id_foreign` (`restaurant_id`),
  ADD KEY `vendor_purchase_order_items_purchase_order_id_foreign` (`purchase_order_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `failed_jobs`
--
ALTER TABLE `failed_jobs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `inventory_adjustments`
--
ALTER TABLE `inventory_adjustments`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `inventory_categories`
--
ALTER TABLE `inventory_categories`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `inventory_items`
--
ALTER TABLE `inventory_items`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=41;

--
-- AUTO_INCREMENT for table `inventory_item_batches`
--
ALTER TABLE `inventory_item_batches`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `inventory_locations`
--
ALTER TABLE `inventory_locations`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `inventory_movements`
--
ALTER TABLE `inventory_movements`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `inventory_settings`
--
ALTER TABLE `inventory_settings`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `inventory_stock_balances`
--
ALTER TABLE `inventory_stock_balances`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `inventory_stock_counts`
--
ALTER TABLE `inventory_stock_counts`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `inventory_stock_count_items`
--
ALTER TABLE `inventory_stock_count_items`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `inventory_stock_transfers`
--
ALTER TABLE `inventory_stock_transfers`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `inventory_units`
--
ALTER TABLE `inventory_units`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `inventory_unit_conversions`
--
ALTER TABLE `inventory_unit_conversions`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `inventory_vendor_item_mappings`
--
ALTER TABLE `inventory_vendor_item_mappings`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `inventory_wastage_records`
--
ALTER TABLE `inventory_wastage_records`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `jobs`
--
ALTER TABLE `jobs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `menu_recipes`
--
ALTER TABLE `menu_recipes`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `menu_recipe_ingredients`
--
ALTER TABLE `menu_recipe_ingredients`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `migrations`
--
ALTER TABLE `migrations`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=29;

--
-- AUTO_INCREMENT for table `platform_announcements`
--
ALTER TABLE `platform_announcements`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `platform_settings`
--
ALTER TABLE `platform_settings`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `restaurants`
--
ALTER TABLE `restaurants`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT for table `restaurant_announcement_reads`
--
ALTER TABLE `restaurant_announcement_reads`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `restaurant_approval_history`
--
ALTER TABLE `restaurant_approval_history`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `restaurant_audit_logs`
--
ALTER TABLE `restaurant_audit_logs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=166;

--
-- AUTO_INCREMENT for table `restaurant_floors`
--
ALTER TABLE `restaurant_floors`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `restaurant_menu_categories`
--
ALTER TABLE `restaurant_menu_categories`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- AUTO_INCREMENT for table `restaurant_menu_items`
--
ALTER TABLE `restaurant_menu_items`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=101;

--
-- AUTO_INCREMENT for table `restaurant_pos_invoices`
--
ALTER TABLE `restaurant_pos_invoices`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `restaurant_pos_kots`
--
ALTER TABLE `restaurant_pos_kots`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `restaurant_pos_orders`
--
ALTER TABLE `restaurant_pos_orders`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=60;

--
-- AUTO_INCREMENT for table `restaurant_pos_order_items`
--
ALTER TABLE `restaurant_pos_order_items`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=141;

--
-- AUTO_INCREMENT for table `restaurant_pos_order_item_ingredients`
--
ALTER TABLE `restaurant_pos_order_item_ingredients`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `restaurant_pos_order_status_history`
--
ALTER TABLE `restaurant_pos_order_status_history`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=158;

--
-- AUTO_INCREMENT for table `restaurant_pos_payments`
--
ALTER TABLE `restaurant_pos_payments`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=41;

--
-- AUTO_INCREMENT for table `restaurant_pos_refunds`
--
ALTER TABLE `restaurant_pos_refunds`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `restaurant_sections`
--
ALTER TABLE `restaurant_sections`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `restaurant_subscriptions`
--
ALTER TABLE `restaurant_subscriptions`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=45;

--
-- AUTO_INCREMENT for table `restaurant_subscription_events`
--
ALTER TABLE `restaurant_subscription_events`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=87;

--
-- AUTO_INCREMENT for table `restaurant_support_ticket_notifications`
--
ALTER TABLE `restaurant_support_ticket_notifications`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `restaurant_tables`
--
ALTER TABLE `restaurant_tables`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `restaurant_table_groups`
--
ALTER TABLE `restaurant_table_groups`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `restaurant_table_group_members`
--
ALTER TABLE `restaurant_table_group_members`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `restaurant_table_occupancies`
--
ALTER TABLE `restaurant_table_occupancies`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `restaurant_table_reservations`
--
ALTER TABLE `restaurant_table_reservations`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `restaurant_table_status_history`
--
ALTER TABLE `restaurant_table_status_history`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `restaurant_table_transfers`
--
ALTER TABLE `restaurant_table_transfers`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `saas_features`
--
ALTER TABLE `saas_features`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `subscription_invoices`
--
ALTER TABLE `subscription_invoices`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=44;

--
-- AUTO_INCREMENT for table `subscription_payments`
--
ALTER TABLE `subscription_payments`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=64;

--
-- AUTO_INCREMENT for table `subscription_payment_refunds`
--
ALTER TABLE `subscription_payment_refunds`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `subscription_plans`
--
ALTER TABLE `subscription_plans`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `subscription_plan_features`
--
ALTER TABLE `subscription_plan_features`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `super_admins`
--
ALTER TABLE `super_admins`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `super_admin_notifications`
--
ALTER TABLE `super_admin_notifications`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=49;

--
-- AUTO_INCREMENT for table `support_access_requests`
--
ALTER TABLE `support_access_requests`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `support_access_request_events`
--
ALTER TABLE `support_access_request_events`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `support_tickets`
--
ALTER TABLE `support_tickets`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT for table `support_ticket_messages`
--
ALTER TABLE `support_ticket_messages`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT for table `support_ticket_status_history`
--
ALTER TABLE `support_ticket_status_history`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=24;

--
-- AUTO_INCREMENT for table `vendors`
--
ALTER TABLE `vendors`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `vendor_bills`
--
ALTER TABLE `vendor_bills`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `vendor_bill_items`
--
ALTER TABLE `vendor_bill_items`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `vendor_financial_adjustments`
--
ALTER TABLE `vendor_financial_adjustments`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `vendor_goods_receipts`
--
ALTER TABLE `vendor_goods_receipts`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `vendor_goods_receipt_items`
--
ALTER TABLE `vendor_goods_receipt_items`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=25;

--
-- AUTO_INCREMENT for table `vendor_payments`
--
ALTER TABLE `vendor_payments`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `vendor_payment_allocations`
--
ALTER TABLE `vendor_payment_allocations`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `vendor_purchase_orders`
--
ALTER TABLE `vendor_purchase_orders`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `vendor_purchase_order_items`
--
ALTER TABLE `vendor_purchase_order_items`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=46;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `inventory_adjustments`
--
ALTER TABLE `inventory_adjustments`
  ADD CONSTRAINT `inventory_adjustments_inventory_item_id_foreign` FOREIGN KEY (`inventory_item_id`) REFERENCES `inventory_items` (`id`),
  ADD CONSTRAINT `inventory_adjustments_location_id_foreign` FOREIGN KEY (`location_id`) REFERENCES `inventory_locations` (`id`),
  ADD CONSTRAINT `inventory_adjustments_movement_id_foreign` FOREIGN KEY (`movement_id`) REFERENCES `inventory_movements` (`id`),
  ADD CONSTRAINT `inventory_adjustments_performed_by_foreign` FOREIGN KEY (`performed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `inventory_adjustments_restaurant_id_foreign` FOREIGN KEY (`restaurant_id`) REFERENCES `restaurants` (`id`);

--
-- Constraints for table `inventory_categories`
--
ALTER TABLE `inventory_categories`
  ADD CONSTRAINT `inventory_categories_restaurant_id_foreign` FOREIGN KEY (`restaurant_id`) REFERENCES `restaurants` (`id`);

--
-- Constraints for table `inventory_items`
--
ALTER TABLE `inventory_items`
  ADD CONSTRAINT `inventory_items_base_unit_id_foreign` FOREIGN KEY (`base_unit_id`) REFERENCES `inventory_units` (`id`),
  ADD CONSTRAINT `inventory_items_category_id_foreign` FOREIGN KEY (`category_id`) REFERENCES `inventory_categories` (`id`),
  ADD CONSTRAINT `inventory_items_consumption_unit_id_foreign` FOREIGN KEY (`consumption_unit_id`) REFERENCES `inventory_units` (`id`),
  ADD CONSTRAINT `inventory_items_default_location_id_foreign` FOREIGN KEY (`default_location_id`) REFERENCES `inventory_locations` (`id`),
  ADD CONSTRAINT `inventory_items_preferred_vendor_id_foreign` FOREIGN KEY (`preferred_vendor_id`) REFERENCES `vendors` (`id`),
  ADD CONSTRAINT `inventory_items_purchase_unit_id_foreign` FOREIGN KEY (`purchase_unit_id`) REFERENCES `inventory_units` (`id`),
  ADD CONSTRAINT `inventory_items_restaurant_id_foreign` FOREIGN KEY (`restaurant_id`) REFERENCES `restaurants` (`id`);

--
-- Constraints for table `inventory_item_batches`
--
ALTER TABLE `inventory_item_batches`
  ADD CONSTRAINT `inventory_item_batches_inventory_item_id_foreign` FOREIGN KEY (`inventory_item_id`) REFERENCES `inventory_items` (`id`),
  ADD CONSTRAINT `inventory_item_batches_location_id_foreign` FOREIGN KEY (`location_id`) REFERENCES `inventory_locations` (`id`),
  ADD CONSTRAINT `inventory_item_batches_restaurant_id_foreign` FOREIGN KEY (`restaurant_id`) REFERENCES `restaurants` (`id`),
  ADD CONSTRAINT `inventory_item_batches_vendor_id_foreign` FOREIGN KEY (`vendor_id`) REFERENCES `vendors` (`id`);

--
-- Constraints for table `inventory_locations`
--
ALTER TABLE `inventory_locations`
  ADD CONSTRAINT `inventory_locations_restaurant_id_foreign` FOREIGN KEY (`restaurant_id`) REFERENCES `restaurants` (`id`);

--
-- Constraints for table `inventory_movements`
--
ALTER TABLE `inventory_movements`
  ADD CONSTRAINT `inventory_movements_batch_id_foreign` FOREIGN KEY (`batch_id`) REFERENCES `inventory_item_batches` (`id`),
  ADD CONSTRAINT `inventory_movements_inventory_item_id_foreign` FOREIGN KEY (`inventory_item_id`) REFERENCES `inventory_items` (`id`),
  ADD CONSTRAINT `inventory_movements_location_id_foreign` FOREIGN KEY (`location_id`) REFERENCES `inventory_locations` (`id`),
  ADD CONSTRAINT `inventory_movements_performed_by_foreign` FOREIGN KEY (`performed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `inventory_movements_restaurant_id_foreign` FOREIGN KEY (`restaurant_id`) REFERENCES `restaurants` (`id`),
  ADD CONSTRAINT `inventory_movements_reversal_of_id_foreign` FOREIGN KEY (`reversal_of_id`) REFERENCES `inventory_movements` (`id`);

--
-- Constraints for table `inventory_settings`
--
ALTER TABLE `inventory_settings`
  ADD CONSTRAINT `inventory_settings_default_location_id_foreign` FOREIGN KEY (`default_location_id`) REFERENCES `inventory_locations` (`id`),
  ADD CONSTRAINT `inventory_settings_restaurant_id_foreign` FOREIGN KEY (`restaurant_id`) REFERENCES `restaurants` (`id`);

--
-- Constraints for table `inventory_stock_balances`
--
ALTER TABLE `inventory_stock_balances`
  ADD CONSTRAINT `inventory_stock_balances_inventory_item_id_foreign` FOREIGN KEY (`inventory_item_id`) REFERENCES `inventory_items` (`id`),
  ADD CONSTRAINT `inventory_stock_balances_location_id_foreign` FOREIGN KEY (`location_id`) REFERENCES `inventory_locations` (`id`),
  ADD CONSTRAINT `inventory_stock_balances_restaurant_id_foreign` FOREIGN KEY (`restaurant_id`) REFERENCES `restaurants` (`id`);

--
-- Constraints for table `inventory_stock_counts`
--
ALTER TABLE `inventory_stock_counts`
  ADD CONSTRAINT `inventory_stock_counts_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `inventory_stock_counts_location_id_foreign` FOREIGN KEY (`location_id`) REFERENCES `inventory_locations` (`id`),
  ADD CONSTRAINT `inventory_stock_counts_posted_by_foreign` FOREIGN KEY (`posted_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `inventory_stock_counts_restaurant_id_foreign` FOREIGN KEY (`restaurant_id`) REFERENCES `restaurants` (`id`);

--
-- Constraints for table `inventory_stock_count_items`
--
ALTER TABLE `inventory_stock_count_items`
  ADD CONSTRAINT `inventory_stock_count_items_inventory_item_id_foreign` FOREIGN KEY (`inventory_item_id`) REFERENCES `inventory_items` (`id`),
  ADD CONSTRAINT `inventory_stock_count_items_restaurant_id_foreign` FOREIGN KEY (`restaurant_id`) REFERENCES `restaurants` (`id`),
  ADD CONSTRAINT `inventory_stock_count_items_stock_count_id_foreign` FOREIGN KEY (`stock_count_id`) REFERENCES `inventory_stock_counts` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `inventory_stock_transfers`
--
ALTER TABLE `inventory_stock_transfers`
  ADD CONSTRAINT `inventory_stock_transfers_destination_location_id_foreign` FOREIGN KEY (`destination_location_id`) REFERENCES `inventory_locations` (`id`),
  ADD CONSTRAINT `inventory_stock_transfers_inventory_item_id_foreign` FOREIGN KEY (`inventory_item_id`) REFERENCES `inventory_items` (`id`),
  ADD CONSTRAINT `inventory_stock_transfers_performed_by_foreign` FOREIGN KEY (`performed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `inventory_stock_transfers_restaurant_id_foreign` FOREIGN KEY (`restaurant_id`) REFERENCES `restaurants` (`id`),
  ADD CONSTRAINT `inventory_stock_transfers_source_location_id_foreign` FOREIGN KEY (`source_location_id`) REFERENCES `inventory_locations` (`id`);

--
-- Constraints for table `inventory_units`
--
ALTER TABLE `inventory_units`
  ADD CONSTRAINT `inventory_units_restaurant_id_foreign` FOREIGN KEY (`restaurant_id`) REFERENCES `restaurants` (`id`);

--
-- Constraints for table `inventory_unit_conversions`
--
ALTER TABLE `inventory_unit_conversions`
  ADD CONSTRAINT `inventory_unit_conversions_from_unit_id_foreign` FOREIGN KEY (`from_unit_id`) REFERENCES `inventory_units` (`id`),
  ADD CONSTRAINT `inventory_unit_conversions_restaurant_id_foreign` FOREIGN KEY (`restaurant_id`) REFERENCES `restaurants` (`id`),
  ADD CONSTRAINT `inventory_unit_conversions_to_unit_id_foreign` FOREIGN KEY (`to_unit_id`) REFERENCES `inventory_units` (`id`);

--
-- Constraints for table `inventory_vendor_item_mappings`
--
ALTER TABLE `inventory_vendor_item_mappings`
  ADD CONSTRAINT `inventory_vendor_item_mappings_inventory_item_id_foreign` FOREIGN KEY (`inventory_item_id`) REFERENCES `inventory_items` (`id`),
  ADD CONSTRAINT `inventory_vendor_item_mappings_location_id_foreign` FOREIGN KEY (`location_id`) REFERENCES `inventory_locations` (`id`),
  ADD CONSTRAINT `inventory_vendor_item_mappings_purchase_order_item_id_foreign` FOREIGN KEY (`purchase_order_item_id`) REFERENCES `vendor_purchase_order_items` (`id`),
  ADD CONSTRAINT `inventory_vendor_item_mappings_restaurant_id_foreign` FOREIGN KEY (`restaurant_id`) REFERENCES `restaurants` (`id`),
  ADD CONSTRAINT `inventory_vendor_item_mappings_unit_id_foreign` FOREIGN KEY (`unit_id`) REFERENCES `inventory_units` (`id`);

--
-- Constraints for table `inventory_wastage_records`
--
ALTER TABLE `inventory_wastage_records`
  ADD CONSTRAINT `inventory_wastage_records_batch_id_foreign` FOREIGN KEY (`batch_id`) REFERENCES `inventory_item_batches` (`id`),
  ADD CONSTRAINT `inventory_wastage_records_inventory_item_id_foreign` FOREIGN KEY (`inventory_item_id`) REFERENCES `inventory_items` (`id`),
  ADD CONSTRAINT `inventory_wastage_records_location_id_foreign` FOREIGN KEY (`location_id`) REFERENCES `inventory_locations` (`id`),
  ADD CONSTRAINT `inventory_wastage_records_movement_id_foreign` FOREIGN KEY (`movement_id`) REFERENCES `inventory_movements` (`id`),
  ADD CONSTRAINT `inventory_wastage_records_recorded_by_foreign` FOREIGN KEY (`recorded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `inventory_wastage_records_restaurant_id_foreign` FOREIGN KEY (`restaurant_id`) REFERENCES `restaurants` (`id`);

--
-- Constraints for table `menu_recipes`
--
ALTER TABLE `menu_recipes`
  ADD CONSTRAINT `menu_recipes_menu_item_id_foreign` FOREIGN KEY (`menu_item_id`) REFERENCES `restaurant_menu_items` (`id`),
  ADD CONSTRAINT `menu_recipes_restaurant_id_foreign` FOREIGN KEY (`restaurant_id`) REFERENCES `restaurants` (`id`);

--
-- Constraints for table `menu_recipe_ingredients`
--
ALTER TABLE `menu_recipe_ingredients`
  ADD CONSTRAINT `menu_recipe_ingredients_inventory_item_id_foreign` FOREIGN KEY (`inventory_item_id`) REFERENCES `inventory_items` (`id`),
  ADD CONSTRAINT `menu_recipe_ingredients_menu_recipe_id_foreign` FOREIGN KEY (`menu_recipe_id`) REFERENCES `menu_recipes` (`id`),
  ADD CONSTRAINT `menu_recipe_ingredients_restaurant_id_foreign` FOREIGN KEY (`restaurant_id`) REFERENCES `restaurants` (`id`),
  ADD CONSTRAINT `menu_recipe_ingredients_unit_id_foreign` FOREIGN KEY (`unit_id`) REFERENCES `inventory_units` (`id`);

--
-- Constraints for table `platform_announcements`
--
ALTER TABLE `platform_announcements`
  ADD CONSTRAINT `platform_announcements_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `super_admins` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `platform_announcement_restaurants`
--
ALTER TABLE `platform_announcement_restaurants`
  ADD CONSTRAINT `announcement_restaurants_announcement_fk` FOREIGN KEY (`platform_announcement_id`) REFERENCES `platform_announcements` (`id`),
  ADD CONSTRAINT `announcement_restaurants_restaurant_fk` FOREIGN KEY (`restaurant_id`) REFERENCES `restaurants` (`id`);

--
-- Constraints for table `restaurant_announcement_reads`
--
ALTER TABLE `restaurant_announcement_reads`
  ADD CONSTRAINT `announcement_reads_announcement_fk` FOREIGN KEY (`platform_announcement_id`) REFERENCES `platform_announcements` (`id`),
  ADD CONSTRAINT `announcement_reads_restaurant_fk` FOREIGN KEY (`restaurant_id`) REFERENCES `restaurants` (`id`);

--
-- Constraints for table `restaurant_approval_history`
--
ALTER TABLE `restaurant_approval_history`
  ADD CONSTRAINT `restaurant_approval_history_actor_id_foreign` FOREIGN KEY (`actor_id`) REFERENCES `super_admins` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `restaurant_approval_history_restaurant_id_foreign` FOREIGN KEY (`restaurant_id`) REFERENCES `restaurants` (`id`);

--
-- Constraints for table `restaurant_audit_logs`
--
ALTER TABLE `restaurant_audit_logs`
  ADD CONSTRAINT `restaurant_audit_logs_actor_id_foreign` FOREIGN KEY (`actor_id`) REFERENCES `super_admins` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `restaurant_audit_logs_restaurant_id_foreign` FOREIGN KEY (`restaurant_id`) REFERENCES `restaurants` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `restaurant_floors`
--
ALTER TABLE `restaurant_floors`
  ADD CONSTRAINT `restaurant_floors_restaurant_id_foreign` FOREIGN KEY (`restaurant_id`) REFERENCES `restaurants` (`id`);

--
-- Constraints for table `restaurant_menu_categories`
--
ALTER TABLE `restaurant_menu_categories`
  ADD CONSTRAINT `restaurant_menu_categories_restaurant_id_foreign` FOREIGN KEY (`restaurant_id`) REFERENCES `restaurants` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `restaurant_menu_items`
--
ALTER TABLE `restaurant_menu_items`
  ADD CONSTRAINT `restaurant_menu_items_category_id_foreign` FOREIGN KEY (`category_id`) REFERENCES `restaurant_menu_categories` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `restaurant_menu_items_restaurant_id_foreign` FOREIGN KEY (`restaurant_id`) REFERENCES `restaurants` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `restaurant_pos_invoices`
--
ALTER TABLE `restaurant_pos_invoices`
  ADD CONSTRAINT `restaurant_pos_invoices_pos_order_id_foreign` FOREIGN KEY (`pos_order_id`) REFERENCES `restaurant_pos_orders` (`id`),
  ADD CONSTRAINT `restaurant_pos_invoices_restaurant_id_foreign` FOREIGN KEY (`restaurant_id`) REFERENCES `restaurants` (`id`);

--
-- Constraints for table `restaurant_pos_kots`
--
ALTER TABLE `restaurant_pos_kots`
  ADD CONSTRAINT `restaurant_pos_kots_pos_order_id_foreign` FOREIGN KEY (`pos_order_id`) REFERENCES `restaurant_pos_orders` (`id`),
  ADD CONSTRAINT `restaurant_pos_kots_restaurant_id_foreign` FOREIGN KEY (`restaurant_id`) REFERENCES `restaurants` (`id`);

--
-- Constraints for table `restaurant_pos_orders`
--
ALTER TABLE `restaurant_pos_orders`
  ADD CONSTRAINT `restaurant_pos_orders_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `restaurant_pos_orders_floor_id_foreign` FOREIGN KEY (`floor_id`) REFERENCES `restaurant_floors` (`id`),
  ADD CONSTRAINT `restaurant_pos_orders_original_table_id_foreign` FOREIGN KEY (`original_table_id`) REFERENCES `restaurant_tables` (`id`),
  ADD CONSTRAINT `restaurant_pos_orders_restaurant_id_foreign` FOREIGN KEY (`restaurant_id`) REFERENCES `restaurants` (`id`),
  ADD CONSTRAINT `restaurant_pos_orders_section_id_foreign` FOREIGN KEY (`section_id`) REFERENCES `restaurant_sections` (`id`),
  ADD CONSTRAINT `restaurant_pos_orders_table_id_foreign` FOREIGN KEY (`table_id`) REFERENCES `restaurant_tables` (`id`),
  ADD CONSTRAINT `restaurant_pos_orders_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `restaurant_pos_order_items`
--
ALTER TABLE `restaurant_pos_order_items`
  ADD CONSTRAINT `restaurant_pos_order_items_menu_item_id_foreign` FOREIGN KEY (`menu_item_id`) REFERENCES `restaurant_menu_items` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `restaurant_pos_order_items_menu_recipe_id_foreign` FOREIGN KEY (`menu_recipe_id`) REFERENCES `menu_recipes` (`id`),
  ADD CONSTRAINT `restaurant_pos_order_items_pos_order_id_foreign` FOREIGN KEY (`pos_order_id`) REFERENCES `restaurant_pos_orders` (`id`),
  ADD CONSTRAINT `restaurant_pos_order_items_restaurant_id_foreign` FOREIGN KEY (`restaurant_id`) REFERENCES `restaurants` (`id`);

--
-- Constraints for table `restaurant_pos_order_item_ingredients`
--
ALTER TABLE `restaurant_pos_order_item_ingredients`
  ADD CONSTRAINT `restaurant_pos_order_item_ingredients_inventory_item_id_foreign` FOREIGN KEY (`inventory_item_id`) REFERENCES `inventory_items` (`id`),
  ADD CONSTRAINT `restaurant_pos_order_item_ingredients_order_item_id_foreign` FOREIGN KEY (`order_item_id`) REFERENCES `restaurant_pos_order_items` (`id`),
  ADD CONSTRAINT `restaurant_pos_order_item_ingredients_restaurant_id_foreign` FOREIGN KEY (`restaurant_id`) REFERENCES `restaurants` (`id`),
  ADD CONSTRAINT `restaurant_pos_order_item_ingredients_unit_id_foreign` FOREIGN KEY (`unit_id`) REFERENCES `inventory_units` (`id`);

--
-- Constraints for table `restaurant_pos_order_status_history`
--
ALTER TABLE `restaurant_pos_order_status_history`
  ADD CONSTRAINT `restaurant_pos_order_status_history_actor_id_foreign` FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `restaurant_pos_order_status_history_pos_order_id_foreign` FOREIGN KEY (`pos_order_id`) REFERENCES `restaurant_pos_orders` (`id`),
  ADD CONSTRAINT `restaurant_pos_order_status_history_restaurant_id_foreign` FOREIGN KEY (`restaurant_id`) REFERENCES `restaurants` (`id`);

--
-- Constraints for table `restaurant_pos_payments`
--
ALTER TABLE `restaurant_pos_payments`
  ADD CONSTRAINT `restaurant_pos_payments_pos_order_id_foreign` FOREIGN KEY (`pos_order_id`) REFERENCES `restaurant_pos_orders` (`id`),
  ADD CONSTRAINT `restaurant_pos_payments_recorded_by_foreign` FOREIGN KEY (`recorded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `restaurant_pos_payments_restaurant_id_foreign` FOREIGN KEY (`restaurant_id`) REFERENCES `restaurants` (`id`);

--
-- Constraints for table `restaurant_pos_refunds`
--
ALTER TABLE `restaurant_pos_refunds`
  ADD CONSTRAINT `restaurant_pos_refunds_payment_id_foreign` FOREIGN KEY (`payment_id`) REFERENCES `restaurant_pos_payments` (`id`),
  ADD CONSTRAINT `restaurant_pos_refunds_pos_order_id_foreign` FOREIGN KEY (`pos_order_id`) REFERENCES `restaurant_pos_orders` (`id`),
  ADD CONSTRAINT `restaurant_pos_refunds_recorded_by_foreign` FOREIGN KEY (`recorded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `restaurant_pos_refunds_restaurant_id_foreign` FOREIGN KEY (`restaurant_id`) REFERENCES `restaurants` (`id`);

--
-- Constraints for table `restaurant_sections`
--
ALTER TABLE `restaurant_sections`
  ADD CONSTRAINT `restaurant_sections_floor_id_foreign` FOREIGN KEY (`floor_id`) REFERENCES `restaurant_floors` (`id`),
  ADD CONSTRAINT `restaurant_sections_restaurant_id_foreign` FOREIGN KEY (`restaurant_id`) REFERENCES `restaurants` (`id`);

--
-- Constraints for table `restaurant_subscriptions`
--
ALTER TABLE `restaurant_subscriptions`
  ADD CONSTRAINT `restaurant_subscriptions_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `super_admins` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `restaurant_subscriptions_renewal_of_id_foreign` FOREIGN KEY (`renewal_of_id`) REFERENCES `restaurant_subscriptions` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `restaurant_subscriptions_restaurant_id_foreign` FOREIGN KEY (`restaurant_id`) REFERENCES `restaurants` (`id`),
  ADD CONSTRAINT `restaurant_subscriptions_subscription_plan_id_foreign` FOREIGN KEY (`subscription_plan_id`) REFERENCES `subscription_plans` (`id`);

--
-- Constraints for table `restaurant_subscription_events`
--
ALTER TABLE `restaurant_subscription_events`
  ADD CONSTRAINT `restaurant_subscription_events_actor_id_foreign` FOREIGN KEY (`actor_id`) REFERENCES `super_admins` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `restaurant_subscription_events_restaurant_id_foreign` FOREIGN KEY (`restaurant_id`) REFERENCES `restaurants` (`id`),
  ADD CONSTRAINT `restaurant_subscription_events_subscription_plan_id_foreign` FOREIGN KEY (`subscription_plan_id`) REFERENCES `subscription_plans` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `subscription_events_subscription_foreign` FOREIGN KEY (`restaurant_subscription_id`) REFERENCES `restaurant_subscriptions` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `restaurant_support_ticket_notifications`
--
ALTER TABLE `restaurant_support_ticket_notifications`
  ADD CONSTRAINT `restaurant_support_notice_ticket_fk` FOREIGN KEY (`support_ticket_id`) REFERENCES `support_tickets` (`id`),
  ADD CONSTRAINT `restaurant_support_ticket_notifications_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `restaurant_tables`
--
ALTER TABLE `restaurant_tables`
  ADD CONSTRAINT `restaurant_tables_floor_id_foreign` FOREIGN KEY (`floor_id`) REFERENCES `restaurant_floors` (`id`),
  ADD CONSTRAINT `restaurant_tables_restaurant_id_foreign` FOREIGN KEY (`restaurant_id`) REFERENCES `restaurants` (`id`),
  ADD CONSTRAINT `restaurant_tables_section_id_foreign` FOREIGN KEY (`section_id`) REFERENCES `restaurant_sections` (`id`);

--
-- Constraints for table `restaurant_table_groups`
--
ALTER TABLE `restaurant_table_groups`
  ADD CONSTRAINT `restaurant_table_groups_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `restaurant_table_groups_restaurant_id_foreign` FOREIGN KEY (`restaurant_id`) REFERENCES `restaurants` (`id`);

--
-- Constraints for table `restaurant_table_group_members`
--
ALTER TABLE `restaurant_table_group_members`
  ADD CONSTRAINT `restaurant_table_group_members_group_id_foreign` FOREIGN KEY (`group_id`) REFERENCES `restaurant_table_groups` (`id`),
  ADD CONSTRAINT `restaurant_table_group_members_table_id_foreign` FOREIGN KEY (`table_id`) REFERENCES `restaurant_tables` (`id`);

--
-- Constraints for table `restaurant_table_occupancies`
--
ALTER TABLE `restaurant_table_occupancies`
  ADD CONSTRAINT `restaurant_table_occupancies_ended_by_foreign` FOREIGN KEY (`ended_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `restaurant_table_occupancies_group_id_foreign` FOREIGN KEY (`group_id`) REFERENCES `restaurant_table_groups` (`id`),
  ADD CONSTRAINT `restaurant_table_occupancies_pos_order_id_foreign` FOREIGN KEY (`pos_order_id`) REFERENCES `restaurant_pos_orders` (`id`),
  ADD CONSTRAINT `restaurant_table_occupancies_restaurant_id_foreign` FOREIGN KEY (`restaurant_id`) REFERENCES `restaurants` (`id`),
  ADD CONSTRAINT `restaurant_table_occupancies_started_by_foreign` FOREIGN KEY (`started_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `restaurant_table_occupancies_table_id_foreign` FOREIGN KEY (`table_id`) REFERENCES `restaurant_tables` (`id`);

--
-- Constraints for table `restaurant_table_reservations`
--
ALTER TABLE `restaurant_table_reservations`
  ADD CONSTRAINT `restaurant_table_reservations_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `restaurant_table_reservations_floor_id_foreign` FOREIGN KEY (`floor_id`) REFERENCES `restaurant_floors` (`id`),
  ADD CONSTRAINT `restaurant_table_reservations_restaurant_id_foreign` FOREIGN KEY (`restaurant_id`) REFERENCES `restaurants` (`id`),
  ADD CONSTRAINT `restaurant_table_reservations_section_id_foreign` FOREIGN KEY (`section_id`) REFERENCES `restaurant_sections` (`id`),
  ADD CONSTRAINT `restaurant_table_reservations_table_id_foreign` FOREIGN KEY (`table_id`) REFERENCES `restaurant_tables` (`id`);

--
-- Constraints for table `restaurant_table_status_history`
--
ALTER TABLE `restaurant_table_status_history`
  ADD CONSTRAINT `restaurant_table_status_history_actor_id_foreign` FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `restaurant_table_status_history_restaurant_id_foreign` FOREIGN KEY (`restaurant_id`) REFERENCES `restaurants` (`id`),
  ADD CONSTRAINT `restaurant_table_status_history_table_id_foreign` FOREIGN KEY (`table_id`) REFERENCES `restaurant_tables` (`id`);

--
-- Constraints for table `restaurant_table_transfers`
--
ALTER TABLE `restaurant_table_transfers`
  ADD CONSTRAINT `restaurant_table_transfers_actor_id_foreign` FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `restaurant_table_transfers_destination_table_id_foreign` FOREIGN KEY (`destination_table_id`) REFERENCES `restaurant_tables` (`id`),
  ADD CONSTRAINT `restaurant_table_transfers_pos_order_id_foreign` FOREIGN KEY (`pos_order_id`) REFERENCES `restaurant_pos_orders` (`id`),
  ADD CONSTRAINT `restaurant_table_transfers_restaurant_id_foreign` FOREIGN KEY (`restaurant_id`) REFERENCES `restaurants` (`id`),
  ADD CONSTRAINT `restaurant_table_transfers_source_table_id_foreign` FOREIGN KEY (`source_table_id`) REFERENCES `restaurant_tables` (`id`);

--
-- Constraints for table `subscription_invoices`
--
ALTER TABLE `subscription_invoices`
  ADD CONSTRAINT `subscription_invoices_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `super_admins` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `subscription_invoices_restaurant_id_foreign` FOREIGN KEY (`restaurant_id`) REFERENCES `restaurants` (`id`),
  ADD CONSTRAINT `subscription_invoices_restaurant_subscription_id_foreign` FOREIGN KEY (`restaurant_subscription_id`) REFERENCES `restaurant_subscriptions` (`id`),
  ADD CONSTRAINT `subscription_invoices_subscription_payment_id_foreign` FOREIGN KEY (`subscription_payment_id`) REFERENCES `subscription_payments` (`id`),
  ADD CONSTRAINT `subscription_invoices_subscription_plan_id_foreign` FOREIGN KEY (`subscription_plan_id`) REFERENCES `subscription_plans` (`id`);

--
-- Constraints for table `subscription_payments`
--
ALTER TABLE `subscription_payments`
  ADD CONSTRAINT `subscription_payments_approved_by_foreign` FOREIGN KEY (`approved_by`) REFERENCES `super_admins` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `subscription_payments_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `super_admins` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `subscription_payments_rejected_by_foreign` FOREIGN KEY (`rejected_by`) REFERENCES `super_admins` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `subscription_payments_restaurant_id_foreign` FOREIGN KEY (`restaurant_id`) REFERENCES `restaurants` (`id`),
  ADD CONSTRAINT `subscription_payments_restaurant_subscription_id_foreign` FOREIGN KEY (`restaurant_subscription_id`) REFERENCES `restaurant_subscriptions` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `subscription_payments_subscription_plan_id_foreign` FOREIGN KEY (`subscription_plan_id`) REFERENCES `subscription_plans` (`id`);

--
-- Constraints for table `subscription_payment_refunds`
--
ALTER TABLE `subscription_payment_refunds`
  ADD CONSTRAINT `subscription_payment_refunds_admin_id_foreign` FOREIGN KEY (`admin_id`) REFERENCES `super_admins` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `subscription_payment_refunds_subscription_payment_id_foreign` FOREIGN KEY (`subscription_payment_id`) REFERENCES `subscription_payments` (`id`);

--
-- Constraints for table `subscription_plan_features`
--
ALTER TABLE `subscription_plan_features`
  ADD CONSTRAINT `subscription_plan_features_saas_feature_id_foreign` FOREIGN KEY (`saas_feature_id`) REFERENCES `saas_features` (`id`),
  ADD CONSTRAINT `subscription_plan_features_subscription_plan_id_foreign` FOREIGN KEY (`subscription_plan_id`) REFERENCES `subscription_plans` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `super_admin_notifications`
--
ALTER TABLE `super_admin_notifications`
  ADD CONSTRAINT `super_admin_notifications_super_admin_id_foreign` FOREIGN KEY (`super_admin_id`) REFERENCES `super_admins` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `support_access_requests`
--
ALTER TABLE `support_access_requests`
  ADD CONSTRAINT `support_access_requests_requester_admin_id_foreign` FOREIGN KEY (`requester_admin_id`) REFERENCES `super_admins` (`id`),
  ADD CONSTRAINT `support_access_requests_restaurant_id_foreign` FOREIGN KEY (`restaurant_id`) REFERENCES `restaurants` (`id`),
  ADD CONSTRAINT `support_access_requests_reviewer_admin_id_foreign` FOREIGN KEY (`reviewer_admin_id`) REFERENCES `super_admins` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `support_access_request_events`
--
ALTER TABLE `support_access_request_events`
  ADD CONSTRAINT `support_access_event_request_fk` FOREIGN KEY (`support_access_request_id`) REFERENCES `support_access_requests` (`id`),
  ADD CONSTRAINT `support_access_request_events_actor_admin_id_foreign` FOREIGN KEY (`actor_admin_id`) REFERENCES `super_admins` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `support_tickets`
--
ALTER TABLE `support_tickets`
  ADD CONSTRAINT `support_tickets_assigned_admin_id_foreign` FOREIGN KEY (`assigned_admin_id`) REFERENCES `super_admins` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `support_tickets_created_by_user_id_foreign` FOREIGN KEY (`created_by_user_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `support_tickets_restaurant_id_foreign` FOREIGN KEY (`restaurant_id`) REFERENCES `restaurants` (`id`);

--
-- Constraints for table `support_ticket_messages`
--
ALTER TABLE `support_ticket_messages`
  ADD CONSTRAINT `support_ticket_messages_author_super_admin_id_foreign` FOREIGN KEY (`author_super_admin_id`) REFERENCES `super_admins` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `support_ticket_messages_author_user_id_foreign` FOREIGN KEY (`author_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `support_ticket_messages_support_ticket_id_foreign` FOREIGN KEY (`support_ticket_id`) REFERENCES `support_tickets` (`id`);

--
-- Constraints for table `support_ticket_status_history`
--
ALTER TABLE `support_ticket_status_history`
  ADD CONSTRAINT `support_ticket_status_history_actor_super_admin_id_foreign` FOREIGN KEY (`actor_super_admin_id`) REFERENCES `super_admins` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `support_ticket_status_history_actor_user_id_foreign` FOREIGN KEY (`actor_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `support_ticket_status_history_support_ticket_id_foreign` FOREIGN KEY (`support_ticket_id`) REFERENCES `support_tickets` (`id`);

--
-- Constraints for table `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `users_restaurant_id_foreign` FOREIGN KEY (`restaurant_id`) REFERENCES `restaurants` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `vendors`
--
ALTER TABLE `vendors`
  ADD CONSTRAINT `vendors_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `vendors_restaurant_id_foreign` FOREIGN KEY (`restaurant_id`) REFERENCES `restaurants` (`id`);

--
-- Constraints for table `vendor_bills`
--
ALTER TABLE `vendor_bills`
  ADD CONSTRAINT `vendor_bills_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `vendor_bills_goods_receipt_id_foreign` FOREIGN KEY (`goods_receipt_id`) REFERENCES `vendor_goods_receipts` (`id`),
  ADD CONSTRAINT `vendor_bills_posted_by_foreign` FOREIGN KEY (`posted_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `vendor_bills_purchase_order_id_foreign` FOREIGN KEY (`purchase_order_id`) REFERENCES `vendor_purchase_orders` (`id`),
  ADD CONSTRAINT `vendor_bills_restaurant_id_foreign` FOREIGN KEY (`restaurant_id`) REFERENCES `restaurants` (`id`),
  ADD CONSTRAINT `vendor_bills_vendor_id_foreign` FOREIGN KEY (`vendor_id`) REFERENCES `vendors` (`id`);

--
-- Constraints for table `vendor_bill_items`
--
ALTER TABLE `vendor_bill_items`
  ADD CONSTRAINT `vendor_bill_items_restaurant_id_foreign` FOREIGN KEY (`restaurant_id`) REFERENCES `restaurants` (`id`),
  ADD CONSTRAINT `vendor_bill_items_vendor_bill_id_foreign` FOREIGN KEY (`vendor_bill_id`) REFERENCES `vendor_bills` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `vendor_financial_adjustments`
--
ALTER TABLE `vendor_financial_adjustments`
  ADD CONSTRAINT `vendor_financial_adjustments_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `vendor_financial_adjustments_restaurant_id_foreign` FOREIGN KEY (`restaurant_id`) REFERENCES `restaurants` (`id`),
  ADD CONSTRAINT `vendor_financial_adjustments_vendor_id_foreign` FOREIGN KEY (`vendor_id`) REFERENCES `vendors` (`id`);

--
-- Constraints for table `vendor_goods_receipts`
--
ALTER TABLE `vendor_goods_receipts`
  ADD CONSTRAINT `vendor_goods_receipts_purchase_order_id_foreign` FOREIGN KEY (`purchase_order_id`) REFERENCES `vendor_purchase_orders` (`id`),
  ADD CONSTRAINT `vendor_goods_receipts_received_by_foreign` FOREIGN KEY (`received_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `vendor_goods_receipts_restaurant_id_foreign` FOREIGN KEY (`restaurant_id`) REFERENCES `restaurants` (`id`),
  ADD CONSTRAINT `vendor_goods_receipts_vendor_id_foreign` FOREIGN KEY (`vendor_id`) REFERENCES `vendors` (`id`);

--
-- Constraints for table `vendor_goods_receipt_items`
--
ALTER TABLE `vendor_goods_receipt_items`
  ADD CONSTRAINT `vendor_goods_receipt_items_goods_receipt_id_foreign` FOREIGN KEY (`goods_receipt_id`) REFERENCES `vendor_goods_receipts` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `vendor_goods_receipt_items_purchase_order_item_id_foreign` FOREIGN KEY (`purchase_order_item_id`) REFERENCES `vendor_purchase_order_items` (`id`),
  ADD CONSTRAINT `vendor_goods_receipt_items_restaurant_id_foreign` FOREIGN KEY (`restaurant_id`) REFERENCES `restaurants` (`id`);

--
-- Constraints for table `vendor_payments`
--
ALTER TABLE `vendor_payments`
  ADD CONSTRAINT `vendor_payments_recorded_by_foreign` FOREIGN KEY (`recorded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `vendor_payments_restaurant_id_foreign` FOREIGN KEY (`restaurant_id`) REFERENCES `restaurants` (`id`),
  ADD CONSTRAINT `vendor_payments_reverses_payment_id_foreign` FOREIGN KEY (`reverses_payment_id`) REFERENCES `vendor_payments` (`id`),
  ADD CONSTRAINT `vendor_payments_vendor_id_foreign` FOREIGN KEY (`vendor_id`) REFERENCES `vendors` (`id`);

--
-- Constraints for table `vendor_payment_allocations`
--
ALTER TABLE `vendor_payment_allocations`
  ADD CONSTRAINT `vendor_payment_allocations_restaurant_id_foreign` FOREIGN KEY (`restaurant_id`) REFERENCES `restaurants` (`id`),
  ADD CONSTRAINT `vendor_payment_allocations_vendor_bill_id_foreign` FOREIGN KEY (`vendor_bill_id`) REFERENCES `vendor_bills` (`id`),
  ADD CONSTRAINT `vendor_payment_allocations_vendor_payment_id_foreign` FOREIGN KEY (`vendor_payment_id`) REFERENCES `vendor_payments` (`id`);

--
-- Constraints for table `vendor_purchase_orders`
--
ALTER TABLE `vendor_purchase_orders`
  ADD CONSTRAINT `vendor_purchase_orders_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `vendor_purchase_orders_restaurant_id_foreign` FOREIGN KEY (`restaurant_id`) REFERENCES `restaurants` (`id`),
  ADD CONSTRAINT `vendor_purchase_orders_vendor_id_foreign` FOREIGN KEY (`vendor_id`) REFERENCES `vendors` (`id`);

--
-- Constraints for table `vendor_purchase_order_items`
--
ALTER TABLE `vendor_purchase_order_items`
  ADD CONSTRAINT `vendor_purchase_order_items_purchase_order_id_foreign` FOREIGN KEY (`purchase_order_id`) REFERENCES `vendor_purchase_orders` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `vendor_purchase_order_items_restaurant_id_foreign` FOREIGN KEY (`restaurant_id`) REFERENCES `restaurants` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
