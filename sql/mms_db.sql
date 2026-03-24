-- phpMyAdmin SQL Dump
-- version 4.9.0.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Mar 24, 2026 at 08:54 AM
-- Server version: 10.3.16-MariaDB
-- PHP Version: 7.3.7

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET AUTOCOMMIT = 0;
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `mms_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `coordinators`
--

CREATE TABLE `coordinators` (
  `id` int(11) NOT NULL,
  `name` varchar(200) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=MyISAM DEFAULT CHARSET=latin1;

--
-- Dumping data for table `coordinators`
--

INSERT INTO `coordinators` (`id`, `name`, `phone`, `created_at`) VALUES
(1, 'OLIVIER NDIHOKUBWAYO', '0786718716', '2026-02-24 14:43:52'),
(2, 'NYIRABIZIMANA CONNSESSA', '0784636628', '2026-02-24 14:43:52');

-- --------------------------------------------------------

--
-- Table structure for table `groups`
--

CREATE TABLE `groups` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=MyISAM DEFAULT CHARSET=latin1;

--
-- Dumping data for table `groups`
--

INSERT INTO `groups` (`id`, `name`, `description`, `created_at`) VALUES
(1, 'First Sabbath', 'To serve all services on this sabbath', '2026-02-24 14:43:52'),
(2, 'Second Sabbath', 'To serve all services on this sebbath', '2026-02-24 14:43:52'),
(3, 'Third Sabbath', 'To Serve all services in this sabbath', '2026-02-24 14:43:52'),
(4, 'Fourth Sabbath', 'tp serve all services', '2026-02-24 14:43:52');

-- --------------------------------------------------------

--
-- Table structure for table `members`
--

CREATE TABLE `members` (
  `id` int(11) NOT NULL,
  `lastname` varchar(100) NOT NULL,
  `firstname` varchar(100) DEFAULT NULL,
  `phone_number` varchar(20) DEFAULT NULL,
  `status` enum('Active','Absent','Transferred','Not Available') DEFAULT 'Active',
  `profile_image` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=MyISAM DEFAULT CHARSET=latin1;

--
-- Dumping data for table `members`
--

INSERT INTO `members` (`id`, `lastname`, `firstname`, `phone_number`, `status`, `profile_image`, `created_at`) VALUES
(1, 'FURAHA', 'NIYIGENA', '0784976849', 'Active', NULL, '2026-02-24 14:43:52'),
(2, 'CLENIE IRASUBIZA', '', '0784081261', 'Active', NULL, '2026-02-24 14:43:52'),
(3, 'DENYS', 'MUNEZERO', '0780679441', 'Active', NULL, '2026-02-24 14:43:52'),
(4, 'PASCALINE', 'IRASUBIZA', '0793747703', 'Active', NULL, '2026-02-24 14:43:52'),
(5, 'FABIOLA', 'NYIRAMASABATO', '0793657916', 'Active', NULL, '2026-02-24 14:43:52'),
(6, 'FLATERINITE', 'IGIRUBUNTU', '0799384207', 'Active', NULL, '2026-02-24 14:43:52'),
(7, 'JONHSON', 'CADAU', '0782899086', 'Active', NULL, '2026-02-24 14:43:52'),
(8, 'CLAUDINE NIBISHAKA', '', '0790627593', 'Active', NULL, '2026-02-24 14:43:52'),
(9, 'FABRICE', 'MANIRAKIZA', '0732123109', 'Active', NULL, '2026-02-24 14:43:52'),
(10, 'DIVINE', 'IRAKOZE', '0791513757', 'Active', NULL, '2026-02-24 14:43:52'),
(11, 'NAOMIE', 'NIYOMAHORO', '0793231190', 'Active', NULL, '2026-02-24 14:43:52'),
(12, 'FLORENCE', 'UWAJENEZA', '0787700365', 'Active', NULL, '2026-02-24 14:43:52'),
(13, 'BOSCO NSHIMIYIMANA', '', '0738834708', 'Active', NULL, '2026-02-24 14:43:52'),
(14, 'NADINE', 'NIRERE', '0783328706', 'Active', NULL, '2026-02-24 14:43:52'),
(15, 'CLEMENT MUGIRANEZA', '', '0790078524', 'Active', NULL, '2026-02-24 14:43:52'),
(16, 'REBECCA', 'UWINEZA', '0794275000', 'Active', NULL, '2026-02-24 14:43:52'),
(17, 'KEVIN', 'ISHIMWE', '0738381849', 'Active', NULL, '2026-02-24 14:43:52'),
(18, 'ADELINE', '', '0791790866', 'Active', NULL, '2026-02-24 14:43:52'),
(19, 'NGOGA', 'PRIVATE', '0735554455', 'Active', NULL, '2026-02-24 14:43:52'),
(20, 'NOELLA', 'MURINDA KAYITESI', '0793611801', 'Active', 'member_699f0799b164e.jpg', '2026-02-24 14:43:52'),
(21, 'SAMUEL', '', '0799395233', 'Active', NULL, '2026-02-24 14:43:52'),
(22, 'DIVINE', 'UWIMPUHWE', '0788276897', 'Active', NULL, '2026-02-24 14:43:52'),
(23, 'NZWINIMANA', 'DANIEL', '0792520929', 'Active', NULL, '2026-02-24 14:43:52'),
(24, 'YVETTE', 'KAYITARAMIRWA', '0782149260', 'Active', NULL, '2026-02-24 14:43:52'),
(25, 'EDISSA', 'UWAYISABA', '0789471676', 'Active', NULL, '2026-02-25 14:25:57'),
(26, 'Emertha', 'NIYOMUNGERI', '0785504172', 'Active', NULL, '2026-02-25 14:42:03'),
(27, 'BANKUNDA BAMBONYE', 'Theoneste', '0780864143', 'Active', NULL, '2026-02-25 14:45:11');

-- --------------------------------------------------------

--
-- Table structure for table `member_group`
--

CREATE TABLE `member_group` (
  `id` int(11) NOT NULL,
  `member_id` int(11) NOT NULL,
  `group_id` int(11) NOT NULL,
  `role` enum('Member','Leader') DEFAULT 'Member',
  `assigned_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=MyISAM DEFAULT CHARSET=latin1;

