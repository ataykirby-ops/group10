-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Apr 16, 2026 at 08:06 AM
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
-- Database: `cavite_auto_dss`
--

-- --------------------------------------------------------

--
-- Table structure for table `app_business_events`
--

CREATE TABLE `app_business_events` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `module` varchar(50) NOT NULL,
  `entity_type` varchar(50) NOT NULL,
  `entity_id` varchar(64) NOT NULL,
  `event_type` varchar(80) NOT NULL,
  `status` varchar(50) DEFAULT NULL,
  `customer_id` int(11) DEFAULT NULL,
  `shop_id` int(11) DEFAULT NULL,
  `actor_user_id` int(11) DEFAULT NULL,
  `payload_json` longtext DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `app_business_events`
--

INSERT INTO `app_business_events` (`id`, `module`, `entity_type`, `entity_id`, `event_type`, `status`, `customer_id`, `shop_id`, `actor_user_id`, `payload_json`, `created_at`) VALUES
(1, 'commerce', 'order', '29', 'order.created', 'pending', 22, NULL, NULL, '{\"id\":29,\"order_number\":\"ORD-20260409-155033-49999B\",\"customer_id\":22,\"shop_id\":null,\"status\":\"pending\",\"total_amount\":5240,\"subtotal\":4500,\"tax\":540,\"shipping\":200}', '2026-04-09 13:50:34'),
(2, 'commerce', 'order', '29', 'order.status_changed', 'confirmed', 22, NULL, 21, '{\"id\":29,\"order_number\":\"ORD-20260409-155033-49999B\",\"customer_id\":22,\"shop_id\":null,\"order_date\":\"2026-04-09 21:50:33\",\"delivery_date\":null,\"delivery_address\":\"Blk 2 Lot 40 Westwood 1, General Trias\",\"total_amount\":\"5240.00\",\"payment_method\":\"cash_on_delivery\",\"payment_status\":\"pending\",\"status\":\"confirmed\",\"notes\":\"dsa\",\"created_by\":null,\"assigned_staff_id\":null,\"updated_at\":\"2026-04-09 15:50:49\",\"approved_at\":\"2026-04-09 15:50:49\",\"shipped_at\":null,\"cancelled_at\":null,\"cancel_reason\":null,\"delivery_status\":\"pending\",\"approved_by\":null,\"requires_approval\":1}', '2026-04-09 13:50:49'),
(3, 'commerce', 'order', '29', 'order.status_changed', 'processing', 22, NULL, 21, '{\"id\":29,\"order_number\":\"ORD-20260409-155033-49999B\",\"customer_id\":22,\"shop_id\":null,\"order_date\":\"2026-04-09 21:50:33\",\"delivery_date\":null,\"delivery_address\":\"Blk 2 Lot 40 Westwood 1, General Trias\",\"total_amount\":\"5240.00\",\"payment_method\":\"cash_on_delivery\",\"payment_status\":\"pending\",\"status\":\"processing\",\"notes\":\"dsa\",\"created_by\":null,\"assigned_staff_id\":null,\"updated_at\":\"2026-04-09 15:50:51\",\"approved_at\":\"2026-04-09 15:50:49\",\"shipped_at\":null,\"cancelled_at\":null,\"cancel_reason\":null,\"delivery_status\":\"pending\",\"approved_by\":null,\"requires_approval\":1}', '2026-04-09 13:50:51'),
(4, 'commerce', 'order', '29', 'order.status_changed', 'ready_for_pickup', 22, NULL, 21, '{\"id\":29,\"order_number\":\"ORD-20260409-155033-49999B\",\"customer_id\":22,\"shop_id\":null,\"order_date\":\"2026-04-09 21:50:33\",\"delivery_date\":null,\"delivery_address\":\"Blk 2 Lot 40 Westwood 1, General Trias\",\"total_amount\":\"5240.00\",\"payment_method\":\"cash_on_delivery\",\"payment_status\":\"pending\",\"status\":\"ready_for_pickup\",\"notes\":\"dsa\",\"created_by\":null,\"assigned_staff_id\":null,\"updated_at\":\"2026-04-09 15:50:52\",\"approved_at\":\"2026-04-09 15:50:49\",\"shipped_at\":\"2026-04-09 15:50:52\",\"cancelled_at\":null,\"cancel_reason\":null,\"delivery_status\":\"pending\",\"approved_by\":null,\"requires_approval\":1}', '2026-04-09 13:50:52'),
(5, 'commerce', 'order', '29', 'order.status_changed', 'completed', 22, NULL, 21, '{\"id\":29,\"order_number\":\"ORD-20260409-155033-49999B\",\"customer_id\":22,\"shop_id\":null,\"order_date\":\"2026-04-09 21:50:33\",\"delivery_date\":\"2026-04-09 15:50:53\",\"delivery_address\":\"Blk 2 Lot 40 Westwood 1, General Trias\",\"total_amount\":\"5240.00\",\"payment_method\":\"cash_on_delivery\",\"payment_status\":\"pending\",\"status\":\"completed\",\"notes\":\"dsa\",\"created_by\":null,\"assigned_staff_id\":null,\"updated_at\":\"2026-04-09 15:50:53\",\"approved_at\":\"2026-04-09 15:50:49\",\"shipped_at\":\"2026-04-09 15:50:52\",\"cancelled_at\":null,\"cancel_reason\":null,\"delivery_status\":\"pending\",\"approved_by\":null,\"requires_approval\":1}', '2026-04-09 13:50:53'),
(6, 'commerce', 'order', '33', 'order.status_changed', 'ready_for_pickup', 1, 3, 21, '{\"id\":33,\"order_number\":\"ORD-20260412-215452-B1C6FA\",\"customer_id\":1,\"shop_id\":3,\"order_date\":\"2026-04-13 00:00:00\",\"delivery_date\":\"2026-04-13 00:00:00\",\"delivery_address\":null,\"total_amount\":\"1954.00\",\"payment_method\":\"cash\",\"payment_status\":\"pending\",\"status\":\"ready_for_pickup\",\"notes\":\"\",\"created_by\":null,\"assigned_staff_id\":null,\"updated_at\":\"2026-04-13 06:36:00\",\"approved_at\":null,\"shipped_at\":\"2026-04-13 06:36:00\",\"cancelled_at\":\"2026-04-12 21:54:52\",\"cancel_reason\":null,\"delivery_status\":\"pending\",\"approved_by\":null,\"requires_approval\":1}', '2026-04-13 04:36:00'),
(7, 'commerce', 'order', '46', 'order.created', 'pending', 29, NULL, NULL, '{\"id\":46,\"order_number\":\"ORD-20260413-075710-DE7975\",\"customer_id\":29,\"shop_id\":null,\"status\":\"pending\",\"total_amount\":592,\"subtotal\":350,\"tax\":42,\"shipping\":200}', '2026-04-13 05:57:10'),
(8, 'service', 'booking', '31', 'booking.created', 'created', 29, 1, NULL, '{\"id\":31,\"status\":\"created\",\"customer_id\":29,\"shop_id\":1,\"service_id\":1,\"booking_date\":\"2026-04-14\",\"booking_time\":\"10:00\",\"estimated_cost\":\"500.00\"}', '2026-04-13 06:00:01'),
(9, 'commerce', 'order', '47', 'order.created', 'pending', 29, NULL, NULL, '{\"id\":47,\"order_number\":\"ORD-20260413-080415-D96772\",\"customer_id\":29,\"shop_id\":null,\"status\":\"pending\",\"total_amount\":592,\"subtotal\":350,\"tax\":42,\"shipping\":200}', '2026-04-13 06:04:15');

-- --------------------------------------------------------

--
-- Table structure for table `app_notifications`
--

CREATE TABLE `app_notifications` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `recipient_user_id` int(11) DEFAULT NULL,
  `recipient_customer_id` int(11) DEFAULT NULL,
  `recipient_tenant_id` int(11) DEFAULT NULL,
  `event_type` varchar(64) NOT NULL,
  `title` varchar(150) NOT NULL,
  `message` varchar(500) NOT NULL,
  `entity_type` varchar(64) DEFAULT NULL,
  `entity_id` varchar(64) DEFAULT NULL,
  `payload_json` longtext DEFAULT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `read_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `app_notifications`
--

INSERT INTO `app_notifications` (`id`, `recipient_user_id`, `recipient_customer_id`, `recipient_tenant_id`, `event_type`, `title`, `message`, `entity_type`, `entity_id`, `payload_json`, `is_read`, `created_at`, `read_at`) VALUES
(1, 1, NULL, NULL, 'inventory.low_stock', 'Low Stock: Tire 185/65 R15', 'Tire 185/65 R15 has 7 units remaining (min: 12). Reorder recommended.', 'supply', '5', NULL, 0, '2026-04-09 11:54:50', NULL),
(2, 2, NULL, NULL, 'inventory.low_stock', 'Low Stock: Tire 185/65 R15', 'Tire 185/65 R15 has 7 units remaining (min: 12). Reorder recommended.', 'supply', '5', NULL, 0, '2026-04-09 11:54:50', NULL),
(3, 1, NULL, NULL, 'inventory.low_stock', 'Low Stock: Tire 185/65 R15', 'Tire 185/65 R15 has 6 units remaining (min: 12). Reorder recommended.', 'supply', '5', NULL, 0, '2026-04-09 12:01:22', NULL),
(4, 2, NULL, NULL, 'inventory.low_stock', 'Low Stock: Tire 185/65 R15', 'Tire 185/65 R15 has 6 units remaining (min: 12). Reorder recommended.', 'supply', '5', NULL, 0, '2026-04-09 12:01:22', NULL),
(5, 1, NULL, NULL, 'test', 'Test', 'CRUD test notification', NULL, NULL, NULL, 1, '2026-04-09 12:01:22', '2026-04-09 20:01:22'),
(7, 1, NULL, NULL, 'inventory.low_stock', 'Low Stock: Tire 185/65 R15', 'Tire 185/65 R15 has 5 units remaining (min: 12). Reorder recommended.', 'supply', '5', NULL, 0, '2026-04-09 12:17:13', NULL),
(8, 2, NULL, NULL, 'inventory.low_stock', 'Low Stock: Tire 185/65 R15', 'Tire 185/65 R15 has 5 units remaining (min: 12). Reorder recommended.', 'supply', '5', NULL, 0, '2026-04-09 12:17:13', NULL),
(10, 1, NULL, NULL, 'test', 'Test', 'CRUD test notification', NULL, NULL, NULL, 1, '2026-04-09 12:20:21', '2026-04-09 20:48:38'),
(13, 0, NULL, NULL, 'test', 'Test', 'CRUD test notification', NULL, NULL, NULL, 1, '2026-04-09 13:03:42', '2026-04-09 21:03:42'),
(14, 2, NULL, NULL, 'inventory.low_stock', 'Low Stock: Brake Pads (Front)', 'Brake Pads (Front) has 9 units remaining (min: 10). Reorder recommended.', 'supply', '3', NULL, 0, '2026-04-09 13:04:02', NULL),
(15, 2, NULL, NULL, 'test', 'Test', 'CRUD test notification', NULL, NULL, NULL, 1, '2026-04-09 13:04:02', '2026-04-09 21:04:02'),
(17, 2, NULL, NULL, 'inventory.low_stock', 'Low Stock: Brake Pads (Front)', 'Brake Pads (Front) has 8 units remaining (min: 10). Reorder recommended.', 'supply', '3', NULL, 0, '2026-04-09 13:06:22', NULL),
(18, 2, NULL, NULL, 'inventory.low_stock', 'Low Stock: Brake Pads (Front)', 'Brake Pads (Front) has 7 units remaining (min: 10). Reorder recommended.', 'supply', '3', NULL, 0, '2026-04-09 13:06:28', NULL),
(19, 2, NULL, NULL, 'test', 'Test', 'CRUD test notification', NULL, NULL, NULL, 1, '2026-04-09 13:06:28', '2026-04-09 21:06:28'),
(21, 2, NULL, NULL, 'inventory.low_stock', 'Low Stock: Brake Pads (Front)', 'Brake Pads (Front) has 6 units remaining (min: 10). Reorder recommended.', 'supply', '3', NULL, 0, '2026-04-09 13:21:32', NULL),
(22, 2, NULL, NULL, 'inventory.low_stock', 'Low Stock: Brake Pads (Front)', 'Brake Pads (Front) has 5 units remaining (min: 10). Reorder recommended.', 'supply', '3', NULL, 0, '2026-04-09 13:21:37', NULL),
(23, 2, NULL, NULL, 'test', 'Test', 'CRUD test notification', NULL, NULL, NULL, 1, '2026-04-09 13:21:37', '2026-04-09 21:21:37'),
(24, 2, NULL, NULL, 'inventory.low_stock', 'Low Stock: Car Battery 1SM', 'Car Battery 1SM has 4 units remaining (min: 5). Reorder recommended.', 'supply', '4', NULL, 0, '2026-04-09 13:50:34', NULL),
(25, 21, NULL, NULL, 'inventory.low_stock', 'Low Stock: Car Battery 1SM', 'Car Battery 1SM has 4 units remaining (min: 5). Reorder recommended.', 'supply', '4', NULL, 0, '2026-04-09 13:50:34', NULL),
(26, 2, NULL, NULL, 'order.created', 'New product order', 'A customer placed a new product order.', 'order', '29', '{\"id\":29,\"order_number\":\"ORD-20260409-155033-49999B\",\"customer_id\":22,\"shop_id\":null,\"status\":\"pending\",\"total_amount\":5240,\"subtotal\":4500,\"tax\":540,\"shipping\":200}', 0, '2026-04-09 13:50:34', NULL),
(27, 3, NULL, NULL, 'order.created', 'New product order', 'A customer placed a new product order.', 'order', '29', '{\"id\":29,\"order_number\":\"ORD-20260409-155033-49999B\",\"customer_id\":22,\"shop_id\":null,\"status\":\"pending\",\"total_amount\":5240,\"subtotal\":4500,\"tax\":540,\"shipping\":200}', 0, '2026-04-09 13:50:34', NULL),
(28, 5, NULL, NULL, 'order.created', 'New product order', 'A customer placed a new product order.', 'order', '29', '{\"id\":29,\"order_number\":\"ORD-20260409-155033-49999B\",\"customer_id\":22,\"shop_id\":null,\"status\":\"pending\",\"total_amount\":5240,\"subtotal\":4500,\"tax\":540,\"shipping\":200}', 0, '2026-04-09 13:50:34', NULL),
(29, 6, NULL, NULL, 'order.created', 'New product order', 'A customer placed a new product order.', 'order', '29', '{\"id\":29,\"order_number\":\"ORD-20260409-155033-49999B\",\"customer_id\":22,\"shop_id\":null,\"status\":\"pending\",\"total_amount\":5240,\"subtotal\":4500,\"tax\":540,\"shipping\":200}', 0, '2026-04-09 13:50:34', NULL),
(30, 21, NULL, NULL, 'order.created', 'New product order', 'A customer placed a new product order.', 'order', '29', '{\"id\":29,\"order_number\":\"ORD-20260409-155033-49999B\",\"customer_id\":22,\"shop_id\":null,\"status\":\"pending\",\"total_amount\":5240,\"subtotal\":4500,\"tax\":540,\"shipping\":200}', 0, '2026-04-09 13:50:34', NULL),
(31, NULL, 22, NULL, 'order.status_changed', 'Order status updated', 'Your order is now confirmed.', 'order', '29', '{\"order_id\":29,\"status\":\"confirmed\"}', 0, '2026-04-09 13:50:49', NULL),
(32, NULL, 22, NULL, 'order.status_changed', 'Order status updated', 'Your order is now processing.', 'order', '29', '{\"order_id\":29,\"status\":\"processing\"}', 0, '2026-04-09 13:50:51', NULL),
(33, NULL, 22, NULL, 'order.status_changed', 'Order status updated', 'Your order is now ready for pickup.', 'order', '29', '{\"order_id\":29,\"status\":\"ready_for_pickup\"}', 0, '2026-04-09 13:50:52', NULL),
(34, NULL, 22, NULL, 'order.status_changed', 'Order status updated', 'Your order is now completed.', 'order', '29', '{\"order_id\":29,\"status\":\"completed\"}', 0, '2026-04-09 13:50:53', NULL),
(35, NULL, 1, NULL, 'order.status_changed', 'Order status updated', 'Your order is now ready for pickup.', 'order', '33', '{\"order_id\":33,\"status\":\"ready_for_pickup\"}', 0, '2026-04-13 04:36:00', NULL),
(37, 21, NULL, NULL, 'test', 'Test', 'CRUD test notification', NULL, NULL, NULL, 1, '2026-04-13 04:51:18', '2026-04-13 12:51:18'),
(38, 21, NULL, NULL, 'test', 'Test', 'CRUD test notification', NULL, NULL, NULL, 1, '2026-04-13 04:54:41', '2026-04-13 12:54:41'),
(41, 21, NULL, NULL, 'test', 'Test', 'CRUD test notification', NULL, NULL, NULL, 1, '2026-04-13 05:54:21', '2026-04-13 13:54:21'),
(42, 2, NULL, NULL, 'order.created', 'New product order', 'A customer placed a new product order.', 'order', '46', '{\"id\":46,\"order_number\":\"ORD-20260413-075710-DE7975\",\"customer_id\":29,\"shop_id\":null,\"status\":\"pending\",\"total_amount\":592,\"subtotal\":350,\"tax\":42,\"shipping\":200}', 0, '2026-04-13 05:57:10', NULL),
(43, 3, NULL, NULL, 'order.created', 'New product order', 'A customer placed a new product order.', 'order', '46', '{\"id\":46,\"order_number\":\"ORD-20260413-075710-DE7975\",\"customer_id\":29,\"shop_id\":null,\"status\":\"pending\",\"total_amount\":592,\"subtotal\":350,\"tax\":42,\"shipping\":200}', 0, '2026-04-13 05:57:10', NULL),
(44, 5, NULL, NULL, 'order.created', 'New product order', 'A customer placed a new product order.', 'order', '46', '{\"id\":46,\"order_number\":\"ORD-20260413-075710-DE7975\",\"customer_id\":29,\"shop_id\":null,\"status\":\"pending\",\"total_amount\":592,\"subtotal\":350,\"tax\":42,\"shipping\":200}', 0, '2026-04-13 05:57:10', NULL),
(45, 6, NULL, NULL, 'order.created', 'New product order', 'A customer placed a new product order.', 'order', '46', '{\"id\":46,\"order_number\":\"ORD-20260413-075710-DE7975\",\"customer_id\":29,\"shop_id\":null,\"status\":\"pending\",\"total_amount\":592,\"subtotal\":350,\"tax\":42,\"shipping\":200}', 0, '2026-04-13 05:57:10', NULL),
(46, 21, NULL, NULL, 'order.created', 'New product order', 'A customer placed a new product order.', 'order', '46', '{\"id\":46,\"order_number\":\"ORD-20260413-075710-DE7975\",\"customer_id\":29,\"shop_id\":null,\"status\":\"pending\",\"total_amount\":592,\"subtotal\":350,\"tax\":42,\"shipping\":200}', 0, '2026-04-13 05:57:10', NULL),
(47, 22, NULL, NULL, 'order.created', 'New product order', 'A customer placed a new product order.', 'order', '46', '{\"id\":46,\"order_number\":\"ORD-20260413-075710-DE7975\",\"customer_id\":29,\"shop_id\":null,\"status\":\"pending\",\"total_amount\":592,\"subtotal\":350,\"tax\":42,\"shipping\":200}', 0, '2026-04-13 05:57:10', NULL),
(48, 30, NULL, NULL, 'order.created', 'New product order', 'A customer placed a new product order.', 'order', '46', '{\"id\":46,\"order_number\":\"ORD-20260413-075710-DE7975\",\"customer_id\":29,\"shop_id\":null,\"status\":\"pending\",\"total_amount\":592,\"subtotal\":350,\"tax\":42,\"shipping\":200}', 0, '2026-04-13 05:57:10', NULL),
(49, 31, NULL, NULL, 'order.created', 'New product order', 'A customer placed a new product order.', 'order', '46', '{\"id\":46,\"order_number\":\"ORD-20260413-075710-DE7975\",\"customer_id\":29,\"shop_id\":null,\"status\":\"pending\",\"total_amount\":592,\"subtotal\":350,\"tax\":42,\"shipping\":200}', 0, '2026-04-13 05:57:10', NULL),
(50, 34, NULL, NULL, 'order.created', 'New product order', 'A customer placed a new product order.', 'order', '46', '{\"id\":46,\"order_number\":\"ORD-20260413-075710-DE7975\",\"customer_id\":29,\"shop_id\":null,\"status\":\"pending\",\"total_amount\":592,\"subtotal\":350,\"tax\":42,\"shipping\":200}', 0, '2026-04-13 05:57:10', NULL),
(51, 21, NULL, NULL, 'booking.created', 'New service booking', 'A customer submitted a new service booking request.', 'booking', '31', '{\"booking_id\":31,\"shop_id\":1,\"customer_id\":29,\"service_id\":1,\"booking_date\":\"2026-04-14\",\"booking_time\":\"10:00\"}', 0, '2026-04-13 06:00:01', NULL),
(52, 30, NULL, NULL, 'booking.created', 'New service booking', 'A customer submitted a new service booking request.', 'booking', '31', '{\"booking_id\":31,\"shop_id\":1,\"customer_id\":29,\"service_id\":1,\"booking_date\":\"2026-04-14\",\"booking_time\":\"10:00\"}', 0, '2026-04-13 06:00:01', NULL),
(53, 31, NULL, NULL, 'booking.created', 'New service booking', 'A customer submitted a new service booking request.', 'booking', '31', '{\"booking_id\":31,\"shop_id\":1,\"customer_id\":29,\"service_id\":1,\"booking_date\":\"2026-04-14\",\"booking_time\":\"10:00\"}', 0, '2026-04-13 06:00:01', NULL),
(54, 2, NULL, NULL, 'order.created', 'New product order', 'A customer placed a new product order.', 'order', '47', '{\"id\":47,\"order_number\":\"ORD-20260413-080415-D96772\",\"customer_id\":29,\"shop_id\":null,\"status\":\"pending\",\"total_amount\":592,\"subtotal\":350,\"tax\":42,\"shipping\":200}', 0, '2026-04-13 06:04:15', NULL),
(55, 3, NULL, NULL, 'order.created', 'New product order', 'A customer placed a new product order.', 'order', '47', '{\"id\":47,\"order_number\":\"ORD-20260413-080415-D96772\",\"customer_id\":29,\"shop_id\":null,\"status\":\"pending\",\"total_amount\":592,\"subtotal\":350,\"tax\":42,\"shipping\":200}', 0, '2026-04-13 06:04:15', NULL),
(56, 5, NULL, NULL, 'order.created', 'New product order', 'A customer placed a new product order.', 'order', '47', '{\"id\":47,\"order_number\":\"ORD-20260413-080415-D96772\",\"customer_id\":29,\"shop_id\":null,\"status\":\"pending\",\"total_amount\":592,\"subtotal\":350,\"tax\":42,\"shipping\":200}', 0, '2026-04-13 06:04:15', NULL),
(57, 6, NULL, NULL, 'order.created', 'New product order', 'A customer placed a new product order.', 'order', '47', '{\"id\":47,\"order_number\":\"ORD-20260413-080415-D96772\",\"customer_id\":29,\"shop_id\":null,\"status\":\"pending\",\"total_amount\":592,\"subtotal\":350,\"tax\":42,\"shipping\":200}', 0, '2026-04-13 06:04:15', NULL),
(58, 21, NULL, NULL, 'order.created', 'New product order', 'A customer placed a new product order.', 'order', '47', '{\"id\":47,\"order_number\":\"ORD-20260413-080415-D96772\",\"customer_id\":29,\"shop_id\":null,\"status\":\"pending\",\"total_amount\":592,\"subtotal\":350,\"tax\":42,\"shipping\":200}', 0, '2026-04-13 06:04:15', NULL),
(59, 22, NULL, NULL, 'order.created', 'New product order', 'A customer placed a new product order.', 'order', '47', '{\"id\":47,\"order_number\":\"ORD-20260413-080415-D96772\",\"customer_id\":29,\"shop_id\":null,\"status\":\"pending\",\"total_amount\":592,\"subtotal\":350,\"tax\":42,\"shipping\":200}', 0, '2026-04-13 06:04:15', NULL),
(60, 30, NULL, NULL, 'order.created', 'New product order', 'A customer placed a new product order.', 'order', '47', '{\"id\":47,\"order_number\":\"ORD-20260413-080415-D96772\",\"customer_id\":29,\"shop_id\":null,\"status\":\"pending\",\"total_amount\":592,\"subtotal\":350,\"tax\":42,\"shipping\":200}', 0, '2026-04-13 06:04:15', NULL),
(61, 31, NULL, NULL, 'order.created', 'New product order', 'A customer placed a new product order.', 'order', '47', '{\"id\":47,\"order_number\":\"ORD-20260413-080415-D96772\",\"customer_id\":29,\"shop_id\":null,\"status\":\"pending\",\"total_amount\":592,\"subtotal\":350,\"tax\":42,\"shipping\":200}', 0, '2026-04-13 06:04:15', NULL),
(62, 34, NULL, NULL, 'order.created', 'New product order', 'A customer placed a new product order.', 'order', '47', '{\"id\":47,\"order_number\":\"ORD-20260413-080415-D96772\",\"customer_id\":29,\"shop_id\":null,\"status\":\"pending\",\"total_amount\":592,\"subtotal\":350,\"tax\":42,\"shipping\":200}', 0, '2026-04-13 06:04:15', NULL),
(63, 21, NULL, NULL, 'test', 'Test', 'CRUD test notification', NULL, NULL, NULL, 1, '2026-04-13 06:04:46', '2026-04-13 14:04:46'),
(65, 2, NULL, NULL, 'review.reported', 'Review reported', 'A customer review was reported for moderation (fake).', 'review', '22', '{\"review_id\":22,\"reason\":\"fake\",\"reporter_type\":\"customer\",\"reporter_id\":1,\"supply_id\":1}', 0, '2026-04-15 15:02:25', NULL),
(66, 3, NULL, NULL, 'review.reported', 'Review reported', 'A customer review was reported for moderation (fake).', 'review', '22', '{\"review_id\":22,\"reason\":\"fake\",\"reporter_type\":\"customer\",\"reporter_id\":1,\"supply_id\":1}', 0, '2026-04-15 15:02:25', NULL),
(67, 5, NULL, NULL, 'review.reported', 'Review reported', 'A customer review was reported for moderation (fake).', 'review', '22', '{\"review_id\":22,\"reason\":\"fake\",\"reporter_type\":\"customer\",\"reporter_id\":1,\"supply_id\":1}', 0, '2026-04-15 15:02:25', NULL),
(68, 6, NULL, NULL, 'review.reported', 'Review reported', 'A customer review was reported for moderation (fake).', 'review', '22', '{\"review_id\":22,\"reason\":\"fake\",\"reporter_type\":\"customer\",\"reporter_id\":1,\"supply_id\":1}', 0, '2026-04-15 15:02:25', NULL),
(69, 21, NULL, NULL, 'review.reported', 'Review reported', 'A customer review was reported for moderation (fake).', 'review', '22', '{\"review_id\":22,\"reason\":\"fake\",\"reporter_type\":\"customer\",\"reporter_id\":1,\"supply_id\":1}', 0, '2026-04-15 15:02:25', NULL),
(70, 22, NULL, NULL, 'review.reported', 'Review reported', 'A customer review was reported for moderation (fake).', 'review', '22', '{\"review_id\":22,\"reason\":\"fake\",\"reporter_type\":\"customer\",\"reporter_id\":1,\"supply_id\":1}', 0, '2026-04-15 15:02:25', NULL),
(71, 30, NULL, NULL, 'review.reported', 'Review reported', 'A customer review was reported for moderation (fake).', 'review', '22', '{\"review_id\":22,\"reason\":\"fake\",\"reporter_type\":\"customer\",\"reporter_id\":1,\"supply_id\":1}', 0, '2026-04-15 15:02:25', NULL),
(72, 31, NULL, NULL, 'review.reported', 'Review reported', 'A customer review was reported for moderation (fake).', 'review', '22', '{\"review_id\":22,\"reason\":\"fake\",\"reporter_type\":\"customer\",\"reporter_id\":1,\"supply_id\":1}', 0, '2026-04-15 15:02:25', NULL),
(73, 34, NULL, NULL, 'review.reported', 'Review reported', 'A customer review was reported for moderation (fake).', 'review', '22', '{\"review_id\":22,\"reason\":\"fake\",\"reporter_type\":\"customer\",\"reporter_id\":1,\"supply_id\":1}', 0, '2026-04-15 15:02:25', NULL),
(74, 2, NULL, NULL, 'review.reported', 'Review reported', 'A customer review was reported for moderation (fake).', 'review', '23', '{\"review_id\":23,\"reason\":\"fake\",\"reporter_type\":\"customer\",\"reporter_id\":1,\"supply_id\":1}', 0, '2026-04-15 15:02:54', NULL),
(75, 3, NULL, NULL, 'review.reported', 'Review reported', 'A customer review was reported for moderation (fake).', 'review', '23', '{\"review_id\":23,\"reason\":\"fake\",\"reporter_type\":\"customer\",\"reporter_id\":1,\"supply_id\":1}', 0, '2026-04-15 15:02:54', NULL),
(76, 5, NULL, NULL, 'review.reported', 'Review reported', 'A customer review was reported for moderation (fake).', 'review', '23', '{\"review_id\":23,\"reason\":\"fake\",\"reporter_type\":\"customer\",\"reporter_id\":1,\"supply_id\":1}', 0, '2026-04-15 15:02:54', NULL),
(77, 6, NULL, NULL, 'review.reported', 'Review reported', 'A customer review was reported for moderation (fake).', 'review', '23', '{\"review_id\":23,\"reason\":\"fake\",\"reporter_type\":\"customer\",\"reporter_id\":1,\"supply_id\":1}', 0, '2026-04-15 15:02:54', NULL),
(78, 21, NULL, NULL, 'review.reported', 'Review reported', 'A customer review was reported for moderation (fake).', 'review', '23', '{\"review_id\":23,\"reason\":\"fake\",\"reporter_type\":\"customer\",\"reporter_id\":1,\"supply_id\":1}', 0, '2026-04-15 15:02:54', NULL),
(79, 22, NULL, NULL, 'review.reported', 'Review reported', 'A customer review was reported for moderation (fake).', 'review', '23', '{\"review_id\":23,\"reason\":\"fake\",\"reporter_type\":\"customer\",\"reporter_id\":1,\"supply_id\":1}', 0, '2026-04-15 15:02:54', NULL),
(80, 30, NULL, NULL, 'review.reported', 'Review reported', 'A customer review was reported for moderation (fake).', 'review', '23', '{\"review_id\":23,\"reason\":\"fake\",\"reporter_type\":\"customer\",\"reporter_id\":1,\"supply_id\":1}', 0, '2026-04-15 15:02:54', NULL),
(81, 31, NULL, NULL, 'review.reported', 'Review reported', 'A customer review was reported for moderation (fake).', 'review', '23', '{\"review_id\":23,\"reason\":\"fake\",\"reporter_type\":\"customer\",\"reporter_id\":1,\"supply_id\":1}', 0, '2026-04-15 15:02:54', NULL),
(82, 34, NULL, NULL, 'review.reported', 'Review reported', 'A customer review was reported for moderation (fake).', 'review', '23', '{\"review_id\":23,\"reason\":\"fake\",\"reporter_type\":\"customer\",\"reporter_id\":1,\"supply_id\":1}', 0, '2026-04-15 15:02:54', NULL),
(83, NULL, 1, NULL, 'review.removed', 'Review updated', 'Your review was removed after moderation review.', 'review', '23', '{\"review_id\":23,\"supply_id\":1,\"note\":\"Automated moderation remove action.\"}', 0, '2026-04-15 15:02:54', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `attendance_records`
--

CREATE TABLE `attendance_records` (
  `id` int(11) NOT NULL,
  `employee_id` int(11) NOT NULL,
  `check_in` timestamp NULL DEFAULT NULL,
  `check_out` timestamp NULL DEFAULT NULL,
  `work_date` date DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `audit_logs`
--

CREATE TABLE `audit_logs` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `action` varchar(100) NOT NULL,
  `table_name` varchar(100) DEFAULT NULL,
  `record_id` int(11) DEFAULT NULL,
  `old_values` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`old_values`)),
  `new_values` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`new_values`)),
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `audit_logs`
--

INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `table_name`, `record_id`, `old_values`, `new_values`, `ip_address`, `user_agent`, `created_at`) VALUES
(1, 5, 'LOGOUT', 'users', NULL, NULL, NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-04-09 09:14:30'),
(2, NULL, 'LOGOUT', 'users', NULL, NULL, NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-04-09 09:36:01'),
(3, 6, 'LOGOUT', 'users', NULL, NULL, NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-04-09 09:36:08'),
(5, NULL, 'booking.created', 'bookings', 1, NULL, '{\"customer_id\":1,\"shop_id\":1,\"service_id\":1,\"booking_date\":\"2026-04-12\",\"booking_time\":\"10:00\",\"status\":\"pending\",\"estimated_cost\":500,\"notes\":\"Integration test booking\",\"service_location\":\"in_shop\",\"updated_at\":\"2026-04-09 13:10:11\"}', '127.0.0.1', 'BusinessLogicTest/1.0', '2026-04-09 11:10:11'),
(7, NULL, 'booking.created', 'bookings', 2, NULL, '{\"customer_id\":1,\"shop_id\":1,\"service_id\":1,\"booking_date\":\"2026-04-12\",\"booking_time\":\"10:00\",\"status\":\"pending\",\"estimated_cost\":500,\"notes\":\"Integration test booking\",\"service_location\":\"in_shop\",\"updated_at\":\"2026-04-09 13:16:55\"}', '127.0.0.1', 'BusinessLogicTest/1.0', '2026-04-09 11:16:55'),
(8, NULL, 'order.created', 'orders', 7, NULL, '{\"customer_id\":1,\"total_amount\":1954,\"order_number\":\"ORD-20260409-131655-839C5A\",\"shop_id\":null,\"delivery_status\":\"pending\",\"payment_status\":\"pending\",\"payment_method\":\"cash\"}', '127.0.0.1', 'BusinessLogicTest/1.0', '2026-04-09 11:16:55'),
(10, NULL, 'order.created', 'orders', 8, NULL, '{\"customer_id\":1,\"total_amount\":1954,\"order_number\":\"ORD-20260409-131735-AD321D\",\"shop_id\":null,\"delivery_status\":\"pending\",\"payment_status\":\"pending\",\"payment_method\":\"cash\"}', '127.0.0.1', 'Test', '2026-04-09 11:17:35'),
(12, NULL, 'booking.created', 'bookings', 3, NULL, '{\"customer_id\":1,\"shop_id\":1,\"service_id\":1,\"booking_date\":\"2026-04-12\",\"booking_time\":\"10:00\",\"status\":\"pending\",\"estimated_cost\":500,\"notes\":\"Integration test booking\",\"service_location\":\"in_shop\",\"updated_at\":\"2026-04-09 13:17:52\"}', '127.0.0.1', 'BusinessLogicTest/1.0', '2026-04-09 11:17:52'),
(13, NULL, 'order.created', 'orders', 9, NULL, '{\"customer_id\":1,\"total_amount\":1954,\"order_number\":\"ORD-20260409-131752-1456B1\",\"shop_id\":null,\"delivery_status\":\"pending\",\"payment_status\":\"pending\",\"payment_method\":\"cash\"}', '127.0.0.1', 'BusinessLogicTest/1.0', '2026-04-09 11:17:52'),
(14, NULL, 'order.status_changed', 'orders', 9, '{\"status\":\"pending\"}', '{\"status\":\"processing\"}', '127.0.0.1', 'BusinessLogicTest/1.0', '2026-04-09 11:17:52'),
(15, NULL, 'order.status_changed', 'orders', 9, '{\"status\":\"processing\"}', '{\"status\":\"cancelled\"}', '127.0.0.1', 'BusinessLogicTest/1.0', '2026-04-09 11:17:52'),
(17, NULL, 'booking.created', 'bookings', 6, NULL, '{\"customer_id\":1,\"shop_id\":1,\"service_id\":1,\"booking_date\":\"2026-04-19\",\"booking_time\":\"11:00\",\"status\":\"pending\",\"estimated_cost\":500,\"notes\":\"CRUD test booking\",\"service_location\":\"in_shop\",\"updated_at\":\"2026-04-09 13:54:50\"}', '127.0.0.1', 'CRUDTest/1.0', '2026-04-09 11:54:50'),
(18, NULL, 'order.created', 'orders', 10, NULL, '{\"customer_id\":1,\"total_amount\":6472,\"order_number\":\"ORD-20260409-135450-00578B\",\"shop_id\":null,\"delivery_status\":\"pending\",\"payment_status\":\"pending\",\"payment_method\":\"cash_on_delivery\",\"delivery_address\":\"123 Test Street, Imus\",\"notes\":\"CRUD test order\"}', '127.0.0.1', 'CRUDTest/1.0', '2026-04-09 11:54:50'),
(19, NULL, 'order.status_changed', 'orders', 10, '{\"status\":\"pending\"}', '{\"status\":\"confirmed\"}', '127.0.0.1', 'CRUDTest/1.0', '2026-04-09 11:54:50'),
(20, NULL, 'order.status_changed', 'orders', 10, '{\"status\":\"confirmed\"}', '{\"status\":\"processing\"}', '127.0.0.1', 'CRUDTest/1.0', '2026-04-09 11:54:50'),
(21, NULL, 'order.status_changed', 'orders', 10, '{\"status\":\"processing\"}', '{\"status\":\"completed\"}', '127.0.0.1', 'CRUDTest/1.0', '2026-04-09 11:54:50'),
(23, NULL, 'booking.status_changed', 'bookings', 6, '{\"status\":\"pending\"}', '{\"status\":\"approved\"}', '127.0.0.1', 'CRUDTest/1.0', '2026-04-09 12:01:22'),
(24, NULL, 'booking.status_changed', 'bookings', 6, '{\"status\":\"approved\"}', '{\"status\":\"scheduled\"}', '127.0.0.1', 'CRUDTest/1.0', '2026-04-09 12:01:22'),
(25, NULL, 'booking.status_changed', 'bookings', 6, '{\"status\":\"scheduled\"}', '{\"status\":\"in_progress\"}', '127.0.0.1', 'CRUDTest/1.0', '2026-04-09 12:01:22'),
(26, NULL, 'booking.status_changed', 'bookings', 6, '{\"status\":\"in_progress\"}', '{\"status\":\"completed\"}', '127.0.0.1', 'CRUDTest/1.0', '2026-04-09 12:01:22'),
(27, NULL, 'order.created', 'orders', 11, NULL, '{\"customer_id\":1,\"total_amount\":3784,\"order_number\":\"ORD-20260409-140122-086891\",\"shop_id\":null,\"delivery_status\":\"pending\",\"payment_status\":\"pending\",\"payment_method\":\"cash_on_delivery\",\"delivery_address\":\"123 Test Street, Imus\",\"notes\":\"CRUD test order\"}', '127.0.0.1', 'CRUDTest/1.0', '2026-04-09 12:01:22'),
(28, NULL, 'order.status_changed', 'orders', 11, '{\"status\":\"pending\"}', '{\"status\":\"confirmed\"}', '127.0.0.1', 'CRUDTest/1.0', '2026-04-09 12:01:22'),
(29, NULL, 'order.status_changed', 'orders', 11, '{\"status\":\"confirmed\"}', '{\"status\":\"processing\"}', '127.0.0.1', 'CRUDTest/1.0', '2026-04-09 12:01:22'),
(30, NULL, 'order.status_changed', 'orders', 11, '{\"status\":\"processing\"}', '{\"status\":\"completed\"}', '127.0.0.1', 'CRUDTest/1.0', '2026-04-09 12:01:22'),
(33, NULL, 'booking.created', 'bookings', 7, NULL, '{\"customer_id\":1,\"shop_id\":1,\"service_id\":1,\"booking_date\":\"2026-04-24\",\"booking_time\":\"14:00\",\"status\":\"pending\",\"estimated_cost\":500,\"notes\":\"SQL lifecycle test\",\"service_location\":\"in_shop\",\"updated_at\":\"2026-04-09 14:17:13\"}', '127.0.0.1', 'SQLTest/1.0', '2026-04-09 12:17:13'),
(34, NULL, 'booking.status_changed', 'bookings', 7, '{\"status\":\"pending\"}', '{\"status\":\"approved\"}', '127.0.0.1', 'SQLTest/1.0', '2026-04-09 12:17:13'),
(35, NULL, 'booking.status_changed', 'bookings', 7, '{\"status\":\"approved\"}', '{\"status\":\"scheduled\"}', '127.0.0.1', 'SQLTest/1.0', '2026-04-09 12:17:13'),
(36, NULL, 'booking.status_changed', 'bookings', 7, '{\"status\":\"scheduled\"}', '{\"status\":\"in_progress\"}', '127.0.0.1', 'SQLTest/1.0', '2026-04-09 12:17:13'),
(37, NULL, 'booking.status_changed', 'bookings', 7, '{\"status\":\"in_progress\"}', '{\"status\":\"completed\"}', '127.0.0.1', 'SQLTest/1.0', '2026-04-09 12:17:13'),
(38, NULL, 'order.created', 'orders', 13, NULL, '{\"customer_id\":1,\"total_amount\":3684,\"order_number\":\"ORD-20260409-141713-F5D7F9\",\"shop_id\":null,\"delivery_status\":\"pending\",\"payment_status\":\"pending\",\"payment_method\":\"cash_on_delivery\",\"delivery_address\":\"123 SQL Test St\",\"notes\":\"SQL test order\"}', '127.0.0.1', 'SQLTest/1.0', '2026-04-09 12:17:13'),
(40, NULL, 'booking.created', 'bookings', 8, NULL, '{\"customer_id\":1,\"shop_id\":1,\"service_id\":1,\"booking_date\":\"2026-04-24\",\"booking_time\":\"14:00\",\"status\":\"pending\",\"estimated_cost\":500,\"notes\":\"SQL lifecycle test\",\"service_location\":\"in_shop\",\"updated_at\":\"2026-04-09 14:20:10\"}', '127.0.0.1', 'SQLTest/1.0', '2026-04-09 12:20:10'),
(41, NULL, 'booking.status_changed', 'bookings', 8, '{\"status\":\"pending\"}', '{\"status\":\"approved\"}', '127.0.0.1', 'SQLTest/1.0', '2026-04-09 12:20:10'),
(42, NULL, 'booking.status_changed', 'bookings', 8, '{\"status\":\"approved\"}', '{\"status\":\"scheduled\"}', '127.0.0.1', 'SQLTest/1.0', '2026-04-09 12:20:10'),
(43, NULL, 'booking.status_changed', 'bookings', 8, '{\"status\":\"scheduled\"}', '{\"status\":\"in_progress\"}', '127.0.0.1', 'SQLTest/1.0', '2026-04-09 12:20:10'),
(44, NULL, 'booking.status_changed', 'bookings', 8, '{\"status\":\"in_progress\"}', '{\"status\":\"completed\"}', '127.0.0.1', 'SQLTest/1.0', '2026-04-09 12:20:10'),
(45, NULL, 'order.created', 'orders', 15, NULL, '{\"customer_id\":1,\"total_amount\":1444,\"order_number\":\"ORD-20260409-142010-7E4BA1\",\"shop_id\":null,\"delivery_status\":\"pending\",\"payment_status\":\"pending\",\"payment_method\":\"cash_on_delivery\",\"delivery_address\":\"123 SQL Test St\",\"notes\":\"SQL test order\"}', '127.0.0.1', 'SQLTest/1.0', '2026-04-09 12:20:10'),
(46, NULL, 'booking.created', 'bookings', 9, NULL, '{\"customer_id\":1,\"shop_id\":1,\"service_id\":1,\"booking_date\":\"2026-04-19\",\"booking_time\":\"11:00\",\"status\":\"pending\",\"estimated_cost\":500,\"notes\":\"CRUD test booking\",\"service_location\":\"in_shop\",\"updated_at\":\"2026-04-09 14:20:20\"}', '127.0.0.1', 'CRUDTest/1.0', '2026-04-09 12:20:20'),
(47, NULL, 'booking.status_changed', 'bookings', 9, '{\"status\":\"pending\"}', '{\"status\":\"approved\"}', '127.0.0.1', 'CRUDTest/1.0', '2026-04-09 12:20:20'),
(48, NULL, 'booking.status_changed', 'bookings', 9, '{\"status\":\"approved\"}', '{\"status\":\"scheduled\"}', '127.0.0.1', 'CRUDTest/1.0', '2026-04-09 12:20:20'),
(49, NULL, 'booking.status_changed', 'bookings', 9, '{\"status\":\"scheduled\"}', '{\"status\":\"in_progress\"}', '127.0.0.1', 'CRUDTest/1.0', '2026-04-09 12:20:20'),
(50, NULL, 'booking.status_changed', 'bookings', 9, '{\"status\":\"in_progress\"}', '{\"status\":\"completed\"}', '127.0.0.1', 'CRUDTest/1.0', '2026-04-09 12:20:20'),
(51, NULL, 'order.created', 'orders', 16, NULL, '{\"customer_id\":1,\"total_amount\":1544,\"order_number\":\"ORD-20260409-142020-F5C2D1\",\"shop_id\":null,\"delivery_status\":\"pending\",\"payment_status\":\"pending\",\"payment_method\":\"cash_on_delivery\",\"delivery_address\":\"123 Test Street, Imus\",\"notes\":\"CRUD test order\"}', '127.0.0.1', 'CRUDTest/1.0', '2026-04-09 12:20:20'),
(52, NULL, 'order.status_changed', 'orders', 16, '{\"status\":\"pending\"}', '{\"status\":\"confirmed\"}', '127.0.0.1', 'CRUDTest/1.0', '2026-04-09 12:20:20'),
(53, NULL, 'order.status_changed', 'orders', 16, '{\"status\":\"confirmed\"}', '{\"status\":\"processing\"}', '127.0.0.1', 'CRUDTest/1.0', '2026-04-09 12:20:20'),
(54, NULL, 'order.status_changed', 'orders', 16, '{\"status\":\"processing\"}', '{\"status\":\"completed\"}', '127.0.0.1', 'CRUDTest/1.0', '2026-04-09 12:20:21'),
(63, 2, 'booking.created', 'bookings', 11, NULL, '{\"customer_id\":1,\"shop_id\":1,\"service_id\":1,\"booking_date\":\"2026-04-24\",\"booking_time\":\"14:00\",\"status\":\"pending\",\"estimated_cost\":500,\"notes\":\"SQL lifecycle test\",\"service_location\":\"in_shop\",\"updated_at\":\"2026-04-09 15:03:35\"}', '127.0.0.1', 'SQLTest/1.0', '2026-04-09 13:03:35'),
(64, 2, 'booking.status_changed', 'bookings', 11, '{\"status\":\"pending\"}', '{\"status\":\"approved\"}', '127.0.0.1', 'SQLTest/1.0', '2026-04-09 13:03:35'),
(65, 2, 'booking.status_changed', 'bookings', 11, '{\"status\":\"approved\"}', '{\"status\":\"scheduled\"}', '127.0.0.1', 'SQLTest/1.0', '2026-04-09 13:03:35'),
(66, 2, 'booking.status_changed', 'bookings', 11, '{\"status\":\"scheduled\"}', '{\"status\":\"in_progress\"}', '127.0.0.1', 'SQLTest/1.0', '2026-04-09 13:03:35'),
(67, 2, 'booking.status_changed', 'bookings', 11, '{\"status\":\"in_progress\"}', '{\"status\":\"completed\"}', '127.0.0.1', 'SQLTest/1.0', '2026-04-09 13:03:35'),
(68, 2, 'order.created', 'orders', 20, NULL, '{\"customer_id\":1,\"total_amount\":2788,\"order_number\":\"ORD-20260409-150335-F884B3\",\"shop_id\":null,\"delivery_status\":\"pending\",\"payment_status\":\"pending\",\"payment_method\":\"cash_on_delivery\",\"delivery_address\":\"123 SQL Test St\",\"notes\":\"SQL test order\"}', '127.0.0.1', 'SQLTest/1.0', '2026-04-09 13:03:35'),
(75, 2, 'booking.created', 'bookings', 13, NULL, '{\"customer_id\":1,\"shop_id\":1,\"service_id\":1,\"booking_date\":\"2026-04-19\",\"booking_time\":\"11:00\",\"status\":\"pending\",\"estimated_cost\":500,\"notes\":\"CRUD test booking\",\"service_location\":\"in_shop\",\"updated_at\":\"2026-04-09 15:04:01\"}', '127.0.0.1', 'CRUDTest/1.0', '2026-04-09 13:04:01'),
(76, 2, 'booking.status_changed', 'bookings', 13, '{\"status\":\"pending\"}', '{\"status\":\"approved\"}', '127.0.0.1', 'CRUDTest/1.0', '2026-04-09 13:04:01'),
(77, 2, 'booking.status_changed', 'bookings', 13, '{\"status\":\"approved\"}', '{\"status\":\"scheduled\"}', '127.0.0.1', 'CRUDTest/1.0', '2026-04-09 13:04:01'),
(78, 2, 'booking.status_changed', 'bookings', 13, '{\"status\":\"scheduled\"}', '{\"status\":\"in_progress\"}', '127.0.0.1', 'CRUDTest/1.0', '2026-04-09 13:04:02'),
(79, 2, 'booking.status_changed', 'bookings', 13, '{\"status\":\"in_progress\"}', '{\"status\":\"completed\"}', '127.0.0.1', 'CRUDTest/1.0', '2026-04-09 13:04:02'),
(80, 2, 'order.created', 'orders', 22, NULL, '{\"customer_id\":1,\"total_amount\":2888,\"order_number\":\"ORD-20260409-150402-F1C485\",\"shop_id\":null,\"delivery_status\":\"pending\",\"payment_status\":\"pending\",\"payment_method\":\"cash_on_delivery\",\"delivery_address\":\"123 Test Street, Imus\",\"notes\":\"CRUD test order\"}', '127.0.0.1', 'CRUDTest/1.0', '2026-04-09 13:04:02'),
(81, 2, 'order.status_changed', 'orders', 22, '{\"status\":\"pending\"}', '{\"status\":\"confirmed\"}', '127.0.0.1', 'CRUDTest/1.0', '2026-04-09 13:04:02'),
(82, 2, 'order.status_changed', 'orders', 22, '{\"status\":\"confirmed\"}', '{\"status\":\"processing\"}', '127.0.0.1', 'CRUDTest/1.0', '2026-04-09 13:04:02'),
(83, 2, 'order.status_changed', 'orders', 22, '{\"status\":\"processing\"}', '{\"status\":\"completed\"}', '127.0.0.1', 'CRUDTest/1.0', '2026-04-09 13:04:02'),
(86, 2, 'booking.created', 'bookings', 14, NULL, '{\"customer_id\":1,\"shop_id\":1,\"service_id\":1,\"booking_date\":\"2026-04-24\",\"booking_time\":\"14:00\",\"status\":\"pending\",\"estimated_cost\":500,\"notes\":\"SQL lifecycle test\",\"service_location\":\"in_shop\",\"updated_at\":\"2026-04-09 15:06:22\"}', '127.0.0.1', 'SQLTest/1.0', '2026-04-09 13:06:22'),
(87, 2, 'booking.status_changed', 'bookings', 14, '{\"status\":\"pending\"}', '{\"status\":\"approved\"}', '127.0.0.1', 'SQLTest/1.0', '2026-04-09 13:06:22'),
(88, 2, 'booking.status_changed', 'bookings', 14, '{\"status\":\"approved\"}', '{\"status\":\"scheduled\"}', '127.0.0.1', 'SQLTest/1.0', '2026-04-09 13:06:22'),
(89, 2, 'booking.status_changed', 'bookings', 14, '{\"status\":\"scheduled\"}', '{\"status\":\"in_progress\"}', '127.0.0.1', 'SQLTest/1.0', '2026-04-09 13:06:22'),
(90, 2, 'booking.status_changed', 'bookings', 14, '{\"status\":\"in_progress\"}', '{\"status\":\"completed\"}', '127.0.0.1', 'SQLTest/1.0', '2026-04-09 13:06:22'),
(91, 2, 'order.created', 'orders', 24, NULL, '{\"customer_id\":1,\"total_amount\":1444,\"order_number\":\"ORD-20260409-150622-78EA6E\",\"shop_id\":null,\"delivery_status\":\"pending\",\"payment_status\":\"pending\",\"payment_method\":\"cash_on_delivery\",\"delivery_address\":\"123 SQL Test St\",\"notes\":\"SQL test order\"}', '127.0.0.1', 'SQLTest/1.0', '2026-04-09 13:06:22'),
(92, 2, 'booking.created', 'bookings', 15, NULL, '{\"customer_id\":1,\"shop_id\":1,\"service_id\":1,\"booking_date\":\"2026-04-19\",\"booking_time\":\"11:00\",\"status\":\"pending\",\"estimated_cost\":500,\"notes\":\"CRUD test booking\",\"service_location\":\"in_shop\",\"updated_at\":\"2026-04-09 15:06:28\"}', '127.0.0.1', 'CRUDTest/1.0', '2026-04-09 13:06:28'),
(93, 2, 'booking.status_changed', 'bookings', 15, '{\"status\":\"pending\"}', '{\"status\":\"approved\"}', '127.0.0.1', 'CRUDTest/1.0', '2026-04-09 13:06:28'),
(94, 2, 'booking.status_changed', 'bookings', 15, '{\"status\":\"approved\"}', '{\"status\":\"scheduled\"}', '127.0.0.1', 'CRUDTest/1.0', '2026-04-09 13:06:28'),
(95, 2, 'booking.status_changed', 'bookings', 15, '{\"status\":\"scheduled\"}', '{\"status\":\"in_progress\"}', '127.0.0.1', 'CRUDTest/1.0', '2026-04-09 13:06:28'),
(96, 2, 'booking.status_changed', 'bookings', 15, '{\"status\":\"in_progress\"}', '{\"status\":\"completed\"}', '127.0.0.1', 'CRUDTest/1.0', '2026-04-09 13:06:28'),
(97, 2, 'order.created', 'orders', 25, NULL, '{\"customer_id\":1,\"total_amount\":1544,\"order_number\":\"ORD-20260409-150628-9BE566\",\"shop_id\":null,\"delivery_status\":\"pending\",\"payment_status\":\"pending\",\"payment_method\":\"cash_on_delivery\",\"delivery_address\":\"123 Test Street, Imus\",\"notes\":\"CRUD test order\"}', '127.0.0.1', 'CRUDTest/1.0', '2026-04-09 13:06:28'),
(98, 2, 'order.status_changed', 'orders', 25, '{\"status\":\"pending\"}', '{\"status\":\"confirmed\"}', '127.0.0.1', 'CRUDTest/1.0', '2026-04-09 13:06:28'),
(99, 2, 'order.status_changed', 'orders', 25, '{\"status\":\"confirmed\"}', '{\"status\":\"processing\"}', '127.0.0.1', 'CRUDTest/1.0', '2026-04-09 13:06:28'),
(100, 2, 'order.status_changed', 'orders', 25, '{\"status\":\"processing\"}', '{\"status\":\"completed\"}', '127.0.0.1', 'CRUDTest/1.0', '2026-04-09 13:06:28'),
(103, 2, 'booking.created', 'bookings', 16, NULL, '{\"customer_id\":1,\"shop_id\":1,\"service_id\":1,\"booking_date\":\"2026-04-24\",\"booking_time\":\"14:00\",\"status\":\"pending\",\"estimated_cost\":500,\"notes\":\"SQL lifecycle test\",\"service_location\":\"in_shop\",\"updated_at\":\"2026-04-09 15:21:32\"}', '127.0.0.1', 'SQLTest/1.0', '2026-04-09 13:21:32'),
(104, 2, 'booking.status_changed', 'bookings', 16, '{\"status\":\"pending\"}', '{\"status\":\"approved\"}', '127.0.0.1', 'SQLTest/1.0', '2026-04-09 13:21:32'),
(105, 2, 'booking.status_changed', 'bookings', 16, '{\"status\":\"approved\"}', '{\"status\":\"scheduled\"}', '127.0.0.1', 'SQLTest/1.0', '2026-04-09 13:21:32'),
(106, 2, 'booking.status_changed', 'bookings', 16, '{\"status\":\"scheduled\"}', '{\"status\":\"in_progress\"}', '127.0.0.1', 'SQLTest/1.0', '2026-04-09 13:21:32'),
(107, 2, 'booking.status_changed', 'bookings', 16, '{\"status\":\"in_progress\"}', '{\"status\":\"completed\"}', '127.0.0.1', 'SQLTest/1.0', '2026-04-09 13:21:32'),
(108, 2, 'order.created', 'orders', 27, NULL, '{\"customer_id\":1,\"total_amount\":1444,\"order_number\":\"ORD-20260409-152132-D3E51F\",\"shop_id\":null,\"delivery_status\":\"pending\",\"payment_status\":\"pending\",\"payment_method\":\"cash_on_delivery\",\"delivery_address\":\"123 SQL Test St\",\"notes\":\"SQL test order\"}', '127.0.0.1', 'SQLTest/1.0', '2026-04-09 13:21:32'),
(109, 2, 'booking.created', 'bookings', 17, NULL, '{\"customer_id\":1,\"shop_id\":1,\"service_id\":1,\"booking_date\":\"2026-04-19\",\"booking_time\":\"11:00\",\"status\":\"pending\",\"estimated_cost\":500,\"notes\":\"CRUD test booking\",\"service_location\":\"in_shop\",\"updated_at\":\"2026-04-09 15:21:37\"}', '127.0.0.1', 'CRUDTest/1.0', '2026-04-09 13:21:37'),
(110, 2, 'booking.status_changed', 'bookings', 17, '{\"status\":\"pending\"}', '{\"status\":\"approved\"}', '127.0.0.1', 'CRUDTest/1.0', '2026-04-09 13:21:37'),
(111, 2, 'booking.status_changed', 'bookings', 17, '{\"status\":\"approved\"}', '{\"status\":\"scheduled\"}', '127.0.0.1', 'CRUDTest/1.0', '2026-04-09 13:21:37'),
(112, 2, 'booking.status_changed', 'bookings', 17, '{\"status\":\"scheduled\"}', '{\"status\":\"in_progress\"}', '127.0.0.1', 'CRUDTest/1.0', '2026-04-09 13:21:37'),
(113, 2, 'booking.status_changed', 'bookings', 17, '{\"status\":\"in_progress\"}', '{\"status\":\"completed\"}', '127.0.0.1', 'CRUDTest/1.0', '2026-04-09 13:21:37'),
(114, 2, 'order.created', 'orders', 28, NULL, '{\"customer_id\":1,\"total_amount\":1544,\"order_number\":\"ORD-20260409-152137-A2BC13\",\"shop_id\":null,\"delivery_status\":\"pending\",\"payment_status\":\"pending\",\"payment_method\":\"cash_on_delivery\",\"delivery_address\":\"123 Test Street, Imus\",\"notes\":\"CRUD test order\"}', '127.0.0.1', 'CRUDTest/1.0', '2026-04-09 13:21:37'),
(115, 2, 'order.status_changed', 'orders', 28, '{\"status\":\"pending\"}', '{\"status\":\"confirmed\"}', '127.0.0.1', 'CRUDTest/1.0', '2026-04-09 13:21:37'),
(116, 2, 'order.status_changed', 'orders', 28, '{\"status\":\"confirmed\"}', '{\"status\":\"processing\"}', '127.0.0.1', 'CRUDTest/1.0', '2026-04-09 13:21:37'),
(117, 2, 'order.status_changed', 'orders', 28, '{\"status\":\"processing\"}', '{\"status\":\"completed\"}', '127.0.0.1', 'CRUDTest/1.0', '2026-04-09 13:21:37'),
(119, 2, '2', 'test_bind_fix', 0, NULL, '{\"old\":\"data\"}', '127.0.0.1', 'test', '2026-04-09 13:22:29'),
(123, 21, 'order.status_changed', 'orders', 29, '{\"status\":\"pending\"}', '{\"status\":\"confirmed\"}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-04-09 13:50:49'),
(124, 21, 'update', 'orders', 29, '{\"status\":\"pending\"}', '{\"status\":\"confirmed\"}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-04-09 13:50:49'),
(125, 21, 'order.status_changed', 'orders', 29, '{\"status\":\"confirmed\"}', '{\"status\":\"processing\"}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-04-09 13:50:51'),
(126, 21, 'update', 'orders', 29, '{\"status\":\"confirmed\"}', '{\"status\":\"processing\"}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-04-09 13:50:51'),
(127, 21, 'order.status_changed', 'orders', 29, '{\"status\":\"processing\"}', '{\"status\":\"ready_for_pickup\"}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-04-09 13:50:52'),
(128, 21, 'update', 'orders', 29, '{\"status\":\"processing\"}', '{\"status\":\"ready_for_pickup\"}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-04-09 13:50:52'),
(129, 21, 'order.status_changed', 'orders', 29, '{\"status\":\"ready_for_pickup\"}', '{\"status\":\"completed\"}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-04-09 13:50:53'),
(130, 21, 'update', 'orders', 29, '{\"status\":\"ready_for_pickup\"}', '{\"status\":\"completed\"}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-04-09 13:50:53'),
(131, 21, 'LOGOUT', 'users', NULL, NULL, NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-04-09 17:09:49'),
(132, 22, 'LOGOUT', 'users', NULL, NULL, NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-04-09 17:15:29'),
(140, 21, 'booking.created', 'bookings', 20, NULL, '{\"customer_id\":1,\"shop_id\":1,\"service_id\":1,\"booking_date\":\"2026-04-15\",\"booking_time\":\"10:00\",\"status\":\"pending\",\"estimated_cost\":500,\"notes\":\"Integration test booking\",\"service_location\":\"in_shop\",\"updated_at\":\"2026-04-12 21:54:21\"}', '127.0.0.1', 'BusinessLogicTest/1.0', '2026-04-12 19:54:21'),
(141, 21, 'order.created', 'orders', 32, NULL, '{\"customer_id\":1,\"total_amount\":1954,\"order_number\":\"ORD-20260412-215421-9CE55C\",\"shop_id\":null,\"delivery_status\":\"pending\",\"payment_status\":\"pending\",\"payment_method\":\"cash\"}', '127.0.0.1', 'BusinessLogicTest/1.0', '2026-04-12 19:54:21'),
(142, 21, 'order.status_changed', 'orders', 32, '{\"status\":\"pending\"}', '{\"status\":\"processing\"}', '127.0.0.1', 'BusinessLogicTest/1.0', '2026-04-12 19:54:21'),
(143, 21, 'order.status_changed', 'orders', 32, '{\"status\":\"processing\"}', '{\"status\":\"cancelled\"}', '127.0.0.1', 'BusinessLogicTest/1.0', '2026-04-12 19:54:21'),
(146, 21, 'booking.created', 'bookings', 21, NULL, '{\"customer_id\":1,\"shop_id\":1,\"service_id\":1,\"booking_date\":\"2026-04-15\",\"booking_time\":\"10:00\",\"status\":\"pending\",\"estimated_cost\":500,\"notes\":\"Integration test booking\",\"service_location\":\"in_shop\",\"updated_at\":\"2026-04-12 21:54:52\"}', '127.0.0.1', 'BusinessLogicTest/1.0', '2026-04-12 19:54:52'),
(147, 21, 'order.created', 'orders', 33, NULL, '{\"customer_id\":1,\"total_amount\":1954,\"order_number\":\"ORD-20260412-215452-B1C6FA\",\"shop_id\":null,\"delivery_status\":\"pending\",\"payment_status\":\"pending\",\"payment_method\":\"cash\"}', '127.0.0.1', 'BusinessLogicTest/1.0', '2026-04-12 19:54:52'),
(148, 21, 'order.status_changed', 'orders', 33, '{\"status\":\"pending\"}', '{\"status\":\"processing\"}', '127.0.0.1', 'BusinessLogicTest/1.0', '2026-04-12 19:54:52'),
(149, 21, 'order.status_changed', 'orders', 33, '{\"status\":\"processing\"}', '{\"status\":\"cancelled\"}', '127.0.0.1', 'BusinessLogicTest/1.0', '2026-04-12 19:54:52'),
(151, 21, 'LOGOUT', 'users', NULL, NULL, NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '2026-04-13 04:31:10'),
(152, 22, 'LOGOUT', 'users', NULL, NULL, NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '2026-04-13 04:31:21'),
(153, 21, 'update', 'orders', 33, NULL, '{\"order_number\":\"ORD-20260412-215452-B1C6FA\"}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '2026-04-13 04:35:28'),
(154, 21, 'order.status_changed', 'orders', 33, '{\"status\":\"confirmed\"}', '{\"status\":\"ready_for_pickup\"}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '2026-04-13 04:36:00'),
(155, 21, 'update', 'orders', 33, '{\"status\":\"confirmed\"}', '{\"status\":\"ready_for_pickup\"}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '2026-04-13 04:36:00'),
(157, 21, 'booking.created', 'bookings', 22, NULL, '{\"customer_id\":1,\"shop_id\":1,\"service_id\":1,\"booking_date\":\"2026-04-16\",\"booking_time\":\"10:00\",\"status\":\"pending\",\"estimated_cost\":500,\"notes\":\"Integration test booking\",\"service_location\":\"in_shop\",\"updated_at\":\"2026-04-13 06:50:57\"}', '127.0.0.1', 'BusinessLogicTest/1.0', '2026-04-13 04:50:57'),
(158, 21, 'order.created', 'orders', 34, NULL, '{\"customer_id\":1,\"total_amount\":1954,\"order_number\":\"ORD-20260413-065057-E0C445\",\"shop_id\":null,\"delivery_status\":\"pending\",\"payment_status\":\"pending\",\"payment_method\":\"cash\"}', '127.0.0.1', 'BusinessLogicTest/1.0', '2026-04-13 04:50:57'),
(159, 21, 'order.status_changed', 'orders', 34, '{\"status\":\"pending\"}', '{\"status\":\"processing\"}', '127.0.0.1', 'BusinessLogicTest/1.0', '2026-04-13 04:50:57'),
(160, 21, 'order.status_changed', 'orders', 34, '{\"status\":\"processing\"}', '{\"status\":\"cancelled\"}', '127.0.0.1', 'BusinessLogicTest/1.0', '2026-04-13 04:50:57'),
(163, 21, 'booking.created', 'bookings', 23, NULL, '{\"customer_id\":1,\"shop_id\":1,\"service_id\":1,\"booking_date\":\"2026-04-23\",\"booking_time\":\"11:00\",\"status\":\"pending\",\"estimated_cost\":500,\"notes\":\"CRUD test booking\",\"service_location\":\"in_shop\",\"updated_at\":\"2026-04-13 06:51:18\"}', '127.0.0.1', 'CRUDTest/1.0', '2026-04-13 04:51:18'),
(164, 21, 'booking.status_changed', 'bookings', 23, '{\"status\":\"pending\"}', '{\"status\":\"approved\"}', '127.0.0.1', 'CRUDTest/1.0', '2026-04-13 04:51:18'),
(165, 21, 'booking.status_changed', 'bookings', 23, '{\"status\":\"approved\"}', '{\"status\":\"scheduled\"}', '127.0.0.1', 'CRUDTest/1.0', '2026-04-13 04:51:18'),
(166, 21, 'booking.status_changed', 'bookings', 23, '{\"status\":\"scheduled\"}', '{\"status\":\"in_progress\"}', '127.0.0.1', 'CRUDTest/1.0', '2026-04-13 04:51:18'),
(167, 21, 'booking.created', 'bookings', 24, NULL, '{\"customer_id\":1,\"shop_id\":1,\"service_id\":1,\"booking_date\":\"2026-04-28\",\"booking_time\":\"14:00\",\"status\":\"pending\",\"estimated_cost\":500,\"notes\":\"SQL lifecycle test\",\"service_location\":\"in_shop\",\"updated_at\":\"2026-04-13 06:51:18\"}', '127.0.0.1', 'SQLTest/1.0', '2026-04-13 04:51:18'),
(168, 21, 'booking.status_changed', 'bookings', 24, '{\"status\":\"pending\"}', '{\"status\":\"approved\"}', '127.0.0.1', 'SQLTest/1.0', '2026-04-13 04:51:18'),
(169, 21, 'booking.status_changed', 'bookings', 24, '{\"status\":\"approved\"}', '{\"status\":\"scheduled\"}', '127.0.0.1', 'SQLTest/1.0', '2026-04-13 04:51:18'),
(170, 21, 'booking.status_changed', 'bookings', 24, '{\"status\":\"scheduled\"}', '{\"status\":\"in_progress\"}', '127.0.0.1', 'SQLTest/1.0', '2026-04-13 04:51:18'),
(171, 21, 'booking.status_changed', 'bookings', 23, '{\"status\":\"in_progress\"}', '{\"status\":\"completed\"}', '127.0.0.1', 'CRUDTest/1.0', '2026-04-13 04:51:18'),
(172, 21, 'booking.status_changed', 'bookings', 24, '{\"status\":\"in_progress\"}', '{\"status\":\"completed\"}', '127.0.0.1', 'SQLTest/1.0', '2026-04-13 04:51:18'),
(173, 21, 'order.created', 'orders', 36, NULL, '{\"customer_id\":1,\"total_amount\":704,\"order_number\":\"ORD-20260413-065118-E6AD9F\",\"shop_id\":null,\"delivery_status\":\"pending\",\"payment_status\":\"pending\",\"payment_method\":\"cash_on_delivery\",\"delivery_address\":\"123 Test Street, Imus\",\"notes\":\"CRUD test order\"}', '127.0.0.1', 'CRUDTest/1.0', '2026-04-13 04:51:18'),
(174, 21, 'order.status_changed', 'orders', 36, '{\"status\":\"pending\"}', '{\"status\":\"confirmed\"}', '127.0.0.1', 'CRUDTest/1.0', '2026-04-13 04:51:18'),
(175, 21, 'order.created', 'orders', 37, NULL, '{\"customer_id\":1,\"total_amount\":1108,\"order_number\":\"ORD-20260413-065118-248682\",\"shop_id\":null,\"delivery_status\":\"pending\",\"payment_status\":\"pending\",\"payment_method\":\"cash_on_delivery\",\"delivery_address\":\"123 SQL Test St\",\"notes\":\"SQL test order\"}', '127.0.0.1', 'SQLTest/1.0', '2026-04-13 04:51:18'),
(176, 21, 'order.status_changed', 'orders', 36, '{\"status\":\"confirmed\"}', '{\"status\":\"processing\"}', '127.0.0.1', 'CRUDTest/1.0', '2026-04-13 04:51:18'),
(177, 21, 'order.status_changed', 'orders', 36, '{\"status\":\"processing\"}', '{\"status\":\"completed\"}', '127.0.0.1', 'CRUDTest/1.0', '2026-04-13 04:51:18'),
(180, 21, 'booking.created', 'bookings', 25, NULL, '{\"customer_id\":1,\"shop_id\":1,\"service_id\":1,\"booking_date\":\"2026-04-16\",\"booking_time\":\"10:00\",\"status\":\"pending\",\"estimated_cost\":500,\"notes\":\"Integration test booking\",\"service_location\":\"in_shop\",\"updated_at\":\"2026-04-13 06:54:37\"}', '127.0.0.1', 'BusinessLogicTest/1.0', '2026-04-13 04:54:37'),
(181, 21, 'order.created', 'orders', 38, NULL, '{\"customer_id\":1,\"total_amount\":1954,\"order_number\":\"ORD-20260413-065437-BBF846\",\"shop_id\":null,\"delivery_status\":\"pending\",\"payment_status\":\"pending\",\"payment_method\":\"cash\"}', '127.0.0.1', 'BusinessLogicTest/1.0', '2026-04-13 04:54:37'),
(182, 21, 'order.status_changed', 'orders', 38, '{\"status\":\"pending\"}', '{\"status\":\"processing\"}', '127.0.0.1', 'BusinessLogicTest/1.0', '2026-04-13 04:54:37'),
(183, 21, 'order.status_changed', 'orders', 38, '{\"status\":\"processing\"}', '{\"status\":\"cancelled\"}', '127.0.0.1', 'BusinessLogicTest/1.0', '2026-04-13 04:54:37'),
(185, 21, 'booking.created', 'bookings', 26, NULL, '{\"customer_id\":1,\"shop_id\":1,\"service_id\":1,\"booking_date\":\"2026-04-23\",\"booking_time\":\"11:00\",\"status\":\"pending\",\"estimated_cost\":500,\"notes\":\"CRUD test booking\",\"service_location\":\"in_shop\",\"updated_at\":\"2026-04-13 06:54:40\"}', '127.0.0.1', 'CRUDTest/1.0', '2026-04-13 04:54:40'),
(186, 21, 'booking.status_changed', 'bookings', 26, '{\"status\":\"pending\"}', '{\"status\":\"approved\"}', '127.0.0.1', 'CRUDTest/1.0', '2026-04-13 04:54:40'),
(187, 21, 'booking.status_changed', 'bookings', 26, '{\"status\":\"approved\"}', '{\"status\":\"scheduled\"}', '127.0.0.1', 'CRUDTest/1.0', '2026-04-13 04:54:40'),
(188, 21, 'booking.status_changed', 'bookings', 26, '{\"status\":\"scheduled\"}', '{\"status\":\"in_progress\"}', '127.0.0.1', 'CRUDTest/1.0', '2026-04-13 04:54:40'),
(189, 21, 'booking.status_changed', 'bookings', 26, '{\"status\":\"in_progress\"}', '{\"status\":\"completed\"}', '127.0.0.1', 'CRUDTest/1.0', '2026-04-13 04:54:41'),
(190, 21, 'order.created', 'orders', 39, NULL, '{\"customer_id\":1,\"total_amount\":704,\"order_number\":\"ORD-20260413-065441-CD281B\",\"shop_id\":null,\"delivery_status\":\"pending\",\"payment_status\":\"pending\",\"payment_method\":\"cash_on_delivery\",\"delivery_address\":\"123 Test Street, Imus\",\"notes\":\"CRUD test order\"}', '127.0.0.1', 'CRUDTest/1.0', '2026-04-13 04:54:41'),
(191, 21, 'order.status_changed', 'orders', 39, '{\"status\":\"pending\"}', '{\"status\":\"confirmed\"}', '127.0.0.1', 'CRUDTest/1.0', '2026-04-13 04:54:41'),
(192, 21, 'order.status_changed', 'orders', 39, '{\"status\":\"confirmed\"}', '{\"status\":\"processing\"}', '127.0.0.1', 'CRUDTest/1.0', '2026-04-13 04:54:41'),
(193, 21, 'order.status_changed', 'orders', 39, '{\"status\":\"processing\"}', '{\"status\":\"completed\"}', '127.0.0.1', 'CRUDTest/1.0', '2026-04-13 04:54:41'),
(196, 21, 'booking.created', 'bookings', 27, NULL, '{\"customer_id\":1,\"shop_id\":1,\"service_id\":1,\"booking_date\":\"2026-04-28\",\"booking_time\":\"14:00\",\"status\":\"pending\",\"estimated_cost\":500,\"notes\":\"SQL lifecycle test\",\"service_location\":\"in_shop\",\"updated_at\":\"2026-04-13 06:54:43\"}', '127.0.0.1', 'SQLTest/1.0', '2026-04-13 04:54:43'),
(197, 21, 'booking.status_changed', 'bookings', 27, '{\"status\":\"pending\"}', '{\"status\":\"approved\"}', '127.0.0.1', 'SQLTest/1.0', '2026-04-13 04:54:43'),
(198, 21, 'booking.status_changed', 'bookings', 27, '{\"status\":\"approved\"}', '{\"status\":\"scheduled\"}', '127.0.0.1', 'SQLTest/1.0', '2026-04-13 04:54:43'),
(199, 21, 'booking.status_changed', 'bookings', 27, '{\"status\":\"scheduled\"}', '{\"status\":\"in_progress\"}', '127.0.0.1', 'SQLTest/1.0', '2026-04-13 04:54:43'),
(200, 21, 'booking.status_changed', 'bookings', 27, '{\"status\":\"in_progress\"}', '{\"status\":\"completed\"}', '127.0.0.1', 'SQLTest/1.0', '2026-04-13 04:54:43'),
(201, 21, 'order.created', 'orders', 41, NULL, '{\"customer_id\":1,\"total_amount\":604,\"order_number\":\"ORD-20260413-065443-42F21C\",\"shop_id\":null,\"delivery_status\":\"pending\",\"payment_status\":\"pending\",\"payment_method\":\"cash_on_delivery\",\"delivery_address\":\"123 SQL Test St\",\"notes\":\"SQL test order\"}', '127.0.0.1', 'SQLTest/1.0', '2026-04-13 04:54:43'),
(204, 21, 'booking.created', 'bookings', 28, NULL, '{\"customer_id\":1,\"shop_id\":1,\"service_id\":1,\"booking_date\":\"2026-04-16\",\"booking_time\":\"10:00\",\"status\":\"pending\",\"estimated_cost\":500,\"notes\":\"Integration test booking\",\"service_location\":\"in_shop\",\"updated_at\":\"2026-04-13 07:54:20\"}', '127.0.0.1', 'BusinessLogicTest/1.0', '2026-04-13 05:54:20'),
(206, 21, 'order.created', 'orders', 42, NULL, '{\"customer_id\":1,\"total_amount\":1954,\"order_number\":\"ORD-20260413-075421-751924\",\"shop_id\":null,\"delivery_status\":\"pending\",\"payment_status\":\"pending\",\"payment_method\":\"cash\"}', '127.0.0.1', 'BusinessLogicTest/1.0', '2026-04-13 05:54:21'),
(207, 21, 'order.status_changed', 'orders', 42, '{\"status\":\"pending\"}', '{\"status\":\"processing\"}', '127.0.0.1', 'BusinessLogicTest/1.0', '2026-04-13 05:54:21'),
(208, 21, 'order.status_changed', 'orders', 42, '{\"status\":\"processing\"}', '{\"status\":\"cancelled\"}', '127.0.0.1', 'BusinessLogicTest/1.0', '2026-04-13 05:54:21'),
(210, 21, 'booking.created', 'bookings', 29, NULL, '{\"customer_id\":1,\"shop_id\":1,\"service_id\":1,\"booking_date\":\"2026-04-23\",\"booking_time\":\"11:00\",\"status\":\"pending\",\"estimated_cost\":500,\"notes\":\"CRUD test booking\",\"service_location\":\"in_shop\",\"updated_at\":\"2026-04-13 07:54:21\"}', '127.0.0.1', 'CRUDTest/1.0', '2026-04-13 05:54:21'),
(211, 21, 'booking.status_changed', 'bookings', 29, '{\"status\":\"pending\"}', '{\"status\":\"approved\"}', '127.0.0.1', 'CRUDTest/1.0', '2026-04-13 05:54:21'),
(212, 21, 'booking.status_changed', 'bookings', 29, '{\"status\":\"approved\"}', '{\"status\":\"scheduled\"}', '127.0.0.1', 'CRUDTest/1.0', '2026-04-13 05:54:21'),
(213, 21, 'booking.status_changed', 'bookings', 29, '{\"status\":\"scheduled\"}', '{\"status\":\"in_progress\"}', '127.0.0.1', 'CRUDTest/1.0', '2026-04-13 05:54:21'),
(214, 21, 'booking.created', 'bookings', 30, NULL, '{\"customer_id\":1,\"shop_id\":1,\"service_id\":1,\"booking_date\":\"2026-04-28\",\"booking_time\":\"14:00\",\"status\":\"pending\",\"estimated_cost\":500,\"notes\":\"SQL lifecycle test\",\"service_location\":\"in_shop\",\"updated_at\":\"2026-04-13 07:54:21\"}', '127.0.0.1', 'SQLTest/1.0', '2026-04-13 05:54:21'),
(215, 21, 'booking.status_changed', 'bookings', 30, '{\"status\":\"pending\"}', '{\"status\":\"approved\"}', '127.0.0.1', 'SQLTest/1.0', '2026-04-13 05:54:21'),
(216, 21, 'booking.status_changed', 'bookings', 30, '{\"status\":\"approved\"}', '{\"status\":\"scheduled\"}', '127.0.0.1', 'SQLTest/1.0', '2026-04-13 05:54:21'),
(217, 21, 'booking.status_changed', 'bookings', 30, '{\"status\":\"scheduled\"}', '{\"status\":\"in_progress\"}', '127.0.0.1', 'SQLTest/1.0', '2026-04-13 05:54:21'),
(218, 21, 'booking.status_changed', 'bookings', 29, '{\"status\":\"in_progress\"}', '{\"status\":\"completed\"}', '127.0.0.1', 'CRUDTest/1.0', '2026-04-13 05:54:21'),
(219, 21, 'booking.status_changed', 'bookings', 30, '{\"status\":\"in_progress\"}', '{\"status\":\"completed\"}', '127.0.0.1', 'SQLTest/1.0', '2026-04-13 05:54:21'),
(220, 21, 'order.created', 'orders', 44, NULL, '{\"customer_id\":1,\"total_amount\":704,\"order_number\":\"ORD-20260413-075421-66489D\",\"shop_id\":null,\"delivery_status\":\"pending\",\"payment_status\":\"pending\",\"payment_method\":\"cash_on_delivery\",\"delivery_address\":\"123 Test Street, Imus\",\"notes\":\"CRUD test order\"}', '127.0.0.1', 'CRUDTest/1.0', '2026-04-13 05:54:21'),
(221, 21, 'order.status_changed', 'orders', 44, '{\"status\":\"pending\"}', '{\"status\":\"confirmed\"}', '127.0.0.1', 'CRUDTest/1.0', '2026-04-13 05:54:21'),
(222, 21, 'order.created', 'orders', 45, NULL, '{\"customer_id\":1,\"total_amount\":1108,\"order_number\":\"ORD-20260413-075421-3E0E7B\",\"shop_id\":null,\"delivery_status\":\"pending\",\"payment_status\":\"pending\",\"payment_method\":\"cash_on_delivery\",\"delivery_address\":\"123 SQL Test St\",\"notes\":\"SQL test order\"}', '127.0.0.1', 'SQLTest/1.0', '2026-04-13 05:54:21'),
(223, 21, 'order.status_changed', 'orders', 44, '{\"status\":\"confirmed\"}', '{\"status\":\"processing\"}', '127.0.0.1', 'CRUDTest/1.0', '2026-04-13 05:54:21'),
(224, 21, 'order.status_changed', 'orders', 44, '{\"status\":\"processing\"}', '{\"status\":\"completed\"}', '127.0.0.1', 'CRUDTest/1.0', '2026-04-13 05:54:21'),
(230, 21, 'booking.created', 'bookings', 32, NULL, '{\"customer_id\":1,\"shop_id\":1,\"service_id\":1,\"booking_date\":\"2026-04-16\",\"booking_time\":\"10:00\",\"status\":\"pending\",\"estimated_cost\":500,\"notes\":\"Integration test booking\",\"service_location\":\"in_shop\",\"updated_at\":\"2026-04-13 08:04:46\"}', '127.0.0.1', 'BusinessLogicTest/1.0', '2026-04-13 06:04:46'),
(231, 21, 'order.created', 'orders', 48, NULL, '{\"customer_id\":1,\"total_amount\":1954,\"order_number\":\"ORD-20260413-080446-5A234A\",\"shop_id\":null,\"delivery_status\":\"pending\",\"payment_status\":\"pending\",\"payment_method\":\"cash\"}', '127.0.0.1', 'BusinessLogicTest/1.0', '2026-04-13 06:04:46'),
(232, 21, 'order.status_changed', 'orders', 48, '{\"status\":\"pending\"}', '{\"status\":\"processing\"}', '127.0.0.1', 'BusinessLogicTest/1.0', '2026-04-13 06:04:46'),
(233, 21, 'order.status_changed', 'orders', 48, '{\"status\":\"processing\"}', '{\"status\":\"cancelled\"}', '127.0.0.1', 'BusinessLogicTest/1.0', '2026-04-13 06:04:46'),
(235, 21, 'booking.created', 'bookings', 33, NULL, '{\"customer_id\":1,\"shop_id\":1,\"service_id\":1,\"booking_date\":\"2026-04-23\",\"booking_time\":\"11:00\",\"status\":\"pending\",\"estimated_cost\":500,\"notes\":\"CRUD test booking\",\"service_location\":\"in_shop\",\"updated_at\":\"2026-04-13 08:04:46\"}', '127.0.0.1', 'CRUDTest/1.0', '2026-04-13 06:04:46'),
(236, 21, 'booking.status_changed', 'bookings', 33, '{\"status\":\"pending\"}', '{\"status\":\"approved\"}', '127.0.0.1', 'CRUDTest/1.0', '2026-04-13 06:04:46'),
(237, 21, 'booking.status_changed', 'bookings', 33, '{\"status\":\"approved\"}', '{\"status\":\"scheduled\"}', '127.0.0.1', 'CRUDTest/1.0', '2026-04-13 06:04:46'),
(238, 21, 'booking.status_changed', 'bookings', 33, '{\"status\":\"scheduled\"}', '{\"status\":\"in_progress\"}', '127.0.0.1', 'CRUDTest/1.0', '2026-04-13 06:04:46'),
(239, 21, 'booking.status_changed', 'bookings', 33, '{\"status\":\"in_progress\"}', '{\"status\":\"completed\"}', '127.0.0.1', 'CRUDTest/1.0', '2026-04-13 06:04:46'),
(240, 21, 'order.created', 'orders', 49, NULL, '{\"customer_id\":1,\"total_amount\":704,\"order_number\":\"ORD-20260413-080446-D39DE0\",\"shop_id\":null,\"delivery_status\":\"pending\",\"payment_status\":\"pending\",\"payment_method\":\"cash_on_delivery\",\"delivery_address\":\"123 Test Street, Imus\",\"notes\":\"CRUD test order\"}', '127.0.0.1', 'CRUDTest/1.0', '2026-04-13 06:04:46'),
(241, 21, 'order.status_changed', 'orders', 49, '{\"status\":\"pending\"}', '{\"status\":\"confirmed\"}', '127.0.0.1', 'CRUDTest/1.0', '2026-04-13 06:04:46'),
(242, 21, 'order.status_changed', 'orders', 49, '{\"status\":\"confirmed\"}', '{\"status\":\"processing\"}', '127.0.0.1', 'CRUDTest/1.0', '2026-04-13 06:04:46'),
(243, 21, 'order.status_changed', 'orders', 49, '{\"status\":\"processing\"}', '{\"status\":\"completed\"}', '127.0.0.1', 'CRUDTest/1.0', '2026-04-13 06:04:46'),
(246, 21, 'booking.created', 'bookings', 34, NULL, '{\"customer_id\":1,\"shop_id\":1,\"service_id\":1,\"booking_date\":\"2026-04-28\",\"booking_time\":\"14:00\",\"status\":\"pending\",\"estimated_cost\":500,\"notes\":\"SQL lifecycle test\",\"service_location\":\"in_shop\",\"updated_at\":\"2026-04-13 08:04:46\"}', '127.0.0.1', 'SQLTest/1.0', '2026-04-13 06:04:46'),
(247, 21, 'booking.status_changed', 'bookings', 34, '{\"status\":\"pending\"}', '{\"status\":\"approved\"}', '127.0.0.1', 'SQLTest/1.0', '2026-04-13 06:04:46'),
(248, 21, 'booking.status_changed', 'bookings', 34, '{\"status\":\"approved\"}', '{\"status\":\"scheduled\"}', '127.0.0.1', 'SQLTest/1.0', '2026-04-13 06:04:46'),
(249, 21, 'booking.status_changed', 'bookings', 34, '{\"status\":\"scheduled\"}', '{\"status\":\"in_progress\"}', '127.0.0.1', 'SQLTest/1.0', '2026-04-13 06:04:46'),
(250, 21, 'booking.status_changed', 'bookings', 34, '{\"status\":\"in_progress\"}', '{\"status\":\"completed\"}', '127.0.0.1', 'SQLTest/1.0', '2026-04-13 06:04:47'),
(251, 21, 'order.created', 'orders', 51, NULL, '{\"customer_id\":1,\"total_amount\":604,\"order_number\":\"ORD-20260413-080447-D96B41\",\"shop_id\":null,\"delivery_status\":\"pending\",\"payment_status\":\"pending\",\"payment_method\":\"cash_on_delivery\",\"delivery_address\":\"123 SQL Test St\",\"notes\":\"SQL test order\"}', '127.0.0.1', 'SQLTest/1.0', '2026-04-13 06:04:47'),
(252, 2, 'order.created', 'orders', 52, NULL, '{\"customer_id\":1,\"total_amount\":1152,\"order_number\":\"ORD-20260415-170225-82C92C\",\"shop_id\":null,\"delivery_status\":\"pending\",\"payment_status\":\"pending\",\"payment_method\":\"cash\",\"delivery_address\":\"Automated test address\",\"notes\":\"Automated review flow test order\"}', '127.0.0.1', 'ReviewReportingFlowTest/1.0', '2026-04-15 15:02:25'),
(253, 2, 'order.status_changed', 'orders', 52, '{\"status\":\"pending\"}', '{\"status\":\"confirmed\"}', '127.0.0.1', 'ReviewReportingFlowTest/1.0', '2026-04-15 15:02:25'),
(254, 2, 'order.status_changed', 'orders', 52, '{\"status\":\"confirmed\"}', '{\"status\":\"processing\"}', '127.0.0.1', 'ReviewReportingFlowTest/1.0', '2026-04-15 15:02:25'),
(255, 2, 'order.status_changed', 'orders', 52, '{\"status\":\"processing\"}', '{\"status\":\"completed\"}', '127.0.0.1', 'ReviewReportingFlowTest/1.0', '2026-04-15 15:02:25'),
(256, 2, 'order.created', 'orders', 53, NULL, '{\"customer_id\":1,\"total_amount\":1152,\"order_number\":\"ORD-20260415-170254-9E509E\",\"shop_id\":null,\"delivery_status\":\"pending\",\"payment_status\":\"pending\",\"payment_method\":\"cash\",\"delivery_address\":\"Automated test address\",\"notes\":\"Automated review flow test order\"}', '127.0.0.1', 'ReviewReportingFlowTest/1.0', '2026-04-15 15:02:54'),
(257, 2, 'order.status_changed', 'orders', 53, '{\"status\":\"pending\"}', '{\"status\":\"confirmed\"}', '127.0.0.1', 'ReviewReportingFlowTest/1.0', '2026-04-15 15:02:54'),
(258, 2, 'order.status_changed', 'orders', 53, '{\"status\":\"confirmed\"}', '{\"status\":\"processing\"}', '127.0.0.1', 'ReviewReportingFlowTest/1.0', '2026-04-15 15:02:54'),
(259, 2, 'order.status_changed', 'orders', 53, '{\"status\":\"processing\"}', '{\"status\":\"completed\"}', '127.0.0.1', 'ReviewReportingFlowTest/1.0', '2026-04-15 15:02:54'),
(260, 31, 'LOGOUT', 'users', NULL, NULL, NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '2026-04-16 03:55:58'),
(261, 22, 'LOGOUT', 'users', NULL, NULL, NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '2026-04-16 03:56:12'),
(262, 31, 'LOGOUT', 'users', NULL, NULL, NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '2026-04-16 03:56:45'),
(263, 22, 'LOGOUT', 'users', NULL, NULL, NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '2026-04-16 03:56:53'),
(264, 22, 'LOGOUT', 'users', NULL, NULL, NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '2026-04-16 05:54:04'),
(265, 31, 'LOGOUT', 'users', NULL, NULL, NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '2026-04-16 05:54:52'),
(266, 31, 'LOGOUT', 'users', NULL, NULL, NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '2026-04-16 05:55:34'),
(267, 31, 'LOGOUT', 'users', NULL, NULL, NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '2026-04-16 05:55:43'),
(268, 31, 'LOGOUT', 'users', NULL, NULL, NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '2026-04-16 05:59:27'),
(269, 22, 'LOGOUT', 'users', NULL, NULL, NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '2026-04-16 05:59:40');

-- --------------------------------------------------------

--
-- Table structure for table `auto_services`
--

CREATE TABLE `auto_services` (
  `id` int(11) NOT NULL,
  `service_type` varchar(100) NOT NULL,
  `category` varchar(100) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `price` decimal(10,2) NOT NULL,
  `status` varchar(50) NOT NULL DEFAULT 'available',
  `duration_minutes` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `estimated_duration` int(11) DEFAULT 60
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `auto_services`
--

INSERT INTO `auto_services` (`id`, `service_type`, `category`, `description`, `price`, `status`, `duration_minutes`, `created_at`, `updated_at`, `estimated_duration`) VALUES
(1, 'Change Oil Package', 'Maintenance', 'Labor for change oil', 500.00, 'available', 60, '2026-04-06 16:14:50', '2026-04-06 16:14:50', 60),
(2, 'Brake Cleaning', 'Brake Service', '4-wheel brake cleaning', 800.00, 'available', 60, '2026-04-06 16:14:50', '2026-04-06 16:14:50', 60),
(3, 'Underchassis Check', 'Maintenance', 'Full underchassis inspection', 1500.00, 'available', 60, '2026-04-06 16:14:50', '2026-04-06 16:14:50', 60),
(4, 'Tire Rotation', 'Tire Service', 'Rotate all 4 tires', 400.00, 'available', 45, '2026-04-06 16:14:50', '2026-04-06 16:14:50', 45),
(5, 'Preventive Maintenance', 'Maintenance', 'General preventive maintenance inspection and tune-up', 1800.00, 'available', 90, '2026-04-06 16:14:50', '2026-04-06 16:14:50', 90),
(6, 'Wheel Alignment', 'Tire Service', 'Four-wheel alignment and steering correction', 1200.00, 'available', 60, '2026-04-06 16:14:50', '2026-04-06 16:14:50', 60),
(7, 'Battery Health Check', 'Electrical', 'Battery voltage, charging, and terminal inspection', 350.00, 'available', 30, '2026-04-06 16:14:50', '2026-04-06 16:14:50', 30),
(8, 'Aircon Cleaning', 'Air Conditioning', 'Cabin cooling inspection and evaporator cleaning', 2500.00, 'available', 120, '2026-04-06 16:14:50', '2026-04-06 16:14:50', 120),
(9, 'Engine Tune-Up', 'Maintenance', 'Spark plug, idle, and engine performance tuning', 2200.00, 'available', 120, '2026-04-06 16:14:50', '2026-04-06 16:14:50', 120),
(10, 'Tire Balancing', 'Tire Service', 'Wheel balancing for smoother and safer driving', 600.00, 'available', 45, '2026-04-06 16:14:50', '2026-04-06 16:14:50', 45);

-- --------------------------------------------------------

--
-- Table structure for table `auto_supplies`
--

CREATE TABLE `auto_supplies` (
  `id` int(11) NOT NULL,
  `part_name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `quantity` int(11) NOT NULL DEFAULT 0,
  `min_stock` int(11) NOT NULL DEFAULT 5,
  `max_stock` int(11) DEFAULT NULL,
  `unit_price` decimal(10,2) NOT NULL,
  `avg_rating` decimal(3,2) NOT NULL DEFAULT 0.00,
  `total_reviews` int(11) NOT NULL DEFAULT 0,
  `dss_score` decimal(5,2) NOT NULL DEFAULT 0.00,
  `dss_band` varchar(20) NOT NULL DEFAULT 'neutral',
  `low_rating_flag` tinyint(1) NOT NULL DEFAULT 0,
  `supplier_id` int(11) DEFAULT NULL,
  `category` varchar(50) DEFAULT NULL,
  `sku` varchar(50) DEFAULT NULL,
  `status` varchar(20) DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `created_by` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `auto_supplies`
--

INSERT INTO `auto_supplies` (`id`, `part_name`, `description`, `quantity`, `min_stock`, `max_stock`, `unit_price`, `avg_rating`, `total_reviews`, `dss_score`, `dss_band`, `low_rating_flag`, `supplier_id`, `category`, `sku`, `status`, `created_at`, `updated_at`, `created_by`) VALUES
(1, 'Synthetic Motor Oil 1L', 'Fully synthetic 5W-30', 62, 20, NULL, 850.00, 0.00, 0, 54.50, 'neutral', 0, 1, 'Fluids', 'OIL-SYN-001', 'active', '2026-04-06 16:14:50', '2026-04-15 15:02:54', NULL),
(2, 'Oil Filter (General)', 'Standard oil filter', 96, 30, NULL, 350.00, 0.00, 0, 0.00, 'neutral', 0, 1, 'Filters', 'FIL-OIL-002', 'active', '2026-04-06 16:14:50', '2026-04-13 06:04:15', NULL),
(3, 'Brake Pads (Front)', 'Ceramic brake pads set', 5, 10, NULL, 1200.00, 0.00, 0, 0.00, 'neutral', 0, 2, 'Brakes', 'PAD-BRK-003', 'active', '2026-04-06 16:14:50', '2026-04-09 13:21:37', NULL),
(4, 'Car Battery 1SM', 'Maintenance Free Battery', 4, 5, NULL, 4500.00, 0.00, 0, 0.00, 'neutral', 0, 2, 'Electrical', 'BAT-1SM-004', 'active', '2026-04-06 16:14:50', '2026-04-09 13:50:33', NULL),
(5, 'Tire 185/65 R15', 'All-season tire', 5, 12, NULL, 3200.00, 0.00, 0, 0.00, 'neutral', 0, 3, 'Tires', 'TIR-R15-005', 'active', '2026-04-06 16:14:50', '2026-04-09 12:17:13', NULL),
(6, 'Wiper Blades 22\"', 'Premium silicon wiper', 15, 10, NULL, 450.00, 0.00, 0, 0.00, 'neutral', 0, 1, 'Accessories', 'WIP-BLD-006', 'active', '2026-04-06 16:14:50', '2026-04-13 06:04:47', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `bookings`
--

CREATE TABLE `bookings` (
  `id` int(11) NOT NULL,
  `customer_id` int(11) NOT NULL,
  `shop_id` int(11) NOT NULL,
  `service_id` int(11) DEFAULT NULL,
  `booking_date` date NOT NULL,
  `booking_time` time NOT NULL,
  `status` varchar(30) NOT NULL DEFAULT 'pending',
  `assigned_staff_id` int(11) DEFAULT NULL,
  `estimated_cost` decimal(10,2) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `cancel_reason` text DEFAULT NULL,
  `booking_id` varchar(50) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `confirmed_at` timestamp NULL DEFAULT NULL,
  `completed_at` timestamp NULL DEFAULT NULL,
  `service_location` varchar(20) DEFAULT 'in_shop' COMMENT 'in_shop or home_service',
  `home_address` text DEFAULT NULL COMMENT 'Customer address for home service',
  `home_service_fee` decimal(10,2) DEFAULT 0.00,
  `approved_by` int(11) DEFAULT NULL COMMENT 'User who approved the booking',
  `approved_at` timestamp NULL DEFAULT NULL COMMENT 'When the booking was approved'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `bookings`
--

INSERT INTO `bookings` (`id`, `customer_id`, `shop_id`, `service_id`, `booking_date`, `booking_time`, `status`, `assigned_staff_id`, `estimated_cost`, `notes`, `cancel_reason`, `booking_id`, `created_at`, `updated_at`, `confirmed_at`, `completed_at`, `service_location`, `home_address`, `home_service_fee`, `approved_by`, `approved_at`) VALUES
(4, 1, 1, 1, '2026-04-12', '09:00:00', 'pending', NULL, NULL, 'Oil change for sedan', NULL, NULL, '2026-04-09 11:38:51', '2026-04-09 11:38:51', NULL, NULL, 'in_shop', NULL, 0.00, NULL, NULL),
(5, 2, 1, 2, '2026-04-14', '14:00:00', 'approved', NULL, NULL, 'Brake inspection needed', NULL, NULL, '2026-04-09 11:38:51', '2026-04-09 11:38:51', NULL, NULL, 'in_shop', NULL, 0.00, NULL, NULL),
(31, 29, 1, 1, '2026-04-14', '10:00:00', 'pending', NULL, 500.00, NULL, NULL, NULL, '2026-04-13 06:00:01', '2026-04-13 00:00:01', NULL, NULL, 'in_shop', NULL, 0.00, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `crm_interactions`
--

CREATE TABLE `crm_interactions` (
  `id` int(11) NOT NULL,
  `lead_id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `interaction_type` varchar(50) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `interaction_date` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `crm_interactions`
--

INSERT INTO `crm_interactions` (`id`, `lead_id`, `user_id`, `interaction_type`, `notes`, `interaction_date`) VALUES
(1, 1, NULL, 'phone_call', 'Initial inquiry about oil change service', '2026-04-09 11:38:51'),
(2, 1, NULL, 'email', 'Sent quotation for bulk auto parts order', '2026-04-09 11:38:51'),
(10, 19, NULL, 'order_created', 'New order #ORD-20260409-155033-49999B', '2026-04-09 13:50:34'),
(11, 19, 21, 'order_status_changed', 'Order #29 is now confirmed', '2026-04-09 13:50:49'),
(12, 19, 21, 'order_status_changed', 'Order #29 is now processing', '2026-04-09 13:50:51'),
(13, 19, 21, 'order_status_changed', 'Order #29 is now ready_for_pickup', '2026-04-09 13:50:52'),
(14, 19, 21, 'order_status_changed', 'Order #29 is now completed', '2026-04-09 13:50:53'),
(15, 20, 21, 'order_status_changed', 'Order #33 is now ready_for_pickup', '2026-04-13 04:36:00'),
(19, 27, NULL, 'order_created', 'New order #ORD-20260413-075710-DE7975', '2026-04-13 05:57:10'),
(20, 27, NULL, 'booking_created', 'New booking #31 submitted', '2026-04-13 06:00:01'),
(21, 27, NULL, 'order_created', 'New order #ORD-20260413-080415-D96772', '2026-04-13 06:04:15');

-- --------------------------------------------------------

--
-- Table structure for table `crm_leads`
--

CREATE TABLE `crm_leads` (
  `id` int(11) NOT NULL,
  `customer_id` int(11) DEFAULT NULL,
  `name` varchar(255) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `phone` varchar(50) DEFAULT NULL,
  `source` varchar(100) DEFAULT NULL,
  `status` varchar(50) DEFAULT 'new',
  `assigned_to` int(11) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `crm_leads`
--

INSERT INTO `crm_leads` (`id`, `customer_id`, `name`, `email`, `phone`, `source`, `status`, `assigned_to`, `notes`, `created_at`, `updated_at`) VALUES
(1, NULL, 'Juan dela Cruz', 'juan@gmail.com', '09171234567', 'walk_in', 'new', NULL, NULL, '2026-04-09 11:38:51', '2026-04-09 11:38:51'),
(2, NULL, 'Maria Santos', 'maria.santos@yahoo.com', '09181234568', 'referral', 'contacted', NULL, NULL, '2026-04-09 11:38:51', '2026-04-09 11:38:51'),
(3, NULL, 'Carlos Reyes', 'creyes@gmail.com', '09191234569', 'online', 'qualified', NULL, NULL, '2026-04-09 11:38:51', '2026-04-09 11:38:51'),
(4, NULL, 'Ana Garcia', 'ana.garcia@outlook.com', '09201234570', 'walk_in', 'new', NULL, NULL, '2026-04-09 11:38:51', '2026-04-09 11:38:51'),
(5, NULL, 'Pedro Lim', 'pedro.lim@gmail.com', '09211234571', 'social_media', 'contacted', NULL, NULL, '2026-04-09 11:38:51', '2026-04-09 11:38:51'),
(19, NULL, 'John Cedric Tampilic', 'test1@gmail.com', NULL, 'order', 'qualified', NULL, 'Auto-synced from customer lifecycle event.', '2026-04-09 13:50:34', '2026-04-09 13:50:34'),
(20, NULL, 'Arnel Pineda', 'arnel@gmail.com', '09201234567', 'order', 'qualified', NULL, 'Auto-synced from customer lifecycle event.', '2026-04-13 04:36:00', '2026-04-13 04:36:00'),
(27, NULL, 'Codex Customer', 'codex.customer.2026041301@example.local', NULL, 'order', 'qualified', NULL, 'Auto-synced from customer lifecycle event.', '2026-04-13 05:57:10', '2026-04-13 05:57:10');

-- --------------------------------------------------------

--
-- Table structure for table `customers`
--

CREATE TABLE `customers` (
  `id` int(11) NOT NULL,
  `customer_name` varchar(100) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `password` varchar(255) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `city` varchar(100) DEFAULT NULL,
  `province` varchar(100) DEFAULT NULL,
  `vehicle_info` text DEFAULT NULL,
  `shop_id` int(11) DEFAULT NULL,
  `customer_type` varchar(20) DEFAULT NULL,
  `total_orders` int(11) DEFAULT 0,
  `total_spent` decimal(10,2) DEFAULT 0.00,
  `status` varchar(20) DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `customers`
--

INSERT INTO `customers` (`id`, `customer_name`, `email`, `password`, `phone`, `address`, `city`, `province`, `vehicle_info`, `shop_id`, `customer_type`, `total_orders`, `total_spent`, `status`, `created_at`, `updated_at`) VALUES
(1, 'Arnel Pineda', 'arnel@gmail.com', NULL, '09201234567', 'Silang, Cavite', NULL, NULL, NULL, NULL, NULL, 30, 54710.00, 'active', '2026-04-06 16:14:50', '2026-04-15 15:02:54'),
(2, 'Lea Salonga', 'lea@gmail.com', NULL, '09211234567', 'Tagaytay, Cavite', NULL, NULL, NULL, NULL, NULL, 0, 0.00, 'active', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
(3, 'Gary V', 'gary@gmail.com', NULL, '09221234567', 'Kawit, Cavite', NULL, NULL, NULL, NULL, NULL, 0, 0.00, 'active', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
(22, 'John Cedric Tampilic', 'test1@gmail.com', '$2y$10$ZsCw858qd4iJggEAsC2M5uhkqZmcH0uqzx1StV9W0xz/QXVkeeE6C', '', '', '', 'Cavite', '', NULL, 'retail', 1, 5240.00, 'active', '2026-04-09 13:49:41', '2026-04-09 13:50:33'),
(29, 'Codex Customer', 'codex.customer.2026041301@example.local', '$2y$10$veVNVPeFNsJOUHLsCVtDVu.8j1mKDqsFODpCo975UJ7CdQdlGtc5G', '09171234567', '123 Test Street', 'Imus', 'Cavite', '', NULL, 'retail', 2, 1184.00, 'active', '2026-04-13 05:38:02', '2026-04-13 06:04:15');

-- --------------------------------------------------------

--
-- Table structure for table `customer_activity_timeline`
--

CREATE TABLE `customer_activity_timeline` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `customer_id` int(11) NOT NULL,
  `activity_type` varchar(50) NOT NULL,
  `entity_type` varchar(50) DEFAULT NULL,
  `entity_id` int(11) DEFAULT NULL,
  `description` varchar(500) NOT NULL,
  `metadata_json` longtext DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `customer_activity_timeline`
--

INSERT INTO `customer_activity_timeline` (`id`, `customer_id`, `activity_type`, `entity_type`, `entity_id`, `description`, `metadata_json`, `created_at`) VALUES
(1, 1, 'booking_created', 'booking', 1, 'New service booking #1 submitted', NULL, '2026-04-09 11:10:11'),
(2, 1, 'booking_created', 'booking', 2, 'New service booking #2 submitted', NULL, '2026-04-09 11:16:55'),
(3, 1, 'order_placed', 'order', 7, 'Placed order #ORD-20260409-131655-839C5A for ₱1,954.00', '{\"total\":1954,\"items_count\":1}', '2026-04-09 11:16:55'),
(4, 1, 'order_placed', 'order', 8, 'Placed order #ORD-20260409-131735-AD321D for ₱1,954.00', '{\"total\":1954,\"items_count\":1}', '2026-04-09 11:17:35'),
(5, 1, 'booking_created', 'booking', 3, 'New service booking #3 submitted', NULL, '2026-04-09 11:17:52'),
(6, 1, 'order_placed', 'order', 9, 'Placed order #ORD-20260409-131752-1456B1 for ₱1,954.00', '{\"total\":1954,\"items_count\":1}', '2026-04-09 11:17:52'),
(7, 1, 'order_status_change', 'order', 9, 'Order #ORD-20260409-131752-1456B1 status changed to processing', NULL, '2026-04-09 11:17:52'),
(8, 1, 'order_status_change', 'order', 9, 'Order #ORD-20260409-131752-1456B1 status changed to cancelled', NULL, '2026-04-09 11:17:52'),
(9, 1, 'booking_created', 'booking', 6, 'New service booking #6 submitted', NULL, '2026-04-09 11:54:50'),
(10, 1, 'order_placed', 'order', 10, 'Placed order #ORD-20260409-135450-00578B for ₱6,472.00', '{\"total\":6472,\"items_count\":3}', '2026-04-09 11:54:50'),
(11, 1, 'order_status_change', 'order', 10, 'Order #ORD-20260409-135450-00578B status changed to confirmed', NULL, '2026-04-09 11:54:50'),
(12, 1, 'order_status_change', 'order', 10, 'Order #ORD-20260409-135450-00578B status changed to processing', NULL, '2026-04-09 11:54:50'),
(13, 1, 'order_status_change', 'order', 10, 'Order #ORD-20260409-135450-00578B status changed to completed', NULL, '2026-04-09 11:54:50'),
(14, 1, 'booking_status_change', 'booking', 6, 'Booking #6 status changed to approved', NULL, '2026-04-09 12:01:22'),
(15, 1, 'booking_status_change', 'booking', 6, 'Booking #6 status changed to scheduled', NULL, '2026-04-09 12:01:22'),
(16, 1, 'booking_status_change', 'booking', 6, 'Booking #6 status changed to in_progress', NULL, '2026-04-09 12:01:22'),
(17, 1, 'booking_status_change', 'booking', 6, 'Booking #6 status changed to completed', NULL, '2026-04-09 12:01:22'),
(18, 1, 'order_placed', 'order', 11, 'Placed order #ORD-20260409-140122-086891 for ₱3,784.00', '{\"total\":3784,\"items_count\":1}', '2026-04-09 12:01:22'),
(19, 1, 'order_status_change', 'order', 11, 'Order #ORD-20260409-140122-086891 status changed to confirmed', NULL, '2026-04-09 12:01:22'),
(20, 1, 'order_status_change', 'order', 11, 'Order #ORD-20260409-140122-086891 status changed to processing', NULL, '2026-04-09 12:01:22'),
(21, 1, 'order_status_change', 'order', 11, 'Order #ORD-20260409-140122-086891 status changed to completed', NULL, '2026-04-09 12:01:22'),
(22, 1, 'booking_created', 'booking', 7, 'New service booking #7 submitted', NULL, '2026-04-09 12:17:13'),
(23, 1, 'booking_status_change', 'booking', 7, 'Booking #7 status changed to approved', NULL, '2026-04-09 12:17:13'),
(24, 1, 'booking_status_change', 'booking', 7, 'Booking #7 status changed to scheduled', NULL, '2026-04-09 12:17:13'),
(25, 1, 'booking_status_change', 'booking', 7, 'Booking #7 status changed to in_progress', NULL, '2026-04-09 12:17:13'),
(26, 1, 'booking_status_change', 'booking', 7, 'Booking #7 status changed to completed', NULL, '2026-04-09 12:17:13'),
(27, 1, 'order_placed', 'order', 13, 'Placed order #ORD-20260409-141713-F5D7F9 for ₱3,684.00', '{\"total\":3684,\"items_count\":1}', '2026-04-09 12:17:13'),
(28, 1, 'booking_created', 'booking', 8, 'New service booking #8 submitted', NULL, '2026-04-09 12:20:10'),
(29, 1, 'booking_status_change', 'booking', 8, 'Booking #8 status changed to approved', NULL, '2026-04-09 12:20:10'),
(30, 1, 'booking_status_change', 'booking', 8, 'Booking #8 status changed to scheduled', NULL, '2026-04-09 12:20:10'),
(31, 1, 'booking_status_change', 'booking', 8, 'Booking #8 status changed to in_progress', NULL, '2026-04-09 12:20:10'),
(32, 1, 'booking_status_change', 'booking', 8, 'Booking #8 status changed to completed', NULL, '2026-04-09 12:20:10'),
(33, 1, 'order_placed', 'order', 15, 'Placed order #ORD-20260409-142010-7E4BA1 for ₱1,444.00', '{\"total\":1444,\"items_count\":1}', '2026-04-09 12:20:10'),
(34, 1, 'booking_created', 'booking', 9, 'New service booking #9 submitted', NULL, '2026-04-09 12:20:20'),
(35, 1, 'booking_status_change', 'booking', 9, 'Booking #9 status changed to approved', NULL, '2026-04-09 12:20:20'),
(36, 1, 'booking_status_change', 'booking', 9, 'Booking #9 status changed to scheduled', NULL, '2026-04-09 12:20:20'),
(37, 1, 'booking_status_change', 'booking', 9, 'Booking #9 status changed to in_progress', NULL, '2026-04-09 12:20:20'),
(38, 1, 'booking_status_change', 'booking', 9, 'Booking #9 status changed to completed', NULL, '2026-04-09 12:20:20'),
(39, 1, 'order_placed', 'order', 16, 'Placed order #ORD-20260409-142020-F5C2D1 for ₱1,544.00', '{\"total\":1544,\"items_count\":1}', '2026-04-09 12:20:20'),
(40, 1, 'order_status_change', 'order', 16, 'Order #ORD-20260409-142020-F5C2D1 status changed to confirmed', NULL, '2026-04-09 12:20:20'),
(41, 1, 'order_status_change', 'order', 16, 'Order #ORD-20260409-142020-F5C2D1 status changed to processing', NULL, '2026-04-09 12:20:21'),
(42, 1, 'order_status_change', 'order', 16, 'Order #ORD-20260409-142020-F5C2D1 status changed to completed', NULL, '2026-04-09 12:20:21'),
(43, 1, 'booking_created', 'booking', 11, 'New service booking #11 submitted', NULL, '2026-04-09 13:03:35'),
(44, 1, 'booking_status_change', 'booking', 11, 'Booking #11 status changed to approved', NULL, '2026-04-09 13:03:35'),
(45, 1, 'booking_status_change', 'booking', 11, 'Booking #11 status changed to scheduled', NULL, '2026-04-09 13:03:35'),
(46, 1, 'booking_status_change', 'booking', 11, 'Booking #11 status changed to in_progress', NULL, '2026-04-09 13:03:35'),
(47, 1, 'booking_status_change', 'booking', 11, 'Booking #11 status changed to completed', NULL, '2026-04-09 13:03:35'),
(48, 1, 'order_placed', 'order', 20, 'Placed order #ORD-20260409-150335-F884B3 for ₱2,788.00', '{\"total\":2788,\"items_count\":1}', '2026-04-09 13:03:35'),
(49, 1, 'booking_created', 'booking', 13, 'New service booking #13 submitted', NULL, '2026-04-09 13:04:01'),
(50, 1, 'booking_status_change', 'booking', 13, 'Booking #13 status changed to approved', NULL, '2026-04-09 13:04:01'),
(51, 1, 'booking_status_change', 'booking', 13, 'Booking #13 status changed to scheduled', NULL, '2026-04-09 13:04:01'),
(52, 1, 'booking_status_change', 'booking', 13, 'Booking #13 status changed to in_progress', NULL, '2026-04-09 13:04:02'),
(53, 1, 'booking_status_change', 'booking', 13, 'Booking #13 status changed to completed', NULL, '2026-04-09 13:04:02'),
(54, 1, 'order_placed', 'order', 22, 'Placed order #ORD-20260409-150402-F1C485 for ₱2,888.00', '{\"total\":2888,\"items_count\":1}', '2026-04-09 13:04:02'),
(55, 1, 'order_status_change', 'order', 22, 'Order #ORD-20260409-150402-F1C485 status changed to confirmed', NULL, '2026-04-09 13:04:02'),
(56, 1, 'order_status_change', 'order', 22, 'Order #ORD-20260409-150402-F1C485 status changed to processing', NULL, '2026-04-09 13:04:02'),
(57, 1, 'order_status_change', 'order', 22, 'Order #ORD-20260409-150402-F1C485 status changed to completed', NULL, '2026-04-09 13:04:02'),
(58, 1, 'booking_created', 'booking', 14, 'New service booking #14 submitted', NULL, '2026-04-09 13:06:22'),
(59, 1, 'booking_status_change', 'booking', 14, 'Booking #14 status changed to approved', NULL, '2026-04-09 13:06:22'),
(60, 1, 'booking_status_change', 'booking', 14, 'Booking #14 status changed to scheduled', NULL, '2026-04-09 13:06:22'),
(61, 1, 'booking_status_change', 'booking', 14, 'Booking #14 status changed to in_progress', NULL, '2026-04-09 13:06:22'),
(62, 1, 'booking_status_change', 'booking', 14, 'Booking #14 status changed to completed', NULL, '2026-04-09 13:06:22'),
(63, 1, 'order_placed', 'order', 24, 'Placed order #ORD-20260409-150622-78EA6E for ₱1,444.00', '{\"total\":1444,\"items_count\":1}', '2026-04-09 13:06:22'),
(64, 1, 'booking_created', 'booking', 15, 'New service booking #15 submitted', NULL, '2026-04-09 13:06:28'),
(65, 1, 'booking_status_change', 'booking', 15, 'Booking #15 status changed to approved', NULL, '2026-04-09 13:06:28'),
(66, 1, 'booking_status_change', 'booking', 15, 'Booking #15 status changed to scheduled', NULL, '2026-04-09 13:06:28'),
(67, 1, 'booking_status_change', 'booking', 15, 'Booking #15 status changed to in_progress', NULL, '2026-04-09 13:06:28'),
(68, 1, 'booking_status_change', 'booking', 15, 'Booking #15 status changed to completed', NULL, '2026-04-09 13:06:28'),
(69, 1, 'order_placed', 'order', 25, 'Placed order #ORD-20260409-150628-9BE566 for ₱1,544.00', '{\"total\":1544,\"items_count\":1}', '2026-04-09 13:06:28'),
(70, 1, 'order_status_change', 'order', 25, 'Order #ORD-20260409-150628-9BE566 status changed to confirmed', NULL, '2026-04-09 13:06:28'),
(71, 1, 'order_status_change', 'order', 25, 'Order #ORD-20260409-150628-9BE566 status changed to processing', NULL, '2026-04-09 13:06:28'),
(72, 1, 'order_status_change', 'order', 25, 'Order #ORD-20260409-150628-9BE566 status changed to completed', NULL, '2026-04-09 13:06:28'),
(73, 1, 'booking_created', 'booking', 16, 'New service booking #16 submitted', NULL, '2026-04-09 13:21:32'),
(74, 1, 'booking_status_change', 'booking', 16, 'Booking #16 status changed to approved', NULL, '2026-04-09 13:21:32'),
(75, 1, 'booking_status_change', 'booking', 16, 'Booking #16 status changed to scheduled', NULL, '2026-04-09 13:21:32'),
(76, 1, 'booking_status_change', 'booking', 16, 'Booking #16 status changed to in_progress', NULL, '2026-04-09 13:21:32'),
(77, 1, 'booking_status_change', 'booking', 16, 'Booking #16 status changed to completed', NULL, '2026-04-09 13:21:32'),
(78, 1, 'order_placed', 'order', 27, 'Placed order #ORD-20260409-152132-D3E51F for ₱1,444.00', '{\"total\":1444,\"items_count\":1}', '2026-04-09 13:21:32'),
(79, 1, 'booking_created', 'booking', 17, 'New service booking #17 submitted', NULL, '2026-04-09 13:21:37'),
(80, 1, 'booking_status_change', 'booking', 17, 'Booking #17 status changed to approved', NULL, '2026-04-09 13:21:37'),
(81, 1, 'booking_status_change', 'booking', 17, 'Booking #17 status changed to scheduled', NULL, '2026-04-09 13:21:37'),
(82, 1, 'booking_status_change', 'booking', 17, 'Booking #17 status changed to in_progress', NULL, '2026-04-09 13:21:37'),
(83, 1, 'booking_status_change', 'booking', 17, 'Booking #17 status changed to completed', NULL, '2026-04-09 13:21:37'),
(84, 1, 'order_placed', 'order', 28, 'Placed order #ORD-20260409-152137-A2BC13 for ₱1,544.00', '{\"total\":1544,\"items_count\":1}', '2026-04-09 13:21:37'),
(85, 1, 'order_status_change', 'order', 28, 'Order #ORD-20260409-152137-A2BC13 status changed to confirmed', NULL, '2026-04-09 13:21:37'),
(86, 1, 'order_status_change', 'order', 28, 'Order #ORD-20260409-152137-A2BC13 status changed to processing', NULL, '2026-04-09 13:21:37'),
(87, 1, 'order_status_change', 'order', 28, 'Order #ORD-20260409-152137-A2BC13 status changed to completed', NULL, '2026-04-09 13:21:37'),
(88, 22, 'order_status_change', 'order', 29, 'Order #ORD-20260409-155033-49999B status changed to confirmed', NULL, '2026-04-09 13:50:49'),
(89, 22, 'order_status_change', 'order', 29, 'Order #ORD-20260409-155033-49999B status changed to processing', NULL, '2026-04-09 13:50:51'),
(90, 22, 'order_status_change', 'order', 29, 'Order #ORD-20260409-155033-49999B status changed to ready_for_pickup', NULL, '2026-04-09 13:50:52'),
(91, 22, 'order_status_change', 'order', 29, 'Order #ORD-20260409-155033-49999B status changed to completed', NULL, '2026-04-09 13:50:53'),
(92, 1, 'booking_created', 'booking', 20, 'New service booking #20 submitted', NULL, '2026-04-12 19:54:21'),
(93, 1, 'order_placed', 'order', 32, 'Placed order #ORD-20260412-215421-9CE55C for ₱1,954.00', '{\"total\":1954,\"items_count\":1}', '2026-04-12 19:54:21'),
(94, 1, 'order_status_change', 'order', 32, 'Order #ORD-20260412-215421-9CE55C status changed to processing', NULL, '2026-04-12 19:54:21'),
(95, 1, 'order_status_change', 'order', 32, 'Order #ORD-20260412-215421-9CE55C status changed to cancelled', NULL, '2026-04-12 19:54:21'),
(96, 1, 'booking_created', 'booking', 21, 'New service booking #21 submitted', NULL, '2026-04-12 19:54:52'),
(97, 1, 'order_placed', 'order', 33, 'Placed order #ORD-20260412-215452-B1C6FA for ₱1,954.00', '{\"total\":1954,\"items_count\":1}', '2026-04-12 19:54:52'),
(98, 1, 'order_status_change', 'order', 33, 'Order #ORD-20260412-215452-B1C6FA status changed to processing', NULL, '2026-04-12 19:54:52'),
(99, 1, 'order_status_change', 'order', 33, 'Order #ORD-20260412-215452-B1C6FA status changed to cancelled', NULL, '2026-04-12 19:54:52'),
(100, 1, 'order_status_change', 'order', 33, 'Order #ORD-20260412-215452-B1C6FA status changed to ready_for_pickup', NULL, '2026-04-13 04:36:00'),
(101, 1, 'booking_created', 'booking', 22, 'New service booking #22 submitted', NULL, '2026-04-13 04:50:57'),
(102, 1, 'order_placed', 'order', 34, 'Placed order #ORD-20260413-065057-E0C445 for ₱1,954.00', '{\"total\":1954,\"items_count\":1}', '2026-04-13 04:50:57'),
(103, 1, 'order_status_change', 'order', 34, 'Order #ORD-20260413-065057-E0C445 status changed to processing', NULL, '2026-04-13 04:50:57'),
(104, 1, 'order_status_change', 'order', 34, 'Order #ORD-20260413-065057-E0C445 status changed to cancelled', NULL, '2026-04-13 04:50:57'),
(105, 1, 'booking_created', 'booking', 23, 'New service booking #23 submitted', NULL, '2026-04-13 04:51:18'),
(106, 1, 'booking_status_change', 'booking', 23, 'Booking #23 status changed to approved', NULL, '2026-04-13 04:51:18'),
(107, 1, 'booking_status_change', 'booking', 23, 'Booking #23 status changed to scheduled', NULL, '2026-04-13 04:51:18'),
(108, 1, 'booking_status_change', 'booking', 23, 'Booking #23 status changed to in_progress', NULL, '2026-04-13 04:51:18'),
(109, 1, 'booking_created', 'booking', 24, 'New service booking #24 submitted', NULL, '2026-04-13 04:51:18'),
(110, 1, 'booking_status_change', 'booking', 24, 'Booking #24 status changed to approved', NULL, '2026-04-13 04:51:18'),
(111, 1, 'booking_status_change', 'booking', 24, 'Booking #24 status changed to scheduled', NULL, '2026-04-13 04:51:18'),
(112, 1, 'booking_status_change', 'booking', 24, 'Booking #24 status changed to in_progress', NULL, '2026-04-13 04:51:18'),
(113, 1, 'booking_status_change', 'booking', 23, 'Booking #23 status changed to completed', NULL, '2026-04-13 04:51:18'),
(114, 1, 'booking_status_change', 'booking', 24, 'Booking #24 status changed to completed', NULL, '2026-04-13 04:51:18'),
(115, 1, 'order_placed', 'order', 36, 'Placed order #ORD-20260413-065118-E6AD9F for ₱704.00', '{\"total\":704,\"items_count\":1}', '2026-04-13 04:51:18'),
(116, 1, 'order_status_change', 'order', 36, 'Order #ORD-20260413-065118-E6AD9F status changed to confirmed', NULL, '2026-04-13 04:51:18'),
(117, 1, 'order_placed', 'order', 37, 'Placed order #ORD-20260413-065118-248682 for ₱1,108.00', '{\"total\":1108,\"items_count\":1}', '2026-04-13 04:51:18'),
(118, 1, 'order_status_change', 'order', 36, 'Order #ORD-20260413-065118-E6AD9F status changed to processing', NULL, '2026-04-13 04:51:18'),
(119, 1, 'order_status_change', 'order', 36, 'Order #ORD-20260413-065118-E6AD9F status changed to completed', NULL, '2026-04-13 04:51:18'),
(120, 1, 'booking_created', 'booking', 25, 'New service booking #25 submitted', NULL, '2026-04-13 04:54:37'),
(121, 1, 'order_placed', 'order', 38, 'Placed order #ORD-20260413-065437-BBF846 for ₱1,954.00', '{\"total\":1954,\"items_count\":1}', '2026-04-13 04:54:37'),
(122, 1, 'order_status_change', 'order', 38, 'Order #ORD-20260413-065437-BBF846 status changed to processing', NULL, '2026-04-13 04:54:37'),
(123, 1, 'order_status_change', 'order', 38, 'Order #ORD-20260413-065437-BBF846 status changed to cancelled', NULL, '2026-04-13 04:54:37'),
(124, 1, 'booking_created', 'booking', 26, 'New service booking #26 submitted', NULL, '2026-04-13 04:54:40'),
(125, 1, 'booking_status_change', 'booking', 26, 'Booking #26 status changed to approved', NULL, '2026-04-13 04:54:40'),
(126, 1, 'booking_status_change', 'booking', 26, 'Booking #26 status changed to scheduled', NULL, '2026-04-13 04:54:40'),
(127, 1, 'booking_status_change', 'booking', 26, 'Booking #26 status changed to in_progress', NULL, '2026-04-13 04:54:40'),
(128, 1, 'booking_status_change', 'booking', 26, 'Booking #26 status changed to completed', NULL, '2026-04-13 04:54:41'),
(129, 1, 'order_placed', 'order', 39, 'Placed order #ORD-20260413-065441-CD281B for ₱704.00', '{\"total\":704,\"items_count\":1}', '2026-04-13 04:54:41'),
(130, 1, 'order_status_change', 'order', 39, 'Order #ORD-20260413-065441-CD281B status changed to confirmed', NULL, '2026-04-13 04:54:41'),
(131, 1, 'order_status_change', 'order', 39, 'Order #ORD-20260413-065441-CD281B status changed to processing', NULL, '2026-04-13 04:54:41'),
(132, 1, 'order_status_change', 'order', 39, 'Order #ORD-20260413-065441-CD281B status changed to completed', NULL, '2026-04-13 04:54:41'),
(133, 1, 'booking_created', 'booking', 27, 'New service booking #27 submitted', NULL, '2026-04-13 04:54:43'),
(134, 1, 'booking_status_change', 'booking', 27, 'Booking #27 status changed to approved', NULL, '2026-04-13 04:54:43'),
(135, 1, 'booking_status_change', 'booking', 27, 'Booking #27 status changed to scheduled', NULL, '2026-04-13 04:54:43'),
(136, 1, 'booking_status_change', 'booking', 27, 'Booking #27 status changed to in_progress', NULL, '2026-04-13 04:54:43'),
(137, 1, 'booking_status_change', 'booking', 27, 'Booking #27 status changed to completed', NULL, '2026-04-13 04:54:43'),
(138, 1, 'order_placed', 'order', 41, 'Placed order #ORD-20260413-065443-42F21C for ₱604.00', '{\"total\":604,\"items_count\":1}', '2026-04-13 04:54:43'),
(139, 1, 'booking_created', 'booking', 28, 'New service booking #28 submitted', NULL, '2026-04-13 05:54:20'),
(140, 1, 'order_placed', 'order', 42, 'Placed order #ORD-20260413-075421-751924 for ₱1,954.00', '{\"total\":1954,\"items_count\":1}', '2026-04-13 05:54:21'),
(141, 1, 'order_status_change', 'order', 42, 'Order #ORD-20260413-075421-751924 status changed to processing', NULL, '2026-04-13 05:54:21'),
(142, 1, 'order_status_change', 'order', 42, 'Order #ORD-20260413-075421-751924 status changed to cancelled', NULL, '2026-04-13 05:54:21'),
(143, 1, 'booking_created', 'booking', 29, 'New service booking #29 submitted', NULL, '2026-04-13 05:54:21'),
(144, 1, 'booking_status_change', 'booking', 29, 'Booking #29 status changed to approved', NULL, '2026-04-13 05:54:21'),
(145, 1, 'booking_status_change', 'booking', 29, 'Booking #29 status changed to scheduled', NULL, '2026-04-13 05:54:21'),
(146, 1, 'booking_status_change', 'booking', 29, 'Booking #29 status changed to in_progress', NULL, '2026-04-13 05:54:21'),
(147, 1, 'booking_created', 'booking', 30, 'New service booking #30 submitted', NULL, '2026-04-13 05:54:21'),
(148, 1, 'booking_status_change', 'booking', 30, 'Booking #30 status changed to approved', NULL, '2026-04-13 05:54:21'),
(149, 1, 'booking_status_change', 'booking', 30, 'Booking #30 status changed to scheduled', NULL, '2026-04-13 05:54:21'),
(150, 1, 'booking_status_change', 'booking', 30, 'Booking #30 status changed to in_progress', NULL, '2026-04-13 05:54:21'),
(151, 1, 'booking_status_change', 'booking', 29, 'Booking #29 status changed to completed', NULL, '2026-04-13 05:54:21'),
(152, 1, 'booking_status_change', 'booking', 30, 'Booking #30 status changed to completed', NULL, '2026-04-13 05:54:21'),
(153, 1, 'order_placed', 'order', 44, 'Placed order #ORD-20260413-075421-66489D for ₱704.00', '{\"total\":704,\"items_count\":1}', '2026-04-13 05:54:21'),
(154, 1, 'order_status_change', 'order', 44, 'Order #ORD-20260413-075421-66489D status changed to confirmed', NULL, '2026-04-13 05:54:21'),
(155, 1, 'order_placed', 'order', 45, 'Placed order #ORD-20260413-075421-3E0E7B for ₱1,108.00', '{\"total\":1108,\"items_count\":1}', '2026-04-13 05:54:21'),
(156, 1, 'order_status_change', 'order', 44, 'Order #ORD-20260413-075421-66489D status changed to processing', NULL, '2026-04-13 05:54:21'),
(157, 1, 'order_status_change', 'order', 44, 'Order #ORD-20260413-075421-66489D status changed to completed', NULL, '2026-04-13 05:54:21'),
(158, 1, 'booking_created', 'booking', 32, 'New service booking #32 submitted', NULL, '2026-04-13 06:04:46'),
(159, 1, 'order_placed', 'order', 48, 'Placed order #ORD-20260413-080446-5A234A for ₱1,954.00', '{\"total\":1954,\"items_count\":1}', '2026-04-13 06:04:46'),
(160, 1, 'order_status_change', 'order', 48, 'Order #ORD-20260413-080446-5A234A status changed to processing', NULL, '2026-04-13 06:04:46'),
(161, 1, 'order_status_change', 'order', 48, 'Order #ORD-20260413-080446-5A234A status changed to cancelled', NULL, '2026-04-13 06:04:46'),
(162, 1, 'booking_created', 'booking', 33, 'New service booking #33 submitted', NULL, '2026-04-13 06:04:46'),
(163, 1, 'booking_status_change', 'booking', 33, 'Booking #33 status changed to approved', NULL, '2026-04-13 06:04:46'),
(164, 1, 'booking_status_change', 'booking', 33, 'Booking #33 status changed to scheduled', NULL, '2026-04-13 06:04:46'),
(165, 1, 'booking_status_change', 'booking', 33, 'Booking #33 status changed to in_progress', NULL, '2026-04-13 06:04:46'),
(166, 1, 'booking_status_change', 'booking', 33, 'Booking #33 status changed to completed', NULL, '2026-04-13 06:04:46'),
(167, 1, 'order_placed', 'order', 49, 'Placed order #ORD-20260413-080446-D39DE0 for ₱704.00', '{\"total\":704,\"items_count\":1}', '2026-04-13 06:04:46'),
(168, 1, 'order_status_change', 'order', 49, 'Order #ORD-20260413-080446-D39DE0 status changed to confirmed', NULL, '2026-04-13 06:04:46'),
(169, 1, 'order_status_change', 'order', 49, 'Order #ORD-20260413-080446-D39DE0 status changed to processing', NULL, '2026-04-13 06:04:46'),
(170, 1, 'order_status_change', 'order', 49, 'Order #ORD-20260413-080446-D39DE0 status changed to completed', NULL, '2026-04-13 06:04:46'),
(171, 1, 'booking_created', 'booking', 34, 'New service booking #34 submitted', NULL, '2026-04-13 06:04:46'),
(172, 1, 'booking_status_change', 'booking', 34, 'Booking #34 status changed to approved', NULL, '2026-04-13 06:04:46'),
(173, 1, 'booking_status_change', 'booking', 34, 'Booking #34 status changed to scheduled', NULL, '2026-04-13 06:04:46'),
(174, 1, 'booking_status_change', 'booking', 34, 'Booking #34 status changed to in_progress', NULL, '2026-04-13 06:04:46'),
(175, 1, 'booking_status_change', 'booking', 34, 'Booking #34 status changed to completed', NULL, '2026-04-13 06:04:47'),
(176, 1, 'order_placed', 'order', 51, 'Placed order #ORD-20260413-080447-D96B41 for ₱604.00', '{\"total\":604,\"items_count\":1}', '2026-04-13 06:04:47');

-- --------------------------------------------------------

--
-- Table structure for table `dev_sync_heartbeat`
--

CREATE TABLE `dev_sync_heartbeat` (
  `id` int(10) UNSIGNED NOT NULL,
  `note` varchar(100) NOT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `dev_sync_heartbeat`
--

INSERT INTO `dev_sync_heartbeat` (`id`, `note`, `updated_at`) VALUES
(1, 'migration system active', '2026-04-06 16:14:48');

-- --------------------------------------------------------

--
-- Table structure for table `employees`
--

CREATE TABLE `employees` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `tenant_id` int(11) NOT NULL,
  `first_name` varchar(100) NOT NULL,
  `last_name` varchar(100) NOT NULL,
  `job_title` varchar(100) DEFAULT NULL,
  `job_title_id` int(11) DEFAULT NULL,
  `role` varchar(50) NOT NULL DEFAULT 'staff',
  `work_schedule` varchar(255) DEFAULT NULL,
  `hire_date` date DEFAULT NULL,
  `status` varchar(20) DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `employees`
--

INSERT INTO `employees` (`id`, `user_id`, `tenant_id`, `first_name`, `last_name`, `job_title`, `job_title_id`, `role`, `work_schedule`, `hire_date`, `status`, `created_at`, `updated_at`) VALUES
(1, 6, 1, 'John', 'Tampilic', 'Mechanic', 2, 'staff', NULL, NULL, 'active', '2026-04-09 09:35:58', '2026-04-12 19:46:49'),
(3, 2, 1, 'Operations', 'Manager', 'Operations Manager', NULL, 'manager', NULL, NULL, 'active', '2026-04-09 11:06:21', '2026-04-09 11:06:21'),
(4, 3, 1, 'Front', 'Desk Staff', 'Front Desk Staff', NULL, 'staff', NULL, NULL, 'active', '2026-04-09 11:06:21', '2026-04-09 11:06:21'),
(5, 5, 1, 'John', '', 'Front Desk Staff', NULL, 'staff', NULL, NULL, 'active', '2026-04-09 11:06:21', '2026-04-09 11:06:21'),
(19, 22, 1, 'John', 'Tampilic', '', NULL, 'staff', NULL, NULL, 'active', '2026-04-09 17:09:35', '2026-04-09 17:09:35');

-- --------------------------------------------------------

--
-- Table structure for table `employee_leaves`
--

CREATE TABLE `employee_leaves` (
  `id` int(11) NOT NULL,
  `employee_id` int(11) NOT NULL,
  `leave_type` varchar(100) DEFAULT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `status` varchar(20) DEFAULT 'pending',
  `reason` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `employee_leaves`
--

INSERT INTO `employee_leaves` (`id`, `employee_id`, `leave_type`, `start_date`, `end_date`, `status`, `reason`, `created_at`) VALUES
(1, 1, 'vacation', '2026-04-16', '2026-04-18', 'pending', 'Family trip to Baguio', '2026-04-09 11:38:51');

-- --------------------------------------------------------

--
-- Table structure for table `hr_work_items`
--

CREATE TABLE `hr_work_items` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `employee_id` int(11) NOT NULL,
  `work_type` varchar(50) NOT NULL,
  `source_type` varchar(50) NOT NULL,
  `source_id` varchar(64) NOT NULL,
  `title` varchar(160) NOT NULL,
  `details` text DEFAULT NULL,
  `status` varchar(30) NOT NULL DEFAULT 'queued',
  `due_at` datetime DEFAULT NULL,
  `assigned_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `hr_work_items`
--

INSERT INTO `hr_work_items` (`id`, `employee_id`, `work_type`, `source_type`, `source_id`, `title`, `details`, `status`, `due_at`, `assigned_by`, `created_at`, `updated_at`) VALUES
(1, 1, 'order_fulfillment', 'order', '29', 'Continue order #ORD-20260409-155033-49999B', 'Order moved to ready_for_pickup.', 'in_progress', '2026-04-10 15:50:34', NULL, '2026-04-09 13:50:34', '2026-04-09 13:50:52'),
(4, 3, 'order_fulfillment', 'order', '33', 'Continue order #ORD-20260412-215452-B1C6FA', 'Order moved to ready_for_pickup.', 'queued', '2026-04-14 06:36:00', 21, '2026-04-13 04:36:00', '2026-04-13 04:36:00'),
(5, 4, 'order_fulfillment', 'order', '46', 'Fulfill order #ORD-20260413-075710-DE7975', 'Prepare and process customer order.', 'queued', '2026-04-14 07:57:10', NULL, '2026-04-13 05:57:10', '2026-04-13 05:57:10'),
(6, 5, 'service_booking', 'booking', '31', 'Review booking #31', 'Customer booking request needs scheduling.', 'queued', '2026-04-14 08:00:01', NULL, '2026-04-13 06:00:01', '2026-04-13 06:00:01'),
(7, 19, 'order_fulfillment', 'order', '47', 'Fulfill order #ORD-20260413-080415-D96772', 'Prepare and process customer order.', 'queued', '2026-04-14 08:04:15', NULL, '2026-04-13 06:04:15', '2026-04-13 06:04:15');

-- --------------------------------------------------------

--
-- Table structure for table `inventory_alerts`
--

CREATE TABLE `inventory_alerts` (
  `id` int(11) NOT NULL,
  `supply_id` int(11) NOT NULL,
  `alert_type` varchar(50) DEFAULT NULL,
  `current_quantity` int(11) DEFAULT NULL,
  `threshold_quantity` int(11) DEFAULT NULL,
  `status` varchar(20) DEFAULT 'active',
  `resolved_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `inventory_alerts`
--

INSERT INTO `inventory_alerts` (`id`, `supply_id`, `alert_type`, `current_quantity`, `threshold_quantity`, `status`, `resolved_at`, `created_at`) VALUES
(1, 5, 'low_stock', 5, 12, 'active', NULL, '2026-04-09 11:54:50'),
(2, 3, 'low_stock', 5, 10, 'active', NULL, '2026-04-09 13:04:02'),
(3, 4, 'low_stock', 4, 5, 'active', NULL, '2026-04-09 13:50:34');

-- --------------------------------------------------------

--
-- Table structure for table `inventory_transactions`
--

CREATE TABLE `inventory_transactions` (
  `id` int(11) NOT NULL,
  `supply_id` int(11) NOT NULL,
  `transaction_type` varchar(50) DEFAULT NULL,
  `quantity_change` int(11) DEFAULT NULL,
  `reason` varchar(255) DEFAULT NULL,
  `reference_id` int(11) DEFAULT NULL,
  `old_quantity` int(11) DEFAULT NULL,
  `new_quantity` int(11) DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `inventory_transactions`
--

INSERT INTO `inventory_transactions` (`id`, `supply_id`, `transaction_type`, `quantity_change`, `reason`, `reference_id`, `old_quantity`, `new_quantity`, `created_by`, `created_at`) VALUES
(1, 1, 'sold', -5, 'Order #ORD-SEED-001', 1, 100, 95, NULL, '2026-04-06 16:14:50'),
(2, 4, 'sold', -2, 'Order #ORD-SEED-002', 2, 100, 98, NULL, '2026-04-06 16:14:50'),
(3, 4, 'sold', -5, 'Order #ORD-SEED-002', 2, 100, 95, NULL, '2026-04-06 16:14:50'),
(4, 2, 'sold', -2, 'Order #ORD-SEED-002', 2, 100, 98, NULL, '2026-04-06 16:14:50'),
(5, 3, 'sold', -1, 'Order #ORD-SEED-003', 3, 100, 99, NULL, '2026-04-06 16:14:50'),
(6, 2, 'sold', -5, 'Order #ORD-SEED-003', 3, 100, 95, NULL, '2026-04-06 16:14:50'),
(7, 1, 'sold', -3, 'Order #ORD-SEED-003', 3, 100, 97, NULL, '2026-04-06 16:14:50'),
(8, 3, 'sold', -1, 'Order #ORD-SEED-004', 4, 100, 99, NULL, '2026-04-06 16:14:50'),
(9, 2, 'sold', -4, 'Order #ORD-SEED-004', 4, 100, 96, NULL, '2026-04-06 16:14:50'),
(10, 2, 'sold', -4, 'Order #ORD-SEED-004', 4, 100, 96, NULL, '2026-04-06 16:14:50'),
(11, 1, 'order_deduction', -2, 'Order #7', 7, NULL, NULL, NULL, '2026-04-09 11:16:55'),
(12, 1, 'order_deduction', -2, 'Order #8', 8, NULL, NULL, NULL, '2026-04-09 11:17:35'),
(13, 1, 'order_deduction', -2, 'Order #9', 9, NULL, NULL, NULL, '2026-04-09 11:17:52'),
(14, 1, 'order_cancelled_restore', 2, 'Order #9 cancelled - stock restored', 9, NULL, NULL, NULL, '2026-04-09 11:17:52'),
(15, 1, 'order_deduction', -2, 'Order #10', 10, NULL, NULL, NULL, '2026-04-09 11:54:50'),
(16, 2, 'order_deduction', -2, 'Order #10', 10, NULL, NULL, NULL, '2026-04-09 11:54:50'),
(17, 5, 'order_deduction', -1, 'Order #10', 10, NULL, NULL, NULL, '2026-04-09 11:54:50'),
(18, 5, 'order_deduction', -1, 'Order #11', 11, NULL, NULL, NULL, '2026-04-09 12:01:22'),
(22, 5, 'order_deduction', -1, 'Order #13', 13, NULL, NULL, NULL, '2026-04-09 12:17:13'),
(25, 3, 'order_deduction', -1, 'Order #15', 15, NULL, NULL, NULL, '2026-04-09 12:20:10'),
(26, 3, 'order_deduction', -1, 'Order #16', 16, NULL, NULL, NULL, '2026-04-09 12:20:20'),
(33, 3, 'order_deduction', -2, 'Order #20', 20, NULL, NULL, 2, '2026-04-09 13:03:35'),
(36, 3, 'order_deduction', -2, 'Order #22', 22, NULL, NULL, 2, '2026-04-09 13:04:02'),
(40, 3, 'order_deduction', -1, 'Order #24', 24, NULL, NULL, 2, '2026-04-09 13:06:22'),
(41, 3, 'order_deduction', -1, 'Order #25', 25, NULL, NULL, 2, '2026-04-09 13:06:28'),
(45, 3, 'order_deduction', -1, 'Order #27', 27, NULL, NULL, 2, '2026-04-09 13:21:32'),
(46, 3, 'order_deduction', -1, 'Order #28', 28, NULL, NULL, 2, '2026-04-09 13:21:37'),
(48, 4, 'order_deduction', -1, 'Order #29', 29, NULL, NULL, NULL, '2026-04-09 13:50:33'),
(51, 1, 'order_deduction', -2, 'Order #32', 32, NULL, NULL, 21, '2026-04-12 19:54:21'),
(52, 1, 'order_cancelled_restore', 2, 'Order #32 cancelled - stock restored', 32, NULL, NULL, 21, '2026-04-12 19:54:21'),
(53, 1, 'order_deduction', -2, 'Order #33', 33, NULL, NULL, 21, '2026-04-12 19:54:52'),
(54, 1, 'order_cancelled_restore', 2, 'Order #33 cancelled - stock restored', 33, NULL, NULL, 21, '2026-04-12 19:54:52'),
(55, 1, 'order_deduction', -2, 'Order #34', 34, NULL, NULL, 21, '2026-04-13 04:50:57'),
(56, 1, 'order_cancelled_restore', 2, 'Order #34 cancelled - stock restored', 34, NULL, NULL, 21, '2026-04-13 04:50:57'),
(59, 6, 'order_deduction', -1, 'Order #36', 36, NULL, NULL, 21, '2026-04-13 04:51:18'),
(60, 6, 'order_deduction', -2, 'Order #37', 37, NULL, NULL, 21, '2026-04-13 04:51:18'),
(62, 1, 'order_deduction', -2, 'Order #38', 38, NULL, NULL, 21, '2026-04-13 04:54:37'),
(63, 1, 'order_cancelled_restore', 2, 'Order #38 cancelled - stock restored', 38, NULL, NULL, 21, '2026-04-13 04:54:37'),
(64, 6, 'order_deduction', -1, 'Order #39', 39, NULL, NULL, 21, '2026-04-13 04:54:41'),
(68, 6, 'order_deduction', -1, 'Order #41', 41, NULL, NULL, 21, '2026-04-13 04:54:43'),
(69, 1, 'order_deduction', -2, 'Order #42', 42, NULL, NULL, 21, '2026-04-13 05:54:21'),
(71, 1, 'order_cancelled_restore', 2, 'Order #42 cancelled - stock restored', 42, NULL, NULL, 21, '2026-04-13 05:54:21'),
(73, 6, 'order_deduction', -1, 'Order #44', 44, NULL, NULL, 21, '2026-04-13 05:54:21'),
(74, 6, 'order_deduction', -2, 'Order #45', 45, NULL, NULL, 21, '2026-04-13 05:54:21'),
(76, 2, 'order_deduction', -1, 'Order #46', 46, NULL, NULL, NULL, '2026-04-13 05:57:10'),
(77, 2, 'order_deduction', -1, 'Order #47', 47, NULL, NULL, NULL, '2026-04-13 06:04:15'),
(78, 1, 'order_deduction', -2, 'Order #48', 48, NULL, NULL, 21, '2026-04-13 06:04:46'),
(79, 1, 'order_cancelled_restore', 2, 'Order #48 cancelled - stock restored', 48, NULL, NULL, 21, '2026-04-13 06:04:46'),
(80, 6, 'order_deduction', -1, 'Order #49', 49, NULL, NULL, 21, '2026-04-13 06:04:46'),
(84, 6, 'order_deduction', -1, 'Order #51', 51, NULL, NULL, 21, '2026-04-13 06:04:47');

-- --------------------------------------------------------

--
-- Table structure for table `invoices`
--

CREATE TABLE `invoices` (
  `id` int(11) NOT NULL,
  `invoice_number` varchar(100) NOT NULL,
  `customer_id` int(11) DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `status` varchar(50) DEFAULT 'draft',
  `total_amount` decimal(12,2) DEFAULT 0.00,
  `due_date` date DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `paid_at` timestamp NULL DEFAULT NULL,
  `notes` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `invoices`
--

INSERT INTO `invoices` (`id`, `invoice_number`, `customer_id`, `created_by`, `status`, `total_amount`, `due_date`, `created_at`, `paid_at`, `notes`) VALUES
(1, 'INV-ORD-20260409-131655-839C5A', 1, NULL, 'draft', 1954.00, '2026-04-16', '2026-04-09 11:16:55', NULL, NULL),
(2, 'INV-ORD-20260409-131735-AD321D', 1, NULL, 'draft', 1954.00, '2026-04-16', '2026-04-09 11:17:35', NULL, NULL),
(3, 'INV-ORD-20260409-131752-1456B1', 1, NULL, 'draft', 1954.00, '2026-04-16', '2026-04-09 11:17:52', NULL, NULL),
(5, 'INV-ORD-20260409-135450-00578B', 1, NULL, 'paid', 6472.00, '2026-04-16', '2026-04-09 11:54:50', '2026-04-09 11:54:50', NULL),
(7, 'SVC-20260409-6', 1, NULL, 'paid', 500.00, '2026-04-09', '2026-04-09 12:01:22', '2026-04-09 06:01:22', NULL),
(8, 'INV-ORD-20260409-140122-086891', 1, NULL, 'paid', 3784.00, '2026-04-16', '2026-04-09 12:01:22', '2026-04-09 12:01:22', NULL),
(10, 'SVC-20260409-7', 1, NULL, 'paid', 500.00, '2026-04-09', '2026-04-09 12:17:13', '2026-04-09 06:17:13', NULL),
(11, 'INV-ORD-20260409-141713-F5D7F9', 1, NULL, 'draft', 3684.00, '2026-04-16', '2026-04-09 12:17:13', NULL, NULL),
(13, 'SVC-20260409-8', 1, NULL, 'paid', 500.00, '2026-04-09', '2026-04-09 12:20:10', '2026-04-09 06:20:10', NULL),
(14, 'INV-ORD-20260409-142010-7E4BA1', 1, NULL, 'draft', 1444.00, '2026-04-16', '2026-04-09 12:20:10', NULL, NULL),
(16, 'SVC-20260409-9', 1, NULL, 'paid', 500.00, '2026-04-09', '2026-04-09 12:20:20', '2026-04-09 06:20:20', NULL),
(17, 'INV-ORD-20260409-142020-F5C2D1', 1, NULL, 'paid', 1544.00, '2026-04-16', '2026-04-09 12:20:20', '2026-04-09 12:20:21', NULL),
(20, 'SVC-20260409-11', 1, NULL, 'paid', 500.00, '2026-04-09', '2026-04-09 13:03:35', '2026-04-09 07:03:35', NULL),
(21, 'INV-ORD-20260409-150335-F884B3', 1, NULL, 'draft', 2788.00, '2026-04-16', '2026-04-09 13:03:35', NULL, NULL),
(24, 'SVC-20260409-13', 1, NULL, 'paid', 500.00, '2026-04-09', '2026-04-09 13:04:02', '2026-04-09 07:04:02', NULL),
(25, 'INV-ORD-20260409-150402-F1C485', 1, NULL, 'paid', 2888.00, '2026-04-16', '2026-04-09 13:04:02', '2026-04-09 13:04:02', NULL),
(27, 'SVC-20260409-14', 1, NULL, 'paid', 500.00, '2026-04-09', '2026-04-09 13:06:22', '2026-04-09 07:06:22', NULL),
(28, 'INV-ORD-20260409-150622-78EA6E', 1, NULL, 'draft', 1444.00, '2026-04-16', '2026-04-09 13:06:22', NULL, NULL),
(30, 'SVC-20260409-15', 1, NULL, 'paid', 500.00, '2026-04-09', '2026-04-09 13:06:28', '2026-04-09 07:06:28', NULL),
(31, 'INV-ORD-20260409-150628-9BE566', 1, NULL, 'paid', 1544.00, '2026-04-16', '2026-04-09 13:06:28', '2026-04-09 13:06:28', NULL),
(33, 'SVC-20260409-16', 1, NULL, 'paid', 500.00, '2026-04-09', '2026-04-09 13:21:32', '2026-04-09 07:21:32', NULL),
(34, 'INV-ORD-20260409-152132-D3E51F', 1, NULL, 'draft', 1444.00, '2026-04-16', '2026-04-09 13:21:32', NULL, NULL),
(36, 'SVC-20260409-17', 1, NULL, 'paid', 500.00, '2026-04-09', '2026-04-09 13:21:37', '2026-04-09 07:21:37', NULL),
(37, 'INV-ORD-20260409-152137-A2BC13', 1, NULL, 'paid', 1544.00, '2026-04-16', '2026-04-09 13:21:37', '2026-04-09 13:21:37', NULL),
(38, 'INV-ORD-20260409-155033-49999B', 22, NULL, 'paid', 5240.00, '2026-04-16', '2026-04-09 13:50:33', '2026-04-09 13:50:53', NULL),
(39, 'INV-ORD-20260412-215421-9CE55C', 1, NULL, 'draft', 1954.00, '2026-04-19', '2026-04-12 19:54:21', NULL, NULL),
(40, 'INV-ORD-20260412-215452-B1C6FA', 1, NULL, 'draft', 1954.00, '2026-04-19', '2026-04-12 19:54:52', NULL, NULL),
(41, 'INV-ORD-20260413-065057-E0C445', 1, NULL, 'draft', 1954.00, '2026-04-20', '2026-04-13 04:50:57', NULL, NULL),
(44, 'SVC-20260413-23', 1, NULL, 'paid', 500.00, '2026-04-13', '2026-04-13 04:51:18', '2026-04-12 22:51:18', NULL),
(45, 'SVC-20260413-24', 1, NULL, 'paid', 500.00, '2026-04-13', '2026-04-13 04:51:18', '2026-04-12 22:51:18', NULL),
(46, 'INV-ORD-20260413-065118-E6AD9F', 1, NULL, 'paid', 704.00, '2026-04-20', '2026-04-13 04:51:18', '2026-04-13 04:51:18', NULL),
(47, 'INV-ORD-20260413-065118-248682', 1, NULL, 'draft', 1108.00, '2026-04-20', '2026-04-13 04:51:18', NULL, NULL),
(48, 'INV-ORD-20260413-065437-BBF846', 1, NULL, 'draft', 1954.00, '2026-04-20', '2026-04-13 04:54:37', NULL, NULL),
(50, 'SVC-20260413-26', 1, NULL, 'paid', 500.00, '2026-04-13', '2026-04-13 04:54:41', '2026-04-12 22:54:41', NULL),
(51, 'INV-ORD-20260413-065441-CD281B', 1, NULL, 'paid', 704.00, '2026-04-20', '2026-04-13 04:54:41', '2026-04-13 04:54:41', NULL),
(53, 'SVC-20260413-27', 1, NULL, 'paid', 500.00, '2026-04-13', '2026-04-13 04:54:43', '2026-04-12 22:54:43', NULL),
(54, 'INV-ORD-20260413-065443-42F21C', 1, NULL, 'draft', 604.00, '2026-04-20', '2026-04-13 04:54:43', NULL, NULL),
(55, 'INV-ORD-20260413-075421-751924', 1, NULL, 'draft', 1954.00, '2026-04-20', '2026-04-13 05:54:21', NULL, NULL),
(58, 'SVC-20260413-29', 1, NULL, 'paid', 500.00, '2026-04-13', '2026-04-13 05:54:21', '2026-04-12 23:54:21', NULL),
(59, 'SVC-20260413-30', 1, NULL, 'paid', 500.00, '2026-04-13', '2026-04-13 05:54:21', '2026-04-12 23:54:21', NULL),
(60, 'INV-ORD-20260413-075421-66489D', 1, NULL, 'paid', 704.00, '2026-04-20', '2026-04-13 05:54:21', '2026-04-13 05:54:21', NULL),
(61, 'INV-ORD-20260413-075421-3E0E7B', 1, NULL, 'draft', 1108.00, '2026-04-20', '2026-04-13 05:54:21', NULL, NULL),
(62, 'INV-ORD-20260413-075710-DE7975', 29, NULL, 'draft', 592.00, '2026-04-20', '2026-04-13 05:57:10', NULL, NULL),
(63, 'INV-ORD-20260413-080415-D96772', 29, NULL, 'draft', 592.00, '2026-04-20', '2026-04-13 06:04:15', NULL, NULL),
(64, 'INV-ORD-20260413-080446-5A234A', 1, NULL, 'draft', 1954.00, '2026-04-20', '2026-04-13 06:04:46', NULL, NULL),
(66, 'SVC-20260413-33', 1, NULL, 'paid', 500.00, '2026-04-13', '2026-04-13 06:04:46', '2026-04-13 00:04:46', NULL),
(67, 'INV-ORD-20260413-080446-D39DE0', 1, NULL, 'paid', 704.00, '2026-04-20', '2026-04-13 06:04:46', '2026-04-13 06:04:46', NULL),
(69, 'SVC-20260413-34', 1, NULL, 'paid', 500.00, '2026-04-13', '2026-04-13 06:04:46', '2026-04-13 00:04:46', NULL),
(70, 'INV-ORD-20260413-080447-D96B41', 1, NULL, 'draft', 604.00, '2026-04-20', '2026-04-13 06:04:47', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `invoice_items`
--

CREATE TABLE `invoice_items` (
  `id` int(11) NOT NULL,
  `invoice_id` int(11) NOT NULL,
  `supply_id` int(11) DEFAULT NULL,
  `description` varchar(255) DEFAULT NULL,
  `quantity` int(11) NOT NULL,
  `unit_price` decimal(10,2) NOT NULL,
  `subtotal` decimal(12,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `journal_entries`
--

CREATE TABLE `journal_entries` (
  `id` int(11) NOT NULL,
  `entry_date` date NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `debit_account` varchar(100) DEFAULT NULL,
  `credit_account` varchar(100) DEFAULT NULL,
  `amount` decimal(12,2) NOT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `journal_entries`
--

INSERT INTO `journal_entries` (`id`, `entry_date`, `description`, `debit_account`, `credit_account`, `amount`, `created_by`, `created_at`) VALUES
(1, '2026-04-09', 'Order revenue recognized for order #ORD-20260409-131655-839C5A', 'Accounts Receivable', 'Sales Revenue', 1954.00, NULL, '2026-04-09 11:16:55'),
(2, '2026-04-09', 'Order revenue recognized for order #ORD-20260409-131735-AD321D', 'Accounts Receivable', 'Sales Revenue', 1954.00, NULL, '2026-04-09 11:17:35'),
(3, '2026-04-09', 'Order revenue recognized for order #ORD-20260409-131752-1456B1', 'Accounts Receivable', 'Sales Revenue', 1954.00, NULL, '2026-04-09 11:17:52'),
(4, '2026-04-09', 'Order revenue recognized for order #ORD-20260409-135450-00578B', 'Accounts Receivable', 'Sales Revenue', 6472.00, NULL, '2026-04-09 11:54:50'),
(5, '2026-04-09', 'Revenue recognized on completion of order #ORD-20260409-135450-00578B', 'Cash / Bank', 'Sales Revenue', 6472.00, NULL, '2026-04-09 11:54:50'),
(6, '2026-04-09', 'Service revenue on completion of booking #BKG-6', 'Cash / Bank', 'Service Revenue', 500.00, NULL, '2026-04-09 12:01:22'),
(7, '2026-04-09', 'Order revenue recognized for order #ORD-20260409-140122-086891', 'Accounts Receivable', 'Sales Revenue', 3784.00, NULL, '2026-04-09 12:01:22'),
(8, '2026-04-09', 'Revenue recognized on completion of order #ORD-20260409-140122-086891', 'Cash / Bank', 'Sales Revenue', 3784.00, NULL, '2026-04-09 12:01:22'),
(9, '2026-04-09', 'Service revenue on completion of booking #BKG-7', 'Cash / Bank', 'Service Revenue', 500.00, NULL, '2026-04-09 12:17:13'),
(10, '2026-04-09', 'Order revenue recognized for order #ORD-20260409-141713-F5D7F9', 'Accounts Receivable', 'Sales Revenue', 3684.00, NULL, '2026-04-09 12:17:13'),
(11, '2026-04-09', 'Service revenue on completion of booking #BKG-8', 'Cash / Bank', 'Service Revenue', 500.00, NULL, '2026-04-09 12:20:10'),
(12, '2026-04-09', 'Order revenue recognized for order #ORD-20260409-142010-7E4BA1', 'Accounts Receivable', 'Sales Revenue', 1444.00, NULL, '2026-04-09 12:20:10'),
(13, '2026-04-09', 'Service revenue on completion of booking #BKG-9', 'Cash / Bank', 'Service Revenue', 500.00, NULL, '2026-04-09 12:20:20'),
(14, '2026-04-09', 'Order revenue recognized for order #ORD-20260409-142020-F5C2D1', 'Accounts Receivable', 'Sales Revenue', 1544.00, NULL, '2026-04-09 12:20:20'),
(15, '2026-04-09', 'Revenue recognized on completion of order #ORD-20260409-142020-F5C2D1', 'Cash / Bank', 'Sales Revenue', 1544.00, NULL, '2026-04-09 12:20:21'),
(17, '2026-04-09', 'Service revenue on completion of booking #BKG-11', 'Cash / Bank', 'Service Revenue', 500.00, 2, '2026-04-09 13:03:35'),
(18, '2026-04-09', 'Order revenue recognized for order #ORD-20260409-150335-F884B3', 'Accounts Receivable', 'Sales Revenue', 2788.00, 2, '2026-04-09 13:03:35'),
(20, '2026-04-09', 'Service revenue on completion of booking #BKG-13', 'Cash / Bank', 'Service Revenue', 500.00, 2, '2026-04-09 13:04:02'),
(21, '2026-04-09', 'Order revenue recognized for order #ORD-20260409-150402-F1C485', 'Accounts Receivable', 'Sales Revenue', 2888.00, 2, '2026-04-09 13:04:02'),
(22, '2026-04-09', 'Revenue recognized on completion of order #ORD-20260409-150402-F1C485', 'Cash / Bank', 'Sales Revenue', 2888.00, 2, '2026-04-09 13:04:02'),
(23, '2026-04-09', 'Service revenue on completion of booking #BKG-14', 'Cash / Bank', 'Service Revenue', 500.00, 2, '2026-04-09 13:06:22'),
(24, '2026-04-09', 'Order revenue recognized for order #ORD-20260409-150622-78EA6E', 'Accounts Receivable', 'Sales Revenue', 1444.00, 2, '2026-04-09 13:06:22'),
(25, '2026-04-09', 'Service revenue on completion of booking #BKG-15', 'Cash / Bank', 'Service Revenue', 500.00, 2, '2026-04-09 13:06:28'),
(26, '2026-04-09', 'Order revenue recognized for order #ORD-20260409-150628-9BE566', 'Accounts Receivable', 'Sales Revenue', 1544.00, 2, '2026-04-09 13:06:28'),
(27, '2026-04-09', 'Revenue recognized on completion of order #ORD-20260409-150628-9BE566', 'Cash / Bank', 'Sales Revenue', 1544.00, 2, '2026-04-09 13:06:28'),
(28, '2026-04-09', 'Service revenue on completion of booking #BKG-16', 'Cash / Bank', 'Service Revenue', 500.00, 2, '2026-04-09 13:21:32'),
(29, '2026-04-09', 'Order revenue recognized for order #ORD-20260409-152132-D3E51F', 'Accounts Receivable', 'Sales Revenue', 1444.00, 2, '2026-04-09 13:21:32'),
(30, '2026-04-09', 'Service revenue on completion of booking #BKG-17', 'Cash / Bank', 'Service Revenue', 500.00, 2, '2026-04-09 13:21:37'),
(31, '2026-04-09', 'Order revenue recognized for order #ORD-20260409-152137-A2BC13', 'Accounts Receivable', 'Sales Revenue', 1544.00, 2, '2026-04-09 13:21:37'),
(32, '2026-04-09', 'Revenue recognized on completion of order #ORD-20260409-152137-A2BC13', 'Cash / Bank', 'Sales Revenue', 1544.00, 2, '2026-04-09 13:21:37'),
(33, '2026-04-09', 'Order revenue recognized for order #ORD-20260409-155033-49999B', 'Accounts Receivable', 'Sales Revenue', 5240.00, NULL, '2026-04-09 13:50:33'),
(34, '2026-04-09', 'Revenue recognized on completion of order #ORD-20260409-155033-49999B', 'Cash / Bank', 'Sales Revenue', 5240.00, 21, '2026-04-09 13:50:53'),
(35, '2026-04-12', 'Order revenue recognized for order #ORD-20260412-215421-9CE55C', 'Accounts Receivable', 'Sales Revenue', 1954.00, 21, '2026-04-12 19:54:21'),
(36, '2026-04-12', 'Order revenue recognized for order #ORD-20260412-215452-B1C6FA', 'Accounts Receivable', 'Sales Revenue', 1954.00, 21, '2026-04-12 19:54:52'),
(37, '2026-04-13', 'Order revenue recognized for order #ORD-20260413-065057-E0C445', 'Accounts Receivable', 'Sales Revenue', 1954.00, 21, '2026-04-13 04:50:57'),
(38, '2026-04-13', 'Service revenue on completion of booking #BKG-23', 'Cash / Bank', 'Service Revenue', 500.00, 21, '2026-04-13 04:51:18'),
(39, '2026-04-13', 'Service revenue on completion of booking #BKG-24', 'Cash / Bank', 'Service Revenue', 500.00, 21, '2026-04-13 04:51:18'),
(40, '2026-04-13', 'Order revenue recognized for order #ORD-20260413-065118-E6AD9F', 'Accounts Receivable', 'Sales Revenue', 704.00, 21, '2026-04-13 04:51:18'),
(41, '2026-04-13', 'Order revenue recognized for order #ORD-20260413-065118-248682', 'Accounts Receivable', 'Sales Revenue', 1108.00, 21, '2026-04-13 04:51:18'),
(42, '2026-04-13', 'Revenue recognized on completion of order #ORD-20260413-065118-E6AD9F', 'Cash / Bank', 'Sales Revenue', 704.00, 21, '2026-04-13 04:51:18'),
(43, '2026-04-13', 'Order revenue recognized for order #ORD-20260413-065437-BBF846', 'Accounts Receivable', 'Sales Revenue', 1954.00, 21, '2026-04-13 04:54:37'),
(44, '2026-04-13', 'Service revenue on completion of booking #BKG-26', 'Cash / Bank', 'Service Revenue', 500.00, 21, '2026-04-13 04:54:41'),
(45, '2026-04-13', 'Order revenue recognized for order #ORD-20260413-065441-CD281B', 'Accounts Receivable', 'Sales Revenue', 704.00, 21, '2026-04-13 04:54:41'),
(46, '2026-04-13', 'Revenue recognized on completion of order #ORD-20260413-065441-CD281B', 'Cash / Bank', 'Sales Revenue', 704.00, 21, '2026-04-13 04:54:41'),
(47, '2026-04-13', 'Service revenue on completion of booking #BKG-27', 'Cash / Bank', 'Service Revenue', 500.00, 21, '2026-04-13 04:54:43'),
(48, '2026-04-13', 'Order revenue recognized for order #ORD-20260413-065443-42F21C', 'Accounts Receivable', 'Sales Revenue', 604.00, 21, '2026-04-13 04:54:43'),
(49, '2026-04-13', 'Order revenue recognized for order #ORD-20260413-075421-751924', 'Accounts Receivable', 'Sales Revenue', 1954.00, 21, '2026-04-13 05:54:21'),
(50, '2026-04-13', 'Service revenue on completion of booking #BKG-29', 'Cash / Bank', 'Service Revenue', 500.00, 21, '2026-04-13 05:54:21'),
(51, '2026-04-13', 'Service revenue on completion of booking #BKG-30', 'Cash / Bank', 'Service Revenue', 500.00, 21, '2026-04-13 05:54:21'),
(52, '2026-04-13', 'Order revenue recognized for order #ORD-20260413-075421-66489D', 'Accounts Receivable', 'Sales Revenue', 704.00, 21, '2026-04-13 05:54:21'),
(53, '2026-04-13', 'Order revenue recognized for order #ORD-20260413-075421-3E0E7B', 'Accounts Receivable', 'Sales Revenue', 1108.00, 21, '2026-04-13 05:54:21'),
(54, '2026-04-13', 'Revenue recognized on completion of order #ORD-20260413-075421-66489D', 'Cash / Bank', 'Sales Revenue', 704.00, 21, '2026-04-13 05:54:21'),
(55, '2026-04-13', 'Order revenue recognized for order #ORD-20260413-075710-DE7975', 'Accounts Receivable', 'Sales Revenue', 592.00, NULL, '2026-04-13 05:57:10'),
(56, '2026-04-13', 'Order revenue recognized for order #ORD-20260413-080415-D96772', 'Accounts Receivable', 'Sales Revenue', 592.00, NULL, '2026-04-13 06:04:15'),
(57, '2026-04-13', 'Order revenue recognized for order #ORD-20260413-080446-5A234A', 'Accounts Receivable', 'Sales Revenue', 1954.00, 21, '2026-04-13 06:04:46'),
(58, '2026-04-13', 'Service revenue on completion of booking #BKG-33', 'Cash / Bank', 'Service Revenue', 500.00, 21, '2026-04-13 06:04:46'),
(59, '2026-04-13', 'Order revenue recognized for order #ORD-20260413-080446-D39DE0', 'Accounts Receivable', 'Sales Revenue', 704.00, 21, '2026-04-13 06:04:46'),
(60, '2026-04-13', 'Revenue recognized on completion of order #ORD-20260413-080446-D39DE0', 'Cash / Bank', 'Sales Revenue', 704.00, 21, '2026-04-13 06:04:46'),
(61, '2026-04-13', 'Service revenue on completion of booking #BKG-34', 'Cash / Bank', 'Service Revenue', 500.00, 21, '2026-04-13 06:04:46'),
(62, '2026-04-13', 'Order revenue recognized for order #ORD-20260413-080447-D96B41', 'Accounts Receivable', 'Sales Revenue', 604.00, 21, '2026-04-13 06:04:47');

-- --------------------------------------------------------

--
-- Table structure for table `kgcar_products`
--

CREATE TABLE `kgcar_products` (
  `id` int(11) NOT NULL,
  `product_name` varchar(255) DEFAULT NULL,
  `category` varchar(100) DEFAULT NULL,
  `price` decimal(10,2) DEFAULT NULL,
  `kgcar_url` varchar(255) DEFAULT NULL,
  `stock_level` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `id` int(11) NOT NULL,
  `order_number` varchar(50) NOT NULL,
  `customer_id` int(11) DEFAULT NULL,
  `shop_id` int(11) DEFAULT NULL,
  `order_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `delivery_date` timestamp NULL DEFAULT NULL,
  `delivery_address` text DEFAULT NULL,
  `total_amount` decimal(10,2) NOT NULL,
  `payment_method` varchar(30) DEFAULT 'cash',
  `payment_status` varchar(20) DEFAULT 'pending',
  `status` varchar(50) NOT NULL DEFAULT 'pending',
  `notes` text DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `assigned_staff_id` int(11) DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `approved_at` timestamp NULL DEFAULT NULL,
  `shipped_at` timestamp NULL DEFAULT NULL,
  `cancelled_at` datetime DEFAULT NULL,
  `cancel_reason` text DEFAULT NULL,
  `delivery_status` varchar(50) DEFAULT NULL,
  `approved_by` int(11) DEFAULT NULL,
  `requires_approval` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `orders`
--

INSERT INTO `orders` (`id`, `order_number`, `customer_id`, `shop_id`, `order_date`, `delivery_date`, `delivery_address`, `total_amount`, `payment_method`, `payment_status`, `status`, `notes`, `created_by`, `assigned_staff_id`, `updated_at`, `approved_at`, `shipped_at`, `cancelled_at`, `cancel_reason`, `delivery_status`, `approved_by`, `requires_approval`) VALUES
(1, 'ORD-SEED-001', 2, 3, '2026-02-05 16:00:00', NULL, NULL, 4250.00, 'cash', 'pending', 'completed', NULL, NULL, NULL, '2026-04-06 16:14:50', NULL, NULL, NULL, NULL, NULL, NULL, 1),
(2, 'ORD-SEED-002', 1, 1, '2026-03-05 16:00:00', NULL, NULL, 32200.00, 'cash', 'pending', 'completed', NULL, NULL, NULL, '2026-04-06 16:14:50', NULL, NULL, NULL, NULL, NULL, NULL, 1),
(3, 'ORD-SEED-003', 1, 3, '2026-03-31 16:00:00', NULL, NULL, 5500.00, 'cash', 'pending', 'completed', NULL, NULL, NULL, '2026-04-06 16:14:50', NULL, NULL, NULL, NULL, NULL, NULL, 1),
(4, 'ORD-SEED-004', 3, 3, '2026-04-05 16:00:00', NULL, NULL, 4000.00, 'cash', 'pending', 'completed', NULL, NULL, NULL, '2026-04-06 16:14:50', NULL, NULL, NULL, NULL, NULL, NULL, 1),
(5, 'ORD-PEND-001', 1, 1, '2026-04-05 16:00:00', NULL, NULL, 1500.00, 'cash', 'pending', 'pending', NULL, NULL, NULL, '2026-04-06 16:14:50', NULL, NULL, NULL, NULL, NULL, NULL, 1),
(6, 'ORD-PEND-002', 2, 2, '2026-04-05 16:00:00', NULL, NULL, 2500.00, 'cash', 'pending', 'pending', NULL, NULL, NULL, '2026-04-06 16:14:50', NULL, NULL, NULL, NULL, NULL, NULL, 1),
(7, 'ORD-20260409-131655-839C5A', 1, NULL, '2026-04-09 11:16:55', NULL, NULL, 1954.00, 'cash', 'pending', 'pending', NULL, NULL, NULL, '2026-04-09 11:16:55', NULL, NULL, NULL, NULL, 'pending', NULL, 1),
(8, 'ORD-20260409-131735-AD321D', 1, NULL, '2026-04-09 11:17:35', NULL, NULL, 1954.00, 'cash', 'pending', 'pending', NULL, NULL, NULL, '2026-04-09 11:17:35', NULL, NULL, NULL, NULL, 'pending', NULL, 1),
(9, 'ORD-20260409-131752-1456B1', 1, NULL, '2026-04-09 11:17:52', NULL, NULL, 1954.00, 'cash', 'pending', 'cancelled', NULL, NULL, NULL, '2026-04-09 05:17:52', NULL, NULL, '2026-04-09 13:17:52', NULL, 'pending', NULL, 1),
(10, 'ORD-20260409-135450-00578B', 1, NULL, '2026-04-09 11:54:50', '2026-04-09 05:54:50', '123 Test Street, Imus', 6472.00, 'cash_on_delivery', 'pending', 'completed', 'CRUD test order', NULL, NULL, '2026-04-09 05:54:50', '2026-04-09 05:54:50', NULL, NULL, NULL, 'pending', NULL, 1),
(11, 'ORD-20260409-140122-086891', 1, NULL, '2026-04-09 12:01:22', '2026-04-09 06:01:22', '123 Test Street, Imus', 3784.00, 'cash_on_delivery', 'pending', 'completed', 'CRUD test order', NULL, NULL, '2026-04-09 06:01:22', '2026-04-09 06:01:22', NULL, NULL, NULL, 'pending', NULL, 1),
(13, 'ORD-20260409-141713-F5D7F9', 1, NULL, '2026-04-09 12:17:13', NULL, '123 SQL Test St', 3684.00, 'cash_on_delivery', 'pending', 'pending', 'SQL test order', NULL, NULL, '2026-04-09 12:17:13', NULL, NULL, NULL, NULL, 'pending', NULL, 1),
(15, 'ORD-20260409-142010-7E4BA1', 1, NULL, '2026-04-09 12:20:10', NULL, '123 SQL Test St', 1444.00, 'cash_on_delivery', 'pending', 'pending', 'SQL test order', NULL, NULL, '2026-04-09 12:20:10', NULL, NULL, NULL, NULL, 'pending', NULL, 1),
(16, 'ORD-20260409-142020-F5C2D1', 1, NULL, '2026-04-09 12:20:20', '2026-04-09 06:20:21', '123 Test Street, Imus', 1544.00, 'cash_on_delivery', 'pending', 'completed', 'CRUD test order', NULL, NULL, '2026-04-09 06:20:21', '2026-04-09 06:20:20', NULL, NULL, NULL, 'pending', NULL, 1),
(20, 'ORD-20260409-150335-F884B3', 1, NULL, '2026-04-09 13:03:35', NULL, '123 SQL Test St', 2788.00, 'cash_on_delivery', 'pending', 'pending', 'SQL test order', NULL, NULL, '2026-04-09 13:03:35', NULL, NULL, NULL, NULL, 'pending', NULL, 1),
(22, 'ORD-20260409-150402-F1C485', 1, NULL, '2026-04-09 13:04:02', '2026-04-09 07:04:02', '123 Test Street, Imus', 2888.00, 'cash_on_delivery', 'pending', 'completed', 'CRUD test order', NULL, NULL, '2026-04-09 07:04:02', '2026-04-09 07:04:02', NULL, NULL, NULL, 'pending', NULL, 1),
(24, 'ORD-20260409-150622-78EA6E', 1, NULL, '2026-04-09 13:06:22', NULL, '123 SQL Test St', 1444.00, 'cash_on_delivery', 'pending', 'pending', 'SQL test order', NULL, NULL, '2026-04-09 13:06:22', NULL, NULL, NULL, NULL, 'pending', NULL, 1),
(25, 'ORD-20260409-150628-9BE566', 1, NULL, '2026-04-09 13:06:28', '2026-04-09 07:06:28', '123 Test Street, Imus', 1544.00, 'cash_on_delivery', 'pending', 'completed', 'CRUD test order', NULL, NULL, '2026-04-09 07:06:28', '2026-04-09 07:06:28', NULL, NULL, NULL, 'pending', NULL, 1),
(27, 'ORD-20260409-152132-D3E51F', 1, NULL, '2026-04-09 13:21:32', NULL, '123 SQL Test St', 1444.00, 'cash_on_delivery', 'pending', 'pending', 'SQL test order', NULL, NULL, '2026-04-09 13:21:32', NULL, NULL, NULL, NULL, 'pending', NULL, 1),
(28, 'ORD-20260409-152137-A2BC13', 1, NULL, '2026-04-09 13:21:37', '2026-04-09 07:21:37', '123 Test Street, Imus', 1544.00, 'cash_on_delivery', 'pending', 'completed', 'CRUD test order', NULL, NULL, '2026-04-09 07:21:37', '2026-04-09 07:21:37', NULL, NULL, NULL, 'pending', NULL, 1),
(29, 'ORD-20260409-155033-49999B', 22, NULL, '2026-04-09 13:50:33', '2026-04-09 07:50:53', 'Blk 2 Lot 40 Westwood 1, General Trias', 5240.00, 'cash_on_delivery', 'pending', 'completed', 'dsa', NULL, NULL, '2026-04-09 07:50:53', '2026-04-09 07:50:49', '2026-04-09 07:50:52', NULL, NULL, 'pending', NULL, 1),
(32, 'ORD-20260412-215421-9CE55C', 1, NULL, '2026-04-12 19:54:21', NULL, NULL, 1954.00, 'cash', 'pending', 'cancelled', NULL, NULL, NULL, '2026-04-12 13:54:21', NULL, NULL, '2026-04-12 21:54:21', NULL, 'pending', NULL, 1),
(33, 'ORD-20260412-215452-B1C6FA', 1, 3, '2026-04-12 16:00:00', '2026-04-12 16:00:00', NULL, 1954.00, 'cash', 'pending', 'ready_for_pickup', '', NULL, NULL, '2026-04-12 22:36:00', NULL, '2026-04-12 22:36:00', '2026-04-12 21:54:52', NULL, 'pending', NULL, 1),
(34, 'ORD-20260413-065057-E0C445', 1, NULL, '2026-04-13 04:50:57', NULL, NULL, 1954.00, 'cash', 'pending', 'cancelled', NULL, NULL, NULL, '2026-04-12 22:50:57', NULL, NULL, '2026-04-13 06:50:57', NULL, 'pending', NULL, 1),
(36, 'ORD-20260413-065118-E6AD9F', 1, NULL, '2026-04-13 04:51:18', '2026-04-12 22:51:18', '123 Test Street, Imus', 704.00, 'cash_on_delivery', 'pending', 'completed', 'CRUD test order', NULL, NULL, '2026-04-12 22:51:18', '2026-04-12 22:51:18', NULL, NULL, NULL, 'pending', NULL, 1),
(37, 'ORD-20260413-065118-248682', 1, NULL, '2026-04-13 04:51:18', NULL, '123 SQL Test St', 1108.00, 'cash_on_delivery', 'pending', 'pending', 'SQL test order', NULL, NULL, '2026-04-13 04:51:18', NULL, NULL, NULL, NULL, 'pending', NULL, 1),
(38, 'ORD-20260413-065437-BBF846', 1, NULL, '2026-04-13 04:54:37', NULL, NULL, 1954.00, 'cash', 'pending', 'cancelled', NULL, NULL, NULL, '2026-04-12 22:54:37', NULL, NULL, '2026-04-13 06:54:37', NULL, 'pending', NULL, 1),
(39, 'ORD-20260413-065441-CD281B', 1, NULL, '2026-04-13 04:54:41', '2026-04-12 22:54:41', '123 Test Street, Imus', 704.00, 'cash_on_delivery', 'pending', 'completed', 'CRUD test order', NULL, NULL, '2026-04-12 22:54:41', '2026-04-12 22:54:41', NULL, NULL, NULL, 'pending', NULL, 1),
(41, 'ORD-20260413-065443-42F21C', 1, NULL, '2026-04-13 04:54:43', NULL, '123 SQL Test St', 604.00, 'cash_on_delivery', 'pending', 'pending', 'SQL test order', NULL, NULL, '2026-04-13 04:54:43', NULL, NULL, NULL, NULL, 'pending', NULL, 1),
(42, 'ORD-20260413-075421-751924', 1, NULL, '2026-04-13 05:54:21', NULL, NULL, 1954.00, 'cash', 'pending', 'cancelled', NULL, NULL, NULL, '2026-04-12 23:54:21', NULL, NULL, '2026-04-13 07:54:21', NULL, 'pending', NULL, 1),
(44, 'ORD-20260413-075421-66489D', 1, NULL, '2026-04-13 05:54:21', '2026-04-12 23:54:21', '123 Test Street, Imus', 704.00, 'cash_on_delivery', 'pending', 'completed', 'CRUD test order', NULL, NULL, '2026-04-12 23:54:21', '2026-04-12 23:54:21', NULL, NULL, NULL, 'pending', NULL, 1),
(45, 'ORD-20260413-075421-3E0E7B', 1, NULL, '2026-04-13 05:54:21', NULL, '123 SQL Test St', 1108.00, 'cash_on_delivery', 'pending', 'pending', 'SQL test order', NULL, NULL, '2026-04-13 05:54:21', NULL, NULL, NULL, NULL, 'pending', NULL, 1),
(46, 'ORD-20260413-075710-DE7975', 29, NULL, '2026-04-13 05:57:10', NULL, '123 Test Street, Imus', 592.00, 'cash_on_delivery', 'pending', 'pending', NULL, NULL, NULL, '2026-04-13 05:57:10', NULL, NULL, NULL, NULL, 'pending', NULL, 1),
(47, 'ORD-20260413-080415-D96772', 29, NULL, '2026-04-13 06:04:15', NULL, '123 Test Street, Imus', 592.00, 'cash_on_delivery', 'pending', 'pending', NULL, NULL, NULL, '2026-04-13 06:04:15', NULL, NULL, NULL, NULL, 'pending', NULL, 1),
(48, 'ORD-20260413-080446-5A234A', 1, NULL, '2026-04-13 06:04:46', NULL, NULL, 1954.00, 'cash', 'pending', 'cancelled', NULL, NULL, NULL, '2026-04-13 00:04:46', NULL, NULL, '2026-04-13 08:04:46', NULL, 'pending', NULL, 1),
(49, 'ORD-20260413-080446-D39DE0', 1, NULL, '2026-04-13 06:04:46', '2026-04-13 00:04:46', '123 Test Street, Imus', 704.00, 'cash_on_delivery', 'pending', 'completed', 'CRUD test order', NULL, NULL, '2026-04-13 00:04:46', '2026-04-13 00:04:46', NULL, NULL, NULL, 'pending', NULL, 1),
(51, 'ORD-20260413-080447-D96B41', 1, NULL, '2026-04-13 06:04:47', NULL, '123 SQL Test St', 604.00, 'cash_on_delivery', 'pending', 'pending', 'SQL test order', NULL, NULL, '2026-04-13 06:04:47', NULL, NULL, NULL, NULL, 'pending', NULL, 1);

-- --------------------------------------------------------

--
-- Table structure for table `order_items`
--

CREATE TABLE `order_items` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `supply_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL,
  `unit_price` decimal(10,2) NOT NULL,
  `subtotal` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `order_items`
--

INSERT INTO `order_items` (`id`, `order_id`, `supply_id`, `quantity`, `unit_price`, `subtotal`) VALUES
(1, 1, 1, 5, 850.00, 4250.00),
(2, 2, 4, 2, 4500.00, 9000.00),
(3, 2, 4, 5, 4500.00, 22500.00),
(4, 2, 2, 2, 350.00, 700.00),
(5, 3, 3, 1, 1200.00, 1200.00),
(6, 3, 2, 5, 350.00, 1750.00),
(7, 3, 1, 3, 850.00, 2550.00),
(8, 4, 3, 1, 1200.00, 1200.00),
(9, 4, 2, 4, 350.00, 1400.00),
(10, 4, 2, 4, 350.00, 1400.00),
(11, 7, 1, 2, 850.00, 1700.00),
(12, 8, 1, 2, 850.00, 1700.00),
(13, 9, 1, 2, 850.00, 1700.00),
(14, 10, 1, 2, 850.00, 1700.00),
(15, 10, 2, 2, 350.00, 700.00),
(16, 10, 5, 1, 3200.00, 3200.00),
(17, 11, 5, 1, 3200.00, 3200.00),
(18, 13, 5, 1, 3200.00, 3200.00),
(19, 15, 3, 1, 1200.00, 1200.00),
(20, 16, 3, 1, 1200.00, 1200.00),
(22, 20, 3, 2, 1200.00, 2400.00),
(24, 22, 3, 2, 1200.00, 2400.00),
(25, 24, 3, 1, 1200.00, 1200.00),
(26, 25, 3, 1, 1200.00, 1200.00),
(27, 27, 3, 1, 1200.00, 1200.00),
(28, 28, 3, 1, 1200.00, 1200.00),
(29, 29, 4, 1, 4500.00, 4500.00),
(32, 32, 1, 2, 850.00, 1700.00),
(34, 33, 1, 5, 850.00, 4250.00),
(35, 34, 1, 2, 850.00, 1700.00),
(36, 36, 6, 1, 450.00, 450.00),
(37, 37, 6, 2, 450.00, 900.00),
(38, 38, 1, 2, 850.00, 1700.00),
(39, 39, 6, 1, 450.00, 450.00),
(40, 41, 6, 1, 450.00, 450.00),
(41, 42, 1, 2, 850.00, 1700.00),
(42, 44, 6, 1, 450.00, 450.00),
(43, 45, 6, 2, 450.00, 900.00),
(44, 46, 2, 1, 350.00, 350.00),
(45, 47, 2, 1, 350.00, 350.00),
(46, 48, 1, 2, 850.00, 1700.00),
(47, 49, 6, 1, 450.00, 450.00),
(48, 51, 6, 1, 450.00, 450.00);

-- --------------------------------------------------------

--
-- Table structure for table `password_reset_tokens`
--

CREATE TABLE `password_reset_tokens` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `token_hash` varchar(255) NOT NULL,
  `expires_at` datetime NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `payments`
--

CREATE TABLE `payments` (
  `id` int(11) NOT NULL,
  `invoice_id` int(11) NOT NULL,
  `amount` decimal(12,2) NOT NULL,
  `paid_by` int(11) DEFAULT NULL,
  `method` varchar(50) DEFAULT NULL,
  `reference` varchar(255) DEFAULT NULL,
  `paid_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `product_dss_metrics`
--

CREATE TABLE `product_dss_metrics` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `supply_id` int(11) NOT NULL,
  `weighted_rating` decimal(6,2) NOT NULL DEFAULT 0.00,
  `sentiment_score` decimal(6,2) NOT NULL DEFAULT 0.00,
  `volume_score` decimal(6,2) NOT NULL DEFAULT 0.00,
  `trend_score` decimal(6,2) NOT NULL DEFAULT 0.00,
  `final_score` decimal(6,2) NOT NULL DEFAULT 0.00,
  `score_band` varchar(20) NOT NULL DEFAULT 'neutral',
  `computed_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `product_dss_metrics`
--

INSERT INTO `product_dss_metrics` (`id`, `supply_id`, `weighted_rating`, `sentiment_score`, `volume_score`, `trend_score`, `final_score`, `score_band`, `computed_at`) VALUES
(1, 1, 70.00, 50.00, 0.00, 50.00, 54.50, 'neutral', '2026-04-15 15:02:54');

-- --------------------------------------------------------

--
-- Table structure for table `purchase_orders`
--

CREATE TABLE `purchase_orders` (
  `id` int(11) NOT NULL,
  `order_number` varchar(100) NOT NULL,
  `supplier_id` int(11) DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `status` varchar(50) DEFAULT 'draft',
  `total_amount` decimal(12,2) DEFAULT 0.00,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `approved_by` int(11) DEFAULT NULL,
  `approved_at` timestamp NULL DEFAULT NULL,
  `received_at` timestamp NULL DEFAULT NULL,
  `notes` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `purchase_orders`
--

INSERT INTO `purchase_orders` (`id`, `order_number`, `supplier_id`, `created_by`, `status`, `total_amount`, `created_at`, `approved_by`, `approved_at`, `received_at`, `notes`) VALUES
(1, 'PO-1775734731-001', 1, NULL, 'pending', 5100.00, '2026-04-09 11:38:51', NULL, NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `purchase_order_items`
--

CREATE TABLE `purchase_order_items` (
  `id` int(11) NOT NULL,
  `purchase_order_id` int(11) NOT NULL,
  `supply_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL,
  `unit_price` decimal(10,2) NOT NULL,
  `subtotal` decimal(12,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `purchase_order_items`
--

INSERT INTO `purchase_order_items` (`id`, `purchase_order_id`, `supply_id`, `quantity`, `unit_price`, `subtotal`) VALUES
(1, 1, 1, 5, 850.00, 4250.00),
(2, 1, 2, 5, 350.00, 1750.00);

-- --------------------------------------------------------

--
-- Table structure for table `rbac_audit_log`
--

CREATE TABLE `rbac_audit_log` (
  `id` char(36) NOT NULL,
  `tenant_id` int(11) NOT NULL,
  `actor_id` int(11) DEFAULT NULL,
  `action` varchar(80) NOT NULL,
  `target_type` varchar(80) NOT NULL,
  `target_id` varchar(120) NOT NULL,
  `details` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`details`)),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `rbac_audit_log`
--

INSERT INTO `rbac_audit_log` (`id`, `tenant_id`, `actor_id`, `action`, `target_type`, `target_id`, `details`, `created_at`) VALUES
('175a42b4-3957-11f1-b3e5-74d4dd1d9f14', 1, 31, 'user_role.removed', 'staff', '19', '{\"role_id\":\"75973bac-33f7-11f1-9349-74d4dd1d9f14\"}', '2026-04-16 05:42:44'),
('1f85e45f-3957-11f1-b3e5-74d4dd1d9f14', 1, 31, 'user_role.assigned', 'staff', '19', '{\"role_id\":\"75973bac-33f7-11f1-9349-74d4dd1d9f14\",\"notes\":\"\",\"assignment_source\":\"manual\"}', '2026-04-16 05:42:57'),
('22b61572-3957-11f1-b3e5-74d4dd1d9f14', 1, 31, 'user_role.removed', 'staff', '19', '{\"role_id\":\"75973bac-33f7-11f1-9349-74d4dd1d9f14\"}', '2026-04-16 05:43:03'),
('2a68afb4-3948-11f1-b3e5-74d4dd1d9f14', 1, 31, 'role_permissions.updated', 'rbac_role', '75973bac-33f7-11f1-9349-74d4dd1d9f14', '{\"permission_keys\":[\"dashboard.manage\",\"dashboard.view\",\"inventory.manage\",\"inventory.view\",\"products.manage\",\"products.view\",\"services.manage\",\"services.view\",\"shops.manage\",\"shops.view\"],\"count\":10,\"high_risk_modules\":[]}', '2026-04-16 03:55:53'),
('349156be-33f7-11f1-9349-74d4dd1d9f14', 1, NULL, 'role_permissions.updated', 'rbac_role', 'bcafe258-31d3-11f1-8661-74d4dd1d9f14', '{\"permission_keys\":[\"products.view\",\"products.nav\",\"products.create\",\"products.update\",\"inventory.view\",\"inventory.nav\",\"inventory.create\",\"inventory.update\",\"services.view\",\"services.nav\",\"services.create\",\"services.update\",\"customers.view\",\"customers.nav\",\"customers.create\",\"customers.update\",\"orders.view\",\"orders.nav\",\"orders.create\",\"orders.update\",\"reports.view\",\"reports.nav\",\"procurement.view\",\"procurement.nav\",\"accounting.view\",\"accounting.nav\",\"hr.view\",\"hr.nav\",\"crm.view\",\"crm.nav\",\"crm.create\",\"crm.update\",\"settings.view\",\"settings.nav\"],\"count\":34}', '2026-04-09 09:33:45'),
('35ac40d4-33f7-11f1-9349-74d4dd1d9f14', 1, NULL, 'role_permissions.updated', 'rbac_role', 'bcafe258-31d3-11f1-8661-74d4dd1d9f14', '{\"permission_keys\":[\"products.view\",\"products.nav\",\"products.create\",\"products.update\",\"products.delete\",\"inventory.view\",\"inventory.nav\",\"inventory.create\",\"inventory.update\",\"services.view\",\"services.nav\",\"services.create\",\"services.update\",\"customers.view\",\"customers.nav\",\"customers.create\",\"customers.update\",\"orders.view\",\"orders.nav\",\"orders.create\",\"orders.update\",\"reports.view\",\"reports.nav\",\"procurement.view\",\"procurement.nav\",\"accounting.view\",\"accounting.nav\",\"hr.view\",\"hr.nav\",\"crm.view\",\"crm.nav\",\"crm.create\",\"crm.update\",\"settings.view\",\"settings.nav\"],\"count\":35}', '2026-04-09 09:33:47'),
('36a9c263-33f7-11f1-9349-74d4dd1d9f14', 1, NULL, 'role_permissions.updated', 'rbac_role', 'bcafe258-31d3-11f1-8661-74d4dd1d9f14', '{\"permission_keys\":[\"products.view\",\"products.nav\",\"products.create\",\"products.update\",\"products.delete\",\"inventory.view\",\"inventory.nav\",\"inventory.create\",\"inventory.update\",\"inventory.delete\",\"services.view\",\"services.nav\",\"services.create\",\"services.update\",\"customers.view\",\"customers.nav\",\"customers.create\",\"customers.update\",\"orders.view\",\"orders.nav\",\"orders.create\",\"orders.update\",\"reports.view\",\"reports.nav\",\"procurement.view\",\"procurement.nav\",\"accounting.view\",\"accounting.nav\",\"hr.view\",\"hr.nav\",\"crm.view\",\"crm.nav\",\"crm.create\",\"crm.update\",\"settings.view\",\"settings.nav\"],\"count\":36}', '2026-04-09 09:33:49'),
('45ba39a9-3948-11f1-b3e5-74d4dd1d9f14', 1, 31, 'user_role.removed', 'staff', '19', '{\"role_id\":\"75973bac-33f7-11f1-9349-74d4dd1d9f14\"}', '2026-04-16 03:56:39'),
('472469a0-3948-11f1-b3e5-74d4dd1d9f14', 1, 31, 'user_role.assigned', 'staff', '19', '{\"role_id\":\"75973bac-33f7-11f1-9349-74d4dd1d9f14\",\"notes\":\"\",\"assignment_source\":\"manual\"}', '2026-04-16 03:56:41'),
('72f0b25a-3959-11f1-b3e5-74d4dd1d9f14', 1, 31, 'user_role.assigned', 'staff', '19', '{\"role_id\":\"75973bac-33f7-11f1-9349-74d4dd1d9f14\",\"notes\":\"\",\"assignment_source\":\"manual\"}', '2026-04-16 05:59:36'),
('759be17c-33f7-11f1-9349-74d4dd1d9f14', 1, NULL, 'role.created', 'rbac_role', '75973bac-33f7-11f1-9349-74d4dd1d9f14', '{\"name\":\"test\",\"description\":\"sda\",\"copied_from_role_id\":\"\"}', '2026-04-09 09:35:34'),
('76a629cd-3949-11f1-b3e5-74d4dd1d9f14', 1, 31, 'role_permissions.updated', 'rbac_role', '75973bac-33f7-11f1-9349-74d4dd1d9f14', '{\"permission_keys\":[\"dashboard.view\",\"inventory.view\",\"products.view\",\"services.view\",\"shops.view\"],\"count\":5,\"high_risk_modules\":[]}', '2026-04-16 04:05:11'),
('7a13d943-33f7-11f1-9349-74d4dd1d9f14', 1, NULL, 'role_permissions.updated', 'rbac_role', '75973bac-33f7-11f1-9349-74d4dd1d9f14', '{\"permission_keys\":[\"dashboard.view\",\"dashboard.nav\"],\"count\":2}', '2026-04-09 09:35:42'),
('83a37bde-33f7-11f1-9349-74d4dd1d9f14', 1, NULL, 'staff.created', 'staff', '1', '{\"user_id\":6,\"email\":\"test@gmail.com\",\"system_role\":\"staff\",\"assigned_role_id\":\"75973bac-33f7-11f1-9349-74d4dd1d9f14\"}', '2026-04-09 09:35:58'),
('97019d01-394e-11f1-b3e5-74d4dd1d9f14', 1, 31, 'user_role.removed', 'staff', '19', '{\"role_id\":\"75973bac-33f7-11f1-9349-74d4dd1d9f14\"}', '2026-04-16 04:41:52'),
('978b32f8-36f1-11f1-8f45-74d4dd1d9f14', 1, 21, 'role_permissions.updated', 'rbac_role', '75973bac-33f7-11f1-9349-74d4dd1d9f14', '{\"permission_keys\":[\"dashboard.view\",\"dashboard.nav\",\"products.view\",\"products.nav\",\"inventory.view\",\"inventory.nav\"],\"count\":6}', '2026-04-13 04:31:08'),
('e29aff07-3436-11f1-b859-74d4dd1d9f14', 1, 21, 'staff.created', 'staff', '19', '{\"user_id\":22,\"email\":\"text@gmail.com\",\"system_role\":\"staff\",\"assigned_role_id\":\"75973bac-33f7-11f1-9349-74d4dd1d9f14\"}', '2026-04-09 17:09:35'),
('f44b334c-394e-11f1-b3e5-74d4dd1d9f14', 1, 31, 'user_role.assigned', 'staff', '19', '{\"role_id\":\"bcafe258-31d3-11f1-8661-74d4dd1d9f14\",\"notes\":\"\",\"assignment_source\":\"manual\"}', '2026-04-16 04:44:29'),
('f80c14dd-394e-11f1-b3e5-74d4dd1d9f14', 1, 31, 'user_role.removed', 'staff', '19', '{\"role_id\":\"bcafe258-31d3-11f1-8661-74d4dd1d9f14\"}', '2026-04-16 04:44:35'),
('fab5b37d-394e-11f1-b3e5-74d4dd1d9f14', 1, 31, 'user_role.assigned', 'staff', '19', '{\"role_id\":\"75973bac-33f7-11f1-9349-74d4dd1d9f14\",\"notes\":\"\",\"assignment_source\":\"manual\"}', '2026-04-16 04:44:40');

-- --------------------------------------------------------

--
-- Table structure for table `rbac_job_titles`
--

CREATE TABLE `rbac_job_titles` (
  `id` int(11) NOT NULL,
  `tenant_id` int(11) NOT NULL,
  `title` varchar(120) NOT NULL,
  `description` varchar(255) DEFAULT '',
  `default_role_id` char(36) DEFAULT NULL COMMENT 'Default RBAC role to assign when this job title is selected',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `rbac_job_titles`
--

INSERT INTO `rbac_job_titles` (`id`, `tenant_id`, `title`, `description`, `default_role_id`, `is_active`, `sort_order`, `created_at`, `updated_at`) VALUES
(1, 1, 'Service Advisor', 'Handles customer service requests and bookings', NULL, 1, 10, '2026-04-06 16:14:49', '2026-04-06 16:14:49'),
(2, 1, 'Mechanic', 'Performs vehicle repairs and maintenance', NULL, 1, 20, '2026-04-06 16:14:49', '2026-04-06 16:14:49'),
(3, 1, 'Parts Specialist', 'Manages inventory and parts ordering', NULL, 1, 30, '2026-04-06 16:14:49', '2026-04-06 16:14:49'),
(4, 1, 'Shop Manager', 'Oversees daily shop operations', NULL, 1, 40, '2026-04-06 16:14:49', '2026-04-06 16:14:49'),
(5, 1, 'Cashier', 'Handles payments and invoicing', NULL, 1, 50, '2026-04-06 16:14:49', '2026-04-06 16:14:49'),
(6, 1, 'Procurement Officer', 'Manages supplier orders and purchasing', NULL, 1, 60, '2026-04-06 16:14:49', '2026-04-06 16:14:49'),
(7, 1, 'HR Coordinator', 'Handles employee records and scheduling', NULL, 1, 70, '2026-04-06 16:14:49', '2026-04-06 16:14:49'),
(8, 1, 'Accountant', 'Manages financial records and reporting', NULL, 1, 80, '2026-04-06 16:14:49', '2026-04-06 16:14:49');

-- --------------------------------------------------------

--
-- Table structure for table `rbac_job_title_roles`
--

CREATE TABLE `rbac_job_title_roles` (
  `id` int(11) NOT NULL,
  `tenant_id` int(11) NOT NULL,
  `job_title_id` int(11) NOT NULL,
  `role_id` char(36) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `rbac_modules`
--

CREATE TABLE `rbac_modules` (
  `id` char(36) NOT NULL,
  `slug` varchar(80) NOT NULL,
  `name` varchar(120) NOT NULL,
  `icon` varchar(80) DEFAULT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `rbac_modules`
--

INSERT INTO `rbac_modules` (`id`, `slug`, `name`, `icon`, `sort_order`, `is_active`, `created_at`) VALUES
('9166484e-38da-11f1-9794-74d4dd1d9f14', 'reviews', 'Reviews', 'fas fa-star-half-alt', 160, 1, '2026-04-15 14:51:21'),
('bc044ea4-31d3-11f1-8661-74d4dd1d9f14', 'dashboard', 'Dashboard', 'fas fa-chart-line', 10, 1, '2026-04-06 16:14:48'),
('bc044f2c-31d3-11f1-8661-74d4dd1d9f14', 'products', 'Products', 'fas fa-box', 20, 1, '2026-04-06 16:14:48'),
('bc044f54-31d3-11f1-8661-74d4dd1d9f14', 'inventory', 'Inventory', 'fas fa-boxes', 30, 1, '2026-04-06 16:14:48'),
('bc044f86-31d3-11f1-8661-74d4dd1d9f14', 'services', 'Services', 'fas fa-tools', 40, 1, '2026-04-06 16:14:48'),
('bc044fa7-31d3-11f1-8661-74d4dd1d9f14', 'shops', 'Shops', 'fas fa-store', 50, 1, '2026-04-06 16:14:48'),
('bc044fc9-31d3-11f1-8661-74d4dd1d9f14', 'suppliers', 'Suppliers', 'fas fa-truck-loading', 60, 1, '2026-04-06 16:14:48'),
('bc044fe9-31d3-11f1-8661-74d4dd1d9f14', 'customers', 'Customers', 'fas fa-users', 70, 1, '2026-04-06 16:14:48'),
('bc045007-31d3-11f1-8661-74d4dd1d9f14', 'orders', 'Orders', 'fas fa-shopping-cart', 80, 1, '2026-04-06 16:14:48'),
('bc045027-31d3-11f1-8661-74d4dd1d9f14', 'service_history', 'Service History', 'fas fa-wrench', 90, 1, '2026-04-06 16:14:48'),
('bc045049-31d3-11f1-8661-74d4dd1d9f14', 'reports', 'Reports', 'fas fa-file-alt', 100, 1, '2026-04-06 16:14:48'),
('bc045069-31d3-11f1-8661-74d4dd1d9f14', 'procurement', 'Procurement', 'fas fa-file-invoice', 110, 1, '2026-04-06 16:14:48'),
('bc045089-31d3-11f1-8661-74d4dd1d9f14', 'accounting', 'Accounting', 'fas fa-calculator', 120, 1, '2026-04-06 16:14:48'),
('bc0450a7-31d3-11f1-8661-74d4dd1d9f14', 'hr', 'HR', 'fas fa-user-tie', 130, 1, '2026-04-06 16:14:48'),
('bc0450c6-31d3-11f1-8661-74d4dd1d9f14', 'crm', 'CRM', 'fas fa-handshake', 140, 1, '2026-04-06 16:14:48'),
('bc0450e5-31d3-11f1-8661-74d4dd1d9f14', 'settings', 'Settings', 'fas fa-cogs', 150, 1, '2026-04-06 16:14:48');

-- --------------------------------------------------------

--
-- Table structure for table `rbac_permissions`
--

CREATE TABLE `rbac_permissions` (
  `id` char(36) NOT NULL,
  `module_id` char(36) NOT NULL,
  `action` varchar(30) NOT NULL,
  `permission_key` varchar(191) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `rbac_permissions`
--

INSERT INTO `rbac_permissions` (`id`, `module_id`, `action`, `permission_key`, `description`, `created_at`) VALUES
('9166fb7e-38da-11f1-9794-74d4dd1d9f14', '9166484e-38da-11f1-9794-74d4dd1d9f14', 'nav', 'reviews.nav', 'Allows nav on Reviews', '2026-04-15 14:51:21'),
('9166fc15-38da-11f1-9794-74d4dd1d9f14', '9166484e-38da-11f1-9794-74d4dd1d9f14', 'view', 'reviews.view', 'Allows view on Reviews', '2026-04-15 14:51:21'),
('9166fc38-38da-11f1-9794-74d4dd1d9f14', '9166484e-38da-11f1-9794-74d4dd1d9f14', 'create', 'reviews.create', 'Allows create on Reviews', '2026-04-15 14:51:21'),
('9166fc4b-38da-11f1-9794-74d4dd1d9f14', '9166484e-38da-11f1-9794-74d4dd1d9f14', 'update', 'reviews.update', 'Allows update on Reviews', '2026-04-15 14:51:21'),
('9166fc5a-38da-11f1-9794-74d4dd1d9f14', '9166484e-38da-11f1-9794-74d4dd1d9f14', 'delete', 'reviews.delete', 'Allows delete on Reviews', '2026-04-15 14:51:21'),
('9166fc69-38da-11f1-9794-74d4dd1d9f14', '9166484e-38da-11f1-9794-74d4dd1d9f14', 'search', 'reviews.search', 'Allows search on Reviews', '2026-04-15 14:51:21'),
('9166fc7a-38da-11f1-9794-74d4dd1d9f14', '9166484e-38da-11f1-9794-74d4dd1d9f14', 'export', 'reviews.export', 'Allows export on Reviews', '2026-04-15 14:51:21'),
('9166fc8a-38da-11f1-9794-74d4dd1d9f14', '9166484e-38da-11f1-9794-74d4dd1d9f14', 'print', 'reviews.print', 'Allows print on Reviews', '2026-04-15 14:51:21'),
('9166fc9a-38da-11f1-9794-74d4dd1d9f14', '9166484e-38da-11f1-9794-74d4dd1d9f14', 'approve', 'reviews.approve', 'Allows approve on Reviews', '2026-04-15 14:51:21'),
('a93eca2c-3947-11f1-b3e5-74d4dd1d9f14', '9166484e-38da-11f1-9794-74d4dd1d9f14', 'manage', 'reviews.manage', 'Allows manage on Reviews', '2026-04-16 03:52:17'),
('a93ecacd-3947-11f1-b3e5-74d4dd1d9f14', 'bc044ea4-31d3-11f1-8661-74d4dd1d9f14', 'manage', 'dashboard.manage', 'Allows manage on Dashboard', '2026-04-16 03:52:17'),
('a93ecb0e-3947-11f1-b3e5-74d4dd1d9f14', 'bc044f2c-31d3-11f1-8661-74d4dd1d9f14', 'manage', 'products.manage', 'Allows manage on Products', '2026-04-16 03:52:17'),
('a93ecb5c-3947-11f1-b3e5-74d4dd1d9f14', 'bc044f54-31d3-11f1-8661-74d4dd1d9f14', 'manage', 'inventory.manage', 'Allows manage on Inventory', '2026-04-16 03:52:17'),
('a93ecbb0-3947-11f1-b3e5-74d4dd1d9f14', 'bc044f86-31d3-11f1-8661-74d4dd1d9f14', 'manage', 'services.manage', 'Allows manage on Services', '2026-04-16 03:52:17'),
('a93ecbf0-3947-11f1-b3e5-74d4dd1d9f14', 'bc044fa7-31d3-11f1-8661-74d4dd1d9f14', 'manage', 'shops.manage', 'Allows manage on Shops', '2026-04-16 03:52:17'),
('a93eccd6-3947-11f1-b3e5-74d4dd1d9f14', 'bc044fc9-31d3-11f1-8661-74d4dd1d9f14', 'manage', 'suppliers.manage', 'Allows manage on Suppliers', '2026-04-16 03:52:17'),
('a93ecd33-3947-11f1-b3e5-74d4dd1d9f14', 'bc044fe9-31d3-11f1-8661-74d4dd1d9f14', 'manage', 'customers.manage', 'Allows manage on Customers', '2026-04-16 03:52:17'),
('a93ecd6a-3947-11f1-b3e5-74d4dd1d9f14', 'bc045007-31d3-11f1-8661-74d4dd1d9f14', 'manage', 'orders.manage', 'Allows manage on Orders', '2026-04-16 03:52:17'),
('a93ecda9-3947-11f1-b3e5-74d4dd1d9f14', 'bc045027-31d3-11f1-8661-74d4dd1d9f14', 'manage', 'service_history.manage', 'Allows manage on Service History', '2026-04-16 03:52:17'),
('a93ece04-3947-11f1-b3e5-74d4dd1d9f14', 'bc045049-31d3-11f1-8661-74d4dd1d9f14', 'manage', 'reports.manage', 'Allows manage on Reports', '2026-04-16 03:52:17'),
('a93ece44-3947-11f1-b3e5-74d4dd1d9f14', 'bc045069-31d3-11f1-8661-74d4dd1d9f14', 'manage', 'procurement.manage', 'Allows manage on Procurement', '2026-04-16 03:52:17'),
('a93ece7f-3947-11f1-b3e5-74d4dd1d9f14', 'bc045089-31d3-11f1-8661-74d4dd1d9f14', 'manage', 'accounting.manage', 'Allows manage on Accounting', '2026-04-16 03:52:17'),
('a93eceb4-3947-11f1-b3e5-74d4dd1d9f14', 'bc0450a7-31d3-11f1-8661-74d4dd1d9f14', 'manage', 'hr.manage', 'Allows manage on HR', '2026-04-16 03:52:17'),
('a93ecf07-3947-11f1-b3e5-74d4dd1d9f14', 'bc0450c6-31d3-11f1-8661-74d4dd1d9f14', 'manage', 'crm.manage', 'Allows manage on CRM', '2026-04-16 03:52:17'),
('a93ecf40-3947-11f1-b3e5-74d4dd1d9f14', 'bc0450e5-31d3-11f1-8661-74d4dd1d9f14', 'manage', 'settings.manage', 'Allows manage on Settings', '2026-04-16 03:52:17'),
('bc04b357-31d3-11f1-8661-74d4dd1d9f14', 'bc044ea4-31d3-11f1-8661-74d4dd1d9f14', 'nav', 'dashboard.nav', 'Allows nav on Dashboard', '2026-04-06 16:14:48'),
('bc04b3ea-31d3-11f1-8661-74d4dd1d9f14', 'bc044ea4-31d3-11f1-8661-74d4dd1d9f14', 'view', 'dashboard.view', 'Allows view on Dashboard', '2026-04-06 16:14:48'),
('bc04b423-31d3-11f1-8661-74d4dd1d9f14', 'bc044ea4-31d3-11f1-8661-74d4dd1d9f14', 'create', 'dashboard.create', 'Allows create on Dashboard', '2026-04-06 16:14:48'),
('bc04b46f-31d3-11f1-8661-74d4dd1d9f14', 'bc044ea4-31d3-11f1-8661-74d4dd1d9f14', 'update', 'dashboard.update', 'Allows update on Dashboard', '2026-04-06 16:14:48'),
('bc04b4a6-31d3-11f1-8661-74d4dd1d9f14', 'bc044ea4-31d3-11f1-8661-74d4dd1d9f14', 'delete', 'dashboard.delete', 'Allows delete on Dashboard', '2026-04-06 16:14:48'),
('bc04b4d4-31d3-11f1-8661-74d4dd1d9f14', 'bc044ea4-31d3-11f1-8661-74d4dd1d9f14', 'search', 'dashboard.search', 'Allows search on Dashboard', '2026-04-06 16:14:48'),
('bc04b592-31d3-11f1-8661-74d4dd1d9f14', 'bc044ea4-31d3-11f1-8661-74d4dd1d9f14', 'export', 'dashboard.export', 'Allows export on Dashboard', '2026-04-06 16:14:48'),
('bc04b5d3-31d3-11f1-8661-74d4dd1d9f14', 'bc044ea4-31d3-11f1-8661-74d4dd1d9f14', 'print', 'dashboard.print', 'Allows print on Dashboard', '2026-04-06 16:14:48'),
('bc04b63e-31d3-11f1-8661-74d4dd1d9f14', 'bc044f2c-31d3-11f1-8661-74d4dd1d9f14', 'nav', 'products.nav', 'Allows nav on Products', '2026-04-06 16:14:48'),
('bc04b688-31d3-11f1-8661-74d4dd1d9f14', 'bc044f2c-31d3-11f1-8661-74d4dd1d9f14', 'view', 'products.view', 'Allows view on Products', '2026-04-06 16:14:48'),
('bc04b6b7-31d3-11f1-8661-74d4dd1d9f14', 'bc044f2c-31d3-11f1-8661-74d4dd1d9f14', 'create', 'products.create', 'Allows create on Products', '2026-04-06 16:14:48'),
('bc04b6e5-31d3-11f1-8661-74d4dd1d9f14', 'bc044f2c-31d3-11f1-8661-74d4dd1d9f14', 'update', 'products.update', 'Allows update on Products', '2026-04-06 16:14:48'),
('bc04b713-31d3-11f1-8661-74d4dd1d9f14', 'bc044f2c-31d3-11f1-8661-74d4dd1d9f14', 'delete', 'products.delete', 'Allows delete on Products', '2026-04-06 16:14:48'),
('bc04b750-31d3-11f1-8661-74d4dd1d9f14', 'bc044f2c-31d3-11f1-8661-74d4dd1d9f14', 'search', 'products.search', 'Allows search on Products', '2026-04-06 16:14:48'),
('bc04b782-31d3-11f1-8661-74d4dd1d9f14', 'bc044f2c-31d3-11f1-8661-74d4dd1d9f14', 'export', 'products.export', 'Allows export on Products', '2026-04-06 16:14:48'),
('bc04b7b2-31d3-11f1-8661-74d4dd1d9f14', 'bc044f2c-31d3-11f1-8661-74d4dd1d9f14', 'print', 'products.print', 'Allows print on Products', '2026-04-06 16:14:48'),
('bc04b819-31d3-11f1-8661-74d4dd1d9f14', 'bc044f54-31d3-11f1-8661-74d4dd1d9f14', 'nav', 'inventory.nav', 'Allows nav on Inventory', '2026-04-06 16:14:48'),
('bc04b848-31d3-11f1-8661-74d4dd1d9f14', 'bc044f54-31d3-11f1-8661-74d4dd1d9f14', 'view', 'inventory.view', 'Allows view on Inventory', '2026-04-06 16:14:48'),
('bc04b88f-31d3-11f1-8661-74d4dd1d9f14', 'bc044f54-31d3-11f1-8661-74d4dd1d9f14', 'create', 'inventory.create', 'Allows create on Inventory', '2026-04-06 16:14:48'),
('bc04b8c6-31d3-11f1-8661-74d4dd1d9f14', 'bc044f54-31d3-11f1-8661-74d4dd1d9f14', 'update', 'inventory.update', 'Allows update on Inventory', '2026-04-06 16:14:48'),
('bc04b916-31d3-11f1-8661-74d4dd1d9f14', 'bc044f54-31d3-11f1-8661-74d4dd1d9f14', 'delete', 'inventory.delete', 'Allows delete on Inventory', '2026-04-06 16:14:48'),
('bc04b945-31d3-11f1-8661-74d4dd1d9f14', 'bc044f54-31d3-11f1-8661-74d4dd1d9f14', 'search', 'inventory.search', 'Allows search on Inventory', '2026-04-06 16:14:48'),
('bc04b975-31d3-11f1-8661-74d4dd1d9f14', 'bc044f54-31d3-11f1-8661-74d4dd1d9f14', 'export', 'inventory.export', 'Allows export on Inventory', '2026-04-06 16:14:48'),
('bc04b9b9-31d3-11f1-8661-74d4dd1d9f14', 'bc044f54-31d3-11f1-8661-74d4dd1d9f14', 'print', 'inventory.print', 'Allows print on Inventory', '2026-04-06 16:14:48'),
('bc04b9fb-31d3-11f1-8661-74d4dd1d9f14', 'bc044f86-31d3-11f1-8661-74d4dd1d9f14', 'nav', 'services.nav', 'Allows nav on Services', '2026-04-06 16:14:48'),
('bc04ba2b-31d3-11f1-8661-74d4dd1d9f14', 'bc044f86-31d3-11f1-8661-74d4dd1d9f14', 'view', 'services.view', 'Allows view on Services', '2026-04-06 16:14:48'),
('bc04ba5d-31d3-11f1-8661-74d4dd1d9f14', 'bc044f86-31d3-11f1-8661-74d4dd1d9f14', 'create', 'services.create', 'Allows create on Services', '2026-04-06 16:14:48'),
('bc04baa5-31d3-11f1-8661-74d4dd1d9f14', 'bc044f86-31d3-11f1-8661-74d4dd1d9f14', 'update', 'services.update', 'Allows update on Services', '2026-04-06 16:14:48'),
('bc04bad3-31d3-11f1-8661-74d4dd1d9f14', 'bc044f86-31d3-11f1-8661-74d4dd1d9f14', 'delete', 'services.delete', 'Allows delete on Services', '2026-04-06 16:14:48'),
('bc04bb13-31d3-11f1-8661-74d4dd1d9f14', 'bc044f86-31d3-11f1-8661-74d4dd1d9f14', 'search', 'services.search', 'Allows search on Services', '2026-04-06 16:14:48'),
('bc04bb63-31d3-11f1-8661-74d4dd1d9f14', 'bc044f86-31d3-11f1-8661-74d4dd1d9f14', 'export', 'services.export', 'Allows export on Services', '2026-04-06 16:14:48'),
('bc04bb96-31d3-11f1-8661-74d4dd1d9f14', 'bc044f86-31d3-11f1-8661-74d4dd1d9f14', 'print', 'services.print', 'Allows print on Services', '2026-04-06 16:14:48'),
('bc04bbd9-31d3-11f1-8661-74d4dd1d9f14', 'bc044fa7-31d3-11f1-8661-74d4dd1d9f14', 'nav', 'shops.nav', 'Allows nav on Shops', '2026-04-06 16:14:48'),
('bc04bc0a-31d3-11f1-8661-74d4dd1d9f14', 'bc044fa7-31d3-11f1-8661-74d4dd1d9f14', 'view', 'shops.view', 'Allows view on Shops', '2026-04-06 16:14:48'),
('bc04bc5b-31d3-11f1-8661-74d4dd1d9f14', 'bc044fa7-31d3-11f1-8661-74d4dd1d9f14', 'create', 'shops.create', 'Allows create on Shops', '2026-04-06 16:14:48'),
('bc04bc90-31d3-11f1-8661-74d4dd1d9f14', 'bc044fa7-31d3-11f1-8661-74d4dd1d9f14', 'update', 'shops.update', 'Allows update on Shops', '2026-04-06 16:14:48'),
('bc04bcc0-31d3-11f1-8661-74d4dd1d9f14', 'bc044fa7-31d3-11f1-8661-74d4dd1d9f14', 'delete', 'shops.delete', 'Allows delete on Shops', '2026-04-06 16:14:48'),
('bc04bd04-31d3-11f1-8661-74d4dd1d9f14', 'bc044fa7-31d3-11f1-8661-74d4dd1d9f14', 'search', 'shops.search', 'Allows search on Shops', '2026-04-06 16:14:48'),
('bc04bd33-31d3-11f1-8661-74d4dd1d9f14', 'bc044fa7-31d3-11f1-8661-74d4dd1d9f14', 'export', 'shops.export', 'Allows export on Shops', '2026-04-06 16:14:48'),
('bc04bd60-31d3-11f1-8661-74d4dd1d9f14', 'bc044fa7-31d3-11f1-8661-74d4dd1d9f14', 'print', 'shops.print', 'Allows print on Shops', '2026-04-06 16:14:48'),
('bc04bda8-31d3-11f1-8661-74d4dd1d9f14', 'bc044fc9-31d3-11f1-8661-74d4dd1d9f14', 'nav', 'suppliers.nav', 'Allows nav on Suppliers', '2026-04-06 16:14:48'),
('bc04be04-31d3-11f1-8661-74d4dd1d9f14', 'bc044fc9-31d3-11f1-8661-74d4dd1d9f14', 'view', 'suppliers.view', 'Allows view on Suppliers', '2026-04-06 16:14:48'),
('bc04be3d-31d3-11f1-8661-74d4dd1d9f14', 'bc044fc9-31d3-11f1-8661-74d4dd1d9f14', 'create', 'suppliers.create', 'Allows create on Suppliers', '2026-04-06 16:14:48'),
('bc04be71-31d3-11f1-8661-74d4dd1d9f14', 'bc044fc9-31d3-11f1-8661-74d4dd1d9f14', 'update', 'suppliers.update', 'Allows update on Suppliers', '2026-04-06 16:14:48'),
('bc04bec3-31d3-11f1-8661-74d4dd1d9f14', 'bc044fc9-31d3-11f1-8661-74d4dd1d9f14', 'delete', 'suppliers.delete', 'Allows delete on Suppliers', '2026-04-06 16:14:48'),
('bc04bef7-31d3-11f1-8661-74d4dd1d9f14', 'bc044fc9-31d3-11f1-8661-74d4dd1d9f14', 'search', 'suppliers.search', 'Allows search on Suppliers', '2026-04-06 16:14:48'),
('bc04bf31-31d3-11f1-8661-74d4dd1d9f14', 'bc044fc9-31d3-11f1-8661-74d4dd1d9f14', 'export', 'suppliers.export', 'Allows export on Suppliers', '2026-04-06 16:14:48'),
('bc04bf72-31d3-11f1-8661-74d4dd1d9f14', 'bc044fc9-31d3-11f1-8661-74d4dd1d9f14', 'print', 'suppliers.print', 'Allows print on Suppliers', '2026-04-06 16:14:48'),
('bc04bfbb-31d3-11f1-8661-74d4dd1d9f14', 'bc044fe9-31d3-11f1-8661-74d4dd1d9f14', 'nav', 'customers.nav', 'Allows nav on Customers', '2026-04-06 16:14:48'),
('bc04bff3-31d3-11f1-8661-74d4dd1d9f14', 'bc044fe9-31d3-11f1-8661-74d4dd1d9f14', 'view', 'customers.view', 'Allows view on Customers', '2026-04-06 16:14:48'),
('bc04c02b-31d3-11f1-8661-74d4dd1d9f14', 'bc044fe9-31d3-11f1-8661-74d4dd1d9f14', 'create', 'customers.create', 'Allows create on Customers', '2026-04-06 16:14:48'),
('bc04c081-31d3-11f1-8661-74d4dd1d9f14', 'bc044fe9-31d3-11f1-8661-74d4dd1d9f14', 'update', 'customers.update', 'Allows update on Customers', '2026-04-06 16:14:48'),
('bc04c0d0-31d3-11f1-8661-74d4dd1d9f14', 'bc044fe9-31d3-11f1-8661-74d4dd1d9f14', 'delete', 'customers.delete', 'Allows delete on Customers', '2026-04-06 16:14:48'),
('bc04c105-31d3-11f1-8661-74d4dd1d9f14', 'bc044fe9-31d3-11f1-8661-74d4dd1d9f14', 'search', 'customers.search', 'Allows search on Customers', '2026-04-06 16:14:48'),
('bc04c14c-31d3-11f1-8661-74d4dd1d9f14', 'bc044fe9-31d3-11f1-8661-74d4dd1d9f14', 'export', 'customers.export', 'Allows export on Customers', '2026-04-06 16:14:48'),
('bc04c181-31d3-11f1-8661-74d4dd1d9f14', 'bc044fe9-31d3-11f1-8661-74d4dd1d9f14', 'print', 'customers.print', 'Allows print on Customers', '2026-04-06 16:14:48'),
('bc04c1c4-31d3-11f1-8661-74d4dd1d9f14', 'bc045007-31d3-11f1-8661-74d4dd1d9f14', 'nav', 'orders.nav', 'Allows nav on Orders', '2026-04-06 16:14:48'),
('bc04c1f3-31d3-11f1-8661-74d4dd1d9f14', 'bc045007-31d3-11f1-8661-74d4dd1d9f14', 'view', 'orders.view', 'Allows view on Orders', '2026-04-06 16:14:48'),
('bc04c5ca-31d3-11f1-8661-74d4dd1d9f14', 'bc045007-31d3-11f1-8661-74d4dd1d9f14', 'create', 'orders.create', 'Allows create on Orders', '2026-04-06 16:14:48'),
('bc04c60c-31d3-11f1-8661-74d4dd1d9f14', 'bc045007-31d3-11f1-8661-74d4dd1d9f14', 'update', 'orders.update', 'Allows update on Orders', '2026-04-06 16:14:48'),
('bc04c63c-31d3-11f1-8661-74d4dd1d9f14', 'bc045007-31d3-11f1-8661-74d4dd1d9f14', 'delete', 'orders.delete', 'Allows delete on Orders', '2026-04-06 16:14:48'),
('bc04c69e-31d3-11f1-8661-74d4dd1d9f14', 'bc045007-31d3-11f1-8661-74d4dd1d9f14', 'search', 'orders.search', 'Allows search on Orders', '2026-04-06 16:14:48'),
('bc04c6cc-31d3-11f1-8661-74d4dd1d9f14', 'bc045007-31d3-11f1-8661-74d4dd1d9f14', 'export', 'orders.export', 'Allows export on Orders', '2026-04-06 16:14:48'),
('bc04c707-31d3-11f1-8661-74d4dd1d9f14', 'bc045007-31d3-11f1-8661-74d4dd1d9f14', 'print', 'orders.print', 'Allows print on Orders', '2026-04-06 16:14:48'),
('bc04c76c-31d3-11f1-8661-74d4dd1d9f14', 'bc045027-31d3-11f1-8661-74d4dd1d9f14', 'nav', 'service_history.nav', 'Allows nav on Service History', '2026-04-06 16:14:48'),
('bc04c839-31d3-11f1-8661-74d4dd1d9f14', 'bc045027-31d3-11f1-8661-74d4dd1d9f14', 'view', 'service_history.view', 'Allows view on Service History', '2026-04-06 16:14:48'),
('bc04c867-31d3-11f1-8661-74d4dd1d9f14', 'bc045027-31d3-11f1-8661-74d4dd1d9f14', 'create', 'service_history.create', 'Allows create on Service History', '2026-04-06 16:14:48'),
('bc04c897-31d3-11f1-8661-74d4dd1d9f14', 'bc045027-31d3-11f1-8661-74d4dd1d9f14', 'update', 'service_history.update', 'Allows update on Service History', '2026-04-06 16:14:48'),
('bc04c8c5-31d3-11f1-8661-74d4dd1d9f14', 'bc045027-31d3-11f1-8661-74d4dd1d9f14', 'delete', 'service_history.delete', 'Allows delete on Service History', '2026-04-06 16:14:48'),
('bc04c8ee-31d3-11f1-8661-74d4dd1d9f14', 'bc045027-31d3-11f1-8661-74d4dd1d9f14', 'search', 'service_history.search', 'Allows search on Service History', '2026-04-06 16:14:48'),
('bc04c91e-31d3-11f1-8661-74d4dd1d9f14', 'bc045027-31d3-11f1-8661-74d4dd1d9f14', 'export', 'service_history.export', 'Allows export on Service History', '2026-04-06 16:14:48'),
('bc04c94b-31d3-11f1-8661-74d4dd1d9f14', 'bc045027-31d3-11f1-8661-74d4dd1d9f14', 'print', 'service_history.print', 'Allows print on Service History', '2026-04-06 16:14:48'),
('bc04c98a-31d3-11f1-8661-74d4dd1d9f14', 'bc045049-31d3-11f1-8661-74d4dd1d9f14', 'nav', 'reports.nav', 'Allows nav on Reports', '2026-04-06 16:14:48'),
('bc04c9b5-31d3-11f1-8661-74d4dd1d9f14', 'bc045049-31d3-11f1-8661-74d4dd1d9f14', 'view', 'reports.view', 'Allows view on Reports', '2026-04-06 16:14:48'),
('bc04c9dd-31d3-11f1-8661-74d4dd1d9f14', 'bc045049-31d3-11f1-8661-74d4dd1d9f14', 'create', 'reports.create', 'Allows create on Reports', '2026-04-06 16:14:48'),
('bc04ca1f-31d3-11f1-8661-74d4dd1d9f14', 'bc045049-31d3-11f1-8661-74d4dd1d9f14', 'update', 'reports.update', 'Allows update on Reports', '2026-04-06 16:14:48'),
('bc04ca50-31d3-11f1-8661-74d4dd1d9f14', 'bc045049-31d3-11f1-8661-74d4dd1d9f14', 'delete', 'reports.delete', 'Allows delete on Reports', '2026-04-06 16:14:48'),
('bc04ca79-31d3-11f1-8661-74d4dd1d9f14', 'bc045049-31d3-11f1-8661-74d4dd1d9f14', 'search', 'reports.search', 'Allows search on Reports', '2026-04-06 16:14:48'),
('bc04caa3-31d3-11f1-8661-74d4dd1d9f14', 'bc045049-31d3-11f1-8661-74d4dd1d9f14', 'export', 'reports.export', 'Allows export on Reports', '2026-04-06 16:14:48'),
('bc04cad0-31d3-11f1-8661-74d4dd1d9f14', 'bc045049-31d3-11f1-8661-74d4dd1d9f14', 'print', 'reports.print', 'Allows print on Reports', '2026-04-06 16:14:48'),
('bc04cb0a-31d3-11f1-8661-74d4dd1d9f14', 'bc045069-31d3-11f1-8661-74d4dd1d9f14', 'nav', 'procurement.nav', 'Allows nav on Procurement', '2026-04-06 16:14:48'),
('bc04cb39-31d3-11f1-8661-74d4dd1d9f14', 'bc045069-31d3-11f1-8661-74d4dd1d9f14', 'view', 'procurement.view', 'Allows view on Procurement', '2026-04-06 16:14:48'),
('bc04cb65-31d3-11f1-8661-74d4dd1d9f14', 'bc045069-31d3-11f1-8661-74d4dd1d9f14', 'create', 'procurement.create', 'Allows create on Procurement', '2026-04-06 16:14:48'),
('bc04cb90-31d3-11f1-8661-74d4dd1d9f14', 'bc045069-31d3-11f1-8661-74d4dd1d9f14', 'update', 'procurement.update', 'Allows update on Procurement', '2026-04-06 16:14:48'),
('bc04cbbd-31d3-11f1-8661-74d4dd1d9f14', 'bc045069-31d3-11f1-8661-74d4dd1d9f14', 'delete', 'procurement.delete', 'Allows delete on Procurement', '2026-04-06 16:14:48'),
('bc04cbe4-31d3-11f1-8661-74d4dd1d9f14', 'bc045069-31d3-11f1-8661-74d4dd1d9f14', 'search', 'procurement.search', 'Allows search on Procurement', '2026-04-06 16:14:48'),
('bc04cc1b-31d3-11f1-8661-74d4dd1d9f14', 'bc045069-31d3-11f1-8661-74d4dd1d9f14', 'export', 'procurement.export', 'Allows export on Procurement', '2026-04-06 16:14:48'),
('bc04cc4a-31d3-11f1-8661-74d4dd1d9f14', 'bc045069-31d3-11f1-8661-74d4dd1d9f14', 'print', 'procurement.print', 'Allows print on Procurement', '2026-04-06 16:14:48'),
('bc04cc84-31d3-11f1-8661-74d4dd1d9f14', 'bc045089-31d3-11f1-8661-74d4dd1d9f14', 'nav', 'accounting.nav', 'Allows nav on Accounting', '2026-04-06 16:14:48'),
('bc04ccb1-31d3-11f1-8661-74d4dd1d9f14', 'bc045089-31d3-11f1-8661-74d4dd1d9f14', 'view', 'accounting.view', 'Allows view on Accounting', '2026-04-06 16:14:48'),
('bc04ccdd-31d3-11f1-8661-74d4dd1d9f14', 'bc045089-31d3-11f1-8661-74d4dd1d9f14', 'create', 'accounting.create', 'Allows create on Accounting', '2026-04-06 16:14:48'),
('bc04cd09-31d3-11f1-8661-74d4dd1d9f14', 'bc045089-31d3-11f1-8661-74d4dd1d9f14', 'update', 'accounting.update', 'Allows update on Accounting', '2026-04-06 16:14:48'),
('bc04cd32-31d3-11f1-8661-74d4dd1d9f14', 'bc045089-31d3-11f1-8661-74d4dd1d9f14', 'delete', 'accounting.delete', 'Allows delete on Accounting', '2026-04-06 16:14:48'),
('bc04cd5c-31d3-11f1-8661-74d4dd1d9f14', 'bc045089-31d3-11f1-8661-74d4dd1d9f14', 'search', 'accounting.search', 'Allows search on Accounting', '2026-04-06 16:14:48'),
('bc04cd87-31d3-11f1-8661-74d4dd1d9f14', 'bc045089-31d3-11f1-8661-74d4dd1d9f14', 'export', 'accounting.export', 'Allows export on Accounting', '2026-04-06 16:14:48'),
('bc04cdb2-31d3-11f1-8661-74d4dd1d9f14', 'bc045089-31d3-11f1-8661-74d4dd1d9f14', 'print', 'accounting.print', 'Allows print on Accounting', '2026-04-06 16:14:48'),
('bc04cdea-31d3-11f1-8661-74d4dd1d9f14', 'bc0450a7-31d3-11f1-8661-74d4dd1d9f14', 'nav', 'hr.nav', 'Allows nav on HR', '2026-04-06 16:14:48'),
('bc04ce27-31d3-11f1-8661-74d4dd1d9f14', 'bc0450a7-31d3-11f1-8661-74d4dd1d9f14', 'view', 'hr.view', 'Allows view on HR', '2026-04-06 16:14:48'),
('bc04ce52-31d3-11f1-8661-74d4dd1d9f14', 'bc0450a7-31d3-11f1-8661-74d4dd1d9f14', 'create', 'hr.create', 'Allows create on HR', '2026-04-06 16:14:48'),
('bc04ce7d-31d3-11f1-8661-74d4dd1d9f14', 'bc0450a7-31d3-11f1-8661-74d4dd1d9f14', 'update', 'hr.update', 'Allows update on HR', '2026-04-06 16:14:48'),
('bc04cea4-31d3-11f1-8661-74d4dd1d9f14', 'bc0450a7-31d3-11f1-8661-74d4dd1d9f14', 'delete', 'hr.delete', 'Allows delete on HR', '2026-04-06 16:14:48'),
('bc04ced0-31d3-11f1-8661-74d4dd1d9f14', 'bc0450a7-31d3-11f1-8661-74d4dd1d9f14', 'search', 'hr.search', 'Allows search on HR', '2026-04-06 16:14:48'),
('bc04cef9-31d3-11f1-8661-74d4dd1d9f14', 'bc0450a7-31d3-11f1-8661-74d4dd1d9f14', 'export', 'hr.export', 'Allows export on HR', '2026-04-06 16:14:48'),
('bc04cf21-31d3-11f1-8661-74d4dd1d9f14', 'bc0450a7-31d3-11f1-8661-74d4dd1d9f14', 'print', 'hr.print', 'Allows print on HR', '2026-04-06 16:14:48'),
('bc04cf56-31d3-11f1-8661-74d4dd1d9f14', 'bc0450c6-31d3-11f1-8661-74d4dd1d9f14', 'nav', 'crm.nav', 'Allows nav on CRM', '2026-04-06 16:14:48'),
('bc04cf80-31d3-11f1-8661-74d4dd1d9f14', 'bc0450c6-31d3-11f1-8661-74d4dd1d9f14', 'view', 'crm.view', 'Allows view on CRM', '2026-04-06 16:14:48'),
('bc04cfae-31d3-11f1-8661-74d4dd1d9f14', 'bc0450c6-31d3-11f1-8661-74d4dd1d9f14', 'create', 'crm.create', 'Allows create on CRM', '2026-04-06 16:14:48'),
('bc04cfda-31d3-11f1-8661-74d4dd1d9f14', 'bc0450c6-31d3-11f1-8661-74d4dd1d9f14', 'update', 'crm.update', 'Allows update on CRM', '2026-04-06 16:14:48'),
('bc04d003-31d3-11f1-8661-74d4dd1d9f14', 'bc0450c6-31d3-11f1-8661-74d4dd1d9f14', 'delete', 'crm.delete', 'Allows delete on CRM', '2026-04-06 16:14:48'),
('bc04d03f-31d3-11f1-8661-74d4dd1d9f14', 'bc0450c6-31d3-11f1-8661-74d4dd1d9f14', 'search', 'crm.search', 'Allows search on CRM', '2026-04-06 16:14:48'),
('bc04d06f-31d3-11f1-8661-74d4dd1d9f14', 'bc0450c6-31d3-11f1-8661-74d4dd1d9f14', 'export', 'crm.export', 'Allows export on CRM', '2026-04-06 16:14:48'),
('bc04d097-31d3-11f1-8661-74d4dd1d9f14', 'bc0450c6-31d3-11f1-8661-74d4dd1d9f14', 'print', 'crm.print', 'Allows print on CRM', '2026-04-06 16:14:48'),
('bc04d0d0-31d3-11f1-8661-74d4dd1d9f14', 'bc0450e5-31d3-11f1-8661-74d4dd1d9f14', 'nav', 'settings.nav', 'Allows nav on Settings', '2026-04-06 16:14:48'),
('bc04d0fe-31d3-11f1-8661-74d4dd1d9f14', 'bc0450e5-31d3-11f1-8661-74d4dd1d9f14', 'view', 'settings.view', 'Allows view on Settings', '2026-04-06 16:14:48'),
('bc04d12a-31d3-11f1-8661-74d4dd1d9f14', 'bc0450e5-31d3-11f1-8661-74d4dd1d9f14', 'create', 'settings.create', 'Allows create on Settings', '2026-04-06 16:14:48'),
('bc04d153-31d3-11f1-8661-74d4dd1d9f14', 'bc0450e5-31d3-11f1-8661-74d4dd1d9f14', 'update', 'settings.update', 'Allows update on Settings', '2026-04-06 16:14:48'),
('bc04d17c-31d3-11f1-8661-74d4dd1d9f14', 'bc0450e5-31d3-11f1-8661-74d4dd1d9f14', 'delete', 'settings.delete', 'Allows delete on Settings', '2026-04-06 16:14:48'),
('bc04d1a6-31d3-11f1-8661-74d4dd1d9f14', 'bc0450e5-31d3-11f1-8661-74d4dd1d9f14', 'search', 'settings.search', 'Allows search on Settings', '2026-04-06 16:14:48'),
('bc04d1d3-31d3-11f1-8661-74d4dd1d9f14', 'bc0450e5-31d3-11f1-8661-74d4dd1d9f14', 'export', 'settings.export', 'Allows export on Settings', '2026-04-06 16:14:48'),
('bc04d1fa-31d3-11f1-8661-74d4dd1d9f14', 'bc0450e5-31d3-11f1-8661-74d4dd1d9f14', 'print', 'settings.print', 'Allows print on Settings', '2026-04-06 16:14:48'),
('bc30305a-31d3-11f1-8661-74d4dd1d9f14', 'bc044ea4-31d3-11f1-8661-74d4dd1d9f14', 'approve', 'dashboard.approve', 'Allows approve on Dashboard', '2026-04-06 16:14:49'),
('bc303134-31d3-11f1-8661-74d4dd1d9f14', 'bc044f2c-31d3-11f1-8661-74d4dd1d9f14', 'approve', 'products.approve', 'Allows approve on Products', '2026-04-06 16:14:49'),
('bc303179-31d3-11f1-8661-74d4dd1d9f14', 'bc044f54-31d3-11f1-8661-74d4dd1d9f14', 'approve', 'inventory.approve', 'Allows approve on Inventory', '2026-04-06 16:14:49'),
('bc3031b6-31d3-11f1-8661-74d4dd1d9f14', 'bc044f86-31d3-11f1-8661-74d4dd1d9f14', 'approve', 'services.approve', 'Allows approve on Services', '2026-04-06 16:14:49'),
('bc30320d-31d3-11f1-8661-74d4dd1d9f14', 'bc044fa7-31d3-11f1-8661-74d4dd1d9f14', 'approve', 'shops.approve', 'Allows approve on Shops', '2026-04-06 16:14:49'),
('bc303247-31d3-11f1-8661-74d4dd1d9f14', 'bc044fc9-31d3-11f1-8661-74d4dd1d9f14', 'approve', 'suppliers.approve', 'Allows approve on Suppliers', '2026-04-06 16:14:49'),
('bc303284-31d3-11f1-8661-74d4dd1d9f14', 'bc044fe9-31d3-11f1-8661-74d4dd1d9f14', 'approve', 'customers.approve', 'Allows approve on Customers', '2026-04-06 16:14:49'),
('bc3032bb-31d3-11f1-8661-74d4dd1d9f14', 'bc045007-31d3-11f1-8661-74d4dd1d9f14', 'approve', 'orders.approve', 'Allows approve on Orders', '2026-04-06 16:14:49'),
('bc30330d-31d3-11f1-8661-74d4dd1d9f14', 'bc045027-31d3-11f1-8661-74d4dd1d9f14', 'approve', 'service_history.approve', 'Allows approve on Service History', '2026-04-06 16:14:49'),
('bc303346-31d3-11f1-8661-74d4dd1d9f14', 'bc045049-31d3-11f1-8661-74d4dd1d9f14', 'approve', 'reports.approve', 'Allows approve on Reports', '2026-04-06 16:14:49'),
('bc30337d-31d3-11f1-8661-74d4dd1d9f14', 'bc045069-31d3-11f1-8661-74d4dd1d9f14', 'approve', 'procurement.approve', 'Allows approve on Procurement', '2026-04-06 16:14:49'),
('bc3033b2-31d3-11f1-8661-74d4dd1d9f14', 'bc045089-31d3-11f1-8661-74d4dd1d9f14', 'approve', 'accounting.approve', 'Allows approve on Accounting', '2026-04-06 16:14:49'),
('bc303411-31d3-11f1-8661-74d4dd1d9f14', 'bc0450a7-31d3-11f1-8661-74d4dd1d9f14', 'approve', 'hr.approve', 'Allows approve on HR', '2026-04-06 16:14:49'),
('bc303449-31d3-11f1-8661-74d4dd1d9f14', 'bc0450c6-31d3-11f1-8661-74d4dd1d9f14', 'approve', 'crm.approve', 'Allows approve on CRM', '2026-04-06 16:14:49'),
('bc303481-31d3-11f1-8661-74d4dd1d9f14', 'bc0450e5-31d3-11f1-8661-74d4dd1d9f14', 'approve', 'settings.approve', 'Allows approve on Settings', '2026-04-06 16:14:49');

-- --------------------------------------------------------

--
-- Table structure for table `rbac_roles`
--

CREATE TABLE `rbac_roles` (
  `id` char(36) NOT NULL,
  `tenant_id` int(11) NOT NULL,
  `name` varchar(120) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `is_system` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `rbac_roles`
--

INSERT INTO `rbac_roles` (`id`, `tenant_id`, `name`, `description`, `is_system`, `created_at`, `updated_at`) VALUES
('75973bac-33f7-11f1-9349-74d4dd1d9f14', 1, 'test', 'sda', 0, '2026-04-09 09:35:34', '2026-04-09 09:35:34'),
('bcafe258-31d3-11f1-8661-74d4dd1d9f14', 1, 'Editor', 'System role: Editor', 1, '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb0a628-31d3-11f1-8661-74d4dd1d9f14', 1, 'Manager', 'System role: Manager', 1, '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 1, 'Owner', 'System role: Owner', 1, '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1c155-31d3-11f1-8661-74d4dd1d9f14', 1, 'Viewer', 'System role: Viewer', 1, '2026-04-06 16:14:50', '2026-04-06 16:14:50');

--
-- Triggers `rbac_roles`
--
DELIMITER $$
CREATE TRIGGER `trg_rbac_roles_lock_system_delete` BEFORE DELETE ON `rbac_roles` FOR EACH ROW SET @rbac_system_delete_guard = IF(OLD.is_system = 1, (1 / 0), 1)
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_rbac_roles_lock_system_update` BEFORE UPDATE ON `rbac_roles` FOR EACH ROW SET
  NEW.name = IF(OLD.is_system = 1, OLD.name, NEW.name),
  NEW.is_system = IF(OLD.is_system = 1, OLD.is_system, NEW.is_system)
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_rbac_seed_role_permissions` AFTER INSERT ON `rbac_roles` FOR EACH ROW INSERT IGNORE INTO rbac_role_permissions (role_id, permission_id, created_at, updated_at)
SELECT NEW.id, p.id, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP
FROM rbac_permissions p
JOIN rbac_system_role_templates st ON st.name = NEW.name
LEFT JOIN rbac_system_role_template_permissions sp
  ON sp.template_name = st.name AND sp.permission_key = p.permission_key
WHERE NEW.is_system = 1
  AND (st.is_wildcard = 1 OR sp.permission_key IS NOT NULL)
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `rbac_role_permissions`
--

CREATE TABLE `rbac_role_permissions` (
  `role_id` char(36) NOT NULL,
  `permission_id` char(36) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `rbac_role_permissions`
--

INSERT INTO `rbac_role_permissions` (`role_id`, `permission_id`, `created_at`, `updated_at`) VALUES
('75973bac-33f7-11f1-9349-74d4dd1d9f14', 'bc04b3ea-31d3-11f1-8661-74d4dd1d9f14', '2026-04-16 04:05:11', '2026-04-16 04:05:11'),
('75973bac-33f7-11f1-9349-74d4dd1d9f14', 'bc04b688-31d3-11f1-8661-74d4dd1d9f14', '2026-04-16 04:05:11', '2026-04-16 04:05:11'),
('75973bac-33f7-11f1-9349-74d4dd1d9f14', 'bc04b848-31d3-11f1-8661-74d4dd1d9f14', '2026-04-16 04:05:11', '2026-04-16 04:05:11'),
('75973bac-33f7-11f1-9349-74d4dd1d9f14', 'bc04ba2b-31d3-11f1-8661-74d4dd1d9f14', '2026-04-16 04:05:11', '2026-04-16 04:05:11'),
('75973bac-33f7-11f1-9349-74d4dd1d9f14', 'bc04bc0a-31d3-11f1-8661-74d4dd1d9f14', '2026-04-16 04:05:11', '2026-04-16 04:05:11'),
('bcafe258-31d3-11f1-8661-74d4dd1d9f14', '9166fb7e-38da-11f1-9794-74d4dd1d9f14', '2026-04-15 14:51:21', '2026-04-15 14:51:21'),
('bcafe258-31d3-11f1-8661-74d4dd1d9f14', '9166fc15-38da-11f1-9794-74d4dd1d9f14', '2026-04-15 14:51:21', '2026-04-15 14:51:21'),
('bcafe258-31d3-11f1-8661-74d4dd1d9f14', '9166fc4b-38da-11f1-9794-74d4dd1d9f14', '2026-04-15 14:51:21', '2026-04-15 14:51:21'),
('bcafe258-31d3-11f1-8661-74d4dd1d9f14', '9166fc69-38da-11f1-9794-74d4dd1d9f14', '2026-04-15 14:51:21', '2026-04-15 14:51:21'),
('bcafe258-31d3-11f1-8661-74d4dd1d9f14', 'a93eca2c-3947-11f1-b3e5-74d4dd1d9f14', '2026-04-16 03:52:17', '2026-04-16 03:52:17'),
('bcafe258-31d3-11f1-8661-74d4dd1d9f14', 'a93ecb0e-3947-11f1-b3e5-74d4dd1d9f14', '2026-04-16 03:52:17', '2026-04-16 03:52:17'),
('bcafe258-31d3-11f1-8661-74d4dd1d9f14', 'a93ecb5c-3947-11f1-b3e5-74d4dd1d9f14', '2026-04-16 03:52:17', '2026-04-16 03:52:17'),
('bcafe258-31d3-11f1-8661-74d4dd1d9f14', 'a93ecbb0-3947-11f1-b3e5-74d4dd1d9f14', '2026-04-16 03:52:17', '2026-04-16 03:52:17'),
('bcafe258-31d3-11f1-8661-74d4dd1d9f14', 'a93ecd33-3947-11f1-b3e5-74d4dd1d9f14', '2026-04-16 03:52:17', '2026-04-16 03:52:17'),
('bcafe258-31d3-11f1-8661-74d4dd1d9f14', 'a93ecd6a-3947-11f1-b3e5-74d4dd1d9f14', '2026-04-16 03:52:17', '2026-04-16 03:52:17'),
('bcafe258-31d3-11f1-8661-74d4dd1d9f14', 'a93ecf07-3947-11f1-b3e5-74d4dd1d9f14', '2026-04-16 03:52:17', '2026-04-16 03:52:17'),
('bcafe258-31d3-11f1-8661-74d4dd1d9f14', 'bc04b63e-31d3-11f1-8661-74d4dd1d9f14', '2026-04-09 09:33:49', '2026-04-09 09:33:49'),
('bcafe258-31d3-11f1-8661-74d4dd1d9f14', 'bc04b688-31d3-11f1-8661-74d4dd1d9f14', '2026-04-09 09:33:49', '2026-04-09 09:33:49'),
('bcafe258-31d3-11f1-8661-74d4dd1d9f14', 'bc04b6b7-31d3-11f1-8661-74d4dd1d9f14', '2026-04-09 09:33:49', '2026-04-09 09:33:49'),
('bcafe258-31d3-11f1-8661-74d4dd1d9f14', 'bc04b6e5-31d3-11f1-8661-74d4dd1d9f14', '2026-04-09 09:33:49', '2026-04-09 09:33:49'),
('bcafe258-31d3-11f1-8661-74d4dd1d9f14', 'bc04b713-31d3-11f1-8661-74d4dd1d9f14', '2026-04-09 09:33:49', '2026-04-09 09:33:49'),
('bcafe258-31d3-11f1-8661-74d4dd1d9f14', 'bc04b819-31d3-11f1-8661-74d4dd1d9f14', '2026-04-09 09:33:49', '2026-04-09 09:33:49'),
('bcafe258-31d3-11f1-8661-74d4dd1d9f14', 'bc04b848-31d3-11f1-8661-74d4dd1d9f14', '2026-04-09 09:33:49', '2026-04-09 09:33:49'),
('bcafe258-31d3-11f1-8661-74d4dd1d9f14', 'bc04b88f-31d3-11f1-8661-74d4dd1d9f14', '2026-04-09 09:33:49', '2026-04-09 09:33:49'),
('bcafe258-31d3-11f1-8661-74d4dd1d9f14', 'bc04b8c6-31d3-11f1-8661-74d4dd1d9f14', '2026-04-09 09:33:49', '2026-04-09 09:33:49'),
('bcafe258-31d3-11f1-8661-74d4dd1d9f14', 'bc04b916-31d3-11f1-8661-74d4dd1d9f14', '2026-04-09 09:33:49', '2026-04-09 09:33:49'),
('bcafe258-31d3-11f1-8661-74d4dd1d9f14', 'bc04b9fb-31d3-11f1-8661-74d4dd1d9f14', '2026-04-09 09:33:49', '2026-04-09 09:33:49'),
('bcafe258-31d3-11f1-8661-74d4dd1d9f14', 'bc04ba2b-31d3-11f1-8661-74d4dd1d9f14', '2026-04-09 09:33:49', '2026-04-09 09:33:49'),
('bcafe258-31d3-11f1-8661-74d4dd1d9f14', 'bc04ba5d-31d3-11f1-8661-74d4dd1d9f14', '2026-04-09 09:33:49', '2026-04-09 09:33:49'),
('bcafe258-31d3-11f1-8661-74d4dd1d9f14', 'bc04baa5-31d3-11f1-8661-74d4dd1d9f14', '2026-04-09 09:33:49', '2026-04-09 09:33:49'),
('bcafe258-31d3-11f1-8661-74d4dd1d9f14', 'bc04bfbb-31d3-11f1-8661-74d4dd1d9f14', '2026-04-09 09:33:49', '2026-04-09 09:33:49'),
('bcafe258-31d3-11f1-8661-74d4dd1d9f14', 'bc04bff3-31d3-11f1-8661-74d4dd1d9f14', '2026-04-09 09:33:49', '2026-04-09 09:33:49'),
('bcafe258-31d3-11f1-8661-74d4dd1d9f14', 'bc04c02b-31d3-11f1-8661-74d4dd1d9f14', '2026-04-09 09:33:49', '2026-04-09 09:33:49'),
('bcafe258-31d3-11f1-8661-74d4dd1d9f14', 'bc04c081-31d3-11f1-8661-74d4dd1d9f14', '2026-04-09 09:33:49', '2026-04-09 09:33:49'),
('bcafe258-31d3-11f1-8661-74d4dd1d9f14', 'bc04c1c4-31d3-11f1-8661-74d4dd1d9f14', '2026-04-09 09:33:49', '2026-04-09 09:33:49'),
('bcafe258-31d3-11f1-8661-74d4dd1d9f14', 'bc04c1f3-31d3-11f1-8661-74d4dd1d9f14', '2026-04-09 09:33:49', '2026-04-09 09:33:49'),
('bcafe258-31d3-11f1-8661-74d4dd1d9f14', 'bc04c5ca-31d3-11f1-8661-74d4dd1d9f14', '2026-04-09 09:33:49', '2026-04-09 09:33:49'),
('bcafe258-31d3-11f1-8661-74d4dd1d9f14', 'bc04c60c-31d3-11f1-8661-74d4dd1d9f14', '2026-04-09 09:33:49', '2026-04-09 09:33:49'),
('bcafe258-31d3-11f1-8661-74d4dd1d9f14', 'bc04c98a-31d3-11f1-8661-74d4dd1d9f14', '2026-04-09 09:33:49', '2026-04-09 09:33:49'),
('bcafe258-31d3-11f1-8661-74d4dd1d9f14', 'bc04c9b5-31d3-11f1-8661-74d4dd1d9f14', '2026-04-09 09:33:49', '2026-04-09 09:33:49'),
('bcafe258-31d3-11f1-8661-74d4dd1d9f14', 'bc04cb0a-31d3-11f1-8661-74d4dd1d9f14', '2026-04-09 09:33:49', '2026-04-09 09:33:49'),
('bcafe258-31d3-11f1-8661-74d4dd1d9f14', 'bc04cb39-31d3-11f1-8661-74d4dd1d9f14', '2026-04-09 09:33:49', '2026-04-09 09:33:49'),
('bcafe258-31d3-11f1-8661-74d4dd1d9f14', 'bc04cc84-31d3-11f1-8661-74d4dd1d9f14', '2026-04-09 09:33:49', '2026-04-09 09:33:49'),
('bcafe258-31d3-11f1-8661-74d4dd1d9f14', 'bc04ccb1-31d3-11f1-8661-74d4dd1d9f14', '2026-04-09 09:33:49', '2026-04-09 09:33:49'),
('bcafe258-31d3-11f1-8661-74d4dd1d9f14', 'bc04cdea-31d3-11f1-8661-74d4dd1d9f14', '2026-04-09 09:33:49', '2026-04-09 09:33:49'),
('bcafe258-31d3-11f1-8661-74d4dd1d9f14', 'bc04ce27-31d3-11f1-8661-74d4dd1d9f14', '2026-04-09 09:33:49', '2026-04-09 09:33:49'),
('bcafe258-31d3-11f1-8661-74d4dd1d9f14', 'bc04cf56-31d3-11f1-8661-74d4dd1d9f14', '2026-04-09 09:33:49', '2026-04-09 09:33:49'),
('bcafe258-31d3-11f1-8661-74d4dd1d9f14', 'bc04cf80-31d3-11f1-8661-74d4dd1d9f14', '2026-04-09 09:33:49', '2026-04-09 09:33:49'),
('bcafe258-31d3-11f1-8661-74d4dd1d9f14', 'bc04cfae-31d3-11f1-8661-74d4dd1d9f14', '2026-04-09 09:33:49', '2026-04-09 09:33:49'),
('bcafe258-31d3-11f1-8661-74d4dd1d9f14', 'bc04cfda-31d3-11f1-8661-74d4dd1d9f14', '2026-04-09 09:33:49', '2026-04-09 09:33:49'),
('bcafe258-31d3-11f1-8661-74d4dd1d9f14', 'bc04d0d0-31d3-11f1-8661-74d4dd1d9f14', '2026-04-09 09:33:49', '2026-04-09 09:33:49'),
('bcafe258-31d3-11f1-8661-74d4dd1d9f14', 'bc04d0fe-31d3-11f1-8661-74d4dd1d9f14', '2026-04-09 09:33:49', '2026-04-09 09:33:49'),
('bcb0a628-31d3-11f1-8661-74d4dd1d9f14', '9166fb7e-38da-11f1-9794-74d4dd1d9f14', '2026-04-15 14:51:21', '2026-04-15 14:51:21'),
('bcb0a628-31d3-11f1-8661-74d4dd1d9f14', '9166fc15-38da-11f1-9794-74d4dd1d9f14', '2026-04-15 14:51:21', '2026-04-15 14:51:21'),
('bcb0a628-31d3-11f1-8661-74d4dd1d9f14', '9166fc4b-38da-11f1-9794-74d4dd1d9f14', '2026-04-15 14:51:21', '2026-04-15 14:51:21'),
('bcb0a628-31d3-11f1-8661-74d4dd1d9f14', '9166fc69-38da-11f1-9794-74d4dd1d9f14', '2026-04-15 14:51:21', '2026-04-15 14:51:21'),
('bcb0a628-31d3-11f1-8661-74d4dd1d9f14', '9166fc9a-38da-11f1-9794-74d4dd1d9f14', '2026-04-15 14:51:21', '2026-04-15 14:51:21'),
('bcb0a628-31d3-11f1-8661-74d4dd1d9f14', 'a93eca2c-3947-11f1-b3e5-74d4dd1d9f14', '2026-04-16 03:52:17', '2026-04-16 03:52:17'),
('bcb0a628-31d3-11f1-8661-74d4dd1d9f14', 'a93ecacd-3947-11f1-b3e5-74d4dd1d9f14', '2026-04-16 03:52:17', '2026-04-16 03:52:17'),
('bcb0a628-31d3-11f1-8661-74d4dd1d9f14', 'a93ecb0e-3947-11f1-b3e5-74d4dd1d9f14', '2026-04-16 03:52:17', '2026-04-16 03:52:17'),
('bcb0a628-31d3-11f1-8661-74d4dd1d9f14', 'a93ecb5c-3947-11f1-b3e5-74d4dd1d9f14', '2026-04-16 03:52:17', '2026-04-16 03:52:17'),
('bcb0a628-31d3-11f1-8661-74d4dd1d9f14', 'a93ecbb0-3947-11f1-b3e5-74d4dd1d9f14', '2026-04-16 03:52:17', '2026-04-16 03:52:17'),
('bcb0a628-31d3-11f1-8661-74d4dd1d9f14', 'a93ecd33-3947-11f1-b3e5-74d4dd1d9f14', '2026-04-16 03:52:17', '2026-04-16 03:52:17'),
('bcb0a628-31d3-11f1-8661-74d4dd1d9f14', 'a93ecd6a-3947-11f1-b3e5-74d4dd1d9f14', '2026-04-16 03:52:17', '2026-04-16 03:52:17'),
('bcb0a628-31d3-11f1-8661-74d4dd1d9f14', 'a93ece04-3947-11f1-b3e5-74d4dd1d9f14', '2026-04-16 03:52:17', '2026-04-16 03:52:17'),
('bcb0a628-31d3-11f1-8661-74d4dd1d9f14', 'a93ece44-3947-11f1-b3e5-74d4dd1d9f14', '2026-04-16 03:52:17', '2026-04-16 03:52:17'),
('bcb0a628-31d3-11f1-8661-74d4dd1d9f14', 'a93ecf07-3947-11f1-b3e5-74d4dd1d9f14', '2026-04-16 03:52:17', '2026-04-16 03:52:17'),
('bcb0a628-31d3-11f1-8661-74d4dd1d9f14', 'bc04b357-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb0a628-31d3-11f1-8661-74d4dd1d9f14', 'bc04b3ea-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb0a628-31d3-11f1-8661-74d4dd1d9f14', 'bc04b423-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb0a628-31d3-11f1-8661-74d4dd1d9f14', 'bc04b46f-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb0a628-31d3-11f1-8661-74d4dd1d9f14', 'bc04b4d4-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb0a628-31d3-11f1-8661-74d4dd1d9f14', 'bc04b592-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb0a628-31d3-11f1-8661-74d4dd1d9f14', 'bc04b5d3-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb0a628-31d3-11f1-8661-74d4dd1d9f14', 'bc04b63e-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb0a628-31d3-11f1-8661-74d4dd1d9f14', 'bc04b688-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb0a628-31d3-11f1-8661-74d4dd1d9f14', 'bc04b6b7-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb0a628-31d3-11f1-8661-74d4dd1d9f14', 'bc04b6e5-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb0a628-31d3-11f1-8661-74d4dd1d9f14', 'bc04b750-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb0a628-31d3-11f1-8661-74d4dd1d9f14', 'bc04b782-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb0a628-31d3-11f1-8661-74d4dd1d9f14', 'bc04b7b2-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb0a628-31d3-11f1-8661-74d4dd1d9f14', 'bc04b819-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb0a628-31d3-11f1-8661-74d4dd1d9f14', 'bc04b848-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb0a628-31d3-11f1-8661-74d4dd1d9f14', 'bc04b88f-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb0a628-31d3-11f1-8661-74d4dd1d9f14', 'bc04b8c6-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb0a628-31d3-11f1-8661-74d4dd1d9f14', 'bc04b945-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb0a628-31d3-11f1-8661-74d4dd1d9f14', 'bc04b975-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb0a628-31d3-11f1-8661-74d4dd1d9f14', 'bc04b9b9-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb0a628-31d3-11f1-8661-74d4dd1d9f14', 'bc04b9fb-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb0a628-31d3-11f1-8661-74d4dd1d9f14', 'bc04ba2b-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb0a628-31d3-11f1-8661-74d4dd1d9f14', 'bc04ba5d-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb0a628-31d3-11f1-8661-74d4dd1d9f14', 'bc04baa5-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb0a628-31d3-11f1-8661-74d4dd1d9f14', 'bc04bb13-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb0a628-31d3-11f1-8661-74d4dd1d9f14', 'bc04bb63-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb0a628-31d3-11f1-8661-74d4dd1d9f14', 'bc04bb96-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb0a628-31d3-11f1-8661-74d4dd1d9f14', 'bc04bfbb-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb0a628-31d3-11f1-8661-74d4dd1d9f14', 'bc04bff3-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb0a628-31d3-11f1-8661-74d4dd1d9f14', 'bc04c02b-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb0a628-31d3-11f1-8661-74d4dd1d9f14', 'bc04c081-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb0a628-31d3-11f1-8661-74d4dd1d9f14', 'bc04c105-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb0a628-31d3-11f1-8661-74d4dd1d9f14', 'bc04c14c-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb0a628-31d3-11f1-8661-74d4dd1d9f14', 'bc04c181-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb0a628-31d3-11f1-8661-74d4dd1d9f14', 'bc04c1c4-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb0a628-31d3-11f1-8661-74d4dd1d9f14', 'bc04c1f3-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb0a628-31d3-11f1-8661-74d4dd1d9f14', 'bc04c5ca-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb0a628-31d3-11f1-8661-74d4dd1d9f14', 'bc04c60c-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb0a628-31d3-11f1-8661-74d4dd1d9f14', 'bc04c69e-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb0a628-31d3-11f1-8661-74d4dd1d9f14', 'bc04c6cc-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb0a628-31d3-11f1-8661-74d4dd1d9f14', 'bc04c707-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb0a628-31d3-11f1-8661-74d4dd1d9f14', 'bc04c98a-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb0a628-31d3-11f1-8661-74d4dd1d9f14', 'bc04c9b5-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb0a628-31d3-11f1-8661-74d4dd1d9f14', 'bc04c9dd-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb0a628-31d3-11f1-8661-74d4dd1d9f14', 'bc04ca1f-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb0a628-31d3-11f1-8661-74d4dd1d9f14', 'bc04ca79-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb0a628-31d3-11f1-8661-74d4dd1d9f14', 'bc04caa3-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb0a628-31d3-11f1-8661-74d4dd1d9f14', 'bc04cad0-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb0a628-31d3-11f1-8661-74d4dd1d9f14', 'bc04cb0a-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb0a628-31d3-11f1-8661-74d4dd1d9f14', 'bc04cb39-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb0a628-31d3-11f1-8661-74d4dd1d9f14', 'bc04cb65-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb0a628-31d3-11f1-8661-74d4dd1d9f14', 'bc04cb90-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb0a628-31d3-11f1-8661-74d4dd1d9f14', 'bc04cbe4-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb0a628-31d3-11f1-8661-74d4dd1d9f14', 'bc04cc1b-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb0a628-31d3-11f1-8661-74d4dd1d9f14', 'bc04cc4a-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb0a628-31d3-11f1-8661-74d4dd1d9f14', 'bc04ce27-31d3-11f1-8661-74d4dd1d9f14', '2026-04-16 03:52:17', '2026-04-16 03:52:17'),
('bcb0a628-31d3-11f1-8661-74d4dd1d9f14', 'bc04cf56-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb0a628-31d3-11f1-8661-74d4dd1d9f14', 'bc04cf80-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb0a628-31d3-11f1-8661-74d4dd1d9f14', 'bc04cfae-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb0a628-31d3-11f1-8661-74d4dd1d9f14', 'bc04cfda-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb0a628-31d3-11f1-8661-74d4dd1d9f14', 'bc04d03f-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb0a628-31d3-11f1-8661-74d4dd1d9f14', 'bc04d06f-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb0a628-31d3-11f1-8661-74d4dd1d9f14', 'bc04d097-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb0a628-31d3-11f1-8661-74d4dd1d9f14', 'bc303179-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb0a628-31d3-11f1-8661-74d4dd1d9f14', 'bc3032bb-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb0a628-31d3-11f1-8661-74d4dd1d9f14', 'bc30337d-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb0a628-31d3-11f1-8661-74d4dd1d9f14', 'bc303411-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', '9166fb7e-38da-11f1-9794-74d4dd1d9f14', '2026-04-15 14:51:21', '2026-04-15 14:51:21'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', '9166fc15-38da-11f1-9794-74d4dd1d9f14', '2026-04-15 14:51:21', '2026-04-15 14:51:21'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', '9166fc38-38da-11f1-9794-74d4dd1d9f14', '2026-04-15 14:51:21', '2026-04-15 14:51:21'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', '9166fc4b-38da-11f1-9794-74d4dd1d9f14', '2026-04-15 14:51:21', '2026-04-15 14:51:21'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', '9166fc5a-38da-11f1-9794-74d4dd1d9f14', '2026-04-15 14:51:21', '2026-04-15 14:51:21'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', '9166fc69-38da-11f1-9794-74d4dd1d9f14', '2026-04-15 14:51:21', '2026-04-15 14:51:21'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', '9166fc7a-38da-11f1-9794-74d4dd1d9f14', '2026-04-15 14:51:21', '2026-04-15 14:51:21'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', '9166fc8a-38da-11f1-9794-74d4dd1d9f14', '2026-04-15 14:51:21', '2026-04-15 14:51:21'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', '9166fc9a-38da-11f1-9794-74d4dd1d9f14', '2026-04-15 14:51:21', '2026-04-15 14:51:21'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'a93eca2c-3947-11f1-b3e5-74d4dd1d9f14', '2026-04-16 03:52:17', '2026-04-16 03:52:17'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'a93ecacd-3947-11f1-b3e5-74d4dd1d9f14', '2026-04-16 03:52:17', '2026-04-16 03:52:17'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'a93ecb0e-3947-11f1-b3e5-74d4dd1d9f14', '2026-04-16 03:52:17', '2026-04-16 03:52:17'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'a93ecb5c-3947-11f1-b3e5-74d4dd1d9f14', '2026-04-16 03:52:17', '2026-04-16 03:52:17'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'a93ecbb0-3947-11f1-b3e5-74d4dd1d9f14', '2026-04-16 03:52:17', '2026-04-16 03:52:17'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'a93ecbf0-3947-11f1-b3e5-74d4dd1d9f14', '2026-04-16 03:52:17', '2026-04-16 03:52:17'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'a93eccd6-3947-11f1-b3e5-74d4dd1d9f14', '2026-04-16 03:52:17', '2026-04-16 03:52:17'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'a93ecd33-3947-11f1-b3e5-74d4dd1d9f14', '2026-04-16 03:52:17', '2026-04-16 03:52:17'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'a93ecd6a-3947-11f1-b3e5-74d4dd1d9f14', '2026-04-16 03:52:17', '2026-04-16 03:52:17'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'a93ecda9-3947-11f1-b3e5-74d4dd1d9f14', '2026-04-16 03:52:17', '2026-04-16 03:52:17'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'a93ece04-3947-11f1-b3e5-74d4dd1d9f14', '2026-04-16 03:52:17', '2026-04-16 03:52:17'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'a93ece44-3947-11f1-b3e5-74d4dd1d9f14', '2026-04-16 03:52:17', '2026-04-16 03:52:17'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'a93ece7f-3947-11f1-b3e5-74d4dd1d9f14', '2026-04-16 03:52:17', '2026-04-16 03:52:17'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'a93eceb4-3947-11f1-b3e5-74d4dd1d9f14', '2026-04-16 03:52:17', '2026-04-16 03:52:17'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'a93ecf07-3947-11f1-b3e5-74d4dd1d9f14', '2026-04-16 03:52:17', '2026-04-16 03:52:17'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'a93ecf40-3947-11f1-b3e5-74d4dd1d9f14', '2026-04-16 03:52:17', '2026-04-16 03:52:17'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc04b357-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc04b3ea-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc04b423-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc04b46f-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc04b4a6-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc04b4d4-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc04b592-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc04b5d3-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc04b63e-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc04b688-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc04b6b7-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc04b6e5-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc04b713-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc04b750-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc04b782-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc04b7b2-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc04b819-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc04b848-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc04b88f-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc04b8c6-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc04b916-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc04b945-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc04b975-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc04b9b9-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc04b9fb-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc04ba2b-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc04ba5d-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc04baa5-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc04bad3-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc04bb13-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc04bb63-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc04bb96-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc04bbd9-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc04bc0a-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc04bc5b-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc04bc90-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc04bcc0-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc04bd04-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc04bd33-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc04bd60-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc04bda8-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc04be04-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc04be3d-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc04be71-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc04bec3-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc04bef7-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc04bf31-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc04bf72-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc04bfbb-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc04bff3-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc04c02b-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc04c081-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc04c0d0-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc04c105-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc04c14c-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc04c181-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc04c1c4-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc04c1f3-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc04c5ca-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc04c60c-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc04c63c-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc04c69e-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc04c6cc-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc04c707-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc04c76c-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc04c839-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc04c867-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc04c897-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc04c8c5-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc04c8ee-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc04c91e-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc04c94b-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc04c98a-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc04c9b5-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc04c9dd-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc04ca1f-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc04ca50-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc04ca79-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc04caa3-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc04cad0-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc04cb0a-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc04cb39-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc04cb65-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc04cb90-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc04cbbd-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc04cbe4-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc04cc1b-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc04cc4a-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc04cc84-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc04ccb1-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc04ccdd-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc04cd09-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc04cd32-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc04cd5c-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc04cd87-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc04cdb2-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc04cdea-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc04ce27-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc04ce52-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc04ce7d-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc04cea4-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc04ced0-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc04cef9-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc04cf21-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc04cf56-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc04cf80-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc04cfae-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc04cfda-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc04d003-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc04d03f-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc04d06f-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc04d097-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc04d0d0-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc04d0fe-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc04d12a-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc04d153-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc04d17c-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc04d1a6-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc04d1d3-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc04d1fa-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc30305a-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc303134-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc303179-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc3031b6-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc30320d-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc303247-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc303284-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc3032bb-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc30330d-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc303346-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc30337d-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc3033b2-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc303411-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc303449-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1312c-31d3-11f1-8661-74d4dd1d9f14', 'bc303481-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1c155-31d3-11f1-8661-74d4dd1d9f14', '9166fb7e-38da-11f1-9794-74d4dd1d9f14', '2026-04-15 14:51:21', '2026-04-15 14:51:21'),
('bcb1c155-31d3-11f1-8661-74d4dd1d9f14', '9166fc15-38da-11f1-9794-74d4dd1d9f14', '2026-04-15 14:51:21', '2026-04-15 14:51:21'),
('bcb1c155-31d3-11f1-8661-74d4dd1d9f14', 'bc04b357-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1c155-31d3-11f1-8661-74d4dd1d9f14', 'bc04b3ea-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1c155-31d3-11f1-8661-74d4dd1d9f14', 'bc04b63e-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1c155-31d3-11f1-8661-74d4dd1d9f14', 'bc04b688-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1c155-31d3-11f1-8661-74d4dd1d9f14', 'bc04b819-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1c155-31d3-11f1-8661-74d4dd1d9f14', 'bc04b848-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1c155-31d3-11f1-8661-74d4dd1d9f14', 'bc04b9fb-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1c155-31d3-11f1-8661-74d4dd1d9f14', 'bc04ba2b-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1c155-31d3-11f1-8661-74d4dd1d9f14', 'bc04bbd9-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1c155-31d3-11f1-8661-74d4dd1d9f14', 'bc04bc0a-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1c155-31d3-11f1-8661-74d4dd1d9f14', 'bc04bda8-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1c155-31d3-11f1-8661-74d4dd1d9f14', 'bc04be04-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1c155-31d3-11f1-8661-74d4dd1d9f14', 'bc04bfbb-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1c155-31d3-11f1-8661-74d4dd1d9f14', 'bc04bff3-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1c155-31d3-11f1-8661-74d4dd1d9f14', 'bc04c1c4-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1c155-31d3-11f1-8661-74d4dd1d9f14', 'bc04c1f3-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1c155-31d3-11f1-8661-74d4dd1d9f14', 'bc04c76c-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1c155-31d3-11f1-8661-74d4dd1d9f14', 'bc04c839-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1c155-31d3-11f1-8661-74d4dd1d9f14', 'bc04c98a-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1c155-31d3-11f1-8661-74d4dd1d9f14', 'bc04c9b5-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1c155-31d3-11f1-8661-74d4dd1d9f14', 'bc04cb0a-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1c155-31d3-11f1-8661-74d4dd1d9f14', 'bc04cb39-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1c155-31d3-11f1-8661-74d4dd1d9f14', 'bc04cc84-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1c155-31d3-11f1-8661-74d4dd1d9f14', 'bc04ccb1-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1c155-31d3-11f1-8661-74d4dd1d9f14', 'bc04cdea-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1c155-31d3-11f1-8661-74d4dd1d9f14', 'bc04ce27-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1c155-31d3-11f1-8661-74d4dd1d9f14', 'bc04cf56-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1c155-31d3-11f1-8661-74d4dd1d9f14', 'bc04cf80-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1c155-31d3-11f1-8661-74d4dd1d9f14', 'bc04d0d0-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
('bcb1c155-31d3-11f1-8661-74d4dd1d9f14', 'bc04d0fe-31d3-11f1-8661-74d4dd1d9f14', '2026-04-06 16:14:50', '2026-04-06 16:14:50');

-- --------------------------------------------------------

--
-- Table structure for table `rbac_system_role_templates`
--

CREATE TABLE `rbac_system_role_templates` (
  `name` varchar(120) NOT NULL,
  `is_wildcard` tinyint(1) NOT NULL DEFAULT 0,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `rbac_system_role_templates`
--

INSERT INTO `rbac_system_role_templates` (`name`, `is_wildcard`, `sort_order`, `created_at`) VALUES
('Editor', 0, 30, '2026-04-06 16:14:49'),
('Manager', 0, 20, '2026-04-06 16:14:49'),
('Owner', 1, 10, '2026-04-06 16:14:49'),
('Viewer', 0, 40, '2026-04-06 16:14:49');

-- --------------------------------------------------------

--
-- Table structure for table `rbac_system_role_template_permissions`
--

CREATE TABLE `rbac_system_role_template_permissions` (
  `template_name` varchar(120) NOT NULL,
  `permission_key` varchar(191) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `rbac_system_role_template_permissions`
--

INSERT INTO `rbac_system_role_template_permissions` (`template_name`, `permission_key`, `created_at`) VALUES
('Editor', 'accounting.nav', '2026-04-06 16:14:49'),
('Editor', 'accounting.view', '2026-04-06 16:14:49'),
('Editor', 'crm.create', '2026-04-06 16:14:49'),
('Editor', 'crm.manage', '2026-04-16 03:52:17'),
('Editor', 'crm.nav', '2026-04-06 16:14:49'),
('Editor', 'crm.search', '2026-04-06 16:14:49'),
('Editor', 'crm.update', '2026-04-06 16:14:49'),
('Editor', 'crm.view', '2026-04-06 16:14:49'),
('Editor', 'customers.create', '2026-04-06 16:14:49'),
('Editor', 'customers.manage', '2026-04-16 03:52:17'),
('Editor', 'customers.nav', '2026-04-06 16:14:49'),
('Editor', 'customers.search', '2026-04-06 16:14:49'),
('Editor', 'customers.update', '2026-04-06 16:14:49'),
('Editor', 'customers.view', '2026-04-06 16:14:49'),
('Editor', 'hr.nav', '2026-04-06 16:14:49'),
('Editor', 'hr.view', '2026-04-06 16:14:49'),
('Editor', 'inventory.create', '2026-04-06 16:14:49'),
('Editor', 'inventory.manage', '2026-04-16 03:52:17'),
('Editor', 'inventory.nav', '2026-04-06 16:14:49'),
('Editor', 'inventory.search', '2026-04-06 16:14:49'),
('Editor', 'inventory.update', '2026-04-06 16:14:49'),
('Editor', 'inventory.view', '2026-04-06 16:14:49'),
('Editor', 'orders.create', '2026-04-06 16:14:49'),
('Editor', 'orders.manage', '2026-04-16 03:52:17'),
('Editor', 'orders.nav', '2026-04-06 16:14:49'),
('Editor', 'orders.search', '2026-04-06 16:14:49'),
('Editor', 'orders.update', '2026-04-06 16:14:49'),
('Editor', 'orders.view', '2026-04-06 16:14:49'),
('Editor', 'procurement.nav', '2026-04-06 16:14:49'),
('Editor', 'procurement.view', '2026-04-06 16:14:49'),
('Editor', 'products.create', '2026-04-06 16:14:49'),
('Editor', 'products.manage', '2026-04-16 03:52:17'),
('Editor', 'products.nav', '2026-04-06 16:14:49'),
('Editor', 'products.search', '2026-04-06 16:14:49'),
('Editor', 'products.update', '2026-04-06 16:14:49'),
('Editor', 'products.view', '2026-04-06 16:14:49'),
('Editor', 'reports.nav', '2026-04-06 16:14:49'),
('Editor', 'reports.view', '2026-04-06 16:14:49'),
('Editor', 'reviews.manage', '2026-04-16 03:52:17'),
('Editor', 'reviews.nav', '2026-04-15 14:51:21'),
('Editor', 'reviews.search', '2026-04-15 14:51:21'),
('Editor', 'reviews.update', '2026-04-15 14:51:21'),
('Editor', 'reviews.view', '2026-04-15 14:51:21'),
('Editor', 'services.create', '2026-04-06 16:14:49'),
('Editor', 'services.manage', '2026-04-16 03:52:17'),
('Editor', 'services.nav', '2026-04-06 16:14:49'),
('Editor', 'services.search', '2026-04-06 16:14:49'),
('Editor', 'services.update', '2026-04-06 16:14:49'),
('Editor', 'services.view', '2026-04-06 16:14:49'),
('Editor', 'settings.nav', '2026-04-06 16:14:49'),
('Editor', 'settings.view', '2026-04-06 16:14:49'),
('Manager', 'crm.create', '2026-04-06 16:14:49'),
('Manager', 'crm.export', '2026-04-06 16:14:49'),
('Manager', 'crm.manage', '2026-04-16 03:52:17'),
('Manager', 'crm.nav', '2026-04-06 16:14:49'),
('Manager', 'crm.print', '2026-04-06 16:14:49'),
('Manager', 'crm.search', '2026-04-06 16:14:49'),
('Manager', 'crm.update', '2026-04-06 16:14:49'),
('Manager', 'crm.view', '2026-04-06 16:14:49'),
('Manager', 'customers.create', '2026-04-06 16:14:49'),
('Manager', 'customers.export', '2026-04-06 16:14:49'),
('Manager', 'customers.manage', '2026-04-16 03:52:17'),
('Manager', 'customers.nav', '2026-04-06 16:14:49'),
('Manager', 'customers.print', '2026-04-06 16:14:49'),
('Manager', 'customers.search', '2026-04-06 16:14:49'),
('Manager', 'customers.update', '2026-04-06 16:14:49'),
('Manager', 'customers.view', '2026-04-06 16:14:49'),
('Manager', 'dashboard.create', '2026-04-06 16:14:49'),
('Manager', 'dashboard.export', '2026-04-06 16:14:49'),
('Manager', 'dashboard.manage', '2026-04-16 03:52:17'),
('Manager', 'dashboard.nav', '2026-04-06 16:14:49'),
('Manager', 'dashboard.print', '2026-04-06 16:14:49'),
('Manager', 'dashboard.search', '2026-04-06 16:14:49'),
('Manager', 'dashboard.update', '2026-04-06 16:14:49'),
('Manager', 'dashboard.view', '2026-04-06 16:14:49'),
('Manager', 'hr.approve', '2026-04-06 16:14:49'),
('Manager', 'hr.view', '2026-04-16 03:52:17'),
('Manager', 'inventory.approve', '2026-04-06 16:14:49'),
('Manager', 'inventory.create', '2026-04-06 16:14:49'),
('Manager', 'inventory.export', '2026-04-06 16:14:49'),
('Manager', 'inventory.manage', '2026-04-16 03:52:17'),
('Manager', 'inventory.nav', '2026-04-06 16:14:49'),
('Manager', 'inventory.print', '2026-04-06 16:14:49'),
('Manager', 'inventory.search', '2026-04-06 16:14:49'),
('Manager', 'inventory.update', '2026-04-06 16:14:49'),
('Manager', 'inventory.view', '2026-04-06 16:14:49'),
('Manager', 'orders.approve', '2026-04-06 16:14:49'),
('Manager', 'orders.create', '2026-04-06 16:14:49'),
('Manager', 'orders.export', '2026-04-06 16:14:49'),
('Manager', 'orders.manage', '2026-04-16 03:52:17'),
('Manager', 'orders.nav', '2026-04-06 16:14:49'),
('Manager', 'orders.print', '2026-04-06 16:14:49'),
('Manager', 'orders.search', '2026-04-06 16:14:49'),
('Manager', 'orders.update', '2026-04-06 16:14:49'),
('Manager', 'orders.view', '2026-04-06 16:14:49'),
('Manager', 'procurement.approve', '2026-04-06 16:14:49'),
('Manager', 'procurement.create', '2026-04-06 16:14:49'),
('Manager', 'procurement.export', '2026-04-06 16:14:49'),
('Manager', 'procurement.manage', '2026-04-16 03:52:17'),
('Manager', 'procurement.nav', '2026-04-06 16:14:49'),
('Manager', 'procurement.print', '2026-04-06 16:14:49'),
('Manager', 'procurement.search', '2026-04-06 16:14:49'),
('Manager', 'procurement.update', '2026-04-06 16:14:49'),
('Manager', 'procurement.view', '2026-04-06 16:14:49'),
('Manager', 'products.create', '2026-04-06 16:14:49'),
('Manager', 'products.export', '2026-04-06 16:14:49'),
('Manager', 'products.manage', '2026-04-16 03:52:17'),
('Manager', 'products.nav', '2026-04-06 16:14:49'),
('Manager', 'products.print', '2026-04-06 16:14:49'),
('Manager', 'products.search', '2026-04-06 16:14:49'),
('Manager', 'products.update', '2026-04-06 16:14:49'),
('Manager', 'products.view', '2026-04-06 16:14:49'),
('Manager', 'reports.create', '2026-04-06 16:14:49'),
('Manager', 'reports.export', '2026-04-06 16:14:49'),
('Manager', 'reports.manage', '2026-04-16 03:52:17'),
('Manager', 'reports.nav', '2026-04-06 16:14:49'),
('Manager', 'reports.print', '2026-04-06 16:14:49'),
('Manager', 'reports.search', '2026-04-06 16:14:49'),
('Manager', 'reports.update', '2026-04-06 16:14:49'),
('Manager', 'reports.view', '2026-04-06 16:14:49'),
('Manager', 'reviews.approve', '2026-04-15 14:51:21'),
('Manager', 'reviews.manage', '2026-04-16 03:52:17'),
('Manager', 'reviews.nav', '2026-04-15 14:51:21'),
('Manager', 'reviews.search', '2026-04-15 14:51:21'),
('Manager', 'reviews.update', '2026-04-15 14:51:21'),
('Manager', 'reviews.view', '2026-04-15 14:51:21'),
('Manager', 'services.create', '2026-04-06 16:14:49'),
('Manager', 'services.export', '2026-04-06 16:14:49'),
('Manager', 'services.manage', '2026-04-16 03:52:17'),
('Manager', 'services.nav', '2026-04-06 16:14:49'),
('Manager', 'services.print', '2026-04-06 16:14:49'),
('Manager', 'services.search', '2026-04-06 16:14:49'),
('Manager', 'services.update', '2026-04-06 16:14:49'),
('Manager', 'services.view', '2026-04-06 16:14:49'),
('Viewer', 'accounting.nav', '2026-04-06 16:14:49'),
('Viewer', 'accounting.view', '2026-04-06 16:14:49'),
('Viewer', 'crm.nav', '2026-04-06 16:14:49'),
('Viewer', 'crm.view', '2026-04-06 16:14:49'),
('Viewer', 'customers.nav', '2026-04-06 16:14:49'),
('Viewer', 'customers.view', '2026-04-06 16:14:49'),
('Viewer', 'dashboard.nav', '2026-04-06 16:14:49'),
('Viewer', 'dashboard.view', '2026-04-06 16:14:49'),
('Viewer', 'hr.nav', '2026-04-06 16:14:49'),
('Viewer', 'hr.view', '2026-04-06 16:14:49'),
('Viewer', 'inventory.nav', '2026-04-06 16:14:49'),
('Viewer', 'inventory.view', '2026-04-06 16:14:49'),
('Viewer', 'orders.nav', '2026-04-06 16:14:49'),
('Viewer', 'orders.view', '2026-04-06 16:14:49'),
('Viewer', 'procurement.nav', '2026-04-06 16:14:49'),
('Viewer', 'procurement.view', '2026-04-06 16:14:49'),
('Viewer', 'products.nav', '2026-04-06 16:14:49'),
('Viewer', 'products.view', '2026-04-06 16:14:49'),
('Viewer', 'reports.nav', '2026-04-06 16:14:49'),
('Viewer', 'reports.view', '2026-04-06 16:14:49'),
('Viewer', 'reviews.nav', '2026-04-15 14:51:21'),
('Viewer', 'reviews.view', '2026-04-15 14:51:21'),
('Viewer', 'services.nav', '2026-04-06 16:14:49'),
('Viewer', 'services.view', '2026-04-06 16:14:49'),
('Viewer', 'service_history.nav', '2026-04-06 16:14:49'),
('Viewer', 'service_history.view', '2026-04-06 16:14:49'),
('Viewer', 'settings.nav', '2026-04-06 16:14:49'),
('Viewer', 'settings.view', '2026-04-06 16:14:49'),
('Viewer', 'shops.nav', '2026-04-06 16:14:49'),
('Viewer', 'shops.view', '2026-04-06 16:14:49'),
('Viewer', 'suppliers.nav', '2026-04-06 16:14:49'),
('Viewer', 'suppliers.view', '2026-04-06 16:14:49');

-- --------------------------------------------------------

--
-- Table structure for table `rbac_user_permission_overrides`
--

CREATE TABLE `rbac_user_permission_overrides` (
  `id` char(36) NOT NULL,
  `tenant_id` int(11) NOT NULL,
  `staff_id` int(11) NOT NULL,
  `permission_id` char(36) NOT NULL,
  `effect` enum('allow','deny') NOT NULL,
  `assigned_by` int(11) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `rbac_user_roles`
--

CREATE TABLE `rbac_user_roles` (
  `id` char(36) NOT NULL,
  `tenant_id` int(11) NOT NULL,
  `staff_id` int(11) NOT NULL,
  `role_id` char(36) NOT NULL,
  `assignment_source` varchar(20) NOT NULL DEFAULT 'manual',
  `job_title_id` int(11) DEFAULT NULL,
  `assigned_by` int(11) DEFAULT NULL,
  `assigned_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `notes` text DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `rbac_user_roles`
--

INSERT INTO `rbac_user_roles` (`id`, `tenant_id`, `staff_id`, `role_id`, `assignment_source`, `job_title_id`, `assigned_by`, `assigned_at`, `notes`, `updated_at`) VALUES
('24528c49-3404-11f1-9349-74d4dd1d9f14', 1, 3, 'bcb0a628-31d3-11f1-8661-74d4dd1d9f14', 'manual', NULL, NULL, '2026-04-09 11:06:21', NULL, '2026-04-09 11:06:21'),
('72f05bae-3959-11f1-b3e5-74d4dd1d9f14', 1, 19, '75973bac-33f7-11f1-9349-74d4dd1d9f14', 'manual', NULL, 31, '2026-04-16 05:59:36', '', '2026-04-16 05:59:36'),
('83a2ceec-33f7-11f1-9349-74d4dd1d9f14', 1, 1, '75973bac-33f7-11f1-9349-74d4dd1d9f14', 'manual', NULL, NULL, '2026-04-09 09:35:58', 'dsa', '2026-04-09 09:35:58');

-- --------------------------------------------------------

--
-- Table structure for table `reviews`
--

CREATE TABLE `reviews` (
  `id` int(11) NOT NULL,
  `customer_id` int(11) NOT NULL,
  `shop_id` int(11) DEFAULT NULL,
  `service_id` int(11) DEFAULT NULL,
  `order_id` int(11) DEFAULT NULL,
  `order_item_id` int(11) DEFAULT NULL,
  `booking_id` int(11) DEFAULT NULL,
  `review_scope` enum('shop','service','product') NOT NULL DEFAULT 'product',
  `supply_id` int(11) DEFAULT NULL,
  `rating` tinyint(3) UNSIGNED NOT NULL DEFAULT 5,
  `review_text` text DEFAULT NULL,
  `sentiment_label` enum('positive','neutral','negative') DEFAULT NULL,
  `report_count` int(11) NOT NULL DEFAULT 0,
  `deleted_at` datetime DEFAULT NULL,
  `deleted_by` int(11) DEFAULT NULL,
  `moderation_note` text DEFAULT NULL,
  `status` enum('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `review_reports`
--

CREATE TABLE `review_reports` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `review_id` int(11) NOT NULL,
  `reporter_type` enum('customer','staff') NOT NULL DEFAULT 'customer',
  `reporter_id` int(11) NOT NULL,
  `reason` enum('inappropriate','abusive','fake','irrelevant','spam','other') NOT NULL,
  `details` text DEFAULT NULL,
  `status` enum('open','under_review','valid','invalid','dismissed') NOT NULL DEFAULT 'open',
  `resolved_by` int(11) DEFAULT NULL,
  `resolved_at` datetime DEFAULT NULL,
  `resolution_note` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `schema_migrations`
--

CREATE TABLE `schema_migrations` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `type` enum('versioned','repeatable') NOT NULL,
  `checksum` char(64) NOT NULL,
  `batch` int(10) UNSIGNED NOT NULL DEFAULT 1,
  `rollback_file` varchar(255) DEFAULT NULL,
  `applied_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `schema_migrations`
--

INSERT INTO `schema_migrations` (`id`, `name`, `type`, `checksum`, `batch`, `rollback_file`, `applied_at`) VALUES
(1, '20260315000000_initial_schema.sql', 'versioned', 'e18b1326acee6d2b7afd45f36f87a13ab7752a8d59c7fb60ec8611002a81708a', 1, NULL, '2026-04-06 16:14:48'),
(2, '20260315120000_create_dev_sync_heartbeat.sql', 'versioned', '3aac37c37a2a6f4fdc57e4b67b030e7cd315d895e67a178e54472078030658ad', 1, NULL, '2026-04-06 16:14:48'),
(3, '20260315133000_add_multi_tenant_rbac.sql', 'versioned', 'ab68517bb47b06fb9359b59f43f951fd2ccf367cf46ee81594f902498ee545fb', 1, NULL, '2026-04-06 16:14:49'),
(4, '20260315134500_add_multi_tenant_rbac_followup.sql', 'versioned', 'ff1638dc9a6012ffbcdac4a9be32ea67d5df3a1cc26e87a4b647638c3df59ae5', 1, NULL, '2026-04-06 16:14:49'),
(5, '20260315200000_add_customer_auth_columns.sql', 'versioned', '6270d950b421dcdfae6a614431d2fa02e590a961b49a1200475d9c6c858c81e8', 1, NULL, '2026-04-06 16:14:49'),
(6, '20260315210000_create_shopping_cart.sql', 'versioned', '00b2a138c0546ad27c07caefe8f82548ab67195dcb98aab8c585d4eb59f6a7d0', 1, NULL, '2026-04-06 16:14:49'),
(7, '20260317113000_add_rbac_approve_permissions.sql', 'versioned', '3969dc47e86799cf6869be7a668d84ca4b0a89a216660c02cf7f25ac618aaee8', 1, NULL, '2026-04-06 16:14:49'),
(8, '20260320000000_create_bookings_and_notifications.sql', 'versioned', 'e65a620e96621f9ceb0e04bbb42f2cf1402a34da1423196dcdd3aaa43accc0e1', 1, NULL, '2026-04-06 16:14:49'),
(9, '20260324090000_add_order_booking_lifecycle_and_customer_notifications.sql', 'versioned', '103c7755408750b2f776f26314c1ef4e4854856c9b938165e068a63bcd3f4c03', 1, NULL, '2026-04-06 16:14:49'),
(10, '20260324103000_add_operations_integration_tables.sql', 'versioned', '18fccdca75843a7df27ff00188055352ceabcb16b62a2681b25f2d930fcb180d', 1, NULL, '2026-04-06 16:14:49'),
(11, '20260324150000_end_to_end_system_integration.sql', 'versioned', '9eb2c08ef9714ede7882db51df1650e5ad8f08d443e08f6af61b679a530f1490', 1, NULL, '2026-04-06 16:14:49'),
(12, '20260324170000_seed_booking_service_catalog.sql', 'versioned', '5d7cb1160199461b259cdf7ab2212d410fdd2f23b7ab13be6350543d1cfe9334', 1, NULL, '2026-04-06 16:14:49'),
(13, '20260324173000_add_service_categories.sql', 'versioned', '74aaca639538ba15f8c0e33d483912dcba90e10b0edafdcf04b6e622542a965a', 1, NULL, '2026-04-06 16:14:49'),
(14, '20260406230000_shop_services_home_service_job_titles.sql', 'versioned', '63fad95d699daf0cadd2757529b1949886954047a98974b8bdc62c9e98a3a342', 1, NULL, '2026-04-06 16:14:49'),
(15, 'R__legacy_customer_schema_support.sql', 'repeatable', '54b2f43bc00dd886e5f1b31b0d4b8ba2cb95a28edf9fc989e7a7da514e20fbe0', 1, NULL, '2026-04-06 16:14:49'),
(16, '20260412000000_add_job_title_role_bundles_and_staff_role_sources.sql', 'versioned', '7dea3ccb50d2695c929e0ed550a6054e5359fac90c5f6140a655f756aa5e17f9', 2, NULL, '2026-04-12 19:46:49'),
(17, '20260413000000_add_staff_permission_overrides.sql', 'versioned', '8833e445fce05536488ee594af403a08a75b577c0ff80a9a7d3d564de1eba10d', 2, NULL, '2026-04-12 19:46:50'),
(18, '20260415000100_add_product_review_reporting.sql', 'versioned', '63f185dbdb6b05013ef7663288d37a82bd3ad535ff575e6f0f372eae247b9cb4', 3, NULL, '2026-04-15 14:51:21'),
(19, '20260415000200_add_reviews_module_permissions.sql', 'versioned', '00a9d31dab941f9e93861c5de4e07f4b9fe8bc618868c8340194630de7e9db21', 3, NULL, '2026-04-15 14:51:21'),
(20, '20260416000100_add_canonical_rbac_permission_actions.sql', 'versioned', 'f22ee3dae4caf67e467b8f343247b7669f5ed9974e117aea3f8612e00ef2ad6a', 4, NULL, '2026-04-16 03:52:17');

-- --------------------------------------------------------

--
-- Table structure for table `service_history`
--

CREATE TABLE `service_history` (
  `id` int(11) NOT NULL,
  `booking_id` int(11) DEFAULT NULL,
  `service_id` int(11) NOT NULL,
  `shop_id` int(11) DEFAULT NULL,
  `customer_id` int(11) DEFAULT NULL,
  `service_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `description` text DEFAULT NULL,
  `technician` varchar(100) DEFAULT NULL,
  `customer_name` varchar(100) DEFAULT NULL,
  `vehicle_info` varchar(100) DEFAULT NULL,
  `status` varchar(20) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `cost` decimal(10,2) DEFAULT 0.00,
  `completed_at` timestamp NULL DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `service_history`
--

INSERT INTO `service_history` (`id`, `booking_id`, `service_id`, `shop_id`, `customer_id`, `service_date`, `description`, `technician`, `customer_name`, `vehicle_info`, `status`, `notes`, `cost`, `completed_at`, `created_by`) VALUES
(1, NULL, 2, 2, 3, '2026-02-05 16:00:00', 'Preventive Maintenance', 'Mario', NULL, 'Honda Civic', NULL, NULL, 1307.00, NULL, NULL),
(2, NULL, 3, 3, 2, '2026-03-05 16:00:00', 'Preventive Maintenance', 'Toad', NULL, 'Honda Civic', NULL, NULL, 2741.00, NULL, NULL),
(3, NULL, 2, 3, 2, '2026-03-31 16:00:00', 'Preventive Maintenance', 'Toad', NULL, 'Honda Civic', NULL, NULL, 1646.00, NULL, NULL),
(4, NULL, 3, 1, 2, '2026-04-05 16:00:00', 'Preventive Maintenance', 'Luigi', NULL, 'Honda Civic', NULL, NULL, 1420.00, NULL, NULL),
(5, NULL, 1, 1, 1, '2026-04-05 16:00:00', 'Urgent Brake Check', 'Mario', NULL, 'Toyota Fortuner', NULL, NULL, 1200.00, NULL, NULL),
(6, NULL, 2, 2, 2, '2026-04-05 16:00:00', 'Change Oil - Priority', 'Luigi', NULL, 'Mitsubishi Montero', NULL, NULL, 3500.00, NULL, NULL),
(7, 6, 1, 1, 1, '2026-04-18 16:00:00', 'Auto-generated from booking #6', 'User #1', NULL, NULL, NULL, 'CRUD test booking', 500.00, NULL, NULL),
(8, 7, 1, 1, 1, '2026-04-23 16:00:00', 'Auto-generated from booking #7', 'User #1', NULL, NULL, NULL, 'SQL lifecycle test', 500.00, NULL, NULL),
(9, 8, 1, 1, 1, '2026-04-23 16:00:00', 'Auto-generated from booking #8', 'User #1', NULL, NULL, NULL, 'SQL lifecycle test', 500.00, NULL, NULL),
(10, 9, 1, 1, 1, '2026-04-18 16:00:00', 'Auto-generated from booking #9', 'User #1', NULL, NULL, NULL, 'CRUD test booking', 500.00, NULL, NULL),
(11, 10, 1, 1, 1, '2026-04-23 16:00:00', 'Auto-generated from booking #10', 'Unassigned', NULL, NULL, NULL, 'SQL lifecycle test', 500.00, NULL, NULL),
(12, 11, 1, 1, 1, '2026-04-23 16:00:00', 'Auto-generated from booking #11', 'User #2', NULL, NULL, NULL, 'SQL lifecycle test', 500.00, NULL, NULL),
(13, 12, 1, 1, 1, '2026-04-18 16:00:00', 'Auto-generated from booking #12', 'Unassigned', NULL, NULL, NULL, 'CRUD test booking', 500.00, NULL, NULL),
(14, 13, 1, 1, 1, '2026-04-18 16:00:00', 'Auto-generated from booking #13', 'User #2', NULL, NULL, NULL, 'CRUD test booking', 500.00, NULL, NULL),
(15, 14, 1, 1, 1, '2026-04-23 16:00:00', 'Auto-generated from booking #14', 'User #2', NULL, NULL, NULL, 'SQL lifecycle test', 500.00, NULL, NULL),
(16, 15, 1, 1, 1, '2026-04-18 16:00:00', 'Auto-generated from booking #15', 'User #2', NULL, NULL, NULL, 'CRUD test booking', 500.00, NULL, NULL),
(17, 16, 1, 1, 1, '2026-04-23 16:00:00', 'Auto-generated from booking #16', 'User #2', NULL, NULL, NULL, 'SQL lifecycle test', 500.00, NULL, NULL),
(18, 17, 1, 1, 1, '2026-04-18 16:00:00', 'Auto-generated from booking #17', 'User #2', NULL, NULL, NULL, 'CRUD test booking', 500.00, NULL, NULL),
(19, 23, 1, 1, 1, '2026-04-22 16:00:00', 'Auto-generated from booking #23', 'User #21', NULL, NULL, NULL, 'CRUD test booking', 500.00, NULL, NULL),
(20, 24, 1, 1, 1, '2026-04-27 16:00:00', 'Auto-generated from booking #24', 'User #21', NULL, NULL, NULL, 'SQL lifecycle test', 500.00, NULL, NULL),
(21, 26, 1, 1, 1, '2026-04-22 16:00:00', 'Auto-generated from booking #26', 'User #21', NULL, NULL, NULL, 'CRUD test booking', 500.00, NULL, NULL),
(22, 27, 1, 1, 1, '2026-04-27 16:00:00', 'Auto-generated from booking #27', 'User #21', NULL, NULL, NULL, 'SQL lifecycle test', 500.00, NULL, NULL),
(23, 29, 1, 1, 1, '2026-04-22 16:00:00', 'Auto-generated from booking #29', 'User #21', NULL, NULL, NULL, 'CRUD test booking', 500.00, NULL, NULL),
(24, 30, 1, 1, 1, '2026-04-27 16:00:00', 'Auto-generated from booking #30', 'User #21', NULL, NULL, NULL, 'SQL lifecycle test', 500.00, NULL, NULL),
(25, 33, 1, 1, 1, '2026-04-22 16:00:00', 'Auto-generated from booking #33', 'User #21', NULL, NULL, NULL, 'CRUD test booking', 500.00, NULL, NULL),
(26, 34, 1, 1, 1, '2026-04-27 16:00:00', 'Auto-generated from booking #34', 'User #21', NULL, NULL, NULL, 'SQL lifecycle test', 500.00, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `service_supply_usage`
--

CREATE TABLE `service_supply_usage` (
  `id` int(11) NOT NULL,
  `service_history_id` int(11) NOT NULL,
  `booking_id` int(11) DEFAULT NULL,
  `supply_id` int(11) NOT NULL,
  `quantity_used` int(11) NOT NULL DEFAULT 1,
  `unit_cost` decimal(10,2) NOT NULL DEFAULT 0.00,
  `total_cost` decimal(10,2) GENERATED ALWAYS AS (`quantity_used` * `unit_cost`) STORED,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `shopping_cart`
--

CREATE TABLE `shopping_cart` (
  `id` int(11) NOT NULL,
  `customer_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `quantity` int(11) DEFAULT 1,
  `unit_price` decimal(10,2) DEFAULT NULL,
  `added_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `shops`
--

CREATE TABLE `shops` (
  `id` int(11) NOT NULL,
  `shop_name` varchar(255) NOT NULL,
  `location` varchar(255) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `city` varchar(100) NOT NULL,
  `province` varchar(100) NOT NULL DEFAULT 'Cavite',
  `postal_code` varchar(10) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `latitude` decimal(10,8) DEFAULT NULL,
  `longitude` decimal(11,8) DEFAULT NULL,
  `operating_hours` varchar(100) DEFAULT NULL,
  `status` varchar(20) DEFAULT 'active',
  `avg_rating` decimal(3,2) DEFAULT 0.00,
  `total_reviews` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `avg_service_price` decimal(10,2) DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `shops`
--

INSERT INTO `shops` (`id`, `shop_name`, `location`, `address`, `city`, `province`, `postal_code`, `phone`, `email`, `latitude`, `longitude`, `operating_hours`, `status`, `avg_rating`, `total_reviews`, `created_at`, `updated_at`, `avg_service_price`) VALUES
(1, 'Cavite Auto Center', 'Imus', '123 Aguinaldo Hwy, Imus', 'Imus', 'Cavite', NULL, '09171234567', 'juan@cac.com', NULL, NULL, NULL, 'active', 0.00, 0, '2026-04-06 16:14:50', '2026-04-06 16:14:50', 0.00),
(2, 'Dasma Car Care', 'Dasmarinas', '45 Governor Dr, Dasmarinas', 'Dasmarinas', 'Cavite', NULL, '09181234567', 'pedro@dcc.com', NULL, NULL, NULL, 'active', 0.00, 0, '2026-04-06 16:14:50', '2026-04-06 16:14:50', 0.00),
(3, 'Bacoor Tire & Supply', 'Bacoor', '88 Molino Blvd, Bacoor', 'Bacoor', 'Cavite', NULL, '09191234567', 'maria@bts.com', NULL, NULL, NULL, 'active', 0.00, 0, '2026-04-06 16:14:50', '2026-04-06 16:14:50', 0.00);

-- --------------------------------------------------------

--
-- Table structure for table `shop_services`
--

CREATE TABLE `shop_services` (
  `id` int(11) NOT NULL,
  `shop_id` int(11) NOT NULL,
  `service_id` int(11) NOT NULL,
  `custom_price` decimal(10,2) DEFAULT NULL COMMENT 'Shop-specific price override, NULL = use default from auto_services',
  `is_available` tinyint(1) NOT NULL DEFAULT 1,
  `supports_home_service` tinyint(1) NOT NULL DEFAULT 0 COMMENT 'Whether this shop offers this service as home service',
  `home_service_fee` decimal(10,2) DEFAULT 0.00 COMMENT 'Additional fee for home service',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `shop_services`
--

INSERT INTO `shop_services` (`id`, `shop_id`, `service_id`, `custom_price`, `is_available`, `supports_home_service`, `home_service_fee`, `created_at`, `updated_at`) VALUES
(1, 1, 7, 350.00, 1, 0, 0.00, '2026-04-09 11:06:21', '2026-04-09 11:06:21'),
(2, 1, 4, 400.00, 1, 1, 60.00, '2026-04-09 11:06:21', '2026-04-09 11:06:21'),
(3, 1, 1, 500.00, 1, 1, 75.00, '2026-04-09 11:06:21', '2026-04-09 11:06:21'),
(4, 1, 10, 600.00, 1, 1, 90.00, '2026-04-09 11:06:21', '2026-04-09 11:06:21'),
(5, 1, 2, 800.00, 1, 1, 120.00, '2026-04-09 11:06:21', '2026-04-09 11:06:21'),
(6, 1, 6, 1200.00, 1, 1, 180.00, '2026-04-09 11:06:21', '2026-04-09 11:06:21'),
(7, 1, 3, 1500.00, 1, 1, 225.00, '2026-04-09 11:06:21', '2026-04-09 11:06:21'),
(8, 1, 5, 1800.00, 1, 1, 270.00, '2026-04-09 11:06:21', '2026-04-09 11:06:21'),
(9, 1, 9, 2200.00, 1, 0, 0.00, '2026-04-09 11:06:21', '2026-04-09 11:06:21'),
(10, 1, 8, 2500.00, 1, 0, 0.00, '2026-04-09 11:06:21', '2026-04-09 11:06:21'),
(11, 2, 7, 350.00, 1, 0, 0.00, '2026-04-09 11:06:21', '2026-04-09 11:06:21'),
(12, 2, 4, 400.00, 1, 1, 60.00, '2026-04-09 11:06:21', '2026-04-09 11:06:21'),
(13, 2, 1, 500.00, 1, 0, 0.00, '2026-04-09 11:06:21', '2026-04-09 11:06:21'),
(14, 2, 10, 600.00, 1, 1, 90.00, '2026-04-09 11:06:21', '2026-04-09 11:06:21'),
(15, 2, 2, 800.00, 1, 0, 0.00, '2026-04-09 11:06:21', '2026-04-09 11:06:21'),
(16, 2, 6, 1200.00, 1, 1, 180.00, '2026-04-09 11:06:21', '2026-04-09 11:06:21'),
(17, 2, 3, 1500.00, 1, 0, 0.00, '2026-04-09 11:06:21', '2026-04-09 11:06:21'),
(18, 2, 5, 1800.00, 1, 0, 0.00, '2026-04-09 11:06:21', '2026-04-09 11:06:21'),
(19, 2, 9, 2200.00, 1, 0, 0.00, '2026-04-09 11:06:21', '2026-04-09 11:06:21'),
(20, 2, 8, 2500.00, 1, 0, 0.00, '2026-04-09 11:06:21', '2026-04-09 11:06:21'),
(21, 3, 7, 350.00, 1, 1, 52.50, '2026-04-09 11:06:21', '2026-04-09 11:06:21'),
(22, 3, 4, 400.00, 1, 1, 60.00, '2026-04-09 11:06:21', '2026-04-09 11:06:21'),
(23, 3, 1, 500.00, 1, 1, 75.00, '2026-04-09 11:06:21', '2026-04-09 11:06:21'),
(24, 3, 10, 600.00, 1, 0, 0.00, '2026-04-09 11:06:21', '2026-04-09 11:06:21'),
(25, 3, 2, 800.00, 1, 1, 120.00, '2026-04-09 11:06:21', '2026-04-09 11:06:21'),
(26, 3, 6, 1200.00, 1, 1, 180.00, '2026-04-09 11:06:21', '2026-04-09 11:06:21'),
(27, 3, 3, 1500.00, 1, 0, 0.00, '2026-04-09 11:06:21', '2026-04-09 11:06:21'),
(28, 3, 5, 1800.00, 1, 0, 0.00, '2026-04-09 11:06:21', '2026-04-09 11:06:21'),
(29, 3, 9, 2200.00, 1, 1, 330.00, '2026-04-09 11:06:21', '2026-04-09 11:06:21'),
(30, 3, 8, 2500.00, 1, 0, 0.00, '2026-04-09 11:06:21', '2026-04-09 11:06:21');

-- --------------------------------------------------------

--
-- Table structure for table `suppliers`
--

CREATE TABLE `suppliers` (
  `id` int(11) NOT NULL,
  `supplier_name` varchar(255) NOT NULL,
  `contact_person` varchar(100) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `city` varchar(100) DEFAULT NULL,
  `province` varchar(100) DEFAULT NULL,
  `payment_terms` varchar(100) DEFAULT NULL,
  `status` varchar(20) DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `suppliers`
--

INSERT INTO `suppliers` (`id`, `supplier_name`, `contact_person`, `email`, `phone`, `address`, `city`, `province`, `payment_terms`, `status`, `created_at`, `updated_at`) VALUES
(1, 'Top Gear Parts', 'Mike Reyes', 'mike@topgear.com', '09151112222', 'Alabang-Zapote Rd', 'Muntinlupa', 'Metro Manila', NULL, 'active', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
(2, 'Cavite Battery Hub', 'Sarah Geronimo', 'sarah@cbh.com', '09163334444', 'Aguinaldo Hwy', 'Imus', 'Cavite', NULL, 'active', '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
(3, 'Goodyear Tires Ph', 'Rico Blanco', 'rico@goodyear.com', '09175556666', 'Rosario', 'Pasig', 'Metro Manila', NULL, 'active', '2026-04-06 16:14:50', '2026-04-06 16:14:50');

-- --------------------------------------------------------

--
-- Table structure for table `supply_requests`
--

CREATE TABLE `supply_requests` (
  `id` int(11) NOT NULL,
  `supply_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL,
  `requested_by` int(11) DEFAULT NULL,
  `status` varchar(20) DEFAULT 'pending',
  `requested_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `reviewed_by` int(11) DEFAULT NULL,
  `reviewed_at` timestamp NULL DEFAULT NULL,
  `notes` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `system_health_log`
--

CREATE TABLE `system_health_log` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `metric_name` varchar(100) NOT NULL,
  `metric_value` decimal(15,4) NOT NULL DEFAULT 0.0000,
  `context_json` longtext DEFAULT NULL,
  `recorded_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `tenants`
--

CREATE TABLE `tenants` (
  `id` int(11) NOT NULL,
  `slug` varchar(100) NOT NULL,
  `name` varchar(150) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `tenants`
--

INSERT INTO `tenants` (`id`, `slug`, `name`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'default', 'Cavite Auto DSS', 1, '2026-04-06 16:14:50', '2026-04-06 16:14:50');

--
-- Triggers `tenants`
--
DELIMITER $$
CREATE TRIGGER `trg_rbac_seed_roles` AFTER INSERT ON `tenants` FOR EACH ROW INSERT INTO rbac_roles (id, tenant_id, name, description, is_system, created_at, updated_at)
SELECT UUID(), NEW.id, t.name, CONCAT('System role: ', t.name), 1, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP
FROM rbac_system_role_templates t
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `tenant_id` int(11) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `role` varchar(50) NOT NULL DEFAULT 'staff',
  `status` varchar(20) NOT NULL DEFAULT 'active',
  `last_login` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `tenant_id`, `email`, `password`, `full_name`, `role`, `status`, `last_login`, `created_at`, `updated_at`) VALUES
(2, 1, 'manager@ncst.edu.ph', '$2y$10$YM1lTdZcqGgkGX66IE/QJ.1SjO0Dy9kwtBSgb4sm6fUT7NWyvqEYK', 'Operations Manager', 'manager', 'active', NULL, '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
(3, 1, 'staff@ncst.edu.ph', '$2y$10$YM1lTdZcqGgkGX66IE/QJ.1SjO0Dy9kwtBSgb4sm6fUT7NWyvqEYK', 'Front Desk Staff', 'staff', 'active', NULL, '2026-04-06 16:14:50', '2026-04-06 16:14:50'),
(5, 1, 'admin@gmail.com', '$2y$10$lHOH545QhTzU1pOf.VP9ketD95JT9TC/R.99uT0rD5jXy09vXK8u2', 'John', 'staff', 'active', '2026-04-15 18:05:37', '2026-04-09 09:14:14', '2026-04-16 00:05:37'),
(6, 1, 'test@gmail.com', '$2y$10$1T50Ascd7LuquxYXLululupQHsNgt6cOwUh7UzHT92irOl/cBYHl2', 'John Tampilic', 'staff', 'active', '2026-04-09 03:36:05', '2026-04-09 09:35:58', '2026-04-09 09:36:05'),
(21, 1, 'admin@ncst.edu.ph', '$2y$10$hRakrtsYCXUo5mZa57xI2uZsIeUC3NJlgsBs04XRflpyM7AOoZvtW', 'Admin User', 'admin', 'active', '2026-04-12 22:39:23', '2026-04-09 13:42:22', '2026-04-13 04:39:23'),
(22, 1, 'text@gmail.com', '$2y$10$VR30Bk1KcGapo4rF5hvEMONc1CxU8Hl3B2/68CZXMYD3TVCHa0NHW', 'John Tampilic', 'staff', 'active', '2026-04-15 23:59:31', '2026-04-09 17:09:35', '2026-04-16 05:59:31'),
(30, 1, 'codex-admin-smoke-7ec178ea@example.local', '$2y$10$zUCsRTyxhymVj/3FHBE4DOnDkTFgITNAS9bswgKjd757GEZOKf2au', 'Codex Smoke Admin', 'admin', 'active', NULL, '2026-04-13 04:54:58', '2026-04-13 04:54:58'),
(31, 1, 'test_admin@example.local', '$2y$10$U5yzhvUJaXRrVTZEPiFo4etyhKLqbt3T6z9KE8qye0eRYaThgfpJW', 'Test Admin (CI)', 'admin', 'active', '2026-04-15 23:59:15', '2026-04-13 05:36:53', '2026-04-16 05:59:15'),
(34, 1, 'test-reset@example.com', '$2y$10$vlNPiTLdhz1sFqr.5ViHPeYUwIEI1Nsu7LsVWSMhOWXZ2dWn.smFy', 'Password Reset Test User', 'staff', 'active', NULL, '2026-04-13 05:54:30', '2026-04-13 06:04:47'),
(37, 1, 'tampilic.johncedric@ncst.edu.ph', '$2y$10$BZXJTeDd3EUQCmBSPP/sHOA7l6xmbgux6amkSA4xpY.sddFZI/lFi', 'John Cedric Tampilic', 'staff', 'active', NULL, '2026-04-16 00:05:32', '2026-04-16 00:05:32');

-- --------------------------------------------------------

--
-- Stand-in structure for view `v_rbac_role_permissions`
-- (See below for the actual view)
--
CREATE TABLE `v_rbac_role_permissions` (
`tenant_id` int(11)
,`role_id` char(36)
,`role_name` varchar(120)
,`is_system` tinyint(1)
,`permission_id` char(36)
,`permission_key` varchar(191)
,`action` varchar(30)
,`module_slug` varchar(80)
,`module_name` varchar(120)
,`sort_order` int(11)
);

-- --------------------------------------------------------

--
-- Structure for view `v_rbac_role_permissions`
--
DROP TABLE IF EXISTS `v_rbac_role_permissions`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_rbac_role_permissions`  AS SELECT `r`.`tenant_id` AS `tenant_id`, `r`.`id` AS `role_id`, `r`.`name` AS `role_name`, `r`.`is_system` AS `is_system`, `p`.`id` AS `permission_id`, `p`.`permission_key` AS `permission_key`, `p`.`action` AS `action`, `m`.`slug` AS `module_slug`, `m`.`name` AS `module_name`, `m`.`sort_order` AS `sort_order` FROM (((`rbac_roles` `r` join `rbac_role_permissions` `rp` on(`rp`.`role_id` = `r`.`id`)) join `rbac_permissions` `p` on(`p`.`id` = `rp`.`permission_id`)) join `rbac_modules` `m` on(`m`.`id` = `p`.`module_id`)) ;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `app_business_events`
--
ALTER TABLE `app_business_events`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_business_events_module_date` (`module`,`created_at`),
  ADD KEY `idx_business_events_entity` (`entity_type`,`entity_id`),
  ADD KEY `idx_business_events_status_date` (`status`,`created_at`);

--
-- Indexes for table `app_notifications`
--
ALTER TABLE `app_notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_notifications_recipient` (`recipient_user_id`,`is_read`,`id`),
  ADD KEY `idx_notifications_customer` (`recipient_customer_id`,`is_read`,`id`),
  ADD KEY `idx_notifications_tenant` (`recipient_tenant_id`,`is_read`,`id`);

--
-- Indexes for table `attendance_records`
--
ALTER TABLE `attendance_records`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_employee_date` (`employee_id`,`work_date`);

--
-- Indexes for table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user_id` (`user_id`),
  ADD KEY `idx_created_at` (`created_at`),
  ADD KEY `idx_action` (`action`);

--
-- Indexes for table `auto_services`
--
ALTER TABLE `auto_services`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_price` (`price`),
  ADD KEY `idx_services_status_price` (`status`,`price`),
  ADD KEY `idx_auto_services_category` (`category`);

--
-- Indexes for table `auto_supplies`
--
ALTER TABLE `auto_supplies`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `sku` (`sku`),
  ADD KEY `idx_quantity` (`quantity`),
  ADD KEY `idx_min_stock` (`min_stock`),
  ADD KEY `idx_category` (`category`),
  ADD KEY `idx_sku` (`sku`),
  ADD KEY `idx_supplies_min_stock` (`quantity`,`min_stock`),
  ADD KEY `auto_supplies_ibfk_2` (`created_by`),
  ADD KEY `auto_supplies_ibfk_1` (`supplier_id`),
  ADD KEY `idx_auto_supplies_dss` (`dss_score`,`low_rating_flag`,`status`);

--
-- Indexes for table `bookings`
--
ALTER TABLE `bookings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `booking_id` (`booking_id`),
  ADD KEY `service_id` (`service_id`),
  ADD KEY `idx_customer_booking` (`customer_id`,`booking_date`),
  ADD KEY `idx_shop_booking` (`shop_id`,`booking_date`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_booking_id` (`booking_id`),
  ADD KEY `idx_bookings_status_date` (`status`,`booking_date`),
  ADD KEY `idx_bookings_assigned_staff` (`assigned_staff_id`);

--
-- Indexes for table `crm_interactions`
--
ALTER TABLE `crm_interactions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_lead_id` (`lead_id`),
  ADD KEY `crm_interactions_ibfk_2` (`user_id`);

--
-- Indexes for table `crm_leads`
--
ALTER TABLE `crm_leads`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_assigned` (`assigned_to`),
  ADD KEY `idx_crm_leads_customer` (`customer_id`);

--
-- Indexes for table `customers`
--
ALTER TABLE `customers`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_email` (`email`),
  ADD KEY `idx_phone` (`phone`),
  ADD KEY `idx_shop_id` (`shop_id`);

--
-- Indexes for table `customer_activity_timeline`
--
ALTER TABLE `customer_activity_timeline`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_cat_customer_date` (`customer_id`,`created_at`),
  ADD KEY `idx_cat_type` (`activity_type`);

--
-- Indexes for table `dev_sync_heartbeat`
--
ALTER TABLE `dev_sync_heartbeat`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `employees`
--
ALTER TABLE `employees`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `idx_role` (`role`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_employees_tenant_id` (`tenant_id`),
  ADD KEY `idx_employees_job_title_id` (`job_title_id`);

--
-- Indexes for table `employee_leaves`
--
ALTER TABLE `employee_leaves`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_employee_id` (`employee_id`),
  ADD KEY `idx_status` (`status`);

--
-- Indexes for table `hr_work_items`
--
ALTER TABLE `hr_work_items`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_work_source` (`source_type`,`source_id`,`work_type`),
  ADD KEY `idx_hr_work_employee_status` (`employee_id`,`status`,`id`);

--
-- Indexes for table `inventory_alerts`
--
ALTER TABLE `inventory_alerts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_supply_id` (`supply_id`),
  ADD KEY `idx_status` (`status`);

--
-- Indexes for table `inventory_transactions`
--
ALTER TABLE `inventory_transactions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_supply_id` (`supply_id`),
  ADD KEY `idx_created_at` (`created_at`),
  ADD KEY `inventory_transactions_ibfk_2` (`created_by`);

--
-- Indexes for table `invoices`
--
ALTER TABLE `invoices`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `invoice_number` (`invoice_number`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_customer` (`customer_id`),
  ADD KEY `invoices_ibfk_2` (`created_by`);

--
-- Indexes for table `invoice_items`
--
ALTER TABLE `invoice_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `supply_id` (`supply_id`),
  ADD KEY `idx_invoice` (`invoice_id`);

--
-- Indexes for table `journal_entries`
--
ALTER TABLE `journal_entries`
  ADD PRIMARY KEY (`id`),
  ADD KEY `journal_entries_ibfk_1` (`created_by`);

--
-- Indexes for table `kgcar_products`
--
ALTER TABLE `kgcar_products`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_category` (`category`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `order_number` (`order_number`),
  ADD KEY `idx_order_date` (`order_date`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_order_number` (`order_number`),
  ADD KEY `idx_orders_status_date` (`status`,`order_date`),
  ADD KEY `idx_orders_delivery_status` (`delivery_status`),
  ADD KEY `idx_orders_assigned_staff` (`assigned_staff_id`),
  ADD KEY `orders_ibfk_3` (`created_by`),
  ADD KEY `orders_ibfk_1` (`customer_id`),
  ADD KEY `orders_ibfk_2` (`shop_id`);

--
-- Indexes for table `order_items`
--
ALTER TABLE `order_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `supply_id` (`supply_id`),
  ADD KEY `idx_order_id` (`order_id`);

--
-- Indexes for table `password_reset_tokens`
--
ALTER TABLE `password_reset_tokens`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user` (`user_id`),
  ADD KEY `idx_token` (`token_hash`);

--
-- Indexes for table `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_invoice` (`invoice_id`),
  ADD KEY `payments_ibfk_2` (`paid_by`);

--
-- Indexes for table `product_dss_metrics`
--
ALTER TABLE `product_dss_metrics`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_product_dss_metrics_supply` (`supply_id`),
  ADD KEY `idx_product_dss_metrics_score` (`final_score`);

--
-- Indexes for table `purchase_orders`
--
ALTER TABLE `purchase_orders`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `order_number` (`order_number`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_supplier` (`supplier_id`),
  ADD KEY `purchase_orders_ibfk_2` (`created_by`),
  ADD KEY `purchase_orders_ibfk_3` (`approved_by`);

--
-- Indexes for table `purchase_order_items`
--
ALTER TABLE `purchase_order_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `supply_id` (`supply_id`),
  ADD KEY `idx_po` (`purchase_order_id`);

--
-- Indexes for table `rbac_audit_log`
--
ALTER TABLE `rbac_audit_log`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_rbac_audit_actor` (`actor_id`),
  ADD KEY `idx_rbac_audit_tenant_created` (`tenant_id`,`created_at`),
  ADD KEY `idx_rbac_audit_action` (`action`);

--
-- Indexes for table `rbac_job_titles`
--
ALTER TABLE `rbac_job_titles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_tenant_title` (`tenant_id`,`title`),
  ADD KEY `idx_tenant_active` (`tenant_id`,`is_active`);

--
-- Indexes for table `rbac_job_title_roles`
--
ALTER TABLE `rbac_job_title_roles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_rbac_job_title_roles_title_role` (`job_title_id`,`role_id`),
  ADD KEY `idx_rbac_job_title_roles_tenant_title` (`tenant_id`,`job_title_id`),
  ADD KEY `idx_rbac_job_title_roles_role` (`role_id`);

--
-- Indexes for table `rbac_modules`
--
ALTER TABLE `rbac_modules`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `slug` (`slug`),
  ADD KEY `idx_rbac_modules_active_sort` (`is_active`,`sort_order`);

--
-- Indexes for table `rbac_permissions`
--
ALTER TABLE `rbac_permissions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `permission_key` (`permission_key`),
  ADD KEY `idx_rbac_permissions_module_action` (`module_id`,`action`);

--
-- Indexes for table `rbac_roles`
--
ALTER TABLE `rbac_roles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_rbac_roles_tenant_name` (`tenant_id`,`name`),
  ADD KEY `idx_rbac_roles_tenant_system` (`tenant_id`,`is_system`);

--
-- Indexes for table `rbac_role_permissions`
--
ALTER TABLE `rbac_role_permissions`
  ADD PRIMARY KEY (`role_id`,`permission_id`),
  ADD KEY `fk_rbac_role_permissions_permission` (`permission_id`);

--
-- Indexes for table `rbac_system_role_templates`
--
ALTER TABLE `rbac_system_role_templates`
  ADD PRIMARY KEY (`name`);

--
-- Indexes for table `rbac_system_role_template_permissions`
--
ALTER TABLE `rbac_system_role_template_permissions`
  ADD PRIMARY KEY (`template_name`,`permission_key`);

--
-- Indexes for table `rbac_user_permission_overrides`
--
ALTER TABLE `rbac_user_permission_overrides`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_rbac_user_permission_overrides_staff_permission` (`staff_id`,`permission_id`),
  ADD KEY `idx_rbac_user_permission_overrides_tenant_staff` (`tenant_id`,`staff_id`),
  ADD KEY `idx_rbac_user_permission_overrides_permission` (`permission_id`),
  ADD KEY `idx_rbac_user_permission_overrides_assigned_by` (`assigned_by`);

--
-- Indexes for table `rbac_user_roles`
--
ALTER TABLE `rbac_user_roles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_rbac_user_roles_staff_role` (`staff_id`,`role_id`),
  ADD KEY `fk_rbac_user_roles_role` (`role_id`),
  ADD KEY `fk_rbac_user_roles_assigned_by` (`assigned_by`),
  ADD KEY `idx_rbac_user_roles_tenant_staff` (`tenant_id`,`staff_id`),
  ADD KEY `idx_rbac_user_roles_source` (`tenant_id`,`staff_id`,`assignment_source`),
  ADD KEY `idx_rbac_user_roles_job_title` (`job_title_id`);

--
-- Indexes for table `reviews`
--
ALTER TABLE `reviews`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_reviews_customer_order_item` (`customer_id`,`order_item_id`),
  ADD KEY `idx_reviews_shop` (`shop_id`),
  ADD KEY `idx_reviews_status` (`status`),
  ADD KEY `idx_reviews_customer` (`customer_id`),
  ADD KEY `idx_reviews_supply_status_created` (`supply_id`,`status`,`created_at`),
  ADD KEY `idx_reviews_customer_scope` (`customer_id`,`review_scope`),
  ADD KEY `idx_reviews_order_item` (`order_item_id`),
  ADD KEY `idx_reviews_order_supply` (`order_id`,`supply_id`),
  ADD KEY `fk_reviews_deleted_by` (`deleted_by`);

--
-- Indexes for table `review_reports`
--
ALTER TABLE `review_reports`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_review_reports_reporter` (`review_id`,`reporter_type`,`reporter_id`),
  ADD KEY `idx_review_reports_status_created` (`status`,`created_at`),
  ADD KEY `idx_review_reports_review` (`review_id`),
  ADD KEY `fk_review_reports_resolved_by` (`resolved_by`);

--
-- Indexes for table `schema_migrations`
--
ALTER TABLE `schema_migrations`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_schema_migrations_name_type` (`name`,`type`),
  ADD KEY `idx_schema_migrations_batch` (`batch`);

--
-- Indexes for table `service_history`
--
ALTER TABLE `service_history`
  ADD PRIMARY KEY (`id`),
  ADD KEY `service_id` (`service_id`),
  ADD KEY `idx_service_date` (`service_date`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_service_history_booking` (`booking_id`),
  ADD KEY `service_history_ibfk_3` (`created_by`),
  ADD KEY `service_history_ibfk_2` (`customer_id`);

--
-- Indexes for table `service_supply_usage`
--
ALTER TABLE `service_supply_usage`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_ssu_service_history` (`service_history_id`),
  ADD KEY `idx_ssu_booking` (`booking_id`),
  ADD KEY `idx_ssu_supply` (`supply_id`);

--
-- Indexes for table `shopping_cart`
--
ALTER TABLE `shopping_cart`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_cart` (`customer_id`,`product_id`),
  ADD KEY `idx_customer` (`customer_id`);

--
-- Indexes for table `shops`
--
ALTER TABLE `shops`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_province` (`province`),
  ADD KEY `idx_city` (`city`),
  ADD KEY `idx_status` (`status`);

--
-- Indexes for table `shop_services`
--
ALTER TABLE `shop_services`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_shop_service` (`shop_id`,`service_id`),
  ADD KEY `service_id` (`service_id`),
  ADD KEY `idx_shop_available` (`shop_id`,`is_available`),
  ADD KEY `idx_home_service` (`supports_home_service`);

--
-- Indexes for table `suppliers`
--
ALTER TABLE `suppliers`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_city` (`city`);

--
-- Indexes for table `supply_requests`
--
ALTER TABLE `supply_requests`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_supply_id` (`supply_id`),
  ADD KEY `supply_requests_ibfk_2` (`requested_by`),
  ADD KEY `supply_requests_ibfk_3` (`reviewed_by`);

--
-- Indexes for table `system_health_log`
--
ALTER TABLE `system_health_log`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_health_metric_date` (`metric_name`,`recorded_at`);

--
-- Indexes for table `tenants`
--
ALTER TABLE `tenants`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `slug` (`slug`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `idx_email` (`email`),
  ADD KEY `idx_role` (`role`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_users_tenant_id` (`tenant_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `app_business_events`
--
ALTER TABLE `app_business_events`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `app_notifications`
--
ALTER TABLE `app_notifications`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=84;

--
-- AUTO_INCREMENT for table `attendance_records`
--
ALTER TABLE `attendance_records`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `audit_logs`
--
ALTER TABLE `audit_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=270;

--
-- AUTO_INCREMENT for table `auto_services`
--
ALTER TABLE `auto_services`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `auto_supplies`
--
ALTER TABLE `auto_supplies`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=28;

--
-- AUTO_INCREMENT for table `bookings`
--
ALTER TABLE `bookings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=35;

--
-- AUTO_INCREMENT for table `crm_interactions`
--
ALTER TABLE `crm_interactions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=23;

--
-- AUTO_INCREMENT for table `crm_leads`
--
ALTER TABLE `crm_leads`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=30;

--
-- AUTO_INCREMENT for table `customers`
--
ALTER TABLE `customers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=36;

--
-- AUTO_INCREMENT for table `customer_activity_timeline`
--
ALTER TABLE `customer_activity_timeline`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=187;

--
-- AUTO_INCREMENT for table `dev_sync_heartbeat`
--
ALTER TABLE `dev_sync_heartbeat`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `employees`
--
ALTER TABLE `employees`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=28;

--
-- AUTO_INCREMENT for table `employee_leaves`
--
ALTER TABLE `employee_leaves`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=24;

--
-- AUTO_INCREMENT for table `hr_work_items`
--
ALTER TABLE `hr_work_items`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `inventory_alerts`
--
ALTER TABLE `inventory_alerts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `inventory_transactions`
--
ALTER TABLE `inventory_transactions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=87;

--
-- AUTO_INCREMENT for table `invoices`
--
ALTER TABLE `invoices`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=73;

--
-- AUTO_INCREMENT for table `invoice_items`
--
ALTER TABLE `invoice_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `journal_entries`
--
ALTER TABLE `journal_entries`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=67;

--
-- AUTO_INCREMENT for table `kgcar_products`
--
ALTER TABLE `kgcar_products`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=54;

--
-- AUTO_INCREMENT for table `order_items`
--
ALTER TABLE `order_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=51;

--
-- AUTO_INCREMENT for table `password_reset_tokens`
--
ALTER TABLE `password_reset_tokens`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `payments`
--
ALTER TABLE `payments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `product_dss_metrics`
--
ALTER TABLE `product_dss_metrics`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `purchase_orders`
--
ALTER TABLE `purchase_orders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=32;

--
-- AUTO_INCREMENT for table `purchase_order_items`
--
ALTER TABLE `purchase_order_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `rbac_job_titles`
--
ALTER TABLE `rbac_job_titles`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `rbac_job_title_roles`
--
ALTER TABLE `rbac_job_title_roles`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `reviews`
--
ALTER TABLE `reviews`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=24;

--
-- AUTO_INCREMENT for table `review_reports`
--
ALTER TABLE `review_reports`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `schema_migrations`
--
ALTER TABLE `schema_migrations`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT for table `service_history`
--
ALTER TABLE `service_history`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=27;

--
-- AUTO_INCREMENT for table `service_supply_usage`
--
ALTER TABLE `service_supply_usage`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `shopping_cart`
--
ALTER TABLE `shopping_cart`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=55;

--
-- AUTO_INCREMENT for table `shops`
--
ALTER TABLE `shops`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=23;

--
-- AUTO_INCREMENT for table `shop_services`
--
ALTER TABLE `shop_services`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=31;

--
-- AUTO_INCREMENT for table `suppliers`
--
ALTER TABLE `suppliers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=35;

--
-- AUTO_INCREMENT for table `supply_requests`
--
ALTER TABLE `supply_requests`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `system_health_log`
--
ALTER TABLE `system_health_log`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `tenants`
--
ALTER TABLE `tenants`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=38;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `attendance_records`
--
ALTER TABLE `attendance_records`
  ADD CONSTRAINT `attendance_records_ibfk_1` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD CONSTRAINT `audit_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `auto_supplies`
--
ALTER TABLE `auto_supplies`
  ADD CONSTRAINT `auto_supplies_ibfk_1` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `auto_supplies_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `bookings`
--
ALTER TABLE `bookings`
  ADD CONSTRAINT `bookings_ibfk_1` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `bookings_ibfk_2` FOREIGN KEY (`shop_id`) REFERENCES `shops` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `bookings_ibfk_3` FOREIGN KEY (`service_id`) REFERENCES `auto_services` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `crm_interactions`
--
ALTER TABLE `crm_interactions`
  ADD CONSTRAINT `crm_interactions_ibfk_1` FOREIGN KEY (`lead_id`) REFERENCES `crm_leads` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `crm_interactions_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `crm_leads`
--
ALTER TABLE `crm_leads`
  ADD CONSTRAINT `crm_leads_ibfk_1` FOREIGN KEY (`assigned_to`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `customers`
--
ALTER TABLE `customers`
  ADD CONSTRAINT `customers_ibfk_1` FOREIGN KEY (`shop_id`) REFERENCES `shops` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `customer_activity_timeline`
--
ALTER TABLE `customer_activity_timeline`
  ADD CONSTRAINT `fk_cat_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `employees`
--
ALTER TABLE `employees`
  ADD CONSTRAINT `employees_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_employees_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`);

--
-- Constraints for table `employee_leaves`
--
ALTER TABLE `employee_leaves`
  ADD CONSTRAINT `employee_leaves_ibfk_1` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `inventory_alerts`
--
ALTER TABLE `inventory_alerts`
  ADD CONSTRAINT `inventory_alerts_ibfk_1` FOREIGN KEY (`supply_id`) REFERENCES `auto_supplies` (`id`);

--
-- Constraints for table `inventory_transactions`
--
ALTER TABLE `inventory_transactions`
  ADD CONSTRAINT `inventory_transactions_ibfk_1` FOREIGN KEY (`supply_id`) REFERENCES `auto_supplies` (`id`),
  ADD CONSTRAINT `inventory_transactions_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `invoices`
--
ALTER TABLE `invoices`
  ADD CONSTRAINT `invoices_ibfk_1` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `invoices_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `invoice_items`
--
ALTER TABLE `invoice_items`
  ADD CONSTRAINT `invoice_items_ibfk_1` FOREIGN KEY (`invoice_id`) REFERENCES `invoices` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `invoice_items_ibfk_2` FOREIGN KEY (`supply_id`) REFERENCES `auto_supplies` (`id`);

--
-- Constraints for table `journal_entries`
--
ALTER TABLE `journal_entries`
  ADD CONSTRAINT `journal_entries_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `orders_ibfk_1` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `orders_ibfk_2` FOREIGN KEY (`shop_id`) REFERENCES `shops` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `orders_ibfk_3` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `order_items`
--
ALTER TABLE `order_items`
  ADD CONSTRAINT `order_items_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `order_items_ibfk_2` FOREIGN KEY (`supply_id`) REFERENCES `auto_supplies` (`id`);

--
-- Constraints for table `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `payments_ibfk_1` FOREIGN KEY (`invoice_id`) REFERENCES `invoices` (`id`),
  ADD CONSTRAINT `payments_ibfk_2` FOREIGN KEY (`paid_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `product_dss_metrics`
--
ALTER TABLE `product_dss_metrics`
  ADD CONSTRAINT `fk_product_dss_metrics_supply` FOREIGN KEY (`supply_id`) REFERENCES `auto_supplies` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `purchase_orders`
--
ALTER TABLE `purchase_orders`
  ADD CONSTRAINT `purchase_orders_ibfk_1` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `purchase_orders_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `purchase_orders_ibfk_3` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `purchase_order_items`
--
ALTER TABLE `purchase_order_items`
  ADD CONSTRAINT `purchase_order_items_ibfk_1` FOREIGN KEY (`purchase_order_id`) REFERENCES `purchase_orders` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `purchase_order_items_ibfk_2` FOREIGN KEY (`supply_id`) REFERENCES `auto_supplies` (`id`);

--
-- Constraints for table `rbac_audit_log`
--
ALTER TABLE `rbac_audit_log`
  ADD CONSTRAINT `fk_rbac_audit_actor` FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_rbac_audit_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `rbac_job_title_roles`
--
ALTER TABLE `rbac_job_title_roles`
  ADD CONSTRAINT `fk_rbac_job_title_roles_job_title` FOREIGN KEY (`job_title_id`) REFERENCES `rbac_job_titles` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_rbac_job_title_roles_role` FOREIGN KEY (`role_id`) REFERENCES `rbac_roles` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_rbac_job_title_roles_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `rbac_permissions`
--
ALTER TABLE `rbac_permissions`
  ADD CONSTRAINT `fk_rbac_permissions_module` FOREIGN KEY (`module_id`) REFERENCES `rbac_modules` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `rbac_roles`
--
ALTER TABLE `rbac_roles`
  ADD CONSTRAINT `fk_rbac_roles_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `rbac_role_permissions`
--
ALTER TABLE `rbac_role_permissions`
  ADD CONSTRAINT `fk_rbac_role_permissions_permission` FOREIGN KEY (`permission_id`) REFERENCES `rbac_permissions` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_rbac_role_permissions_role` FOREIGN KEY (`role_id`) REFERENCES `rbac_roles` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `rbac_system_role_template_permissions`
--
ALTER TABLE `rbac_system_role_template_permissions`
  ADD CONSTRAINT `fk_rbac_template_permissions_template` FOREIGN KEY (`template_name`) REFERENCES `rbac_system_role_templates` (`name`) ON DELETE CASCADE;

--
-- Constraints for table `rbac_user_permission_overrides`
--
ALTER TABLE `rbac_user_permission_overrides`
  ADD CONSTRAINT `fk_rbac_user_permission_overrides_assigned_by` FOREIGN KEY (`assigned_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_rbac_user_permission_overrides_permission` FOREIGN KEY (`permission_id`) REFERENCES `rbac_permissions` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_rbac_user_permission_overrides_staff` FOREIGN KEY (`staff_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_rbac_user_permission_overrides_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `rbac_user_roles`
--
ALTER TABLE `rbac_user_roles`
  ADD CONSTRAINT `fk_rbac_user_roles_assigned_by` FOREIGN KEY (`assigned_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_rbac_user_roles_role` FOREIGN KEY (`role_id`) REFERENCES `rbac_roles` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_rbac_user_roles_staff` FOREIGN KEY (`staff_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_rbac_user_roles_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `reviews`
--
ALTER TABLE `reviews`
  ADD CONSTRAINT `fk_reviews_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_reviews_deleted_by` FOREIGN KEY (`deleted_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_reviews_order_item` FOREIGN KEY (`order_item_id`) REFERENCES `order_items` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_reviews_supply` FOREIGN KEY (`supply_id`) REFERENCES `auto_supplies` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `review_reports`
--
ALTER TABLE `review_reports`
  ADD CONSTRAINT `fk_review_reports_resolved_by` FOREIGN KEY (`resolved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_review_reports_review` FOREIGN KEY (`review_id`) REFERENCES `reviews` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `service_history`
--
ALTER TABLE `service_history`
  ADD CONSTRAINT `service_history_ibfk_1` FOREIGN KEY (`service_id`) REFERENCES `auto_services` (`id`),
  ADD CONSTRAINT `service_history_ibfk_2` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `service_history_ibfk_3` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `service_supply_usage`
--
ALTER TABLE `service_supply_usage`
  ADD CONSTRAINT `fk_ssu_service_history` FOREIGN KEY (`service_history_id`) REFERENCES `service_history` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_ssu_supply` FOREIGN KEY (`supply_id`) REFERENCES `auto_supplies` (`id`);

--
-- Constraints for table `shopping_cart`
--
ALTER TABLE `shopping_cart`
  ADD CONSTRAINT `shopping_cart_ibfk_1` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `shop_services`
--
ALTER TABLE `shop_services`
  ADD CONSTRAINT `shop_services_ibfk_1` FOREIGN KEY (`shop_id`) REFERENCES `shops` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `shop_services_ibfk_2` FOREIGN KEY (`service_id`) REFERENCES `auto_services` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `supply_requests`
--
ALTER TABLE `supply_requests`
  ADD CONSTRAINT `supply_requests_ibfk_1` FOREIGN KEY (`supply_id`) REFERENCES `auto_supplies` (`id`),
  ADD CONSTRAINT `supply_requests_ibfk_2` FOREIGN KEY (`requested_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `supply_requests_ibfk_3` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `fk_users_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
