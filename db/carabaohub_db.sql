-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1:3306
-- Generation Time: Apr 20, 2026 at 09:40 AM
-- Server version: 11.2.2-MariaDB
-- PHP Version: 8.2.13

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `carabaohub_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `account_requests`
--

DROP TABLE IF EXISTS `account_requests`;
CREATE TABLE IF NOT EXISTS `account_requests` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `full_name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `municipality` varchar(100) NOT NULL,
  `role` varchar(50) NOT NULL,
  `status` enum('Pending','Approved','Declined') DEFAULT 'Pending',
  `request_date` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=MyISAM AUTO_INCREMENT=15 DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `account_requests`
--

INSERT INTO `account_requests` (`id`, `full_name`, `email`, `municipality`, `role`, `status`, `request_date`, `updated_at`) VALUES
(1, 'testing', 'testing@yahoo.com', 'Buenavista', 'Farmer', 'Approved', '2026-04-14 03:55:57', '2026-04-14 07:32:38'),
(2, 'buyer', 'market@gmail.com', 'Mogpog', 'Market', 'Approved', '2026-04-14 07:37:38', '2026-04-14 07:46:16'),
(3, 'Lucy Pearl', 'lucypearl@gmail.com', 'Boac', 'Farmer', 'Pending', '2026-04-14 07:51:54', '2026-04-14 08:34:42'),
(4, 'Jerald Mabuti', 'market@boac.com', 'Boac', 'Market', 'Approved', '2026-04-15 03:40:37', '2026-04-15 03:42:15'),
(5, 'Domingo Landoy', 'doming@boac.com', 'Boac', 'Market', 'Approved', '2026-04-15 03:45:26', '2026-04-15 03:45:45'),
(6, 'Cyrill Manguera', 'cyril@gmail.com', 'Boac', 'Farmer', 'Pending', '2026-04-16 08:35:06', '2026-04-16 08:35:06'),
(7, 'Lebron James', 'lebron.james@gmail.com', 'Boac', 'Market', 'Approved', '2026-04-16 09:17:29', '2026-04-16 09:20:26'),
(8, 'Boac Market', 'boac.market@carabaohub.com', 'Boac', 'Market', 'Approved', '2026-04-20 03:44:40', '2026-04-20 03:47:00'),
(9, 'Mogpog Market', 'mogpog.market@carabaohub.com', 'Mogpog', 'Market', 'Approved', '2026-04-20 03:45:03', '2026-04-20 03:47:17'),
(10, 'Santa Cruz Market', 'santacruz.market@carabaohub.com', 'Santa Cruz', 'Market', 'Approved', '2026-04-20 03:45:29', '2026-04-20 03:47:35'),
(11, 'Torrijos Market', 'torrijos.market@carabaohub.com', 'Torrijos', 'Market', 'Approved', '2026-04-20 03:45:52', '2026-04-20 03:47:53'),
(12, 'Buenavista Market', 'buenavista.market@carabaohub.com', 'Buenavista', 'Market', 'Approved', '2026-04-20 03:46:16', '2026-04-20 03:48:11'),
(13, 'Gasan Market', 'gasan.market@carabaohub.com', 'Gasan', 'Market', 'Approved', '2026-04-20 03:46:31', '2026-04-20 03:48:25'),
(14, 'Daniel Mark Reodique ', 'danielmarkreodique21@gmail.com', 'Santa Cruz', 'Market', 'Approved', '2026-04-20 05:42:55', '2026-04-20 05:44:45');

-- --------------------------------------------------------

--
-- Table structure for table `announcements`
--

DROP TABLE IF EXISTS `announcements`;
CREATE TABLE IF NOT EXISTS `announcements` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `message` text NOT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `expiry_date` date DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=MyISAM AUTO_INCREMENT=2 DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `announcements`
--

INSERT INTO `announcements` (`id`, `message`, `is_active`, `expiry_date`, `created_at`) VALUES
(1, 'Welcome to CarabaoHub! The official digital portal for Marinduque\'s Agricultural Sector. Explore our new Market Valuation features.', 1, '2026-03-31', '2026-03-24 05:57:19');

-- --------------------------------------------------------

--
-- Table structure for table `article_feedback`
--

DROP TABLE IF EXISTS `article_feedback`;
CREATE TABLE IF NOT EXISTS `article_feedback` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `article_id` int(11) NOT NULL,
  `user_ip` varchar(45) DEFAULT NULL,
  `feedback_type` enum('up','down') NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `article_id` (`article_id`)
) ENGINE=MyISAM AUTO_INCREMENT=2 DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `article_feedback`
--

INSERT INTO `article_feedback` (`id`, `article_id`, `user_ip`, `feedback_type`, `created_at`) VALUES
(1, 4, '::1', 'up', '2026-03-24 04:01:09');

-- --------------------------------------------------------

--
-- Table structure for table `buyer_leads`
--

DROP TABLE IF EXISTS `buyer_leads`;
CREATE TABLE IF NOT EXISTS `buyer_leads` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `buyer_id` int(11) NOT NULL,
  `commodity_name` varchar(255) NOT NULL,
  `category` enum('Crop','Livestock','Fishery') NOT NULL,
  `preferred_unit` varchar(50) DEFAULT 'kg',
  `quantity_needed` decimal(10,2) NOT NULL,
  `budget_range` varchar(100) DEFAULT NULL,
  `municipality` varchar(100) NOT NULL,
  `status` enum('Open','Reserved','Sold','Cancelled') DEFAULT 'Open',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=MyISAM AUTO_INCREMENT=18 DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `buyer_leads`
--

INSERT INTO `buyer_leads` (`id`, `buyer_id`, `commodity_name`, `category`, `preferred_unit`, `quantity_needed`, `budget_range`, `municipality`, `status`, `created_at`) VALUES
(1, 20, '2 Baboy', 'Livestock', 'heads', 2.00, '5000', 'Boac', 'Open', '2026-04-15 05:32:51'),
(2, 20, 'Pechay na pula', 'Crop', 'kg', 23.00, '5000', 'Boac', 'Open', '2026-04-15 05:38:18'),
(3, 20, 'Cacao', 'Crop', 'kg', 100.00, '4000', 'Boac', 'Cancelled', '2026-04-15 05:42:45'),
(5, 20, 'kalamansi', 'Crop', 'kg', 25.00, '50', 'Boac', 'Reserved', '2026-04-15 06:02:19'),
(6, 4, 'Fresh Tilapia', 'Fishery', 'kg', 100.00, '10000', 'Boac', 'Open', '2026-04-20 01:30:51'),
(7, 17, 'Corn', 'Crop', 'kg', 10.00, '800', 'Boac', 'Open', '2026-04-20 05:43:30'),
(8, 23, 'Camote', 'Livestock', 'kg', 5.00, '100', 'Santa Cruz', 'Open', '2026-04-20 05:45:47'),
(9, 23, 'calamansi', 'Livestock', 'kg', 1.50, '50', 'Santa Cruz', 'Open', '2026-04-20 05:46:44'),
(10, 17, 'Mango Carabao', 'Crop', 'kg', 20.00, '1500-2000', 'Boac', 'Open', '2026-04-20 05:48:52'),
(11, 17, 'Mango Carabao', 'Crop', 'kg', 20.00, '2000', 'Boac', 'Open', '2026-04-20 05:50:22'),
(12, 17, 'Corn', 'Crop', 'kg', 10.00, '800', 'Boac', 'Open', '2026-04-20 05:56:40'),
(13, 17, 'chicken', 'Livestock', 'kg', 5.00, '1500', 'Boac', 'Open', '2026-04-20 06:02:43'),
(14, 17, 'Watermelon', 'Crop', 'pcs', 3.00, '500', 'Boac', 'Open', '2026-04-20 06:14:18'),
(15, 17, 'Patatas', 'Crop', 'sacks', 1.00, '2500', 'Boac', 'Open', '2026-04-20 06:16:56'),
(16, 17, 'Carrot', 'Crop', 'kg', 5.00, '500', 'Boac', 'Open', '2026-04-20 06:19:14'),
(17, 17, 'Onion / Garlic ', 'Crop', 'sacks', 1.00, '1000', 'Boac', 'Open', '2026-04-20 06:24:26');

