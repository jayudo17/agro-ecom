-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Sep 13, 2025 at 12:59 AM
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
-- Database: `farm`
--

-- --------------------------------------------------------

--
-- Table structure for table `admin_settings`
--

CREATE TABLE `admin_settings` (
  `id` int(11) NOT NULL,
  `setting_key` varchar(100) NOT NULL,
  `setting_value` text DEFAULT NULL,
  `setting_type` enum('string','number','boolean','json') DEFAULT 'string',
  `description` text DEFAULT NULL,
  `updated_by` int(11) DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admin_settings`
--

INSERT INTO `admin_settings` (`id`, `setting_key`, `setting_value`, `setting_type`, `description`, `updated_by`, `updated_at`) VALUES
(1, 'site_name', 'Farm2Door', 'string', 'Website name', 19, '2025-09-10 23:33:13'),
(2, 'delivery_fee', '10.00', 'number', 'Default delivery fee', 19, '2025-09-10 23:33:13'),
(3, 'currency', 'GHS', 'string', 'Default currency', 19, '2025-09-10 23:33:13'),
(4, 'max_order_items', '50', 'number', 'Maximum items per order', 19, '2025-09-10 23:33:13'),
(5, 'order_timeout_hours', '24', 'number', 'Hours before pending orders timeout', 19, '2025-09-10 23:33:13'),
(6, 'enable_notifications', 'true', 'boolean', 'Enable system notifications', 19, '2025-09-10 23:33:13'),
(7, 'maintenance_mode', 'false', 'boolean', 'Enable maintenance mode', NULL, '2025-09-10 18:05:29'),
(11, 'free_delivery_threshold', '100.00', 'number', NULL, 19, '2025-09-10 23:33:13'),
(12, 'min_order_amount', '20.00', 'number', NULL, 19, '2025-09-10 23:33:13'),
(14, 'max_product_images', '5', 'number', NULL, 19, '2025-09-10 23:33:13'),
(16, 'admin_email', 'admin@farm2door.com', 'string', NULL, 19, '2025-09-10 23:33:13'),
(17, 'support_phone', '+233328920912', 'string', NULL, 19, '2025-09-10 23:33:13'),
(18, 'company_address', 'Accra, Ghana', 'string', NULL, 19, '2025-09-10 23:33:13');

-- --------------------------------------------------------

--
-- Table structure for table `cart`
--

CREATE TABLE `cart` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL,
  `added_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `cart`
--

INSERT INTO `cart` (`id`, `user_id`, `product_id`, `quantity`, `added_at`) VALUES
(5, 2, 3, 1, '2025-06-30 20:35:33'),
(6, 2, 2, 1, '2025-07-01 10:48:20'),
(79, 6, 34, 3, '2025-08-28 15:26:12'),
(82, 4, 33, 1, '2025-08-29 13:54:17');

-- --------------------------------------------------------

--
-- Table structure for table `favorites`
--

CREATE TABLE `favorites` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `added_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `favorites`
--

INSERT INTO `favorites` (`id`, `user_id`, `product_id`, `added_at`) VALUES
(4, 2, 2, '2025-07-01 17:35:52'),
(5, 2, 3, '2025-07-01 18:06:52'),
(23, 3, 3, '2025-07-29 23:18:31'),
(26, 4, 4, '2025-07-30 15:31:14'),
(39, 6, 6, '2025-07-31 12:40:33'),
(74, 4, 27, '2025-08-28 16:45:05'),
(76, 4, 26, '2025-08-28 16:45:20'),
(78, 4, 32, '2025-08-29 13:54:27'),
(85, 4, 34, '2025-08-29 14:17:39'),
(89, 4, 30, '2025-08-29 14:18:18'),
(91, 4, 33, '2025-08-29 14:19:12'),
(93, 3, 34, '2025-08-29 17:05:50'),
(94, 3, 31, '2025-08-29 17:11:01'),
(96, 17, 27, '2025-09-01 14:16:24'),
(99, 17, 28, '2025-09-01 14:20:01'),
(100, 18, 34, '2025-09-10 11:10:48'),
(102, 3, 24, '2025-09-11 17:51:11'),
(106, 11, 41, '2025-09-11 22:55:56'),
(108, 11, 38, '2025-09-11 22:56:09'),
(110, 11, 39, '2025-09-11 22:56:10');

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `type` enum('order_received','order_confirmed','order_shipped','order_delivered','order_cancelled','general') DEFAULT 'general',
  `title` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `order_id` int(11) DEFAULT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`id`, `user_id`, `type`, `title`, `message`, `order_id`, `is_read`, `created_at`) VALUES
(1, 1, 'order_received', 'New Order Received', 'New order #3 received from Jerry Jay. Total: $120.00', 3, 0, '2025-06-30 15:17:41'),
(2, 2, 'order_confirmed', 'Order Placed', 'Your order #3 has been placed successfully. Total: $120.00', 3, 0, '2025-06-30 15:17:41'),
(3, 2, 'order_confirmed', 'Order Confirmed', 'Your order #3 has been confirmed by the seller.', 3, 0, '2025-06-30 15:46:28'),
(4, 2, 'order_cancelled', 'Order Cancelled', 'Your order #3 has been cancelled by the seller.', 3, 0, '2025-06-30 15:46:32'),
(5, 1, 'order_received', 'New Order Received', 'New order #4 received from Jerry Udoekwere. Total: $620.00', 4, 0, '2025-07-29 23:24:41'),
(6, 3, 'order_confirmed', 'Order Placed', 'Your order #4 has been placed successfully. Total: $620.00', 4, 0, '2025-07-29 23:24:41'),
(7, 1, 'order_cancelled', 'Order Cancelled', 'Order #4 has been cancelled by the buyer.', 4, 0, '2025-07-30 00:00:11'),
(8, 1, 'order_received', 'New Order Received', 'New order #5 received from Jerry Udoekwere. Total: $500.00', 5, 0, '2025-07-30 00:01:35'),
(9, 3, 'order_confirmed', 'Order Placed', 'Your order #5 has been placed successfully. Total: $500.00', 5, 0, '2025-07-30 00:01:35'),
(10, 1, 'order_cancelled', 'Order Cancelled', 'Order #5 has been cancelled by the buyer.', 5, 0, '2025-07-30 00:02:03'),
(11, 4, 'order_received', 'New Order Received', 'New order #6 received from user jerry. Total: $50.00', 6, 0, '2025-07-30 20:08:40'),
(12, 6, 'order_confirmed', 'Order Placed', 'Your order #6 has been placed successfully. Total: $50.00', 6, 0, '2025-07-30 20:08:40'),
(13, 6, 'order_confirmed', 'Order Confirmed', 'Your order #6 has been confirmed by the seller.', 6, 0, '2025-07-30 20:09:35'),
(14, 6, 'order_shipped', 'Order Shipped', 'Your order #6 has been shipped!', 6, 0, '2025-07-30 20:09:43'),
(15, 6, 'order_delivered', 'Order Delivered', 'Your order #6 has been marked as delivered!', 6, 0, '2025-07-30 20:09:48'),
(16, 6, 'order_delivered', 'Order Delivered', 'Your order #6 has been marked as delivered!', 6, 0, '2025-07-30 20:09:54'),
(17, 3, 'order_received', 'New Order Received', 'New order #7 received from Man Jerro. Total: $400.00', 7, 0, '2025-07-31 13:01:54'),
(18, 4, 'order_confirmed', 'Order Placed', 'Your order #7 has been placed successfully. Total: $400.00', 7, 0, '2025-07-31 13:01:54'),
(19, 4, 'order_cancelled', 'Order Cancelled', 'Your order #7 has been cancelled by the seller.', 7, 0, '2025-07-31 19:08:37'),
(20, 1, 'order_cancelled', 'Order Cancelled', 'Order #18 has been cancelled by the buyer.', 18, 0, '2025-08-03 18:13:27'),
(21, 6, 'order_cancelled', 'Order Cancelled', 'Order #19 has been cancelled by the buyer.', 19, 0, '2025-08-03 18:24:33'),
(22, 4, 'order_cancelled', 'Order Cancelled', 'Order #25 has been cancelled by the buyer.', 25, 0, '2025-08-03 18:28:39'),
(23, 16, 'order_received', 'Payment Received - New Order #29', 'Payment of $87.00 received from user jerry for order #29. Please prepare the order for delivery.', 29, 0, '2025-08-25 23:33:29'),
(24, 6, 'order_confirmed', 'Payment Successful - Order #29', 'Your payment of $87.00 has been processed successfully. Your order is now confirmed and the seller has been notified.', 29, 0, '2025-08-25 23:33:29'),
(25, 16, 'order_cancelled', 'Order Cancelled', 'Order #28 has been cancelled by the buyer.', 28, 0, '2025-08-25 23:34:10'),
(26, 4, 'order_cancelled', 'Order Cancelled', 'Order #27 has been cancelled by the buyer.', 27, 0, '2025-08-25 23:34:14'),
(27, 14, 'order_received', 'Payment Received - New Order #30', 'Payment of $80.00 received from user jerry for order #30. Please prepare the order for delivery.', 30, 0, '2025-08-25 23:35:19'),
(28, 6, 'order_confirmed', 'Payment Successful - Order #30', 'Your payment of $80.00 has been processed successfully. Your order is now confirmed and the seller has been notified.', 30, 0, '2025-08-25 23:35:19'),
(29, 11, 'order_received', 'Payment Received - New Order #31', 'Payment of $46.00 received from user jerry for order #31. Please prepare the order for delivery.', 31, 0, '2025-08-25 23:45:52'),
(30, 6, 'order_confirmed', 'Payment Successful - Order #31', 'Your payment of $46.00 has been processed successfully. Your order is now confirmed and the seller has been notified.', 31, 0, '2025-08-25 23:45:52'),
(31, 14, 'order_received', 'Payment Received - New Order #32', 'Payment of $80.00 received from user jerry for order #32. Please prepare the order for delivery.', 32, 0, '2025-08-25 23:56:00'),
(32, 6, 'order_confirmed', 'Payment Successful - Order #32', 'Your payment of $80.00 has been processed successfully. Your order is now confirmed and the seller has been notified.', 32, 0, '2025-08-25 23:56:00'),
(33, 12, 'order_received', 'Payment Received - New Order #33', 'Payment of $46.00 received from user jerry for order #33. Please prepare the order for delivery.', 33, 0, '2025-08-25 23:56:55'),
(34, 6, 'order_confirmed', 'Payment Successful - Order #33', 'Your payment of $46.00 has been processed successfully. Your order is now confirmed and the seller has been notified.', 33, 0, '2025-08-25 23:56:55'),
(35, 13, 'order_received', 'Payment Received - New Order #34', 'Payment of $77.00 received from user jerry for order #34. Please prepare the order for delivery.', 34, 0, '2025-08-26 00:13:30'),
(36, 6, 'order_confirmed', 'Payment Successful - Order #34', 'Your payment of $77.00 has been processed successfully. Your order is now confirmed and the seller has been notified.', 34, 0, '2025-08-26 00:13:30'),
(37, 14, 'order_received', 'Payment Received - New Order #35', 'Payment of $171.00 received from Man Jerro for order #35. Please prepare the order for delivery.', 35, 0, '2025-08-28 17:21:58'),
(38, 4, 'order_confirmed', 'Payment Successful - Order #35', 'Your payment of $171.00 has been processed successfully. Your order is now confirmed and the seller has been notified.', 35, 0, '2025-08-28 17:21:58'),
(39, 17, 'order_received', 'Payment Received - New Order #36', 'Payment of $77.00 received from Jerry Udoekwere for order #36. Please prepare the order for delivery.', 36, 0, '2025-08-29 15:25:56'),
(40, 3, 'order_confirmed', 'Payment Successful - Order #36', 'Your payment of $77.00 has been processed successfully. Your order is now confirmed and the seller has been notified.', 36, 0, '2025-08-29 15:25:56'),
(41, 17, 'order_received', 'Payment Received - New Order #37', 'Payment of $58.00 received from Jerry Udoekwere for order #37. Please prepare the order for delivery.', 37, 0, '2025-08-29 15:46:43'),
(42, 3, 'order_confirmed', 'Payment Successful - Order #37', 'Your payment of $58.00 has been processed successfully. Your order is now confirmed and the seller has been notified.', 37, 0, '2025-08-29 15:46:43'),
(43, 17, 'order_cancelled', 'Order Cancelled', 'Order #36 has been cancelled by the buyer.', 36, 0, '2025-08-29 15:51:03'),
(44, 17, 'order_cancelled', 'Order Cancelled', 'Order #37 has been cancelled by the buyer.', 37, 0, '2025-08-29 15:51:07'),
(45, 17, 'order_received', 'Payment Received - New Order #38', 'Payment of $34.00 received from Jerry Udoekwere for order #38. Please prepare the order for delivery.', 38, 0, '2025-08-29 15:51:54'),
(46, 3, 'order_confirmed', 'Payment Successful - Order #38', 'Your payment of $34.00 has been processed successfully. Your order is now confirmed and the seller has been notified.', 38, 0, '2025-08-29 15:51:54'),
(47, 15, 'order_received', 'Payment Received - New Order #39', 'Payment of $124.00 received from Jerry Udoekwere for order #39. Please prepare the order for delivery.', 39, 0, '2025-08-29 17:07:59'),
(48, 3, 'order_confirmed', 'Payment Successful - Order #39', 'Your payment of $124.00 has been processed successfully. Your order is now confirmed and the seller has been notified.', 39, 0, '2025-08-29 17:07:59'),
(49, 3, 'order_shipped', 'Order Shipped', 'Your order #39 has been shipped!', 39, 0, '2025-08-29 17:10:20'),
(50, 3, 'order_delivered', 'Order Delivered', 'Your order #39 has been marked as delivered!', 39, 0, '2025-08-29 17:10:31'),
(51, 13, 'order_received', 'Payment Received - New Order #40', 'Payment of $226.00 received from Jerry Imo-Udo for order #40. Please prepare the order for delivery.', 40, 0, '2025-09-01 14:15:34'),
(52, 17, 'order_confirmed', 'Payment Successful - Order #40', 'Your payment of $226.00 has been processed successfully. Your order is now confirmed and the seller has been notified.', 40, 0, '2025-09-01 14:15:34'),
(53, 17, 'order_shipped', 'Order Shipped', 'Your order #40 has been shipped!', 40, 0, '2025-09-01 14:19:02'),
(54, 6, 'order_shipped', 'Order Shipped', 'Your order #34 has been shipped!', 34, 0, '2025-09-01 14:19:12'),
(55, 17, 'order_delivered', 'Order Delivered', 'Your order #40 has been marked as delivered!', 40, 0, '2025-09-01 14:19:20'),
(56, 6, 'order_delivered', 'Order Delivered', 'Your order #34 has been marked as delivered!', 34, 0, '2025-09-01 14:19:24'),
(57, 16, 'order_received', 'Payment Received - New Order #41', 'Payment of $97.00 received from Jerry Udoekwere for order #41. Please prepare the order for delivery.', 41, 0, '2025-09-09 15:45:45'),
(58, 3, 'order_confirmed', 'Payment Successful - Order #41', 'Your payment of $97.00 has been processed successfully. Your order is now confirmed and the seller has been notified.', 41, 0, '2025-09-09 15:45:45'),
(59, 16, 'order_received', 'Payment Received - New Order #42', 'Payment of $132.00 received from John Michaelson for order #42. Please prepare the order for delivery.', 42, 0, '2025-09-10 11:15:54'),
(60, 18, 'order_confirmed', 'Payment Successful - Order #42', 'Your payment of $132.00 has been processed successfully. Your order is now confirmed and the seller has been notified.', 42, 0, '2025-09-10 11:15:54'),
(61, 18, 'order_shipped', 'Order Shipped', 'Your order #42 has been shipped!', 42, 0, '2025-09-10 11:17:13'),
(62, 16, 'order_received', 'Payment Received - New Order #43', 'Payment of ₵56.00 received from John Michaelson for order #43. Please prepare the order for delivery.', 43, 0, '2025-09-10 13:36:08'),
(63, 18, 'order_confirmed', 'Payment Successful - Order #43', 'Your payment of ₵56.00 has been processed successfully. Your order is now confirmed and the seller has been notified.', 43, 0, '2025-09-10 13:36:09'),
(64, 14, 'order_received', 'Payment Received - New Order #44', 'Payment of ₵35.00 received from jane sarfo for order #44. Please prepare the order for delivery.', 44, 0, '2025-09-10 15:51:26'),
(65, 11, 'order_confirmed', 'Payment Successful - Order #44', 'Your payment of ₵35.00 has been processed successfully. Your order is now confirmed and the seller has been notified.', 44, 0, '2025-09-10 15:51:26'),
(66, 12, 'order_received', 'Payment Received - New Order #45', 'Payment of ₵16.00 received from Jerry Udoekwere for order #45. Please prepare the order for delivery.', 45, 0, '2025-09-11 18:07:54'),
(67, 3, 'order_confirmed', 'Payment Successful - Order #45', 'Your payment of ₵16.00 has been processed successfully. Your order is now confirmed and the seller has been notified.', 45, 0, '2025-09-11 18:07:54'),
(68, 15, 'order_received', 'Payment Received - New Order #46', 'Payment of ₵35.00 received from jane sarfo for order #46. Please prepare the order for delivery.', 46, 0, '2025-09-11 23:02:29'),
(69, 11, 'order_confirmed', 'Payment Successful - Order #46', 'Your payment of ₵35.00 has been processed successfully. Your order is now confirmed and the seller has been notified.', 46, 0, '2025-09-11 23:02:29');

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `id` int(11) NOT NULL,
  `buyer_id` int(11) NOT NULL,
  `seller_id` int(11) NOT NULL,
  `total_price` decimal(10,2) NOT NULL,
  `delivery_cost` decimal(10,2) DEFAULT 0.00,
  `status` enum('pending','confirmed','processing','shipped','delivered','cancelled') DEFAULT 'pending',
  `delivery_address` text DEFAULT NULL,
  `phone_number` varchar(20) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `payment_method` varchar(50) DEFAULT NULL,
  `payment_status` enum('pending','paid','failed','refunded') DEFAULT 'pending',
  `cancellation_reason` text DEFAULT NULL,
  `order_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `orders`
--

INSERT INTO `orders` (`id`, `buyer_id`, `seller_id`, `total_price`, `delivery_cost`, `status`, `delivery_address`, `phone_number`, `notes`, `payment_method`, `payment_status`, `cancellation_reason`, `order_date`, `created_at`, `updated_at`) VALUES
(3, 2, 1, 120.00, 0.00, 'cancelled', 'address only ta 80 street', '(057) 000-0000', 'door', NULL, 'pending', NULL, '2025-06-30 15:17:41', '2025-06-30 15:17:41', '2025-06-30 15:46:32'),
(4, 3, 1, 620.00, 0.00, 'cancelled', 'Accra Markter', '(233) 543-317812', '', NULL, 'pending', NULL, '2025-07-29 23:24:41', '2025-07-29 23:24:41', '2025-07-30 00:00:11'),
(5, 3, 1, 500.00, 0.00, 'cancelled', 'Opposite CBG abeka', '(025) 323-89212', '', NULL, 'pending', NULL, '2025-07-30 00:01:35', '2025-07-30 00:01:35', '2025-07-30 00:02:03'),
(6, 6, 4, 50.00, 10.00, 'delivered', 'I LIVE IN NIGERIA', '(092) 343-89232', 'COME TO MY HOUSE', NULL, 'pending', NULL, '2025-07-30 20:08:40', '2025-07-30 20:08:40', '2025-07-30 20:09:48'),
(7, 4, 3, 400.00, 0.00, 'cancelled', 'Opposite CBG Abeka', '(232) 334-32313', '', NULL, 'pending', NULL, '2025-07-31 13:01:54', '2025-07-31 13:01:54', '2025-07-31 19:08:37'),
(17, 5, 4, 58.00, 10.00, 'confirmed', 'Accra CBG Abeka', '+233543317812', 'Make it snappy!', NULL, 'pending', NULL, '2025-08-03 18:03:18', '2025-08-03 18:03:18', '2025-08-03 18:06:13'),
(18, 5, 1, 120.00, 0.00, 'cancelled', 'Near Lapaz bustop', '+233543317812', 'Be quick with the order please!', NULL, 'pending', NULL, '2025-08-03 18:12:50', '2025-08-03 18:12:50', '2025-08-03 18:13:27'),
(19, 5, 6, 246.00, 0.00, 'cancelled', 'Lapaz', '+233543317812', 'Make it fast.', NULL, 'pending', NULL, '2025-08-03 18:16:10', '2025-08-03 18:16:10', '2025-08-03 18:24:33'),
(25, 5, 4, 74.00, 5.00, 'cancelled', 'Lapaz', '+233543317812', 'Peak guy.', NULL, 'pending', NULL, '2025-08-03 18:27:12', '2025-08-03 18:27:12', '2025-08-03 18:28:39'),
(26, 5, 3, 600.00, 0.00, 'pending', 'Lapaz', '+233543317812', 'Lapaz again', NULL, 'pending', NULL, '2025-08-03 18:29:05', '2025-08-03 18:29:05', '2025-08-03 18:29:05'),
(27, 6, 4, 123.00, 0.00, 'cancelled', 'Lapaz', '+23332457829', 'Be fast.', NULL, 'pending', NULL, '2025-08-03 18:39:49', '2025-08-03 18:39:49', '2025-08-25 23:34:14'),
(28, 6, 16, 164.00, 0.00, 'cancelled', 'Tantra Hills', '+233248921723', 'Please be fast in delivery.', NULL, 'pending', NULL, '2025-08-25 23:28:21', '2025-08-25 23:28:21', '2025-08-25 23:34:10'),
(29, 6, 16, 87.00, 5.00, 'confirmed', 'Tantra Hills', '+233922035892', 'Be fast about it', NULL, 'pending', NULL, '2025-08-25 23:30:57', '2025-08-25 23:30:57', '2025-08-25 23:33:29'),
(30, 6, 14, 80.00, 5.00, 'confirmed', 'Tantra Hills, Accra', '+23332457829', 'Be fast with this delivery', NULL, 'pending', NULL, '2025-08-25 23:34:48', '2025-08-25 23:34:48', '2025-08-25 23:35:19'),
(31, 6, 11, 46.00, 10.00, 'confirmed', 'Hello Lane, Accra', '+233232923223', 'Deliver in under 3 minutes', NULL, 'pending', NULL, '2025-08-25 23:36:11', '2025-08-25 23:36:11', '2025-08-25 23:45:52'),
(32, 6, 14, 80.00, 5.00, 'confirmed', 'Tantra', '+23332457829', 'Faster', NULL, 'pending', NULL, '2025-08-25 23:47:22', '2025-08-25 23:47:22', '2025-08-25 23:56:00'),
(33, 6, 12, 46.00, 10.00, 'confirmed', 'Tantra Hills', '+233543317812', 'Be fast.', NULL, 'pending', NULL, '2025-08-25 23:56:26', '2025-08-25 23:56:26', '2025-08-25 23:56:55'),
(34, 6, 13, 77.00, 5.00, 'delivered', 'Tantra Hills', '+233549239043', 'Faster than ever!', NULL, 'pending', NULL, '2025-08-25 23:59:15', '2025-08-25 23:59:15', '2025-09-01 14:19:24'),
(35, 4, 14, 171.00, 0.00, 'confirmed', 'Tamale Bus Stop', '+233549239043', 'Be quick since it\'s the first delivery', NULL, 'pending', NULL, '2025-08-28 17:21:29', '2025-08-28 17:21:29', '2025-08-28 17:21:58'),
(36, 3, 17, 77.00, 5.00, 'cancelled', 'Tse Addo', '+233232381298', 'I want it right now.', NULL, 'pending', NULL, '2025-08-29 15:25:31', '2025-08-29 15:25:31', '2025-08-29 15:51:03'),
(37, 3, 17, 58.00, 10.00, 'cancelled', 'Tse Addo', '+233432329981', 'Be fast with the delivery please!', NULL, 'pending', NULL, '2025-08-29 15:46:19', '2025-08-29 15:46:19', '2025-08-29 15:51:07'),
(38, 3, 17, 34.00, 10.00, 'confirmed', 'Tse Addo', '+233432329981', 'One more time please', NULL, 'pending', NULL, '2025-08-29 15:51:39', '2025-08-29 15:51:39', '2025-08-29 15:51:54'),
(39, 3, 15, 124.00, 0.00, 'delivered', 'Be fast', '+233432329981', 'Hello', NULL, 'pending', NULL, '2025-08-29 17:07:44', '2025-08-29 17:07:44', '2025-08-29 17:10:31'),
(40, 17, 13, 226.00, 0.00, 'delivered', 'Tesano Accra', '+233432329981', 'Be fast.', NULL, 'pending', NULL, '2025-09-01 14:13:39', '2025-09-01 14:13:39', '2025-09-01 14:19:20'),
(41, 3, 16, 97.00, 5.00, 'confirmed', 'Tesano', '+233432329981', 'Be very fast about it!', NULL, 'pending', NULL, '2025-09-09 15:44:30', '2025-09-09 15:44:30', '2025-09-09 15:45:45'),
(42, 18, 16, 132.00, 0.00, 'shipped', 'Tesano, Accra', '+233432329981', 'Please ship to my first house!', NULL, 'pending', NULL, '2025-09-10 11:15:19', '2025-09-10 11:15:19', '2025-09-10 11:17:13'),
(43, 18, 16, 56.00, 10.00, 'confirmed', 'Osu Island', '+233539802897', 'I want you to deliver to my girl\'s house', NULL, 'pending', NULL, '2025-09-10 13:31:58', '2025-09-10 13:31:58', '2025-09-10 13:36:08'),
(44, 11, 14, 35.00, 10.00, 'confirmed', 'Tesano', '+233432329981', 'I want it to come soon', NULL, 'pending', NULL, '2025-09-10 15:50:57', '2025-09-10 15:50:57', '2025-09-10 15:51:26'),
(45, 3, 12, 16.00, 10.00, 'confirmed', 'New York Island', '+233539802897', 'Let my daughter pick it for me as the door.', NULL, 'pending', NULL, '2025-09-11 18:05:49', '2025-09-11 18:05:49', '2025-09-11 18:07:54'),
(46, 11, 15, 35.00, 10.00, 'confirmed', 'Labadi City, Accra', '+233432783489', 'I\'d like a good packaging.', NULL, 'pending', NULL, '2025-09-11 23:02:13', '2025-09-11 23:02:13', '2025-09-11 23:02:29');

-- --------------------------------------------------------

--
-- Table structure for table `order_items`
--

CREATE TABLE `order_items` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL,
  `unit_price` decimal(10,2) NOT NULL,
  `total_price` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `order_items`
--

INSERT INTO `order_items` (`id`, `order_id`, `product_id`, `quantity`, `unit_price`, `total_price`) VALUES
(1, 3, 3, 1, 120.00, 120.00),
(2, 4, 2, 1, 500.00, 500.00),
(3, 4, 3, 1, 120.00, 120.00),
(4, 5, 2, 1, 500.00, 500.00),
(5, 6, 6, 2, 20.00, 40.00),
(7, 17, 10, 4, 12.00, 48.00),
(8, 18, 3, 1, 120.00, 120.00),
(11, 26, 4, 3, 200.00, 600.00),
(12, 27, 6, 5, 20.00, 100.00),
(14, 28, 34, 2, 82.00, 164.00),
(15, 29, 34, 1, 82.00, 82.00),
(16, 30, 30, 3, 25.00, 75.00),
(17, 31, 24, 9, 4.00, 36.00),
(18, 32, 29, 3, 25.00, 75.00),
(19, 33, 25, 6, 6.00, 36.00),
(20, 34, 27, 2, 36.00, 72.00),
(21, 35, 30, 5, 25.00, 125.00),
(22, 35, 33, 1, 46.00, 46.00),
(26, 39, 31, 1, 124.00, 124.00),
(27, 40, 28, 3, 60.00, 180.00),
(28, 40, 33, 1, 46.00, 46.00),
(29, 41, 33, 2, 46.00, 92.00),
(30, 42, 34, 1, 82.00, 82.00),
(31, 42, 30, 1, 25.00, 25.00),
(32, 42, 32, 1, 25.00, 25.00),
(33, 43, 33, 1, 46.00, 46.00),
(34, 44, 30, 1, 25.00, 25.00),
(35, 45, 25, 1, 6.00, 6.00),
(36, 46, 32, 1, 25.00, 25.00);

-- --------------------------------------------------------

--
-- Table structure for table `order_status_logs`
--

CREATE TABLE `order_status_logs` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `old_status` varchar(50) DEFAULT NULL,
  `new_status` varchar(50) NOT NULL,
  `changed_by` int(11) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `changed_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `order_status_logs`
--

INSERT INTO `order_status_logs` (`id`, `order_id`, `old_status`, `new_status`, `changed_by`, `notes`, `changed_at`) VALUES
(1, 3, NULL, 'cancelled', NULL, 'Initial status from existing data', '2025-06-30 15:17:41'),
(2, 4, NULL, 'cancelled', NULL, 'Initial status from existing data', '2025-07-29 23:24:41'),
(3, 5, NULL, 'cancelled', NULL, 'Initial status from existing data', '2025-07-30 00:01:35'),
(4, 6, NULL, 'delivered', NULL, 'Initial status from existing data', '2025-07-30 20:08:40'),
(5, 7, NULL, 'cancelled', NULL, 'Initial status from existing data', '2025-07-31 13:01:54'),
(6, 17, NULL, 'confirmed', NULL, 'Initial status from existing data', '2025-08-03 18:03:18'),
(7, 18, NULL, 'cancelled', NULL, 'Initial status from existing data', '2025-08-03 18:12:50'),
(8, 19, NULL, 'cancelled', NULL, 'Initial status from existing data', '2025-08-03 18:16:10'),
(9, 25, NULL, 'cancelled', NULL, 'Initial status from existing data', '2025-08-03 18:27:12'),
(10, 26, NULL, 'pending', NULL, 'Initial status from existing data', '2025-08-03 18:29:05'),
(11, 27, NULL, 'cancelled', NULL, 'Initial status from existing data', '2025-08-03 18:39:49'),
(12, 28, NULL, 'cancelled', NULL, 'Initial status from existing data', '2025-08-25 23:28:21'),
(13, 29, NULL, 'confirmed', NULL, 'Initial status from existing data', '2025-08-25 23:30:57'),
(14, 30, NULL, 'confirmed', NULL, 'Initial status from existing data', '2025-08-25 23:34:48'),
(15, 31, NULL, 'confirmed', NULL, 'Initial status from existing data', '2025-08-25 23:36:11'),
(16, 32, NULL, 'confirmed', NULL, 'Initial status from existing data', '2025-08-25 23:47:22'),
(17, 33, NULL, 'confirmed', NULL, 'Initial status from existing data', '2025-08-25 23:56:26'),
(18, 34, NULL, 'delivered', NULL, 'Initial status from existing data', '2025-08-25 23:59:15'),
(19, 35, NULL, 'confirmed', NULL, 'Initial status from existing data', '2025-08-28 17:21:29'),
(20, 36, NULL, 'cancelled', NULL, 'Initial status from existing data', '2025-08-29 15:25:31'),
(21, 37, NULL, 'cancelled', NULL, 'Initial status from existing data', '2025-08-29 15:46:19'),
(22, 38, NULL, 'confirmed', NULL, 'Initial status from existing data', '2025-08-29 15:51:39'),
(23, 39, NULL, 'delivered', NULL, 'Initial status from existing data', '2025-08-29 17:07:44'),
(24, 40, NULL, 'delivered', NULL, 'Initial status from existing data', '2025-09-01 14:13:39'),
(25, 41, NULL, 'confirmed', NULL, 'Initial status from existing data', '2025-09-09 15:44:30'),
(26, 42, NULL, 'shipped', NULL, 'Initial status from existing data', '2025-09-10 11:15:19'),
(27, 43, NULL, 'confirmed', NULL, 'Initial status from existing data', '2025-09-10 13:31:58'),
(28, 44, NULL, 'confirmed', NULL, 'Initial status from existing data', '2025-09-10 15:50:57');

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `price` decimal(10,2) NOT NULL,
  `quantity` int(11) NOT NULL DEFAULT 0,
  `category` varchar(100) DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `average_rating` decimal(3,2) NOT NULL DEFAULT 0.00,
  `review_count` int(11) NOT NULL DEFAULT 0,
  `admin_notes` text DEFAULT NULL,
  `approved_by` int(11) DEFAULT NULL,
  `approved_at` timestamp NULL DEFAULT NULL,
  `approval_status` enum('pending','approved','rejected') NOT NULL DEFAULT 'approved'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`id`, `user_id`, `name`, `description`, `price`, `quantity`, `category`, `image`, `status`, `created_at`, `updated_at`, `average_rating`, `review_count`, `admin_notes`, `approved_by`, `approved_at`, `approval_status`) VALUES
(2, 1, 'Fresh Beef', 'raw neat fresh beef for sale', 500.00, 1, 'Meat', NULL, 'active', '2025-06-28 14:12:26', '2025-07-30 00:02:03', 0.00, 0, NULL, NULL, NULL, 'approved'),
(3, 1, 'Tilapia', 'fresh tilapiah babies for your banku', 120.00, 6, 'Fish', NULL, 'active', '2025-06-28 14:15:28', '2025-08-03 18:13:27', 0.00, 0, NULL, NULL, NULL, 'approved'),
(4, 3, 'Chicken Legs', 'This is the newest chicken in town and most people have not eaten it at all!', 200.00, 29, 'Meat', NULL, 'active', '2025-07-29 22:48:07', '2025-08-03 18:29:05', 0.00, 0, NULL, NULL, NULL, 'approved'),
(6, 4, 'Tea & Bread', 'This is the latest tea and bread in the market. Are you ready to enjoy?', 20.00, 498, 'Other', NULL, 'active', '2025-07-30 18:51:00', '2025-08-25 23:34:14', 0.00, 0, NULL, NULL, NULL, 'approved'),
(9, 3, 'Fresh Goat Meat', 'This is the freshest goat meat on the market.', 12.00, 490, 'Meat', NULL, 'active', '2025-07-31 18:23:52', '2025-07-31 18:23:52', 0.00, 0, NULL, NULL, NULL, 'approved'),
(10, 4, 'Nice Radish', 'Nice radish is very nice.', 12.00, 230, 'Vegetables', NULL, 'active', '2025-07-31 19:58:13', '2025-08-03 18:03:18', 0.00, 0, NULL, NULL, NULL, 'approved'),
(11, 4, 'Red Beans', 'This is fresh red beans all the way from Togo.', 12.00, 322, 'Grains', NULL, 'active', '2025-08-01 11:50:09', '2025-08-01 11:50:09', 0.00, 0, NULL, NULL, NULL, 'approved'),
(15, 7, 'Cauliflower', 'Delicious cauliflower ready for delivery', 40.00, 200, 'Vegetables', '[\"uploads\\/products\\/product_7_68acde8c989fa_1756159628.jpg\",\"uploads\\/products\\/product_7_68acde8c98d47_1756159628.jpg\",\"uploads\\/products\\/product_7_68acde8c9a0eb_1756159628.jpg\",\"uploads\\/products\\/product_7_68acde8c9a71f_1756159628.jpg\"]', 'active', '2025-08-25 22:07:08', '2025-08-25 22:07:08', 0.00, 0, NULL, NULL, NULL, 'approved'),
(16, 7, 'Carrot', 'Amazing cauliflower ready for enjoyment', 5.00, 200, 'Vegetables', '[\"uploads\\/products\\/product_7_68acdeb119820_1756159665.jpg\",\"uploads\\/products\\/product_7_68acdeb11b0f5_1756159665.jpg\",\"uploads\\/products\\/product_7_68acdeb11bdb3_1756159665.jpg\",\"uploads\\/products\\/product_7_68acdeb11ccd0_1756159665.jpg\"]', 'active', '2025-08-25 22:07:45', '2025-08-25 22:07:45', 0.00, 0, NULL, NULL, NULL, 'approved'),
(17, 8, 'Eggplant', 'Eggplants for condiments available', 25.00, 200, 'Vegetables', '[\"uploads\\/products\\/product_8_68acdf1955049_1756159769.jpg\",\"uploads\\/products\\/product_8_68acdf1956306_1756159769.jpg\",\"uploads\\/products\\/product_8_68acdf1957eb3_1756159769.jpg\",\"uploads\\/products\\/product_8_68acdf1958258_1756159769.jpg\"]', 'active', '2025-08-25 22:09:29', '2025-08-25 22:09:29', 0.00, 0, NULL, NULL, NULL, 'approved'),
(18, 8, 'Potato', 'Delicious potato for your next potato dish', 7.00, 200, 'Vegetables', '[\"uploads\\/products\\/product_8_68acdf41abd71_1756159809.jpg\",\"uploads\\/products\\/product_8_68acdf41ac7a5_1756159809.jpg\",\"uploads\\/products\\/product_8_68acdf41ad095_1756159809.jpg\",\"uploads\\/products\\/product_8_68acdf41addd2_1756159809.jpg\"]', 'active', '2025-08-25 22:10:09', '2025-08-25 22:10:09', 0.00, 0, NULL, NULL, NULL, 'approved'),
(19, 9, 'Cabbage', 'Cabbage for your salads ready for delivery', 35.00, 230, 'Vegetables', '[\"uploads\\/products\\/product_9_68acdf7d2846f_1756159869.jpg\",\"uploads\\/products\\/product_9_68acdf7d28b4f_1756159869.jpg\",\"uploads\\/products\\/product_9_68acdf7d2912e_1756159869.jpg\",\"uploads\\/products\\/product_9_68acdf7d29c9d_1756159869.jpg\"]', 'active', '2025-08-25 22:11:09', '2025-08-25 22:11:09', 0.00, 0, NULL, NULL, NULL, 'approved'),
(20, 9, 'Beef', 'Delicious Beef for your lunch', 40.00, 259, 'Meat', '[\"uploads\\/products\\/product_9_68acdfa59f299_1756159909.jpg\",\"uploads\\/products\\/product_9_68acdfa5a0b81_1756159909.jpg\",\"uploads\\/products\\/product_9_68acdfa5a2037_1756159909.jpg\",\"uploads\\/products\\/product_9_68acdfa5a333b_1756159909.jpg\"]', 'active', '2025-08-25 22:11:49', '2025-08-25 22:11:49', 0.00, 0, NULL, NULL, NULL, 'approved'),
(21, 10, 'Pork', 'Delicious pork ready for delivery', 32.00, 120, 'Meat', '[\"uploads\\/products\\/product_10_68acdfdf35794_1756159967.jpg\",\"uploads\\/products\\/product_10_68acdfdf35c43_1756159967.jpg\",\"uploads\\/products\\/product_10_68acdfdf3759b_1756159967.jpg\",\"uploads\\/products\\/product_10_68acdfdf38d5d_1756159967.jpg\"]', 'active', '2025-08-25 22:12:47', '2025-08-25 22:12:47', 0.00, 0, NULL, NULL, NULL, 'approved'),
(22, 10, 'Mutton', 'Mutton that makes you hungry', 45.00, 130, 'Meat', '[\"uploads\\/products\\/product_10_68ace015de019_1756160021.jpg\",\"uploads\\/products\\/product_10_68ace015de63e_1756160021.jpg\",\"uploads\\/products\\/product_10_68ace015de99d_1756160021.jpg\",\"uploads\\/products\\/product_10_68ace015ded31_1756160021.jpg\"]', 'active', '2025-08-25 22:13:41', '2025-08-25 22:13:41', 0.00, 0, NULL, NULL, NULL, 'approved'),
(23, 11, 'Goat meat', 'Enjoy goat meat and pepper soup!', 36.00, 140, 'Meat', '[\"uploads\\/products\\/product_11_68ace06704c6a_1756160103.jpg\",\"uploads\\/products\\/product_11_68ace067057c7_1756160103.jpg\",\"uploads\\/products\\/product_11_68ace06705d15_1756160103.jpg\",\"uploads\\/products\\/product_11_68ace067065d7_1756160103.jpg\"]', 'active', '2025-08-25 22:15:03', '2025-08-25 22:15:03', 0.00, 0, NULL, NULL, NULL, 'approved'),
(24, 11, 'Apple', 'Apples fresh from the farm', 4.00, 41, 'Fruits', '[\"uploads\\/products\\/product_11_68ace087b4323_1756160135.jpg\",\"uploads\\/products\\/product_11_68ace087b4b38_1756160135.jpg\",\"uploads\\/products\\/product_11_68ace087b53d1_1756160135.jpg\",\"uploads\\/products\\/product_11_68ace087b6086_1756160135.jpg\"]', 'active', '2025-08-25 22:15:35', '2025-08-25 23:36:11', 0.00, 0, NULL, NULL, NULL, 'approved'),
(25, 12, 'Orange', 'Basket of fresh oranges', 6.00, 63, 'Fruits', '[\"uploads\\/products\\/product_12_68ace0e6747a3_1756160230.jpg\",\"uploads\\/products\\/product_12_68ace0e674d2c_1756160230.jpg\",\"uploads\\/products\\/product_12_68ace0e6758ca_1756160230.jpg\",\"uploads\\/products\\/product_12_68ace0e675be6_1756160230.jpg\"]', 'active', '2025-08-25 22:17:10', '2025-09-11 18:05:49', 0.00, 0, NULL, NULL, NULL, 'approved'),
(26, 12, 'Milk', 'Bottle of fresh cow milk', 80.00, 60, 'Dairy', '[\"uploads\\/products\\/product_12_68ace10bbb2fe_1756160267.jpg\",\"uploads\\/products\\/product_12_68ace10bbd2c0_1756160267.jpg\",\"uploads\\/products\\/product_12_68ace10bbdae7_1756160267.jpg\",\"uploads\\/products\\/product_12_68ace10bbeea5_1756160267.jpg\"]', 'active', '2025-08-25 22:17:47', '2025-08-25 22:17:47', 0.00, 0, NULL, NULL, NULL, 'approved'),
(27, 13, 'Butter', 'Butter for your tea and bread', 36.00, 132, 'Dairy', '[\"uploads\\/products\\/product_13_68ace162bbd7e_1756160354.jpg\",\"uploads\\/products\\/product_13_68ace162bc553_1756160354.jpg\",\"uploads\\/products\\/product_13_68ace162bdb0b_1756160354.jpg\",\"uploads\\/products\\/product_13_68ace162be189_1756160354.jpg\"]', 'active', '2025-08-25 22:19:14', '2025-08-25 23:59:15', 0.00, 0, NULL, NULL, NULL, 'approved'),
(28, 13, 'Cheese', 'Cheese available within Accra', 60.00, 347, 'Dairy', '[\"uploads\\/products\\/product_13_68ace1c2a6712_1756160450.jpg\",\"uploads\\/products\\/product_13_68ace1c2a70e6_1756160450.jpg\",\"uploads\\/products\\/product_13_68ace1c2a7944_1756160450.jpg\",\"uploads\\/products\\/product_13_68ace1c2a7f7d_1756160450.jpg\"]', 'active', '2025-08-25 22:20:50', '2025-09-01 14:20:45', 5.00, 1, NULL, NULL, NULL, 'approved'),
(29, 14, 'Yogurt', 'Yoghurt fresh and straight from the farm', 25.00, 197, 'Dairy', '[\"uploads\\/products\\/product_14_68ace24da0043_1756160589.jpg\",\"uploads\\/products\\/product_14_68ace24da11eb_1756160589.jpg\",\"uploads\\/products\\/product_14_68ace24da275f_1756160589.jpg\",\"uploads\\/products\\/product_14_68ace24da2e32_1756160589.jpg\"]', 'active', '2025-08-25 22:23:09', '2025-08-25 23:47:22', 0.00, 0, NULL, NULL, NULL, 'approved'),
(30, 14, 'Quaker Oats', 'Quaker Oats enjoy breakfast today', 25.00, 224, 'Grains', '[\"uploads\\/products\\/product_14_68ace286e11d3_1756160646.jpg\",\"uploads\\/products\\/product_14_68ace286e2342_1756160646.jpg\",\"uploads\\/products\\/product_14_68ace286e2fda_1756160646.jpg\",\"uploads\\/products\\/product_14_68ace286e3410_1756160646.jpg\"]', 'active', '2025-08-25 22:24:06', '2025-09-10 15:50:57', 0.00, 0, NULL, NULL, NULL, 'approved'),
(31, 15, 'Rice', '5KG bag of rice (free delivery for 2 bags)', 124.00, 322, 'Grains', '[\"uploads\\/products\\/product_15_68ace2f045264_1756160752.jpg\",\"uploads\\/products\\/product_15_68ace2f047398_1756160752.jpg\",\"uploads\\/products\\/product_15_68ace2f0482a3_1756160752.jpg\",\"uploads\\/products\\/product_15_68ace2f048654_1756160752.jpg\"]', 'active', '2025-08-25 22:25:52', '2025-08-29 17:11:40', 5.00, 1, NULL, NULL, NULL, 'approved'),
(32, 15, 'Chopped Tuna', 'Chopped tuna for your side dishes', 25.00, 340, 'Fish', '[\"uploads\\/products\\/product_15_68ace32424c23_1756160804.jpg\",\"uploads\\/products\\/product_15_68ace324253ef_1756160804.jpg\",\"uploads\\/products\\/product_15_68ace32425969_1756160804.jpg\",\"uploads\\/products\\/product_15_68ace32427682_1756160804.jpg\"]', 'active', '2025-08-25 22:26:44', '2025-09-11 23:02:13', 0.00, 0, NULL, NULL, NULL, 'approved'),
(33, 16, 'Salmon', 'Live Salmon available for delivery', 46.00, 229, 'Fish', '[\"uploads\\/products\\/product_16_68ace362833f6_1756160866.jpg\",\"uploads\\/products\\/product_16_68ace36284b85_1756160866.jpg\",\"uploads\\/products\\/product_16_68ace36285267_1756160866.jpg\",\"uploads\\/products\\/product_16_68ace362856cb_1756160866.jpg\"]', 'active', '2025-08-25 22:27:46', '2025-09-10 13:31:58', 0.00, 0, NULL, NULL, NULL, 'approved'),
(34, 16, 'Groundnut Oil', '5kg Bottle of Groundnut Oil (free delivery for 3 bottles)', 82.00, 82, 'Other', '[\"uploads\\/products\\/product_16_68ace3da4183a_1756160986.jpg\",\"uploads\\/products\\/product_16_68ace3da4527f_1756160986.jpg\",\"uploads\\/products\\/product_16_68ace3da457c2_1756160986.jpg\",\"uploads\\/products\\/product_16_68ace3da45c46_1756160986.jpg\"]', 'active', '2025-08-25 22:29:46', '2025-09-10 11:15:19', 0.00, 0, NULL, NULL, NULL, 'approved'),
(38, 7, 'Beef', 'Fresh meat pre-processed and skinned from the farm.', 40.00, 400, 'Meat', '[\"uploads\\/products\\/product_7_68c3492bb8cf6_1757628715.jpg\",\"uploads\\/products\\/product_7_68c3492bb91dc_1757628715.webp\",\"uploads\\/products\\/product_7_68c3492bb94c5_1757628715.webp\"]', 'active', '2025-09-11 22:11:55', '2025-09-11 22:23:21', 0.00, 0, 'Good', 19, '2025-09-11 22:23:21', 'approved'),
(39, 8, 'Oranges', 'Fresh oranges straight from De John\'s Fruit Farm', 5.00, 300, 'Fruits', '[\"uploads\\/products\\/product_8_68c349f7735ed_1757628919.jpg\",\"uploads\\/products\\/product_8_68c349f7739da_1757628919.jpg\",\"uploads\\/products\\/product_8_68c349f773e66_1757628919.jpg\"]', 'active', '2025-09-11 22:15:19', '2025-09-11 22:23:12', 0.00, 0, 'Good Product', 19, '2025-09-11 22:23:12', 'approved'),
(40, 9, 'Rice', 'Rice straight from our farms to your door step.', 82.00, 109, 'Vegetables', '[\"uploads\\/products\\/product_9_68c34a89a603f_1757629065.jpg\",\"uploads\\/products\\/product_9_68c34a89a63fb_1757629065.jpeg\",\"uploads\\/products\\/product_9_68c34a89a67e0_1757629065.webp\"]', 'active', '2025-09-11 22:17:45', '2025-09-11 22:23:01', 0.00, 0, 'Good product', 19, '2025-09-11 22:23:01', 'approved'),
(41, 10, 'Tilapia', 'Fresh tilapia. We can smoke it or dry it for you before delivery.', 25.00, 208, 'Fish', '[\"uploads\\/products\\/product_10_68c34b2841e1f_1757629224.jpg\",\"uploads\\/products\\/product_10_68c34b2842264_1757629224.jpg\",\"uploads\\/products\\/product_10_68c34b28428ce_1757629224.jpg\"]', 'active', '2025-09-11 22:20:24', '2025-09-11 22:22:50', 0.00, 0, 'Good', 19, '2025-09-11 22:22:50', 'approved'),
(42, 11, 'Onion', 'Onions available for quick delivery in bulk. Order today and get a nice discount.', 5.00, 125, 'Vegetables', '[\"uploads\\/products\\/product_11_68c34b8a4552a_1757629322.jpg\",\"uploads\\/products\\/product_11_68c34b8a467e2_1757629322.jpg\",\"uploads\\/products\\/product_11_68c34b8a46abd_1757629322.jpg\"]', 'active', '2025-09-11 22:22:02', '2025-09-11 22:22:33', 0.00, 0, 'Nice product', 19, '2025-09-11 22:22:33', 'approved'),
(43, 12, 'Cabbage', 'Order your fresh cabbages today from us.', 10.00, 122, 'Vegetables', '[\"uploads\\/products\\/product_12_68c35c0247b21_1757633538.webp\",\"uploads\\/products\\/product_12_68c35c0247dc8_1757633538.webp\",\"uploads\\/products\\/product_12_68c35c02480b7_1757633538.jpg\"]', 'active', '2025-09-11 23:32:18', '2025-09-11 23:44:41', 0.00, 0, 'Good', 19, '2025-09-11 23:44:41', 'approved'),
(44, 13, 'Live Poultry', 'We deliver live chickens to your destination within Ghana.', 30.00, 80, 'Meat', '[\"uploads\\/products\\/product_13_68c35c52ef24c_1757633618.jpg\",\"uploads\\/products\\/product_13_68c35c52ef72d_1757633618.jpg\",\"uploads\\/products\\/product_13_68c35c52ef941_1757633618.jpg\"]', 'active', '2025-09-11 23:33:38', '2025-09-11 23:44:32', 0.00, 0, 'Good', 19, '2025-09-11 23:44:32', 'approved'),
(45, 14, 'Crocker Fish', 'We sell crocker fish to buyers within Greater Accra and Kumasi.', 24.00, 430, 'Fish', '[\"uploads\\/products\\/product_14_68c35d88465df_1757633928.jpg\",\"uploads\\/products\\/product_14_68c35d8846aa6_1757633928.jpg\",\"uploads\\/products\\/product_14_68c35d8846df1_1757633928.jpg\"]', 'active', '2025-09-11 23:38:48', '2025-09-11 23:44:24', 0.00, 0, 'Good', 19, '2025-09-11 23:44:24', 'approved'),
(46, 15, 'Banana', 'Buy delicious banana from our shop.', 5.00, 300, 'Fruits', '[\"uploads\\/products\\/product_15_68c35de42ba55_1757634020.webp\",\"uploads\\/products\\/product_15_68c35de42c074_1757634020.jpeg\",\"uploads\\/products\\/product_15_68c35de42c56e_1757634020.jpg\"]', 'active', '2025-09-11 23:40:20', '2025-09-11 23:44:15', 0.00, 0, 'Good', 19, '2025-09-11 23:44:15', 'approved'),
(47, 18, 'Beans', 'We sell assorted beans. Order today and taste the quality produce we have.', 10.00, 240, 'Vegetables', '[\"uploads\\/products\\/product_18_68c35e47bd8c8_1757634119.jpg\",\"uploads\\/products\\/product_18_68c35e47bde77_1757634119.jpg\",\"uploads\\/products\\/product_18_68c35e47be358_1757634119.jpg\"]', 'active', '2025-09-11 23:41:59', '2025-09-11 23:44:07', 0.00, 0, 'Good', 19, '2025-09-11 23:44:07', 'approved');

-- --------------------------------------------------------

--
-- Table structure for table `product_images`
--

CREATE TABLE `product_images` (
  `id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `image_path` varchar(255) NOT NULL,
  `is_primary` tinyint(1) DEFAULT 0,
  `display_order` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `product_images`
--

INSERT INTO `product_images` (`id`, `product_id`, `image_path`, `is_primary`, `display_order`, `created_at`) VALUES
(1, 9, 'uploads/products/product_9_1753987462_0.jpg', 1, 1, '2025-07-31 18:44:22'),
(2, 9, 'uploads/products/product_9_1753987462_1.jpg', 0, 2, '2025-07-31 18:44:22'),
(3, 9, 'uploads/products/product_9_1753987462_2.jpg', 0, 3, '2025-07-31 18:44:22'),
(8, 4, 'uploads/products/product_4_1753987959_0.jpg', 1, 1, '2025-07-31 18:52:39'),
(9, 4, 'uploads/products/product_4_1753987959_1.jpg', 0, 2, '2025-07-31 18:52:39'),
(10, 4, 'uploads/products/product_4_1753987959_2.jpg', 0, 3, '2025-07-31 18:52:39'),
(11, 6, 'uploads/products/product_6_1753988764_0.jpg', 1, 1, '2025-07-31 19:06:04'),
(12, 6, 'uploads/products/product_6_1753988779_0.jpg', 0, 2, '2025-07-31 19:06:19');

-- --------------------------------------------------------

--
-- Table structure for table `reviews`
--

CREATE TABLE `reviews` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `rating` int(1) NOT NULL CHECK (`rating` >= 1 and `rating` <= 5),
  `review_text` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `reviews`
--

INSERT INTO `reviews` (`id`, `user_id`, `product_id`, `order_id`, `rating`, `review_text`, `created_at`, `updated_at`) VALUES
(1, 3, 31, 39, 5, 'He was a great farmer to be honest.', '2025-08-29 17:11:25', '2025-08-29 17:11:40'),
(2, 17, 28, 40, 5, 'The cheese was very nice to me', '2025-09-01 14:20:45', '2025-09-01 14:20:45');

-- --------------------------------------------------------

--
-- Table structure for table `seller_ratings`
--

CREATE TABLE `seller_ratings` (
  `id` int(11) NOT NULL,
  `seller_id` int(11) NOT NULL,
  `average_rating` decimal(3,2) NOT NULL DEFAULT 0.00,
  `total_reviews` int(11) NOT NULL DEFAULT 0,
  `last_updated` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `seller_ratings`
--

INSERT INTO `seller_ratings` (`id`, `seller_id`, `average_rating`, `total_reviews`, `last_updated`) VALUES
(1, 15, 5.00, 1, '2025-08-29 17:11:40'),
(3, 13, 5.00, 1, '2025-09-01 14:20:45');

-- --------------------------------------------------------

--
-- Table structure for table `transactions`
--

CREATE TABLE `transactions` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `reference` varchar(255) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `status` enum('pending','success','failed','cancelled') DEFAULT 'pending',
  `paystack_response` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `transactions`
--

INSERT INTO `transactions` (`id`, `order_id`, `reference`, `amount`, `status`, `paystack_response`, `created_at`, `updated_at`) VALUES
(1, 29, 'order_29_1756164793', 87.00, 'success', '{\"id\":5274650999,\"domain\":\"test\",\"status\":\"success\",\"reference\":\"order_29_1756164793\",\"receipt_number\":\"10101\",\"amount\":8700,\"message\":null,\"gateway_response\":\"Approved\",\"paid_at\":\"2025-08-25T23:33:22.000Z\",\"created_at\":\"2025-08-25T23:33:13.000Z\",\"channel\":\"mobile_money\",\"currency\":\"GHS\",\"ip_address\":\"102.176.94.40\",\"metadata\":{\"order_id\":\"29\",\"custom_fields\":[{\"display_name\":\"Order ID\",\"variable_name\":\"order_id\",\"value\":\"29\"}],\"referrer\":\"http:\\/\\/localhost\\/\"},\"log\":{\"start_time\":1756164798,\"time_spent\":5,\"attempts\":1,\"errors\":0,\"success\":false,\"mobile\":false,\"input\":[],\"history\":[{\"type\":\"action\",\"message\":\"Attempted to pay with mobile money\",\"time\":5}]},\"fees\":170,\"fees_split\":null,\"authorization\":{\"authorization_code\":\"AUTH_gciakdsew4\",\"bin\":\"055XXX\",\"last4\":\"X987\",\"exp_month\":\"12\",\"exp_year\":\"9999\",\"channel\":\"mobile_money\",\"card_type\":\"\",\"bank\":\"MTN\",\"country_code\":\"GH\",\"brand\":\"Mtn\",\"reusable\":false,\"signature\":null,\"account_name\":null,\"mobile_money_number\":\"0551234987\",\"receiver_bank_account_number\":null,\"receiver_bank\":null},\"customer\":{\"id\":301786085,\"first_name\":null,\"last_name\":null,\"email\":\"userjerry@gmail.com\",\"customer_code\":\"CUS_f6s371q88l0iwua\",\"phone\":null,\"metadata\":null,\"risk_action\":\"default\",\"international_format_phone\":null},\"plan\":null,\"split\":[],\"order_id\":null,\"paidAt\":\"2025-08-25T23:33:22.000Z\",\"createdAt\":\"2025-08-25T23:33:13.000Z\",\"requested_amount\":8700,\"pos_transaction_data\":null,\"source\":null,\"fees_breakdown\":null,\"connect\":null,\"transaction_date\":\"2025-08-25T23:33:13.000Z\",\"plan_object\":[],\"subaccount\":[]}', '2025-08-25 23:33:14', '2025-08-25 23:33:29'),
(2, 30, 'order_30_1756164899', 80.00, 'success', '{\"id\":5274652236,\"domain\":\"test\",\"status\":\"success\",\"reference\":\"order_30_1756164899\",\"receipt_number\":null,\"amount\":8000,\"message\":\"test-3ds\",\"gateway_response\":\"[Test] Approved\",\"paid_at\":\"2025-08-25T23:35:16.000Z\",\"created_at\":\"2025-08-25T23:34:59.000Z\",\"channel\":\"card\",\"currency\":\"GHS\",\"ip_address\":\"102.176.94.40\",\"metadata\":{\"order_id\":\"30\",\"custom_fields\":[{\"display_name\":\"Order ID\",\"variable_name\":\"order_id\",\"value\":\"30\"}],\"referrer\":\"http:\\/\\/localhost\\/\"},\"log\":{\"start_time\":1756164904,\"time_spent\":13,\"attempts\":1,\"errors\":0,\"success\":true,\"mobile\":false,\"input\":[],\"history\":[{\"type\":\"action\",\"message\":\"Set payment method to: card\",\"time\":2},{\"type\":\"action\",\"message\":\"Attempted to pay with card\",\"time\":10},{\"type\":\"auth\",\"message\":\"Authentication Required: 3DS\",\"time\":10},{\"type\":\"action\",\"message\":\"Third-party authentication window opened\",\"time\":12},{\"type\":\"success\",\"message\":\"Successfully paid with card\",\"time\":13}]},\"fees\":156,\"fees_split\":null,\"authorization\":{\"authorization_code\":\"AUTH_5vtc82hcnj\",\"bin\":\"408408\",\"last4\":\"0409\",\"exp_month\":\"01\",\"exp_year\":\"2030\",\"channel\":\"card\",\"card_type\":\"visa \",\"bank\":\"TEST BANK\",\"country_code\":\"GH\",\"brand\":\"visa\",\"reusable\":true,\"signature\":\"SIG_OP9GOpoMcN5Se82RjjIk\",\"account_name\":null,\"receiver_bank_account_number\":null,\"receiver_bank\":null},\"customer\":{\"id\":301786085,\"first_name\":null,\"last_name\":null,\"email\":\"userjerry@gmail.com\",\"customer_code\":\"CUS_f6s371q88l0iwua\",\"phone\":null,\"metadata\":null,\"risk_action\":\"default\",\"international_format_phone\":null},\"plan\":null,\"split\":[],\"order_id\":null,\"paidAt\":\"2025-08-25T23:35:16.000Z\",\"createdAt\":\"2025-08-25T23:34:59.000Z\",\"requested_amount\":8000,\"pos_transaction_data\":null,\"source\":null,\"fees_breakdown\":null,\"connect\":null,\"transaction_date\":\"2025-08-25T23:34:59.000Z\",\"plan_object\":[],\"subaccount\":[]}', '2025-08-25 23:35:00', '2025-08-25 23:35:19'),
(3, 31, 'order_31_1756165534', 46.00, 'success', '{\"id\":5274660329,\"domain\":\"test\",\"status\":\"success\",\"reference\":\"order_31_1756165534\",\"receipt_number\":\"10101\",\"amount\":4600,\"message\":null,\"gateway_response\":\"Approved\",\"paid_at\":\"2025-08-25T23:45:45.000Z\",\"created_at\":\"2025-08-25T23:45:34.000Z\",\"channel\":\"mobile_money\",\"currency\":\"GHS\",\"ip_address\":\"102.176.94.40\",\"metadata\":{\"order_id\":\"31\",\"custom_fields\":[{\"display_name\":\"Order ID\",\"variable_name\":\"order_id\",\"value\":\"31\"}],\"referrer\":\"http:\\/\\/localhost\\/\"},\"log\":{\"start_time\":1756165538,\"time_spent\":8,\"attempts\":1,\"errors\":0,\"success\":false,\"mobile\":false,\"input\":[],\"history\":[{\"type\":\"action\",\"message\":\"Set payment method to: mobile_money\",\"time\":3},{\"type\":\"action\",\"message\":\"Attempted to pay with mobile money\",\"time\":8}]},\"fees\":90,\"fees_split\":null,\"authorization\":{\"authorization_code\":\"AUTH_rkqwbvritj\",\"bin\":\"055XXX\",\"last4\":\"X987\",\"exp_month\":\"12\",\"exp_year\":\"9999\",\"channel\":\"mobile_money\",\"card_type\":\"\",\"bank\":\"Vodafone\",\"country_code\":\"GH\",\"brand\":\"Vodafone\",\"reusable\":false,\"signature\":null,\"account_name\":null,\"mobile_money_number\":\"0551234987\",\"receiver_bank_account_number\":null,\"receiver_bank\":null},\"customer\":{\"id\":301786085,\"first_name\":null,\"last_name\":null,\"email\":\"userjerry@gmail.com\",\"customer_code\":\"CUS_f6s371q88l0iwua\",\"phone\":null,\"metadata\":null,\"risk_action\":\"default\",\"international_format_phone\":null},\"plan\":null,\"split\":[],\"order_id\":null,\"paidAt\":\"2025-08-25T23:45:45.000Z\",\"createdAt\":\"2025-08-25T23:45:34.000Z\",\"requested_amount\":4600,\"pos_transaction_data\":null,\"source\":null,\"fees_breakdown\":null,\"connect\":null,\"transaction_date\":\"2025-08-25T23:45:34.000Z\",\"plan_object\":[],\"subaccount\":[]}', '2025-08-25 23:45:35', '2025-08-25 23:45:52'),
(4, 32, 'order_32_1756165661', 80.00, 'pending', '{\"authorization_url\":\"https:\\/\\/checkout.paystack.com\\/1qgqsbl4j6hbhpd\",\"access_code\":\"1qgqsbl4j6hbhpd\",\"reference\":\"order_32_1756165661\"}', '2025-08-25 23:47:42', '2025-08-25 23:47:42'),
(5, 32, 'order_32_1756166063', 80.00, 'success', '{\"id\":5274667288,\"domain\":\"test\",\"status\":\"success\",\"reference\":\"order_32_1756166063\",\"receipt_number\":\"10101\",\"amount\":8000,\"message\":null,\"gateway_response\":\"Approved\",\"paid_at\":\"2025-08-25T23:55:55.000Z\",\"created_at\":\"2025-08-25T23:54:22.000Z\",\"channel\":\"mobile_money\",\"currency\":\"GHS\",\"ip_address\":\"102.176.94.40\",\"metadata\":{\"order_id\":\"32\",\"custom_fields\":[{\"display_name\":\"Order ID\",\"variable_name\":\"order_id\",\"value\":\"32\"}],\"referrer\":\"http:\\/\\/localhost\\/\"},\"log\":{\"start_time\":1756166067,\"time_spent\":88,\"attempts\":1,\"errors\":0,\"success\":false,\"mobile\":false,\"input\":[],\"history\":[{\"type\":\"action\",\"message\":\"Attempted to pay with mobile money\",\"time\":88}]},\"fees\":156,\"fees_split\":null,\"authorization\":{\"authorization_code\":\"AUTH_wp3hnu3a2r\",\"bin\":\"055XXX\",\"last4\":\"X987\",\"exp_month\":\"12\",\"exp_year\":\"9999\",\"channel\":\"mobile_money\",\"card_type\":\"\",\"bank\":\"MTN\",\"country_code\":\"GH\",\"brand\":\"Mtn\",\"reusable\":false,\"signature\":null,\"account_name\":null,\"mobile_money_number\":\"0551234987\",\"receiver_bank_account_number\":null,\"receiver_bank\":null},\"customer\":{\"id\":301786085,\"first_name\":null,\"last_name\":null,\"email\":\"userjerry@gmail.com\",\"customer_code\":\"CUS_f6s371q88l0iwua\",\"phone\":null,\"metadata\":null,\"risk_action\":\"default\",\"international_format_phone\":null},\"plan\":null,\"split\":[],\"order_id\":null,\"paidAt\":\"2025-08-25T23:55:55.000Z\",\"createdAt\":\"2025-08-25T23:54:22.000Z\",\"requested_amount\":8000,\"pos_transaction_data\":null,\"source\":null,\"fees_breakdown\":null,\"connect\":null,\"transaction_date\":\"2025-08-25T23:54:22.000Z\",\"plan_object\":[],\"subaccount\":[]}', '2025-08-25 23:54:23', '2025-08-25 23:56:00'),
(6, 33, 'order_33_1756166198', 46.00, 'success', '{\"id\":5274669104,\"domain\":\"test\",\"status\":\"success\",\"reference\":\"order_33_1756166198\",\"receipt_number\":null,\"amount\":4600,\"message\":\"test-3ds\",\"gateway_response\":\"[Test] Approved\",\"paid_at\":\"2025-08-25T23:56:52.000Z\",\"created_at\":\"2025-08-25T23:56:38.000Z\",\"channel\":\"card\",\"currency\":\"GHS\",\"ip_address\":\"102.176.94.40\",\"metadata\":{\"order_id\":\"33\",\"custom_fields\":[{\"display_name\":\"Order ID\",\"variable_name\":\"order_id\",\"value\":\"33\"}],\"referrer\":\"http:\\/\\/localhost\\/\"},\"log\":{\"start_time\":1756166202,\"time_spent\":11,\"attempts\":1,\"errors\":0,\"success\":true,\"mobile\":false,\"input\":[],\"history\":[{\"type\":\"action\",\"message\":\"Set payment method to: card\",\"time\":5},{\"type\":\"action\",\"message\":\"Attempted to pay with card\",\"time\":8},{\"type\":\"auth\",\"message\":\"Authentication Required: 3DS\",\"time\":9},{\"type\":\"action\",\"message\":\"Third-party authentication window opened\",\"time\":10},{\"type\":\"success\",\"message\":\"Successfully paid with card\",\"time\":11}]},\"fees\":90,\"fees_split\":null,\"authorization\":{\"authorization_code\":\"AUTH_b5ub8txkel\",\"bin\":\"408408\",\"last4\":\"0409\",\"exp_month\":\"01\",\"exp_year\":\"2030\",\"channel\":\"card\",\"card_type\":\"visa \",\"bank\":\"TEST BANK\",\"country_code\":\"GH\",\"brand\":\"visa\",\"reusable\":true,\"signature\":\"SIG_OP9GOpoMcN5Se82RjjIk\",\"account_name\":null,\"receiver_bank_account_number\":null,\"receiver_bank\":null},\"customer\":{\"id\":301786085,\"first_name\":null,\"last_name\":null,\"email\":\"userjerry@gmail.com\",\"customer_code\":\"CUS_f6s371q88l0iwua\",\"phone\":null,\"metadata\":null,\"risk_action\":\"default\",\"international_format_phone\":null},\"plan\":null,\"split\":[],\"order_id\":null,\"paidAt\":\"2025-08-25T23:56:52.000Z\",\"createdAt\":\"2025-08-25T23:56:38.000Z\",\"requested_amount\":4600,\"pos_transaction_data\":null,\"source\":null,\"fees_breakdown\":null,\"connect\":null,\"transaction_date\":\"2025-08-25T23:56:38.000Z\",\"plan_object\":[],\"subaccount\":[]}', '2025-08-25 23:56:39', '2025-08-25 23:56:55'),
(7, 34, 'order_34_1756167193', 77.00, 'success', '{\"id\":5274686355,\"domain\":\"test\",\"status\":\"success\",\"reference\":\"order_34_1756167193\",\"receipt_number\":\"10101\",\"amount\":7700,\"message\":null,\"gateway_response\":\"Approved\",\"paid_at\":\"2025-08-26T00:13:24.000Z\",\"created_at\":\"2025-08-26T00:13:13.000Z\",\"channel\":\"mobile_money\",\"currency\":\"GHS\",\"ip_address\":\"102.176.94.40\",\"metadata\":{\"order_id\":\"34\",\"custom_fields\":[{\"display_name\":\"Order ID\",\"variable_name\":\"order_id\",\"value\":\"34\"}],\"referrer\":\"http:\\/\\/localhost\\/\"},\"log\":{\"start_time\":1756167198,\"time_spent\":6,\"attempts\":1,\"errors\":0,\"success\":false,\"mobile\":false,\"input\":[],\"history\":[{\"type\":\"action\",\"message\":\"Set payment method to: mobile_money\",\"time\":3},{\"type\":\"action\",\"message\":\"Attempted to pay with mobile money\",\"time\":6}]},\"fees\":151,\"fees_split\":null,\"authorization\":{\"authorization_code\":\"AUTH_4s607w57jw\",\"bin\":\"055XXX\",\"last4\":\"X987\",\"exp_month\":\"12\",\"exp_year\":\"9999\",\"channel\":\"mobile_money\",\"card_type\":\"\",\"bank\":\"MTN\",\"country_code\":\"GH\",\"brand\":\"Mtn\",\"reusable\":false,\"signature\":null,\"account_name\":null,\"mobile_money_number\":\"0551234987\",\"receiver_bank_account_number\":null,\"receiver_bank\":null},\"customer\":{\"id\":301786085,\"first_name\":null,\"last_name\":null,\"email\":\"userjerry@gmail.com\",\"customer_code\":\"CUS_f6s371q88l0iwua\",\"phone\":null,\"metadata\":null,\"risk_action\":\"default\",\"international_format_phone\":null},\"plan\":null,\"split\":[],\"order_id\":null,\"paidAt\":\"2025-08-26T00:13:24.000Z\",\"createdAt\":\"2025-08-26T00:13:13.000Z\",\"requested_amount\":7700,\"pos_transaction_data\":null,\"source\":null,\"fees_breakdown\":null,\"connect\":null,\"transaction_date\":\"2025-08-26T00:13:13.000Z\",\"plan_object\":[],\"subaccount\":[]}', '2025-08-26 00:13:14', '2025-08-26 00:13:30'),
(8, 35, 'order_35_1756401704', 171.00, 'success', '{\"id\":5283775951,\"domain\":\"test\",\"status\":\"success\",\"reference\":\"order_35_1756401704\",\"receipt_number\":\"10101\",\"amount\":17100,\"message\":null,\"gateway_response\":\"Approved\",\"paid_at\":\"2025-08-28T17:21:52.000Z\",\"created_at\":\"2025-08-28T17:21:43.000Z\",\"channel\":\"mobile_money\",\"currency\":\"GHS\",\"ip_address\":\"169.239.248.186\",\"metadata\":{\"order_id\":\"35\",\"custom_fields\":[{\"display_name\":\"Order ID\",\"variable_name\":\"order_id\",\"value\":\"35\"}],\"referrer\":\"http:\\/\\/localhost\\/\"},\"log\":{\"start_time\":1756401712,\"time_spent\":2,\"attempts\":1,\"errors\":0,\"success\":false,\"mobile\":false,\"input\":[],\"history\":[{\"type\":\"action\",\"message\":\"Attempted to pay with mobile money\",\"time\":2}]},\"fees\":334,\"fees_split\":null,\"authorization\":{\"authorization_code\":\"AUTH_t1ga881nwa\",\"bin\":\"055XXX\",\"last4\":\"X987\",\"exp_month\":\"12\",\"exp_year\":\"9999\",\"channel\":\"mobile_money\",\"card_type\":\"\",\"bank\":\"MTN\",\"country_code\":\"GH\",\"brand\":\"Mtn\",\"reusable\":false,\"signature\":null,\"account_name\":null,\"mobile_money_number\":\"0551234987\",\"receiver_bank_account_number\":null,\"receiver_bank\":null},\"customer\":{\"id\":302380506,\"first_name\":null,\"last_name\":null,\"email\":\"manjerro@gmail.com\",\"customer_code\":\"CUS_5xrrngw16dujm8e\",\"phone\":null,\"metadata\":null,\"risk_action\":\"default\",\"international_format_phone\":null},\"plan\":null,\"split\":[],\"order_id\":null,\"paidAt\":\"2025-08-28T17:21:52.000Z\",\"createdAt\":\"2025-08-28T17:21:43.000Z\",\"requested_amount\":17100,\"pos_transaction_data\":null,\"source\":null,\"fees_breakdown\":null,\"connect\":null,\"transaction_date\":\"2025-08-28T17:21:43.000Z\",\"plan_object\":[],\"subaccount\":[]}', '2025-08-28 17:21:45', '2025-08-28 17:21:58'),
(9, 36, 'order_36_1756481138', 77.00, 'success', '{\"id\":5286785552,\"domain\":\"test\",\"status\":\"success\",\"reference\":\"order_36_1756481138\",\"receipt_number\":\"10101\",\"amount\":7700,\"message\":null,\"gateway_response\":\"Approved\",\"paid_at\":\"2025-08-29T15:25:46.000Z\",\"created_at\":\"2025-08-29T15:25:37.000Z\",\"channel\":\"mobile_money\",\"currency\":\"GHS\",\"ip_address\":\"169.239.248.186\",\"metadata\":{\"order_id\":\"36\",\"custom_fields\":[{\"display_name\":\"Order ID\",\"variable_name\":\"order_id\",\"value\":\"36\"}],\"referrer\":\"http:\\/\\/localhost\\/\"},\"log\":{\"start_time\":1756481143,\"time_spent\":5,\"attempts\":1,\"errors\":0,\"success\":false,\"mobile\":false,\"input\":[],\"history\":[{\"type\":\"action\",\"message\":\"Attempted to pay with mobile money\",\"time\":5}]},\"fees\":151,\"fees_split\":null,\"authorization\":{\"authorization_code\":\"AUTH_k4ox2b3gx8\",\"bin\":\"055XXX\",\"last4\":\"X987\",\"exp_month\":\"12\",\"exp_year\":\"9999\",\"channel\":\"mobile_money\",\"card_type\":\"\",\"bank\":\"MTN\",\"country_code\":\"GH\",\"brand\":\"Mtn\",\"reusable\":false,\"signature\":null,\"account_name\":null,\"mobile_money_number\":\"0551234987\",\"receiver_bank_account_number\":null,\"receiver_bank\":null},\"customer\":{\"id\":302570690,\"first_name\":null,\"last_name\":null,\"email\":\"tilthazjerry@gmail.com\",\"customer_code\":\"CUS_nvxry8fbexj2xp6\",\"phone\":null,\"metadata\":null,\"risk_action\":\"default\",\"international_format_phone\":null},\"plan\":null,\"split\":[],\"order_id\":null,\"paidAt\":\"2025-08-29T15:25:46.000Z\",\"createdAt\":\"2025-08-29T15:25:37.000Z\",\"requested_amount\":7700,\"pos_transaction_data\":null,\"source\":null,\"fees_breakdown\":null,\"connect\":null,\"transaction_date\":\"2025-08-29T15:25:37.000Z\",\"plan_object\":[],\"subaccount\":[]}', '2025-08-29 15:25:39', '2025-08-29 15:25:56'),
(10, 37, 'order_37_1756482388', 58.00, 'success', '{\"id\":5286824667,\"domain\":\"test\",\"status\":\"success\",\"reference\":\"order_37_1756482388\",\"receipt_number\":null,\"amount\":5800,\"message\":null,\"gateway_response\":\"Successful\",\"paid_at\":\"2025-08-29T15:46:39.000Z\",\"created_at\":\"2025-08-29T15:46:26.000Z\",\"channel\":\"card\",\"currency\":\"GHS\",\"ip_address\":\"169.239.248.186\",\"metadata\":{\"order_id\":\"37\",\"custom_fields\":[{\"display_name\":\"Order ID\",\"variable_name\":\"order_id\",\"value\":\"37\"}],\"referrer\":\"http:\\/\\/localhost\\/\"},\"log\":{\"start_time\":1756482393,\"time_spent\":9,\"attempts\":1,\"errors\":0,\"success\":true,\"mobile\":false,\"input\":[],\"history\":[{\"type\":\"action\",\"message\":\"Set payment method to: card\",\"time\":2},{\"type\":\"action\",\"message\":\"Attempted to pay with card\",\"time\":8},{\"type\":\"success\",\"message\":\"Successfully paid with card\",\"time\":9}]},\"fees\":114,\"fees_split\":null,\"authorization\":{\"authorization_code\":\"AUTH_m5xx1q8x27\",\"bin\":\"408408\",\"last4\":\"4081\",\"exp_month\":\"12\",\"exp_year\":\"2030\",\"channel\":\"card\",\"card_type\":\"visa \",\"bank\":\"TEST BANK\",\"country_code\":\"GH\",\"brand\":\"visa\",\"reusable\":true,\"signature\":\"SIG_eabvNO8UM4zui0tRDbnB\",\"account_name\":null,\"receiver_bank_account_number\":null,\"receiver_bank\":null},\"customer\":{\"id\":302570690,\"first_name\":null,\"last_name\":null,\"email\":\"tilthazjerry@gmail.com\",\"customer_code\":\"CUS_nvxry8fbexj2xp6\",\"phone\":null,\"metadata\":null,\"risk_action\":\"default\",\"international_format_phone\":null},\"plan\":null,\"split\":[],\"order_id\":null,\"paidAt\":\"2025-08-29T15:46:39.000Z\",\"createdAt\":\"2025-08-29T15:46:26.000Z\",\"requested_amount\":5800,\"pos_transaction_data\":null,\"source\":null,\"fees_breakdown\":null,\"connect\":null,\"transaction_date\":\"2025-08-29T15:46:26.000Z\",\"plan_object\":[],\"subaccount\":[]}', '2025-08-29 15:46:29', '2025-08-29 15:46:43'),
(11, 38, 'order_38_1756482705', 34.00, 'success', '{\"id\":5286835308,\"domain\":\"test\",\"status\":\"success\",\"reference\":\"order_38_1756482705\",\"receipt_number\":null,\"amount\":3400,\"message\":null,\"gateway_response\":\"Successful\",\"paid_at\":\"2025-08-29T15:51:49.000Z\",\"created_at\":\"2025-08-29T15:51:43.000Z\",\"channel\":\"card\",\"currency\":\"GHS\",\"ip_address\":\"169.239.248.186\",\"metadata\":{\"order_id\":\"38\",\"custom_fields\":[{\"display_name\":\"Order ID\",\"variable_name\":\"order_id\",\"value\":\"38\"}],\"referrer\":\"http:\\/\\/localhost\\/\"},\"log\":{\"start_time\":1756482709,\"time_spent\":3,\"attempts\":1,\"errors\":0,\"success\":true,\"mobile\":false,\"input\":[],\"history\":[{\"type\":\"action\",\"message\":\"Attempted to pay with card\",\"time\":3},{\"type\":\"success\",\"message\":\"Successfully paid with card\",\"time\":3}]},\"fees\":67,\"fees_split\":null,\"authorization\":{\"authorization_code\":\"AUTH_79twiutdqo\",\"bin\":\"408408\",\"last4\":\"4081\",\"exp_month\":\"12\",\"exp_year\":\"2030\",\"channel\":\"card\",\"card_type\":\"visa \",\"bank\":\"TEST BANK\",\"country_code\":\"GH\",\"brand\":\"visa\",\"reusable\":true,\"signature\":\"SIG_eabvNO8UM4zui0tRDbnB\",\"account_name\":null,\"receiver_bank_account_number\":null,\"receiver_bank\":null},\"customer\":{\"id\":302570690,\"first_name\":null,\"last_name\":null,\"email\":\"tilthazjerry@gmail.com\",\"customer_code\":\"CUS_nvxry8fbexj2xp6\",\"phone\":null,\"metadata\":null,\"risk_action\":\"default\",\"international_format_phone\":null},\"plan\":null,\"split\":[],\"order_id\":null,\"paidAt\":\"2025-08-29T15:51:49.000Z\",\"createdAt\":\"2025-08-29T15:51:43.000Z\",\"requested_amount\":3400,\"pos_transaction_data\":null,\"source\":null,\"fees_breakdown\":null,\"connect\":null,\"transaction_date\":\"2025-08-29T15:51:43.000Z\",\"plan_object\":[],\"subaccount\":[]}', '2025-08-29 15:51:46', '2025-08-29 15:51:54'),
(12, 39, 'order_39_1756487270', 124.00, 'success', '{\"id\":5287023089,\"domain\":\"test\",\"status\":\"success\",\"reference\":\"order_39_1756487270\",\"receipt_number\":null,\"amount\":12400,\"message\":null,\"gateway_response\":\"Successful\",\"paid_at\":\"2025-08-29T17:07:55.000Z\",\"created_at\":\"2025-08-29T17:07:48.000Z\",\"channel\":\"card\",\"currency\":\"GHS\",\"ip_address\":\"169.239.248.186\",\"metadata\":{\"order_id\":\"39\",\"custom_fields\":[{\"display_name\":\"Order ID\",\"variable_name\":\"order_id\",\"value\":\"39\"}],\"referrer\":\"http:\\/\\/localhost\\/\"},\"log\":{\"start_time\":1756487274,\"time_spent\":3,\"attempts\":1,\"errors\":0,\"success\":true,\"mobile\":false,\"input\":[],\"history\":[{\"type\":\"action\",\"message\":\"Attempted to pay with card\",\"time\":3},{\"type\":\"success\",\"message\":\"Successfully paid with card\",\"time\":3}]},\"fees\":242,\"fees_split\":null,\"authorization\":{\"authorization_code\":\"AUTH_kep8x62y6z\",\"bin\":\"408408\",\"last4\":\"4081\",\"exp_month\":\"12\",\"exp_year\":\"2030\",\"channel\":\"card\",\"card_type\":\"visa \",\"bank\":\"TEST BANK\",\"country_code\":\"GH\",\"brand\":\"visa\",\"reusable\":true,\"signature\":\"SIG_eabvNO8UM4zui0tRDbnB\",\"account_name\":null,\"receiver_bank_account_number\":null,\"receiver_bank\":null},\"customer\":{\"id\":302570690,\"first_name\":null,\"last_name\":null,\"email\":\"tilthazjerry@gmail.com\",\"customer_code\":\"CUS_nvxry8fbexj2xp6\",\"phone\":null,\"metadata\":null,\"risk_action\":\"default\",\"international_format_phone\":null},\"plan\":null,\"split\":[],\"order_id\":null,\"paidAt\":\"2025-08-29T17:07:55.000Z\",\"createdAt\":\"2025-08-29T17:07:48.000Z\",\"requested_amount\":12400,\"pos_transaction_data\":null,\"source\":null,\"fees_breakdown\":null,\"connect\":null,\"transaction_date\":\"2025-08-29T17:07:48.000Z\",\"plan_object\":[],\"subaccount\":[]}', '2025-08-29 17:07:50', '2025-08-29 17:07:59'),
(13, 40, 'order_40_1756736099', 226.00, 'success', '{\"id\":5296400066,\"domain\":\"test\",\"status\":\"success\",\"reference\":\"order_40_1756736099\",\"receipt_number\":null,\"amount\":22600,\"message\":null,\"gateway_response\":\"Successful\",\"paid_at\":\"2025-09-01T14:15:31.000Z\",\"created_at\":\"2025-09-01T14:14:59.000Z\",\"channel\":\"card\",\"currency\":\"GHS\",\"ip_address\":\"154.161.143.183\",\"metadata\":{\"order_id\":\"40\",\"custom_fields\":[{\"display_name\":\"Order ID\",\"variable_name\":\"order_id\",\"value\":\"40\"}],\"referrer\":\"http:\\/\\/localhost\\/\"},\"log\":{\"start_time\":1756736104,\"time_spent\":28,\"attempts\":1,\"errors\":0,\"success\":true,\"mobile\":false,\"input\":[],\"history\":[{\"type\":\"action\",\"message\":\"Set payment method to: mobile_money\",\"time\":21},{\"type\":\"action\",\"message\":\"Set payment method to: card\",\"time\":23},{\"type\":\"action\",\"message\":\"Attempted to pay with card\",\"time\":28},{\"type\":\"success\",\"message\":\"Successfully paid with card\",\"time\":28}]},\"fees\":441,\"fees_split\":null,\"authorization\":{\"authorization_code\":\"AUTH_kpqe5p9oy2\",\"bin\":\"408408\",\"last4\":\"4081\",\"exp_month\":\"12\",\"exp_year\":\"2030\",\"channel\":\"card\",\"card_type\":\"visa \",\"bank\":\"TEST BANK\",\"country_code\":\"GH\",\"brand\":\"visa\",\"reusable\":true,\"signature\":\"SIG_eabvNO8UM4zui0tRDbnB\",\"account_name\":null,\"receiver_bank_account_number\":null,\"receiver_bank\":null},\"customer\":{\"id\":303147464,\"first_name\":null,\"last_name\":null,\"email\":\"udoekwerejerry@gmail.com\",\"customer_code\":\"CUS_quvnb1jbec6js8w\",\"phone\":null,\"metadata\":null,\"risk_action\":\"default\",\"international_format_phone\":null},\"plan\":null,\"split\":[],\"order_id\":null,\"paidAt\":\"2025-09-01T14:15:31.000Z\",\"createdAt\":\"2025-09-01T14:14:59.000Z\",\"requested_amount\":22600,\"pos_transaction_data\":null,\"source\":null,\"fees_breakdown\":null,\"connect\":null,\"transaction_date\":\"2025-09-01T14:14:59.000Z\",\"plan_object\":[],\"subaccount\":[]}', '2025-09-01 14:15:00', '2025-09-01 14:15:34'),
(14, 41, 'order_41_1757432706', 97.00, 'success', '{\"id\":5321213288,\"domain\":\"test\",\"status\":\"success\",\"reference\":\"order_41_1757432706\",\"receipt_number\":\"10101\",\"amount\":9700,\"message\":null,\"gateway_response\":\"Approved\",\"paid_at\":\"2025-09-09T15:45:39.000Z\",\"created_at\":\"2025-09-09T15:45:07.000Z\",\"channel\":\"mobile_money\",\"currency\":\"GHS\",\"ip_address\":\"41.215.165.233\",\"metadata\":{\"order_id\":\"41\",\"custom_fields\":[{\"display_name\":\"Order ID\",\"variable_name\":\"order_id\",\"value\":\"41\"}],\"referrer\":\"http:\\/\\/localhost\\/\"},\"log\":{\"start_time\":1757432713,\"time_spent\":25,\"attempts\":1,\"errors\":0,\"success\":false,\"mobile\":false,\"input\":[],\"history\":[{\"type\":\"action\",\"message\":\"Set payment method to: mobile_money\",\"time\":3},{\"type\":\"action\",\"message\":\"Set payment method to: card\",\"time\":4},{\"type\":\"action\",\"message\":\"Set payment method to: mobile_money\",\"time\":7},{\"type\":\"action\",\"message\":\"Attempted to pay with mobile money\",\"time\":25}]},\"fees\":190,\"fees_split\":null,\"authorization\":{\"authorization_code\":\"AUTH_qnhp4rffky\",\"bin\":\"055XXX\",\"last4\":\"X987\",\"exp_month\":\"12\",\"exp_year\":\"9999\",\"channel\":\"mobile_money\",\"card_type\":\"\",\"bank\":\"MTN\",\"country_code\":\"GH\",\"brand\":\"Mtn\",\"reusable\":false,\"signature\":null,\"account_name\":null,\"mobile_money_number\":\"0551234987\",\"receiver_bank_account_number\":null,\"receiver_bank\":null},\"customer\":{\"id\":302570690,\"first_name\":null,\"last_name\":null,\"email\":\"tilthazjerry@gmail.com\",\"customer_code\":\"CUS_nvxry8fbexj2xp6\",\"phone\":null,\"metadata\":null,\"risk_action\":\"default\",\"international_format_phone\":null},\"plan\":null,\"split\":[],\"order_id\":null,\"paidAt\":\"2025-09-09T15:45:39.000Z\",\"createdAt\":\"2025-09-09T15:45:07.000Z\",\"requested_amount\":9700,\"pos_transaction_data\":null,\"source\":null,\"fees_breakdown\":null,\"connect\":null,\"transaction_date\":\"2025-09-09T15:45:07.000Z\",\"plan_object\":[],\"subaccount\":[]}', '2025-09-09 15:45:07', '2025-09-09 15:45:45'),
(15, 42, 'order_42_1757502934', 132.00, 'success', '{\"id\":5323471034,\"domain\":\"test\",\"status\":\"success\",\"reference\":\"order_42_1757502934\",\"receipt_number\":\"10101\",\"amount\":13200,\"message\":null,\"gateway_response\":\"Approved\",\"paid_at\":\"2025-09-10T11:15:50.000Z\",\"created_at\":\"2025-09-10T11:15:35.000Z\",\"channel\":\"mobile_money\",\"currency\":\"GHS\",\"ip_address\":\"154.161.142.146\",\"metadata\":{\"order_id\":\"42\",\"custom_fields\":[{\"display_name\":\"Order ID\",\"variable_name\":\"order_id\",\"value\":\"42\"}],\"referrer\":\"http:\\/\\/localhost\\/\"},\"log\":{\"start_time\":1757502939,\"time_spent\":10,\"attempts\":1,\"errors\":0,\"success\":false,\"mobile\":false,\"input\":[],\"history\":[{\"type\":\"action\",\"message\":\"Set payment method to: card\",\"time\":3},{\"type\":\"action\",\"message\":\"Set payment method to: mobile_money\",\"time\":5},{\"type\":\"action\",\"message\":\"Attempted to pay with mobile money\",\"time\":10}]},\"fees\":258,\"fees_split\":null,\"authorization\":{\"authorization_code\":\"AUTH_gsi24f24da\",\"bin\":\"055XXX\",\"last4\":\"X987\",\"exp_month\":\"12\",\"exp_year\":\"9999\",\"channel\":\"mobile_money\",\"card_type\":\"\",\"bank\":\"MTN\",\"country_code\":\"GH\",\"brand\":\"Mtn\",\"reusable\":false,\"signature\":null,\"account_name\":null,\"mobile_money_number\":\"0551234987\",\"receiver_bank_account_number\":null,\"receiver_bank\":null},\"customer\":{\"id\":304956391,\"first_name\":null,\"last_name\":null,\"email\":\"johnmichaelson@gmail.com\",\"customer_code\":\"CUS_nu2gxcl49mbv1ob\",\"phone\":null,\"metadata\":null,\"risk_action\":\"default\",\"international_format_phone\":null},\"plan\":null,\"split\":[],\"order_id\":null,\"paidAt\":\"2025-09-10T11:15:50.000Z\",\"createdAt\":\"2025-09-10T11:15:35.000Z\",\"requested_amount\":13200,\"pos_transaction_data\":null,\"source\":null,\"fees_breakdown\":null,\"connect\":null,\"transaction_date\":\"2025-09-10T11:15:35.000Z\",\"plan_object\":[],\"subaccount\":[]}', '2025-09-10 11:15:35', '2025-09-10 11:15:54'),
(16, 43, 'order_43_1757511353', 56.00, 'success', '{\"id\":5323950242,\"domain\":\"test\",\"status\":\"success\",\"reference\":\"order_43_1757511353\",\"receipt_number\":\"10101\",\"amount\":5600,\"message\":null,\"gateway_response\":\"Approved\",\"paid_at\":\"2025-09-10T13:36:03.000Z\",\"created_at\":\"2025-09-10T13:35:53.000Z\",\"channel\":\"mobile_money\",\"currency\":\"GHS\",\"ip_address\":\"169.239.248.186\",\"metadata\":{\"order_id\":\"43\",\"custom_fields\":[{\"display_name\":\"Order ID\",\"variable_name\":\"order_id\",\"value\":\"43\"}],\"referrer\":\"http:\\/\\/localhost\\/\"},\"log\":{\"start_time\":1757511359,\"time_spent\":3,\"attempts\":1,\"errors\":0,\"success\":false,\"mobile\":false,\"input\":[],\"history\":[{\"type\":\"action\",\"message\":\"Attempted to pay with mobile money\",\"time\":3}]},\"fees\":110,\"fees_split\":null,\"authorization\":{\"authorization_code\":\"AUTH_s9m1iq1vpf\",\"bin\":\"055XXX\",\"last4\":\"X987\",\"exp_month\":\"12\",\"exp_year\":\"9999\",\"channel\":\"mobile_money\",\"card_type\":\"\",\"bank\":\"MTN\",\"country_code\":\"GH\",\"brand\":\"Mtn\",\"reusable\":false,\"signature\":null,\"account_name\":null,\"mobile_money_number\":\"0551234987\",\"receiver_bank_account_number\":null,\"receiver_bank\":null},\"customer\":{\"id\":304956391,\"first_name\":null,\"last_name\":null,\"email\":\"johnmichaelson@gmail.com\",\"customer_code\":\"CUS_nu2gxcl49mbv1ob\",\"phone\":null,\"metadata\":null,\"risk_action\":\"default\",\"international_format_phone\":null},\"plan\":null,\"split\":[],\"order_id\":null,\"paidAt\":\"2025-09-10T13:36:03.000Z\",\"createdAt\":\"2025-09-10T13:35:53.000Z\",\"requested_amount\":5600,\"pos_transaction_data\":null,\"source\":null,\"fees_breakdown\":null,\"connect\":null,\"transaction_date\":\"2025-09-10T13:35:53.000Z\",\"plan_object\":[],\"subaccount\":[]}', '2025-09-10 13:35:53', '2025-09-10 13:36:08'),
(17, 44, 'order_44_1757519469', 35.00, 'success', '{\"id\":5324246324,\"domain\":\"test\",\"status\":\"success\",\"reference\":\"order_44_1757519469\",\"receipt_number\":\"10101\",\"amount\":3500,\"message\":null,\"gateway_response\":\"Approved\",\"paid_at\":\"2025-09-10T15:51:20.000Z\",\"created_at\":\"2025-09-10T15:51:09.000Z\",\"channel\":\"mobile_money\",\"currency\":\"GHS\",\"ip_address\":\"169.239.248.186\",\"metadata\":{\"order_id\":\"44\",\"custom_fields\":[{\"display_name\":\"Order ID\",\"variable_name\":\"order_id\",\"value\":\"44\"}],\"referrer\":\"http:\\/\\/localhost\\/\"},\"log\":{\"start_time\":1757519475,\"time_spent\":5,\"attempts\":1,\"errors\":0,\"success\":false,\"mobile\":false,\"input\":[],\"history\":[{\"type\":\"action\",\"message\":\"Attempted to pay with mobile money\",\"time\":5}]},\"fees\":69,\"fees_split\":null,\"authorization\":{\"authorization_code\":\"AUTH_ze14zl8m3w\",\"bin\":\"055XXX\",\"last4\":\"X987\",\"exp_month\":\"12\",\"exp_year\":\"9999\",\"channel\":\"mobile_money\",\"card_type\":\"\",\"bank\":\"MTN\",\"country_code\":\"GH\",\"brand\":\"Mtn\",\"reusable\":false,\"signature\":null,\"account_name\":null,\"mobile_money_number\":\"0551234987\",\"receiver_bank_account_number\":null,\"receiver_bank\":null},\"customer\":{\"id\":305014680,\"first_name\":null,\"last_name\":null,\"email\":\"janesarfo@gmail.com\",\"customer_code\":\"CUS_xos62nk3cy2oir8\",\"phone\":null,\"metadata\":null,\"risk_action\":\"default\",\"international_format_phone\":null},\"plan\":null,\"split\":[],\"order_id\":null,\"paidAt\":\"2025-09-10T15:51:20.000Z\",\"createdAt\":\"2025-09-10T15:51:09.000Z\",\"requested_amount\":3500,\"pos_transaction_data\":null,\"source\":null,\"fees_breakdown\":null,\"connect\":null,\"transaction_date\":\"2025-09-10T15:51:09.000Z\",\"plan_object\":[],\"subaccount\":[]}', '2025-09-10 15:51:09', '2025-09-10 15:51:26'),
(18, 45, 'order_45_1757614006', 16.00, 'success', '{\"id\":5327365597,\"domain\":\"test\",\"status\":\"success\",\"reference\":\"order_45_1757614006\",\"receipt_number\":\"10101\",\"amount\":1600,\"message\":null,\"gateway_response\":\"Approved\",\"paid_at\":\"2025-09-11T18:07:49.000Z\",\"created_at\":\"2025-09-11T18:06:46.000Z\",\"channel\":\"mobile_money\",\"currency\":\"GHS\",\"ip_address\":\"169.239.248.186\",\"metadata\":{\"order_id\":\"45\",\"custom_fields\":[{\"display_name\":\"Order ID\",\"variable_name\":\"order_id\",\"value\":\"45\"}],\"referrer\":\"http:\\/\\/localhost\\/\"},\"log\":{\"start_time\":1757614011,\"time_spent\":59,\"attempts\":1,\"errors\":0,\"success\":false,\"mobile\":false,\"input\":[],\"history\":[{\"type\":\"action\",\"message\":\"Attempted to pay with mobile money\",\"time\":59}]},\"fees\":32,\"fees_split\":null,\"authorization\":{\"authorization_code\":\"AUTH_9s9mziwigs\",\"bin\":\"055XXX\",\"last4\":\"X987\",\"exp_month\":\"12\",\"exp_year\":\"9999\",\"channel\":\"mobile_money\",\"card_type\":\"\",\"bank\":\"MTN\",\"country_code\":\"GH\",\"brand\":\"Mtn\",\"reusable\":false,\"signature\":null,\"account_name\":null,\"mobile_money_number\":\"0551234987\",\"receiver_bank_account_number\":null,\"receiver_bank\":null},\"customer\":{\"id\":302570690,\"first_name\":null,\"last_name\":null,\"email\":\"tilthazjerry@gmail.com\",\"customer_code\":\"CUS_nvxry8fbexj2xp6\",\"phone\":null,\"metadata\":null,\"risk_action\":\"default\",\"international_format_phone\":null},\"plan\":null,\"split\":[],\"order_id\":null,\"paidAt\":\"2025-09-11T18:07:49.000Z\",\"createdAt\":\"2025-09-11T18:06:46.000Z\",\"requested_amount\":1600,\"pos_transaction_data\":null,\"source\":null,\"fees_breakdown\":null,\"connect\":null,\"transaction_date\":\"2025-09-11T18:06:46.000Z\",\"plan_object\":[],\"subaccount\":[]}', '2025-09-11 18:06:46', '2025-09-11 18:07:54'),
(19, 46, 'order_46_1757631739', 35.00, 'success', '{\"id\":5327864778,\"domain\":\"test\",\"status\":\"success\",\"reference\":\"order_46_1757631739\",\"receipt_number\":\"10101\",\"amount\":3500,\"message\":null,\"gateway_response\":\"Approved\",\"paid_at\":\"2025-09-11T23:02:25.000Z\",\"created_at\":\"2025-09-11T23:02:19.000Z\",\"channel\":\"mobile_money\",\"currency\":\"GHS\",\"ip_address\":\"41.204.44.141\",\"metadata\":{\"order_id\":\"46\",\"custom_fields\":[{\"display_name\":\"Order ID\",\"variable_name\":\"order_id\",\"value\":\"46\"}],\"referrer\":\"http:\\/\\/localhost\\/\"},\"log\":{\"start_time\":1757631743,\"time_spent\":2,\"attempts\":1,\"errors\":0,\"success\":false,\"mobile\":false,\"input\":[],\"history\":[{\"type\":\"action\",\"message\":\"Attempted to pay with mobile money\",\"time\":2}]},\"fees\":69,\"fees_split\":null,\"authorization\":{\"authorization_code\":\"AUTH_osg2jnjwqo\",\"bin\":\"055XXX\",\"last4\":\"X987\",\"exp_month\":\"12\",\"exp_year\":\"9999\",\"channel\":\"mobile_money\",\"card_type\":\"\",\"bank\":\"MTN\",\"country_code\":\"GH\",\"brand\":\"Mtn\",\"reusable\":false,\"signature\":null,\"account_name\":null,\"mobile_money_number\":\"0551234987\",\"receiver_bank_account_number\":null,\"receiver_bank\":null},\"customer\":{\"id\":305014680,\"first_name\":null,\"last_name\":null,\"email\":\"janesarfo@gmail.com\",\"customer_code\":\"CUS_xos62nk3cy2oir8\",\"phone\":null,\"metadata\":null,\"risk_action\":\"default\",\"international_format_phone\":null},\"plan\":null,\"split\":[],\"order_id\":null,\"paidAt\":\"2025-09-11T23:02:25.000Z\",\"createdAt\":\"2025-09-11T23:02:19.000Z\",\"requested_amount\":3500,\"pos_transaction_data\":null,\"source\":null,\"fees_breakdown\":null,\"connect\":null,\"transaction_date\":\"2025-09-11T23:02:19.000Z\",\"plan_object\":[],\"subaccount\":[]}', '2025-09-11 23:02:19', '2025-09-11 23:02:29');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `first_name` varchar(50) NOT NULL,
  `last_name` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `location` varchar(100) DEFAULT NULL,
  `profile_image` varchar(255) DEFAULT NULL,
  `password_hash` varchar(255) NOT NULL,
  `city` varchar(50) NOT NULL,
  `region` varchar(50) NOT NULL,
  `address` text NOT NULL,
  `user_type` enum('buyer','seller','admin') NOT NULL DEFAULT 'buyer',
  `farm_name` varchar(100) DEFAULT NULL,
  `business_type` enum('individual','cooperative','company') DEFAULT NULL,
  `description` text DEFAULT NULL,
  `terms_accepted` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `is_active` tinyint(1) DEFAULT 1,
  `mobile_money_phone` varchar(20) DEFAULT NULL,
  `mobile_money_provider` varchar(50) DEFAULT NULL,
  `mobile_money_account_name` varchar(100) DEFAULT NULL,
  `bank_account_number` varchar(50) DEFAULT NULL,
  `bank_name` varchar(100) DEFAULT NULL,
  `bank_account_holder` varchar(100) DEFAULT NULL,
  `average_rating` decimal(3,2) NOT NULL DEFAULT 0.00,
  `total_reviews` int(11) NOT NULL DEFAULT 0,
  `suspension_reason` text DEFAULT NULL,
  `suspended_by` int(11) DEFAULT NULL,
  `suspended_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `first_name`, `last_name`, `email`, `phone`, `location`, `profile_image`, `password_hash`, `city`, `region`, `address`, `user_type`, `farm_name`, `business_type`, `description`, `terms_accepted`, `created_at`, `updated_at`, `is_active`, `mobile_money_phone`, `mobile_money_provider`, `mobile_money_account_name`, `bank_account_number`, `bank_name`, `bank_account_holder`, `average_rating`, `total_reviews`, `suspension_reason`, `suspended_by`, `suspended_at`) VALUES
(1, 'cee', 'kay', 'ck@mail.com', '0540000000', 'Ahimota strt,23', NULL, '$2y$10$a7BDHZap58UViec5OKNyUuK/LtQG4pxBPi5tl8vT8t8GqcvwQOUYu', 'metrocity', 'metroregion', 'address1 ta 80 strt road 3', 'buyer', 'Eggfarm', 'individual', 'more descriptive text', 1, '2025-06-24 18:05:14', '2025-06-28 15:22:28', 1, NULL, NULL, NULL, NULL, NULL, NULL, 0.00, 0, NULL, NULL, NULL),
(2, 'Jerry', 'Jay', 'jerry@mail.com', '0540000000', 'city, region', NULL, '$2y$10$2D1xWq6RTHXP0lnPhUFRfeWblBkASugDs52miKbV4aMcvdLdj0V6e', 'city', 'region', 'address1', 'buyer', NULL, NULL, NULL, 1, '2025-06-24 18:55:45', '2025-08-28 17:10:56', 1, NULL, NULL, NULL, NULL, NULL, NULL, 0.00, 0, NULL, NULL, NULL),
(3, 'Jerry', 'Udoekwere', 'tilthazjerry@gmail.com', '0922035892', 'Accra', 'profile_3_1753985302.jpg', '$2y$10$bB5NesKWCaThz60F8.Pa6eu/TutcCU2ynHfDcZchNnFIBj4ykVc0q', 'Accra', 'Greater Accra', 'Opposite CBG Abeka, Tesano', 'buyer', NULL, NULL, 'I am the newest creator on the planet so follow me.', 1, '2025-07-29 17:41:54', '2025-08-29 16:15:20', 1, 'KzIzMzg5MzIzODkx', 'MTN', 'Magnus Monday', 'MTI0Mjc4MTI0', 'Stanbic Bank Ghana', 'Magnus Monday', 0.00, 0, NULL, NULL, NULL),
(4, 'Man', 'Jerro', 'manjerro@gmail.com', '0293034231', 'Accra', NULL, '$2y$10$ACP6bcODZFyr3UhUONeqTuzhgCrfUR4y1RF34X8SXT8EMhNlLqqIq', 'Accra', 'Greater Accra', 'Opposite CBG Abeka, Tesano', 'buyer', NULL, NULL, 'I\'m a new seller on the platform.', 1, '2025-07-30 14:50:11', '2025-08-25 21:03:01', 1, NULL, NULL, NULL, NULL, NULL, NULL, 0.00, 0, NULL, NULL, NULL),
(5, 'maxwell', 'jerro', 'maxwelljerro@gmail.com', '2903233492', 'Accra, Greater Accra', NULL, '$2y$10$gFIY7IG4w4di90hEl9iMme/YRFCrd/RomUajHwZVBJ8U3tGm.vETy', 'Accra', 'Greater Accra', 'Opposite CBG Abeka, Tesano', 'buyer', NULL, NULL, NULL, 1, '2025-07-30 15:00:41', '2025-08-28 17:10:56', 1, NULL, NULL, NULL, NULL, NULL, NULL, 0.00, 0, NULL, NULL, NULL),
(6, 'user', 'jerry', 'userjerry@gmail.com', '0912312838', 'Tema Community 25, Accra', NULL, '$2y$10$LR4tPbGmDYowIUJeFGs2fuLMEAbkDg9AjS8X3n.pqcc9yx9PaHkZK', 'Accra', 'Greater Accra', 'Opposite CBG Abeka, Tesano', 'buyer', NULL, NULL, 'I am one of the first users of the platform.', 1, '2025-07-30 20:06:47', '2025-08-25 21:04:02', 1, NULL, NULL, NULL, NULL, NULL, NULL, 0.00, 0, NULL, NULL, NULL),
(7, 'Kweku', 'Edward', 'kwekuedward@gmail.com', '0243820982', 'Accra, Central Region', NULL, '$2y$10$enbG2ljhdOadsYbR1T4rjOdwOT2snRC.Qvsk4McovJgZao240wMGq', 'Accra', 'Central Region', 'Cape Coast', 'buyer', NULL, NULL, NULL, 1, '2025-08-25 21:24:29', '2025-09-11 22:10:35', 1, 'KzIzMzA5MTI4OTIzNw==', 'MTN', 'Kweku Edwards', '', '', '', 0.00, 0, NULL, NULL, NULL),
(8, 'john', 'doe', 'johndoe@gmail.com', '0942830539', 'Accra, Greater Accra', NULL, '$2y$10$dm2nbfRzQoyjPN3bphArkO9dvZQf5FVih/DSTUp46/sN8ToDIEZ1C', 'Accra', 'Greater Accra', 'Agbogba', 'buyer', NULL, NULL, NULL, 1, '2025-08-25 21:25:21', '2025-09-11 22:14:22', 1, 'KzIzMzk4MjE3MDkxMg==', 'MTN', 'John Doe', '', '', '', 0.00, 0, NULL, NULL, NULL),
(9, 'michael', 'nana', 'michaelnana@gmail.com', '0113892391', 'Accra, Greater Accra', NULL, '$2y$10$IZg9P.PTKLtLGqJUoJmibezhZKXtexsBVWMeiK1l6UYqhejLqJwhW', 'Accra', 'Greater Accra', 'Spintex', 'buyer', NULL, NULL, NULL, 1, '2025-08-25 21:26:14', '2025-09-11 22:16:13', 1, 'KzIzMzk4Nzg5MTI0Mg==', 'Airtel', 'Michael Nana', '', '', '', 0.00, 0, NULL, NULL, NULL),
(10, 'kwame', 'eugene', 'kwameeugene@gmail.com', '0959834238', 'Accra, Greater Accra', NULL, '$2y$10$uK4sUSVldXKoQgXt8NrEqOpjdBKo53p4cuVmRnlKe.OJIAKZwIaRu', 'Accra', 'Greater Accra', 'Roman Ridge', 'buyer', NULL, NULL, NULL, 1, '2025-08-25 21:27:05', '2025-09-11 22:19:19', 1, 'KzIzMzc4MjM4OTEyMg==', 'Vodafone', 'Kwame Eugene', '', '', '', 0.00, 0, NULL, NULL, NULL),
(11, 'jane', 'sarfo', 'janesarfo@gmail.com', '0538932395', 'Accra, Greater Accra', NULL, '$2y$10$ppwsNjqHFudhjw9YLb0aDuECYDqzCXV.j41nqqJu7iKcjjdXWJ4/e', 'Accra', 'Greater Accra', 'Labadi', 'buyer', NULL, NULL, NULL, 1, '2025-08-25 21:27:55', '2025-09-10 15:53:36', 1, 'KzIzMzc2NTI5MDE2Nw==', 'MTN', 'Jane Sarfo', 'MDk0MzkyMzg5MQ==', 'Stanbic Bank Ghana', 'Jane Sarfo', 0.00, 0, NULL, NULL, NULL),
(12, 'emmanuel', 'boateng', 'emmanuelboateng@gmail.com', '0539823124', 'Accra, Greater Accra', NULL, '$2y$10$WjcVyOOnJbI8bQFaOXvTzuCdyQ2zF8LD.mkBI8E.VUGZNYs.s5PTi', 'Accra', 'Greater Accra', 'Aflao', 'buyer', NULL, NULL, NULL, 1, '2025-08-25 21:28:41', '2025-09-11 23:31:23', 1, 'KzIzMzU0ODkyMzEyOQ==', 'Vodafone', 'Emmanuel Boateng', '', '', '', 0.00, 0, NULL, NULL, NULL),
(13, 'james', 'bediako', 'jamesbediako@gmail.com', '0325389127', 'Accra, Greater Accra', NULL, '$2y$10$QAPu7CP6ZFMnFeM6NFzGG.FovEcHpgQgXnxBcFTMz4PQ7KOiiWvR2', 'Accra', 'Greater Accra', 'Circle', 'buyer', NULL, NULL, NULL, 1, '2025-08-25 21:29:57', '2025-09-11 23:32:47', 1, 'KzIzMzk4Nzg5MTI0Mg==', 'MTN', 'James Bediako', '', '', '', 5.00, 1, NULL, NULL, NULL),
(14, 'nathaniel', 'sarfo', 'nathanielsarfo@gmail.com', '0567880289', 'Accra, Greater Accra', NULL, '$2y$10$8jQiJEvdK5YkB6vAPjywnurFBpCx9PxuHJep.d9OlXAgw..jCXjM6', 'Accra', 'Greater Accra', 'Kaneshie', 'buyer', NULL, NULL, NULL, 1, '2025-08-25 21:31:00', '2025-09-11 23:37:07', 1, 'KzIzMzU0ODkyMzEyOQ==', 'Airtel', 'Nathaniel Sarfo', '', '', '', 0.00, 0, NULL, NULL, NULL),
(15, 'andrew', 'thomas', 'andrewthomas@gmail.com', '0892389239', 'Accra, Greater Accra', NULL, '$2y$10$KPrDYk1Q9o3P6DVMw9lTSe01L3dS4Tvwz0VmrX0fI8HrGmVyxdXJu', 'Accra', 'Greater Accra', 'Tse-Addo', 'buyer', NULL, NULL, NULL, 1, '2025-08-25 21:31:59', '2025-09-11 23:39:36', 1, 'KzIzMzA5MTI4OTIzNw==', 'MTN', 'Andrew Thomas', '', '', '', 5.00, 1, NULL, NULL, NULL),
(16, 'matthew', 'henry', 'matthewhenry@gmail.com', '0872389579', 'Accra, Greater Accra', NULL, '$2y$10$bucJF2uC/.eiJ0Su1dsa9u4Zyyaa2UeG.FdfxdzDXeGy//KYZpVr2', 'Accra', 'Greater Accra', 'Avenor', 'buyer', NULL, NULL, NULL, 1, '2025-08-25 21:33:49', '2025-08-28 17:10:56', 1, NULL, NULL, NULL, NULL, NULL, NULL, 0.00, 0, NULL, NULL, NULL),
(17, 'Jerry', 'Imo-Udo', 'udoekwerejerry@gmail.com', '0543317832', 'Accra, Accra', NULL, '$2y$10$pgZOBJuwYZN0wLvJaTPDv..oj.ds3FMEwV/W8xywVpzJV/qN.NJnm', 'Accra', 'Accra', 'Opposite Tse-Addo Expressway', 'buyer', NULL, NULL, 'I am a world class farmer with 20 acres of farmland.', 1, '2025-08-29 15:22:36', '2025-09-01 13:56:56', 1, '', 'MTN', '', '', '', '', 0.00, 0, NULL, NULL, NULL),
(18, 'John', 'Michaelson', 'johnmichaelson@gmail.com', '+23358923295', 'Accra, Greater Accra', NULL, '$2y$10$Uedv3f20b4LVjopyILof5uisYQ.z0YScexXqWU7cIPzXSL1mqWOsi', 'Accra', 'Greater Accra', 'Tesano', 'buyer', NULL, NULL, NULL, 1, '2025-09-10 11:09:53', '2025-09-11 23:41:00', 1, 'KzIzMzg5MzIzODkx', 'Airtel', 'John Michaelson', '', '', '', 0.00, 0, NULL, NULL, NULL),
(19, 'Admin', 'User', 'admin@farm2door.com', '0000000000', NULL, NULL, '$2y$10$Tlfuny.IA2TJ2o0iu02oyuVKQiOTQxjse7Ynf4YE4BDJwYu7rPcgq', 'Admin City', 'Admin Region', 'Admin Address', 'admin', NULL, NULL, NULL, 1, '2025-09-10 15:00:59', '2025-09-10 15:17:40', 1, NULL, NULL, NULL, NULL, NULL, NULL, 0.00, 0, NULL, NULL, NULL),
(20, 'Jerry', 'Udoekwere', 'farm2doorshopping@gmail.com', '+23323984510', NULL, NULL, '$2y$10$6ocisr.J3VuKioHxUYxr/.2f5Zz7bZXL1nue1NabSN3gSSnWymGki', 'Admin City', 'Admin Region', 'Admin Address', 'admin', NULL, NULL, NULL, 1, '2025-09-10 18:20:00', '2025-09-10 18:20:00', 1, NULL, NULL, NULL, NULL, NULL, NULL, 0.00, 0, NULL, NULL, NULL);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admin_settings`
--
ALTER TABLE `admin_settings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `setting_key` (`setting_key`),
  ADD KEY `updated_by` (`updated_by`);

--
-- Indexes for table `cart`
--
ALTER TABLE `cart`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_user_product` (`user_id`,`product_id`),
  ADD KEY `product_id` (`product_id`);

--
-- Indexes for table `favorites`
--
ALTER TABLE `favorites`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_user_product` (`user_id`,`product_id`),
  ADD KEY `product_id` (`product_id`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `order_id` (`order_id`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`),
  ADD KEY `buyer_id` (`buyer_id`),
  ADD KEY `seller_id` (`seller_id`),
  ADD KEY `idx_orders_status` (`status`),
  ADD KEY `idx_orders_buyer_id` (`buyer_id`),
  ADD KEY `idx_orders_created_at` (`created_at`);

--
-- Indexes for table `order_items`
--
ALTER TABLE `order_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_id` (`order_id`),
  ADD KEY `product_id` (`product_id`),
  ADD KEY `idx_order_items_order_id` (`order_id`),
  ADD KEY `idx_order_items_product_id` (`product_id`);

--
-- Indexes for table `order_status_logs`
--
ALTER TABLE `order_status_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_id` (`order_id`),
  ADD KEY `changed_by` (`changed_by`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `idx_average_rating` (`average_rating`);

--
-- Indexes for table `product_images`
--
ALTER TABLE `product_images`
  ADD PRIMARY KEY (`id`),
  ADD KEY `product_id` (`product_id`);

--
-- Indexes for table `reviews`
--
ALTER TABLE `reviews`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_user_product_order` (`user_id`,`product_id`,`order_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `product_id` (`product_id`),
  ADD KEY `order_id` (`order_id`),
  ADD KEY `rating` (`rating`);

--
-- Indexes for table `seller_ratings`
--
ALTER TABLE `seller_ratings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `seller_id` (`seller_id`);

--
-- Indexes for table `transactions`
--
ALTER TABLE `transactions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `reference` (`reference`),
  ADD KEY `order_id` (`order_id`),
  ADD KEY `status` (`status`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `idx_email` (`email`),
  ADD KEY `idx_user_type` (`user_type`),
  ADD KEY `idx_location` (`city`,`region`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admin_settings`
--
ALTER TABLE `admin_settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- AUTO_INCREMENT for table `cart`
--
ALTER TABLE `cart`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=98;

--
-- AUTO_INCREMENT for table `favorites`
--
ALTER TABLE `favorites`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=112;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=70;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=47;

--
-- AUTO_INCREMENT for table `order_items`
--
ALTER TABLE `order_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=37;

--
-- AUTO_INCREMENT for table `order_status_logs`
--
ALTER TABLE `order_status_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=29;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=48;

--
-- AUTO_INCREMENT for table `product_images`
--
ALTER TABLE `product_images`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `reviews`
--
ALTER TABLE `reviews`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `seller_ratings`
--
ALTER TABLE `seller_ratings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `transactions`
--
ALTER TABLE `transactions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `admin_settings`
--
ALTER TABLE `admin_settings`
  ADD CONSTRAINT `admin_settings_ibfk_1` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `cart`
--
ALTER TABLE `cart`
  ADD CONSTRAINT `cart_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `cart_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `favorites`
--
ALTER TABLE `favorites`
  ADD CONSTRAINT `favorites_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `favorites_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `notifications_ibfk_2` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `orders_ibfk_1` FOREIGN KEY (`buyer_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `orders_ibfk_2` FOREIGN KEY (`seller_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `order_items`
--
ALTER TABLE `order_items`
  ADD CONSTRAINT `order_items_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `order_items_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `order_status_logs`
--
ALTER TABLE `order_status_logs`
  ADD CONSTRAINT `order_status_logs_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `order_status_logs_ibfk_2` FOREIGN KEY (`changed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `products`
--
ALTER TABLE `products`
  ADD CONSTRAINT `products_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `product_images`
--
ALTER TABLE `product_images`
  ADD CONSTRAINT `product_images_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `reviews`
--
ALTER TABLE `reviews`
  ADD CONSTRAINT `reviews_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `reviews_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `reviews_ibfk_3` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `seller_ratings`
--
ALTER TABLE `seller_ratings`
  ADD CONSTRAINT `seller_ratings_ibfk_1` FOREIGN KEY (`seller_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `transactions`
--
ALTER TABLE `transactions`
  ADD CONSTRAINT `transactions_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