--
-- Dumping data for table `member_group`
--

INSERT INTO `member_group` (`id`, `member_id`, `group_id`, `role`, `assigned_at`) VALUES
(1, 1, 1, 'Leader', '2026-02-24 14:43:52'),
(2, 2, 1, 'Member', '2026-02-24 14:43:52'),
(3, 3, 1, 'Member', '2026-02-24 14:43:52'),
(4, 4, 1, 'Leader', '2026-02-24 14:43:52'),
(5, 5, 1, 'Member', '2026-02-24 14:43:52'),
(6, 6, 1, 'Member', '2026-02-24 14:43:52'),
(7, 13, 3, 'Leader', '2026-02-24 14:43:52'),
(8, 14, 3, 'Leader', '2026-02-24 14:43:52'),
(9, 15, 3, 'Member', '2026-02-24 14:43:52'),
(10, 16, 3, 'Member', '2026-02-24 14:43:52'),
(11, 17, 4, 'Member', '2026-02-24 14:43:52'),
(12, 18, 3, 'Member', '2026-02-24 14:43:52'),
(13, 7, 2, 'Member', '2026-02-24 14:43:52'),
(14, 8, 2, 'Member', '2026-02-24 14:43:52'),
(15, 9, 2, 'Leader', '2026-02-24 14:43:52'),
(16, 11, 2, 'Member', '2026-02-24 14:43:52'),
(17, 12, 2, 'Member', '2026-02-24 14:43:52'),
(18, 19, 4, 'Leader', '2026-02-24 14:43:52'),
(19, 20, 4, 'Member', '2026-02-24 14:43:52'),
(20, 21, 3, 'Member', '2026-02-24 14:43:52'),
(21, 23, 4, 'Member', '2026-02-24 14:43:52'),
(22, 24, 4, 'Member', '2026-02-24 14:43:52'),
(23, 10, 2, 'Leader', '2026-02-24 14:43:52'),
(24, 22, 4, 'Leader', '2026-02-24 14:43:52'),
(25, 25, 4, 'Member', '2026-02-25 14:25:57'),
(26, 26, 3, 'Member', '2026-02-25 14:42:03'),
(27, 27, 1, 'Member', '2026-02-25 14:45:11');

-- --------------------------------------------------------

--
-- Table structure for table `transfer_logs`
--

CREATE TABLE `transfer_logs` (
  `id` int(11) NOT NULL,
  `member_id` int(11) NOT NULL,
  `from_group_id` int(11) NOT NULL,
  `to_group_id` int(11) NOT NULL,
  `transfer_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `reason` text DEFAULT NULL
) ENGINE=MyISAM DEFAULT CHARSET=latin1;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','user') DEFAULT 'user',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=MyISAM DEFAULT CHARSET=latin1;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `password`, `role`, `created_at`) VALUES
(1, 'OLIVIER', 'admin123', 'admin', '2026-02-24 14:43:52'),
(2, 'CONSESSA', 'CONSESSA123', 'admin', '2026-02-25 14:34:29');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `coordinators`
--
ALTER TABLE `coordinators`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `groups`
--
ALTER TABLE `groups`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Indexes for table `members`
--
ALTER TABLE `members`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `member_group`
--
ALTER TABLE `member_group`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `transfer_logs`
--
ALTER TABLE `transfer_logs`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `coordinators`
--
ALTER TABLE `coordinators`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `groups`
--
ALTER TABLE `groups`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `members`
--
ALTER TABLE `members`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=28;

--
-- AUTO_INCREMENT for table `member_group`
--
ALTER TABLE `member_group`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=28;

--
-- AUTO_INCREMENT for table `transfer_logs`
--
ALTER TABLE `transfer_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