-- --------------------------------------------------------

--
-- Table structure for table `buyer_shortlist`
--

DROP TABLE IF EXISTS `buyer_shortlist`;
CREATE TABLE IF NOT EXISTS `buyer_shortlist` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `buyer_id` int(11) NOT NULL,
  `item_id` int(11) NOT NULL,
  `added_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Table structure for table `crop_library`
--

DROP TABLE IF EXISTS `crop_library`;
CREATE TABLE IF NOT EXISTS `crop_library` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `crop_name` varchar(100) NOT NULL,
  `category` enum('Cereal','HVCDP','Legumes','Root Crops') NOT NULL,
  `days_to_veg` int(11) NOT NULL,
  `days_to_rep` int(11) NOT NULL,
  `days_to_mat` int(11) NOT NULL,
  `total_days` int(11) NOT NULL,
  `expected_yield` decimal(10,2) DEFAULT NULL,
  `unit` varchar(20) DEFAULT 'metric tons',
  `description` text DEFAULT NULL,
  `crop_image` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=MyISAM AUTO_INCREMENT=23 DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `crop_library`
--

INSERT INTO `crop_library` (`id`, `crop_name`, `category`, `days_to_veg`, `days_to_rep`, `days_to_mat`, `total_days`, `expected_yield`, `unit`, `description`, `crop_image`, `created_at`) VALUES
(6, 'Palay (Inbred)', 'Cereal', 20, 55, 85, 110, NULL, 'metric tons', NULL, NULL, '2026-04-13 07:00:30'),
(7, 'Palay (Hybrid)', 'Cereal', 18, 50, 80, 105, NULL, 'metric tons', NULL, NULL, '2026-04-13 07:00:30'),
(8, 'Yellow Corn', 'Cereal', 15, 45, 75, 100, NULL, 'metric tons', NULL, NULL, '2026-04-13 07:00:30'),
(9, 'White Corn', 'Cereal', 15, 40, 70, 90, NULL, 'metric tons', NULL, NULL, '2026-04-13 07:00:30'),
(10, 'Eggplant (Talong)', 'HVCDP', 25, 60, 90, 120, NULL, 'metric tons', NULL, NULL, '2026-04-13 07:00:30'),
(11, 'Tomato (Kamatis)', 'HVCDP', 20, 50, 75, 90, NULL, 'metric tons', NULL, NULL, '2026-04-13 07:00:30'),
(12, 'Ampalaya', 'HVCDP', 20, 45, 70, 85, NULL, 'metric tons', NULL, NULL, '2026-04-13 07:00:30'),
(13, 'Sitaw', 'HVCDP', 15, 40, 55, 65, NULL, 'metric tons', NULL, NULL, '2026-04-13 07:00:30'),
(14, 'Okra', 'HVCDP', 15, 45, 60, 75, NULL, 'metric tons', NULL, NULL, '2026-04-13 07:00:30'),
(15, 'Sili (Labuyo)', 'HVCDP', 30, 70, 100, 130, NULL, 'metric tons', NULL, NULL, '2026-04-13 07:00:30'),
(16, 'Pechay', 'HVCDP', 7, 15, 25, 30, NULL, 'metric tons', NULL, NULL, '2026-04-13 07:00:30'),
(17, 'Mustasa', 'HVCDP', 7, 18, 28, 35, NULL, 'metric tons', NULL, NULL, '2026-04-13 07:00:30'),
(18, 'Cassava (Kamoteng Kahoy)', '', 60, 150, 240, 300, NULL, 'metric tons', NULL, NULL, '2026-04-13 07:00:30'),
(19, 'Sweet Potato (Kamote)', '', 30, 60, 90, 120, NULL, 'metric tons', NULL, NULL, '2026-04-13 07:00:30'),
(21, 'Cacao', 'HVCDP', 30, 90, 60, 180, 0.50, 'Kilograms', 'Common varieties include UF18, BR25, or PBC123. Prefers shaded areas during early growth and well-drained soil.', NULL, '2026-04-13 07:10:47');

-- --------------------------------------------------------

--
-- Table structure for table `crop_monitorings`
--

DROP TABLE IF EXISTS `crop_monitorings`;
CREATE TABLE IF NOT EXISTS `crop_monitorings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `farmer_id` int(11) DEFAULT NULL,
  `crop_id` int(11) DEFAULT NULL,
  `area_planted` decimal(10,2) DEFAULT NULL,
  `planting_date` date DEFAULT NULL,
  `expected_harvest_date` date DEFAULT NULL,
  `land_preparation_cost` decimal(10,2) DEFAULT NULL,
  `status` enum('Standing','Harvested','Damaged') DEFAULT 'Standing',
  `damage_percent` int(11) DEFAULT 0,
  `damage_cause` varchar(100) DEFAULT NULL,
  `remarks` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=MyISAM AUTO_INCREMENT=10 DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `crop_monitorings`
--

INSERT INTO `crop_monitorings` (`id`, `farmer_id`, `crop_id`, `area_planted`, `planting_date`, `expected_harvest_date`, `land_preparation_cost`, `status`, `damage_percent`, `damage_cause`, `remarks`, `created_at`) VALUES
(1, 1, 12, 0.02, '2026-02-06', NULL, NULL, 'Damaged', 80, 'Typhoon', '', '2026-03-25 08:21:54'),
(2, 4, 7, 1.00, '2026-03-13', NULL, NULL, 'Damaged', 50, 'Drought', 'Nasira nung malakas na ulan\n[Auto-Report: 90% damage due to Typhoon]\n[Auto-Report: 50% damage due to Drought]', '2026-03-25 08:22:14'),
(3, 2, 11, 0.25, '2026-03-12', NULL, NULL, 'Standing', 0, '', '', '2026-03-25 08:40:30'),
(4, 3, 8, 2.00, '2026-01-03', NULL, NULL, 'Standing', 0, '', '', '2026-03-25 08:41:06'),
(5, 46, 16, 0.50, '2026-04-13', NULL, NULL, 'Standing', 0, NULL, 'Initial planting record created.', '2026-04-13 07:08:37'),
(6, 1, 21, 1.00, '2026-04-13', NULL, NULL, 'Standing', 0, NULL, 'Initial planting record created.', '2026-04-13 07:23:40'),
(7, 14, 9, 0.50, '2026-04-13', NULL, NULL, 'Standing', 0, NULL, 'Initial planting record created.', '2026-04-13 08:02:50'),
(8, 15, 11, 0.25, '2026-04-03', NULL, NULL, 'Standing', 0, NULL, 'Initial planting record created.', '2026-04-13 08:03:08'),
(9, 33, 16, 0.40, '2026-04-01', NULL, NULL, 'Standing', 0, NULL, 'Initial planting record created.', '2026-04-13 08:03:25');

