-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Nov 29, 2026 at 11:18 PM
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
-- Database: `dentease_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `appointments`
--

CREATE TABLE `appointments` (
  `appointment_id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `full_name` varchar(100) NOT NULL,
  `date_of_birth` date DEFAULT NULL,
  `gender` varchar(20) DEFAULT NULL,
  `phone` varchar(30) NOT NULL,
  `email` varchar(120) DEFAULT NULL,
  `address` varchar(255) DEFAULT NULL,
  `service_id` int(11) DEFAULT NULL,
  `dentist_id` int(11) DEFAULT NULL,
  `appt_date` date NOT NULL,
  `appt_time` time NOT NULL,
  `reason` varchar(255) DEFAULT NULL,
  `medical_conditions` text DEFAULT NULL,
  `allergies` text DEFAULT NULL,
  `medications` text DEFAULT NULL,
  `past_treatments` text DEFAULT NULL,
  `status` enum('pending','confirmed','completed','cancelled','rejected','no_show') NOT NULL DEFAULT 'pending',
  `admin_notes` text DEFAULT NULL,
  `reject_reason` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `patient_seen_status` varchar(20) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `appointments`
--

INSERT INTO `appointments` (`appointment_id`, `user_id`, `full_name`, `date_of_birth`, `gender`, `phone`, `email`, `address`, `service_id`, `dentist_id`, `appt_date`, `appt_time`, `reason`, `medical_conditions`, `allergies`, `medications`, `past_treatments`, `status`, `admin_notes`, `reject_reason`, `created_at`, `patient_seen_status`) VALUES
(1, NULL, 'Demo Patient A', NULL, NULL, '0999 000 0001', 'a@example.com', NULL, 1, 1, '2026-11-30', '10:00:00', 'Cleaning', NULL, NULL, NULL, NULL, 'pending', NULL, NULL, '2026-11-29 12:43:16', NULL),
(2, NULL, 'Demo Patient B', NULL, NULL, '0999 000 0002', 'b@example.com', NULL, 5, 1, '2026-12-01', '09:30:00', 'Toothache', NULL, NULL, NULL, NULL, 'pending', NULL, NULL, '2026-11-29 12:43:16', NULL),
(3, NULL, 'Demo Patient C', NULL, NULL, '0999 000 0003', 'c@example.com', NULL, 2, 1, '2026-12-01', '14:00:00', 'Check-up', NULL, NULL, NULL, NULL, 'pending', NULL, NULL, '2026-11-29 12:43:16', NULL),
(4, NULL, 'Demo Patient D', NULL, NULL, '0999 000 0004', 'd@example.com', NULL, 3, 1, '2026-12-02', '11:00:00', 'X-ray', NULL, NULL, NULL, NULL, 'confirmed', NULL, NULL, '2026-11-29 12:43:16', NULL),
(5, NULL, 'Demo Patient E', NULL, NULL, '0999 000 0005', 'e@example.com', NULL, 4, 1, '2026-11-23', '10:30:00', 'Filling', NULL, NULL, NULL, NULL, 'completed', NULL, NULL, '2026-11-29 12:43:16', NULL),
(6, NULL, 'Demo Patient F', NULL, NULL, '0999 000 0006', 'f@example.com', NULL, 1, 1, '2026-11-24', '13:00:00', 'Cleaning', NULL, NULL, NULL, NULL, 'completed', NULL, NULL, '2026-11-29 12:43:16', NULL),
(7, NULL, 'Demo Patient G', NULL, NULL, '0999 000 0007', 'g@example.com', NULL, 2, 1, '2026-11-25', '15:30:00', 'Check-up', NULL, NULL, NULL, NULL, 'no_show', NULL, NULL, '2026-11-29 12:43:16', NULL),
(8, NULL, 'Demo Patient H', NULL, NULL, '0999 000 0008', 'h@example.com', NULL, 5, 1, '2026-11-16', '09:00:00', 'Extraction', NULL, NULL, NULL, NULL, 'rejected', NULL, NULL, '2026-11-29 12:43:16', NULL),
(11, 2, 'Cakes Supplier', '2026-11-04', 'Female', '09170000101', 'demo@dentease.com', '11 Truffle St., Barangay Cocoa', NULL, 1, '2026-12-02', '11:00:00', 'Cleaning', '', '', '', '', 'confirmed', NULL, NULL, '2026-11-29 15:16:39', 'confirmed');

