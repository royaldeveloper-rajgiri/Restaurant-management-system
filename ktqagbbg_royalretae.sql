-- phpMyAdmin SQL Dump
-- version 5.2.2
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Jul 16, 2026 at 09:13 PM
-- Server version: 10.11.18-MariaDB
-- PHP Version: 8.4.22

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `ktqagbbg_royalretae`
--

-- --------------------------------------------------------

--
-- Table structure for table `activity_logs`
--

CREATE TABLE `activity_logs` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `action` varchar(100) NOT NULL,
  `entity_type` varchar(50) DEFAULT NULL,
  `entity_id` int(11) DEFAULT NULL,
  `details` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `activity_logs`
--

INSERT INTO `activity_logs` (`id`, `user_id`, `action`, `entity_type`, `entity_id`, `details`, `ip_address`, `user_agent`, `created_at`) VALUES
(19, 1, 'Login', 'admin', 1, 'User logged in successfully', '49.43.113.27', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Mobile Safari/537.36', '2026-06-28 18:15:42'),
(20, 1, 'Add Customer', 'customer', 5, 'Added customer: Raj Giri', '49.43.113.27', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Mobile Safari/537.36', '2026-06-28 18:16:03'),
(21, 1, 'Add Customer', 'customer', 6, 'Added customer: Raj Giri', '49.43.113.27', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Mobile Safari/537.36', '2026-06-28 18:16:07'),
(22, 1, 'Create Order', 'order', 1, 'Created order ORD-2026-0001', '49.43.113.27', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Mobile Safari/537.36', '2026-06-28 18:16:35'),
(23, 1, 'Update Kitchen Item', 'order_item', 1, 'Status changed to Preparing', '49.43.113.27', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Mobile Safari/537.36', '2026-06-28 18:16:42'),
(24, 1, 'Update Kitchen Item', 'order_item', 1, 'Status changed to Ready', '49.43.113.27', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Mobile Safari/537.36', '2026-06-28 18:16:48'),
(25, 1, 'Login', 'admin', 1, 'User logged in successfully', '49.43.113.27', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Mobile Safari/537.36', '2026-06-28 19:38:07'),
(26, 1, 'Login', 'admin', 1, 'User logged in successfully', '49.43.113.27', 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/26.5 Safari/605.1.15', '2026-06-30 13:47:54'),
(27, 1, 'Login', 'admin', 1, 'User logged in successfully', '49.43.113.27', 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/26.5 Safari/605.1.15', '2026-07-01 06:40:46');

-- --------------------------------------------------------

--
-- Table structure for table `admins`
--

CREATE TABLE `admins` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `avatar` varchar(255) DEFAULT NULL,
  `role` enum('Super Admin','Admin','Manager','Cashier','Kitchen Staff') DEFAULT 'Admin',
  `status` enum('Active','Inactive','Suspended') DEFAULT 'Active',
  `last_login` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `admins`
--

INSERT INTO `admins` (`id`, `name`, `email`, `password`, `phone`, `avatar`, `role`, `status`, `last_login`, `created_at`, `updated_at`) VALUES
(1, 'System Administrator', 'admin@restaurant.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', NULL, NULL, 'Super Admin', 'Active', '2026-07-01 12:10:46', '2026-06-28 17:57:25', '2026-07-01 06:40:46');

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `icon` varchar(50) DEFAULT 'fa-utensils',
  `display_order` int(11) DEFAULT 0,
  `status` enum('Active','Inactive') DEFAULT 'Active',
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`id`, `name`, `description`, `icon`, `display_order`, `status`, `created_at`) VALUES
(1, 'Starters', 'Appetizers and starters', 'fa-bread-slice', 1, 'Active', '2026-06-28 17:57:26'),
(2, 'Main Course', 'Delicious main dishes', 'fa-drumstick-bite', 2, 'Active', '2026-06-28 17:57:26'),
(3, 'Desserts', 'Sweet treats', 'fa-ice-cream', 3, 'Active', '2026-06-28 17:57:26'),
(4, 'Beverages', 'Drinks and refreshments', 'fa-glass-martini', 4, 'Active', '2026-06-28 17:57:26'),
(5, 'Salads', 'Fresh and healthy salads', 'fa-leaf', 5, 'Active', '2026-06-28 17:57:26');

-- --------------------------------------------------------

--
-- Table structure for table `customers`
--

CREATE TABLE `customers` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `mobile` varchar(20) DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `loyalty_points` int(11) DEFAULT 0,
  `total_visits` int(11) DEFAULT 0,
  `last_visit` date DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `status` enum('Active','Inactive','Blocked') DEFAULT 'Active',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `customers`
--

INSERT INTO `customers` (`id`, `name`, `mobile`, `email`, `address`, `loyalty_points`, `total_visits`, `last_visit`, `notes`, `status`, `created_at`, `updated_at`) VALUES
(1, 'Alice Cooper', '98765-10001', 'alice@email.com', '123 Oak Street', 150, 5, NULL, NULL, 'Active', '2026-06-28 17:57:26', '2026-06-28 17:57:26'),
(2, 'Bob Martin', '98765-10002', 'bob@email.com', '456 Pine Avenue', 80, 3, NULL, NULL, 'Active', '2026-06-28 17:57:26', '2026-06-28 17:57:26'),
(3, 'Carol White', '98765-10003', 'carol@email.com', '789 Elm Drive', 200, 8, NULL, NULL, 'Active', '2026-06-28 17:57:26', '2026-06-28 17:57:26'),
(4, 'Daniel Lee', '98765-10004', 'daniel@email.com', '321 Maple Road', 50, 2, NULL, NULL, 'Active', '2026-06-28 17:57:26', '2026-06-28 17:57:26'),
(5, 'Raj Giri', '+918707837574', '', 'Ramachandrapuram, 1st Main Road', 0, 0, NULL, NULL, 'Active', '2026-06-28 18:16:03', '2026-06-28 18:16:03'),
(6, 'Raj Giri', '+918707837574', '', 'Ramachandrapuram, 1st Main Road', 0, 0, NULL, NULL, 'Active', '2026-06-28 18:16:07', '2026-06-28 18:16:07');

-- --------------------------------------------------------

--
-- Table structure for table `expenses`
--

CREATE TABLE `expenses` (
  `id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `category` varchar(100) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `description` text DEFAULT NULL,
  `expense_date` date NOT NULL,
  `receipt_image` varchar(255) DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `inventory`
--

CREATE TABLE `inventory` (
  `id` int(11) NOT NULL,
  `item_name` varchar(255) NOT NULL,
  `category` varchar(100) DEFAULT NULL,
  `stock` int(11) NOT NULL DEFAULT 0,
  `min_stock` int(11) NOT NULL DEFAULT 10,
  `unit` varchar(20) DEFAULT 'pcs',
  `unit_price` decimal(10,2) DEFAULT 0.00,
  `supplier` varchar(255) DEFAULT NULL,
  `supplier_phone` varchar(20) DEFAULT NULL,
  `supplier_email` varchar(255) DEFAULT NULL,
  `last_restocked` date DEFAULT NULL,
  `status` enum('In Stock','Low Stock','Out of Stock','Discontinued') DEFAULT 'In Stock',
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `inventory`
--

INSERT INTO `inventory` (`id`, `item_name`, `category`, `stock`, `min_stock`, `unit`, `unit_price`, `supplier`, `supplier_phone`, `supplier_email`, `last_restocked`, `status`, `notes`, `created_at`, `updated_at`) VALUES
(1, 'Chicken Breast', 'Meat', 50, 20, 'kg', 350.00, 'Premium Meats Co.', NULL, NULL, NULL, 'In Stock', NULL, '2026-06-28 17:57:26', '2026-06-28 17:57:26'),
(2, 'Salmon Fillet', 'Seafood', 30, 10, 'kg', 800.00, 'Ocean Fresh Ltd.', NULL, NULL, NULL, 'In Stock', NULL, '2026-06-28 17:57:26', '2026-06-28 17:57:26'),
(3, 'Mozzarella Cheese', 'Dairy', 40, 15, 'kg', 450.00, 'Dairy Best Farms', NULL, NULL, NULL, 'In Stock', NULL, '2026-06-28 17:57:26', '2026-06-28 17:57:26'),
(4, 'Tomatoes', 'Vegetables', 80, 30, 'kg', 40.00, 'Green Valley Produce', NULL, NULL, NULL, 'In Stock', NULL, '2026-06-28 17:57:26', '2026-06-28 17:57:26'),
(5, 'Basil', 'Herbs', 20, 10, 'bunch', 30.00, 'Herb Garden', NULL, NULL, NULL, 'In Stock', NULL, '2026-06-28 17:57:26', '2026-06-28 17:57:26'),
(6, 'Flour', 'Bakery', 100, 40, 'kg', 35.00, 'Grain Masters', NULL, NULL, NULL, 'In Stock', NULL, '2026-06-28 17:57:26', '2026-06-28 17:57:26'),
(7, 'Olive Oil', 'Pantry', 25, 10, 'L', 600.00, 'Mediterranean Imports', NULL, NULL, NULL, 'In Stock', NULL, '2026-06-28 17:57:26', '2026-06-28 17:57:26'),
(8, 'Coffee Beans', 'Beverages', 30, 15, 'kg', 900.00, 'Roast Masters', NULL, NULL, NULL, 'In Stock', NULL, '2026-06-28 17:57:26', '2026-06-28 17:57:26');

-- --------------------------------------------------------

--
-- Table structure for table `menu`
--

CREATE TABLE `menu` (
  `id` int(11) NOT NULL,
  `category_id` int(11) NOT NULL,
  `food_name` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `price` decimal(10,2) NOT NULL,
  `cost_price` decimal(10,2) DEFAULT 0.00,
  `image` varchar(255) DEFAULT NULL,
  `prep_time` int(11) DEFAULT 15,
  `is_vegetarian` tinyint(1) DEFAULT 0,
  `is_spicy` tinyint(1) DEFAULT 0,
  `is_featured` tinyint(1) DEFAULT 0,
  `is_bestseller` tinyint(1) DEFAULT 0,
  `status` enum('Available','Unavailable','Out of Stock') DEFAULT 'Available',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `menu`
--

INSERT INTO `menu` (`id`, `category_id`, `food_name`, `description`, `price`, `cost_price`, `image`, `prep_time`, `is_vegetarian`, `is_spicy`, `is_featured`, `is_bestseller`, `status`, `created_at`, `updated_at`) VALUES
(1, 1, 'Caesar Salad', 'Fresh romaine lettuce with Caesar dressing', 299.00, 120.00, NULL, 10, 0, 0, 1, 0, 'Available', '2026-06-28 17:57:26', '2026-06-28 17:57:26'),
(2, 1, 'Garlic Bread', 'Toasted bread with garlic butter', 149.00, 50.00, NULL, 5, 1, 0, 0, 0, 'Available', '2026-06-28 17:57:26', '2026-06-28 17:57:26'),
(3, 1, 'Bruschetta', 'Grilled bread with tomato and basil', 199.00, 80.00, NULL, 8, 1, 0, 1, 0, 'Available', '2026-06-28 17:57:26', '2026-06-28 17:57:26'),
(4, 2, 'Grilled Salmon', 'Fresh salmon with herbs and lemon', 599.00, 280.00, NULL, 20, 0, 0, 1, 0, 'Available', '2026-06-28 17:57:26', '2026-06-28 17:57:26'),
(5, 2, 'Chicken Alfredo', 'Creamy pasta with grilled chicken', 449.00, 180.00, NULL, 15, 0, 0, 0, 0, 'Available', '2026-06-28 17:57:26', '2026-06-28 17:57:26'),
(6, 2, 'Margherita Pizza', 'Classic pizza with mozzarella and basil', 349.00, 120.00, NULL, 18, 1, 0, 1, 0, 'Available', '2026-06-28 17:57:26', '2026-06-28 17:57:26'),
(7, 2, 'Beef Burger', 'Premium beef patty with fresh toppings', 399.00, 160.00, NULL, 12, 0, 0, 1, 0, 'Available', '2026-06-28 17:57:26', '2026-06-28 17:57:26'),
(8, 3, 'Chocolate Lava Cake', 'Warm chocolate cake with molten center', 249.00, 80.00, NULL, 15, 1, 0, 1, 0, 'Available', '2026-06-28 17:57:26', '2026-06-28 17:57:26'),
(9, 3, 'Tiramisu', 'Classic Italian coffee-flavored dessert', 299.00, 100.00, NULL, 5, 1, 0, 0, 0, 'Available', '2026-06-28 17:57:26', '2026-06-28 17:57:26'),
(10, 4, 'Fresh Orange Juice', 'Squeezed fresh daily', 149.00, 40.00, NULL, 2, 1, 0, 0, 0, 'Available', '2026-06-28 17:57:26', '2026-06-28 17:57:26'),
(11, 4, 'Iced Coffee', 'Cold brew with milk', 199.00, 60.00, NULL, 3, 1, 0, 1, 0, 'Available', '2026-06-28 17:57:26', '2026-06-28 17:57:26'),
(12, 5, 'Greek Salad', 'Feta cheese, olives, and fresh vegetables', 249.00, 100.00, NULL, 8, 1, 0, 0, 0, 'Available', '2026-06-28 17:57:26', '2026-06-28 17:57:26');

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `id` int(11) NOT NULL,
  `order_no` varchar(20) DEFAULT NULL,
  `customer_id` int(11) DEFAULT NULL,
  `table_id` int(11) DEFAULT NULL,
  `order_type` enum('Dine-in','Takeaway','Delivery','Online') DEFAULT 'Dine-in',
  `status` enum('Pending','Preparing','Ready','Served','Completed','Cancelled','Refunded') DEFAULT 'Pending',
  `payment_status` enum('Pending','Paid','Partial','Failed','Refunded') DEFAULT 'Pending',
  `payment_method` enum('Cash','Card','UPI','Wallet','Online','Split') DEFAULT 'Cash',
  `subtotal` decimal(10,2) DEFAULT 0.00,
  `tax` decimal(10,2) DEFAULT 0.00,
  `discount` decimal(10,2) DEFAULT 0.00,
  `discount_type` enum('Fixed','Percentage') DEFAULT 'Fixed',
  `delivery_charge` decimal(10,2) DEFAULT 0.00,
  `grand_total` decimal(10,2) DEFAULT 0.00,
  `amount_paid` decimal(10,2) DEFAULT 0.00,
  `amount_due` decimal(10,2) DEFAULT 0.00,
  `notes` text DEFAULT NULL,
  `served_by` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `orders`
--

INSERT INTO `orders` (`id`, `order_no`, `customer_id`, `table_id`, `order_type`, `status`, `payment_status`, `payment_method`, `subtotal`, `tax`, `discount`, `discount_type`, `delivery_charge`, `grand_total`, `amount_paid`, `amount_due`, `notes`, `served_by`, `created_at`, `updated_at`) VALUES
(1, 'ORD-2026-0001', 6, 3, 'Dine-in', 'Ready', 'Pending', 'Cash', 399000.00, 39900.00, 0.00, 'Fixed', 0.00, 438900.00, 0.00, 0.00, '', 1, '2026-06-28 18:16:35', '2026-06-28 18:16:42');

-- --------------------------------------------------------

--
-- Table structure for table `order_items`
--

CREATE TABLE `order_items` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `menu_id` int(11) NOT NULL,
  `qty` int(11) NOT NULL DEFAULT 1,
  `price` decimal(10,2) NOT NULL,
  `total` decimal(10,2) NOT NULL,
  `notes` text DEFAULT NULL,
  `status` enum('Pending','Preparing','Ready','Served','Cancelled') DEFAULT 'Pending',
  `prepared_by` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `order_items`
--

INSERT INTO `order_items` (`id`, `order_id`, `menu_id`, `qty`, `price`, `total`, `notes`, `status`, `prepared_by`, `created_at`, `updated_at`) VALUES
(1, 1, 7, 1000, 399.00, 399000.00, NULL, 'Ready', NULL, '2026-06-28 18:16:35', '2026-06-28 18:16:48');

-- --------------------------------------------------------

--
-- Table structure for table `payments`
--

CREATE TABLE `payments` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `payment_method` enum('Cash','Card','UPI','Wallet','Online','Split') NOT NULL,
  `transaction_id` varchar(255) DEFAULT NULL,
  `card_last4` varchar(4) DEFAULT NULL,
  `status` enum('Success','Pending','Failed','Refunded') DEFAULT 'Success',
  `notes` text DEFAULT NULL,
  `processed_by` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `plans`
--

CREATE TABLE `plans` (
  `id` int(11) NOT NULL,
  `name` varchar(50) NOT NULL,
  `max_tables` int(11) DEFAULT 10,
  `max_staff` int(11) DEFAULT 5,
  `max_menu_items` int(11) DEFAULT 50,
  `price_monthly` decimal(10,2) DEFAULT 0.00,
  `features` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `plans`
--

INSERT INTO `plans` (`id`, `name`, `max_tables`, `max_staff`, `max_menu_items`, `price_monthly`, `features`, `created_at`) VALUES
(1, 'Free', 5, 2, 20, 0.00, NULL, '2026-06-28 18:56:16'),
(2, 'Basic', 15, 5, 100, 29.99, NULL, '2026-06-28 18:56:16'),
(3, 'Premium', 50, 20, 500, 79.99, NULL, '2026-06-28 18:56:16'),
(4, 'Enterprise', 999, 999, 9999, 199.99, NULL, '2026-06-28 18:56:16');

-- --------------------------------------------------------

--
-- Table structure for table `reservations`
--

CREATE TABLE `reservations` (
  `id` int(11) NOT NULL,
  `customer_id` int(11) DEFAULT NULL,
  `table_id` int(11) DEFAULT NULL,
  `guest_name` varchar(100) NOT NULL,
  `guest_phone` varchar(20) DEFAULT NULL,
  `guest_email` varchar(255) DEFAULT NULL,
  `reservation_date` date NOT NULL,
  `reservation_time` time NOT NULL,
  `party_size` int(11) NOT NULL DEFAULT 2,
  `special_requests` text DEFAULT NULL,
  `status` enum('Confirmed','Pending','Cancelled','Completed','No-Show') DEFAULT 'Pending',
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `restaurants`
--

CREATE TABLE `restaurants` (
  `id` int(11) NOT NULL,
  `restaurant_code` varchar(50) NOT NULL,
  `restaurant_name` varchar(255) NOT NULL,
  `db_name` varchar(100) NOT NULL,
  `db_host` varchar(100) DEFAULT 'localhost',
  `db_username` varchar(100) NOT NULL,
  `db_password` varchar(255) NOT NULL,
  `admin_email` varchar(255) NOT NULL,
  `admin_password` varchar(255) NOT NULL,
  `status` enum('Active','Suspended','Deleted') DEFAULT 'Active',
  `plan` enum('Free','Basic','Premium','Enterprise') DEFAULT 'Free',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `expires_at` date DEFAULT NULL,
  `last_login` datetime DEFAULT NULL,
  `logo_path` varchar(255) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `phone` varchar(50) DEFAULT NULL,
  `timezone` varchar(50) DEFAULT 'Asia/Kolkata'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `restaurant_tables`
--

CREATE TABLE `restaurant_tables` (
  `id` int(11) NOT NULL,
  `table_no` varchar(20) NOT NULL,
  `capacity` int(11) NOT NULL DEFAULT 4,
  `location` varchar(50) DEFAULT 'Main Hall',
  `status` enum('Available','Occupied','Reserved','Cleaning','Maintenance') DEFAULT 'Available',
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `restaurant_tables`
--

INSERT INTO `restaurant_tables` (`id`, `table_no`, `capacity`, `location`, `status`, `notes`, `created_at`) VALUES
(1, 'T01', 2, 'Window', 'Available', NULL, '2026-06-28 17:57:26'),
(2, 'T02', 4, 'Window', 'Available', NULL, '2026-06-28 17:57:26'),
(3, 'T03', 4, 'Main Hall', 'Occupied', NULL, '2026-06-28 17:57:26'),
(4, 'T04', 6, 'Main Hall', 'Available', NULL, '2026-06-28 17:57:26'),
(5, 'T05', 2, 'Bar Area', 'Available', NULL, '2026-06-28 17:57:26'),
(6, 'T06', 8, 'Private Room', 'Available', NULL, '2026-06-28 17:57:26'),
(7, 'T07', 4, 'Garden', 'Available', NULL, '2026-06-28 17:57:26'),
(8, 'T08', 2, 'Garden', 'Available', NULL, '2026-06-28 17:57:26'),
(9, 'T09', 4, 'Main Hall', 'Available', NULL, '2026-06-28 17:57:26'),
(10, 'T10', 6, 'Main Hall', 'Available', NULL, '2026-06-28 17:57:26');

-- --------------------------------------------------------

--
-- Table structure for table `staff`
--

CREATE TABLE `staff` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `position` varchar(100) NOT NULL,
  `salary` decimal(10,2) DEFAULT 0.00,
  `phone` varchar(20) DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `emergency_contact` varchar(20) DEFAULT NULL,
  `emergency_name` varchar(100) DEFAULT NULL,
  `join_date` date NOT NULL,
  `leave_date` date DEFAULT NULL,
  `status` enum('Active','Inactive','On Leave','Terminated') DEFAULT 'Active',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `staff`
--

INSERT INTO `staff` (`id`, `name`, `position`, `salary`, `phone`, `email`, `address`, `emergency_contact`, `emergency_name`, `join_date`, `leave_date`, `status`, `created_at`, `updated_at`) VALUES
(1, 'John Smith', 'Head Chef', 45000.00, '98765-43210', 'john@restaurant.com', NULL, NULL, NULL, '2024-01-15', NULL, 'Active', '2026-06-28 17:57:26', '2026-06-28 17:57:26'),
(2, 'Sarah Johnson', 'Sous Chef', 32000.00, '98765-43211', 'sarah@restaurant.com', NULL, NULL, NULL, '2024-02-01', NULL, 'Active', '2026-06-28 17:57:26', '2026-06-28 17:57:26'),
(3, 'Mike Davis', 'Waiter', 22000.00, '98765-43212', 'mike@restaurant.com', NULL, NULL, NULL, '2024-03-10', NULL, 'Active', '2026-06-28 17:57:26', '2026-06-28 17:57:26'),
(4, 'Emily Brown', 'Cashier', 25000.00, '98765-43213', 'emily@restaurant.com', NULL, NULL, NULL, '2024-01-20', NULL, 'Active', '2026-06-28 17:57:26', '2026-06-28 17:57:26'),
(5, 'David Wilson', 'Kitchen Helper', 18000.00, '98765-43214', 'david@restaurant.com', NULL, NULL, NULL, '2024-04-01', NULL, 'Active', '2026-06-28 17:57:26', '2026-06-28 17:57:26');

-- --------------------------------------------------------

--
-- Table structure for table `system_settings`
--

CREATE TABLE `system_settings` (
  `id` int(11) NOT NULL,
  `restaurant_name` varchar(255) NOT NULL DEFAULT 'RestoManager',
  `restaurant_address` text DEFAULT NULL,
  `restaurant_phone` varchar(50) DEFAULT NULL,
  `restaurant_email` varchar(255) DEFAULT NULL,
  `tax_rate` decimal(5,2) DEFAULT 10.00,
  `currency` varchar(10) DEFAULT 'INR',
  `currency_symbol` varchar(10) DEFAULT '₹',
  `timezone` varchar(50) DEFAULT 'Asia/Kolkata',
  `logo_path` varchar(255) DEFAULT NULL,
  `theme_color` varchar(20) DEFAULT '#4e73df',
  `receipt_footer` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `system_settings`
--

INSERT INTO `system_settings` (`id`, `restaurant_name`, `restaurant_address`, `restaurant_phone`, `restaurant_email`, `tax_rate`, `currency`, `currency_symbol`, `timezone`, `logo_path`, `theme_color`, `receipt_footer`, `created_at`, `updated_at`) VALUES
(1, 'RestoManager', '123 Restaurant Street, Food City', '+91 98765 43210', 'info@restomanager.com', 10.00, 'INR', '₹', 'Asia/Kolkata', NULL, '#4e73df', NULL, '2026-06-28 17:57:25', '2026-06-28 17:57:25');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `activity_logs`
--
ALTER TABLE `activity_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_activity_logs_user` (`user_id`),
  ADD KEY `idx_activity_logs_created` (`created_at`);

--
-- Indexes for table `admins`
--
ALTER TABLE `admins`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `customers`
--
ALTER TABLE `customers`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_customers_name` (`name`);

--
-- Indexes for table `expenses`
--
ALTER TABLE `expenses`
  ADD PRIMARY KEY (`id`),
  ADD KEY `created_by` (`created_by`);

--
-- Indexes for table `inventory`
--
ALTER TABLE `inventory`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_inventory_status` (`status`);

--
-- Indexes for table `menu`
--
ALTER TABLE `menu`
  ADD PRIMARY KEY (`id`),
  ADD KEY `category_id` (`category_id`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `order_no` (`order_no`),
  ADD KEY `served_by` (`served_by`),
  ADD KEY `idx_orders_date` (`created_at`),
  ADD KEY `idx_orders_status` (`status`),
  ADD KEY `idx_orders_customer` (`customer_id`),
  ADD KEY `idx_orders_table` (`table_id`);

--
-- Indexes for table `order_items`
--
ALTER TABLE `order_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `prepared_by` (`prepared_by`),
  ADD KEY `idx_order_items_order` (`order_id`),
  ADD KEY `idx_order_items_menu` (`menu_id`);

--
-- Indexes for table `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `processed_by` (`processed_by`),
  ADD KEY `idx_payments_order` (`order_id`);

--
-- Indexes for table `plans`
--
ALTER TABLE `plans`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `reservations`
--
ALTER TABLE `reservations`
  ADD PRIMARY KEY (`id`),
  ADD KEY `customer_id` (`customer_id`),
  ADD KEY `table_id` (`table_id`),
  ADD KEY `created_by` (`created_by`);

--
-- Indexes for table `restaurants`
--
ALTER TABLE `restaurants`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `restaurant_code` (`restaurant_code`),
  ADD KEY `idx_code` (`restaurant_code`),
  ADD KEY `idx_status` (`status`);

--
-- Indexes for table `restaurant_tables`
--
ALTER TABLE `restaurant_tables`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `table_no` (`table_no`);

--
-- Indexes for table `staff`
--
ALTER TABLE `staff`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `system_settings`
--
ALTER TABLE `system_settings`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `activity_logs`
--
ALTER TABLE `activity_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=28;

--
-- AUTO_INCREMENT for table `admins`
--
ALTER TABLE `admins`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `customers`
--
ALTER TABLE `customers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `expenses`
--
ALTER TABLE `expenses`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `inventory`
--
ALTER TABLE `inventory`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `menu`
--
ALTER TABLE `menu`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `order_items`
--
ALTER TABLE `order_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `payments`
--
ALTER TABLE `payments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `plans`
--
ALTER TABLE `plans`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `reservations`
--
ALTER TABLE `reservations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `restaurants`
--
ALTER TABLE `restaurants`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `restaurant_tables`
--
ALTER TABLE `restaurant_tables`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `staff`
--
ALTER TABLE `staff`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `system_settings`
--
ALTER TABLE `system_settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `activity_logs`
--
ALTER TABLE `activity_logs`
  ADD CONSTRAINT `activity_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `admins` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `expenses`
--
ALTER TABLE `expenses`
  ADD CONSTRAINT `expenses_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `admins` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `menu`
--
ALTER TABLE `menu`
  ADD CONSTRAINT `menu_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `orders_ibfk_1` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `orders_ibfk_2` FOREIGN KEY (`table_id`) REFERENCES `restaurant_tables` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `orders_ibfk_3` FOREIGN KEY (`served_by`) REFERENCES `admins` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `order_items`
--
ALTER TABLE `order_items`
  ADD CONSTRAINT `order_items_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `order_items_ibfk_2` FOREIGN KEY (`menu_id`) REFERENCES `menu` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `order_items_ibfk_3` FOREIGN KEY (`prepared_by`) REFERENCES `staff` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `payments_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `payments_ibfk_2` FOREIGN KEY (`processed_by`) REFERENCES `admins` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `reservations`
--
ALTER TABLE `reservations`
  ADD CONSTRAINT `reservations_ibfk_1` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `reservations_ibfk_2` FOREIGN KEY (`table_id`) REFERENCES `restaurant_tables` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `reservations_ibfk_3` FOREIGN KEY (`created_by`) REFERENCES `admins` (`id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