-- --------------------------------------------------------

--
-- Table structure for table `farmers`
--

DROP TABLE IF EXISTS `farmers`;
CREATE TABLE IF NOT EXISTS `farmers` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `full_name` varchar(150) NOT NULL,
  `rsbsa_number` varchar(50) DEFAULT NULL,
  `gender` enum('Male','Female','Other') DEFAULT NULL,
  `birthday` date DEFAULT NULL,
  `contact_no` varchar(20) DEFAULT NULL,
  `category` enum('Farmer','Fisherfolk','Livestock') NOT NULL,
  `commodity` varchar(100) NOT NULL,
  `area_size` decimal(10,2) DEFAULT NULL,
  `latitude` decimal(10,8) DEFAULT NULL,
  `longitude` decimal(11,8) DEFAULT NULL,
  `municipality` varchar(100) DEFAULT NULL,
  `barangay` varchar(100) DEFAULT NULL,
  `association_cluster` varchar(150) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM AUTO_INCREMENT=58 DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `farmers`
--

INSERT INTO `farmers` (`id`, `full_name`, `rsbsa_number`, `gender`, `birthday`, `contact_no`, `category`, `commodity`, `area_size`, `latitude`, `longitude`, `municipality`, `barangay`, `association_cluster`) VALUES
(1, 'Juan Dela Cruz', NULL, NULL, NULL, '09123456781', 'Farmer', 'Palay', 1.50, 13.44740000, 121.83350000, 'Boac', 'Malusak', NULL),
(2, 'Maria Clara Santos', NULL, NULL, NULL, '09123456782', 'Livestock', 'Native Chicken', 0.25, 13.44210000, 121.83890000, 'Boac', 'Cawit', NULL),
(3, 'Ricardo Ramos', NULL, NULL, NULL, '09123456783', 'Farmer', 'Banana', 2.10, 13.45500000, 121.84500000, 'Boac', 'Tanza', NULL),
(4, 'Luzviminda Reyes', NULL, NULL, NULL, '09123456784', 'Fisherfolk', 'Tilapia', 0.50, 13.43800000, 121.82500000, 'Boac', 'Laylay', NULL),
(5, 'Antonio Luna', '17-40-01-001-000006', 'Male', '2002-02-05', '09123456785', 'Farmer', 'Corn', 1.80, 13.43250000, 121.86920000, 'Boac', 'Bamban ', 'Bamban FA'),
(6, 'Pedring Magtanggol', NULL, NULL, NULL, '09123456786', 'Farmer', 'Copra', 3.50, 13.48800000, 121.85500000, 'Mogpog', 'Market Site', NULL),
(7, 'Elena Guerrero', NULL, NULL, NULL, '09123456787', 'Livestock', 'Swine', 0.15, 13.49200000, 121.86000000, 'Mogpog', 'Janagdong', NULL),
(8, 'Santi Malabanan', NULL, NULL, NULL, '09123456788', 'Fisherfolk', 'Crabs', 0.80, 13.51000000, 121.84000000, 'Mogpog', 'Balanacan', NULL),
(9, 'Tomas Pinpin', '17-40-01-001-000021', 'Male', '2006-03-08', '09123456789', 'Farmer', 'Cassava', 1.20, 13.48500000, 121.86500000, 'Mogpog', 'Manggpinig', NULL),
(10, 'Gregoria de Jesus', NULL, NULL, NULL, '09123456790', 'Farmer', 'Ube', 0.75, 13.47500000, 121.87000000, 'Mogpog', 'Capayang', NULL),
(11, 'Benigno Ramos', '17-11-31-221-002121', 'Male', '2020-05-05', '09123456791', 'Fisherfolk', 'Bangus', 0.25, 13.33610000, 121.83740000, 'Gasan', 'Pangi', 'Pangi FA'),
(12, 'Paciano Rizal', NULL, NULL, NULL, '09123456792', 'Farmer', 'Coconut', 4.20, 13.32500000, 121.85500000, 'Gasan', 'Bacong-bacong', NULL),
(13, 'Marcelo del Pilar', NULL, NULL, NULL, '09123456793', 'Livestock', 'Goat', 0.50, 13.33500000, 121.86500000, 'Gasan', 'Libtangin', NULL),
(14, 'Melchora Aquino', NULL, NULL, NULL, '09123456794', 'Farmer', 'Vegetables', 0.30, 13.30500000, 121.83500000, 'Gasan', 'Mahunig', NULL),
(15, 'Diego Silang', NULL, NULL, NULL, '09123456795', 'Farmer', 'Mango', 2.50, 13.34500000, 121.87500000, 'Gasan', 'Banot', NULL),
(16, 'Gabriela Silang', NULL, NULL, NULL, '09123456796', 'Farmer', 'Ginger', 0.60, 13.25500000, 121.93500000, 'Buenavista', 'Lipata', NULL),
(17, 'Andres Bonifacios', '17-40-21-101-000006', 'Male', '2022-11-15', '09123456797', 'Fisherfolk', 'Cassava', 2.00, 13.33470000, 121.86100000, 'Gasan', 'Tiguion', 'Tiglayan FA'),
(18, 'Emilio Jacinto', NULL, NULL, NULL, '09123456798', 'Farmer', 'Arrowroot', 1.10, 13.26500000, 121.92500000, 'Buenavista', 'Caigangan', NULL),
(19, 'Apolinario Mabini', NULL, NULL, NULL, '09123456799', 'Livestock', 'Cattle', 5.00, 13.27500000, 121.91500000, 'Buenavista', 'Bicas-bicas', NULL),
(20, 'Jose Burgos', NULL, NULL, NULL, '09123456800', 'Farmer', 'Dragon Fruit', 0.40, 13.24000000, 121.95500000, 'Buenavista', 'Malbog', NULL),
(21, 'Mariano Gomez', NULL, NULL, NULL, '09123456801', 'Farmer', 'Palay', 3.20, 13.47500000, 122.02500000, 'Santa Cruz', 'Banogbog', NULL),
(22, 'Jacinto Zamora', NULL, NULL, NULL, '09123456802', 'Fisherfolk', 'Lapu-lapu', 0.00, 13.48500000, 122.03500000, 'Santa Cruz', 'Buyabod', NULL),
(23, 'Teresa Magbanua', NULL, NULL, NULL, '09123456803', 'Livestock', 'Carabao', 2.00, 13.46500000, 122.01500000, 'Santa Cruz', 'Maniwaya', NULL),
(24, 'Vicente Lim', NULL, NULL, NULL, '09123456804', 'Farmer', 'Pineapple', 1.40, 13.45500000, 122.04500000, 'Santa Cruz', 'Alobo', NULL),
(25, 'Jose Abad Santos', NULL, NULL, NULL, '09123456805', 'Farmer', 'Calamansi', 0.90, 13.49500000, 122.05500000, 'Santa Cruz', 'Kilo-kilo', NULL),
(26, 'Gliceria Marella', NULL, NULL, NULL, '09123456806', 'Livestock', 'Sheep', 1.20, 13.31500000, 122.08500000, 'Torrijos', 'Poctoy', NULL),
(27, 'Felipe Agoncillo', NULL, NULL, NULL, '09123456807', 'Farmer', 'Sweet Potato', 0.85, 13.32500000, 122.09500000, 'Torrijos', 'Marlangga', NULL),
(28, 'Macario Sakay', NULL, NULL, NULL, '09123456808', 'Fisherfolk', 'Lobster', 0.00, 13.30500000, 122.07500000, 'Torrijos', 'Matuyatuya', NULL),
(29, 'Artemio Ricarte', NULL, NULL, NULL, '09123456809', 'Farmer', 'Peanuts', 0.45, 13.33500000, 122.10500000, 'Torrijos', 'Bonliw', NULL),
(30, 'Librada Avelino', NULL, NULL, NULL, '09123456810', 'Farmer', 'Cacao', 1.15, 13.29500000, 122.06500000, 'Torrijos', 'Dampulan', NULL),
(31, 'Juancho Trivino', NULL, NULL, NULL, '09123456811', 'Fisherfolk', 'Blue Marlin', 0.00, 13.32100000, 121.83200000, 'Gasan', 'Banot', NULL),
(32, 'Elena Adlawan', NULL, NULL, NULL, '09123456812', 'Farmer', 'Cacao', 1.75, 13.33200000, 121.84800000, 'Gasan', 'Masiga', NULL),
(33, 'Roberto \'Bert\' Lingon', NULL, NULL, NULL, '09123456813', 'Livestock', 'Native Pig', 0.10, 13.31800000, 121.85900000, 'Gasan', 'Tidong', NULL),
(34, 'Simeon Ola', NULL, NULL, NULL, '09123456814', 'Farmer', 'Banana (Saba)', 2.50, 13.34100000, 121.86800000, 'Gasan', 'Tabionan', NULL),
(35, 'Lola Sayong', NULL, NULL, NULL, '09123456815', 'Farmer', 'Root Crops', 0.45, 13.30200000, 121.84200000, 'Gasan', 'Pangi', NULL),
(36, 'Kiko Matsing', NULL, NULL, NULL, '09123456816', 'Fisherfolk', 'Sardines', 0.00, 13.29500000, 121.82800000, 'Gasan', 'Bacong-bacong', NULL),
(37, 'Rosa Mistica', NULL, NULL, NULL, '09123456817', 'Farmer', 'Vegetables', 0.20, 13.33800000, 121.85200000, 'Gasan', 'Dili', NULL),
(38, 'Mario \'Onyok\' Velasco', NULL, NULL, NULL, '09123456818', 'Livestock', 'Broiler Chicken', 0.30, 13.32500000, 121.86500000, 'Gasan', 'Libtangin', NULL),
(39, 'Crisostomo Ibarra', NULL, NULL, NULL, '09123456819', 'Farmer', 'Coconut', 5.00, 13.35200000, 121.88200000, 'Gasan', 'Matatag', NULL),
(40, 'Maria Makiling', NULL, NULL, NULL, '09123456820', 'Farmer', 'Citrus', 1.20, 13.34800000, 121.87200000, 'Gasan', 'Cabugao', NULL),
(46, 'Angel Locsin', '17-40-01-011-020806', 'Female', '1990-08-22', '09123456785', 'Farmer', 'Tomato', 0.25, 13.44230000, 121.82580000, 'Boac', 'Banbangalon ', 'Banbangalon FA'),
(51, 'Jonas Hizole', '17-40-01-001-000006', 'Male', '2006-09-03', '09123456797', 'Fisherfolk', 'Tilapia', 0.04, 13.38170000, 121.86010000, 'Boac', 'Tugos', 'Tugos FA'),
(54, 'Domingo Landoy', '17-46-71-221-002121', 'Female', '1981-07-08', '191313232323', 'Farmer', 'cacao', 1.50, 13.41920000, 121.85450000, 'Boac', 'Maybo', 'Maybo FA'),
(55, 'Elena Laririt', '17-40-01-001-000021', 'Female', '1970-06-18', '09123456797', 'Farmer', 'Cacao', 0.50, 13.44950000, 122.09160000, 'Santa Cruz', 'Tamayo', 'tamayo FA'),
(56, 'Daniel Padilla', '17-40-01-001-111111', 'Male', '2000-03-01', '00000000000', 'Farmer', 'Cacao', 2.50, 13.47660000, 121.84060000, 'Boac', 'Buliasnin', 'Mansabang FA'),
(57, 'Badong Bading', '17-40-01-001-000006', 'Male', '1998-04-08', '09123456797', 'Fisherfolk', 'Bangus and Tilapia', 0.00, 13.44590000, 121.83000000, 'Boac', 'Santol', 'Santol');

