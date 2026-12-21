-- Providence System database backup
-- Generated: 2026-12-21 09:23:23
-- Database: providence_system
-- Backup format: providence-sql-v1
-- END_HEADER
SET FOREIGN_KEY_CHECKS = 0;
SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET NAMES utf8mb4;

-- Table: activity_log
DROP TABLE IF EXISTS `activity_log`;
CREATE TABLE `activity_log` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `brand_id` int(11) DEFAULT NULL,
  `actor` varchar(50) DEFAULT NULL,
  `actor_role` varchar(20) DEFAULT 'program_officer',
  `module` varchar(50) NOT NULL,
  `action` varchar(50) NOT NULL,
  `details` varchar(255) DEFAULT NULL,
  `year` int(11) DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_module` (`module`),
  KEY `idx_actor` (`actor`),
  KEY `idx_created` (`created_at`),
  KEY `idx_brand` (`brand_id`)
) ENGINE=InnoDB AUTO_INCREMENT=177 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('2', '1', 'Program Officer', 'program_officer', 'Scholar', 'Updated', 'Updated scholar \"Garcia Dela Torre Moira\" (#15)', '2026', NULL, '2026-09-26 17:54:26');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('3', '1', 'Program Officer', 'program_officer', 'Tuition', 'Updated', 'Updated tuition record #22 to Γé▒1,200.00', '2026', NULL, '2026-09-26 18:10:15');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('4', '1', 'Program Officer', 'program_officer', 'Scholar', 'Submitted', 'Submitted new scholar \"Posadass Jade Mario\" for approval', '2026', NULL, '2026-09-28 11:04:45');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('5', '1', 'Program Officer', 'program_officer', 'Scholar Type', 'Deleted', 'Deleted category \"AY Foundation\" and its 1 scholar type setting(s) for 2026-2027', '2026', NULL, '2026-09-28 23:21:39');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('6', '1', 'Program Officer', 'program_officer', 'Scholar Type', 'Added', 'Restored deleted category \"AY Foundation\" and its scholar type setting (Γé▒18,500.00) for 2026-2027', '2026', NULL, '2026-09-28 23:27:56');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('7', '1', 'Finance', 'program_officer', 'Tuition', 'Updated', 'Updated tuition record #20 to Γé▒15,000.00 (Cash)', '2026', NULL, '2026-09-29 10:40:33');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('8', '1', 'Finance', 'program_officer', 'Approval', 'Approved', 'Approved add change from St. Francis Borgia Parish - Isio', '2026', NULL, '2026-09-29 12:18:59');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('9', '1', 'Finance', 'program_officer', 'Allowance', 'Added', 'Added Monthly Allowance allowance of P2,000.00 for scholar #4', '2026', NULL, '2026-09-29 13:49:55');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('10', '1', 'Finance', 'program_officer', 'Scholar', 'Updated', 'Updated scholar \"kdfjiahfa Elsa Maeilajdhgaud\" (#11)', '2026', NULL, '2026-09-29 14:04:11');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('11', '1', 'Finance', 'program_officer', 'Scholar', 'Updated', 'Updated scholar \"Helen Juan Mari\" (#8)', '2026', NULL, '2026-09-29 14:16:49');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('12', '1', 'Finance', 'program_officer', 'Scholar', 'Updated', 'Updated scholar \"Mari Helen Juan\" (#8)', '2026', NULL, '2026-09-29 14:29:18');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('13', '1', 'Finance', 'program_officer', 'Scholar', 'Updated', 'Updated scholar \"Marinelle Www Dd\" (#2)', '2026', NULL, '2026-09-30 12:23:53');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('14', '1', 'Program Officer', 'program_officer', 'Scholar', 'Updated', 'Updated scholar \"Moira Garcia Dela Torre\" (#15)', '2026', NULL, '2026-09-30 16:57:21');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('15', '1', 'Program Officer', 'program_officer', 'Tuition', 'Added', 'Added tuition for scholar #8 - Γé▒-500.00 (Cash)', '2026', NULL, '2026-10-01 21:32:19');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('17', '1', 'Program Officer', 'program_officer', 'Tuition', 'Added', 'Added tuition for scholar #8 - Γé▒100.00 (Cash)', '2026', NULL, '2026-10-01 21:32:20');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('18', '1', 'Program Officer', 'program_officer', 'Tuition', 'Added', 'Added tuition for scholar #8 - Γé▒100.00 (Cash)', '2026', NULL, '2026-10-01 21:32:21');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('19', '1', 'Program Officer', 'program_officer', 'Tuition', 'Added', 'Added tuition for scholar #8 - Γé▒100.00 (Cash)', '2026', NULL, '2026-10-01 21:37:53');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('20', '1', 'Program Officer', 'program_officer', 'Tuition', 'Added', 'Added tuition for scholar #8 - Γé▒100.00 (Cash)', '2026', NULL, '2026-10-01 21:39:01');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('21', '1', 'Program Officer', 'program_officer', 'Tuition', 'Added', 'Added tuition for scholar #8 - Γé▒100.00 (Cash)', '2026', NULL, '2026-10-01 21:39:23');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('22', '1', 'Program Officer', 'program_officer', 'Tuition', 'Added', 'Added tuition for scholar #4 - Γé▒5,000.00 (Cash)', '2026', NULL, '2026-10-01 21:41:24');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('23', '1', 'Program Officer', 'program_officer', 'Tuition', 'Added', 'Added tuition for scholar #4 - Γé▒18,500.00 (Cash)', '2026', NULL, '2026-10-01 21:41:25');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('24', '1', 'Program Officer', 'program_officer', 'Tuition', 'Added', 'Added tuition for scholar #4 - Γé▒0.00 (Cash)', '2026', NULL, '2026-10-01 21:41:25');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('25', '1', 'Program Officer', 'program_officer', 'Tuition', 'Added', 'Added tuition for scholar #4 - Γé▒10,000.00 (Cash)', '2026', NULL, '2026-10-01 21:41:26');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('27', '1', 'Program Officer', 'program_officer', 'Tuition', 'Updated', 'Updated tuition record #8 to Γé▒500.00 (Cash)', '2026', NULL, '2026-10-01 21:41:27');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('28', '1', 'Program Officer', 'program_officer', 'Tuition', 'Added', 'Added tuition for scholar #8 - Γé▒100.00 (Cash)', '2026', NULL, '2026-10-01 21:48:11');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('29', '1', 'Program Officer', 'program_officer', 'Scholar', 'Deleted', 'Deleted scholar \"Jane (type: none)\"', '2025', NULL, '2026-10-02 10:25:56');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('30', '1', 'Program Officer', 'program_officer', 'Scholar', 'Submitted', 'Submitted new scholar \"posadas marinellle magada\" for approval', '2026', NULL, '2026-10-08 15:22:35');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('33', '1', 'Program Officer', 'program_officer', 'Scholar', 'Updated', 'Updated scholar \"Jaine Myca Taguba\" (#4)', '2026', '::1', '2026-10-14 13:57:25');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('34', '1', 'Program Officer', 'program_officer', 'Scholar', 'Added', 'Added scholar \"Gicos Kobe John Valdeviezo\" (#25, type: Individual)', '2026', '::1', '2026-10-16 15:50:26');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('35', '1', 'Program Officer', 'program_officer', 'Tuition', 'Added', 'Added tuition for scholar #7 - Γé▒15,000.00 (Cash)', '2026', NULL, '2026-10-17 12:14:11');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('36', '1', 'Program Officer', 'program_officer', 'Tuition', 'Added', 'Added tuition for scholar #7 - Γé▒15,000.00 (Cash)', '2026', NULL, '2026-10-17 12:14:20');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('37', '1', 'Program Officer', 'program_officer', 'Tuition', 'Added', 'Added tuition for scholar #4 - Γé▒18,500.00 (Cash)', '2026', NULL, '2026-10-17 12:16:01');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('38', '1', 'Program Officer', 'program_officer', 'Tuition', 'Added', 'Added tuition for scholar #7 - Γé▒15,000.00 (Cash)', '2026', NULL, '2026-10-17 12:16:01');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('39', '1', 'Program Officer', 'program_officer', 'Tuition', 'Added', 'Added tuition for scholar #14 - Γé▒18,500.00 (Cash)', '2026', NULL, '2026-10-17 12:16:02');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('40', '1', 'Program Officer', 'program_officer', 'Tuition', 'Added', 'Added tuition for scholar #16 - Γé▒15,000.00 (Cash)', '2026', NULL, '2026-10-17 12:16:03');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('41', '1', 'Program Officer', 'program_officer', 'Tuition', 'Added', 'Added tuition for scholar #24 - Γé▒15,000.00 (Cash)', '2026', NULL, '2026-10-17 12:16:03');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('42', '1', 'Program Officer', 'program_officer', 'Tuition', 'Added', 'Added tuition for scholar #25 - Γé▒15,000.00 (Cash)', '2026', NULL, '2026-10-17 12:16:03');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('43', '1', 'Program Officer', 'program_officer', 'Tuition', 'Added', 'Added tuition for scholar #1 - Γé▒300.00 (Cash)', '2026', NULL, '2026-10-17 12:17:09');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('44', '1', 'Program Officer', 'program_officer', 'Tuition', 'Added', 'Added tuition for scholar #3 - Γé▒14,000.00 (Cash)', '2026', NULL, '2026-10-17 12:17:09');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('45', '1', 'Program Officer', 'program_officer', 'Tuition', 'Added', 'Added tuition for scholar #11 - Γé▒0.00 (Cash)', '2026', NULL, '2026-10-17 12:17:09');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('46', '1', 'Program Officer', 'program_officer', 'Tuition', 'Added', 'Added tuition for scholar #12 - Γé▒17,500.00 (Cash)', '2026', NULL, '2026-10-17 12:17:10');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('47', '1', 'Program Officer', 'program_officer', 'Tuition', 'Added', 'Added tuition for scholar #17 - Γé▒3,500.00 (Cash)', '2026', NULL, '2026-10-17 12:17:10');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('48', '1', 'Program Officer', 'program_officer', 'Tuition', 'Added', 'Added tuition for scholar #11 - Γé▒3,500.00 (Cash)', '2026', NULL, '2026-10-17 12:26:38');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('49', '1', 'Program Officer', 'program_officer', 'Tuition', 'Added', 'Added tuition for scholar #3 - Γé▒4,100.00 (Cash)', '2026', NULL, '2026-10-17 12:26:38');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('50', '1', 'Program Officer', 'program_officer', 'Tuition', 'Added', 'Added tuition for scholar #4 - Γé▒18,500.00 (Cash)', '2026', NULL, '2026-10-17 12:26:39');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('51', '1', 'Program Officer', 'program_officer', 'Tuition', 'Added', 'Added tuition for scholar #7 - Γé▒15,000.00 (Cash)', '2026', NULL, '2026-10-17 12:26:40');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('52', '1', 'Program Officer', 'program_officer', 'Tuition', 'Added', 'Added tuition for scholar #1 - Γé▒300.00 (Cash)', '2026', NULL, '2026-10-17 12:26:40');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('53', '1', 'Program Officer', 'program_officer', 'Tuition', 'Added', 'Added tuition for scholar #1 - Γé▒18,800.00 (Cash)', '2026', NULL, '2026-10-17 12:26:40');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('54', '1', 'Program Officer', 'program_officer', 'Tuition', 'Added', 'Added tuition for scholar #12 - Γé▒12,000.00 (Cash)', '2026', NULL, '2026-10-17 12:26:40');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('55', '1', 'Program Officer', 'program_officer', 'Tuition', 'Updated', 'Updated tuition record #13 to Γé▒22,000.00 (Cash)', '2026', NULL, '2026-10-17 12:27:21');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('56', '1', 'Program Officer', 'program_officer', 'Tuition', 'Updated', 'Updated tuition record #13 to Γé▒1,000.00 (Cash)', '2026', NULL, '2026-10-17 12:27:22');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('57', '1', 'Program Officer', 'program_officer', 'Tuition', 'Added', 'Added tuition for scholar #4 - Γé▒18,500.00 (Cash)', '2026', '::1', '2026-10-17 15:03:04');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('58', '1', 'Program Officer', 'program_officer', 'Scholar', 'Deleted', 'Deleted scholar \"JUSTINE VIAJEDOR (type: Providence)\"', '2026', '::1', '2026-10-17 15:30:17');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('59', '1', 'Program Officer', 'program_officer', 'Scholar', 'Deleted', 'Deleted scholar \"kdfjiahfa Elsa Maeilajdhgaud (type: AY Foundation)\"', '2026', '::1', '2026-10-17 15:30:24');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('60', '1', 'Program Officer', 'program_officer', 'Scholar', 'Deleted', 'Deleted scholar \"Mari (type: Individual)\"', '2026', '::1', '2026-10-17 15:30:32');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('61', '1', 'Program Officer', 'program_officer', 'Scholar', 'Deleted', 'Deleted scholar \"Marinelle (type: AY Foundation)\"', '2026', '::1', '2026-10-17 15:30:38');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('62', '1', 'Program Officer', 'program_officer', 'Scholar', 'Added', 'Added scholar \"Prado Jullian Jone  R.\" (#28, type: Caritas)', '2026', '::1', '2026-10-18 10:42:13');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('63', '1', 'Program Officer', 'program_officer', 'Scholar', 'Updated', 'Updated scholar \"Causapin Libre Mariel\" (#17)', '2026', '::1', '2026-10-18 11:53:53');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('64', '1', 'Program Officer', 'program_officer', 'Renewal', 'Updated', 'Updated renewal #2 for scholar #25', '2026', '::1', '2026-10-18 15:20:43');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('65', '1', 'Program Officer', 'program_officer', 'Renewal', 'Updated', 'Updated renewal #1 for scholar #12', '2026', '::1', '2026-10-18 15:20:59');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('70', '1', 'Program Officer', 'program_officer', 'Renewal', 'Added', 'Added renewal for scholar #29 (2026-2027)', '2026', '::1', '2026-10-19 07:53:38');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('71', '1', 'Program Officer', 'program_officer', 'Renewal', 'Updated', 'Updated renewal #3 for scholar #29', '2026', '::1', '2026-10-19 07:53:38');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('72', '1', 'Program Officer', 'program_officer', 'Tuition', 'Updated', 'Updated tuition record #83 to Γé▒1,000.00 (Cash)', '2026', '::1', '2026-10-19 07:53:39');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('73', '1', 'Program Officer', 'program_officer', 'Tuition', 'Added', 'Added tuition for scholar #29 - Γé▒500.00 (Cash)', '2026', '::1', '2026-10-19 07:53:39');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('74', '1', 'Program Officer', 'program_officer', 'Allowance', 'Added', 'Added Transportation allowance of P250.00 for scholar #29', '2026', '::1', '2026-10-19 07:53:39');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('75', '1', 'Program Officer', 'program_officer', 'Allowance', 'Updated', 'Updated allowance #4 to Meals - P300.00', '2026', '::1', '2026-10-19 07:53:39');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('77', '1', 'Program Officer', 'program_officer', 'Allowance', 'Deleted', 'Deleted allowance #4 (Meals - P300.00)', '2026', '::1', '2026-10-19 07:53:44');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('78', '1', 'Program Officer', 'program_officer', 'Tuition', 'Deleted', 'Deleted tuition record #83 for scholar #29 (Γé▒1,000.00)', '2026', '::1', '2026-10-19 07:53:44');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('79', '1', 'Program Officer', 'program_officer', 'Renewal', 'Deleted', 'Deleted renewal #3 for scholar #29', '2026', '::1', '2026-10-19 07:53:44');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('83', '1', 'Program Officer', 'program_officer', 'Approval', 'Approved', 'Approved add change from St. Francis Borgia Parish - Isio', '2026', '::1', '2026-10-19 07:58:27');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('85', '1', 'Program Officer', 'program_officer', 'Approval', 'Approved', 'Approved edit change from St. Francis Borgia Parish - Isio (scholar #30)', '2026', '::1', '2026-10-19 07:58:28');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('87', '1', 'Program Officer', 'program_officer', 'Approval', 'Approved', 'Approved delete change from St. Francis Borgia Parish - Isio (scholar #30)', '2026', '::1', '2026-10-19 07:58:28');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('89', '1', 'Program Officer', 'program_officer', 'Approval', 'Rejected', 'Rejected add change from St. Francis Borgia Parish - Isio', '2026', '::1', '2026-10-19 07:58:29');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('92', '1', 'Program Officer', 'program_officer', 'Tuition', 'Added', 'Added tuition for scholar #31 - Γé▒100.00 (Check)', '2026', '::1', '2026-10-19 08:02:30');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('96', '1', 'Finance', 'program_officer', 'Tuition', 'Added', 'Added tuition for scholar #2 - Γé▒10.00 (Cash)', '2026', '::1', '2026-10-19 08:15:47');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('97', '1', 'Program Officer', 'program_officer', 'Scholar', 'Updated', 'Updated scholar \"Mariel Causapin Libre\" (#17)', '2026', '::1', '2026-10-19 11:04:08');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('98', '1', 'admin', 'program_officer', 'Monitoring', 'Added', 'Added monitoring for \"Recovery Test\" (Test)', '2026', NULL, '2026-10-19 23:22:34');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('99', '1', 'admin', 'parish', 'Scholar', 'Submitted', 'Submitted new scholar \"Recovery Test P\" for approval', '2026', NULL, '2026-10-19 23:23:09');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('101', '1', 'Program Officer', 'program_officer', 'Renewal', 'Added', 'Added renewal for scholar #12 (2026-2027)', '2026', '::1', '2026-10-20 06:25:42');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('102', '1', 'Program Officer', 'program_officer', 'Renewal', 'Added', 'Added renewal for scholar #2 (2026-2027)', '2026', '::1', '2026-10-20 07:55:53');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('103', '1', 'Program Officer', 'program_officer', 'Renewal', 'Updated', 'Updated renewal #6 for scholar #2', '2026', '::1', '2026-10-20 08:10:38');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('104', '1', 'Program Officer', 'program_officer', 'Renewal', 'Updated', 'Updated renewal #5 for scholar #12', '2026', '::1', '2026-10-20 08:16:45');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('105', '1', 'Program Officer', 'program_officer', 'Renewal', 'Updated', 'Updated renewal #6 for scholar #2', '2026', '::1', '2026-10-20 08:17:03');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('106', '1', 'Program Officer', 'program_officer', 'Renewal', 'Updated', 'Updated renewal #6 for scholar #2', '2026', '::1', '2026-10-20 08:17:11');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('107', '1', 'Program Officer', 'program_officer', 'Monitoring', 'Updated', 'Updated monitoring record #1 for \"Gicos Kobe John Valdeviezo\"', '2026', '::1', '2026-10-20 10:10:37');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('108', '1', 'Program Officer', 'program_officer', 'Renewal', 'Updated', 'Updated renewal #6 for scholar #2', '2026', '::1', '2026-10-21 11:30:57');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('109', '1', 'Program Officer', 'program_officer', 'Tuition', 'Updated', 'Updated tuition record #82 to Γé▒10,000.00 (Cash)', '2026', '::1', '2026-10-21 11:59:35');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('114', '1', 'ZZTempTester', 'program_officer', 'Renewal', 'Added', 'Added renewal for scholar #34 (2026-2027)', '2026', '::1', '2026-10-22 09:22:25');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('115', '1', 'ZZTempTester', 'program_officer', 'Monitoring', 'Added', 'Added monitoring for \"\" (House Visit)', '2026', '::1', '2026-10-22 09:22:26');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('118', '1', 'ZZTempTester', 'program_officer', 'Renewal', 'Added', 'Added renewal for scholar #35 (2026-2027)', '2026', '::1', '2026-10-22 09:34:18');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('119', '1', 'ZZTempTester', 'program_officer', 'Monitoring', 'Added', 'Added monitoring for \"\" (House Visit)', '2026', '::1', '2026-10-22 09:34:19');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('120', '1', 'Program Officer', 'program_officer', 'Scholar', 'Updated', 'Updated scholar \"Valdeviezo Gicos Kobe John\" (#25)', '2026', '::1', '2026-10-24 07:44:52');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('121', '1', 'Program Officer', 'program_officer', 'Scholar', 'Updated', 'Updated scholar \"Garcia Jaine Myca\" (#12)', '2026', '::1', '2026-10-24 07:45:36');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('122', '1', 'Program Officer', 'program_officer', 'Scholar', 'Updated', 'Updated scholar \"Myca Garcia Jaine\" (#12)', '2026', '::1', '2026-10-24 07:46:31');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('126', '1', 'Program Officer', 'program_officer', 'Tuition', 'Added', 'Added tuition for scholar #4 - ₱0.00 (Cash)', '2026', '::1', '2026-11-03 10:46:48');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('127', '1', 'Program Officer', 'program_officer', 'Tuition', 'Deleted', 'Deleted tuition record #97 for scholar #4 (₱0.00)', '2026', '::1', '2026-11-03 10:59:55');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('128', '1', 'Program Officer', 'program_officer', 'Tuition', 'Deleted', 'Deleted tuition record #2 for scholar #2 (₱0.00)', '2026', '::1', '2026-11-03 11:00:08');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('131', '1', 'Program Officer', 'program_officer', 'Tuition', 'Added', 'Added tuition for scholar #2 - ₱18,500.00 (Cash)', '2026', '::1', '2026-11-03 12:14:38');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('132', '1', 'Program Officer', 'program_officer', 'Tuition', 'Deleted', 'Deleted tuition record #82 for scholar #28 (₱10,000.00)', '2026', '::1', '2026-11-03 12:15:10');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('133', '1', 'Program Officer', 'program_officer', 'Tuition', 'Deleted', 'Deleted tuition record #5 for scholar #4 (₱0.00)', '2026', '::1', '2026-11-05 09:29:14');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('134', '1', 'Program Officer', 'program_officer', 'Tuition', 'Deleted', 'Deleted tuition record #101 for scholar #2 (₱18,500.00)', '2026', '::1', '2026-11-05 09:29:22');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('135', '1', 'Program Officer', 'program_officer', 'Tuition', 'Deleted', 'Deleted tuition record #80 for scholar #4 (₱18,500.00)', '2026', '::1', '2026-11-05 09:29:31');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('136', '1', 'Program Officer', 'program_officer', 'Tuition', 'Deleted', 'Deleted tuition record #59 for scholar #25 (₱0.00)', '2026', '::1', '2026-11-05 09:29:34');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('137', '1', 'Program Officer', 'program_officer', 'Tuition', 'Deleted', 'Deleted tuition record #30 for scholar #24 (₱0.00)', '2026', '::1', '2026-11-05 09:29:38');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('138', '1', 'Program Officer', 'program_officer', 'Tuition', 'Deleted', 'Deleted tuition record #28 for scholar #15 (₱15,000.00)', '2026', '::1', '2026-11-05 09:29:42');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('139', '1', 'Program Officer', 'program_officer', 'Tuition', 'Deleted', 'Deleted tuition record #20 for scholar #17 (₱15,000.00)', '2026', '::1', '2026-11-05 09:29:45');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('140', '1', 'Program Officer', 'program_officer', 'Tuition', 'Deleted', 'Deleted tuition record #19 for scholar #16 (₱0.00)', '2026', '::1', '2026-11-05 09:29:48');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('141', '1', 'Program Officer', 'program_officer', 'Tuition', 'Deleted', 'Deleted tuition record #18 for scholar #15 (₱0.00)', '2026', '::1', '2026-11-05 09:29:56');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('142', '1', 'Program Officer', 'program_officer', 'Tuition', 'Deleted', 'Deleted tuition record #17 for scholar #14 (₱0.00)', '2026', '::1', '2026-11-05 09:30:00');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('143', '1', 'Program Officer', 'program_officer', 'Tuition', 'Deleted', 'Deleted tuition record #15 for scholar #12 (₱0.00)', '2026', '::1', '2026-11-05 09:30:04');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('144', '1', 'Program Officer', 'program_officer', 'Tuition', 'Deleted', 'Deleted tuition record #12 for scholar #2 (₱10,000.00)', '2026', '::1', '2026-11-05 09:30:07');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('145', '1', 'Program Officer', 'program_officer', 'Tuition', 'Deleted', 'Deleted tuition record #9 for scholar #8 (₱16,000.00)', '2026', '::1', '2026-11-05 09:30:11');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('146', '1', 'Program Officer', 'program_officer', 'Tuition', 'Deleted', 'Deleted tuition record #8 for scholar #12 (₱1,000.00)', '2026', '::1', '2026-11-05 09:30:15');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('147', '1', 'Program Officer', 'program_officer', 'Tuition', 'Added', 'Added tuition for scholar #4 - ₱18,500.00 (Cash)', '2026', '::1', '2026-11-05 09:38:09');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('148', '1', 'Program Officer', 'program_officer', 'Scholar', 'Updated', 'Updated scholar \"Taguba Jaine Myca\" (#4)', '2026', '::1', '2026-11-05 10:08:37');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('149', '1', 'Program Officer', 'program_officer', 'Tuition', 'Added', 'Added tuition for scholar #17 - ₱15,500.00 (Cash)', '2026', '::1', '2026-11-05 12:13:59');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('150', '1', 'Program Officer', 'program_officer', 'Tuition', 'Added', 'Added tuition for scholar #4 - ₱18,000.00 (Check)', '2026', '::1', '2026-11-05 12:19:42');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('151', '1', 'parish1', 'parish', 'Scholar', 'Submitted', 'Submitted edit for scholar \"Garcia Meriooo Juan\" (#16) for approval', '2026', '::1', '2026-11-06 09:12:20');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('152', '1', 'parish1', 'parish', 'Scholar', 'Submitted', 'Submitted edit for scholar \"Jaine Myca Garcia\" (#12) for approval', '2026', '::1', '2026-11-06 09:13:00');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('153', '1', 'Program Officer', 'program_officer', 'Approval', 'Approved', 'Approved add change from St. Francis Borgia Parish - Isio', '2026', '::1', '2026-11-06 09:14:02');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('154', '1', 'Program Officer', 'program_officer', 'Approval', 'Approved', 'Approved edit change from St. Francis Borgia Parish - Isio (scholar #16)', '2026', '::1', '2026-11-06 09:14:43');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('155', '1', 'parish2', 'parish', 'Scholar', 'Submitted', 'Submitted delete for scholar \"Juan Dela Cruz\" ( #14) for approval', '2026', '::1', '2026-11-06 11:41:27');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('156', '1', 'Program Officer', 'program_officer', 'Scholar', 'Submitted', 'Submitted new scholar \"Alilain April Garcia\" for approval', '2026', '::1', '2026-11-06 11:45:12');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('157', '1', 'Program Officer', 'program_officer', 'Approval', 'Approved', 'Approved add change from Immaculate Conception-Narra', '2026', '::1', '2026-11-06 11:45:22');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('158', '1', 'Program Officer', 'program_officer', 'Scholar', 'Submitted', 'Submitted edit for scholar \"Garcia Alilain April\" (#39) for approval', '2026', '::1', '2026-11-06 11:45:59');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('159', '1', 'Program Officer', 'program_officer', 'Approval', 'Approved', 'Approved edit change from Immaculate Conception-Narra (scholar #39)', '2026', '::1', '2026-11-06 11:46:09');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('160', '1', 'parish1', 'parish', 'Scholar', 'Submitted', 'Submitted new scholar \"Opsimar Ricalyn Melchor\" for approval', '2026', '::1', '2026-11-06 14:09:05');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('161', '1', 'Program Officer', 'program_officer', 'Approval', 'Approved', 'Approved add change from St. Francis Borgia Parish - Isio', '2026', '::1', '2026-11-06 14:10:06');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('162', '1', 'Program Officer', 'program_officer', 'Tuition', 'Added', 'Added tuition for scholar #39 - ₱7,000.00 (Cash)', '2026', '::1', '2026-11-09 13:04:03');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('163', '1', 'Program Officer', 'program_officer', 'Renewal', 'Updated', 'Updated renewal #6 for scholar #2', '2026', '::1', '2026-11-09 13:33:48');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('164', '1', 'Program Officer', 'program_officer', 'Scholar', 'Deleted', 'Deleted scholar \"Garcia Alilain April (type: Caritas)\"', '2026', '::1', '2026-11-21 11:42:04');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('165', '1', 'Program Officer', 'program_officer', 'Scholar', 'Restored', 'Undid deletion of scholar \"Garcia Alilain April\"', '2026', '::1', '2026-11-21 11:42:08');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('166', '1', 'Program Officer', 'program_officer', 'Scholar', 'Updated', 'Updated scholar \"April Garcia Alilain\" (#39)', '2026', '::1', '2026-12-13 16:56:21');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('167', '1', 'Program Officer', 'program_officer', 'Scholar', 'Updated', 'Updated scholar \"R. Prado Jullian Jone\" (#28)', '2026', '::1', '2026-12-13 16:57:34');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('168', '1', 'Program Officer', 'program_officer', 'Monitoring', 'Added', 'Added monitoring for \"R. Prado Jullian Jone\" (Commentator)', '2026', '::1', '2026-12-13 16:59:56');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('169', '1', 'Program Officer', 'program_officer', 'Monitoring', 'Updated', 'Updated monitoring record #15 for \"R. Prado Jullian Jone\"', '2026', '::1', '2026-12-13 17:00:29');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('170', '1', 'Program Officer', 'program_officer', 'Monitoring', 'Updated', 'Updated monitoring record #1 for \"Gicos Kobe John Valdeviezo\"', '2026', '::1', '2026-12-13 17:00:53');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('171', '1', 'Program Officer', 'program_officer', 'Monitoring', 'Updated', 'Updated monitoring record #15 for \"R. Prado Jullian Jone\"', '2026', '::1', '2026-12-13 17:01:25');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('172', '1', 'Program Officer', 'program_officer', 'Monitoring', 'Updated', 'Updated monitoring record #15 for \"R. Prado Jullian Jone\"', '2026', '::1', '2026-12-13 17:02:44');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('173', '1', 'Program Officer', 'program_officer', 'Monitoring', 'Updated', 'Updated monitoring record #1 for \"Gicos Kobe John Valdeviezo\"', '2026', '::1', '2026-12-13 17:03:26');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('174', '1', 'Program Officer', 'program_officer', 'Scholar', 'Updated', 'Updated scholar \"Juan Garcia Meriooo\" (#16)', '2026', '::1', '2026-12-13 18:33:52');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('175', '1', 'Program Officer', 'program_officer', 'Tuition', 'Added', 'Added tuition for scholar #16 - ₱13,000.00 (Cash)', '2026', '::1', '2026-12-13 18:36:31');
INSERT INTO `activity_log` (`id`, `brand_id`, `actor`, `actor_role`, `module`, `action`, `details`, `year`, `ip_address`, `created_at`) VALUES ('176', '1', 'Program Officer', 'program_officer', 'Approval', 'Approved', 'Approved edit change from St. Francis Borgia Parish - Isio (scholar #12)', '2026', '::1', '2026-12-13 18:44:46');

-- Table: brands
DROP TABLE IF EXISTS `brands`;
CREATE TABLE `brands` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(150) NOT NULL,
  `tagline` varchar(255) DEFAULT '',
  `primary_color` varchar(7) DEFAULT '#008000',
  `logo_path` varchar(500) DEFAULT 'images/logo.png',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
INSERT INTO `brands` (`id`, `name`, `tagline`, `primary_color`, `logo_path`, `created_at`) VALUES ('1', 'PROVIDENCE', 'Scholarship System', '#1b5e20', 'images/logo_custom.png', '2026-08-25 19:46:21');
INSERT INTO `brands` (`id`, `name`, `tagline`, `primary_color`, `logo_path`, `created_at`) VALUES ('7', 'Marinelle', '', '#80002d', 'images/logo.png', '2026-09-30 17:18:14');

-- Table: deleted_scholars
DROP TABLE IF EXISTS `deleted_scholars`;
CREATE TABLE `deleted_scholars` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `scholar_id` int(11) NOT NULL,
  `brand_id` int(11) DEFAULT NULL,
  `scholar_name` varchar(150) NOT NULL,
  `parish` varchar(150) DEFAULT NULL,
  `deleted_by` varchar(50) DEFAULT NULL,
  `deleted_role` varchar(20) DEFAULT NULL,
  `deleted_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `restored_at` datetime DEFAULT NULL,
  `restored_by` varchar(50) DEFAULT NULL,
  `payload` longtext NOT NULL,
  `photo_backup` varchar(500) DEFAULT NULL,
  `photo_original` varchar(500) DEFAULT NULL,
  `year` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_scholar` (`scholar_id`),
  KEY `idx_restored` (`restored_at`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
INSERT INTO `deleted_scholars` (`id`, `scholar_id`, `brand_id`, `scholar_name`, `parish`, `deleted_by`, `deleted_role`, `deleted_at`, `restored_at`, `restored_by`, `payload`, `photo_backup`, `photo_original`, `year`) VALUES ('2', '39', '1', 'Garcia Alilain April', 'Immaculate Conception-Narra', 'Program Officer', 'officer', '2026-11-21 11:42:04', '2026-11-21 11:42:08', 'Program Officer', '{\"scholar\":{\"id\":39,\"brand_id\":1,\"name\":\"Garcia Alilain April\",\"age\":21,\"gender\":\"Female\",\"contact\":\"09998987799\",\"address\":\"Camalanda-an Negros Occidental\",\"school\":\"Kabankalan Catholic College\",\"program\":\"BSP\",\"scholar_type\":\"Caritas\",\"year_level\":\"4th Year\",\"gpa\":\"9.99\",\"status\":\"New\",\"parish\":\"Immaculate Conception-Narra\",\"birthday\":\"2005-04-10\",\"guardian_name\":\"Rejina Garcia Alilain (Mother)\",\"email\":\"april@gmail.com\",\"remarks\":\"\",\"photo\":\"..\\/uploads\\/scholars\\/6aed4d48cf295_1793936712.jpg\",\"year\":2026,\"created_at\":\"2026-11-06 11:45:22\",\"updated_at\":\"2026-11-06 11:46:09\",\"semester\":\"1st Semester\"},\"tuitions\":[{\"id\":106,\"brand_id\":1,\"scholar_id\":39,\"school_year\":\"2026\",\"semester\":\"1st Semester\",\"tuition_fee\":\"0.00\",\"miscellaneous_fee\":\"0.00\",\"total_fee\":\"0.00\",\"amount_paid\":\"0.00\",\"balance\":\"0.00\",\"payment_status\":\"Unpaid\",\"date_paid\":null,\"remarks\":\"\",\"payment_method\":\"Cash\",\"or_number\":null,\"check_number\":null,\"check_image\":null,\"cash_receipt_image\":null,\"year\":2026,\"created_by\":null,\"updated_by\":null,\"created_at\":\"2026-11-06 11:45:22\",\"updated_at\":\"2026-11-06 11:45:22\"},{\"id\":108,\"brand_id\":1,\"scholar_id\":39,\"school_year\":\"2026\",\"semester\":\"1st Semester\",\"tuition_fee\":\"10000.00\",\"miscellaneous_fee\":\"0.00\",\"total_fee\":\"10000.00\",\"amount_paid\":\"7000.00\",\"balance\":\"3000.00\",\"payment_status\":\"Partial\",\"date_paid\":\"2026-11-09\",\"remarks\":\"\",\"payment_method\":\"Cash\",\"or_number\":\"OR-123456\",\"check_number\":null,\"check_image\":null,\"cash_receipt_image\":\"uploads\\/receipts\\/cash39_1794200643_54087952.jpg\",\"year\":2026,\"created_by\":\"Program Officer\",\"updated_by\":null,\"created_at\":\"2026-11-09 13:04:03\",\"updated_at\":\"2026-11-09 13:04:03\"}],\"renewals\":[],\"monitoring\":[],\"requirements\":[{\"id\":75,\"scholar_id\":39,\"requirement\":\"Certificate of Grades\",\"submitted\":1,\"submitted_at\":\"2026-11-06 11:46:09\"},{\"id\":76,\"scholar_id\":39,\"requirement\":\"Evaluation Form\",\"submitted\":1,\"submitted_at\":\"2026-11-06 11:46:09\"},{\"id\":77,\"scholar_id\":39,\"requirement\":\"Certificate of Enrollment \\/ COR\",\"submitted\":1,\"submitted_at\":\"2026-11-06 11:46:09\"},{\"id\":78,\"scholar_id\":39,\"requirement\":\"Registration Form (for Public School students)\",\"submitted\":1,\"submitted_at\":\"2026-11-06 11:46:09\"},{\"id\":79,\"scholar_id\":39,\"requirement\":\"Statement of Account\",\"submitted\":1,\"submitted_at\":\"2026-11-06 11:46:09\"},{\"id\":80,\"scholar_id\":39,\"requirement\":\"Load Slip\\/Student\\u2019s copy\",\"submitted\":1,\"submitted_at\":\"2026-11-06 11:46:09\"},{\"id\":81,\"scholar_id\":39,\"requirement\":\"Social Apostolate\",\"submitted\":1,\"submitted_at\":\"2026-11-06 11:46:09\"},{\"id\":82,\"scholar_id\":39,\"requirement\":\"Parish Involvement\",\"submitted\":1,\"submitted_at\":\"2026-11-06 11:46:09\"},{\"id\":83,\"scholar_id\":39,\"requirement\":\"Formation Index Card\",\"submitted\":1,\"submitted_at\":\"2026-11-06 11:46:09\"},{\"id\":84,\"scholar_id\":39,\"requirement\":\"Thank you Letter\",\"submitted\":1,\"submitted_at\":\"2026-11-06 11:46:09\"}]}', 'uploads/scholars/trash/undo_93de80bf82f2da5f.jpg', '../uploads/scholars/6aed4d48cf295_1793936712.jpg', '2026');

-- Table: monitoring
DROP TABLE IF EXISTS `monitoring`;
CREATE TABLE `monitoring` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `brand_id` int(11) DEFAULT NULL,
  `scholar_id` int(11) DEFAULT NULL,
  `scholar_name` varchar(100) NOT NULL,
  `parish` varchar(150) DEFAULT NULL,
  `social_form` varchar(100) DEFAULT NULL,
  `social_apostolate` varchar(100) DEFAULT NULL,
  `social_apostolate_time_in` time DEFAULT NULL,
  `social_apostolate_time_out` time DEFAULT NULL,
  `formation` varchar(50) DEFAULT NULL,
  `formation_time_in` time DEFAULT NULL,
  `formation_time_out` time DEFAULT NULL,
  `meeting` varchar(50) DEFAULT NULL,
  `meeting_time_in` time DEFAULT NULL,
  `meeting_time_out` time DEFAULT NULL,
  `time_in` time DEFAULT NULL,
  `time_out` time DEFAULT NULL,
  `follow_up_date` date DEFAULT NULL,
  `remarks` text DEFAULT NULL,
  `status` varchar(50) DEFAULT 'Active',
  `year` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
INSERT INTO `monitoring` (`id`, `brand_id`, `scholar_id`, `scholar_name`, `parish`, `social_form`, `social_apostolate`, `social_apostolate_time_in`, `social_apostolate_time_out`, `formation`, `formation_time_in`, `formation_time_out`, `meeting`, `meeting_time_in`, `meeting_time_out`, `time_in`, `time_out`, `follow_up_date`, `remarks`, `status`, `year`, `created_at`, `updated_at`) VALUES ('1', '1', '25', 'Gicos Kobe John Valdeviezo', 'St. Francis Borgia Parish - Isio', 'Commentator', 'Service & Charity', '13:00:00', '17:00:00', 'Attended', '13:00:00', '17:00:00', 'Attended', '13:00:00', '17:00:00', '19:30:00', '22:30:00', '2026-06-05', '', 'Completed', '2026', '2026-06-05 13:30:57', '2026-12-13 17:03:26');
INSERT INTO `monitoring` (`id`, `brand_id`, `scholar_id`, `scholar_name`, `parish`, `social_form`, `social_apostolate`, `social_apostolate_time_in`, `social_apostolate_time_out`, `formation`, `formation_time_in`, `formation_time_out`, `meeting`, `meeting_time_in`, `meeting_time_out`, `time_in`, `time_out`, `follow_up_date`, `remarks`, `status`, `year`, `created_at`, `updated_at`) VALUES ('2', '1', '9', 'Jane', 'St. John the Baptist - Ilog', 'Lector', 'Volunteer ', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '11:15:00', '17:15:00', '2026-06-05', '', 'Completed', '2025', '2026-06-06 09:10:24', '2026-08-25 19:58:33');
INSERT INTO `monitoring` (`id`, `brand_id`, `scholar_id`, `scholar_name`, `parish`, `social_form`, `social_apostolate`, `social_apostolate_time_in`, `social_apostolate_time_out`, `formation`, `formation_time_in`, `formation_time_out`, `meeting`, `meeting_time_in`, `meeting_time_out`, `time_in`, `time_out`, `follow_up_date`, `remarks`, `status`, `year`, `created_at`, `updated_at`) VALUES ('15', '1', '28', 'R. Prado Jullian Jone', 'St. Francis Borgia Parish - Isio', 'Commentator', 'Health & Welfare', '14:58:00', '16:58:00', 'Attended', '07:58:00', '16:58:00', 'Attended', '18:00:00', '16:58:00', '13:00:00', '17:30:00', '2026-12-13', '', 'Completed', '2026', '2026-12-13 16:59:56', '2026-12-13 17:02:44');

-- Table: parish_users
DROP TABLE IF EXISTS `parish_users`;
CREATE TABLE `parish_users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `parish_name` varchar(150) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `full_name` varchar(100) DEFAULT NULL,
  `profile_pic` varchar(500) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
