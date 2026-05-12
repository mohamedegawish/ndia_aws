-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Apr 17, 2026 at 03:12 AM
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
-- Database: `ndia`
--

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`id`, `name`) VALUES
(1, 'ألبان'),
(2, 'صناعة الماكينات'),
(8, 'تصنيع الرخام والجرانيت');

-- --------------------------------------------------------

--
-- Table structure for table `category_attributes`
--

CREATE TABLE `category_attributes` (
  `id` int(11) NOT NULL,
  `category_id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `category_attributes`
--

INSERT INTO `category_attributes` (`id`, `category_id`, `name`) VALUES
(1, 1, 'weight'),
(2, 2, 'نوع الماكينة');

-- --------------------------------------------------------

--
-- Table structure for table `companies`
--

CREATE TABLE `companies` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `field_of_work` varchar(255) NOT NULL,
  `description` text NOT NULL,
  `year_founded` int(11) NOT NULL,
  `founder` varchar(255) NOT NULL,
  `website` varchar(255) DEFAULT NULL,
  `facebook_page` varchar(255) DEFAULT NULL,
  `location` text NOT NULL,
  `logoName` varchar(255) DEFAULT NULL,
  `category_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `companies`
--

INSERT INTO `companies` (`id`, `name`, `field_of_work`, `description`, `year_founded`, `founder`, `website`, `facebook_page`, `location`, `logoName`, `category_id`) VALUES
(1, 'الدمياطي', 'منتجات ألبان', 'تأسست شركة الدمياطي لمنتجات الألبان عام 2000 م...', 2000, 'aldomiaty', '', '', '\r\nالمنطقه الصناعيه الاولي قطعه ٢٥/٢٢ , دمياط الجديدة, جمهورية مصر العربية', 'logo-aldomitaty-circle-2024.png', 1),
(2, 'هيلب جروب', 'المبيدات والكيماويات الزراعية', 'تُعد مجموعة شركاتنا من الروّاد في مجال تصنيع المبيدات...', 1993, 'Mr. A. R. Samahy', NULL, NULL, '-', '../../storage/img/elhelb-logo.jpg', 1),
(3, 'شومان', 'صناعة الماكينات', 'صناعة الماكينات - قطع الغيار - الفيلم الزراعي...', 2000, 'عبدالحميد علي شومان', NULL, NULL, '-', '1744992139_347813405_1114812289226997_5112542408977309963_n.jpg', 2),
(15, 'ريما ايجيبتو', 'صناعة الماكينات', 'صناعة الماكينات - قطع الغيار - الفيلم الزراعي...', 2000, 'اسامه حفيلة', NULL, NULL, '-', 'images (1).jpeg', 8),
(17, 'Katilo', 'منتجات ألبان', 'مرحبا بكم في متجر قتيلو أونلاين منتجات صحية امنة Welcome to Katilo Store', 2020, 'Katilo', 'https://www.katilo.net/', 'https://www.facebook.com/Katilo1910/', 'https://maps.app.goo.gl/2ZMyMoo1YbVKgPEA6', 'katilio.jpg', 1);

-- --------------------------------------------------------

--
-- Table structure for table `company_admins`
--

CREATE TABLE `company_admins` (
  `id` int(11) NOT NULL,
  `company_id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `title` varchar(255) NOT NULL,
  `phone_number` varchar(15) NOT NULL,
  `email` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `company_admins`
--

INSERT INTO `company_admins` (`id`, `company_id`, `name`, `title`, `phone_number`, `email`, `password`) VALUES
(1, 3, 'عبدالحميد علي شومان', 'شومان', '01030555437', 'shoman@gmail.com', '10101010'),
(2, 1, 'Aldomiaty', 'Aldomiaty', '01007056015', 'aldomiaty@gmail.com', '10101010'),
(3, 15, 'rema', 'rema', '01007056015', 'rema@gmail.com', '10101010'),
(4, 17, 'محمد جاويش', 'جاويش', '01007056015', 'businessgawish@gmail.com', '10101010');

-- --------------------------------------------------------

--
-- Table structure for table `customer_orders`
--

CREATE TABLE `customer_orders` (
  `orderId` int(11) NOT NULL,
  `customerId` int(11) DEFAULT NULL,
  `productId` int(11) DEFAULT NULL,
  `status` enum('pending','assigned','on_the_way','delivered') DEFAULT 'pending',
  `order_date` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `drivers`
--

CREATE TABLE `drivers` (
  `driver_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `vehicle_type` varchar(50) DEFAULT NULL,
  `license_number` varchar(50) DEFAULT NULL,
  `phone_number` varchar(20) DEFAULT NULL,
  `current_lat` decimal(10,8) DEFAULT NULL,
  `current_lng` decimal(11,8) DEFAULT NULL,
  `last_location_update` timestamp NULL DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `driver_assignments`
--

CREATE TABLE `driver_assignments` (
  `assignment_id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `driver_id` int(11) DEFAULT NULL,
  `assigned_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `pickup_time` datetime DEFAULT NULL,
  `delivery_time` datetime DEFAULT NULL,
  `completed_at` timestamp NULL DEFAULT NULL,
  `status` enum('active','completed','cancelled') DEFAULT 'active'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `driver_assignments`
--

INSERT INTO `driver_assignments` (`assignment_id`, `order_id`, `driver_id`, `assigned_at`, `pickup_time`, `delivery_time`, `completed_at`, `status`) VALUES
(1, 5, NULL, '2025-04-19 04:13:22', NULL, NULL, NULL, 'active'),
(2, 6, NULL, '2025-04-19 04:19:08', NULL, NULL, NULL, 'active'),
(3, 7, NULL, '2025-04-19 04:50:22', NULL, NULL, NULL, 'active'),
(4, 8, NULL, '2025-04-19 08:13:40', NULL, NULL, NULL, 'active');

-- --------------------------------------------------------

--
-- Table structure for table `driver_locations`
--

CREATE TABLE `driver_locations` (
  `location_id` int(11) NOT NULL,
  `driver_id` int(11) NOT NULL,
  `latitude` decimal(10,8) NOT NULL,
  `longitude` decimal(11,8) NOT NULL,
  `timestamp` timestamp NOT NULL DEFAULT current_timestamp(),
  `assignment_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `driver_orders`
--

CREATE TABLE `driver_orders` (
  `orderId` int(11) NOT NULL,
  `driverId` int(11) DEFAULT NULL,
  `pickup_time` datetime DEFAULT NULL,
  `delivery_time` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `factories`
--

CREATE TABLE `factories` (
  `id` int(11) NOT NULL,
  `name` varchar(100) DEFAULT NULL,
  `companyID` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `company_id` int(11) NOT NULL,
  `photo_name` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `factories`
--

INSERT INTO `factories` (`id`, `name`, `companyID`, `created_at`, `company_id`, `photo_name`) VALUES
(1, 'الدمياطي', 1, '2025-04-18 23:31:14', 1, 'factory_1745019074.png'),
(2, 'لابينيو', 1, '2025-04-18 23:43:30', 1, 'factory_1745019810.jpg'),
(3, 'مصنع تصنيع الماكينات وقطع الغيار shouman machinery', 3, '2025-04-18 23:50:08', 3, 'factory_1745020208.png'),
(4, 'مصنع تصنيع ماكينات للتدريب المهني و المدارس الصناعية maxtrusion', 3, '2025-04-18 23:51:54', 3, 'factory_1745020314.jpeg'),
(5, 'مصنع مستلزمات الزراعات المحمية والعزل والتبطين', 3, '2025-04-18 23:53:45', 3, 'factory_1745020425.jpeg'),
(6, 'مصنع التعبئية والتغليف', 3, '2025-04-18 23:54:06', 3, 'factory_1745020446.jpeg');

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `order_id` int(11) NOT NULL,
  `customer_id` int(11) NOT NULL,
  `order_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `status` enum('pending','processing','assigned','on_the_way','delivered','failed','cancelled') DEFAULT 'pending',
  `total_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `tracking_code` varchar(20) NOT NULL,
  `shipping_street` varchar(255) NOT NULL DEFAULT '',
  `shipping_city` varchar(100) NOT NULL DEFAULT '',
  `shipping_lat` decimal(10,8) DEFAULT NULL,
  `shipping_lng` decimal(11,8) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `orders`
--

INSERT INTO `orders` (`order_id`, `customer_id`, `order_date`, `status`, `total_amount`, `tracking_code`, `shipping_street`, `shipping_city`, `shipping_lat`, `shipping_lng`) VALUES
(1, 1, '2025-04-19 03:38:25', 'pending', 60.00, 'ORD1-FCC9', '', '', NULL, NULL),
(2, 1, '2025-04-19 03:45:35', 'pending', 10000.00, 'ORD2-2DEC', '', '', NULL, NULL),
(3, 1, '2025-04-19 04:00:28', 'pending', 10000.00, 'ORD3-712F', '', '', NULL, NULL),
(4, 1, '2025-04-19 04:04:31', 'pending', 50000.00, 'ORD4-F168', '', '', NULL, NULL),
(5, 1, '2025-04-19 04:13:09', 'assigned', 50000.00, 'ORD5-U2CN', '', '', NULL, NULL),
(6, 1, '2025-04-19 04:18:47', 'assigned', 50000.00, 'ORD6-KMBP', '', '', NULL, NULL),
(7, 1, '2025-04-19 04:25:36', 'assigned', 10000.00, 'ORD7-4BBR', '', '', NULL, NULL),
(8, 1, '2025-04-19 08:12:48', 'assigned', 150000.00, 'ORD8-7XCJ', '', '', NULL, NULL),
(9, 1, '2025-04-19 08:34:23', 'pending', 60.00, 'ORD9-57A2', '', '', NULL, NULL),
(10, 1, '2025-04-19 08:36:59', 'pending', 75000.00, 'ORD10-JEMU', '', '', NULL, NULL),
(11, 1, '2025-04-23 00:04:36', 'pending', 510.00, 'ORD11-N0I3', '', '', NULL, NULL),
(12, 1, '2025-04-23 00:41:52', 'pending', 1020.00, 'ORD12-FPCR', '', '', NULL, NULL),
(13, 1, '2025-04-23 00:42:11', 'pending', 1000.00, 'ORD13-DESP', '', '', NULL, NULL),
(14, 1, '2025-04-23 00:42:45', 'pending', 3000.00, 'ORD14-PG1P', '', '', NULL, NULL),
(15, 1, '2025-04-23 01:38:35', 'pending', 4510.00, 'ORD15-E1UJ', '', '', NULL, NULL),
(16, 1, '2025-04-23 03:50:11', 'pending', 102050.00, 'ORD16-3YQ5', '', '', NULL, NULL),
(17, 1, '2025-04-23 13:38:15', 'pending', 20010.00, 'ORD17-2TRW', '', '', NULL, NULL),
(18, 1, '2025-04-23 13:39:28', 'pending', 5000.00, 'ORD18-Q6LL', '', '', NULL, NULL),
(19, 1, '2025-04-23 13:40:17', 'pending', 1000.00, 'ORD19-58BQ', '', '', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `order_items`
--

CREATE TABLE `order_items` (
  `item_id` int(11) NOT NULL,
  `order_id` int(11) DEFAULT NULL,
  `product_id` int(11) DEFAULT NULL,
  `quantity` int(11) NOT NULL,
  `price_at_order` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `order_items`
--

INSERT INTO `order_items` (`item_id`, `order_id`, `product_id`, `quantity`, `price_at_order`) VALUES
(1, 1, 1, 1, 50.00),
(2, 1, 2, 1, 10.00),
(3, 2, 4, 1, 10000.00),
(4, 3, 4, 1, 10000.00),
(5, 4, 5, 1, 50000.00),
(6, 5, 5, 1, 50000.00),
(7, 6, 5, 1, 50000.00),
(8, 7, 4, 1, 10000.00),
(9, 8, 5, 3, 50000.00),
(10, 9, 1, 1, 50.00),
(11, 9, 2, 1, 10.00),
(12, 10, 5, 1, 50000.00),
(13, 10, 6, 1, 25000.00),
(14, 11, 7, 1, 10.00),
(15, 11, 8, 1, 500.00),
(16, 12, 2, 2, 10.00),
(17, 12, 9, 1, 1000.00),
(18, 13, 9, 1, 1000.00),
(19, 14, 9, 3, 1000.00),
(20, 15, 2, 1, 10.00),
(21, 15, 9, 4, 1000.00),
(22, 15, 8, 1, 500.00),
(23, 16, 9, 2, 1000.00),
(24, 16, 1, 1, 50.00),
(25, 16, 5, 2, 50000.00),
(26, 16, 3, 1, 0.00),
(27, 17, 7, 1, 10.00),
(28, 17, 9, 20, 1000.00),
(29, 18, 9, 5, 1000.00),
(30, 19, 9, 1, 1000.00);

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `description` text DEFAULT NULL,
  `category_id` int(11) NOT NULL,
  `company_id` int(11) NOT NULL,
  `factory_id` int(11) DEFAULT NULL,
  `status` varchar(45) DEFAULT 'active'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`id`, `name`, `price`, `description`, `category_id`, `company_id`, `factory_id`, `status`) VALUES
(1, 'جبن قديمة', 50.00, 'جبن قديمة عالية الجودة', 1, 1, NULL, 'active'),
(2, 'جبن دمياطي (قديمة)', 10.00, 'kopkoojoijhiuh', 1, 1, NULL, 'active'),
(3, 'ماكينة انتاج الفيلم', 0.00, 'تعتمد آلات الأفلام المنفوخة لدينا على مفهوم التصميم المعياري مع مجموعة شاملة من الخيارات والوحدات الإضافية لضمان جودة المنتج وإنتاجيته المثالية', 2, 3, 4, 'active'),
(4, 'نظام طباعة', 10000.00, 'لاستكمال عملية إنتاج العبوات المرنة، نقدم أيضًا لعملائنا تقنيات طباعة مختلفة اعتمادًا على متطلباتهم المحددة', 2, 3, 4, 'active'),
(5, 'ماكينة التخريز', 50000.00, 'على الرغم من أنك بحاجة إلى إعادة تدوير نفايات الإنتاج الداخلية أو أداء وظائف إعادة التدوير إلى مصانع أخرى، لدينا حلول مناسبة لك', 2, 3, 4, 'active'),
(6, 'مقصات التقطيع واللحام', 25000.00, 'تم تصميم آلات صنع الحقائب لدينا لإنتاج أكياس عالية الجودة بجودة متسقة وتشغيل موثوق', 2, 3, 4, 'active'),
(7, 'موائد', 10.00, 'إن اختلاف أنواع منتجاتنا من الرخام والجرانيت ودقة اختيار الخامة؛ هو نتيجة لخبرتنا العريقة في مجال الرخام والجرانيت, ولاستخدامنا لأعلي تكنولوجيا في التصنيع, وكفاءة المهندسين والمصممين والفنيين - المدربين تدريب على أعلى مستوي.', 8, 15, NULL, 'active'),
(8, 'احواض', 500.00, 'احواض', 8, 15, NULL, 'active'),
(9, 'جميع انواع الرخام', 1000.00, 'يتوفر جميع انواع الرخام', 8, 15, NULL, 'active'),
(10, 'جبن براميلي إسكندراني طبعي ١٠٠٪', 99.00, 'جبن ابيض براميلي إسكندراني طبعي ١٠٠٪؜ علبه بلاستيك وزن ٢٥٠ جم', 1, 17, NULL, 'active'),
(11, 'جبن رومي طبيعي بيور سبيكه وزن 300 جم', 150.00, 'جبن رومي طبيعي ١٠٠٪؜ قطعه واحده مغلفه فاكيوم بشكل سبيكه وزنها ٣٠٠ جم', 1, 17, NULL, 'active');

-- --------------------------------------------------------

--
-- Table structure for table `product_attributes`
--

CREATE TABLE `product_attributes` (
  `id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `attribute_id` int(11) NOT NULL,
  `value` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `product_attributes`
--

INSERT INTO `product_attributes` (`id`, `product_id`, `attribute_id`, `value`) VALUES
(1, 1, 1, '500g'),
(2, 2, 1, '1kg'),
(3, 3, 2, 'ماكينة انتاج الفيلم'),
(4, 4, 2, 'ماكينة نظام طباعة'),
(5, 5, 2, 'ماكينة تخريز'),
(6, 6, 2, 'مقصات التقطيع واللحام'),
(7, 10, 1, '250'),
(8, 11, 1, '300');

-- --------------------------------------------------------

--
-- Table structure for table `product_images`
--

CREATE TABLE `product_images` (
  `id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `image_name` varchar(255) NOT NULL,
  `is_primary` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `product_images`
--

INSERT INTO `product_images` (`id`, `product_id`, `image_name`, `is_primary`) VALUES
(1, 1, '680254d36a8b9-جبن-قديمة (1).jpg', 1),
(2, 2, '6802daf66d7ba-لابينونستو.jpg', 1),
(3, 3, '6802f1ba4f84c-cns-1.jpg', 1),
(4, 4, '680304ff5c0a9-cns-2.jpg', 1),
(5, 5, '6803054b7e204-cns-3.jpg', 1),
(6, 6, '680305d8356d1-cns-5.jpg', 1),
(7, 7, '68036b738f736-table1.jpg', 1),
(8, 8, '68036baca9d9d-IMG-20250416-WA0120.jpg', 1),
(9, 9, '68036bf33105b-IMG-20250416-WA0125.jpg', 1),
(10, 10, '69e0c43a61d07-jpg.jpg', 1),
(11, 11, '69e0c4a25c3cf-Screenshot 2026-04-16 131417.png', 1);

-- --------------------------------------------------------

--
-- Table structure for table `product_subcategories`
--

CREATE TABLE `product_subcategories` (
  `product_id` int(11) NOT NULL,
  `subcategory_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `product_subcategories`
--

INSERT INTO `product_subcategories` (`product_id`, `subcategory_id`) VALUES
(1, 1),
(1, 2),
(2, 2),
(3, 3),
(4, 3),
(5, 3),
(6, 3),
(7, 3),
(8, 3),
(9, 3),
(10, 1),
(11, 1);

-- --------------------------------------------------------

--
-- Table structure for table `subcategories`
--

CREATE TABLE `subcategories` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `category_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `subcategories`
--

INSERT INTO `subcategories` (`id`, `name`, `category_id`) VALUES
(1, 'جبن', 1),
(3, 'ماكينات صناعية', 2),
(2, 'منتجات ألبان', 1),
(5, 'منتجات جبن', 1),
(4, 'موائد رخام', 8);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `name` varchar(100) DEFAULT NULL,
  `username` varchar(100) DEFAULT NULL,
  `email` varchar(50) DEFAULT NULL,
  `password` varchar(100) DEFAULT NULL,
  `role` enum('admin','Agent','customer','driver') DEFAULT 'customer',
  `phone` varchar(45) DEFAULT NULL,
  `address` varchar(45) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `username`, `email`, `password`, `role`, `phone`, `address`) VALUES
(0, 'Mohamed Yasser', 'yasser11', 'driver@gmail.com', '$2y$10$7DLDAdOUdaEGKdqKQ.t6iOMsISnhiqz7H9WLdV4O.3bEMHMWdVxGS', 'driver', NULL, NULL),
(1, 'mohamed gawish', 'businessgawish', 'businessgawish@gmail.com', '$2y$10$QEsrQBKbMA2CJ1qmIwHIdOirzT2zzNnnDkSdJnGDkP9cQ0mGdiDVi', 'customer', NULL, NULL);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `category_attributes`
--
ALTER TABLE `category_attributes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `category_id` (`category_id`);

--
-- Indexes for table `companies`
--
ALTER TABLE `companies`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `website` (`website`),
  ADD UNIQUE KEY `facebook_page` (`facebook_page`),
  ADD KEY `companies_ibfk_category` (`category_id`);

--
-- Indexes for table `company_admins`
--
ALTER TABLE `company_admins`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `company_id` (`company_id`);

--
-- Indexes for table `customer_orders`
--
ALTER TABLE `customer_orders`
  ADD PRIMARY KEY (`orderId`),
  ADD KEY `customerId` (`customerId`),
  ADD KEY `productId` (`productId`);

--
-- Indexes for table `drivers`
--
ALTER TABLE `drivers`
  ADD PRIMARY KEY (`driver_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `driver_assignments`
--
ALTER TABLE `driver_assignments`
  ADD PRIMARY KEY (`assignment_id`),
  ADD UNIQUE KEY `order_id` (`order_id`),
  ADD KEY `driver_assignments_ibfk_2` (`driver_id`),
  ADD KEY `idx_driver_assignments_status` (`status`);

--
-- Indexes for table `driver_locations`
--
ALTER TABLE `driver_locations`
  ADD PRIMARY KEY (`location_id`),
  ADD KEY `driver_id` (`driver_id`),
  ADD KEY `assignment_id` (`assignment_id`),
  ADD KEY `idx_driver_locations_timestamp` (`timestamp`);

--
-- Indexes for table `driver_orders`
--
ALTER TABLE `driver_orders`
  ADD PRIMARY KEY (`orderId`),
  ADD KEY `driverId` (`driverId`);

--
-- Indexes for table `factories`
--
ALTER TABLE `factories`
  ADD PRIMARY KEY (`id`),
  ADD KEY `companyID` (`companyID`),
  ADD KEY `factories_ibfk_11` (`company_id`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`order_id`),
  ADD UNIQUE KEY `tracking_code` (`tracking_code`),
  ADD KEY `orders_ibfk_1` (`customer_id`),
  ADD KEY `idx_orders_status` (`status`);

--
-- Indexes for table `order_items`
--
ALTER TABLE `order_items`
  ADD PRIMARY KEY (`item_id`),
  ADD KEY `order_id` (`order_id`),
  ADD KEY `product_id` (`product_id`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`),
  ADD KEY `category_id` (`category_id`),
  ADD KEY `company_id` (`company_id`),
  ADD KEY `factory_id` (`factory_id`);

--
-- Indexes for table `product_attributes`
--
ALTER TABLE `product_attributes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `product_id` (`product_id`),
  ADD KEY `attribute_id` (`attribute_id`);

--
-- Indexes for table `product_images`
--
ALTER TABLE `product_images`
  ADD PRIMARY KEY (`id`),
  ADD KEY `product_id` (`product_id`);

--
-- Indexes for table `product_subcategories`
--
ALTER TABLE `product_subcategories`
  ADD PRIMARY KEY (`product_id`,`subcategory_id`),
  ADD KEY `subcategory_id` (`subcategory_id`);

--
-- Indexes for table `subcategories`
--
ALTER TABLE `subcategories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_subcategory_name_category` (`name`,`category_id`),
  ADD KEY `category_id` (`category_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `category_attributes`
--
ALTER TABLE `category_attributes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `companies`
--
ALTER TABLE `companies`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT for table `company_admins`
--
ALTER TABLE `company_admins`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `customer_orders`
--
ALTER TABLE `customer_orders`
  MODIFY `orderId` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `drivers`
--
ALTER TABLE `drivers`
  MODIFY `driver_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `driver_assignments`
--
ALTER TABLE `driver_assignments`
  MODIFY `assignment_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `driver_locations`
--
ALTER TABLE `driver_locations`
  MODIFY `location_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `factories`
--
ALTER TABLE `factories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `order_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- AUTO_INCREMENT for table `order_items`
--
ALTER TABLE `order_items`
  MODIFY `item_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=31;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `product_attributes`
--
ALTER TABLE `product_attributes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `product_images`
--
ALTER TABLE `product_images`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `subcategories`
--
ALTER TABLE `subcategories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `category_attributes`
--
ALTER TABLE `category_attributes`
  ADD CONSTRAINT `category_attributes_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `companies`
--
ALTER TABLE `companies`
  ADD CONSTRAINT `companies_ibfk_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`);

--
-- Constraints for table `company_admins`
--
ALTER TABLE `company_admins`
  ADD CONSTRAINT `company_admins_ibfk_1` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `customer_orders`
--
ALTER TABLE `customer_orders`
  ADD CONSTRAINT `customer_orders_ibfk_1` FOREIGN KEY (`customerId`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `customer_orders_ibfk_2` FOREIGN KEY (`productId`) REFERENCES `products` (`id`);

--
-- Constraints for table `drivers`
--
ALTER TABLE `drivers`
  ADD CONSTRAINT `drivers_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `driver_assignments`
--
ALTER TABLE `driver_assignments`
  ADD CONSTRAINT `driver_assignments_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`order_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `driver_assignments_ibfk_2` FOREIGN KEY (`driver_id`) REFERENCES `drivers` (`driver_id`) ON DELETE SET NULL;

--
-- Constraints for table `driver_locations`
--
ALTER TABLE `driver_locations`
  ADD CONSTRAINT `driver_locations_ibfk_1` FOREIGN KEY (`driver_id`) REFERENCES `drivers` (`driver_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `driver_locations_ibfk_2` FOREIGN KEY (`assignment_id`) REFERENCES `driver_assignments` (`assignment_id`) ON DELETE SET NULL;

--
-- Constraints for table `driver_orders`
--
ALTER TABLE `driver_orders`
  ADD CONSTRAINT `driver_orders_ibfk_1` FOREIGN KEY (`orderId`) REFERENCES `customer_orders` (`orderId`),
  ADD CONSTRAINT `driver_orders_ibfk_2` FOREIGN KEY (`driverId`) REFERENCES `users` (`id`);

--
-- Constraints for table `factories`
--
ALTER TABLE `factories`
  ADD CONSTRAINT `factories_ibfk_1` FOREIGN KEY (`companyID`) REFERENCES `companies` (`id`),
  ADD CONSTRAINT `factories_ibfk_11` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`);

--
-- Constraints for table `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `orders_ibfk_1` FOREIGN KEY (`customer_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `order_items`
--
ALTER TABLE `order_items`
  ADD CONSTRAINT `order_items_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`order_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `order_items_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `products`
--
ALTER TABLE `products`
  ADD CONSTRAINT `products_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `products_ibfk_2` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `products_ibfk_3` FOREIGN KEY (`factory_id`) REFERENCES `factories` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `product_attributes`
--
ALTER TABLE `product_attributes`
  ADD CONSTRAINT `product_attributes_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `product_attributes_ibfk_2` FOREIGN KEY (`attribute_id`) REFERENCES `category_attributes` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `product_images`
--
ALTER TABLE `product_images`
  ADD CONSTRAINT `product_images_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `product_subcategories`
--
ALTER TABLE `product_subcategories`
  ADD CONSTRAINT `product_subcategories_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `product_subcategories_ibfk_2` FOREIGN KEY (`subcategory_id`) REFERENCES `subcategories` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `subcategories`
--
ALTER TABLE `subcategories`
  ADD CONSTRAINT `subcategories_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