-- --------------------------------------------------------

--
-- Table structure for table `farmer_reviews`
--

DROP TABLE IF EXISTS `farmer_reviews`;
CREATE TABLE IF NOT EXISTS `farmer_reviews` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `farmer_id` int(11) NOT NULL,
  `buyer_id` int(11) NOT NULL,
  `rating` int(11) DEFAULT NULL CHECK (`rating` >= 1 and `rating` <= 5),
  `review_text` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Table structure for table `hero_slides`
--

DROP TABLE IF EXISTS `hero_slides`;
CREATE TABLE IF NOT EXISTS `hero_slides` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `image_path` varchar(255) NOT NULL,
  `title` varchar(100) DEFAULT NULL,
  `description` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=MyISAM AUTO_INCREMENT=5 DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `hero_slides`
--

INSERT INTO `hero_slides` (`id`, `image_path`, `title`, `description`, `is_active`, `created_at`) VALUES
(1, 'images/slider/slide_1774330451.jpg', 'Monitoring ng Kalusugan ng Hayop', 'Pinadaling pag-track sa bakuna at kalusugan ng mga kalabaw at baka sa bawat munisipyo.', 1, '2026-03-24 05:34:11'),
(2, 'images/slider/slide_1774331242.jpg', 'Smart Farming sa Marinduque', 'Gamit ang teknolohiya para sa mas mabilis at episyenteng pagpaparehistro ng mga magsasaka at mangingisda.', 1, '2026-03-24 05:47:22'),
(3, 'images/slider/slide_1774331353.jpg', 'Mula sa Bukid, Diretso sa Mamimili', 'Tulay sa pagitan ng mga magsasaka at merkado upang masiguro ang tamang presyo at sariwang ani.', 1, '2026-03-24 05:49:13'),
(4, 'images/slider/slide_1774331411.jpg', 'Agri-Intelligence para sa Probinsya', 'Real-time na datos at analytics para sa mas matalinong pagpaplano ng agrikultura sa ating lalawigan.', 1, '2026-03-24 05:50:11');

-- --------------------------------------------------------

--
-- Table structure for table `marketplace`
--

DROP TABLE IF EXISTS `marketplace`;
CREATE TABLE IF NOT EXISTS `marketplace` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `farmer_id` int(11) DEFAULT NULL,
  `item_name` varchar(100) NOT NULL,
  `category` enum('Crop','Livestock','Fishery') NOT NULL,
  `price` decimal(10,2) DEFAULT 0.00,
  `quantity` int(11) DEFAULT 1,
  `unit` varchar(50) DEFAULT 'kg',
  `status` enum('Available','Sold') DEFAULT 'Available',
  `image_path` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=MyISAM AUTO_INCREMENT=28 DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `marketplace`