-- --------------------------------------------------------

--
-- Table structure for table `appointment_logs`
--

CREATE TABLE `appointment_logs` (
  `id` int(11) NOT NULL,
  `appointment_id` int(11) NOT NULL,
  `changed_by` int(11) DEFAULT NULL,
  `old_status` varchar(20) DEFAULT NULL,
  `new_status` varchar(20) NOT NULL,
  `note` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `appointment_logs`
--

INSERT INTO `appointment_logs` (`id`, `appointment_id`, `changed_by`, `old_status`, `new_status`, `note`, `created_at`) VALUES
(3, 11, 1, 'pending', 'confirmed', NULL, '2026-11-29 15:16:51');

-- --------------------------------------------------------

--
-- Table structure for table `blocked_dates`
--

CREATE TABLE `blocked_dates` (
  `id` int(11) NOT NULL,
  `dentist_id` int(11) NOT NULL,
  `blocked_date` date NOT NULL,
  `reason` varchar(150) NOT NULL DEFAULT 'Blocked'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `contact_messages`
--

CREATE TABLE `contact_messages` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(120) NOT NULL,
  `subject` varchar(150) DEFAULT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `contact_messages`
--

INSERT INTO `contact_messages` (`id`, `name`, `email`, `subject`, `message`, `is_read`, `created_at`) VALUES
(1, 'Maria L.', 'maria@example.com', 'Do you accept Etiqa?', 'Hello, does the clinic accept Etiqa for cleanings?', 0, '2026-11-29 12:43:16'),
(2, 'Jon P.', 'jon@example.com', 'Saturday hours', 'Are you open this Saturday afternoon?', 0, '2026-11-29 12:43:16'),
(3, 'Ana R.', 'ana@example.com', 'Thank you', 'Thanks for the quick appointment.', 0, '2026-11-29 12:43:16');

-- --------------------------------------------------------

--
-- Table structure for table `dentists`
--

CREATE TABLE `dentists` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `specialization_id` int(11) DEFAULT NULL,
  `bio` text DEFAULT NULL,
  `photo` varchar(150) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `dentists`
--

INSERT INTO `dentists` (`id`, `name`, `specialization_id`, `bio`, `photo`, `is_active`) VALUES
(1, 'Dr. Reyes', 1, 'General dentist focused on preventive care.', NULL, 1),
(2, 'Dr. Santos', 2, 'Oral surgeon for extractions and gum treatment.', NULL, 1),
(3, 'Dr. Cruz', 3, 'Orthodontist for braces and alignment.', 'dentists/44e80eb2bfa8d5b1.png', 1);

-- --------------------------------------------------------

--
-- Table structure for table `dentist_hmos`
--

CREATE TABLE `dentist_hmos` (
  `dentist_id` int(11) NOT NULL,
  `hmo_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `dentist_hmos`
--

INSERT INTO `dentist_hmos` (`dentist_id`, `hmo_id`) VALUES
(1, 1),
(1, 2),
(2, 1),
(2, 3),
(3, 2),
(3, 3);

-- --------------------------------------------------------

--
-- Table structure for table `dentist_services`
--

CREATE TABLE `dentist_services` (
  `dentist_id` int(11) NOT NULL,
  `service_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `dentist_services`
--

INSERT INTO `dentist_services` (`dentist_id`, `service_id`) VALUES
(1, 1),
(1, 2),
(1, 3),
(1, 4),
(2, 2),
(2, 5),
(2, 6),
(3, 1),
(3, 2),
(3, 3);

-- --------------------------------------------------------

--
-- Table structure for table `hmos`
--

CREATE TABLE `hmos` (
  `id` int(11) NOT NULL,
  `name` varchar(80) NOT NULL,
  `logo` varchar(150) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `hmos`
--

INSERT INTO `hmos` (`id`, `name`, `logo`) VALUES
(1, 'Maxicare', NULL),
(2, 'iCare', NULL),
(3, 'Etiqa', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `schedules`
--

CREATE TABLE `schedules` (
  `id` int(11) NOT NULL,
  `dentist_id` int(11) NOT NULL,
  `day_of_week` tinyint(4) NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `slot_minutes` int(11) NOT NULL DEFAULT 30
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `schedules`
--

INSERT INTO `schedules` (`id`, `dentist_id`, `day_of_week`, `start_time`, `end_time`, `slot_minutes`) VALUES
(1, 1, 1, '09:00:00', '17:00:00', 30),
(2, 1, 2, '09:00:00', '17:00:00', 30),
(3, 1, 3, '09:00:00', '17:00:00', 30),
(4, 1, 4, '09:00:00', '17:00:00', 30),
(5, 1, 5, '09:00:00', '17:00:00', 30),
(6, 1, 6, '09:00:00', '14:00:00', 30),
(7, 2, 1, '09:00:00', '17:00:00', 30),
(8, 2, 3, '09:00:00', '17:00:00', 30),
(9, 2, 5, '09:00:00', '17:00:00', 30),
(10, 2, 6, '09:00:00', '14:00:00', 30),
(11, 3, 2, '09:00:00', '17:00:00', 30),
(12, 3, 4, '09:00:00', '17:00:00', 30),
(13, 3, 6, '09:00:00', '14:00:00', 30);

-- --------------------------------------------------------

--
-- Table structure for table `services`
--

CREATE TABLE `services` (
  `id` int(11) NOT NULL,
  `category` varchar(60) NOT NULL DEFAULT 'General',
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `duration_min` int(11) NOT NULL DEFAULT 30,
  `is_active` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `services`
--

INSERT INTO `services` (`id`, `category`, `name`, `description`, `price`, `duration_min`, `is_active`) VALUES
(1, 'Preventive', 'Oral prophylaxis', 'Professional cleaning to remove plaque and tartar.', 800.00, 30, 1),
(2, 'Preventive', 'Routine check-up', 'Exam for cavities and gum disease.', 500.00, 30, 1),
(3, 'Preventive', 'Dental X-ray', 'Imaging for hidden problems.', 600.00, 30, 1),
(4, 'Restorative', 'Filling', 'Tooth-colored filling for cavities.', 1200.00, 60, 1),
(5, 'Surgery', 'Tooth extraction', 'Removal of severely decayed teeth.', 1500.00, 60, 1),
(6, 'Surgery', 'Periodontal treatment', 'Scaling and root planing.', 2500.00, 60, 1);

-- --------------------------------------------------------

--
-- Table structure for table `settings`
--

CREATE TABLE `settings` (
  `skey` varchar(50) NOT NULL,
  `svalue` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `settings`
--

INSERT INTO `settings` (`skey`, `svalue`) VALUES
('address', 'Barangay Soro-Soro, Binan City, Laguna'),
('clinic_name', 'DentEase'),
('email', 'denteaseclinicAI@gmail.com'),
('hours', 'Mon-Fri 9:00 AM-6:00 PM, Sat 9:00 AM-2:00 PM, Sunday closed'),
('phone', '0991-278-2217');

-- --------------------------------------------------------

--
-- Table structure for table `site_visits`
--

CREATE TABLE `site_visits` (
  `visit_date` date NOT NULL,
  `visits` int(11) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `site_visits`
--

INSERT INTO `site_visits` (`visit_date`, `visits`) VALUES
('2026-11-29', 1);

-- --------------------------------------------------------

--
-- Table structure for table `specializations`
--

CREATE TABLE `specializations` (
  `id` int(11) NOT NULL,
  `name` varchar(80) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `specializations`
--

INSERT INTO `specializations` (`id`, `name`) VALUES
(1, 'General dentistry'),
(2, 'Oral surgery'),
(3, 'Orthodontics');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `user_id` int(11) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `email` varchar(120) NOT NULL,
  `password` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `role` enum('patient','admin') NOT NULL DEFAULT 'patient',
  `status` enum('active','disabled') NOT NULL DEFAULT 'active',
  `phone` varchar(30) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`user_id`, `full_name`, `email`, `password`, `created_at`, `role`, `status`, `phone`) VALUES
(1, 'Samantha Jurrien Calimoso', 'admin@dentease.com', '$2y$10$l8TTioRZmgJDqFM9DYenYOYwxmRBjUSdCKuK8a8IaleCLh/Wm2bdS', '2026-11-29 12:43:16', 'admin', 'active', NULL),
(2, 'Demo Patient', 'demo@dentease.com', '$2y$10$cB/E5YY8CVKCMtFVMVfFi.o5fxVsIpXoOweg/vURHhfOovjGzxF1W', '2026-11-29 12:43:16', 'patient', 'active', NULL),
(3, 'Samantha', 'denteasedemo@gmail.com', '$2y$10$yJCIJO7SsIggyrYZofCzTuSiEYUfpBl3ohrTKxf7JNte5qefyD5fy', '2026-11-29 14:20:55', 'patient', 'active', NULL);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `appointments`
--
ALTER TABLE `appointments`
  ADD PRIMARY KEY (`appointment_id`),
  ADD KEY `idx_slot` (`dentist_id`,`appt_date`,`appt_time`),
  ADD KEY `idx_user` (`user_id`),
  ADD KEY `service_id` (`service_id`);

--
-- Indexes for table `appointment_logs`
--
ALTER TABLE `appointment_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `appointment_id` (`appointment_id`);

--
-- Indexes for table `blocked_dates`
--
ALTER TABLE `blocked_dates`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `one_block_per_day` (`dentist_id`,`blocked_date`);

--
-- Indexes for table `contact_messages`
--
ALTER TABLE `contact_messages`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `dentists`
--
ALTER TABLE `dentists`
  ADD PRIMARY KEY (`id`),
  ADD KEY `specialization_id` (`specialization_id`);

--
-- Indexes for table `dentist_hmos`
--
ALTER TABLE `dentist_hmos`
  ADD PRIMARY KEY (`dentist_id`,`hmo_id`),
  ADD KEY `hmo_id` (`hmo_id`);

--
-- Indexes for table `dentist_services`
--
ALTER TABLE `dentist_services`
  ADD PRIMARY KEY (`dentist_id`,`service_id`),
  ADD KEY `service_id` (`service_id`);

--
-- Indexes for table `hmos`
--
ALTER TABLE `hmos`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Indexes for table `schedules`
--
ALTER TABLE `schedules`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `one_row_per_day` (`dentist_id`,`day_of_week`);

--
-- Indexes for table `services`
--
ALTER TABLE `services`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `settings`
--
ALTER TABLE `settings`
  ADD PRIMARY KEY (`skey`);

--
-- Indexes for table `site_visits`
--
ALTER TABLE `site_visits`
  ADD PRIMARY KEY (`visit_date`);

--
-- Indexes for table `specializations`
--
ALTER TABLE `specializations`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `appointments`
--
ALTER TABLE `appointments`
  MODIFY `appointment_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `appointment_logs`
--
ALTER TABLE `appointment_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `blocked_dates`
--
ALTER TABLE `blocked_dates`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `contact_messages`
--
ALTER TABLE `contact_messages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `dentists`
--
ALTER TABLE `dentists`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `hmos`
--
ALTER TABLE `hmos`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `schedules`
--
ALTER TABLE `schedules`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `services`
--
ALTER TABLE `services`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `specializations`
--
ALTER TABLE `specializations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `appointments`
--
ALTER TABLE `appointments`
  ADD CONSTRAINT `appointments_ibfk_1` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `appointments_ibfk_2` FOREIGN KEY (`dentist_id`) REFERENCES `dentists` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `appointment_logs`
--
ALTER TABLE `appointment_logs`
  ADD CONSTRAINT `appointment_logs_ibfk_1` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`appointment_id`) ON DELETE CASCADE;

--
-- Constraints for table `blocked_dates`
--
ALTER TABLE `blocked_dates`
  ADD CONSTRAINT `blocked_dates_ibfk_1` FOREIGN KEY (`dentist_id`) REFERENCES `dentists` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `dentists`
--
ALTER TABLE `dentists`
  ADD CONSTRAINT `dentists_ibfk_1` FOREIGN KEY (`specialization_id`) REFERENCES `specializations` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `dentist_hmos`
--
ALTER TABLE `dentist_hmos`
  ADD CONSTRAINT `dentist_hmos_ibfk_1` FOREIGN KEY (`dentist_id`) REFERENCES `dentists` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `dentist_hmos_ibfk_2` FOREIGN KEY (`hmo_id`) REFERENCES `hmos` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `dentist_services`
--
ALTER TABLE `dentist_services`
  ADD CONSTRAINT `dentist_services_ibfk_1` FOREIGN KEY (`dentist_id`) REFERENCES `dentists` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `dentist_services_ibfk_2` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `schedules`
--
ALTER TABLE `schedules`
  ADD CONSTRAINT `schedules_ibfk_1` FOREIGN KEY (`dentist_id`) REFERENCES `dentists` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
