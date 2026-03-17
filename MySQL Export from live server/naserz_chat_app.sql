-- phpMyAdmin SQL Dump
-- version 5.2.2
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Mar 02, 2026 at 10:55 AM
-- Server version: 10.11.16-MariaDB
-- PHP Version: 8.4.17

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `naserz_chat_app`
--

-- --------------------------------------------------------

--
-- Table structure for table `messages`
--

CREATE TABLE `messages` (
  `id` int(11) NOT NULL,
  `room_id` int(11) DEFAULT NULL,
  `recipient_id` int(11) DEFAULT NULL,
  `user_id` int(11) NOT NULL,
  `message` mediumtext DEFAULT NULL,
  `type` enum('text','image','file') DEFAULT 'text',
  `file_path` varchar(255) DEFAULT NULL,
  `filename` varchar(255) DEFAULT NULL,
  `reply_to_id` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `is_read` tinyint(1) DEFAULT 0,
  `link_meta` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `messages`
--

INSERT INTO `messages` (`id`, `room_id`, `recipient_id`, `user_id`, `message`, `type`, `file_path`, `filename`, `reply_to_id`, `created_at`, `is_read`, `link_meta`) VALUES
(1, 1, NULL, 1, 'oona01', 'text', '', NULL, NULL, '2026-01-30 12:50:06', 0, NULL),
(2, 3, NULL, 1, 's', 'text', '', NULL, NULL, '2026-01-30 13:04:09', 0, NULL),
(3, NULL, 1, 1, 'n', 'text', '', NULL, NULL, '2026-01-30 13:22:02', 1, NULL),
(4, NULL, 9, 1, 'k', 'text', '', NULL, NULL, '2026-01-30 13:22:12', 1, NULL),
(5, 4, NULL, 1, '', 'text', '', NULL, NULL, '2026-01-30 13:22:41', 0, NULL),
(6, NULL, 9, 1, 'j', 'text', '', NULL, NULL, '2026-01-30 13:24:15', 1, NULL),
(7, NULL, 9, 1, 'l', 'text', '', NULL, NULL, '2026-01-30 13:24:18', 1, NULL),
(8, NULL, 1, 1, 'fg', 'text', '', NULL, NULL, '2026-01-30 13:24:29', 1, NULL),
(9, NULL, 9, 1, 'ss', 'text', '', NULL, NULL, '2026-01-30 18:23:41', 1, NULL),
(10, NULL, 1, 1, 'dd', 'text', '', NULL, NULL, '2026-01-30 18:24:07', 1, NULL),
(11, NULL, 1, 1, 't', 'text', '', NULL, NULL, '2026-01-30 19:14:43', 1, NULL),
(12, 1, NULL, 1, 'df', 'text', '', NULL, NULL, '2026-01-30 19:15:01', 0, NULL),
(13, NULL, 1, 1, 'fg', 'text', '', NULL, NULL, '2026-01-30 19:41:32', 1, NULL),
(14, NULL, 9, 1, 'gyu', 'text', '', NULL, NULL, '2026-01-30 19:41:35', 1, NULL),
(15, NULL, 9, 1, 'try', 'text', '', NULL, NULL, '2026-01-30 19:41:37', 1, NULL),
(16, NULL, 9, 1, 'ghj', 'text', '', NULL, NULL, '2026-01-30 19:41:39', 1, NULL),
(17, 5, NULL, 1, 'g', 'text', '', NULL, NULL, '2026-01-30 19:41:45', 0, NULL),
(18, NULL, 2, 1, 'fg', 'text', '', NULL, NULL, '2026-01-30 19:49:10', 0, NULL),
(19, NULL, 2, 1, '', 'text', '', NULL, NULL, '2026-01-30 20:04:05', 0, NULL),
(22, NULL, 1, 12, 'dd', 'text', '', NULL, NULL, '2026-01-30 21:20:33', 1, NULL),
(23, NULL, 9, 12, '02', 'text', '', NULL, NULL, '2026-01-30 21:20:39', 1, NULL),
(24, NULL, 12, 9, 'dd', 'text', '', NULL, NULL, '2026-01-30 21:25:38', 0, NULL),
(25, NULL, 12, 9, 'dd', 'text', '', NULL, 23, '2026-01-30 21:25:43', 0, NULL),
(26, NULL, 1, 9, 'this', 'text', '', NULL, 21, '2026-01-30 21:26:09', 1, NULL),
(29, NULL, 1, 9, '', 'image', 'uploads/1769809191_697d252773c97.png', NULL, NULL, '2026-01-30 21:39:51', 1, NULL),
(30, 5, NULL, 9, '', 'image', 'uploads/1769809290_697d258ab6d62.pdf', NULL, NULL, '2026-01-30 21:41:30', 0, NULL),
(33, NULL, 5, 1, '', 'image', 'uploads/1769850329_697dc5d98ea12.png', NULL, NULL, '2026-01-31 09:05:29', 0, NULL),
(34, NULL, 5, 1, '', 'file', 'uploads/1769850349_697dc5ed45524.ai', NULL, NULL, '2026-01-31 09:05:49', 0, NULL),
(35, NULL, 5, 1, '', 'image', 'uploads/1769850377_697dc609b9882.png', NULL, NULL, '2026-01-31 09:06:17', 0, NULL),
(36, NULL, 10, 1, 'Hi', 'text', '', NULL, NULL, '2026-01-31 15:32:33', 0, NULL),
(38, NULL, 1, 26, '????', 'text', '', NULL, NULL, '2026-02-01 07:17:11', 1, NULL),
(39, NULL, 1, 26, 'Slm', 'text', '', NULL, NULL, '2026-02-01 07:17:20', 1, NULL),
(40, NULL, 26, 1, 'vless://1820129c-07b1-41bd-914b-fede7ea3fb66@make.iran.great.again.iranvatanam.com:1300?security=&encryption=none&host=skyroom.online%2Cigap.net%2Cgharar.ir&headerType=http&type=tcp#%F0%9F%87%AE%F0%9F%87%B7%F0%9F%87%AB%F0%9F%87%B7%20%D8%AA%D8%A7%D9%86%D9%84%20-%20%D8%AA%D9%85%D8%A7%D9%85%DB%8C%20%D8%A7%D9%BE%D8%B1%D8%A7%D8%AA%D9%88%D8%B1%20%D9%87%D8%A7%20%D9%88%20%D9%85%D9%86%D8%A7%D8%B7%D9%82', 'text', '', NULL, NULL, '2026-02-01 07:18:48', 0, NULL),
(41, NULL, 2, 1, '????', 'text', '', NULL, NULL, '2026-02-01 08:02:21', 0, NULL),
(42, NULL, 2, 1, 'سلام', 'text', '', NULL, NULL, '2026-02-01 08:40:54', 0, NULL),
(43, NULL, 1, 1, '', 'image', 'uploads/1769935539_697f12b387c8e.png', NULL, NULL, '2026-02-01 08:45:39', 1, NULL),
(45, NULL, 1, 1, '', 'image', 'uploads/1769935557_697f12c59a1b9.jpg', NULL, NULL, '2026-02-01 08:45:57', 1, NULL),
(51, NULL, 13, 1, 'vless://1820129c-07b1-41bd-914b-fede7ea3fb66@make.iran.great.again.iranvatanam.com:1300?security=&encryption=none&host=skyroom.online%2Cigap.net%2Cgharar.ir&headerType=http&type=tcp#%F0%9F%87%AE%F0%9F%87%B7%F0%9F%87%AB%F0%9F%87%B7%20%D8%AA%D8%A7%D9%86%D9%84%20-%20%D8%AA%D9%85%D8%A7%D9%85%DB%8C%20%D8%A7%D9%BE%D8%B1%D8%A7%D8%AA%D9%88%D8%B1%20%D9%87%D8%A7%20%D9%88%20%D9%85%D9%86%D8%A7%D8%B7%D9%82', 'text', '', NULL, NULL, '2026-02-01 09:41:52', 1, NULL),
(54, NULL, 1, 1, '', 'file', 'uploads/1769939852_697f238ce2a57.template', NULL, NULL, '2026-02-01 09:57:32', 1, NULL),
(55, NULL, 13, 1, '', 'file', 'uploads/1769939991_697f24173814b.rar', NULL, NULL, '2026-02-01 09:59:51', 1, NULL),
(56, NULL, 1, 13, 'mrc', 'text', '', NULL, NULL, '2026-02-01 13:36:06', 1, NULL),
(57, NULL, 1, 13, 'این رو لپ تاپ من باز نمیشه', 'text', '', NULL, NULL, '2026-02-01 13:38:00', 1, NULL),
(58, NULL, 1, 27, 'hi', 'text', '', NULL, NULL, '2026-02-01 13:40:26', 1, NULL),
(59, NULL, 1, 13, '', 'image', 'uploads/1769953245_697f57ddd619a.jpg', NULL, NULL, '2026-02-01 13:40:45', 1, NULL),
(60, NULL, 1, 13, 'این میاد', 'text', '', NULL, NULL, '2026-02-01 13:41:00', 1, NULL),
(62, NULL, 27, 1, '', 'image', 'uploads/1769953484_697f58cca6930.png', NULL, NULL, '2026-02-01 13:44:44', 1, NULL),
(63, NULL, 1, 27, 'don t neshan', 'text', '', NULL, 61, '2026-02-01 13:44:47', 1, NULL),
(64, NULL, 1, 27, 'zip kon', 'text', '', NULL, NULL, '2026-02-01 13:44:57', 1, NULL),
(65, NULL, 27, 1, '', 'file', 'uploads/1769953527_697f58f73fee2.zip', NULL, NULL, '2026-02-01 13:45:27', 1, NULL),
(66, NULL, 1, 27, 'damaged', 'text', '', NULL, NULL, '2026-02-01 13:46:03', 1, NULL),
(68, NULL, 27, 1, '', 'image', 'uploads/1769954123_697f5b4bd9e52.png', NULL, NULL, '2026-02-01 13:55:23', 1, NULL),
(71, NULL, 13, 1, '', 'file', 'uploads/1769960707_697f7503a5726.zip', NULL, NULL, '2026-02-01 15:45:07', 0, NULL),
(72, NULL, 13, 1, 'این باید باز شه', 'text', '', NULL, 71, '2026-02-01 15:45:24', 0, NULL),
(73, NULL, 1, 12, '01', 'text', '', NULL, NULL, '2026-02-01 16:49:22', 1, NULL),
(74, NULL, 1, 12, '02', 'text', '', NULL, NULL, '2026-02-01 16:49:41', 1, NULL),
(78, NULL, 1, 9, 'ss', 'text', '', NULL, NULL, '2026-02-01 17:56:47', 1, NULL),
(79, NULL, 1, 9, 'sds', 'text', '', NULL, NULL, '2026-02-01 18:05:22', 1, NULL),
(80, 7, NULL, 9, 'gjh', 'text', '', NULL, NULL, '2026-02-01 18:06:52', 0, NULL),
(81, 7, NULL, 9, 'fggg', 'text', '', NULL, NULL, '2026-02-01 18:06:53', 0, NULL),
(82, 7, NULL, 9, 'gff', 'text', '', NULL, NULL, '2026-02-01 18:06:54', 0, NULL),
(83, 7, NULL, 9, 'ggg', 'text', '', NULL, NULL, '2026-02-01 18:06:55', 0, NULL),
(88, NULL, 9, 1, 'dssd', 'text', '', NULL, 87, '2026-02-02 06:57:32', 1, NULL),
(89, NULL, 9, 1, 'sd', 'text', '', NULL, 79, '2026-02-02 07:11:46', 1, NULL),
(90, NULL, 9, 1, 'sd', 'text', '', NULL, 29, '2026-02-02 07:11:57', 1, NULL),
(91, NULL, 9, 1, '', 'image', 'uploads/1770016384_69804e800cd4a.jpg', NULL, NULL, '2026-02-02 07:13:04', 1, NULL),
(92, NULL, 9, 1, '1', 'text', '', NULL, 91, '2026-02-02 07:13:07', 1, NULL),
(93, NULL, 9, 1, 'xx', 'text', '', NULL, 91, '2026-02-02 07:21:10', 1, NULL),
(94, NULL, 1, 9, 'hi', 'text', '', NULL, NULL, '2026-02-02 07:22:56', 1, NULL),
(95, NULL, 1, 9, 'سلام', 'text', '', NULL, NULL, '2026-02-02 07:22:59', 1, NULL),
(96, NULL, 1, 9, 'hi', 'text', '', NULL, 91, '2026-02-02 07:23:42', 1, NULL),
(97, NULL, 9, 1, '11', 'text', '', NULL, 91, '2026-02-02 07:26:26', 1, NULL),
(98, NULL, 9, 1, '', 'image', 'uploads/1770018083_69805523e0298.jpg', NULL, NULL, '2026-02-02 07:41:23', 1, NULL),
(99, NULL, 9, 1, '', 'file', 'uploads/1770018212_698055a490eac.ai', NULL, NULL, '2026-02-02 07:43:32', 1, NULL),
(100, NULL, 9, 1, '', 'file', 'uploads/msg_1770018749_Piraphone-Logo-V02-N01.ai', NULL, NULL, '2026-02-02 07:52:29', 1, NULL),
(101, NULL, 1, 9, 'hi', 'text', '', NULL, 29, '2026-02-02 07:54:27', 1, NULL),
(102, NULL, 13, 1, 'باز شد؟', 'text', '', NULL, 59, '2026-02-02 08:22:15', 0, NULL),
(103, NULL, 1, 12, 'hi', 'text', '', NULL, NULL, '2026-02-02 09:50:33', 1, NULL),
(105, 15, NULL, 1, 'کاتالوگ ماریا', 'text', '', NULL, NULL, '2026-02-02 10:46:42', 0, NULL),
(106, 15, NULL, 1, '', 'file', 'uploads/msg_1770029216_MT-Catalog-V03-N01-Facing-C.pdf', NULL, NULL, '2026-02-02 10:46:56', 0, NULL),
(107, NULL, 26, 1, '', 'file', 'uploads/msg_1770029311_MT-Catalog-V03-N01-Facing-C.pdf', NULL, NULL, '2026-02-02 10:48:31', 0, NULL),
(108, NULL, 26, 1, 'کاتالوگ ماریاتملیک-بخش سولاریس- نسخه مربع', 'text', '', NULL, NULL, '2026-02-02 10:49:05', 0, NULL),
(109, NULL, 1, 3, '', 'image', 'uploads/msg_1770035516_Screenshot_2026-02-02_160110.png', NULL, NULL, '2026-02-02 12:31:56', 1, NULL),
(110, NULL, 1, 3, '', 'image', 'uploads/msg_1770035560_Screenshot_2026-02-02_160214.png', NULL, NULL, '2026-02-02 12:32:40', 1, NULL),
(111, NULL, 1, 3, '', 'image', 'uploads/msg_1770035598_Screenshot_2026-02-02_160258.png', NULL, NULL, '2026-02-02 12:33:18', 1, NULL),
(112, NULL, 3, 1, 'https://www.figma.com/community/file/1080575099434324867', 'text', '', NULL, NULL, '2026-02-02 12:41:49', 1, NULL),
(113, NULL, 3, 1, '', 'file', 'uploads/msg_1770036996_Icons-FR.zip', NULL, NULL, '2026-02-02 12:56:36', 1, NULL),
(114, NULL, 5, 1, '', 'image', 'uploads/msg_1770040468_PP-Site_Banner-01.png', NULL, NULL, '2026-02-02 13:54:28', 0, NULL),
(115, NULL, 5, 1, '', 'image', 'uploads/msg_1770040482_PP-Site_Banner-02.png', NULL, NULL, '2026-02-02 13:54:42', 0, NULL),
(116, NULL, 5, 1, '', 'image', 'uploads/msg_1770040494_PP-Site_Banner-03.png', NULL, NULL, '2026-02-02 13:54:54', 0, NULL),
(117, 15, NULL, 1, '', 'file', 'uploads/msg_1770292001_MT-Catalog-V03-N02-Facing-C.pdf', NULL, NULL, '2026-02-05 11:46:41', 0, NULL),
(118, 15, NULL, 1, 'کاتالوگ ماریاتملیک', 'text', '', NULL, 117, '2026-02-05 11:47:04', 0, NULL),
(119, 15, NULL, 1, 'فقط آفرینش مونده که شنبه اضافه میکنم', 'text', '', NULL, 117, '2026-02-05 11:47:10', 0, NULL),
(120, NULL, 9, 1, 'اوتا وصلهههه', 'text', '', NULL, NULL, '2026-02-28 11:58:52', 0, NULL),
(121, NULL, 1, 3, '', 'image', 'uploads/msg_1772280591_Screenshot_2026-02-28_101140.png', NULL, NULL, '2026-02-28 12:09:51', 1, NULL),
(122, NULL, 9, 1, '', 'text', '', NULL, NULL, '2026-02-28 12:10:08', 0, NULL),
(123, NULL, 9, 1, '', 'text', '', NULL, NULL, '2026-02-28 12:10:20', 0, NULL),
(124, NULL, 9, 1, '', 'file', 'uploads/msg_1772280660_CorelDRAW.X7.4.Portable_p30download.com.zip', NULL, NULL, '2026-02-28 12:11:00', 0, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `rooms`
--

CREATE TABLE `rooms` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` mediumtext DEFAULT NULL,
  `icon` varchar(10) DEFAULT 'ðŸ“¢',
  `avatar` varchar(255) DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `is_public` tinyint(1) DEFAULT 0,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `rooms`
--

INSERT INTO `rooms` (`id`, `name`, `description`, `icon`, `avatar`, `created_by`, `is_public`, `created_at`) VALUES
(11, 'Official', NULL, 'ðŸ“¢', 'uploads/avatars/5.webp', 1, 1, '2026-02-02 08:43:15'),
(15, 'Maria Tamlik', NULL, 'ðŸ“¢', 'uploads/room_1770037756_05-MT-Logo_Slogan-V02-FA-EN.png', 1, 0, '2026-02-02 10:44:16');

-- --------------------------------------------------------

--
-- Table structure for table `room_members`
--

CREATE TABLE `room_members` (
  `id` int(11) NOT NULL,
  `room_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `joined_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `room_members`
--

INSERT INTO `room_members` (`id`, `room_id`, `user_id`, `joined_at`) VALUES
(19, 11, 1, '2026-02-02 08:43:15'),
(26, 15, 1, '2026-02-02 10:44:16'),
(27, 15, 26, '2026-02-02 10:44:16'),
(28, 15, 27, '2026-02-02 10:44:16'),
(29, 15, 5, '2026-02-02 10:44:16'),
(30, 15, 4, '2026-02-02 10:44:16'),
(31, 15, 3, '2026-02-02 10:44:16'),
(32, 15, 8, '2026-02-02 10:52:38');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `avatar` varchar(255) DEFAULT 'uploads/avatars/1.webp',
  `is_admin` tinyint(1) DEFAULT 0,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `last_seen` timestamp NULL DEFAULT current_timestamp(),
  `last_typed` timestamp NULL DEFAULT NULL,
  `sound_path` varchar(255) DEFAULT 'default'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `password`, `avatar`, `is_admin`, `created_at`, `last_seen`, `last_typed`, `sound_path`) VALUES
(1, 'naser', '$2y$12$HbLI.qPY4FwciHmkvTYhg.7R/aEsNoyUowf54GJ8inc.g8BoCnWnu', 'uploads/av_1_1769809631.webp', 1, '2026-01-30 11:45:45', '2026-02-28 17:45:28', NULL, 'default'),
(2, 'test01', '9080', 'uploads/avatars/4.webp', 0, '2026-01-30 11:45:45', '2026-02-01 08:56:12', NULL, 'default'),
(3, 'reza', '$2y$12$hldMGu/y3e8S1Yfs6qsjaukBmuiFlHNE9b9R3RdSrU.fYnaHZwK9G', 'uploads/avatars/9.webp', 0, '2026-01-30 11:45:45', '2026-02-28 12:42:31', NULL, 'default'),
(4, 'Parisa', '$2y$12$cSDdvPn/LoruvtUBb/C2lulzgXZ4AS8ihlUjVkcoW6VjqYnSA4zu2', 'uploads/avatars/6.webp', 0, '2026-01-30 11:45:45', '2026-02-01 08:56:12', NULL, 'default'),
(5, 'Fami', '$2y$12$7MN7HArTqRj9IJKChK5HOuXGKsWSAq8g0qgQm2VLFwFyAsrB3Q3dG', 'uploads/avatars/1.webp', 0, '2026-01-30 11:45:45', '2026-02-28 13:14:31', NULL, 'default'),
(6, 'amir', '$2y$12$GNjV1YFBmInaBzvgTuN/n.0ZvmXeNURybJjxx46OA/71xNIVStr8e', 'uploads/avatars/6.webp', 0, '2026-01-30 11:45:45', '2026-02-01 08:56:12', NULL, 'default'),
(7, 'mahshid', '$2y$12$McHxVtZ8aI/GYT0l64er3uYen8ASFYBbNy6TiLIaIgCi7Us0J1M/W', 'uploads/avatars/9.webp', 0, '2026-01-30 11:45:45', '2026-02-01 08:56:12', NULL, 'default'),
(8, 'YOUNES', '$2y$12$5X2MjpQvo6/j9.KvXB4yw.9zFiwfxw4c09Z1cwFtPcRokXDkNet7S', 'uploads/avatars/4.webp', 0, '2026-01-30 11:45:45', '2026-02-02 12:13:52', NULL, 'default'),
(9, 'ida', '$2y$12$XMJvk.Qai933uhWTEKjDTOjOoQR2479sj6OUwMqyiunvVqSpWiYxu', 'uploads/avatars/4.webp', 0, '2026-01-30 11:45:45', '2026-02-03 11:44:52', NULL, 'default'),
(10, 'Shasha amjad', '$2y$12$fJK4ztjBBhT0cmL3Y.aVSeas9BeFIUcUYvDNGgyqNXoI47WhIOyLe', 'uploads/avatars/4.webp', 0, '2026-01-30 11:45:45', '2026-02-01 08:56:12', NULL, 'default'),
(11, '01', '$2y$12$qTrdybvKk45Yoaepql7EIeCmf4c/eKR4Q5SXdEUg6NvzGmoGeOIrG', 'uploads/avatars/7.webp', 0, '2026-01-30 11:45:45', '2026-02-01 08:56:12', NULL, 'default'),
(12, '100', '$2y$12$1MdoiBvlXD2C1GBbpeCRfeoCHnFzGFiVTWrv1C3pwTeo0hj28NSAG', 'uploads/avatars/4.webp', 0, '2026-01-30 11:45:45', '2026-02-02 11:35:40', NULL, 'default'),
(13, 'tahmineh', '$2y$12$qsfgBMuXPMzHw8DuL/l6/uU7e9Hed2J08bswaH/jw4o/HjoIZ1OSu', 'uploads/avatars/6.webp', 0, '2026-01-30 11:45:45', '2026-02-01 13:42:00', NULL, 'default'),
(14, '11', '$2y$12$UziSdlbc.9GteOgoXl7FpuR5qfrOhJgSPhoCy/F0A24a.aiPJLfWu', 'uploads/avatars/8.webp', 0, '2026-01-30 11:45:45', '2026-02-01 08:56:12', NULL, 'default'),
(15, '13', '$2y$12$WTwocUPvrZ5lqOHmq3IZNusYIdTgLeLKV0trnT./KgDtzRpSdnC4.', 'uploads/avatars/4.webp', 0, '2026-01-30 11:45:45', '2026-02-01 08:56:12', NULL, 'default'),
(16, '200', '$2y$12$0Dq5yJHPhubmdOdTjHmmsup1Zs7Hv1au.7tByqvgEEEFolLN55oiu', 'uploads/avatars/5.webp', 0, '2026-01-30 11:45:45', '2026-02-01 08:56:12', NULL, 'default'),
(17, 'Ahmad', '$2y$12$p1tI2rzivOab2ifZOqxTfu2G/3/FvCx9...0NJQvHIbA70pnsB6na', 'uploads/avatars/3.webp', 0, '2026-01-30 11:45:45', '2026-02-01 08:56:12', NULL, 'default'),
(18, '05', '$2y$12$i6n3XmEhPpB6yEK3sMcDB.Re42d55eKx1kHYRyZPFxNitPbXM4/6W', 'uploads/avatars/7.webp', 0, '2026-01-30 11:45:45', '2026-02-01 08:56:12', NULL, 'default'),
(19, '300', '$2y$12$VCE5dlg.LyAClbjghQkFFOly8JbXUzNaGDqMwYDvX9oq3lxCaKAIC', 'uploads/avatars/8.webp', 0, '2026-01-30 11:45:45', '2026-02-01 08:56:12', NULL, 'default'),
(20, 'aa', '$2y$12$r40/l2uEzt.kE/CKiT6cDeLusRktui8vw/JJQEMh7.be8NFSSYrTm', 'uploads/avatars/2.webp', 0, '2026-01-30 11:45:45', '2026-02-01 08:56:12', NULL, 'default'),
(21, '', '$2y$12$3A.yNdYQ2uB0qBlSDPuPA.Y82ijy5xqgiCo5S2.79BgY9MGAlaewW', '', 0, '2026-01-30 11:45:45', '2026-02-01 08:56:12', NULL, 'default'),
(22, 'ali', '$2y$12$.X4VojPERjebVOgj6kfb7uhPRYzda8T411liNtrfeD1zkg9tCSPcC', 'uploads/avatars/1.webp', 0, '2026-01-30 11:45:45', '2026-02-01 08:56:12', NULL, 'default'),
(23, 'Hamed', '$2y$12$b4eGCmootiZ1n8sSX5g0kubn2B7kNTo4L53gchXTkKzP1ixziON8O', 'uploads/avatars/8.webp', 0, '2026-01-30 11:45:45', '2026-02-01 08:56:12', NULL, 'default'),
(24, '1 1', '$2y$12$CbrKwMrZkG2Zi/f6pJoWmOd.riBHfFTJK0mFef7LkICqKE.vAtP2a', 'uploads/avatars/7.webp', 0, '2026-01-30 11:45:45', '2026-02-01 08:56:12', NULL, 'default'),
(25, '02', '$2y$12$h5A0D8kl2hzKgqe1r0RHtOEGeDDpxu28u9shZkF1LZRjDVXZda8Fi', 'uploads/avatars/4.webp', 0, '2026-01-30 11:45:45', '2026-02-01 08:56:12', NULL, 'default'),
(26, 'barati', '$2y$12$1oK5MmQGBesvd3XrMF4d0O3bZYImzdooq5kR2lEZdk5fTmi8sH57S', 'uploads/avatars/1.webp', 0, '2026-01-30 11:45:45', '2026-02-01 08:56:12', NULL, 'default'),
(27, 'banihashemi', '$2y$12$lQcjnCusZKujWeUmZERjhOY/A9jY2YRQi1E2YAe0PiG.Rq7Q7lpzy', 'uploads/avatars/3.webp', 0, '2026-02-01 12:49:18', '2026-02-01 13:57:29', NULL, 'default'),
(28, 'faride', '$2y$12$3iqSifMxVG4RASTL0ROz0.RatYND2h4B7CRXZx23Q35zo.kqdls6e', 'uploads/avatars/6.webp', 0, '2026-02-01 18:21:39', '2026-02-01 18:22:43', NULL, 'default'),
(29, '60', '$2y$12$P7B20PTt0KQg29JZml3AxudmlnYBpsg7jCFrQ0uhdY6R/Ul8mdJly', 'uploads/avatars/6.webp', 0, '2026-02-02 06:35:08', '2026-02-02 06:35:14', NULL, 'default'),
(30, 'test100', '$2y$12$vxiDZ6GEIPWKV2JH/mxnhevpgxy5qDt8H.FWEdJtf9wKuosBr06uu', 'uploads/avatars/6.webp', 0, '2026-02-28 12:09:16', '2026-02-28 12:42:52', NULL, 'default');

-- --------------------------------------------------------

--
-- Table structure for table `users_backup_v1`
--

CREATE TABLE `users_backup_v1` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `color` varchar(7) DEFAULT '#ffffff',
  `avatar` varchar(255) DEFAULT NULL,
  `last_activity` timestamp NULL DEFAULT current_timestamp(),
  `typing_in` varchar(50) DEFAULT NULL,
  `username_last_changed` timestamp NULL DEFAULT NULL,
  `is_admin` tinyint(4) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users_backup_v1`
--

INSERT INTO `users_backup_v1` (`id`, `username`, `password`, `color`, `avatar`, `last_activity`, `typing_in`, `username_last_changed`, `is_admin`) VALUES
(1, 'naser', '$2y$12$zWg1eB.tt.o7y84.A32K4Owfr3cyqF1pGJiyujCHi49IjzS6WUwNC', '#1A535C', 'uploads/avatars/4.png', '2026-01-28 21:32:27', '', NULL, 1),
(2, 'test01', '$2y$12$pQpwSmnXGCDKzJBMeSOururCRVC79ETiXq.C0.lDmgbyHgV3sEyJG', '#F7FFF7', 'uploads/avatars/4.png', '2026-01-28 07:22:52', '', NULL, 0),
(3, 'reza', '$2y$12$hldMGu/y3e8S1Yfs6qsjaukBmuiFlHNE9b9R3RdSrU.fYnaHZwK9G', '#4ECDC4', 'uploads/avatars/9.png', '2026-01-26 12:57:14', '', NULL, 0),
(4, 'Parisa', '$2y$12$cSDdvPn/LoruvtUBb/C2lulzgXZ4AS8ihlUjVkcoW6VjqYnSA4zu2', '#4ECDC4', 'uploads/avatars/6.png', '2026-01-28 13:48:47', NULL, NULL, 0),
(5, 'Fami', '$2y$12$7MN7HArTqRj9IJKChK5HOuXGKsWSAq8g0qgQm2VLFwFyAsrB3Q3dG', '#F7FFF7', 'uploads/avatars/1.png', '2026-01-29 10:24:30', '', NULL, 0),
(6, 'amir', '$2y$12$GNjV1YFBmInaBzvgTuN/n.0ZvmXeNURybJjxx46OA/71xNIVStr8e', '#F7FFF7', 'uploads/avatars/6.png', '2026-01-26 10:35:00', NULL, NULL, 0),
(7, 'mahshid', '$2y$12$McHxVtZ8aI/GYT0l64er3uYen8ASFYBbNy6TiLIaIgCi7Us0J1M/W', '#FFE66D', 'uploads/avatars/9.png', '2026-01-28 10:31:08', NULL, NULL, 0),
(8, 'YOUNES', '$2y$12$5X2MjpQvo6/j9.KvXB4yw.9zFiwfxw4c09Z1cwFtPcRokXDkNet7S', '#F7FFF7', 'uploads/avatars/6.png', '2026-01-26 13:06:31', '', NULL, 0),
(9, 'ida', '$2y$12$XMJvk.Qai933uhWTEKjDTOjOoQR2479sj6OUwMqyiunvVqSpWiYxu', '#F7FFF7', 'uploads/avatars/4.png', '2026-01-28 10:15:03', '', NULL, 0),
(10, 'Shasha amjad', '$2y$12$fJK4ztjBBhT0cmL3Y.aVSeas9BeFIUcUYvDNGgyqNXoI47WhIOyLe', '#4ECDC4', 'uploads/avatars/4.png', '2026-01-27 13:33:16', '', NULL, 0),
(11, '01', '$2y$12$qTrdybvKk45Yoaepql7EIeCmf4c/eKR4Q5SXdEUg6NvzGmoGeOIrG', '#FF6B6B', 'uploads/avatars/7.png', '2026-01-27 17:34:40', NULL, NULL, 0),
(12, '100', '$2y$12$1MdoiBvlXD2C1GBbpeCRfeoCHnFzGFiVTWrv1C3pwTeo0hj28NSAG', '#FFE66D', 'uploads/avatars/4.png', '2026-01-28 08:23:09', NULL, '2026-01-28 08:20:34', 0),
(13, 'tahmineh', '$2y$12$qsfgBMuXPMzHw8DuL/l6/uU7e9Hed2J08bswaH/jw4o/HjoIZ1OSu', '#000000', 'uploads/avatars/6.png', '2026-01-28 07:37:13', NULL, NULL, 0),
(14, '11', '$2y$12$UziSdlbc.9GteOgoXl7FpuR5qfrOhJgSPhoCy/F0A24a.aiPJLfWu', '#000000', 'uploads/avatars/8.png', '2026-01-28 07:54:23', NULL, NULL, 0),
(15, '13', '$2y$12$WTwocUPvrZ5lqOHmq3IZNusYIdTgLeLKV0trnT./KgDtzRpSdnC4.', '#000', 'uploads/avatars/4.png', '2026-01-28 08:05:35', NULL, NULL, 0),
(16, '200', '$2y$12$0Dq5yJHPhubmdOdTjHmmsup1Zs7Hv1au.7tByqvgEEEFolLN55oiu', '#000', 'uploads/avatars/5.png', '2026-01-28 09:18:57', NULL, NULL, 0),
(17, 'Ahmad', '$2y$12$p1tI2rzivOab2ifZOqxTfu2G/3/FvCx9...0NJQvHIbA70pnsB6na', '#000', 'uploads/avatars/3.png', '2026-01-28 12:03:59', NULL, NULL, 0),
(18, '05', '$2y$12$i6n3XmEhPpB6yEK3sMcDB.Re42d55eKx1kHYRyZPFxNitPbXM4/6W', '#000', 'uploads/avatars/7.png', '2026-01-28 15:00:40', NULL, NULL, 0),
(19, '300', '$2y$12$VCE5dlg.LyAClbjghQkFFOly8JbXUzNaGDqMwYDvX9oq3lxCaKAIC', '#000', 'uploads/avatars/8.png', '2026-01-28 15:58:51', NULL, NULL, 0),
(20, 'aa', '$2y$12$r40/l2uEzt.kE/CKiT6cDeLusRktui8vw/JJQEMh7.be8NFSSYrTm', '#000', 'uploads/avatars/2.png', '2026-01-28 17:13:32', NULL, NULL, 0),
(21, '', '$2y$12$3A.yNdYQ2uB0qBlSDPuPA.Y82ijy5xqgiCo5S2.79BgY9MGAlaewW', '#000', NULL, '2026-01-28 18:28:21', NULL, NULL, 0),
(22, 'ali', '$2y$12$.X4VojPERjebVOgj6kfb7uhPRYzda8T411liNtrfeD1zkg9tCSPcC', '#000', 'uploads/avatars/1.png', '2026-01-28 18:31:10', NULL, NULL, 0),
(23, 'Hamed', '$2y$12$b4eGCmootiZ1n8sSX5g0kubn2B7kNTo4L53gchXTkKzP1ixziON8O', '#000', 'uploads/avatars/8.png', '2026-01-28 19:37:15', NULL, NULL, 0),
(24, '1 1', '$2y$12$CbrKwMrZkG2Zi/f6pJoWmOd.riBHfFTJK0mFef7LkICqKE.vAtP2a', '#000', 'uploads/avatars/7.png', '2026-01-28 19:34:39', NULL, NULL, 0),
(25, '02', '$2y$12$h5A0D8kl2hzKgqe1r0RHtOEGeDDpxu28u9shZkF1LZRjDVXZda8Fi', '#000', 'uploads/avatars/4.png', '2026-01-28 19:36:43', NULL, NULL, 0),
(26, 'barati', '$2y$12$1oK5MmQGBesvd3XrMF4d0O3bZYImzdooq5kR2lEZdk5fTmi8sH57S', '#000', 'uploads/avatars/1.png', '2026-01-29 12:08:03', NULL, NULL, 0);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `messages`
--
ALTER TABLE `messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `rooms`
--
ALTER TABLE `rooms`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `room_members`
--
ALTER TABLE `room_members`
  ADD PRIMARY KEY (`id`),
  ADD KEY `room_id` (`room_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indexes for table `users_backup_v1`
--
ALTER TABLE `users_backup_v1`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD KEY `idx_user` (`username`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `messages`
--
ALTER TABLE `messages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=125;

--
-- AUTO_INCREMENT for table `rooms`
--
ALTER TABLE `rooms`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `room_members`
--
ALTER TABLE `room_members`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=33;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=31;

--
-- AUTO_INCREMENT for table `users_backup_v1`
--
ALTER TABLE `users_backup_v1`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=27;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `messages`
--
ALTER TABLE `messages`
  ADD CONSTRAINT `messages_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `room_members`
--
ALTER TABLE `room_members`
  ADD CONSTRAINT `room_members_ibfk_1` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `room_members_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