--

INSERT INTO `marketplace` (`id`, `farmer_id`, `item_name`, `category`, `price`, `quantity`, `unit`, `status`, `image_path`, `created_at`) VALUES
(15, 13, 'Cucumber ', 'Crop', 50.00, 50, 'kg', 'Sold', '../assets/uploads/market/PROD_1776664167_69e5be67a49fb.jpg', '2026-04-20 05:49:27'),
(14, 13, 'Tomatoes ', 'Crop', 30.00, 25, 'kg', 'Available', '../assets/uploads/market/PROD_1776664121_69e5be391cc25.jpg', '2026-04-20 05:48:41'),
(13, 6, 'Pepino', 'Crop', 50.00, 100, 'kg', 'Available', '../assets/uploads/market/PROD_1776332002_69e0ace27354b.jpg', '2026-04-16 09:33:22'),
(11, 6, 'Pechay', 'Crop', 20.00, 100, 'kg', 'Available', '../assets/uploads/market/PROD_1776331854_69e0ac4e92213.webp', '2026-04-16 09:30:54'),
(12, 6, 'Talong', 'Crop', 40.00, 100, 'kg', 'Available', '../assets/uploads/market/PROD_1776331899_69e0ac7bbf74c.jpg', '2026-04-16 09:31:39'),
(9, 3, 'Bangus', 'Fishery', 100.00, 50, 'kg', 'Available', '../assets/uploads/market/PROD_1776330706_69e0a7d2401e7.jpg', '2026-04-16 09:11:46'),
(10, 3, 'Tilapia', 'Fishery', 120.00, 100, 'kg', 'Available', '../assets/uploads/market/PROD_1776330792_69e0a828da0ac.jpg', '2026-04-16 09:13:12'),
(16, 13, 'Kalabasa', 'Crop', 35.00, 20, 'kg', 'Sold', '../assets/uploads/market/PROD_1776664225_69e5bea1e22a2.jpg', '2026-04-20 05:50:25'),
(17, 13, 'Raddish', 'Crop', 25.00, 15, 'kg', 'Available', '../assets/uploads/market/PROD_1776664284_69e5bedcc4963.jpg', '2026-04-20 05:51:24'),
(18, 13, 'Saging na saba', 'Crop', 25.00, 30, 'kg', 'Available', '../assets/uploads/market/PROD_1776664350_69e5bf1e37dba.jpg', '2026-04-20 05:52:30'),
(19, 13, 'Okra', 'Crop', 15.00, 10, 'kg', 'Available', '../assets/uploads/market/PROD_1776664399_69e5bf4f98ef9.webp', '2026-04-20 05:53:19'),
(20, 13, 'Corn', 'Crop', 50.00, 30, 'kg', 'Available', '../assets/uploads/market/PROD_1776664677_69e5c06586ce4.jpg', '2026-04-20 05:57:57'),
(21, 13, 'Camote', 'Crop', 45.00, 15, 'kg', 'Sold', '../assets/uploads/market/PROD_1776665042_69e5c1d23fbde.jpg', '2026-04-20 06:04:02'),
(22, 13, 'Calamansi', 'Crop', 20.00, 15, 'kg', 'Sold', '../assets/uploads/market/PROD_1776665100_69e5c20ca7ded.jpg', '2026-04-20 06:05:00'),
(23, 16, 'Sheep', 'Livestock', 5000.00, 5, 'head', 'Available', '../assets/uploads/market/PROD_1776667436_69e5cb2cb0829.jpg', '2026-04-20 06:43:56'),
(24, 16, 'Kambing', 'Livestock', 8000.00, 5, 'head', 'Sold', '../assets/uploads/market/PROD_1776667483_69e5cb5b935fb.webp', '2026-04-20 06:44:43'),
(25, 13, 'Tilapia', 'Fishery', 160.00, 10, 'Kg', 'Available', '../assets/uploads/market/PROD_1776667891_69e5ccf374fd5.jpg', '2026-04-20 06:51:31'),
(26, 13, 'Chicken', 'Livestock', 200.00, 70, 'pcs', 'Available', '../assets/uploads/market/PROD_1776668007_69e5cd675c7d0.jpg', '2026-04-20 06:53:27'),
(27, 13, 'Siling labuyo', 'Crop', 20.00, 60, 'kg', 'Available', '../assets/uploads/market/PROD_1776668164_69e5ce043fb7f.png', '2026-04-20 06:56:04');

-- --------------------------------------------------------

--
-- Table structure for table `messages`
--

DROP TABLE IF EXISTS `messages`;
CREATE TABLE IF NOT EXISTS `messages` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `sender_id` int(11) NOT NULL,
  `receiver_id` int(11) NOT NULL,
  `product_id` int(11) DEFAULT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=35 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `messages`
--

INSERT INTO `messages` (`id`, `sender_id`, `receiver_id`, `product_id`, `message`, `is_read`, `created_at`) VALUES
(1, 20, 4, 8, 'hi pabili', 0, '2026-04-15 07:19:24'),
(2, 20, 4, 8, 'magakano yaan bakang bata?', 0, '2026-04-15 07:22:09'),
(3, 20, 4, 6, 'Hello! I am interested in your listing: Baboy na Tomboy. Is this still available?', 0, '2026-04-15 07:22:31'),
(4, 20, 16, 3, 'pabili ng ida', 1, '2026-04-15 07:22:58'),
(5, 20, 16, NULL, 'yung may kasamang gata', 1, '2026-04-15 07:23:08'),
(6, 20, 4, 5, 'magkano ito? masarap ba?', 0, '2026-04-15 07:35:52'),
(7, 20, 4, NULL, 'hindi ba matamis? gusto ko kasi maalat lang', 0, '2026-04-15 07:36:03'),
(8, 19, 4, 8, 'pabili', 0, '2026-04-15 08:19:41'),
(9, 19, 4, 6, 'wala po ba taba ung baboy?', 0, '2026-04-15 08:41:10'),
(10, 19, 4, 8, 'bakit walang sauce ung baka?', 0, '2026-04-15 08:41:31'),
(11, 4, 3, 9, 'wala na bang tawad yaan? yang mahal', 1, '2026-04-20 01:24:03'),
(12, 3, 4, NULL, 'yang barat mo naman. pass sa barat', 1, '2026-04-20 01:25:21'),
(13, 4, 3, NULL, 'bala ka sa buhay mo. hanap n lamang ako ng mas mura', 1, '2026-04-20 01:26:26'),
(14, 3, 4, NULL, 'ok GO!', 1, '2026-04-20 01:26:55'),
(15, 3, 4, NULL, '📢 OFFER ALERT!\nI can supply 100.00 units at ₱99.00 each.\nNote: San po ang location? Deliver ko na agad ngayon.', 1, '2026-04-20 01:34:06'),
(16, 3, 4, NULL, '📢 **NEW OFFER RECEIVED**\n\nGreetings! I saw your request and I can provide the following:\n📦 **Quantity:** 100.00\n💰 **Price:** ₱90.00 per unit\n\n📝 **Farmer\'s Note:** Free delivery na boss basta sigurado.\n\n--- Sent via CarabaoHub Market Intelligence ---', 1, '2026-04-20 01:36:58'),
(17, 4, 3, NULL, 'Deal', 1, '2026-04-20 01:47:29'),
(18, 3, 4, NULL, 'Ok', 1, '2026-04-20 02:28:34'),
(19, 4, 3, NULL, 'Pakideliver now na!', 1, '2026-04-20 02:30:00'),
(20, 14, 23, NULL, '📢 OFFER ALERT!\n📦 Quantity: 100.00\n💰 Price: ₱105.00 per unit\n📝 Farmer\'s Note: Bilin ko n lhat ksama mama mo', 1, '2026-04-20 05:47:45'),
(21, 23, 14, NULL, 'g', 1, '2026-04-20 05:48:07'),
(22, 14, 23, NULL, 'San adalhin?', 1, '2026-04-20 05:49:00'),
(23, 23, 14, NULL, 'dolore', 0, '2026-04-20 05:49:07'),
(24, 23, 14, NULL, 'dolores', 0, '2026-04-20 05:49:10'),
(25, 17, 13, 16, 'hello po, kelan ang estimated delivery if I\'ll buy', 1, '2026-04-20 05:53:24'),
(26, 17, 13, 16, 'reply me rn!', 1, '2026-04-20 05:55:24'),
(27, 17, 13, NULL, '5 kl', 1, '2026-04-20 06:00:17'),
(28, 13, 17, NULL, 'Ilang kilo po ang kailangan niyo?', 1, '2026-04-20 06:00:23'),
(29, 13, 17, NULL, 'Okay noted po.', 1, '2026-04-20 06:05:18'),
(30, 13, 17, NULL, 'Saan po ang location niyo?', 1, '2026-04-20 06:05:59'),
(31, 17, 13, 21, 'here in Bangbangalon, Boac', 1, '2026-04-20 06:06:41'),
(32, 16, 17, NULL, '📢 OFFER ALERT!\n📦 Quantity: 1.00\n💰 Price: ₱1,100.00 per unit\n📝 Farmer\'s Note: pabili po', 1, '2026-04-20 06:45:12'),
(33, 16, 23, NULL, '📢 OFFER ALERT!\n📦 Quantity: 1.00\n💰 Price: ₱50.00 per unit\n📝 Farmer\'s Note: padeliver na dini yaan', 1, '2026-04-20 06:45:45'),
(34, 13, 17, NULL, '📢 OFFER ALERT!\n📦 Quantity: 30.00\n💰 Price: ₱50.00 per unit\n📝 Farmer\'s Note: Looking forward to doing business with you!', 1, '2026-04-20 06:50:33');