INSERT INTO `parish_users` (`id`, `username`, `password`, `parish_name`, `created_at`, `full_name`, `profile_pic`) VALUES ('1', 'parish1', '$2y$10$A6JLuNfoaFWpAPKtTRVzGuPej2EpWmCqhIPsxJflDW.hBkZYqvL5C', 'St. Francis Borgia Parish - Isio', '2026-06-04 06:53:43', NULL, 'uploads/profiles/parish_1.jpg');
INSERT INTO `parish_users` (`id`, `username`, `password`, `parish_name`, `created_at`, `full_name`, `profile_pic`) VALUES ('2', 'parish2', '$2y$10$A6JLuNfoaFWpAPKtTRVzGuPej2EpWmCqhIPsxJflDW.hBkZYqvL5C', 'Immaculate Conception-Narra', '2026-06-04 06:53:43', 'Immaculate Conception Quasi - Parish Camalanda-an', 'uploads/profiles/parish_2.jpg');
INSERT INTO `parish_users` (`id`, `username`, `password`, `parish_name`, `created_at`, `full_name`, `profile_pic`) VALUES ('3', 'parish3', '$2y$10$A6JLuNfoaFWpAPKtTRVzGuPej2EpWmCqhIPsxJflDW.hBkZYqvL5C', 'Santo Niño Shrine - Kabankalan', '2026-06-04 06:53:44', 'Señor Santo Niño - Kabankalan', 'uploads/profiles/parish_3.jpg');

