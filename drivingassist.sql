-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Jun 05, 2026 at 07:31 AM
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
-- Database: `drivingassist`
--

-- --------------------------------------------------------

--
-- Table structure for table `alert_logs`
--

CREATE TABLE `alert_logs` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `type` enum('danger','attention','safe') NOT NULL,
  `message` varchar(255) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `alert_logs`
--

INSERT INTO `alert_logs` (`id`, `user_id`, `type`, `message`, `created_at`) VALUES
(1, 4, 'danger', 'Object Too Close! Jarak < 1 meter', '2026-06-05 08:26:33'),
(2, 4, 'danger', 'Object Too Close! Jarak < 1 meter', '2026-06-05 08:26:39'),
(3, 4, 'danger', 'Object Too Close! Jarak < 1 meter', '2026-06-05 08:26:59'),
(4, 4, 'danger', 'Object Too Close! Jarak < 1 meter', '2026-06-05 08:27:06'),
(5, 4, 'attention', 'Need Attention. Jarak 1-2 meter', '2026-06-05 08:27:06'),
(6, 4, 'attention', 'Need Attention. Jarak 1-2 meter', '2026-06-05 08:27:12'),
(7, 4, 'danger', 'Object Too Close! Jarak < 1 meter', '2026-06-05 08:27:13'),
(8, 4, 'attention', 'Need Attention. Jarak 1-2 meter', '2026-06-05 08:27:13'),
(9, 4, 'safe', 'Safe. Jarak > 2 meter', '2026-06-05 08:27:18'),
(10, 4, 'danger', 'Object Too Close! Jarak < 1 meter', '2026-06-05 08:27:23'),
(11, 4, 'safe', 'Safe. Jarak > 2 meter', '2026-06-05 08:27:24'),
(12, 4, 'danger', 'Object Too Close! Jarak < 1 meter', '2026-06-05 08:27:25'),
(13, 4, 'safe', 'Safe. Jarak > 2 meter', '2026-06-05 08:27:29'),
(14, 4, 'danger', 'Object Too Close! Jarak < 1 meter', '2026-06-05 08:44:43'),
(15, 4, 'danger', 'Object Too Close! Jarak < 1 meter', '2026-06-05 08:44:49'),
(16, 4, 'attention', 'Need Attention. Jarak 1-2 meter', '2026-06-05 08:44:51'),
(17, 4, 'danger', 'Object Too Close! Jarak < 1 meter', '2026-06-05 08:44:53'),
(18, 4, 'attention', 'Need Attention. Jarak 1-2 meter', '2026-06-05 08:44:55'),
(19, 4, 'attention', 'Need Attention. Jarak 1-2 meter', '2026-06-05 08:45:00'),
(20, 4, 'danger', 'Object Too Close! Jarak < 1 meter', '2026-06-05 08:45:02'),
(21, 4, 'attention', 'Need Attention. Jarak 1-2 meter', '2026-06-05 08:45:02'),
(22, 4, 'danger', 'Object Too Close! Jarak < 1 meter', '2026-06-05 08:45:04'),
(23, 4, 'attention', 'Need Attention. Jarak 1-2 meter', '2026-06-05 08:45:05'),
(24, 4, 'attention', 'Need Attention. Jarak 1-2 meter', '2026-06-05 08:45:10'),
(25, 4, 'safe', 'Safe. Jarak > 2 meter', '2026-06-05 08:45:12'),
(26, 4, 'danger', 'Object Too Close! Jarak < 1 meter', '2026-06-05 08:45:13'),
(27, 4, 'safe', 'Safe. Jarak > 2 meter', '2026-06-05 08:45:16'),
(28, 4, 'attention', 'Need Attention. Jarak 1-2 meter', '2026-06-05 08:45:17'),
(29, 4, 'safe', 'Safe. Jarak > 2 meter', '2026-06-05 08:45:20'),
(30, 4, 'attention', 'Need Attention. Jarak 1-2 meter', '2026-06-05 08:45:24'),
(31, 4, 'danger', 'Object Too Close! Jarak < 1 meter', '2026-06-05 08:45:28');

-- --------------------------------------------------------

--
-- Table structure for table `monitoring_sessions`
--

CREATE TABLE `monitoring_sessions` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `start_time` datetime DEFAULT NULL,
  `end_time` datetime DEFAULT NULL,
  `duration_s` int(11) DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `monitoring_sessions`
--

INSERT INTO `monitoring_sessions` (`id`, `user_id`, `start_time`, `end_time`, `duration_s`, `created_at`) VALUES
(1, 4, '2026-06-05 08:26:32', '2026-06-05 08:27:34', 61, '2026-06-05 08:26:32'),
(2, 4, '2026-06-05 08:44:38', '2026-06-05 08:45:32', 54, '2026-06-05 08:44:38');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `email` varchar(180) NOT NULL,
  `username` varchar(80) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','user') NOT NULL DEFAULT 'user',
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `email`, `username`, `password`, `role`, `status`, `created_at`) VALUES
(1, 'Admin@gmail.com', 'Admin', '$2b$12$5uEkPjM6Q3/jdleoSdDNgOZqvb6dQaw0UKkN1xUrzy4r7phndRbZS', 'admin', 'active', '2026-06-04 20:12:10'),
(4, 'adella@gmail.com', 'Adella', '$2b$12$rBADVY/75AO48Xd78PGqJeJnr4LCqpy3xoNl18.XsNvtYncdPxkGm', 'user', 'inactive', '2026-06-05 08:26:01');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `alert_logs`
--
ALTER TABLE `alert_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `monitoring_sessions`
--
ALTER TABLE `monitoring_sessions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD UNIQUE KEY `username` (`username`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `alert_logs`
--
ALTER TABLE `alert_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=32;

--
-- AUTO_INCREMENT for table `monitoring_sessions`
--
ALTER TABLE `monitoring_sessions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `alert_logs`
--
ALTER TABLE `alert_logs`
  ADD CONSTRAINT `alert_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `monitoring_sessions`
--
ALTER TABLE `monitoring_sessions`
  ADD CONSTRAINT `monitoring_sessions_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