-- --------------------------------------------------------

--
-- Table structure for table `news_articles`
--

DROP TABLE IF EXISTS `news_articles`;
CREATE TABLE IF NOT EXISTS `news_articles` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `category` varchar(50) DEFAULT 'General',
  `title` varchar(200) NOT NULL,
  `content` text NOT NULL,
  `image_featured` varchar(255) DEFAULT NULL,
  `author_id` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `is_featured` tinyint(1) DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `author_id` (`author_id`)
) ENGINE=MyISAM AUTO_INCREMENT=7 DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `news_articles`
--

INSERT INTO `news_articles` (`id`, `category`, `title`, `content`, `image_featured`, `author_id`, `created_at`, `is_featured`) VALUES
(1, 'Success Story', 'Revolutionizing Marinduque\'s Livestock', 'Marinduque is rapidly becoming the heart of Agri-Tech innovation in the Mimaropa region. With the official launch of CarabaoHub 2.0, the Provincial Agriculture Office (PAO) is bridging the gap between traditional backyard farming and the digital future. The system introduces real-time health monitoring and simplified transport permits for livestock. According to local officials, this digital transformation aims to empower over 5,000 registered farmers by providing them with direct access to provincial veterinary services and market price transparency.', 'assets/uploads/news/news_1774321972.jpg', 1, '2026-03-24 03:08:06', 1),
(3, 'Market Trend', 'Boac and Gasan Ginger Prices See 15% Quarterly Growth', 'Local markets in Boac and Gasan have reported a significant 15% increase in organic ginger prices this quarter. This surge is attributed to the growing demand for Marinduque’s \"native dilaw\" in Manila-based organic markets. Farmers from the highland barangays of Gasan are encouraged to increase production while maintaining organic certification standards. The PAO is currently monitoring the supply chain to ensure that small-scale growers benefit directly from these higher gate prices, minimizing the role of unnecessary middlemen.', 'assets/uploads/news/news_1774322163.jpg', 1, '2026-03-24 03:16:03', 0),
(4, 'Announcement', 'Provincial Office Announces Free Livestock Vaccination Drive', 'In a move to protect the province\'s local cattle and carabao population, the Provincial Veterinary Office has announced a month-long free vaccination drive starting this April. The schedule will begin in Boac, followed by Mogpog and Gasan. This initiative targets common respiratory diseases and foot-and-mouth disease (FMD) prevention. Farmers are encouraged to bring their animals to their respective barangay halls or coordinate with their local Agricultural Extension Workers (AEWs) for on-site farm visits.', 'assets/uploads/news/news_1774322237.jpg', 1, '2026-03-24 03:17:17', 0),
(5, 'Tech Update', 'CarabaoHub Integration: System-Wide Rollout This Friday', 'The CarabaoHub system is set for a major upgrade this coming Friday. This integration allows farmers to scan their specialized ID cards at any municipal checkpoint to verify the legal transport of agricultural goods. \"No more paper trail headaches,\" says the lead developer. The update includes an offline mode for remote areas in Torrijos and Santa Cruz, ensuring that document tracking continues even without a stable internet connection. All registered users are advised to sync their apps before the scheduled maintenance at 10:00 PM.', 'assets/uploads/news/news_1774322358.jpg', 1, '2026-03-24 03:19:18', 0);

-- --------------------------------------------------------

--
-- Table structure for table `production_monitoring`
--

DROP TABLE IF EXISTS `production_monitoring`;
CREATE TABLE IF NOT EXISTS `production_monitoring` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `farmer_id` int(11) NOT NULL,
  `category` enum('Livestock','Fisheries') NOT NULL,
  `commodity_name` varchar(100) DEFAULT NULL,
  `initial_qty` int(11) NOT NULL,
  `dead_qty` int(11) DEFAULT 0,
  `transferred_qty` int(11) DEFAULT 0,
  `date_started` date NOT NULL,
  `status` enum('Active','Cleared') DEFAULT 'Active',
  `condition_status` varchar(50) DEFAULT 'Healthy',
  `remarks` text DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=MyISAM AUTO_INCREMENT=10 DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `production_monitoring`
--