-- Table: parishes
DROP TABLE IF EXISTS `parishes`;
CREATE TABLE `parishes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(150) NOT NULL,
  `address` text DEFAULT NULL,
  `contact` varchar(50) DEFAULT NULL,
  `coordinator` varchar(150) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=17 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
INSERT INTO `parishes` (`id`, `name`, `address`, `contact`, `coordinator`, `created_at`) VALUES ('9', 'Immaculate Conception-Narra', 'Camalandaan, Negros Occidental', '09878765654', 'Ma\'am Lemia Garcia', '2026-10-18 17:38:19');
INSERT INTO `parishes` (`id`, `name`, `address`, `contact`, `coordinator`, `created_at`) VALUES ('10', 'St. Francis Borgia Parish - Isio', 'Isio, Cauayan, Negros Occidental', '09876543212', 'Maam Amie Gallos', '2026-10-18 17:38:56');
INSERT INTO `parishes` (`id`, `name`, `address`, `contact`, `coordinator`, `created_at`) VALUES ('16', 'Santo Niño Shrine - Kabankalan', 'Kabankalan City', '09990988909', 'Maam Marissa De Jesus', '2026-11-09 12:59:50');

-- Table: pending_changes
DROP TABLE IF EXISTS `pending_changes`;
CREATE TABLE `pending_changes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `parish` varchar(255) NOT NULL DEFAULT '',
  `action` varchar(20) NOT NULL DEFAULT 'add',
  `scholar_id` int(11) DEFAULT NULL,
  `data` text DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `resolved_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `parish` (`parish`),
  KEY `status` (`status`)
) ENGINE=InnoDB AUTO_INCREMENT=26 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
INSERT INTO `pending_changes` (`id`, `parish`, `action`, `scholar_id`, `data`, `status`, `created_at`, `resolved_at`) VALUES ('10', 'St. Francis Borgia Parish - Isio', 'add', NULL, '{\"name\":\"Posadass Jade Mario\",\"age\":\"22\",\"gender\":\"Female\",\"contact\":\"09889876563\",\"address\":\"\",\"school\":\"Kabankalan Catholic College\",\"program\":\"BSHM\",\"scholar_type\":\"Individual\",\"year_level\":\"2nd Year\",\"school_year\":2026,\"gpa\":\"1.90\",\"parish\":\"St. Francis Borgia Parish - Isio\",\"birthday\":\"2026-09-28\",\"guardian_name\":\"Mariee\",\"email\":\"marinelle2@gmail.com\",\"remarks\":\"\",\"photo_path\":\"..\\/uploads\\/scholars\\/6ab9d94d25add_1790564685.jpg\",\"requirements\":[],\"create_tuition\":true}', 'approved', '2026-09-28 11:04:45', '2026-09-29 12:18:59');
INSERT INTO `pending_changes` (`id`, `parish`, `action`, `scholar_id`, `data`, `status`, `created_at`, `resolved_at`) VALUES ('11', 'St. Francis Borgia Parish - Isio', 'add', NULL, '{\"name\":\"posadas marinellle magada\",\"age\":\"21\",\"gender\":\"Female\",\"contact\":\"0999878776\",\"address\":\"Kabankalan\",\"school\":\"Kabankalan Catholic College\",\"program\":\"bsit\",\"scholar_type\":\"Providence\",\"year_level\":\"1st Year\",\"school_year\":2026,\"gpa\":\"1.90\",\"parish\":\"St. Francis Borgia Parish - Isio\",\"birthday\":\"2026-10-08\",\"guardian_name\":\"gina m.posadas\",\"email\":\"mari@gmail.com\",\"remarks\":\"\",\"photo_path\":\"..\\/uploads\\/scholars\\/6ac744bb1bdba_1791444155.jpg\",\"requirements\":[\"COR\",\"Evaluation Form\"],\"create_tuition\":true}', 'approved', '2026-10-08 15:22:35', '2026-11-06 09:14:02');
INSERT INTO `pending_changes` (`id`, `parish`, `action`, `scholar_id`, `data`, `status`, `created_at`, `resolved_at`) VALUES ('20', 'St. Francis Borgia Parish - Isio', 'edit', '16', '{\"name\":\"Garcia Meriooo Juan\",\"age\":\"21\",\"gender\":\"Male\",\"contact\":\"097875435567\",\"address\":\"\",\"school\":\"Southland\",\"program\":\"BSTM\",\"scholar_type\":\"Providence\",\"year_level\":\"2nd Year\",\"school_year\":2026,\"semester\":\"1st Semester\",\"status\":\"Active\",\"gpa\":\"1.70\",\"parish\":\"St. Francis Borgia Parish - Isio\",\"birthday\":\"2005-09-08\",\"guardian_name\":\"Maruiaaa\",\"email\":\"maria@gmail.com\",\"remarks\":\"\",\"requirements\":[\"Evaluation Form\",\"Certificate of Grades\",\"Certificate Of Non-Tes\",\"Parent\\/Student Indigency\",\"Certificate Of Enrollment\",\"Parish Involvement\",\"Social Apostolate\",\"Formation Index Card\",\"YSLs Profile\"]}', 'approved', '2026-11-06 09:12:20', '2026-11-06 09:14:43');
INSERT INTO `pending_changes` (`id`, `parish`, `action`, `scholar_id`, `data`, `status`, `created_at`, `resolved_at`) VALUES ('21', 'St. Francis Borgia Parish - Isio', 'edit', '12', '{\"name\":\"Jaine Myca Garcia\",\"age\":\"21\",\"gender\":\"Female\",\"contact\":\"0999098763\",\"address\":\"CAUAYAN\",\"school\":\"Kabankalan Catholic College\",\"program\":\"BSIT\",\"scholar_type\":\"AY Foundation\",\"year_level\":\"2nd Year\",\"school_year\":2026,\"semester\":\"2nd Semester\",\"status\":\"Active\",\"gpa\":\"9.99\",\"parish\":\"St. Francis Borgia Parish - Isio\",\"birthday\":\"2026-06-06\",\"guardian_name\":\"Merriu\",\"email\":\"helen@gmail.com\",\"remarks\":\"\",\"requirements\":[\"Grades\",\"Evaluation Form\",\"NON TES\",\"Parent\\/Student Indigency\",\"Scholarship Application Form\",\"COR\",\"Certificate of Enrollment\",\"Statement of Account\",\"Parish Involvement Index Card\",\"Social Apostolate Index card\",\"Good moral\",\"Formation Index card\"]}', 'approved', '2026-11-06 09:13:00', '2026-12-13 18:44:46');
INSERT INTO `pending_changes` (`id`, `parish`, `action`, `scholar_id`, `data`, `status`, `created_at`, `resolved_at`) VALUES ('22', 'Immaculate Conception-Narra', 'delete', '14', '{\"name\":\"Juan Dela Cruz\"}', 'pending', '2026-11-06 11:41:27', NULL);
INSERT INTO `pending_changes` (`id`, `parish`, `action`, `scholar_id`, `data`, `status`, `created_at`, `resolved_at`) VALUES ('23', 'Immaculate Conception-Narra', 'add', NULL, '{\"name\":\"Alilain April Garcia\",\"age\":\"21\",\"gender\":\"Female\",\"contact\":\"09998987799\",\"address\":\"Camalanda-an Negros Occidental\",\"school\":\"Kabankalan Catholic College\",\"program\":\"BSP\",\"scholar_type\":\"Caritas\",\"year_level\":\"4th Year\",\"school_year\":2026,\"semester\":\"1st Semester\",\"status\":\"New\",\"gpa\":\"95\",\"parish\":\"Immaculate Conception-Narra\",\"birthday\":\"2005-04-10\",\"guardian_name\":\"Rejina Garcia Alilain (Mother)\",\"email\":\"april@gmail.com\",\"remarks\":\"\",\"photo_path\":\"..\\/uploads\\/scholars\\/6aed4d48cf295_1793936712.jpg\",\"requirements\":[\"Certificate of Grades\",\"Evaluation Form\",\"Social Apostolate\"],\"create_tuition\":true}', 'approved', '2026-11-06 11:45:12', '2026-11-06 11:45:22');
INSERT INTO `pending_changes` (`id`, `parish`, `action`, `scholar_id`, `data`, `status`, `created_at`, `resolved_at`) VALUES ('24', 'Immaculate Conception-Narra', 'edit', '39', '{\"name\":\"Garcia Alilain April\",\"age\":\"21\",\"gender\":\"Female\",\"contact\":\"09998987799\",\"address\":\"Camalanda-an Negros Occidental\",\"school\":\"Kabankalan Catholic College\",\"program\":\"BSP\",\"scholar_type\":\"Caritas\",\"year_level\":\"4th Year\",\"school_year\":2026,\"semester\":\"1st Semester\",\"status\":\"New\",\"gpa\":\"9.99\",\"parish\":\"Immaculate Conception-Narra\",\"birthday\":\"2005-04-10\",\"guardian_name\":\"Rejina Garcia Alilain (Mother)\",\"email\":\"april@gmail.com\",\"remarks\":\"\",\"requirements\":[\"Certificate of Grades\",\"Evaluation Form\",\"Certificate of Enrollment \\/ COR\",\"Registration Form (for Public School students)\",\"Statement of Account\",\"Load Slip\\/Student\\u2019s copy\",\"Social Apostolate\",\"Parish Involvement\",\"Formation Index Card\",\"Thank you Letter\"]}', 'approved', '2026-11-06 11:45:59', '2026-11-06 11:46:09');
INSERT INTO `pending_changes` (`id`, `parish`, `action`, `scholar_id`, `data`, `status`, `created_at`, `resolved_at`) VALUES ('25', 'St. Francis Borgia Parish - Isio', 'add', NULL, '{\"name\":\"Opsimar Ricalyn Melchor\",\"age\":\"22\",\"gender\":\"Female\",\"contact\":\"09898767654\",\"address\":\"Isio Cauayan Negros Occidwntal\",\"school\":\"Kabankalan Catholic College\",\"program\":\"BSED SCIE\",\"scholar_type\":\"Individual\",\"year_level\":\"4th Year\",\"school_year\":2026,\"semester\":\"1st Semester\",\"status\":\"New\",\"gpa\":\"98\",\"parish\":\"St. Francis Borgia Parish - Isio\",\"birthday\":\"2004-02-05\",\"guardian_name\":\"Amy Gallos (Mother)\",\"email\":\"ricalyn@gmail.com\",\"remarks\":\"\",\"photo_path\":\"..\\/uploads\\/scholars\\/6aed6f0115309_1793945345.jpg\",\"requirements\":[\"Providence evaluation\",\"Certificate of grades\",\"PROVIDENCE profile\",\"Certificate of enrollment \\/RF\",\"Statement of Account(Private)\",\"Parish Involvement\",\"Social apostolate\",\"Formation index card\"],\"create_tuition\":true}', 'approved', '2026-11-06 14:09:05', '2026-11-06 14:10:06');

-- Table: program_officers
DROP TABLE IF EXISTS `program_officers`;
CREATE TABLE `program_officers` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `full_name` varchar(100) DEFAULT NULL,
  `role` enum('admin','officer','finance') DEFAULT 'officer',
  `brand_id` int(11) DEFAULT NULL,
  `profile_pic` varchar(500) DEFAULT NULL,
  `login_email` varchar(254) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
INSERT INTO `program_officers` (`id`, `username`, `password`, `created_at`, `full_name`, `role`, `brand_id`, `profile_pic`, `login_email`) VALUES ('1', 'Program Officer', '$2y$10$.0ybZPAQIXgrfGmJU1sZG.kdbAE/xPwUj0jgXwN.OiKLdGiaHTuzy', '2026-06-04 06:53:43', 'Ms. Geselle Elerio', 'officer', NULL, 'uploads/profiles/officer_1.jpg', NULL);
INSERT INTO `program_officers` (`id`, `username`, `password`, `created_at`, `full_name`, `role`, `brand_id`, `profile_pic`, `login_email`) VALUES ('2', 'Finance', '$2y$10$IRhV/k/fl7e/16molM62ZumJWuTyelkSvb22CpNyRscbWt4pg4FwW', '2026-09-26 16:35:28', 'Irene Caña', 'finance', NULL, 'uploads/profiles/officer_2.jpg', NULL);

-- Table: renewals
DROP TABLE IF EXISTS `renewals`;
CREATE TABLE `renewals` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `brand_id` int(11) DEFAULT NULL,
  `scholar_id` int(11) NOT NULL,
  `scholar_type` varchar(150) DEFAULT NULL,
  `school_year_from` varchar(50) NOT NULL,
  `school_year_to` varchar(50) NOT NULL,
  `status` enum('Complete','Incomplete') NOT NULL DEFAULT 'Incomplete',
  `remarks` text DEFAULT NULL,
  `requirements` text DEFAULT NULL,
  `year` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
INSERT INTO `renewals` (`id`, `brand_id`, `scholar_id`, `scholar_type`, `school_year_from`, `school_year_to`, `status`, `remarks`, `requirements`, `year`, `created_at`, `updated_at`) VALUES ('1', '1', '12', NULL, '2026', '2027', 'Incomplete', '', NULL, '2026', '2026-06-05 13:49:36', '2026-10-20 08:07:30');
INSERT INTO `renewals` (`id`, `brand_id`, `scholar_id`, `scholar_type`, `school_year_from`, `school_year_to`, `status`, `remarks`, `requirements`, `year`, `created_at`, `updated_at`) VALUES ('2', '1', '25', NULL, '2026', '2027', 'Incomplete', '', NULL, '2026', '2026-09-06 16:36:22', '2026-10-20 08:07:30');
INSERT INTO `renewals` (`id`, `brand_id`, `scholar_id`, `scholar_type`, `school_year_from`, `school_year_to`, `status`, `remarks`, `requirements`, `year`, `created_at`, `updated_at`) VALUES ('5', '1', '12', 'AY Foundation', '2026', '2027', 'Complete', '', '[\"Scholarship Application Form\",\"Certificate of Enrollment\",\"COR\",\"Good moral\",\"Grades\",\"NON TES\",\"Statement of Account\",\"Parent\\/Student Indigency\",\"Parish Involvement Index Card\",\"Social Apostolate Index card\",\"Formation Index card\",\"Evaluation Form\"]', '2026', '2026-10-20 06:25:42', '2026-10-20 08:16:45');
INSERT INTO `renewals` (`id`, `brand_id`, `scholar_id`, `scholar_type`, `school_year_from`, `school_year_to`, `status`, `remarks`, `requirements`, `year`, `created_at`, `updated_at`) VALUES ('6', '1', '2', 'AY Foundation', '2026', '2027', 'Complete', '', '[\"Scholarship Application Form\",\"COR\",\"Certificate of Enrollment\",\"Statement of Account\",\"Parish Involvement Index Card\",\"Social Apostolate Index card\",\"Good moral\",\"Formation Index card\",\"Grades\",\"Evaluation Form\",\"NON TES\",\"Parent\\/Student Indigency\"]', '2026', '2026-10-20 07:55:53', '2026-11-09 13:33:48');

-- Table: scholar_requirement_files
DROP TABLE IF EXISTS `scholar_requirement_files`;
CREATE TABLE `scholar_requirement_files` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `scholar_id` int(11) NOT NULL,
  `requirement` varchar(255) NOT NULL,
  `file_path` varchar(500) NOT NULL,
  `original_name` varchar(255) DEFAULT NULL,
  `uploaded_by` varchar(100) DEFAULT NULL,
  `uploaded_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_req_files` (`scholar_id`,`requirement`),
  CONSTRAINT `scholar_requirement_files_ibfk_1` FOREIGN KEY (`scholar_id`) REFERENCES `scholars` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Table: scholar_requirement_submissions
DROP TABLE IF EXISTS `scholar_requirement_submissions`;
CREATE TABLE `scholar_requirement_submissions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `scholar_id` int(11) NOT NULL,
  `requirement` varchar(255) NOT NULL,
  `submitted` tinyint(1) DEFAULT 0,
  `submitted_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `scholar_id` (`scholar_id`),
  CONSTRAINT `scholar_requirement_submissions_ibfk_1` FOREIGN KEY (`scholar_id`) REFERENCES `scholars` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=110 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
INSERT INTO `scholar_requirement_submissions` (`id`, `scholar_id`, `requirement`, `submitted`, `submitted_at`) VALUES ('17', '2', 'Scholarship Application Form', '1', '2026-09-30 12:23:53');
INSERT INTO `scholar_requirement_submissions` (`id`, `scholar_id`, `requirement`, `submitted`, `submitted_at`) VALUES ('18', '2', 'Parish Involvement Index Card', '1', '2026-09-30 12:23:53');
INSERT INTO `scholar_requirement_submissions` (`id`, `scholar_id`, `requirement`, `submitted`, `submitted_at`) VALUES ('19', '2', 'Social Apostolate Index card', '1', '2026-09-30 12:23:53');
INSERT INTO `scholar_requirement_submissions` (`id`, `scholar_id`, `requirement`, `submitted`, `submitted_at`) VALUES ('20', '2', 'COR', '1', '2026-09-30 12:23:53');
INSERT INTO `scholar_requirement_submissions` (`id`, `scholar_id`, `requirement`, `submitted`, `submitted_at`) VALUES ('21', '15', 'Certificate of Grades', '1', '2026-09-30 16:57:21');
INSERT INTO `scholar_requirement_submissions` (`id`, `scholar_id`, `requirement`, `submitted`, `submitted_at`) VALUES ('22', '15', 'Formation Index Card', '1', '2026-09-30 16:57:21');
INSERT INTO `scholar_requirement_submissions` (`id`, `scholar_id`, `requirement`, `submitted`, `submitted_at`) VALUES ('23', '15', 'YSLs Profile', '1', '2026-09-30 16:57:21');
INSERT INTO `scholar_requirement_submissions` (`id`, `scholar_id`, `requirement`, `submitted`, `submitted_at`) VALUES ('49', '4', 'Scholarship Application Form', '1', '2026-11-05 10:08:37');
INSERT INTO `scholar_requirement_submissions` (`id`, `scholar_id`, `requirement`, `submitted`, `submitted_at`) VALUES ('50', '4', 'Parish Involvement Index Card', '1', '2026-11-05 10:08:37');
INSERT INTO `scholar_requirement_submissions` (`id`, `scholar_id`, `requirement`, `submitted`, `submitted_at`) VALUES ('51', '4', 'Social Apostolate Index card', '1', '2026-11-05 10:08:37');
INSERT INTO `scholar_requirement_submissions` (`id`, `scholar_id`, `requirement`, `submitted`, `submitted_at`) VALUES ('52', '4', 'COR', '1', '2026-11-05 10:08:37');
INSERT INTO `scholar_requirement_submissions` (`id`, `scholar_id`, `requirement`, `submitted`, `submitted_at`) VALUES ('53', '4', 'Good moral', '1', '2026-11-05 10:08:37');
INSERT INTO `scholar_requirement_submissions` (`id`, `scholar_id`, `requirement`, `submitted`, `submitted_at`) VALUES ('54', '4', 'Grades', '1', '2026-11-05 10:08:37');
INSERT INTO `scholar_requirement_submissions` (`id`, `scholar_id`, `requirement`, `submitted`, `submitted_at`) VALUES ('55', '4', 'Certificate of Enrollment', '1', '2026-11-05 10:08:37');
INSERT INTO `scholar_requirement_submissions` (`id`, `scholar_id`, `requirement`, `submitted`, `submitted_at`) VALUES ('56', '4', 'Statement of Account', '1', '2026-11-05 10:08:37');
INSERT INTO `scholar_requirement_submissions` (`id`, `scholar_id`, `requirement`, `submitted`, `submitted_at`) VALUES ('57', '4', 'Formation Index card', '1', '2026-11-05 10:08:37');
INSERT INTO `scholar_requirement_submissions` (`id`, `scholar_id`, `requirement`, `submitted`, `submitted_at`) VALUES ('58', '4', 'Evaluation Form', '1', '2026-11-05 10:08:37');
INSERT INTO `scholar_requirement_submissions` (`id`, `scholar_id`, `requirement`, `submitted`, `submitted_at`) VALUES ('59', '4', 'NON TES', '1', '2026-11-05 10:08:37');
INSERT INTO `scholar_requirement_submissions` (`id`, `scholar_id`, `requirement`, `submitted`, `submitted_at`) VALUES ('60', '4', 'Parent/Student Indigency', '1', '2026-11-05 10:08:37');
INSERT INTO `scholar_requirement_submissions` (`id`, `scholar_id`, `requirement`, `submitted`, `submitted_at`) VALUES ('61', '38', 'COR', '1', '2026-11-06 09:14:02');
INSERT INTO `scholar_requirement_submissions` (`id`, `scholar_id`, `requirement`, `submitted`, `submitted_at`) VALUES ('62', '38', 'Evaluation Form', '1', '2026-11-06 09:14:02');
INSERT INTO `scholar_requirement_submissions` (`id`, `scholar_id`, `requirement`, `submitted`, `submitted_at`) VALUES ('85', '40', 'Providence evaluation', '1', '2026-11-06 14:10:06');
INSERT INTO `scholar_requirement_submissions` (`id`, `scholar_id`, `requirement`, `submitted`, `submitted_at`) VALUES ('86', '40', 'Certificate of grades', '1', '2026-11-06 14:10:06');
INSERT INTO `scholar_requirement_submissions` (`id`, `scholar_id`, `requirement`, `submitted`, `submitted_at`) VALUES ('87', '40', 'PROVIDENCE profile', '1', '2026-11-06 14:10:06');
INSERT INTO `scholar_requirement_submissions` (`id`, `scholar_id`, `requirement`, `submitted`, `submitted_at`) VALUES ('88', '40', 'Certificate of enrollment /RF', '1', '2026-11-06 14:10:06');
INSERT INTO `scholar_requirement_submissions` (`id`, `scholar_id`, `requirement`, `submitted`, `submitted_at`) VALUES ('89', '40', 'Statement of Account(Private)', '1', '2026-11-06 14:10:06');
INSERT INTO `scholar_requirement_submissions` (`id`, `scholar_id`, `requirement`, `submitted`, `submitted_at`) VALUES ('90', '40', 'Parish Involvement', '1', '2026-11-06 14:10:06');
INSERT INTO `scholar_requirement_submissions` (`id`, `scholar_id`, `requirement`, `submitted`, `submitted_at`) VALUES ('91', '40', 'Social apostolate', '1', '2026-11-06 14:10:06');
INSERT INTO `scholar_requirement_submissions` (`id`, `scholar_id`, `requirement`, `submitted`, `submitted_at`) VALUES ('92', '40', 'Formation index card', '1', '2026-11-06 14:10:06');
INSERT INTO `scholar_requirement_submissions` (`id`, `scholar_id`, `requirement`, `submitted`, `submitted_at`) VALUES ('95', '39', 'Parish Involvement', '1', '2026-12-13 16:56:21');
INSERT INTO `scholar_requirement_submissions` (`id`, `scholar_id`, `requirement`, `submitted`, `submitted_at`) VALUES ('96', '28', 'Certificate of Enrollment', '1', '2026-12-13 16:57:34');
INSERT INTO `scholar_requirement_submissions` (`id`, `scholar_id`, `requirement`, `submitted`, `submitted_at`) VALUES ('97', '16', 'Certificate Of Enrollemnt', '1', '2026-12-13 18:33:52');
INSERT INTO `scholar_requirement_submissions` (`id`, `scholar_id`, `requirement`, `submitted`, `submitted_at`) VALUES ('98', '12', 'Grades', '1', '2026-12-13 18:44:46');
INSERT INTO `scholar_requirement_submissions` (`id`, `scholar_id`, `requirement`, `submitted`, `submitted_at`) VALUES ('99', '12', 'Evaluation Form', '1', '2026-12-13 18:44:46');
INSERT INTO `scholar_requirement_submissions` (`id`, `scholar_id`, `requirement`, `submitted`, `submitted_at`) VALUES ('100', '12', 'NON TES', '1', '2026-12-13 18:44:46');
INSERT INTO `scholar_requirement_submissions` (`id`, `scholar_id`, `requirement`, `submitted`, `submitted_at`) VALUES ('101', '12', 'Parent/Student Indigency', '1', '2026-12-13 18:44:46');
INSERT INTO `scholar_requirement_submissions` (`id`, `scholar_id`, `requirement`, `submitted`, `submitted_at`) VALUES ('102', '12', 'Scholarship Application Form', '1', '2026-12-13 18:44:46');
INSERT INTO `scholar_requirement_submissions` (`id`, `scholar_id`, `requirement`, `submitted`, `submitted_at`) VALUES ('103', '12', 'COR', '1', '2026-12-13 18:44:46');
INSERT INTO `scholar_requirement_submissions` (`id`, `scholar_id`, `requirement`, `submitted`, `submitted_at`) VALUES ('104', '12', 'Certificate of Enrollment', '1', '2026-12-13 18:44:46');
INSERT INTO `scholar_requirement_submissions` (`id`, `scholar_id`, `requirement`, `submitted`, `submitted_at`) VALUES ('105', '12', 'Statement of Account', '1', '2026-12-13 18:44:46');
INSERT INTO `scholar_requirement_submissions` (`id`, `scholar_id`, `requirement`, `submitted`, `submitted_at`) VALUES ('106', '12', 'Parish Involvement Index Card', '1', '2026-12-13 18:44:46');
INSERT INTO `scholar_requirement_submissions` (`id`, `scholar_id`, `requirement`, `submitted`, `submitted_at`) VALUES ('107', '12', 'Social Apostolate Index card', '1', '2026-12-13 18:44:46');
INSERT INTO `scholar_requirement_submissions` (`id`, `scholar_id`, `requirement`, `submitted`, `submitted_at`) VALUES ('108', '12', 'Good moral', '1', '2026-12-13 18:44:46');
INSERT INTO `scholar_requirement_submissions` (`id`, `scholar_id`, `requirement`, `submitted`, `submitted_at`) VALUES ('109', '12', 'Formation Index card', '1', '2026-12-13 18:44:46');

-- Table: scholar_type_requirements
DROP TABLE IF EXISTS `scholar_type_requirements`;
CREATE TABLE `scholar_type_requirements` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `scholar_type_id` int(11) NOT NULL,
  `requirement` varchar(255) NOT NULL,
  `category` varchar(100) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `scholar_type_id` (`scholar_type_id`),
  CONSTRAINT `scholar_type_requirements_ibfk_1` FOREIGN KEY (`scholar_type_id`) REFERENCES `scholar_types` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=218 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
INSERT INTO `scholar_type_requirements` (`id`, `scholar_type_id`, `requirement`, `category`) VALUES ('135', '28', 'Scholarship Application Form', 'Documents');
INSERT INTO `scholar_type_requirements` (`id`, `scholar_type_id`, `requirement`, `category`) VALUES ('136', '28', 'Parish Involvement Index Card', 'Other');
INSERT INTO `scholar_type_requirements` (`id`, `scholar_type_id`, `requirement`, `category`) VALUES ('137', '28', 'Social Apostolate Index card', 'Other');
INSERT INTO `scholar_type_requirements` (`id`, `scholar_type_id`, `requirement`, `category`) VALUES ('138', '28', 'COR', 'Documents');
INSERT INTO `scholar_type_requirements` (`id`, `scholar_type_id`, `requirement`, `category`) VALUES ('139', '28', 'Good moral', 'Other');
INSERT INTO `scholar_type_requirements` (`id`, `scholar_type_id`, `requirement`, `category`) VALUES ('140', '28', 'Grades', 'Academic');
INSERT INTO `scholar_type_requirements` (`id`, `scholar_type_id`, `requirement`, `category`) VALUES ('141', '28', 'Certificate of Enrollment', 'Documents');
INSERT INTO `scholar_type_requirements` (`id`, `scholar_type_id`, `requirement`, `category`) VALUES ('142', '28', 'Statement of Account', 'Documents');
INSERT INTO `scholar_type_requirements` (`id`, `scholar_type_id`, `requirement`, `category`) VALUES ('143', '28', 'Formation Index card', 'Other');
INSERT INTO `scholar_type_requirements` (`id`, `scholar_type_id`, `requirement`, `category`) VALUES ('144', '28', 'Evaluation Form', 'Academic');
INSERT INTO `scholar_type_requirements` (`id`, `scholar_type_id`, `requirement`, `category`) VALUES ('145', '28', 'NON TES', 'Academic');
INSERT INTO `scholar_type_requirements` (`id`, `scholar_type_id`, `requirement`, `category`) VALUES ('146', '28', 'Parent/Student Indigency', 'Academic');
INSERT INTO `scholar_type_requirements` (`id`, `scholar_type_id`, `requirement`, `category`) VALUES ('178', '30', 'PROVIDENCE profile', 'Documents');
INSERT INTO `scholar_type_requirements` (`id`, `scholar_type_id`, `requirement`, `category`) VALUES ('179', '30', 'Providence evaluation', 'Academic');
INSERT INTO `scholar_type_requirements` (`id`, `scholar_type_id`, `requirement`, `category`) VALUES ('180', '30', 'Certificate of grades', 'Academic');
INSERT INTO `scholar_type_requirements` (`id`, `scholar_type_id`, `requirement`, `category`) VALUES ('181', '30', 'Certificate of enrollment /RF', 'Documents');
INSERT INTO `scholar_type_requirements` (`id`, `scholar_type_id`, `requirement`, `category`) VALUES ('182', '30', 'Statement of Account(Private)', 'Documents');
INSERT INTO `scholar_type_requirements` (`id`, `scholar_type_id`, `requirement`, `category`) VALUES ('183', '30', 'Parish Involvement', 'Other');
INSERT INTO `scholar_type_requirements` (`id`, `scholar_type_id`, `requirement`, `category`) VALUES ('184', '30', 'Social apostolate', 'Other');
INSERT INTO `scholar_type_requirements` (`id`, `scholar_type_id`, `requirement`, `category`) VALUES ('185', '30', 'Formation index card', 'Other');
INSERT INTO `scholar_type_requirements` (`id`, `scholar_type_id`, `requirement`, `category`) VALUES ('208', '26', 'Evaluation Form', 'Academic');
INSERT INTO `scholar_type_requirements` (`id`, `scholar_type_id`, `requirement`, `category`) VALUES ('209', '26', 'Certificate of Grades', 'Academic');
INSERT INTO `scholar_type_requirements` (`id`, `scholar_type_id`, `requirement`, `category`) VALUES ('210', '26', 'Certificate Of Enrollment', 'Documents');
INSERT INTO `scholar_type_requirements` (`id`, `scholar_type_id`, `requirement`, `category`) VALUES ('211', '26', 'Certificate Of Non-Tes', 'Academic');
INSERT INTO `scholar_type_requirements` (`id`, `scholar_type_id`, `requirement`, `category`) VALUES ('212', '26', 'Parent/Student Indigency', 'Academic');
INSERT INTO `scholar_type_requirements` (`id`, `scholar_type_id`, `requirement`, `category`) VALUES ('213', '26', 'Parish Involvement', 'Other');
INSERT INTO `scholar_type_requirements` (`id`, `scholar_type_id`, `requirement`, `category`) VALUES ('214', '26', 'Social Apostolate', 'Other');
INSERT INTO `scholar_type_requirements` (`id`, `scholar_type_id`, `requirement`, `category`) VALUES ('215', '26', 'Formation Index Card', 'Other');
INSERT INTO `scholar_type_requirements` (`id`, `scholar_type_id`, `requirement`, `category`) VALUES ('216', '26', 'YSLs Profile', 'Other');
INSERT INTO `scholar_type_requirements` (`id`, `scholar_type_id`, `requirement`, `category`) VALUES ('217', '36', 'Certificate Of Enrollemnt', 'Other');

-- Table: scholar_types
DROP TABLE IF EXISTS `scholar_types`;
CREATE TABLE `scholar_types` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `brand_id` int(11) DEFAULT NULL,
  `name` varchar(150) NOT NULL,
  `description` text DEFAULT NULL,
  `grant_type` varchar(100) DEFAULT NULL,
  `grant_amount` decimal(12,2) DEFAULT 0.00,
  `year` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_type_name_year_brand` (`name`,`year`,`brand_id`)
) ENGINE=InnoDB AUTO_INCREMENT=37 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
INSERT INTO `scholar_types` (`id`, `brand_id`, `name`, `description`, `grant_type`, `grant_amount`, `year`, `created_at`, `updated_at`) VALUES ('26', '1', 'Providence', 'Supported by  pledgers/donors\r\nScholars from public schools only\r\nCovers monthly allowance \r\nNot more than 2,000 pesos monthly', '', '2000.00', '2026', '2026-11-03 11:14:52', '2026-11-05 10:55:11');
INSERT INTO `scholar_types` (`id`, `brand_id`, `name`, `description`, `grant_type`, `grant_amount`, `year`, `created_at`, `updated_at`) VALUES ('28', '1', 'AY Foundation', 'Supported by AY Foundation\r\nPreferred private schools\r\nCovers  tuition fee of not more than 18,500, Per semester but without monthly allowance.', '', '18500.00', '2026', '2026-11-03 11:58:13', '2026-11-05 11:01:35');
INSERT INTO `scholar_types` (`id`, `brand_id`, `name`, `description`, `grant_type`, `grant_amount`, `year`, `created_at`, `updated_at`) VALUES ('30', '1', 'Individual', 'Supported by individual benefactor\r\nCovers  tuition fee of not more than 15,000\r\nPer semester and monthly allowance', '', '15000.00', '2026', '2026-11-03 11:58:13', '2026-11-05 11:01:05');
INSERT INTO `scholar_types` (`id`, `brand_id`, `name`, `description`, `grant_type`, `grant_amount`, `year`, `created_at`, `updated_at`) VALUES ('36', '1', 'Bishop Scholarship', 'ahbslasgdajdaduagdc', '', '20000.00', '2026', '2026-12-13 18:31:49', '2026-12-13 18:31:49');

