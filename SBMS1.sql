-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: May 05, 2026 at 02:53 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `sbms`
--

-- --------------------------------------------------------

--
-- Table structure for table `booking`
--

CREATE TABLE `booking` (
  `bookingID` int(11) NOT NULL,
  `bookingRef` varchar(20) NOT NULL,
  `customerID` int(11) NOT NULL,
  `serviceID` int(11) NOT NULL,
  `service` text DEFAULT NULL,
  `staffID` int(11) DEFAULT NULL,
  `bookingDate` date NOT NULL,
  `bookingTime` time NOT NULL,
  `bookingStatus` enum('pending','approved','completed','declined','cancelled','no-show') DEFAULT 'pending',
  `paymentStatus` enum('pending','proof-submitted','confirmed','paid','rejected','cancelled') DEFAULT 'pending',
  `payment_type` enum('full','partial') DEFAULT 'full',
  `total_amount` decimal(10,2) DEFAULT 0.00,
  `downpayment_amount` decimal(10,2) DEFAULT 0.00,
  `discount_amount` decimal(10,2) DEFAULT 0.00,
  `discount_reason` varchar(255) DEFAULT NULL,
  `service_type` enum('salon','home_service') DEFAULT 'salon',
  `home_address` text DEFAULT NULL,
  `special_request` text DEFAULT NULL,
  `attendance_status` enum('pending','present','no-show') DEFAULT 'pending',
  `reschedule_count` int(11) DEFAULT 0,
  `cancellation_reason` text DEFAULT NULL,
  `payment_proof` varchar(500) DEFAULT NULL,
  `payment_proof_name` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `booking`
--

INSERT INTO `booking` (`bookingID`, `bookingRef`, `customerID`, `serviceID`, `service`, `staffID`, `bookingDate`, `bookingTime`, `bookingStatus`, `paymentStatus`, `payment_type`, `total_amount`, `downpayment_amount`, `discount_amount`, `discount_reason`, `service_type`, `home_address`, `special_request`, `attendance_status`, `reschedule_count`, `cancellation_reason`, `payment_proof`, `payment_proof_name`, `created_at`, `updated_at`) VALUES
(1, 'BK1777716376975', 4, 3, 'Hair Cut Premium - Women', 6, '2026-05-03', '14:00:00', 'approved', 'confirmed', 'full', 500.00, 100.00, 0.00, NULL, 'salon', '', '', 'pending', 0, NULL, '../uploads/payments/1777716386_1162094.jpg', '1777716386_1162094.jpg', '2026-05-02 10:06:16', '2026-05-02 10:36:00');

-- --------------------------------------------------------

--
-- Table structure for table `booking_cart`
--

CREATE TABLE `booking_cart` (
  `cartID` int(11) NOT NULL,
  `customerID` int(11) NOT NULL,
  `session_id` varchar(100) NOT NULL,
  `serviceID` int(11) NOT NULL,
  `staffID` int(11) DEFAULT NULL,
  `bookingDate` date DEFAULT NULL,
  `bookingTime` time DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `special_request` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `booking_cart`
--

INSERT INTO `booking_cart` (`cartID`, `customerID`, `session_id`, `serviceID`, `staffID`, `bookingDate`, `bookingTime`, `notes`, `special_request`, `created_at`) VALUES
(2, 1, 'h28hnroe5g5d7oqglc4ihr2eh6', 65, NULL, '2026-05-05', '15:00:00', '', '', '2026-05-05 00:49:51');

-- --------------------------------------------------------

--
-- Table structure for table `customer`
--

CREATE TABLE `customer` (
  `customerID` int(11) NOT NULL,
  `firstName` varchar(50) NOT NULL,
  `middleName` varchar(50) DEFAULT NULL,
  `lastName` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `contactNumber` varchar(20) NOT NULL,
  `home_address` text DEFAULT NULL,
  `reset_token` varchar(100) DEFAULT NULL,
  `reset_token_expiry` datetime DEFAULT NULL,
  `otp_code` varchar(10) DEFAULT NULL,
  `otp_expiry` datetime DEFAULT NULL,
  `accountStatus` enum('active','inactive','blocked','pending') DEFAULT 'pending',
  `is_verified` tinyint(4) DEFAULT 0,
  `createdAt` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `customer`
--

INSERT INTO `customer` (`customerID`, `firstName`, `middleName`, `lastName`, `email`, `password`, `contactNumber`, `home_address`, `reset_token`, `reset_token_expiry`, `otp_code`, `otp_expiry`, `accountStatus`, `is_verified`, `createdAt`) VALUES
(1, 'Maria', NULL, 'Santos', 'maria@gmail.com', 'customer123', '09171234569', NULL, NULL, NULL, NULL, NULL, 'active', 1, '2026-05-02 08:07:07'),
(2, 'John', NULL, 'Dela Cruz', 'john@gmail.com', 'customer123', '09171234570', NULL, NULL, NULL, NULL, NULL, 'active', 1, '2026-05-02 08:07:07'),
(3, 'Lara', NULL, 'Mendoza', 'lara@gmail.com', 'customer123', '09171234571', NULL, NULL, NULL, NULL, NULL, 'active', 1, '2026-05-02 08:07:07'),
(4, 'Kisha Naysa', NULL, 'Macario', 'xiushanaysa@gmail.com', 'kisha123', '09568030040', NULL, NULL, NULL, NULL, NULL, 'active', 1, '2026-05-02 09:51:30');

-- --------------------------------------------------------

--
-- Table structure for table `feedback`
--

CREATE TABLE `feedback` (
  `feedbackID` int(11) NOT NULL,
  `bookingID` int(11) NOT NULL,
  `customerID` int(11) NOT NULL,
  `staffID` int(11) NOT NULL,
  `serviceID` int(11) NOT NULL,
  `rating` int(11) DEFAULT NULL CHECK (`rating` >= 1 and `rating` <= 5),
  `service_rating` int(11) DEFAULT NULL CHECK (`service_rating` >= 1 and `service_rating` <= 5),
  `staff_rating` int(11) DEFAULT NULL CHECK (`staff_rating` >= 1 and `staff_rating` <= 5),
  `comment` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `notifID` int(11) NOT NULL,
  `user_type` enum('customer','staff') NOT NULL,
  `userID` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(4) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`notifID`, `user_type`, `userID`, `title`, `message`, `is_read`, `created_at`) VALUES
(1, 'customer', 4, 'Booking Submitted', 'Your booking #BK1777716376975 has been submitted for approval.', 0, '2026-05-02 10:06:17'),
(2, 'staff', 1, 'New Booking', 'New booking #BK1777716376975 from Kisha Naysa Macario needs approval.', 0, '2026-05-02 10:06:17'),
(3, 'staff', 3, 'New Booking', 'New booking #BK1777716376975 from Kisha Naysa Macario needs approval.', 0, '2026-05-02 10:06:17'),
(4, 'customer', 4, 'Payment Proof Uploaded', 'Your payment proof has been uploaded. Our team will verify it shortly.', 0, '2026-05-02 10:06:26'),
(5, 'customer', 4, 'Payment Confirmed', 'Your payment has been confirmed!', 0, '2026-05-02 10:36:00');

-- --------------------------------------------------------

--
-- Table structure for table `otp_storage`
--

CREATE TABLE `otp_storage` (
  `id` int(11) NOT NULL,
  `contact_number` varchar(255) NOT NULL,
  `otp_code` varchar(10) NOT NULL,
  `otp_type` varchar(50) NOT NULL COMMENT 'registration, password_reset',
  `created_at` datetime DEFAULT current_timestamp(),
  `expires_at` datetime NOT NULL,
  `is_used` tinyint(1) DEFAULT 0,
  `used_at` datetime DEFAULT NULL,
  `attempts` int(11) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `otp_storage`
--

INSERT INTO `otp_storage` (`id`, `contact_number`, `otp_code`, `otp_type`, `created_at`, `expires_at`, `is_used`, `used_at`, `attempts`) VALUES
(2, 'xiushanaysa@gmail.com', '713073', 'registration', '2026-05-02 17:51:02', '2026-05-02 12:06:02', 1, '2026-05-02 11:51:30', 0);

-- --------------------------------------------------------

--
-- Table structure for table `payment`
--

CREATE TABLE `payment` (
  `payID` int(11) NOT NULL,
  `bookingID` int(11) NOT NULL,
  `payType` enum('cash','gcash','bank_transfer') DEFAULT 'cash',
  `amount` decimal(10,2) NOT NULL,
  `payStatus` enum('pending','proof-submitted','confirmed','paid','failed','cancelled','refunded') DEFAULT 'pending',
  `referenceNo` varchar(50) DEFAULT NULL,
  `payment_proof` varchar(500) DEFAULT NULL,
  `payDate` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `payment`
--

INSERT INTO `payment` (`payID`, `bookingID`, `payType`, `amount`, `payStatus`, `referenceNo`, `payment_proof`, `payDate`) VALUES
(1, 1, 'gcash', 100.00, 'confirmed', 'REF1777716386', '../uploads/payments/1777716386_1162094.jpg', '2026-05-02 18:06:26');

-- --------------------------------------------------------

--
-- Table structure for table `permissions`
--

CREATE TABLE `permissions` (
  `permID` int(11) NOT NULL,
  `role_name` varchar(50) NOT NULL,
  `permission_key` varchar(100) NOT NULL,
  `can_view` tinyint(4) DEFAULT 0,
  `can_create` tinyint(4) DEFAULT 0,
  `can_edit` tinyint(4) DEFAULT 0,
  `can_delete` tinyint(4) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `permissions`
--

INSERT INTO `permissions` (`permID`, `role_name`, `permission_key`, `can_view`, `can_create`, `can_edit`, `can_delete`) VALUES
(1, 'Manager', 'bookings', 1, 1, 1, 0),
(2, 'Manager', 'payments', 1, 0, 1, 0),
(3, 'Manager', 'reports', 1, 0, 0, 0),
(4, 'Manager', 'attendance', 1, 1, 1, 0),
(5, 'Manager', 'customers', 1, 0, 0, 0),
(6, 'Manager', 'staff', 1, 0, 0, 0),
(7, 'Manager', 'services', 1, 0, 0, 0),
(8, 'Manager', 'walkin', 1, 1, 0, 0);

-- --------------------------------------------------------

--
-- Table structure for table `promos`
--

CREATE TABLE `promos` (
  `promoID` int(11) NOT NULL,
  `promo_code` varchar(50) NOT NULL,
  `promo_name` varchar(100) NOT NULL,
  `discount_type` enum('percentage','fixed') DEFAULT 'percentage',
  `discount_value` decimal(10,2) NOT NULL,
  `min_spend` decimal(10,2) DEFAULT 0.00,
  `max_discount` decimal(10,2) DEFAULT NULL,
  `valid_from` date NOT NULL,
  `valid_until` date NOT NULL,
  `is_active` tinyint(4) DEFAULT 1,
  `usage_limit` int(11) DEFAULT NULL,
  `used_count` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `promos`
--

INSERT INTO `promos` (`promoID`, `promo_code`, `promo_name`, `discount_type`, `discount_value`, `min_spend`, `max_discount`, `valid_from`, `valid_until`, `is_active`, `usage_limit`, `used_count`, `created_at`) VALUES
(1, 'WELCOME10', 'Welcome 10% Off', 'percentage', 10.00, 500.00, NULL, '2026-05-02', '2026-06-01', 1, NULL, 0, '2026-05-02 08:07:08'),
(2, 'NEWYEAR20', 'New Year Special', 'percentage', 20.00, 1000.00, NULL, '2026-05-02', '2026-06-01', 1, NULL, 0, '2026-05-02 08:07:08');

-- --------------------------------------------------------

--
-- Table structure for table `salon_staff`
--

CREATE TABLE `salon_staff` (
  `staffID` int(11) NOT NULL,
  `firstName` varchar(50) NOT NULL,
  `middleName` varchar(50) DEFAULT NULL,
  `lastName` varchar(50) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `email` varchar(100) NOT NULL,
  `role` enum('Owner','Manager','Staff') DEFAULT 'Staff',
  `specialization` varchar(100) DEFAULT NULL,
  `contactNumber` varchar(20) DEFAULT NULL,
  `emergency_contact_name` varchar(100) DEFAULT NULL,
  `emergency_contact_number` varchar(20) DEFAULT NULL,
  `schedule` text DEFAULT NULL,
  `is_active` tinyint(4) DEFAULT 1,
  `is_archived` tinyint(4) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `salon_staff`
--

INSERT INTO `salon_staff` (`staffID`, `firstName`, `middleName`, `lastName`, `username`, `password`, `email`, `role`, `specialization`, `contactNumber`, `emergency_contact_name`, `emergency_contact_number`, `schedule`, `is_active`, `is_archived`, `created_at`) VALUES
(1, 'Janet', NULL, 'Arkias', 'janet', 'owner123', 'janet@salon.com', 'Owner', 'All-Around Beautician', NULL, NULL, NULL, NULL, 1, 0, '2026-05-02 08:07:07'),
(2, 'Janah', NULL, 'Arkias', 'janah', 'owner123', 'janah@salon.com', 'Owner', 'All-Around Beautician', NULL, NULL, NULL, NULL, 1, 0, '2026-05-02 08:07:07'),
(3, 'Hace Mae', NULL, 'Mendoza', 'hace', 'manager123', 'hace@salon.com', 'Manager', 'Inventory Manager / Nail Tech / Lash Tech / Brows Tech', NULL, NULL, NULL, NULL, 1, 0, '2026-05-02 08:07:07'),
(4, 'Aurelia', NULL, 'Alcantara', 'aurelia', 'staff123', 'aurelia@salon.com', 'Staff', 'All-Around Beautician', NULL, NULL, NULL, NULL, 1, 0, '2026-05-02 08:07:07'),
(5, 'Pau', NULL, 'Badilla', 'pau', 'staff123', 'pau@salon.com', 'Staff', 'All-Around Beautician', NULL, NULL, NULL, NULL, 1, 0, '2026-05-02 08:07:07'),
(6, 'Charls', NULL, 'Baguitan', 'charls', 'staff123', 'charls@salon.com', 'Staff', 'Barber', NULL, NULL, NULL, NULL, 1, 0, '2026-05-02 08:07:07'),
(7, 'Robert', NULL, 'Ramos', 'robert', 'staff123', 'robert@salon.com', 'Staff', 'Barber', NULL, NULL, NULL, NULL, 1, 0, '2026-05-02 08:07:07'),
(8, 'Jean', NULL, 'Abrera', 'jean', 'staff123', 'jean@salon.com', 'Staff', 'Hair and Make-Up Artist', NULL, NULL, NULL, NULL, 1, 0, '2026-05-02 08:07:07'),
(9, 'Krishna', NULL, 'Arkias', 'krishna', 'staff123', 'krishna@salon.com', 'Staff', 'Hair and Make-Up Artist', NULL, NULL, NULL, NULL, 1, 0, '2026-05-02 08:07:07'),
(10, 'Xena', NULL, 'Arkias', 'xena', 'staff123', 'xena@salon.com', 'Staff', 'Hair and Make-Up Artist', NULL, NULL, NULL, NULL, 1, 0, '2026-05-02 08:07:07');

-- --------------------------------------------------------

--
-- Table structure for table `service`
--

CREATE TABLE `service` (
  `serviceID` int(11) NOT NULL,
  `serviceName` varchar(100) NOT NULL,
  `catID` int(11) DEFAULT NULL,
  `servicePrice` decimal(10,2) NOT NULL,
  `duration` time NOT NULL,
  `description` text DEFAULT NULL,
  `image` varchar(500) DEFAULT NULL,
  `is_home_service` tinyint(4) DEFAULT 0,
  `is_active` tinyint(4) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `service`
--

INSERT INTO `service` (`serviceID`, `serviceName`, `catID`, `servicePrice`, `duration`, `description`, `image`, `is_home_service`, `is_active`, `created_at`) VALUES
(1, 'Hair Cut - Men', 1, 150.00, '00:30:00', 'Professional haircut for men', NULL, 1, 1, '2026-05-02 08:07:07'),
(2, 'Hair Cut - Women', 1, 350.00, '01:00:00', 'Professional haircut for women', NULL, 1, 1, '2026-05-02 08:07:07'),
(3, 'Hair Cut Premium - Women', 1, 500.00, '01:30:00', 'Premium haircut with styling', NULL, 1, 1, '2026-05-02 08:07:07'),
(4, 'Hair Rebond - Short', 1, 2500.00, '04:00:00', 'Chemical straightening for short hair', NULL, 0, 1, '2026-05-02 08:07:07'),
(5, 'Hair Rebond - Medium', 1, 4000.00, '06:00:00', 'Chemical straightening for medium hair', NULL, 0, 1, '2026-05-02 08:07:07'),
(6, 'Hair Rebond - Long', 1, 6000.00, '08:00:00', 'Chemical straightening for long hair', NULL, 0, 1, '2026-05-02 08:07:07'),
(7, 'Hair Color - Basic', 1, 1500.00, '02:00:00', 'Basic hair color application', NULL, 1, 1, '2026-05-02 08:07:07'),
(8, 'Hair Color - Premium', 1, 3000.00, '03:00:00', 'Premium hair color with treatment', NULL, 1, 1, '2026-05-02 08:07:07'),
(9, 'Hair Color - Full', 1, 5000.00, '05:00:00', 'Full hair color with highlights', NULL, 1, 1, '2026-05-02 08:07:07'),
(10, 'Hair Curl - Digital Perm', 1, 2500.00, '03:00:00', 'Digital perm for soft curls', NULL, 0, 1, '2026-05-02 08:07:07'),
(11, 'Hair Curl - Cold Perm', 1, 1500.00, '02:00:00', 'Cold perm for defined curls', NULL, 0, 1, '2026-05-02 08:07:07'),
(12, 'Hair Curl - Premium', 1, 4000.00, '04:00:00', 'Premium curling service', NULL, 0, 1, '2026-05-02 08:07:07'),
(13, 'Hair Brazilian', 1, 3500.00, '04:00:00', 'Brazilian blowout smoothing treatment', NULL, 0, 1, '2026-05-02 08:07:07'),
(14, 'Hair Brazilian Premium', 1, 5500.00, '05:00:00', 'Premium Brazilian treatment', NULL, 0, 1, '2026-05-02 08:07:07'),
(15, 'Hair Cellophane', 1, 2000.00, '02:30:00', 'Cellophane color treatment', NULL, 1, 1, '2026-05-02 08:07:07'),
(16, 'Hair Cellophane Premium', 1, 3500.00, '03:00:00', 'Premium cellophane treatment', NULL, 1, 1, '2026-05-02 08:07:07'),
(17, 'Hair Celloshine', 1, 2000.00, '02:30:00', 'Celloshine gloss treatment', NULL, 1, 1, '2026-05-02 08:07:07'),
(18, 'Hair Celloshine Premium', 1, 3500.00, '03:00:00', 'Premium celloshine treatment', NULL, 1, 1, '2026-05-02 08:07:07'),
(19, 'Hair Highlights - Partial', 1, 2000.00, '03:00:00', 'Partial hair highlights', NULL, 0, 1, '2026-05-02 08:07:07'),
(20, 'Hair Highlights - Full', 1, 4000.00, '05:00:00', 'Full hair highlights', NULL, 0, 1, '2026-05-02 08:07:07'),
(21, 'Hair Highlights - Premium', 1, 6000.00, '06:00:00', 'Premium highlighting service', NULL, 0, 1, '2026-05-02 08:07:07'),
(22, 'Hair Treatment - Basic', 1, 500.00, '00:45:00', 'Basic hair treatment', NULL, 1, 1, '2026-05-02 08:07:07'),
(23, 'Hair Treatment - Premium', 1, 1000.00, '01:15:00', 'Premium deep conditioning treatment', NULL, 1, 1, '2026-05-02 08:07:07'),
(24, 'Hair Treatment - Luxury', 1, 1500.00, '01:30:00', 'Luxury hair spa treatment', NULL, 1, 1, '2026-05-02 08:07:07'),
(25, 'Hair Mask - Basic', 1, 300.00, '00:30:00', 'Basic hair mask application', NULL, 1, 1, '2026-05-02 08:07:07'),
(26, 'Hair Mask - Premium', 1, 600.00, '00:45:00', 'Premium nourishing hair mask', NULL, 1, 1, '2026-05-02 08:07:07'),
(27, 'Hair Mask - Intensive', 1, 800.00, '01:00:00', 'Intensive repair hair mask', NULL, 1, 1, '2026-05-02 08:07:07'),
(28, 'Hair Keratin - Basic', 1, 2000.00, '02:30:00', 'Basic keratin smoothing', NULL, 0, 1, '2026-05-02 08:07:07'),
(29, 'Hair Keratin - Premium', 1, 3500.00, '03:30:00', 'Premium keratin treatment', NULL, 0, 1, '2026-05-02 08:07:07'),
(30, 'Hair Keratin - Luxury', 1, 5000.00, '04:00:00', 'Luxury keratin smoothing', NULL, 0, 1, '2026-05-02 08:07:07'),
(31, 'Signature Massage - 1 Hour', 2, 600.00, '01:00:00', 'Relaxing full body massage', NULL, 1, 1, '2026-05-02 08:07:07'),
(32, 'Signature Massage - 1.5 Hours', 2, 850.00, '01:30:00', 'Extended relaxing massage', NULL, 1, 1, '2026-05-02 08:07:07'),
(33, 'Natural Makeup Look', 3, 1399.00, '01:15:00', 'Natural everyday makeup / Graduation makeup', NULL, 1, 1, '2026-05-02 08:07:07'),
(34, 'Glam Makeup Look', 3, 1499.00, '01:45:00', 'Glamorous party makeup / Acquaintance makeup', NULL, 1, 1, '2026-05-02 08:07:07'),
(35, 'Pageant Makeup Look', 3, 2899.00, '02:30:00', 'Professional pageant makeup (1 look)', NULL, 1, 1, '2026-05-02 08:07:07'),
(36, 'Debut Makeup Look', 3, 1899.00, '02:30:00', 'Special debut makeup (1 look)', NULL, 1, 1, '2026-05-02 08:07:07'),
(37, 'Makeup with Contact Lenses', 3, 2399.00, '02:30:00', 'Makeup application with contact lens insertion', NULL, 1, 1, '2026-05-02 08:07:07'),
(38, 'Wedding Makeup Trial - Traditional', 4, 1899.00, '02:30:00', 'Wedding makeup trial with traditional products', NULL, 1, 1, '2026-05-02 08:07:07'),
(39, 'Wedding Makeup Trial - Airbrush', 4, 2499.00, '03:00:00', 'Wedding makeup trial with airbrush', NULL, 1, 1, '2026-05-02 08:07:07'),
(40, 'Prenup Makeup - Traditional', 4, 1899.00, '02:30:00', 'Pre-nuptial photoshoot makeup (traditional)', NULL, 1, 1, '2026-05-02 08:07:07'),
(41, 'Prenup Makeup - Airbrush', 4, 2899.00, '03:30:00', 'Pre-nuptial photoshoot makeup (airbrush)', NULL, 1, 1, '2026-05-02 08:07:07'),
(42, 'Wedding Ceremony Makeup - 2 Looks', 4, 5699.00, '05:00:00', 'Complete wedding day makeup (2 looks)', NULL, 1, 1, '2026-05-02 08:07:07'),
(43, 'Classic Cleansing Facial', 5, 399.00, '00:50:00', 'Deep cleansing facial treatment', NULL, 1, 1, '2026-05-02 08:07:07'),
(44, 'LED Light Therapy', 5, 599.00, '00:35:00', 'LED light therapy treatment', NULL, 0, 1, '2026-05-02 08:07:07'),
(45, 'Collagen Therapy', 5, 599.00, '00:50:00', 'Collagen boosting facial', NULL, 1, 1, '2026-05-02 08:07:07'),
(46, 'Brightening Facial', 5, 699.00, '01:15:00', 'Skin brightening facial treatment', NULL, 1, 1, '2026-05-02 08:07:07'),
(47, 'Anti-Aging Facial', 5, 899.00, '01:15:00', 'Anti-aging and wrinkle treatment', NULL, 1, 1, '2026-05-02 08:07:07'),
(48, 'Eyelash Perm & Tint', 6, 299.00, '00:50:00', 'Eyelash lift with tint', NULL, 1, 1, '2026-05-02 08:07:07'),
(49, 'Eyelash Extension - Classic', 6, 499.00, '01:45:00', 'Classic individual lash extensions', NULL, 1, 1, '2026-05-02 08:07:07'),
(50, 'Eyelash Extension - Hybrid', 6, 699.00, '02:30:00', 'Hybrid lash extensions (classic + volume)', NULL, 1, 1, '2026-05-02 08:07:07'),
(51, 'Eyelash Extension - Volume', 6, 899.00, '02:30:00', 'Full volume lash extensions', NULL, 1, 1, '2026-05-02 08:07:07'),
(52, 'Doll Eye Lashes', 6, 799.00, '02:30:00', 'Doll eye lash extension style', NULL, 1, 1, '2026-05-02 08:07:07'),
(53, 'Whispy Lashes', 6, 899.00, '02:30:00', 'Whispy natural lash style', NULL, 1, 1, '2026-05-02 08:07:07'),
(54, 'Cat Eye Lashes', 6, 899.00, '02:30:00', 'Cat eye lash extension style', NULL, 1, 1, '2026-05-02 08:07:07'),
(55, 'Manhua Anime Lashes', 6, 1299.00, '02:30:00', 'Anime-style Manhua lash extensions', NULL, 1, 1, '2026-05-02 08:07:07'),
(56, 'Eyebrow Shaping - Shaving', 7, 99.00, '00:20:00', 'Quick eyebrow shaping with razor', NULL, 1, 1, '2026-05-02 08:07:07'),
(57, 'Eyebrow Threading', 7, 249.00, '00:25:00', 'Precise eyebrow threading', NULL, 1, 1, '2026-05-02 08:07:07'),
(58, 'Eyebrow Lamination & Tint', 7, 299.00, '00:50:00', 'Brow lamination with tint', NULL, 1, 1, '2026-05-02 08:07:07'),
(59, 'Microshading', 7, 2999.00, '02:30:00', 'Semi-permanent brow shading', NULL, 0, 1, '2026-05-02 08:07:07'),
(60, 'Microblading', 7, 2999.00, '02:30:00', 'Semi-permanent brow strokes', NULL, 0, 1, '2026-05-02 08:07:07'),
(61, 'Combo Shade & Blade', 7, 3999.00, '03:30:00', 'Combination microblading and shading', NULL, 0, 1, '2026-05-02 08:07:07'),
(62, 'Henna Brows with Lash Curl', 7, 799.00, '01:15:00', 'Henna brow tint with eyelash curl', NULL, 1, 1, '2026-05-02 08:07:07'),
(63, 'Underarm Wax', 8, 349.00, '00:25:00', 'Underarm hair removal', NULL, 1, 1, '2026-05-02 08:07:07'),
(64, 'Arms Wax', 8, 399.00, '00:35:00', 'Full arms hair removal', NULL, 1, 1, '2026-05-02 08:07:07'),
(65, 'Legs Wax - Half', 8, 299.00, '00:35:00', 'Half legs hair removal', NULL, 1, 1, '2026-05-02 08:07:07'),
(66, 'Legs Wax - Full', 8, 499.00, '01:00:00', 'Full legs hair removal', NULL, 1, 1, '2026-05-02 08:07:07'),
(67, 'Brazilian Wax', 8, 999.00, '00:50:00', 'Full Brazilian waxing', NULL, 0, 1, '2026-05-02 08:07:07'),
(68, 'Whole Body Wax', 8, 1999.00, '02:30:00', 'Complete body waxing', NULL, 0, 1, '2026-05-02 08:07:07'),
(69, 'Foot Spa & Pedicure', 9, 799.00, '01:15:00', 'Relaxing foot spa with pedicure', NULL, 1, 1, '2026-05-02 08:07:07'),
(70, 'Hand Spa & Manicure', 9, 499.00, '00:50:00', 'Rejuvenating hand spa with manicure', NULL, 1, 1, '2026-05-02 08:07:07'),
(71, 'Foot & Hand Spa Combo', 9, 1199.00, '02:00:00', 'Complete foot and hand spa treatment', NULL, 1, 1, '2026-05-02 08:07:07'),
(72, 'Regular Manicure', 10, 199.00, '00:35:00', 'Basic manicure with polish', NULL, 1, 1, '2026-05-02 08:07:07'),
(73, 'Gel Manicure', 10, 349.00, '01:15:00', 'Gel polish manicure', NULL, 0, 1, '2026-05-02 08:07:07'),
(74, 'Regular Pedicure', 10, 249.00, '00:50:00', 'Basic pedicure with polish', NULL, 1, 1, '2026-05-02 08:07:07'),
(75, 'Gel Pedicure', 10, 399.00, '01:15:00', 'Gel polish pedicure', NULL, 0, 1, '2026-05-02 08:07:07'),
(76, 'Nail Extensions - Minimalist', 10, 699.00, '02:30:00', 'Simple nail extension design', NULL, 0, 1, '2026-05-02 08:07:07'),
(77, 'Nail Extensions - Basic', 10, 799.00, '02:30:00', 'Basic nail extension and design', NULL, 0, 1, '2026-05-02 08:07:07'),
(78, 'Nail Extensions - Premium', 10, 999.00, '03:00:00', 'Premium nail extension service', NULL, 0, 1, '2026-05-02 08:07:07'),
(79, 'Premium Nail Design', 10, 999.00, '04:00:00', 'Intricate premium nail art design', NULL, 0, 1, '2026-05-02 08:07:07'),
(80, 'Luxury Nail Design', 10, 1499.00, '05:00:00', 'Luxury custom nail art design', NULL, 0, 1, '2026-05-02 08:07:07'),
(81, 'Home Service Fee', 1, 500.00, '00:00:00', 'Additional fee for home service', NULL, 0, 1, '2026-05-02 08:07:07'),
(82, 'Graveyard Fee (10PM-6AM)', 1, 1000.00, '00:00:00', 'Additional fee for late night service', NULL, 0, 1, '2026-05-02 08:07:07');

-- --------------------------------------------------------

--
-- Table structure for table `service_categories`
--

CREATE TABLE `service_categories` (
  `catID` int(11) NOT NULL,
  `category_name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `is_event_type` tinyint(4) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `service_categories`
--

INSERT INTO `service_categories` (`catID`, `category_name`, `description`, `is_event_type`, `created_at`) VALUES
(1, 'Hair Services', 'Haircut, color, rebond, treatment, and styling services', 0, '2026-05-02 08:07:07'),
(2, 'Massage Services', 'Relaxing and therapeutic massage services', 0, '2026-05-02 08:07:07'),
(3, 'Makeup Services', 'Professional makeup for events and special occasions', 1, '2026-05-02 08:07:07'),
(4, 'Wedding Makeup', 'Specialized wedding makeup packages', 1, '2026-05-02 08:07:07'),
(5, 'Facial Services', 'Skin care and facial treatments', 0, '2026-05-02 08:07:07'),
(6, 'Eyelash Services', 'Eyelash extensions, perm, and tint', 0, '2026-05-02 08:07:07'),
(7, 'Brow Services', 'Eyebrow shaping, threading, lamination, and microblading', 0, '2026-05-02 08:07:07'),
(8, 'Waxing Services', 'Hair removal services', 0, '2026-05-02 08:07:07'),
(9, 'Hand & Foot Spa', 'Spa treatments for hands and feet', 0, '2026-05-02 08:07:07'),
(10, 'Nail Services', 'Manicure, pedicure, and nail art', 0, '2026-05-02 08:07:07');

-- --------------------------------------------------------

--
-- Table structure for table `staff_availability`
--

CREATE TABLE `staff_availability` (
  `availID` int(11) NOT NULL,
  `staffID` int(11) NOT NULL,
  `day_of_week` enum('Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday') NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `is_available` tinyint(4) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `staff_availability`
--

INSERT INTO `staff_availability` (`availID`, `staffID`, `day_of_week`, `start_time`, `end_time`, `is_available`) VALUES
(1, 4, 'Monday', '09:00:00', '18:00:00', 1),
(2, 4, 'Tuesday', '09:00:00', '18:00:00', 1),
(3, 4, 'Wednesday', '09:00:00', '18:00:00', 1),
(4, 4, 'Thursday', '09:00:00', '18:00:00', 1),
(5, 4, 'Friday', '09:00:00', '18:00:00', 1),
(6, 5, 'Tuesday', '10:00:00', '19:00:00', 1),
(7, 5, 'Wednesday', '10:00:00', '19:00:00', 1),
(8, 5, 'Thursday', '10:00:00', '19:00:00', 1),
(9, 5, 'Friday', '10:00:00', '19:00:00', 1),
(10, 5, 'Saturday', '10:00:00', '19:00:00', 1);

-- --------------------------------------------------------

--
-- Table structure for table `staff_unavailability`
--

CREATE TABLE `staff_unavailability` (
  `unavailID` int(11) NOT NULL,
  `staffID` int(11) NOT NULL,
  `unavailable_date` date NOT NULL,
  `reason` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `system_logs`
--

CREATE TABLE `system_logs` (
  `logID` int(11) NOT NULL,
  `user_type` enum('customer','staff') NOT NULL,
  `userID` int(11) NOT NULL,
  `action` varchar(100) NOT NULL,
  `details` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `system_logs`
--

INSERT INTO `system_logs` (`logID`, `user_type`, `userID`, `action`, `details`, `ip_address`, `created_at`) VALUES
(1, 'staff', 1, 'login', 'Owner logged in', '::1', '2026-05-02 08:20:09'),
(2, 'staff', 1, 'logout', 'User logged out', '::1', '2026-05-02 08:21:45'),
(3, 'staff', 1, 'login', 'Owner logged in', '::1', '2026-05-02 08:30:16'),
(4, 'staff', 1, 'logout', 'User logged out', '::1', '2026-05-02 09:20:40'),
(5, 'customer', 4, 'register', 'Customer registered via email OTP', '::1', '2026-05-02 09:51:30'),
(6, 'customer', 4, 'login', 'Customer logged in', '::1', '2026-05-02 09:51:39'),
(7, 'customer', 4, 'logout', 'User logged out', '::1', '2026-05-02 09:51:51'),
(8, 'staff', 1, 'login', 'Owner logged in', '::1', '2026-05-02 10:03:31'),
(9, 'staff', 1, 'logout', 'User logged out', '::1', '2026-05-02 10:05:37'),
(10, 'customer', 4, 'login', 'Customer logged in', '::1', '2026-05-02 10:05:43'),
(11, 'customer', 4, 'logout', 'User logged out', '::1', '2026-05-02 10:09:09'),
(12, 'staff', 6, 'login', 'Staff logged in', '::1', '2026-05-02 10:09:31'),
(13, 'staff', 6, 'logout', 'User logged out', '::1', '2026-05-02 10:35:32'),
(14, 'staff', 1, 'login', 'Owner logged in', '::1', '2026-05-02 10:35:38'),
(15, 'staff', 1, 'logout', 'User logged out', '::1', '2026-05-02 10:49:45'),
(16, 'customer', 1, 'login', 'Customer logged in', '::1', '2026-05-05 00:46:06');

-- --------------------------------------------------------

--
-- Table structure for table `system_policies`
--

CREATE TABLE `system_policies` (
  `id` int(11) NOT NULL,
  `policy_key` varchar(100) NOT NULL,
  `policy_value` text DEFAULT NULL,
  `description` text DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `system_policies`
--

INSERT INTO `system_policies` (`id`, `policy_key`, `policy_value`, `description`, `updated_at`) VALUES
(1, 'downpayment_percent', '20', 'Percentage of total amount required as downpayment', '2026-05-02 08:07:08'),
(2, 'cancellation_window_hours', '24', 'Hours before appointment to allow cancellation', '2026-05-02 08:07:08'),
(3, 'max_reschedule_count', '2', 'Maximum number of times a customer can reschedule', '2026-05-02 08:07:08'),
(4, 'max_bookings_per_slot', '10', 'Maximum number of bookings per time slot', '2026-05-02 08:07:08'),
(5, 'walkins_allowed', '1', 'Whether walk-in customers are allowed (1=yes, 0=no)', '2026-05-02 08:07:08');

-- --------------------------------------------------------

--
-- Stand-in structure for view `view_booking_summary`
-- (See below for the actual view)
--
CREATE TABLE `view_booking_summary` (
`booking_date` date
,`total_bookings` bigint(21)
,`pending` decimal(22,0)
,`approved` decimal(22,0)
,`completed` decimal(22,0)
,`cancelled` decimal(22,0)
,`total_downpayment` decimal(32,2)
,`total_amount` decimal(32,2)
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `view_customer_summary`
-- (See below for the actual view)
--
CREATE TABLE `view_customer_summary` (
`customerID` int(11)
,`customer_name` varchar(101)
,`contactNumber` varchar(20)
,`email` varchar(100)
,`total_bookings` bigint(21)
,`completed` decimal(22,0)
,`cancelled` decimal(22,0)
,`total_spent` decimal(32,2)
,`last_visit` date
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `view_revenue_by_service`
-- (See below for the actual view)
--
CREATE TABLE `view_revenue_by_service` (
`serviceName` varchar(100)
,`category` varchar(100)
,`bookings_count` bigint(21)
,`total_downpayment` decimal(32,2)
,`total_revenue` decimal(32,2)
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `view_staff_performance`
-- (See below for the actual view)
--
CREATE TABLE `view_staff_performance` (
`staffID` int(11)
,`staff_name` varchar(101)
,`role` enum('Owner','Manager','Staff')
,`specialization` varchar(100)
,`total_bookings` bigint(21)
,`completed` decimal(22,0)
,`avg_rating` decimal(14,4)
,`feedback_count` bigint(21)
);

-- --------------------------------------------------------

--
-- Structure for view `view_booking_summary`
--
DROP TABLE IF EXISTS `view_booking_summary`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `view_booking_summary`  AS SELECT cast(`booking`.`created_at` as date) AS `booking_date`, count(0) AS `total_bookings`, sum(case when `booking`.`bookingStatus` = 'pending' then 1 else 0 end) AS `pending`, sum(case when `booking`.`bookingStatus` = 'approved' then 1 else 0 end) AS `approved`, sum(case when `booking`.`bookingStatus` = 'completed' then 1 else 0 end) AS `completed`, sum(case when `booking`.`bookingStatus` = 'cancelled' then 1 else 0 end) AS `cancelled`, sum(`booking`.`downpayment_amount`) AS `total_downpayment`, sum(`booking`.`total_amount`) AS `total_amount` FROM `booking` GROUP BY cast(`booking`.`created_at` as date) ;

-- --------------------------------------------------------

--
-- Structure for view `view_customer_summary`
--
DROP TABLE IF EXISTS `view_customer_summary`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `view_customer_summary`  AS SELECT `c`.`customerID` AS `customerID`, concat(`c`.`firstName`,' ',`c`.`lastName`) AS `customer_name`, `c`.`contactNumber` AS `contactNumber`, `c`.`email` AS `email`, count(`b`.`bookingID`) AS `total_bookings`, sum(case when `b`.`bookingStatus` = 'completed' then 1 else 0 end) AS `completed`, sum(case when `b`.`bookingStatus` = 'cancelled' then 1 else 0 end) AS `cancelled`, sum(`b`.`total_amount`) AS `total_spent`, max(`b`.`bookingDate`) AS `last_visit` FROM (`customer` `c` left join `booking` `b` on(`c`.`customerID` = `b`.`customerID`)) WHERE `c`.`accountStatus` = 'active' GROUP BY `c`.`customerID` ORDER BY sum(`b`.`total_amount`) DESC ;

-- --------------------------------------------------------

--
-- Structure for view `view_revenue_by_service`
--
DROP TABLE IF EXISTS `view_revenue_by_service`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `view_revenue_by_service`  AS SELECT `s`.`serviceName` AS `serviceName`, `c`.`category_name` AS `category`, count(`b`.`bookingID`) AS `bookings_count`, sum(`b`.`downpayment_amount`) AS `total_downpayment`, sum(`b`.`total_amount`) AS `total_revenue` FROM ((`booking` `b` join `service` `s` on(`b`.`serviceID` = `s`.`serviceID`)) left join `service_categories` `c` on(`s`.`catID` = `c`.`catID`)) WHERE `b`.`bookingStatus` <> 'cancelled' GROUP BY `s`.`serviceID` ORDER BY sum(`b`.`total_amount`) DESC ;

-- --------------------------------------------------------

--
-- Structure for view `view_staff_performance`
--
DROP TABLE IF EXISTS `view_staff_performance`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `view_staff_performance`  AS SELECT `s`.`staffID` AS `staffID`, concat(`s`.`firstName`,' ',`s`.`lastName`) AS `staff_name`, `s`.`role` AS `role`, `s`.`specialization` AS `specialization`, count(`b`.`bookingID`) AS `total_bookings`, sum(case when `b`.`bookingStatus` = 'completed' then 1 else 0 end) AS `completed`, avg(`f`.`rating`) AS `avg_rating`, count(`f`.`feedbackID`) AS `feedback_count` FROM ((`salon_staff` `s` left join `booking` `b` on(`s`.`staffID` = `b`.`staffID`)) left join `feedback` `f` on(`s`.`staffID` = `f`.`staffID`)) WHERE `s`.`is_active` = 1 GROUP BY `s`.`staffID` ORDER BY sum(case when `b`.`bookingStatus` = 'completed' then 1 else 0 end) DESC ;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `booking`
--
ALTER TABLE `booking`
  ADD PRIMARY KEY (`bookingID`),
  ADD UNIQUE KEY `bookingRef` (`bookingRef`),
  ADD KEY `idx_customer` (`customerID`),
  ADD KEY `idx_staff` (`staffID`),
  ADD KEY `idx_date` (`bookingDate`),
  ADD KEY `idx_status` (`bookingStatus`),
  ADD KEY `idx_payment` (`paymentStatus`),
  ADD KEY `serviceID` (`serviceID`),
  ADD KEY `idx_booking_customer` (`customerID`),
  ADD KEY `idx_booking_date` (`bookingDate`),
  ADD KEY `idx_booking_status` (`bookingStatus`),
  ADD KEY `idx_booking_staff` (`staffID`);

--
-- Indexes for table `booking_cart`
--
ALTER TABLE `booking_cart`
  ADD PRIMARY KEY (`cartID`),
  ADD KEY `idx_customer` (`customerID`),
  ADD KEY `idx_session` (`session_id`),
  ADD KEY `serviceID` (`serviceID`),
  ADD KEY `staffID` (`staffID`),
  ADD KEY `idx_cart_customer` (`customerID`);

--
-- Indexes for table `customer`
--
ALTER TABLE `customer`
  ADD PRIMARY KEY (`customerID`),
  ADD UNIQUE KEY `email` (`email`),
  ADD UNIQUE KEY `contactNumber` (`contactNumber`),
  ADD KEY `idx_email` (`email`),
  ADD KEY `idx_contact` (`contactNumber`),
  ADD KEY `idx_status` (`accountStatus`);

--
-- Indexes for table `feedback`
--
ALTER TABLE `feedback`
  ADD PRIMARY KEY (`feedbackID`),
  ADD KEY `idx_booking` (`bookingID`),
  ADD KEY `idx_customer` (`customerID`),
  ADD KEY `idx_staff` (`staffID`),
  ADD KEY `idx_service` (`serviceID`),
  ADD KEY `idx_feedback_staff` (`staffID`),
  ADD KEY `idx_feedback_booking` (`bookingID`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`notifID`),
  ADD KEY `idx_user` (`user_type`,`userID`),
  ADD KEY `idx_read` (`is_read`),
  ADD KEY `idx_notifications_user` (`userID`,`user_type`);

--
-- Indexes for table `otp_storage`
--
ALTER TABLE `otp_storage`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_contact` (`contact_number`),
  ADD KEY `idx_expires` (`expires_at`);

--
-- Indexes for table `payment`
--
ALTER TABLE `payment`
  ADD PRIMARY KEY (`payID`),
  ADD KEY `idx_booking` (`bookingID`),
  ADD KEY `idx_status` (`payStatus`),
  ADD KEY `idx_payment_booking` (`bookingID`),
  ADD KEY `idx_payment_status` (`payStatus`);

--
-- Indexes for table `permissions`
--
ALTER TABLE `permissions`
  ADD PRIMARY KEY (`permID`),
  ADD UNIQUE KEY `unique_role_permission` (`role_name`,`permission_key`);

--
-- Indexes for table `promos`
--
ALTER TABLE `promos`
  ADD PRIMARY KEY (`promoID`),
  ADD UNIQUE KEY `promo_code` (`promo_code`),
  ADD KEY `idx_code` (`promo_code`),
  ADD KEY `idx_active` (`is_active`);

--
-- Indexes for table `salon_staff`
--
ALTER TABLE `salon_staff`
  ADD PRIMARY KEY (`staffID`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `idx_email` (`email`),
  ADD KEY `idx_username` (`username`),
  ADD KEY `idx_role` (`role`),
  ADD KEY `idx_active` (`is_active`);

--
-- Indexes for table `service`
--
ALTER TABLE `service`
  ADD PRIMARY KEY (`serviceID`),
  ADD KEY `idx_serviceName` (`serviceName`),
  ADD KEY `idx_category` (`catID`),
  ADD KEY `idx_home_service` (`is_home_service`);

--
-- Indexes for table `service_categories`
--
ALTER TABLE `service_categories`
  ADD PRIMARY KEY (`catID`),
  ADD KEY `idx_category` (`category_name`);

--
-- Indexes for table `staff_availability`
--
ALTER TABLE `staff_availability`
  ADD PRIMARY KEY (`availID`),
  ADD UNIQUE KEY `unique_staff_day` (`staffID`,`day_of_week`);

--
-- Indexes for table `staff_unavailability`
--
ALTER TABLE `staff_unavailability`
  ADD PRIMARY KEY (`unavailID`),
  ADD UNIQUE KEY `unique_staff_date` (`staffID`,`unavailable_date`);

--
-- Indexes for table `system_logs`
--
ALTER TABLE `system_logs`
  ADD PRIMARY KEY (`logID`),
  ADD KEY `idx_user` (`user_type`,`userID`),
  ADD KEY `idx_action` (`action`),
  ADD KEY `idx_created` (`created_at`),
  ADD KEY `idx_logs_created` (`created_at`),
  ADD KEY `idx_logs_action` (`action`);

--
-- Indexes for table `system_policies`
--
ALTER TABLE `system_policies`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `policy_key` (`policy_key`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `booking`
--
ALTER TABLE `booking`
  MODIFY `bookingID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `booking_cart`
--
ALTER TABLE `booking_cart`
  MODIFY `cartID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `customer`
--
ALTER TABLE `customer`
  MODIFY `customerID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `feedback`
--
ALTER TABLE `feedback`
  MODIFY `feedbackID` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `notifID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `otp_storage`
--
ALTER TABLE `otp_storage`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `payment`
--
ALTER TABLE `payment`
  MODIFY `payID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `permissions`
--
ALTER TABLE `permissions`
  MODIFY `permID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `promos`
--
ALTER TABLE `promos`
  MODIFY `promoID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `salon_staff`
--
ALTER TABLE `salon_staff`
  MODIFY `staffID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `service`
--
ALTER TABLE `service`
  MODIFY `serviceID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=83;

--
-- AUTO_INCREMENT for table `service_categories`
--
ALTER TABLE `service_categories`
  MODIFY `catID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `staff_availability`
--
ALTER TABLE `staff_availability`
  MODIFY `availID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `staff_unavailability`
--
ALTER TABLE `staff_unavailability`
  MODIFY `unavailID` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `system_logs`
--
ALTER TABLE `system_logs`
  MODIFY `logID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT for table `system_policies`
--
ALTER TABLE `system_policies`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `booking`
--
ALTER TABLE `booking`
  ADD CONSTRAINT `booking_ibfk_1` FOREIGN KEY (`customerID`) REFERENCES `customer` (`customerID`) ON DELETE CASCADE,
  ADD CONSTRAINT `booking_ibfk_2` FOREIGN KEY (`staffID`) REFERENCES `salon_staff` (`staffID`) ON DELETE SET NULL,
  ADD CONSTRAINT `booking_ibfk_3` FOREIGN KEY (`serviceID`) REFERENCES `service` (`serviceID`) ON DELETE CASCADE;

--
-- Constraints for table `booking_cart`
--
ALTER TABLE `booking_cart`
  ADD CONSTRAINT `booking_cart_ibfk_1` FOREIGN KEY (`customerID`) REFERENCES `customer` (`customerID`) ON DELETE CASCADE,
  ADD CONSTRAINT `booking_cart_ibfk_2` FOREIGN KEY (`serviceID`) REFERENCES `service` (`serviceID`) ON DELETE CASCADE,
  ADD CONSTRAINT `booking_cart_ibfk_3` FOREIGN KEY (`staffID`) REFERENCES `salon_staff` (`staffID`) ON DELETE SET NULL;

--
-- Constraints for table `feedback`
--
ALTER TABLE `feedback`
  ADD CONSTRAINT `feedback_ibfk_1` FOREIGN KEY (`bookingID`) REFERENCES `booking` (`bookingID`) ON DELETE CASCADE,
  ADD CONSTRAINT `feedback_ibfk_2` FOREIGN KEY (`customerID`) REFERENCES `customer` (`customerID`) ON DELETE CASCADE,
  ADD CONSTRAINT `feedback_ibfk_3` FOREIGN KEY (`staffID`) REFERENCES `salon_staff` (`staffID`) ON DELETE CASCADE,
  ADD CONSTRAINT `feedback_ibfk_4` FOREIGN KEY (`serviceID`) REFERENCES `service` (`serviceID`) ON DELETE CASCADE;

--
-- Constraints for table `payment`
--
ALTER TABLE `payment`
  ADD CONSTRAINT `payment_ibfk_1` FOREIGN KEY (`bookingID`) REFERENCES `booking` (`bookingID`) ON DELETE CASCADE;

--
-- Constraints for table `service`
--
ALTER TABLE `service`
  ADD CONSTRAINT `service_ibfk_1` FOREIGN KEY (`catID`) REFERENCES `service_categories` (`catID`) ON DELETE SET NULL;

--
-- Constraints for table `staff_availability`
--
ALTER TABLE `staff_availability`
  ADD CONSTRAINT `staff_availability_ibfk_1` FOREIGN KEY (`staffID`) REFERENCES `salon_staff` (`staffID`) ON DELETE CASCADE;

--
-- Constraints for table `staff_unavailability`
--
ALTER TABLE `staff_unavailability`
  ADD CONSTRAINT `staff_unavailability_ibfk_1` FOREIGN KEY (`staffID`) REFERENCES `salon_staff` (`staffID`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