INSERT INTO `production_monitoring` (`id`, `farmer_id`, `category`, `commodity_name`, `initial_qty`, `dead_qty`, `transferred_qty`, `date_started`, `status`, `condition_status`, `remarks`, `updated_at`) VALUES
(1, 4, 'Livestock', 'Carabao', 5, 1, 0, '2026-03-10', 'Active', 'Stressed', 'Initial inventory registered.\r\n[Loss Report: 1 died due to Dead on 2026-03-25]\r\n[Loss Report: 2 died due to ninakaw on 2026-03-25]\r\n[DEAD | 2026-03-25]: 22 head/s - Detail: sd\r\n[DEAD | 2026-03-25]: 1 head/s - Detail: ads\r\n[DEAD | 2026-03-25]: 20 head/s - Detail: as\n[OBSERVATION | 2026-04-13]: binenta ung ulo tapos pinanghanda sa birthday', '2026-04-13 07:39:31'),
(2, 1, 'Fisheries', 'Tilapia', 10000, 0, 0, '2026-03-07', 'Active', 'Healthy', 'Initial inventory registered.\n[OBSERVATION | 2026-03-25]: sadfsdf', '2026-03-25 09:16:16'),
(3, 3, 'Livestock', 'Baka', 2, 0, 1, '2026-03-02', 'Active', 'Healthy', 'Initial inventory registered on 2026-03-25\n[OBSERVATION | 2026-03-25]: may sakit\n[SOLD | 2026-03-25]: 1 head/s - Detail: binenta', '2026-03-25 09:23:06'),
(5, 46, 'Fisheries', 'Bangus', 1000, 0, 100, '2026-04-13', 'Active', 'Healthy', 'Initial inventory registered on 2026-04-13\n[TRANSFER | 2026-04-13]: 100 head/s - Detail: mainit over supply\n[OBSERVATION | 2026-04-13]: kinain ng pating', '2026-04-13 07:39:01'),
(6, 11, 'Fisheries', 'Tilapia', 500, 0, 0, '2026-04-01', 'Active', 'Stressed', 'Initial inventory registered on 2026-04-13\r\n[DEAD | 2026-04-13]: 5 head/s - Detail: Nakagat ng Aso', '2026-04-13 08:04:51'),
(7, 36, 'Livestock', 'Goat', 21, 7, 0, '2026-04-11', 'Active', 'Stressed', 'Initial inventory registered on 2026-04-13\n[DEAD | 2026-04-13]: 5 head/s - Detail: Nakagat ng Aso\n[THEFT | 2026-04-13]: 2 head/s - Detail: Ninakaw', '2026-04-13 08:05:19'),
(8, 32, 'Livestock', 'Swine', 3, 0, 0, '2026-04-08', 'Active', 'Healthy', 'Initial inventory registered on 2026-04-13', '2026-04-13 08:05:50'),
(9, 57, 'Fisheries', 'Bangus', 2000, 0, 0, '2026-04-01', 'Active', 'Healthy', 'Initial inventory registered on 2026-04-16', '2026-04-16 09:00:36');

-- --------------------------------------------------------

--
-- Table structure for table `reservations`
--

DROP TABLE IF EXISTS `reservations`;
CREATE TABLE IF NOT EXISTS `reservations` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `item_id` int(11) NOT NULL,
  `farmer_id` int(11) NOT NULL,
  `buyer_id` int(11) NOT NULL,
  `reservation_date` timestamp NULL DEFAULT current_timestamp(),
  `expiry_date` datetime DEFAULT NULL,
  `status` enum('Pending','Confirmed','Completed','Cancelled') DEFAULT 'Pending',
  `notes` text DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `item_id` (`item_id`),
  KEY `buyer_id` (`buyer_id`)
) ENGINE=MyISAM AUTO_INCREMENT=19 DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `reservations`
--

INSERT INTO `reservations` (`id`, `item_id`, `farmer_id`, `buyer_id`, `reservation_date`, `expiry_date`, `status`, `notes`) VALUES
(4, 8, 4, 20, '2026-04-15 07:01:15', '2026-04-17 15:01:15', 'Pending', 'Bibisitahin namin yan bukas'),
(5, 2, 39, 19, '2026-04-15 08:18:49', '2026-04-17 16:18:49', 'Pending', ''),
(6, 8, 4, 19, '2026-04-15 08:19:02', '2026-04-17 16:19:02', 'Pending', ''),
(7, 6, 4, 19, '2026-04-15 08:19:10', '2026-04-17 16:19:10', 'Pending', ''),
(9, 9, 3, 4, '2026-04-20 01:24:22', '2026-04-22 09:24:22', 'Pending', ''),
(10, 16, 13, 17, '2026-04-20 05:54:38', '2026-04-22 13:54:38', 'Completed', ''),
(11, 18, 13, 17, '2026-04-20 05:57:09', '2026-04-22 13:57:09', 'Pending', ''),
(12, 21, 13, 17, '2026-04-20 06:05:08', '2026-04-22 14:05:08', 'Completed', ''),
(13, 13, 6, 17, '2026-04-20 06:07:14', '2026-04-22 14:07:14', 'Pending', ''),
(14, 9, 3, 17, '2026-04-20 06:19:41', '2026-04-22 14:19:41', 'Pending', ''),
(15, 22, 13, 17, '2026-04-20 06:21:08', '2026-04-22 14:21:08', 'Completed', ''),
(16, 15, 13, 17, '2026-04-20 06:28:28', '2026-04-22 14:28:28', 'Completed', ''),
(17, 21, 13, 17, '2026-04-20 06:34:25', '2026-04-22 14:34:25', 'Completed', ''),
(18, 24, 16, 23, '2026-04-20 06:47:00', '2026-04-22 14:47:00', 'Completed', '');

-- --------------------------------------------------------

--
-- Table structure for table `settings`
--