-- Table: scholars
DROP TABLE IF EXISTS `scholars`;
CREATE TABLE `scholars` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `brand_id` int(11) DEFAULT NULL,
  `name` varchar(100) NOT NULL,
  `age` int(11) NOT NULL,
  `gender` enum('Male','Female','Other') NOT NULL,
  `contact` varchar(50) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `school` varchar(150) NOT NULL,
  `program` varchar(150) DEFAULT NULL,
  `scholar_type` varchar(100) DEFAULT NULL,
  `year_level` varchar(50) NOT NULL,
  `gpa` decimal(3,2) DEFAULT NULL,
  `status` varchar(50) NOT NULL DEFAULT 'Active',
  `parish` varchar(150) DEFAULT NULL,
  `birthday` date DEFAULT NULL,
  `guardian_name` varchar(150) DEFAULT NULL,
  `email` varchar(150) DEFAULT NULL,
  `remarks` text DEFAULT NULL,
  `photo` varchar(500) DEFAULT NULL,
  `year` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `semester` varchar(50) DEFAULT '1st Semester',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=44 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
INSERT INTO `scholars` (`id`, `brand_id`, `name`, `age`, `gender`, `contact`, `address`, `school`, `program`, `scholar_type`, `year_level`, `gpa`, `status`, `parish`, `birthday`, `guardian_name`, `email`, `remarks`, `photo`, `year`, `created_at`, `updated_at`, `semester`) VALUES ('2', '1', 'Marinelle Www Dd', '22', 'Male', '09009878979', 'Narra', 'Kabankalan Catholic College', 'BSIT', 'AY Foundation', '3rd Year', '9.99', 'Graduated', 'Santo Niño Shrine - Kabankalan', '2004-04-06', 'Merriu', 'meri@gmail.com', '', '../uploads/scholars/6a226f9a5ee67_1780641690.jpg', '2026', '2026-06-04 08:36:02', '2026-11-09 12:59:50', '1st Semester');
INSERT INTO `scholars` (`id`, `brand_id`, `name`, `age`, `gender`, `contact`, `address`, `school`, `program`, `scholar_type`, `year_level`, `gpa`, `status`, `parish`, `birthday`, `guardian_name`, `email`, `remarks`, `photo`, `year`, `created_at`, `updated_at`, `semester`) VALUES ('4', '1', 'Taguba Jaine Myca', '21', 'Female', '0999098763', 'CAUAYAN', 'Kabankalan Catholic College', 'BSIT', 'AY Foundation', '3rd Year', '9.99', 'New', 'Santo Niño Shrine - Kabankalan', '2004-04-06', 'Merriu', 'meri@gmail.com', '', '../uploads/scholars/6a225395d90bb_1780634517.jpg', '2026', '2026-06-04 11:45:31', '2026-11-09 12:59:50', '2nd Semester');
INSERT INTO `scholars` (`id`, `brand_id`, `name`, `age`, `gender`, `contact`, `address`, `school`, `program`, `scholar_type`, `year_level`, `gpa`, `status`, `parish`, `birthday`, `guardian_name`, `email`, `remarks`, `photo`, `year`, `created_at`, `updated_at`, `semester`) VALUES ('5', '1', 'Aiah', '24', 'Female', '09900098989', 'Cauayan', 'Southland', 'BSHM', NULL, '4th Year', '1.00', 'Active', 'Santo Niño Shrine - Kabankalan', '2002-11-27', 'Myrna', 'aiah@gmail.com', '', '../uploads/scholars/6a22c84eeef82_1780664398.jpg', '2027', '2026-06-05 06:12:44', '2026-11-09 12:59:50', '1st Semester');
INSERT INTO `scholars` (`id`, `brand_id`, `name`, `age`, `gender`, `contact`, `address`, `school`, `program`, `scholar_type`, `year_level`, `gpa`, `status`, `parish`, `birthday`, `guardian_name`, `email`, `remarks`, `photo`, `year`, `created_at`, `updated_at`, `semester`) VALUES ('6', '1', 'justine', '23', 'Male', '09481042568', 'St.Alambijod, Brgy Calubang, Ilog, Negros Occidental', 'Kabankalan', 'BSIT', NULL, '3rd Year', '1.00', 'Active', 'Santo Niño Shrine - Kabankalan', '2002-11-27', 'Myrna', 'aiah@gmail.com', '', NULL, '2027', '2026-06-05 09:28:46', '2026-11-09 12:59:50', '1st Semester');
INSERT INTO `scholars` (`id`, `brand_id`, `name`, `age`, `gender`, `contact`, `address`, `school`, `program`, `scholar_type`, `year_level`, `gpa`, `status`, `parish`, `birthday`, `guardian_name`, `email`, `remarks`, `photo`, `year`, `created_at`, `updated_at`, `semester`) VALUES ('8', '1', 'Mari Helen Juan', '23', 'Female', '09009898767', 'Goce', 'Kabankalan Catholic College', 'BSBA', 'AY Foundation', '4th Year', '3.00', 'Graduated', '', '2001-05-07', 'Rosa', 'helen@gmail.com', '', '../uploads/scholars/6a22c778be969_1780664184.png', '2026', '2026-06-05 13:37:54', '2026-11-03 11:58:13', '1st Semester');
INSERT INTO `scholars` (`id`, `brand_id`, `name`, `age`, `gender`, `contact`, `address`, `school`, `program`, `scholar_type`, `year_level`, `gpa`, `status`, `parish`, `birthday`, `guardian_name`, `email`, `remarks`, `photo`, `year`, `created_at`, `updated_at`, `semester`) VALUES ('12', '1', 'Jaine Myca Garcia', '21', 'Female', '0999098763', 'CAUAYAN', 'Kabankalan Catholic College', 'BSIT', 'AY Foundation', '2nd Year', '9.99', 'Active', 'St. Francis Borgia Parish - Isio', '2026-06-06', 'Merriu', 'helen@gmail.com', '', '../uploads/scholars/6a23c67b37e94_1780729467.jpg', '2026', '2026-06-06 15:04:27', '2026-12-13 18:44:46', '2nd Semester');
INSERT INTO `scholars` (`id`, `brand_id`, `name`, `age`, `gender`, `contact`, `address`, `school`, `program`, `scholar_type`, `year_level`, `gpa`, `status`, `parish`, `birthday`, `guardian_name`, `email`, `remarks`, `photo`, `year`, `created_at`, `updated_at`, `semester`) VALUES ('13', '1', 'Jaine', '21', 'Female', '0999098763', 'CAUAYAN', 'Kabankalan Catholic College', 'BSIT', 'Individual', '2nd Year', '9.99', 'Active', 'Immaculate Conception-Narra', '2026-06-06', 'Merriu', 'jaie@gmail.com', '', '../uploads/scholars/6a23c6d5ee8c6_1780729557.jpg', '2025', '2026-06-06 15:05:57', '2026-08-25 19:58:33', '1st Semester');
INSERT INTO `scholars` (`id`, `brand_id`, `name`, `age`, `gender`, `contact`, `address`, `school`, `program`, `scholar_type`, `year_level`, `gpa`, `status`, `parish`, `birthday`, `guardian_name`, `email`, `remarks`, `photo`, `year`, `created_at`, `updated_at`, `semester`) VALUES ('14', '1', 'Juan Dela Cruz', '24', 'Male', '09000987678', 'Cauyan, Negros Occidental', 'Kabankalan Catholic College', 'BSIT', 'AY Foundation', '3rd Year', '1.00', 'Active', 'Immaculate Conception-Narra', NULL, 'Merriu', 'meri@gmail.com', 'Very Good', '../uploads/scholars/6a23d73aab7f2_1780733754.png', '2026', '2026-06-06 16:15:54', '2026-11-03 11:58:13', '1st Semester');
INSERT INTO `scholars` (`id`, `brand_id`, `name`, `age`, `gender`, `contact`, `address`, `school`, `program`, `scholar_type`, `year_level`, `gpa`, `status`, `parish`, `birthday`, `guardian_name`, `email`, `remarks`, `photo`, `year`, `created_at`, `updated_at`, `semester`) VALUES ('15', '1', 'Moira Garcia Dela Torre', '24', 'Female', '098765776876', 'Himamaylan', 'Kabankalan Catholic College', 'BSIT', 'Providence', '1st Year', '9.10', 'Graduated', 'St. Francis Borgia Parish - Isio', '2004-04-06', 'Maria Marie', 'moira3@gmail.com', '', '../uploads/scholars/6a85161250e54_1787106834.png', '2026', '2026-08-19 10:33:54', '2026-09-30 16:57:21', '1st Semester');
INSERT INTO `scholars` (`id`, `brand_id`, `name`, `age`, `gender`, `contact`, `address`, `school`, `program`, `scholar_type`, `year_level`, `gpa`, `status`, `parish`, `birthday`, `guardian_name`, `email`, `remarks`, `photo`, `year`, `created_at`, `updated_at`, `semester`) VALUES ('16', '1', 'Juan Garcia Meriooo', '21', 'Male', '097875435567', '', 'Southland', 'BSTM', 'Bishop Scholarship', '2nd Year', '1.70', 'Active', 'St. Francis Borgia Parish - Isio', '2005-09-08', 'Maruiaaa', 'maria@gmail.com', '', '../uploads/scholars/6a8d4f8c1cf5a_1787645836.png', '2026', '2026-08-25 16:17:16', '2026-12-13 18:33:52', '1st Semester');
INSERT INTO `scholars` (`id`, `brand_id`, `name`, `age`, `gender`, `contact`, `address`, `school`, `program`, `scholar_type`, `year_level`, `gpa`, `status`, `parish`, `birthday`, `guardian_name`, `email`, `remarks`, `photo`, `year`, `created_at`, `updated_at`, `semester`) VALUES ('17', '1', 'Mariel Causapin Libre', '20', 'Female', '0998987656', 'Yao-Yao', 'Kabankalan Catholic College', 'BSIT', 'AY Foundation', '3rd Year', '1.09', 'Active', 'Immaculate Conception-Narra', '2006-04-04', 'Marinelle', 'mariel@gmail.com', '', '../uploads/scholars/6a8fa184c66ea_1787797892.png', '2026', '2026-08-27 10:31:32', '2026-11-03 11:58:13', '1st Semester');
INSERT INTO `scholars` (`id`, `brand_id`, `name`, `age`, `gender`, `contact`, `address`, `school`, `program`, `scholar_type`, `year_level`, `gpa`, `status`, `parish`, `birthday`, `guardian_name`, `email`, `remarks`, `photo`, `year`, `created_at`, `updated_at`, `semester`) VALUES ('24', '1', 'Posadass Jade Mario', '22', 'Female', '09889876563', '', 'Kabankalan Catholic College', 'BSHM', 'Individual', '2nd Year', '1.90', 'Active', 'St. Francis Borgia Parish - Isio', '2026-09-28', 'Mariee', 'marinelle2@gmail.com', '', '../uploads/scholars/6ab9d94d25add_1790564685.jpg', '2026', '2026-09-29 12:18:59', '2026-09-29 12:18:59', '1st Semester');
INSERT INTO `scholars` (`id`, `brand_id`, `name`, `age`, `gender`, `contact`, `address`, `school`, `program`, `scholar_type`, `year_level`, `gpa`, `status`, `parish`, `birthday`, `guardian_name`, `email`, `remarks`, `photo`, `year`, `created_at`, `updated_at`, `semester`) VALUES ('25', '1', 'Valdeviezo Gicos Kobe John', '23', 'Male', '09098711905', 'sa balay', 'Kabankalan Catholic College', 'BSIT', 'Individual', '1st Year', '9.99', 'New', 'St. Francis Borgia Parish - Isio', '2003-09-01', 'Si MAMA', 'koykoy@gmail.com', '', '../uploads/scholars/6ad1d7423d8db_1792137026.jpg', '2026', '2026-10-16 15:50:26', '2026-10-24 07:44:52', '2nd Semester');
INSERT INTO `scholars` (`id`, `brand_id`, `name`, `age`, `gender`, `contact`, `address`, `school`, `program`, `scholar_type`, `year_level`, `gpa`, `status`, `parish`, `birthday`, `guardian_name`, `email`, `remarks`, `photo`, `year`, `created_at`, `updated_at`, `semester`) VALUES ('28', '1', 'R. Prado Jullian Jone', '21', 'Male', '09988767541', 'Tuyom', 'Southland', 'BSTM', 'AY Foundation', '1st Year', '9.99', 'New', 'St. Francis Borgia Parish - Isio', '2003-07-09', 'Marry Grace', 'jullian@gmail.com', '', '../uploads/scholars/6ad43205b6ce6_1792291333.png', '2026', '2026-10-18 10:42:13', '2026-12-13 16:57:34', '2nd Semester');
INSERT INTO `scholars` (`id`, `brand_id`, `name`, `age`, `gender`, `contact`, `address`, `school`, `program`, `scholar_type`, `year_level`, `gpa`, `status`, `parish`, `birthday`, `guardian_name`, `email`, `remarks`, `photo`, `year`, `created_at`, `updated_at`, `semester`) VALUES ('38', '1', 'posadas marinellle magada', '21', 'Female', '0999878776', 'Kabankalan', 'Kabankalan Catholic College', 'bsit', 'Providence', '1st Year', '1.90', 'New', 'St. Francis Borgia Parish - Isio', '2026-10-08', 'gina m.posadas', 'mari@gmail.com', '', '../uploads/scholars/6ac744bb1bdba_1791444155.jpg', '2026', '2026-11-06 09:14:02', '2026-11-06 09:14:02', '1st Semester');
INSERT INTO `scholars` (`id`, `brand_id`, `name`, `age`, `gender`, `contact`, `address`, `school`, `program`, `scholar_type`, `year_level`, `gpa`, `status`, `parish`, `birthday`, `guardian_name`, `email`, `remarks`, `photo`, `year`, `created_at`, `updated_at`, `semester`) VALUES ('39', '1', 'April Garcia Alilain', '21', 'Female', '09998987799', 'Camalanda-an Negros Occidental', 'Kabankalan Catholic College', 'BSP', 'Individual', '4th Year', '9.99', 'New', 'Immaculate Conception-Narra', '2005-04-10', 'Rejina Garcia Alilain (Mother)', 'april@gmail.com', '', '../uploads/scholars/6aed4d48cf295_1793936712.jpg', '2026', '2026-11-06 11:45:22', '2026-12-13 16:56:21', '1st Semester');
INSERT INTO `scholars` (`id`, `brand_id`, `name`, `age`, `gender`, `contact`, `address`, `school`, `program`, `scholar_type`, `year_level`, `gpa`, `status`, `parish`, `birthday`, `guardian_name`, `email`, `remarks`, `photo`, `year`, `created_at`, `updated_at`, `semester`) VALUES ('40', '1', 'Opsimar Ricalyn Melchor', '22', 'Female', '09898767654', 'Isio Cauayan Negros Occidwntal', 'Kabankalan Catholic College', 'BSED SCIE', 'Individual', '4th Year', '9.99', 'New', 'St. Francis Borgia Parish - Isio', '2004-02-05', 'Amy Gallos (Mother)', 'ricalyn@gmail.com', '', '../uploads/scholars/6aed6f0115309_1793945345.jpg', '2026', '2026-11-06 14:10:06', '2026-11-06 14:10:06', '1st Semester');

