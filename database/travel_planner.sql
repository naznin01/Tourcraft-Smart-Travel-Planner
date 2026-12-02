-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1:3306
-- Generation Time: Nov 25, 2026 at 03:24 PM
-- Server version: 8.0.45
-- PHP Version: 8.3.36

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `travel_planner`
--

DELIMITER $$
--
-- Procedures
--
$$

$$

--
-- Functions
--
$$

$$

DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `activities`
--

CREATE TABLE `activities` (
  `activity_id` int NOT NULL,
  `destination_id` int NOT NULL,
  `activity_name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `category` varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `base_cost` decimal(10,2) DEFAULT '0.00'
) ;

--
-- Dumping data for table `activities`
--

INSERT INTO `activities` (`activity_id`, `destination_id`, `activity_name`, `category`, `base_cost`) VALUES
(1, 1, 'Beach Walk', 'Nature', 500.00),
(2, 1, 'Himchari Visit', 'Adventure', 800.00),
(3, 1, 'Inani Beach Visit', 'Nature', 700.00),
(4, 1, 'Marine Drive Tour', 'Sightseeing', 1000.00),
(5, 2, 'Jaflong Visit', 'Nature', 900.00),
(6, 2, 'Ratargul Forest Boat Ride', 'Adventure', 1200.00),
(7, 2, 'Tea Garden Tour', 'Nature', 600.00),
(8, 2, 'Bichanakandi Exploration', 'Nature', 800.00),
(9, 2, 'Lalakhal Boat Ride', 'Adventure', 1000.00),
(10, 2, 'Sada Pathor Exploration', 'Nature', 900.00),
(11, 2, 'Lawachara Forest Trek', 'Adventure', 1000.00),
(12, 2, 'Hum Hum Waterfall Trek', 'Trekking', 1500.00),
(13, 2, 'Madhabkunda Waterfall', 'Nature', 900.00),
(14, 2, 'Tanguar Haor Boat Trip', 'Adventure', 1200.00),
(15, 3, 'Sajek Valley View', 'Nature', 800.00),
(16, 3, 'Konglak Hill Trek', 'Adventure', 1000.00),
(17, 3, 'Helipad Sunrise', 'Sightseeing', 300.00),
(18, 3, 'Helipad Sunset', 'Sightseeing', 300.00),
(19, 3, 'Ruilui Para Village Walk', 'Culture', 400.00),
(20, 3, 'Konglak Para Visit', 'Culture', 500.00),
(21, 3, 'Cloud Photography', 'Nature', 300.00),
(22, 3, 'Mountain Jeep Ride', 'Adventure', 1000.00),
(23, 3, 'Bamboo Chicken Experience', 'Food', 700.00),
(24, 3, 'Misty Morning Walk', 'Nature', 300.00),
(25, 4, 'Nilgiri Hill View', 'Nature', 900.00),
(26, 4, 'Sangu River Boat Ride', 'Adventure', 700.00),
(27, 4, 'Chimbuk Hill Viewpoint', 'Sightseeing', 600.00),
(28, 4, 'Nilachal Sunset', 'Sightseeing', 500.00),
(29, 4, 'Nafakhum Waterfall Trek', 'Adventure', 1800.00),
(30, 4, 'Amiakhum Waterfall Trek', 'Adventure', 2000.00),
(31, 4, 'Tindu & Boro Pathor Exploration', 'Nature', 1400.00),
(32, 4, 'Debotakhum Canyon Adventure', 'Adventure', 1200.00),
(33, 4, 'Boga Lake Trekking', 'Trekking', 1500.00),
(34, 4, 'Keokradong Hiking', 'Trekking', 1600.00),
(35, 5, 'Saint Martin Beach Walk', 'Nature', 500.00),
(36, 5, 'Chera Dwip Visit', 'Sightseeing', 1200.00),
(37, 5, 'Sunset at West Beach', 'Sightseeing', 300.00),
(38, 5, 'Sunrise at East Beach', 'Sightseeing', 300.00),
(39, 5, 'Island Cycling', 'Adventure', 500.00),
(40, 5, 'Golachipa Beach Walk', 'Relaxing', 300.00),
(41, 5, 'Coral Shore Exploration', 'Nature', 600.00),
(42, 5, 'Island Village Walk', 'Culture', 400.00),
(43, 5, 'Local Seafood Experience', 'Food', 900.00),
(44, 5, 'Beachside BBQ Dinner', 'Food', 1000.00);

-- --------------------------------------------------------

--
-- Table structure for table `destinations`
--

CREATE TABLE `destinations` (
  `destination_id` int NOT NULL,
  `destination_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `destinations`
--

INSERT INTO `destinations` (`destination_id`, `destination_name`, `description`) VALUES
(1, 'Cox\'s Bazar', 'Beautiful sea beach of Bangladesh'),
(2, 'Sylhet', 'Green nature, tea gardens, rivers and waterfalls'),
(3, 'Sajek', 'Beautiful mountain destination famous for clouds and scenic views'),
(4, 'Bandarban', 'Hills, waterfalls, rivers and natural beauty'),
(5, 'Saint Martin', 'Beautiful coral island in the Bay of Bengal');

-- --------------------------------------------------------

--
-- Table structure for table `hotels`
--

CREATE TABLE `hotels` (
  `hotel_id` int NOT NULL,
  `destination_id` int NOT NULL,
  `hotel_name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `rating` decimal(2,1) DEFAULT NULL,
  `price_per_night` decimal(10,2) NOT NULL
) ;

--
-- Dumping data for table `hotels`
--

INSERT INTO `hotels` (`hotel_id`, `destination_id`, `hotel_name`, `rating`, `price_per_night`) VALUES
(1, 1, 'Sea Pearl Hotel', 4.8, 5000.00),
(2, 1, 'Hotel Sea Crown', 4.2, 2500.00),
(3, 1, 'Ocean Paradise', 4.6, 4000.00),
(4, 1, 'Long Beach Hotel', 4.5, 4000.00),
(5, 1, 'Sayeman Beach Resort', 4.6, 5500.00),
(6, 2, 'Grand Sylhet Hotel', 4.7, 4500.00),
(7, 2, 'Hotel Noorjahan', 4.1, 2200.00),
(8, 2, 'Hotel Star Pacific', 4.5, 4200.00),
(9, 2, 'Grand Sultan Tea Resort', 4.7, 6500.00),
(10, 2, 'Nirvana Inn', 4.2, 3500.00),
(11, 2, 'Nazimgarh Garden Resort', 4.6, 5500.00),
(12, 3, 'Sajek Resort', 4.5, 3500.00),
(13, 3, 'Meghpunji Resort', 4.5, 4000.00),
(14, 3, 'Runmoy Resort', 4.4, 3500.00),
(15, 3, 'Sampari Resort', 4.3, 3200.00),
(16, 3, 'Megh Machang', 4.5, 3800.00),
(17, 4, 'Hill View Resort', 4.3, 3000.00),
(18, 4, 'SAIRU Hill Resorts', 4.6, 5500.00),
(19, 4, 'Ecosense Resort', 4.3, 3500.00),
(20, 4, 'Cloudy Inn Resort', 4.2, 3000.00),
(21, 4, 'Nilgiri Hill Resort', 4.7, 5000.00),
(22, 5, 'Coral Island Resort', 4.4, 4500.00),
(23, 5, 'Mermaid Resort', 4.5, 5000.00),
(24, 5, 'Fantasy Hotel & Resort', 4.2, 3500.00),
(25, 5, 'Neel Digante Resort', 4.3, 4000.00),
(26, 5, 'Sand Castle Beach Resort', 4.2, 3800.00);

-- --------------------------------------------------------

--
-- Table structure for table `packages`
--

CREATE TABLE `packages` (
  `package_id` int NOT NULL,
  `destination_id` int NOT NULL,
  `hotel_id` int DEFAULT NULL,
  `package_name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `trip_type` varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `duration` int NOT NULL,
  `base_cost` decimal(10,2) NOT NULL,
  `discount_name` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `discount_percent` decimal(5,2) DEFAULT '0.00',
  `discount_start_date` date DEFAULT NULL,
  `discount_end_date` date DEFAULT NULL,
  `discount_active` tinyint(1) DEFAULT '0'
) ;

--
-- Dumping data for table `packages`
--

INSERT INTO `packages` (`package_id`, `destination_id`, `hotel_id`, `package_name`, `trip_type`, `duration`, `base_cost`, `discount_name`, `discount_percent`, `discount_start_date`, `discount_end_date`, `discount_active`) VALUES
(1, 1, 1, 'চল বন্ধু', 'Friends', 3, 5000.00, 'Winter Special', 25.00, '2026-12-01', '2027-02-28', 1),
(2, 1, 3, 'একান্তে বহুদূর', 'Couples', 3, 8000.00, 'Holiday Offer', 20.00, '2026-12-15', '2027-01-15', 1),
(3, 1, 1, 'Royal Tides', 'Luxury', 4, 10000.00, 'Eid Special', 15.00, '2027-03-01', '2027-04-30', 1),
(4, 2, 6, 'ঘরের মানুষ', 'Family', 4, 7000.00, NULL, 0.00, NULL, NULL, 0),
(5, 3, 12, 'Peak Vibes', 'Friends', 3, 4500.00, 'Holiday Offer', 20.00, '2026-12-15', '2027-01-15', 1),
(6, 4, 17, 'বেপরোয়া পথিক', 'Boys Trip', 3, 5500.00, NULL, 0.00, NULL, NULL, 0),
(7, 4, 18, 'Chill পাহাড়ে', 'Adventure', 3, 6000.00, 'Adventure Special', 15.00, '2026-12-01', '2027-02-28', 1),
(8, 5, 22, 'Vitamin Sea', 'Friends', 3, 7500.00, 'Island Special', 15.00, '2026-12-01', '2027-02-28', 1);

-- --------------------------------------------------------

--
-- Table structure for table `package_activities`
--

CREATE TABLE `package_activities` (
  `package_id` int NOT NULL,
  `activity_id` int NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `package_activities`
--

INSERT INTO `package_activities` (`package_id`, `activity_id`) VALUES
(1, 1),
(2, 1),
(3, 1),
(1, 2),
(3, 2),
(1, 3),
(3, 3),
(2, 4),
(3, 4),
(4, 5),
(4, 7),
(5, 15),
(5, 16),
(6, 25),
(6, 26),
(7, 27),
(7, 28),
(7, 29),
(8, 35),
(8, 36);

-- --------------------------------------------------------

--
-- Table structure for table `plan_requests`
--

CREATE TABLE `plan_requests` (
  `request_id` int NOT NULL,
  `user_id` int NOT NULL,
  `destination_id` int NOT NULL,
  `hotel_id` int DEFAULT NULL,
  `start_date` date NOT NULL,
  `days` int NOT NULL,
  `people` int NOT NULL,
  `budget` decimal(10,2) NOT NULL,
  `estimated_cost` decimal(10,2) DEFAULT '0.00',
  `trip_type` varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT NULL
) ;

--
-- Dumping data for table `plan_requests`
--

INSERT INTO `plan_requests` (`request_id`, `user_id`, `destination_id`, `hotel_id`, `start_date`, `days`, `people`, `budget`, `estimated_cost`, `trip_type`) VALUES
(1, 2, 1, 2, '2027-01-10', 3, 2, 15000.00, 12000.00, 'Family'),
(2, 3, 2, 7, '2027-02-10', 3, 2, 18000.00, 14000.00, 'Adventure'),
(3, 4, 2, 7, '2027-02-10', 3, 2, 18000.00, 14000.00, 'Adventure'),
(4, 8, 4, 17, '2026-11-29', 3, 2, 100000.00, 24400.00, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `trips`
--

CREATE TABLE `trips` (
  `trip_id` int NOT NULL,
  `user_id` int NOT NULL,
  `package_id` int DEFAULT NULL,
  `request_id` int DEFAULT NULL,
  `destination_id` int NOT NULL,
  `start_date` date NOT NULL,
  `days` int NOT NULL,
  `people` int NOT NULL,
  `original_cost` decimal(10,2) DEFAULT '0.00',
  `discount_percent` decimal(5,2) DEFAULT '0.00',
  `discount_amount` decimal(10,2) DEFAULT '0.00',
  `final_cost` decimal(10,2) DEFAULT '0.00',
  `status` enum('CONFIRMED','CANCELLED') COLLATE utf8mb4_unicode_ci DEFAULT 'CONFIRMED',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ;

--
-- Dumping data for table `trips`
--

INSERT INTO `trips` (`trip_id`, `user_id`, `package_id`, `request_id`, `destination_id`, `start_date`, `days`, `people`, `original_cost`, `discount_percent`, `discount_amount`, `final_cost`, `status`, `created_at`) VALUES
(1, 2, 1, NULL, 1, '2027-01-10', 3, 2, 10000.00, 25.00, 2500.00, 7500.00, 'CONFIRMED', '2026-11-14 04:13:27'),
(2, 3, 4, NULL, 2, '2027-02-10', 3, 2, 14000.00, 0.00, 0.00, 14000.00, 'CONFIRMED', '2026-11-14 04:13:27'),
(3, 4, NULL, 3, 2, '2027-02-10', 3, 2, 14000.00, 0.00, 0.00, 14000.00, 'CONFIRMED', '2026-11-14 04:13:27'),
(4, 5, 6, NULL, 2, '2027-03-05', 4, 3, 16500.00, 0.00, 0.00, 16500.00, 'CANCELLED', '2026-11-14 04:13:27'),
(5, 7, 1, NULL, 1, '2026-11-17', 3, 2, 10000.00, 0.00, 0.00, 10000.00, 'CONFIRMED', '2026-11-14 12:34:50'),
(6, 8, NULL, 4, 4, '2026-11-29', 3, 2, 24400.00, 0.00, 0.00, 24400.00, 'CONFIRMED', '2026-11-15 13:56:26'),
(7, 2, 5, NULL, 3, '2026-11-25', 3, 2, 9000.00, 0.00, 0.00, 9000.00, 'CONFIRMED', '2026-11-19 13:14:40'),
(8, 9, 1, NULL, 1, '2026-12-08', 3, 2, 10000.00, 25.00, 2500.00, 7500.00, 'CONFIRMED', '2026-11-20 04:02:05'),
(9, 9, 1, NULL, 1, '2026-12-08', 3, 2, 10000.00, 25.00, 2500.00, 7500.00, 'CONFIRMED', '2026-11-20 04:02:15');

--
-- Triggers `trips`
--
DELIMITER $$
CREATE TRIGGER `trg_calculate_discount` BEFORE INSERT ON `trips` FOR EACH ROW BEGIN

    DECLARE v_price DECIMAL(10,2);
    DECLARE v_discount DECIMAL(5,2);
    DECLARE v_start DATE;
    DECLARE v_end DATE;
    DECLARE v_active BOOLEAN;

    IF NEW.package_id IS NOT NULL THEN

        SELECT base_cost, discount_percent,
               discount_start_date, discount_end_date,
               discount_active

        INTO v_price, v_discount, v_start, v_end, v_active

        FROM packages
        WHERE package_id = NEW.package_id;

        SET NEW.original_cost = v_price * NEW.people;

        IF v_active = TRUE
           AND v_start IS NOT NULL
           AND v_end IS NOT NULL
           AND NEW.start_date BETWEEN v_start AND v_end
        THEN
            SET NEW.discount_percent = v_discount;
        ELSE
            SET NEW.discount_percent = 0;
        END IF;

        SET NEW.discount_amount =
            NEW.original_cost * NEW.discount_percent / 100;

        SET NEW.final_cost =
            NEW.original_cost - NEW.discount_amount;

    ELSE

        IF NEW.request_id IS NOT NULL THEN

            SET NEW.original_cost = (
    SELECT estimated_cost
    FROM plan_requests
    WHERE request_id = NEW.request_id
);

        END IF;

        SET NEW.discount_percent = 0;
        SET NEW.discount_amount = 0;
        SET NEW.final_cost = NEW.original_cost;

    END IF;

END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `trip_activities`
--

CREATE TABLE `trip_activities` (
  `trip_activity_id` int NOT NULL,
  `trip_id` int NOT NULL,
  `activity_id` int NOT NULL,
  `day_number` int NOT NULL
) ;

--
-- Dumping data for table `trip_activities`
--

INSERT INTO `trip_activities` (`trip_activity_id`, `trip_id`, `activity_id`, `day_number`) VALUES
(1, 1, 1, 1),
(2, 1, 2, 2),
(3, 1, 3, 3),
(4, 2, 5, 1),
(5, 2, 6, 2),
(6, 2, 7, 3),
(7, 3, 5, 1),
(8, 3, 7, 2),
(9, 5, 1, 1),
(10, 5, 2, 2),
(11, 5, 3, 3),
(12, 6, 25, 1),
(13, 6, 26, 2),
(14, 6, 27, 3),
(15, 6, 28, 1),
(16, 6, 29, 2),
(17, 6, 30, 3),
(18, 6, 32, 1),
(19, 6, 33, 2),
(20, 7, 15, 1),
(21, 7, 16, 2),
(22, 8, 1, 1),
(23, 8, 2, 2),
(24, 8, 3, 3),
(25, 9, 1, 1),
(26, 9, 2, 2),
(27, 9, 3, 3);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `user_id` int NOT NULL,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` enum('ADMIN','CUSTOMER') COLLATE utf8mb4_unicode_ci DEFAULT 'CUSTOMER',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`user_id`, `name`, `email`, `password`, `role`, `created_at`) VALUES
(1, 'Abu Bakar', 'admin@tourcraft.com', '$2y$10$MxYUOIC/7PM5r8C6i4oSIed/nXGWvZFBLh3uHzdtA5VzgfGw5S7TS', 'ADMIN', '2026-11-14 04:13:27'),
(2, 'Lina', 'lina@gmail.com', '$2y$10$HOyxdvuw6fOxMf59MlI9h.m01KMiQZXUCyIe/quBvczP.klWRKJU2', 'CUSTOMER', '2026-11-14 04:13:27'),
(3, 'Irin', 'irin@gmail.com', '$2y$10$uSyjRuuyf2pUKXLDeMTbluPocLxrm2iqBbjI1pOxn8SBx3JxWhTyC', 'CUSTOMER', '2026-11-14 04:13:27'),
(4, 'Nusrat', 'nusrat@gmail.com', '$2y$10$R/nc.45Z2HKunPC6vaQzK.imdHsxayJleiiFiWVu8/ly4AzKYbDVu', 'CUSTOMER', '2026-11-14 04:13:27'),
(5, 'Tanvir', 'tanvir@gmail.com', '$2y$10$4SSGVszU0BgD.MxJcfaC5u2sA.NRSXka3AgV1qMOifTeLBCYFlbYi', 'CUSTOMER', '2026-11-14 04:13:27'),
(6, 'meo', 'meo@gmal.com', '$2y$10$CZg2PPSCEeZwpcvwJcsK..kNUN0rsd4JERHZVrLq44SeXqUqBIjvO', 'CUSTOMER', '2026-11-14 04:52:46'),
(7, 'kiki', 'kiki@gmail.com', '$2y$10$aD36QCmtZDVSm/dc.z93xOLCSK23HHW1pbcOjIIBXPDD.gCQ7GKGa', 'CUSTOMER', '2026-11-14 12:34:19'),
(8, 'lili', 'lili@gmal.com', '$2y$10$d3.zKemVlbvR6OFlFiZ6Q.wZaMsoR7Vp9s9m8fWfHqdl16vnxl0xG', 'CUSTOMER', '2026-11-15 12:44:53'),
(9, 'nishi', 'nishi@gmail.com', '$2y$10$wSyKlbSCE1.6UJD.zNEJoeikIdr61q/sAJfiK.obuTOJ3Abf/1FwS', 'CUSTOMER', '2026-11-20 03:55:34');

--
-- Triggers `users`
--
DELIMITER $$
CREATE TRIGGER `trg_create_profile` AFTER INSERT ON `users` FOR EACH ROW BEGIN

    INSERT INTO user_profiles(user_id)
    VALUES(NEW.user_id);

END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `user_profiles`
--

CREATE TABLE `user_profiles` (
  `profile_id` int NOT NULL,
  `user_id` int NOT NULL,
  `phone` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `nid` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `address` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `user_profiles`
--

INSERT INTO `user_profiles` (`profile_id`, `user_id`, `phone`, `nid`, `address`) VALUES
(1, 1, '01711111111', NULL, 'Dhaka'),
(2, 2, '01722222222', 'NID100002', 'Mirpur, Dhaka'),
(3, 3, NULL, NULL, NULL),
(4, 4, NULL, NULL, NULL),
(5, 5, NULL, NULL, NULL),
(6, 6, NULL, NULL, NULL),
(7, 7, '01522135789090', '2165159635265', '69165169juibtyvcrtdv'),
(9, 8, '01223637645', '1456236985412', 'dhaka bangladesh'),
(11, 9, '017898763536', '1236547896321', 'badda dhaka');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `activities`
--
ALTER TABLE `activities`
  ADD PRIMARY KEY (`activity_id`),
  ADD KEY `destination_id` (`destination_id`);

--
-- Indexes for table `destinations`
--
ALTER TABLE `destinations`
  ADD PRIMARY KEY (`destination_id`);

--
-- Indexes for table `hotels`
--
ALTER TABLE `hotels`
  ADD PRIMARY KEY (`hotel_id`),
  ADD KEY `destination_id` (`destination_id`);

--
-- Indexes for table `packages`
--
ALTER TABLE `packages`
  ADD PRIMARY KEY (`package_id`),
  ADD KEY `destination_id` (`destination_id`),
  ADD KEY `hotel_id` (`hotel_id`);

--
-- Indexes for table `package_activities`
--
ALTER TABLE `package_activities`
  ADD PRIMARY KEY (`package_id`,`activity_id`),
  ADD KEY `activity_id` (`activity_id`);

--
-- Indexes for table `plan_requests`
--
ALTER TABLE `plan_requests`
  ADD PRIMARY KEY (`request_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `destination_id` (`destination_id`),
  ADD KEY `hotel_id` (`hotel_id`);

--
-- Indexes for table `trips`
--
ALTER TABLE `trips`
  ADD PRIMARY KEY (`trip_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `package_id` (`package_id`),
  ADD KEY `request_id` (`request_id`),
  ADD KEY `destination_id` (`destination_id`);

--
-- Indexes for table `trip_activities`
--
ALTER TABLE `trip_activities`
  ADD PRIMARY KEY (`trip_activity_id`),
  ADD KEY `trip_id` (`trip_id`),
  ADD KEY `activity_id` (`activity_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `user_profiles`
--
ALTER TABLE `user_profiles`
  ADD PRIMARY KEY (`profile_id`),
  ADD UNIQUE KEY `user_id` (`user_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `activities`
--
ALTER TABLE `activities`
  MODIFY `activity_id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `destinations`
--
ALTER TABLE `destinations`
  MODIFY `destination_id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `hotels`
--
ALTER TABLE `hotels`
  MODIFY `hotel_id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `packages`
--
ALTER TABLE `packages`
  MODIFY `package_id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `plan_requests`
--
ALTER TABLE `plan_requests`
  MODIFY `request_id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `trips`
--
ALTER TABLE `trips`
  MODIFY `trip_id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `trip_activities`
--
ALTER TABLE `trip_activities`
  MODIFY `trip_activity_id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `user_profiles`
--
ALTER TABLE `user_profiles`
  MODIFY `profile_id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `activities`
--
ALTER TABLE `activities`
  ADD CONSTRAINT `activities_ibfk_1` FOREIGN KEY (`destination_id`) REFERENCES `destinations` (`destination_id`);

--
-- Constraints for table `hotels`
--
ALTER TABLE `hotels`
  ADD CONSTRAINT `hotels_ibfk_1` FOREIGN KEY (`destination_id`) REFERENCES `destinations` (`destination_id`);

--
-- Constraints for table `packages`
--
ALTER TABLE `packages`
  ADD CONSTRAINT `packages_ibfk_1` FOREIGN KEY (`destination_id`) REFERENCES `destinations` (`destination_id`),
  ADD CONSTRAINT `packages_ibfk_2` FOREIGN KEY (`hotel_id`) REFERENCES `hotels` (`hotel_id`);

--
-- Constraints for table `package_activities`
--
ALTER TABLE `package_activities`
  ADD CONSTRAINT `package_activities_ibfk_1` FOREIGN KEY (`package_id`) REFERENCES `packages` (`package_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `package_activities_ibfk_2` FOREIGN KEY (`activity_id`) REFERENCES `activities` (`activity_id`);

--
-- Constraints for table `plan_requests`
--
ALTER TABLE `plan_requests`
  ADD CONSTRAINT `plan_requests_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`),
  ADD CONSTRAINT `plan_requests_ibfk_2` FOREIGN KEY (`destination_id`) REFERENCES `destinations` (`destination_id`),
  ADD CONSTRAINT `plan_requests_ibfk_3` FOREIGN KEY (`hotel_id`) REFERENCES `hotels` (`hotel_id`);

--
-- Constraints for table `trips`
--
ALTER TABLE `trips`
  ADD CONSTRAINT `trips_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`),
  ADD CONSTRAINT `trips_ibfk_2` FOREIGN KEY (`package_id`) REFERENCES `packages` (`package_id`),
  ADD CONSTRAINT `trips_ibfk_3` FOREIGN KEY (`request_id`) REFERENCES `plan_requests` (`request_id`),
  ADD CONSTRAINT `trips_ibfk_4` FOREIGN KEY (`destination_id`) REFERENCES `destinations` (`destination_id`);

--
-- Constraints for table `trip_activities`
--
ALTER TABLE `trip_activities`
  ADD CONSTRAINT `trip_activities_ibfk_1` FOREIGN KEY (`trip_id`) REFERENCES `trips` (`trip_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `trip_activities_ibfk_2` FOREIGN KEY (`activity_id`) REFERENCES `activities` (`activity_id`);

--
-- Constraints for table `user_profiles`
--
ALTER TABLE `user_profiles`
  ADD CONSTRAINT `user_profiles_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