DROP TABLE IF EXISTS `settings`;
CREATE TABLE IF NOT EXISTS `settings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `setting_key` varchar(50) NOT NULL,
  `setting_value` text DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `setting_key` (`setting_key`)
) ENGINE=MyISAM AUTO_INCREMENT=6 DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `settings`
--

INSERT INTO `settings` (`id`, `setting_key`, `setting_value`) VALUES
(1, 'agri_quote', 'Ang CarabaoHub ay hindi lang basta system, ito ang tulay namin sa mas magandang bukas. Napakalaking ginhawa nito para sa aming mga maliliit na magsasaka na naghahanap ng suporta mula sa gobyerno.'),
(2, 'quote_author', 'Mang Juan'),
(3, 'quote_origin', 'Local Farmer, Boac'),
(4, 'hero_title', 'Marinduque Smart Agri-Solutions.'),
(5, 'hero_subtitle', 'The official Provincial Agriculture Office Management System for the heart of the Philippines.');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
CREATE TABLE IF NOT EXISTS `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `farmer_id` int(11) DEFAULT NULL,
  `full_name` varchar(150) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` varchar(50) NOT NULL,
  `status` enum('Active','Suspended') NOT NULL DEFAULT 'Active',
  `municipality` varchar(100) DEFAULT NULL,
  `contact_no` varchar(20) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `last_activity` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`)
) ENGINE=MyISAM AUTO_INCREMENT=24 DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `farmer_id`, `full_name`, `username`, `password`, `role`, `status`, `municipality`, `contact_no`, `created_at`, `last_activity`) VALUES
(1, NULL, 'Jerald Mabuti', 'admin', '$2y$10$M6zgd5fQozY9PjXSyQ6BDuzmcP5ksY6iOJMbXIEnP3u/1dr.29gly', 'Admin', 'Active', 'Provincial', '09123456789', '2026-04-16 06:18:23', '2026-04-20 15:33:54'),
(2, NULL, 'Boac AEW', 'boac.aew', '$2y$10$bQ7e1I1PC25r38H02cqQ6uk.DOzAd9l/zsvdWTRKeRRnc9re/cgHO', 'AEW', 'Active', 'Boac', '0912345679', '2026-04-16 06:25:17', '2026-04-20 15:35:23'),
(3, 57, 'Badong Bading', 'badong.bading', '$2y$10$CtCRYdY6L3/Vdky8trzhfOx29ezSvh2mTyytpkiZHqSnoTWabdC9G', 'Farmer', 'Active', 'Boac', '09123456797', '2026-04-16 08:59:08', '2026-04-20 10:33:29'),
(4, NULL, 'Lebron James', 'lebron.james@gmail.com', '$2y$10$CtCRYdY6L3/Vdky8trzhfOx29ezSvh2mTyytpkiZHqSnoTWabdC9G', 'Market', 'Active', 'Boac', NULL, '2026-04-16 09:20:26', '2026-04-20 10:30:02'),
(5, NULL, 'Mogpog AEW', 'mogpog.aew', '$2y$10$zVVoTF.ypqY0kXyno4YBquP3zKyLXJjSphzDHuOUEe0mRiRtHUeTa', 'AEW', 'Active', 'Mogpog', '09123456797', '2026-04-16 09:26:20', '2026-04-20 11:47:10'),
(6, 9, 'Mogpog Farmer', 'mogpog.farmer', '$2y$10$MIbCBJ1C2LXbWdzDokkvZ.LTe1Gi/hI3Cg/vkHKU6H25lar6uuYCS', 'Farmer', 'Active', 'Mogpog', '09123456789', '2026-04-16 09:27:22', '2026-04-20 11:37:23'),
(7, NULL, 'Gasan AEW', 'gasan.aew', '$2y$10$9rMCqHouM41RiQJIAfSwlu7EOQhYWZOlKkNgSus.t6vLwlzrJZOPi', 'AEW', 'Active', 'Gasan', '09123456797', '2026-04-20 03:25:36', '2026-04-20 11:48:29'),
(8, NULL, 'Buenavista AEW', 'buenavista.aew', '$2y$10$aaadPZJlt7UyK7.YRIqkhuLrJCFdasmGVF/zIvxRcxpXpDVQeYUDy', 'AEW', 'Active', 'Buenavista', '09123456797', '2026-04-20 03:26:50', '2026-04-20 11:48:05'),
(9, NULL, 'Torrijos AEW', 'torrijos.aew', '$2y$10$QT3IAB7EqsmTWJCeNr1I/eVd7AJ/QV0nXG/qnnc20RWm5RvD.b.BO', 'AEW', 'Active', 'Torrijos', '09123456797', '2026-04-20 03:27:24', '2026-04-20 11:47:48'),
(10, NULL, 'Santa Cruz AEW', 'santacruz.aew', '$2y$10$6V5ik4bQsP5CNejzo9eaHuTSmGZyxkPiSd04NyYihB.iJ9p7th7hu', 'AEW', 'Active', 'Santa Cruz', '09123456797', '2026-04-20 03:27:49', '2026-04-20 13:44:13'),
(11, 7, 'Elena Guerrero', 'elena.guerrero', '$2y$10$6hVO7j4SaOy7CGaowLelL.kYK1DpfQus7vYqF3l8eg2GrMyxt4Uua', 'Farmer', 'Active', 'Mogpog', '09123456787', '2026-04-20 03:40:09', '2026-04-20 11:40:09'),
(12, 56, 'Daniel Padilla', 'daniel.padilla', '$2y$10$b0JwffsqkDv9i08e9RVTgeBzYqej1i4pkM8NxfrR.zeNSrLnR1Sma', 'Farmer', 'Active', 'Boac', '00000000000', '2026-04-20 03:40:46', '2026-04-20 15:36:14'),
(13, 22, 'Jacinto Zamora', 'jacinto.zamora', '$2y$10$K0.4lJRhjFaa65V.xabuJO5LwtVCJEHE0lu9iceVjazYL3jOhv./G', 'Farmer', 'Active', 'Santa Cruz', '09123456802', '2026-04-20 03:41:16', '2026-04-20 15:54:03'),
(14, 28, 'Macario Sakay', 'macario.sakay', '$2y$10$LfwE0k13cvCO8IboRwyFcuFisKh5I7oCqLZ6TLNZyoEXdDBJgJs3a', 'Farmer', 'Active', 'Torrijos', '09123456808', '2026-04-20 03:41:33', '2026-04-20 13:50:10'),
(15, 20, 'Jose Burgos', 'jose.burgos', '$2y$10$dAmNsGmz8unwcIHruiuGgOD5xv1rhHeWTM.Z/AE.3E7pBjpX/GZbC', 'Farmer', 'Active', 'Buenavista', '09123456800', '2026-04-20 03:41:52', '2026-04-20 11:41:52'),
(16, 14, 'Melchora Aquino', 'melchora.aquino', '$2y$10$orttvHGBnrMz4CGJBqb8r.UMvJnmMRZOc.G2rtN9XPyGtpsc0MEai', 'Farmer', 'Active', 'Gasan', '09123456794', '2026-04-20 03:43:01', '2026-04-20 17:40:42'),
(17, NULL, 'Boac Market', 'boac.market@carabaohub.com', '$2y$10$.6I9ReFU9a5W6tciB75uO.WhsRU0GRGB.T0LDZA1WWuTRWKXNmbj2', 'Market', 'Active', 'Boac', NULL, '2026-04-20 03:47:00', '2026-04-20 15:42:54'),
(18, NULL, 'Mogpog Market', 'mogpog.market@carabaohub.com', '$2y$10$deHSoOVncg/IGzvOQflCwe9c3LcoLd0xyKPGtK06A06OqpRCL8ify', 'Market', 'Active', 'Mogpog', NULL, '2026-04-20 03:47:17', '2026-04-20 11:47:17'),
(19, NULL, 'Santa Cruz Market', 'santacruz.market@carabaohub.com', '$2y$10$UiNXj2ALYzYOpoHrhLPKQOwlUpWPifQLCVMxxuqMNtOhnrST7d1Wa', 'Market', 'Active', 'Santa Cruz', NULL, '2026-04-20 03:47:35', '2026-04-20 11:47:35'),
(20, NULL, 'Torrijos Market', 'torrijos.market@carabaohub.com', '$2y$10$IyxmjfaB4.9ptbaZjrp80.CJTOnKgPJ4BBDwiY13GC795uNGFI1Tu', 'Market', 'Active', 'Torrijos', NULL, '2026-04-20 03:47:53', '2026-04-20 11:47:53'),
(21, NULL, 'Buenavista Market', 'buenavista.market@carabaohub.com', '$2y$10$2abnZbHZcajhmNoFtd651e.cDoUyb4xpCDvHf9ueAL206.FPJOe1a', 'Market', 'Active', 'Buenavista', NULL, '2026-04-20 03:48:11', '2026-04-20 11:48:11'),
(22, NULL, 'Gasan Market', 'gasan.market@carabaohub.com', '$2y$10$olWiENrTnYm7X6YSZGGAkOQcfnpu08Yk4/BhuBi3txpZgozcMEQ.e', 'Market', 'Active', 'Gasan', NULL, '2026-04-20 03:48:25', '2026-04-20 11:48:25'),
(23, NULL, 'Daniel Mark Reodique ', 'danielmarkreodique21@gmail.com', '$2y$10$9KSNoKa08BlunjfHvzw76eBNPBhEwUDiBzaancKSsBqbhAlBzD3Oq', 'Market', 'Active', 'Santa Cruz', NULL, '2026-04-20 05:44:45', '2026-04-20 15:21:26');
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