-- Table: settings
DROP TABLE IF EXISTS `settings`;
CREATE TABLE `settings` (
  `setting_key` varchar(64) NOT NULL,
  `setting_value` text DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
INSERT INTO `settings` (`setting_key`, `setting_value`, `updated_at`) VALUES ('academic_year_end', '', '2026-10-19 21:51:44');
INSERT INTO `settings` (`setting_key`, `setting_value`, `updated_at`) VALUES ('academic_year_start', '', '2026-10-19 21:51:44');
INSERT INTO `settings` (`setting_key`, `setting_value`, `updated_at`) VALUES ('accent_color', '#10b981', '2026-08-04 21:09:51');
INSERT INTO `settings` (`setting_key`, `setting_value`, `updated_at`) VALUES ('backup_last_result', 'success', '2026-11-21 11:02:18');
INSERT INTO `settings` (`setting_key`, `setting_value`, `updated_at`) VALUES ('backup_last_run', '1797135877', '2026-12-13 12:24:37');
INSERT INTO `settings` (`setting_key`, `setting_value`, `updated_at`) VALUES ('branding_changed_at', '2026-08-19 05:32:07', '2026-08-19 11:32:07');
INSERT INTO `settings` (`setting_key`, `setting_value`, `updated_at`) VALUES ('custom_css', '', '2026-08-04 21:09:51');
INSERT INTO `settings` (`setting_key`, `setting_value`, `updated_at`) VALUES ('favicon_path', 'images/logo.png', '2026-08-04 21:09:51');
INSERT INTO `settings` (`setting_key`, `setting_value`, `updated_at`) VALUES ('footer_text', '', '2026-08-19 13:23:38');
INSERT INTO `settings` (`setting_key`, `setting_value`, `updated_at`) VALUES ('login_heading', '', '2026-08-04 21:09:51');
INSERT INTO `settings` (`setting_key`, `setting_value`, `updated_at`) VALUES ('login_subtitle', '', '2026-08-04 21:09:51');
INSERT INTO `settings` (`setting_key`, `setting_value`, `updated_at`) VALUES ('logo_path', 'images/logo_custom.png', '2026-08-25 16:01:56');
INSERT INTO `settings` (`setting_key`, `setting_value`, `updated_at`) VALUES ('primary_color', '#1b5e20', '2026-10-15 12:12:11');
INSERT INTO `settings` (`setting_key`, `setting_value`, `updated_at`) VALUES ('system_name', 'Caritas', '2026-08-25 21:49:22');
INSERT INTO `settings` (`setting_key`, `setting_value`, `updated_at`) VALUES ('system_tagline', 'Scholarr', '2026-08-25 21:49:22');

-- Table: tuitions
DROP TABLE IF EXISTS `tuitions`;
CREATE TABLE `tuitions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `brand_id` int(11) DEFAULT NULL,
  `scholar_id` int(11) NOT NULL,
  `school_year` varchar(50) NOT NULL,
  `semester` varchar(50) NOT NULL,
  `tuition_fee` decimal(10,2) DEFAULT 0.00,
  `miscellaneous_fee` decimal(10,2) DEFAULT 0.00,
  `total_fee` decimal(10,2) DEFAULT 0.00,
  `amount_paid` decimal(10,2) DEFAULT 0.00,
  `balance` decimal(10,2) DEFAULT 0.00,
  `payment_status` enum('Unpaid','Partial','Paid') DEFAULT 'Unpaid',
  `date_paid` date DEFAULT NULL,
  `remarks` text DEFAULT NULL,
  `payment_method` varchar(20) DEFAULT 'Cash',
  `or_number` varchar(50) DEFAULT NULL,
  `check_number` varchar(50) DEFAULT NULL,
  `check_image` varchar(255) DEFAULT NULL,
  `cash_receipt_image` varchar(255) DEFAULT NULL,
  `year` int(11) NOT NULL,
  `created_by` varchar(50) DEFAULT NULL,
  `updated_by` varchar(50) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=113 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
INSERT INTO `tuitions` (`id`, `brand_id`, `scholar_id`, `school_year`, `semester`, `tuition_fee`, `miscellaneous_fee`, `total_fee`, `amount_paid`, `balance`, `payment_status`, `date_paid`, `remarks`, `payment_method`, `or_number`, `check_number`, `check_image`, `cash_receipt_image`, `year`, `created_by`, `updated_by`, `created_at`, `updated_at`) VALUES ('6', '1', '5', '2027', '1st Semester', '0.00', '0.00', '0.00', '0.00', '0.00', 'Unpaid', NULL, '', 'Cash', NULL, NULL, NULL, NULL, '2027', NULL, NULL, '2026-06-05 06:12:44', '2026-08-25 19:58:33');
INSERT INTO `tuitions` (`id`, `brand_id`, `scholar_id`, `school_year`, `semester`, `tuition_fee`, `miscellaneous_fee`, `total_fee`, `amount_paid`, `balance`, `payment_status`, `date_paid`, `remarks`, `payment_method`, `or_number`, `check_number`, `check_image`, `cash_receipt_image`, `year`, `created_by`, `updated_by`, `created_at`, `updated_at`) VALUES ('7', '1', '6', '2027', '1st Semester', '0.00', '0.00', '0.00', '0.00', '0.00', 'Unpaid', NULL, '', 'Cash', NULL, NULL, NULL, NULL, '2027', NULL, NULL, '2026-06-05 09:28:46', '2026-08-25 19:58:33');
INSERT INTO `tuitions` (`id`, `brand_id`, `scholar_id`, `school_year`, `semester`, `tuition_fee`, `miscellaneous_fee`, `total_fee`, `amount_paid`, `balance`, `payment_status`, `date_paid`, `remarks`, `payment_method`, `or_number`, `check_number`, `check_image`, `cash_receipt_image`, `year`, `created_by`, `updated_by`, `created_at`, `updated_at`) VALUES ('16', '1', '13', '2025', '1st Semester', '0.00', '0.00', '0.00', '0.00', '0.00', 'Unpaid', NULL, '', 'Cash', NULL, NULL, NULL, NULL, '2025', NULL, NULL, '2026-06-06 15:05:57', '2026-08-25 19:58:33');
INSERT INTO `tuitions` (`id`, `brand_id`, `scholar_id`, `school_year`, `semester`, `tuition_fee`, `miscellaneous_fee`, `total_fee`, `amount_paid`, `balance`, `payment_status`, `date_paid`, `remarks`, `payment_method`, `or_number`, `check_number`, `check_image`, `cash_receipt_image`, `year`, `created_by`, `updated_by`, `created_at`, `updated_at`) VALUES ('102', '1', '4', '2026', '1st Semester', '18500.00', '0.00', '18500.00', '18500.00', '0.00', 'Paid', '2026-11-05', '', 'Cash', 'OR-1234', NULL, NULL, 'uploads/receipts/cash4_1793842689_3c9c7d69.jpg', '2026', 'Program Officer', NULL, '2026-11-05 09:38:09', '2026-11-05 09:38:09');
INSERT INTO `tuitions` (`id`, `brand_id`, `scholar_id`, `school_year`, `semester`, `tuition_fee`, `miscellaneous_fee`, `total_fee`, `amount_paid`, `balance`, `payment_status`, `date_paid`, `remarks`, `payment_method`, `or_number`, `check_number`, `check_image`, `cash_receipt_image`, `year`, `created_by`, `updated_by`, `created_at`, `updated_at`) VALUES ('103', '1', '17', '2026', '1st Semester', '18500.00', '0.00', '18500.00', '15500.00', '3000.00', 'Partial', '2026-11-05', '', 'Cash', NULL, NULL, NULL, NULL, '2026', 'Program Officer', NULL, '2026-11-05 12:13:59', '2026-11-05 12:13:59');
INSERT INTO `tuitions` (`id`, `brand_id`, `scholar_id`, `school_year`, `semester`, `tuition_fee`, `miscellaneous_fee`, `total_fee`, `amount_paid`, `balance`, `payment_status`, `date_paid`, `remarks`, `payment_method`, `or_number`, `check_number`, `check_image`, `cash_receipt_image`, `year`, `created_by`, `updated_by`, `created_at`, `updated_at`) VALUES ('104', '1', '4', '2026', '2nd Semester', '18500.00', '0.00', '18500.00', '18000.00', '500.00', 'Partial', '2026-11-05', '', 'Check', 'OR-1234567', '00132456', 'uploads/receipts/check4_1793852382_9c4b2ac9.jpg', 'uploads/receipts/cash4_1793852382_40461383.jpg', '2026', 'Program Officer', NULL, '2026-11-05 12:19:42', '2026-11-05 12:19:42');
INSERT INTO `tuitions` (`id`, `brand_id`, `scholar_id`, `school_year`, `semester`, `tuition_fee`, `miscellaneous_fee`, `total_fee`, `amount_paid`, `balance`, `payment_status`, `date_paid`, `remarks`, `payment_method`, `or_number`, `check_number`, `check_image`, `cash_receipt_image`, `year`, `created_by`, `updated_by`, `created_at`, `updated_at`) VALUES ('105', '1', '38', '2026', '1st Semester', '0.00', '0.00', '0.00', '0.00', '0.00', 'Unpaid', NULL, '', 'Cash', NULL, NULL, NULL, NULL, '2026', NULL, NULL, '2026-11-06 09:14:02', '2026-11-06 09:14:02');
INSERT INTO `tuitions` (`id`, `brand_id`, `scholar_id`, `school_year`, `semester`, `tuition_fee`, `miscellaneous_fee`, `total_fee`, `amount_paid`, `balance`, `payment_status`, `date_paid`, `remarks`, `payment_method`, `or_number`, `check_number`, `check_image`, `cash_receipt_image`, `year`, `created_by`, `updated_by`, `created_at`, `updated_at`) VALUES ('106', '1', '39', '2026', '1st Semester', '0.00', '0.00', '0.00', '0.00', '0.00', 'Unpaid', NULL, '', 'Cash', NULL, NULL, NULL, NULL, '2026', NULL, NULL, '2026-11-06 11:45:22', '2026-11-06 11:45:22');
INSERT INTO `tuitions` (`id`, `brand_id`, `scholar_id`, `school_year`, `semester`, `tuition_fee`, `miscellaneous_fee`, `total_fee`, `amount_paid`, `balance`, `payment_status`, `date_paid`, `remarks`, `payment_method`, `or_number`, `check_number`, `check_image`, `cash_receipt_image`, `year`, `created_by`, `updated_by`, `created_at`, `updated_at`) VALUES ('107', '1', '40', '2026', '1st Semester', '0.00', '0.00', '0.00', '0.00', '0.00', 'Unpaid', NULL, '', 'Cash', NULL, NULL, NULL, NULL, '2026', NULL, NULL, '2026-11-06 14:10:06', '2026-11-06 14:10:06');
INSERT INTO `tuitions` (`id`, `brand_id`, `scholar_id`, `school_year`, `semester`, `tuition_fee`, `miscellaneous_fee`, `total_fee`, `amount_paid`, `balance`, `payment_status`, `date_paid`, `remarks`, `payment_method`, `or_number`, `check_number`, `check_image`, `cash_receipt_image`, `year`, `created_by`, `updated_by`, `created_at`, `updated_at`) VALUES ('108', '1', '39', '2026', '1st Semester', '10000.00', '0.00', '10000.00', '7000.00', '3000.00', 'Partial', '2026-11-09', '', 'Cash', 'OR-123456', NULL, NULL, 'uploads/receipts/cash39_1794200643_54087952.jpg', '2026', 'Program Officer', NULL, '2026-11-09 13:04:03', '2026-11-09 13:04:03');
INSERT INTO `tuitions` (`id`, `brand_id`, `scholar_id`, `school_year`, `semester`, `tuition_fee`, `miscellaneous_fee`, `total_fee`, `amount_paid`, `balance`, `payment_status`, `date_paid`, `remarks`, `payment_method`, `or_number`, `check_number`, `check_image`, `cash_receipt_image`, `year`, `created_by`, `updated_by`, `created_at`, `updated_at`) VALUES ('112', '1', '16', '2026', '1st Semester', '20000.00', '0.00', '20000.00', '13000.00', '7000.00', 'Partial', NULL, '', 'Cash', NULL, NULL, NULL, NULL, '2026', 'Program Officer', NULL, '2026-12-13 18:36:31', '2026-12-13 18:36:31');

SET FOREIGN_KEY_CHECKS = 1;
