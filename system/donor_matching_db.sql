-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Nov 21, 2026 at 07:11 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET FOREIGN_KEY_CHECKS=0;
SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `donor_matching_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `allocations`
--

DROP TABLE IF EXISTS `allocations`;
CREATE TABLE `allocations` (
  `allocation_id` int(11) NOT NULL,
  `donor_id` int(11) NOT NULL,
  `project_id` int(11) NOT NULL,
  `application_id` int(11) NOT NULL,
  `match_score` decimal(5,2) NOT NULL,
  `allocated_amount` decimal(12,2) NOT NULL,
  `allocation_date` date NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'Pending'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `allocations`
--

INSERT INTO `allocations` (`allocation_id`, `donor_id`, `project_id`, `application_id`, `match_score`, `allocated_amount`, `allocation_date`, `status`) VALUES
(1, 1, 1, 1, 88.00, 5000.00, '2026-10-10', 'Confirmed'),
(2, 2, 2, 2, 94.00, 3000.00, '2026-10-28', 'Pending'),
(3, 1, 6, 6, 100.00, 7000.00, '2024-04-02', 'Confirmed'),
(4, 2, 7, 7, 100.00, 6000.00, '2024-03-18', 'Confirmed'),
(5, 3, 8, 8, 80.00, 10000.00, '2024-05-10', 'Confirmed'),
(6, 1, 8, 9, 75.00, 6000.00, '2024-05-20', 'Confirmed'),
(7, 1, 9, 10, 100.00, 9000.00, '2025-04-08', 'Confirmed'),
(8, 2, 10, 11, 100.00, 3500.00, '2025-03-15', 'Confirmed'),
(9, 1, 10, 12, 55.00, 5000.00, '2025-04-15', 'Confirmed'),
(10, 3, 11, 13, 100.00, 14000.00, '2025-05-12', 'Confirmed'),
(11, 2, 12, 14, 60.00, 10000.00, '2025-03-25', 'Confirmed'),
(12, 1, 13, 15, 80.00, 6000.00, '2026-03-20', 'Confirmed');

-- --------------------------------------------------------

--
-- Table structure for table `applications`
--

DROP TABLE IF EXISTS `applications`;
CREATE TABLE `applications` (
  `application_id` int(11) NOT NULL,
  `opportunity_id` int(11) NOT NULL,
  `project_id` int(11) NOT NULL,
  `submitted_date` date NOT NULL,
  `requested_amount` decimal(12,2) NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'Pending'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `applications`
--

INSERT INTO `applications` (`application_id`, `opportunity_id`, `project_id`, `submitted_date`, `requested_amount`, `status`) VALUES
(1, 1, 1, '2026-10-02', 5000.00, 'Approved'),
(2, 2, 2, '2026-10-18', 8000.00, 'Pending'),
(3, 3, 3, '2026-10-25', 12000.00, 'Rejected'),
(4, 1, 4, '2026-11-10', 9500.00, 'Pending'),
(5, 2, 5, '2026-11-12', 6000.00, 'Pending'),
(6, 5, 6, '2024-02-20', 7000.00, 'Approved'),
(7, 6, 7, '2024-02-10', 6000.00, 'Approved'),
(8, 7, 8, '2024-04-12', 10000.00, 'Approved'),
(9, 5, 8, '2024-03-15', 6000.00, 'Approved'),
(10, 8, 9, '2025-03-05', 9000.00, 'Approved'),
(11, 9, 10, '2025-02-10', 3500.00, 'Approved'),
(12, 8, 10, '2025-03-10', 5000.00, 'Approved'),
(13, 10, 11, '2025-04-02', 14000.00, 'Approved'),
(14, 9, 12, '2025-02-20', 10000.00, 'Approved'),
(15, 1, 13, '2026-02-15', 6000.00, 'Approved'),
(16, 6, 12, '2024-02-25', 8000.00, 'Rejected');

-- --------------------------------------------------------

--
-- Table structure for table `disbursements`
--

DROP TABLE IF EXISTS `disbursements`;
CREATE TABLE `disbursements` (
  `allocation_id` int(11) NOT NULL,
  `disbursement_no` int(11) NOT NULL,
  `amount` decimal(12,2) NOT NULL,
  `disbursement_date` date NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'Scheduled'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `disbursements`
--

INSERT INTO `disbursements` (`allocation_id`, `disbursement_no`, `amount`, `disbursement_date`, `status`) VALUES
(1, 1, 2500.00, '2026-10-15', 'Paid'),
(1, 2, 2500.00, '2026-11-15', 'Scheduled'),
(2, 1, 1500.00, '2026-11-01', 'Scheduled'),
(3, 1, 3500.00, '2024-04-20', 'Paid'),
(3, 2, 3500.00, '2024-09-15', 'Paid'),
(4, 1, 3000.00, '2024-04-01', 'Paid'),
(4, 2, 3000.00, '2024-10-05', 'Paid'),
(5, 1, 5000.00, '2024-06-01', 'Paid'),
(5, 2, 5000.00, '2025-01-10', 'Paid'),
(6, 1, 6000.00, '2024-07-15', 'Paid'),
(7, 1, 4500.00, '2025-05-02', 'Paid'),
(7, 2, 4500.00, '2025-11-20', 'Paid'),
(8, 1, 3500.00, '2025-04-01', 'Paid'),
(9, 1, 2500.00, '2025-05-05', 'Paid'),
(9, 2, 2500.00, '2026-01-12', 'Paid'),
(10, 1, 7000.00, '2025-06-01', 'Paid'),
(10, 2, 7000.00, '2026-02-01', 'Paid'),
(11, 1, 5000.00, '2025-04-10', 'Paid'),
(11, 2, 5000.00, '2025-12-01', 'Paid'),
(12, 1, 3000.00, '2026-04-05', 'Paid'),
(12, 2, 3000.00, '2026-12-15', 'Scheduled');

-- --------------------------------------------------------

--
-- Table structure for table `donors`
--

DROP TABLE IF EXISTS `donors`;
CREATE TABLE `donors` (
  `donor_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `donor_name` varchar(100) NOT NULL,
  `donor_type` varchar(50) NOT NULL,
  `focus_country` varchar(60) NOT NULL,
  `target_group` varchar(50) NOT NULL,
  `annual_budget` decimal(12,2) NOT NULL,
  `min_grant` decimal(12,2) NOT NULL,
  `max_grant` decimal(12,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `donors`
--

INSERT INTO `donors` (`donor_id`, `user_id`, `donor_name`, `donor_type`, `focus_country`, `target_group`, `annual_budget`, `min_grant`, `max_grant`) VALUES
(1, 2, 'Global Women Fund', 'Foundation', 'Afghanistan', 'Women', 500000.00, 5000.00, 50000.00),
(2, 3, 'Education for All', 'NGO', 'Bangladesh', 'Girls', 300000.00, 3000.00, 30000.00),
(3, 4, 'Future Skills Agency', 'Government', 'Pakistan', 'Youth', 750000.00, 10000.00, 75000.00);

-- --------------------------------------------------------

--
-- Table structure for table `donor_sdg`
--

DROP TABLE IF EXISTS `donor_sdg`;
CREATE TABLE `donor_sdg` (
  `donor_id` int(11) NOT NULL,
  `sdg_id` int(11) NOT NULL,
  `priority_level` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `donor_sdg`
--

INSERT INTO `donor_sdg` (`donor_id`, `sdg_id`, `priority_level`) VALUES
(1, 4, 3),
(1, 5, 1),
(1, 8, 2),
(2, 4, 1),
(2, 5, 2),
(3, 4, 2),
(3, 8, 1);

-- --------------------------------------------------------

--
-- Table structure for table `funding_opportunities`
--

DROP TABLE IF EXISTS `funding_opportunities`;
CREATE TABLE `funding_opportunities` (
  `opportunity_id` int(11) NOT NULL,
  `donor_id` int(11) NOT NULL,
  `title` varchar(150) NOT NULL,
  `funding_amount` decimal(12,2) NOT NULL,
  `eligibility_criteria` text DEFAULT NULL,
  `deadline` date NOT NULL,
  `target_sector` varchar(60) NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'Open'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `funding_opportunities`
--

INSERT INTO `funding_opportunities` (`opportunity_id`, `donor_id`, `title`, `funding_amount`, `eligibility_criteria`, `deadline`, `target_sector`, `status`) VALUES
(1, 1, 'Women Skills Grant', 50000.00, 'Registered NGOs working with women for at least 2 years.', '2027-06-30', 'Vocational Training', 'Open'),
(2, 2, 'Education for All Fund', 30000.00, 'Organizations running education programs for girls.', '2027-06-30', 'Education', 'Open'),
(3, 3, 'Economic Empowerment Grant', 75000.00, 'Community groups that support women-owned small businesses.', '2026-10-30', 'Small Business', 'Closed'),
(4, 1, 'Women Digital Skills Grant', 20000.00, 'Projects that teach digital and computer skills to women and girls.', '2027-03-31', 'Education', 'Open'),
(5, 1, 'Rural Women Livelihood Grant 2024', 30000.00, 'Local NGOs that help rural women start a small income activity.', '2024-03-31', 'Small Business', 'Closed'),
(6, 2, 'Girls Education Grant 2024', 15000.00, 'Schools and NGOs with programs for girls aged 12-18.', '2024-02-28', 'Education', 'Closed'),
(7, 3, 'Skills for Work 2024', 40000.00, 'Training programs that lead to a job or a small business.', '2024-04-30', 'Vocational Training', 'Closed'),
(8, 1, 'Women Enterprise Fund 2025', 40000.00, 'Projects that help women sell their products and grow a business.', '2025-03-31', 'Small Business', 'Closed'),
(9, 2, 'Learning and Health for Girls 2025', 30000.00, 'Education or health projects for girls and young women.', '2025-02-28', 'Education', 'Closed'),
(10, 3, 'Youth Employment Grant 2025', 40000.00, 'Apprenticeships and job training for young people.', '2025-04-30', 'Vocational Training', 'Closed');

-- --------------------------------------------------------

--
-- Table structure for table `milestones`
--

DROP TABLE IF EXISTS `milestones`;
CREATE TABLE `milestones` (
  `project_id` int(11) NOT NULL,
  `milestone_no` int(11) NOT NULL,
  `description` varchar(200) NOT NULL,
  `due_date` date NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'In Progress'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `milestones`
--

INSERT INTO `milestones` (`project_id`, `milestone_no`, `description`, `due_date`, `status`) VALUES
(1, 1, 'Train the first group of 25 women', '2026-05-30', 'Completed'),
(1, 2, 'Graduation and toolkit handover', '2026-09-30', 'Completed'),
(2, 1, 'Recruit 50 girls', '2026-12-15', 'Completed'),
(2, 2, 'Set up computer lab', '2027-02-01', 'In Progress');

-- --------------------------------------------------------

--
-- Table structure for table `opportunity_sdg`
--

DROP TABLE IF EXISTS `opportunity_sdg`;
CREATE TABLE `opportunity_sdg` (
  `opportunity_id` int(11) NOT NULL,
  `sdg_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `opportunity_sdg`
--

INSERT INTO `opportunity_sdg` (`opportunity_id`, `sdg_id`) VALUES
(1, 5),
(1, 8),
(2, 4),
(3, 5),
(3, 8),
(4, 4),
(4, 5),
(5, 1),
(5, 5),
(6, 4),
(6, 5),
(7, 4),
(7, 8),
(8, 1),
(8, 5),
(8, 8),
(9, 3),
(9, 4),
(9, 5),
(10, 8);

-- --------------------------------------------------------

--
-- Table structure for table `organizations`
--

DROP TABLE IF EXISTS `organizations`;
CREATE TABLE `organizations` (
  `org_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `org_name` varchar(100) NOT NULL,
  `org_type` varchar(50) NOT NULL,
  `country` varchar(60) NOT NULL,
  `registration_no` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `organizations`
--

INSERT INTO `organizations` (`org_id`, `user_id`, `org_name`, `org_type`, `country`, `registration_no`) VALUES
(1, 5, 'Grameen Foundation', 'NGO', 'Afghanistan', 'REG-AF-1001'),
(2, 6, 'Smile Foundation', 'NGO', 'Bangladesh', 'REG-BD-2002'),
(3, 7, 'Hope Bangladesh', 'Community Network', 'Pakistan', 'REG-PK-3003');

-- --------------------------------------------------------

--
-- Table structure for table `outcomes`
--

DROP TABLE IF EXISTS `outcomes`;
CREATE TABLE `outcomes` (
  `project_id` int(11) NOT NULL,
  `outcome_no` int(11) NOT NULL,
  `indicator` varchar(150) NOT NULL,
  `outcome_value` decimal(12,2) NOT NULL,
  `recorded_date` date NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `outcomes`
--

INSERT INTO `outcomes` (`project_id`, `outcome_no`, `indicator`, `outcome_value`, `recorded_date`) VALUES
(1, 1, 'Women trained', 50.00, '2026-10-30'),
(1, 2, 'Women who started earning income', 18.00, '2026-11-02'),
(2, 1, 'Girls enrolled in the course', 35.00, '2026-11-03'),
(6, 1, 'Women who received poultry kits', 40.00, '2024-08-30'),
(6, 2, 'Women earning from egg sales', 31.00, '2024-12-20'),
(7, 1, 'Girls who finished the coding course', 28.00, '2024-11-25'),
(8, 1, 'Shop owners trained', 46.00, '2024-12-15'),
(9, 1, 'Women selling in city markets', 22.00, '2025-12-10'),
(10, 1, 'Girls using the learning tablets', 120.00, '2025-09-01'),
(11, 1, 'Young people placed in jobs', 15.00, '2026-03-30'),
(12, 1, 'Community health workers trained', 25.00, '2025-12-20');

-- --------------------------------------------------------

--
-- Table structure for table `projects`
--

DROP TABLE IF EXISTS `projects`;
CREATE TABLE `projects` (
  `project_id` int(11) NOT NULL,
  `org_id` int(11) NOT NULL,
  `title` varchar(150) NOT NULL,
  `description` text DEFAULT NULL,
  `country` varchar(60) NOT NULL,
  `target_group` varchar(50) NOT NULL,
  `budget_required` decimal(12,2) NOT NULL,
  `status` varchar(30) NOT NULL DEFAULT 'Seeking Funding',
  `start_date` date DEFAULT NULL,
  `end_date` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `projects`
--

INSERT INTO `projects` (`project_id`, `org_id`, `title`, `description`, `country`, `target_group`, `budget_required`, `status`, `start_date`, `end_date`) VALUES
(1, 1, 'Women Tailoring Training', 'Vocational tailoring training so women can start earning an income.', 'Afghanistan', 'Women', 5000.00, 'Funded', '2026-03-01', '2026-09-30'),
(2, 2, 'Girls Digital Literacy', 'Computer and internet skills course for girls in rural schools.', 'Bangladesh', 'Girls', 8000.00, 'Seeking Funding', '2026-12-01', '2027-06-30'),
(3, 3, 'Small Business Starter Kits', 'Starter kits and mentoring for women who open small businesses.', 'Pakistan', 'Women', 12000.00, 'Seeking Funding', '2027-01-15', '2027-08-15'),
(4, 1, 'Women Cooperative Farming', 'A women-led farming cooperative with shared tools and training.', 'Afghanistan', 'Women', 9500.00, 'Seeking Funding', '2027-02-01', '2027-10-31'),
(5, 2, 'Rural Girls Scholarship', 'School fees, books and uniforms so rural girls can finish secondary school.', 'Bangladesh', 'Girls', 6000.00, 'Seeking Funding', '2027-02-01', '2027-12-31'),
(6, 1, 'Women Poultry Farming Kits', 'Chickens, cages and feed for women-headed households, with basic training.', 'Afghanistan', 'Women', 7000.00, 'Funded', '2024-03-01', '2024-12-31'),
(7, 2, 'Girls Coding Club', 'After-school coding classes for girls in two secondary schools.', 'Bangladesh', 'Girls', 6000.00, 'Funded', '2024-02-15', '2024-11-30'),
(8, 3, 'Women Shop Owners Training', 'Bookkeeping and marketing training for women who run small shops.', 'Pakistan', 'Women', 16000.00, 'Funded', '2024-05-01', '2025-01-31'),
(9, 1, 'Handicraft Market Access', 'Helps women artisans sell handicrafts in city markets and online.', 'Afghanistan', 'Women', 9000.00, 'Funded', '2025-04-01', '2025-12-31'),
(10, 2, 'Mobile Learning for Rural Girls', 'Tablets with offline lessons for girls who live far from school.', 'Bangladesh', 'Girls', 8500.00, 'Funded', '2025-03-01', '2026-02-28'),
(11, 3, 'Youth Tailoring Apprenticeship', 'Six-month tailoring apprenticeship for young people in Lahore.', 'Pakistan', 'Youth', 14000.00, 'Funded', '2025-05-15', '2026-03-31'),
(12, 2, 'Women Health Workers Training', 'Trains village women as community health workers.', 'Bangladesh', 'Women', 10000.00, 'Funded', '2025-04-01', '2025-12-31'),
(13, 1, 'Women Bakery Startup Grants', 'Small grants and equipment for women who start a home bakery.', 'Afghanistan', 'Women', 6000.00, 'Funded', '2026-04-01', '2026-12-31');

-- --------------------------------------------------------

--
-- Table structure for table `project_sdg`
--

DROP TABLE IF EXISTS `project_sdg`;
CREATE TABLE `project_sdg` (
  `project_id` int(11) NOT NULL,
  `sdg_id` int(11) NOT NULL,
  `is_primary` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `project_sdg`
--

INSERT INTO `project_sdg` (`project_id`, `sdg_id`, `is_primary`) VALUES
(1, 5, 0),
(1, 8, 1),
(2, 4, 1),
(2, 5, 0),
(3, 5, 0),
(3, 8, 1),
(4, 1, 0),
(4, 5, 1),
(5, 4, 1),
(5, 5, 0),
(6, 1, 0),
(6, 5, 1),
(7, 4, 1),
(7, 5, 0),
(8, 5, 0),
(8, 8, 1),
(9, 1, 0),
(9, 8, 1),
(10, 4, 1),
(10, 5, 0),
(11, 4, 0),
(11, 8, 1),
(12, 3, 1),
(12, 5, 0),
(13, 1, 1),
(13, 5, 0);

-- --------------------------------------------------------

--
-- Table structure for table `reports`
--

DROP TABLE IF EXISTS `reports`;
CREATE TABLE `reports` (
  `report_id` int(11) NOT NULL,
  `generated_by` int(11) NOT NULL,
  `report_type` varchar(50) NOT NULL,
  `period_start` date DEFAULT NULL,
  `period_end` date DEFAULT NULL,
  `generated_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `reports`
--

INSERT INTO `reports` (`report_id`, `generated_by`, `report_type`, `period_start`, `period_end`, `generated_at`) VALUES
(1, 1, 'Funding by SDG', '2026-01-01', '2026-10-31', '2026-11-05 13:53:02'),
(2, 1, 'Donor Contributions', '2026-01-01', '2026-10-31', '2026-11-05 13:53:02');

-- --------------------------------------------------------

--
-- Table structure for table `sdg_goals`
--

DROP TABLE IF EXISTS `sdg_goals`;
CREATE TABLE `sdg_goals` (
  `sdg_id` int(11) NOT NULL,
  `goal_number` int(11) NOT NULL,
  `goal_name` varchar(100) NOT NULL,
  `description` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `sdg_goals`
--

INSERT INTO `sdg_goals` (`sdg_id`, `goal_number`, `goal_name`, `description`) VALUES
(1, 1, 'No Poverty', 'End poverty in all its forms everywhere'),
(2, 2, 'Zero Hunger', 'End hunger and improve food security and nutrition'),
(3, 3, 'Good Health and Well-being', 'Ensure healthy lives for all ages'),
(4, 4, 'Quality Education', 'Ensure inclusive and equitable quality education'),
(5, 5, 'Gender Equality', 'Achieve gender equality and empower all women and girls'),
(6, 6, 'Clean Water and Sanitation', 'Ensure access to water and sanitation for all'),
(7, 7, 'Affordable and Clean Energy', 'Ensure access to affordable and clean energy'),
(8, 8, 'Decent Work and Economic Growth', 'Promote inclusive growth, employment and decent work'),
(9, 9, 'Industry, Innovation and Infrastructure', 'Build resilient infrastructure and foster innovation'),
(10, 10, 'Reduced Inequalities', 'Reduce inequality within and among countries'),
(11, 11, 'Sustainable Cities and Communities', 'Make cities safe, resilient and sustainable'),
(12, 12, 'Responsible Consumption and Production', 'Ensure sustainable consumption and production'),
(13, 13, 'Climate Action', 'Take urgent action to combat climate change'),
(14, 14, 'Life Below Water', 'Conserve and sustainably use the oceans and seas'),
(15, 15, 'Life on Land', 'Protect and restore land ecosystems and biodiversity'),
(16, 16, 'Peace, Justice and Strong Institutions', 'Promote peaceful societies and access to justice'),
(17, 17, 'Partnerships for the Goals', 'Strengthen global partnerships for sustainable development');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `user_id` int(11) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('admin','donor','organization') NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`user_id`, `full_name`, `email`, `password_hash`, `role`, `created_at`) VALUES
(1, 'Khurshid Fayzi', 'khurshid.fayzi@auw.edu.bd', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', '2026-11-05 08:43:33'),
(2, 'Ayesha Khan', 'ayesha.khan@globalwomen.org', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'donor', '2026-11-05 08:43:33'),
(3, 'Rahul Sharma', 'rahul.sharma@philanthropy.org', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'donor', '2026-11-05 08:43:33'),
(4, 'Fatema Begum', 'fatema.begum@educationtrust.org', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'donor', '2026-11-05 08:43:33'),
(5, 'Grameen Foundation', 'info@grameenfoundation.org', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'organization', '2026-11-05 08:43:33'),
(6, 'Smile Foundation', 'contact@smilefoundation.org', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'organization', '2026-11-05 08:43:33'),
(7, 'Hope Bangladesh', 'support@hopebangladesh.org', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'organization', '2026-11-05 08:43:33');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `allocations`
--
ALTER TABLE `allocations`
  ADD PRIMARY KEY (`allocation_id`),
  ADD KEY `donor_id` (`donor_id`),
  ADD KEY `project_id` (`project_id`),
  ADD KEY `application_id` (`application_id`);

--
-- Indexes for table `applications`
--
ALTER TABLE `applications`
  ADD PRIMARY KEY (`application_id`),
  ADD KEY `opportunity_id` (`opportunity_id`),
  ADD KEY `project_id` (`project_id`);

--
-- Indexes for table `disbursements`
--
ALTER TABLE `disbursements`
  ADD PRIMARY KEY (`allocation_id`,`disbursement_no`);

--
-- Indexes for table `donors`
--
ALTER TABLE `donors`
  ADD PRIMARY KEY (`donor_id`),
  ADD UNIQUE KEY `user_id` (`user_id`);

--
-- Indexes for table `donor_sdg`
--
ALTER TABLE `donor_sdg`
  ADD PRIMARY KEY (`donor_id`,`sdg_id`),
  ADD KEY `sdg_id` (`sdg_id`);

--
-- Indexes for table `funding_opportunities`
--
ALTER TABLE `funding_opportunities`
  ADD PRIMARY KEY (`opportunity_id`),
  ADD KEY `donor_id` (`donor_id`);

--
-- Indexes for table `milestones`
--
ALTER TABLE `milestones`
  ADD PRIMARY KEY (`project_id`,`milestone_no`);

--
-- Indexes for table `opportunity_sdg`
--
ALTER TABLE `opportunity_sdg`
  ADD PRIMARY KEY (`opportunity_id`,`sdg_id`),
  ADD KEY `sdg_id` (`sdg_id`);

--
-- Indexes for table `organizations`
--
ALTER TABLE `organizations`
  ADD PRIMARY KEY (`org_id`),
  ADD UNIQUE KEY `user_id` (`user_id`);

--
-- Indexes for table `outcomes`
--
ALTER TABLE `outcomes`
  ADD PRIMARY KEY (`project_id`,`outcome_no`);

--
-- Indexes for table `projects`
--
ALTER TABLE `projects`
  ADD PRIMARY KEY (`project_id`),
  ADD KEY `org_id` (`org_id`);

--
-- Indexes for table `project_sdg`
--
ALTER TABLE `project_sdg`
  ADD PRIMARY KEY (`project_id`,`sdg_id`),
  ADD KEY `sdg_id` (`sdg_id`);

--
-- Indexes for table `reports`
--
ALTER TABLE `reports`
  ADD PRIMARY KEY (`report_id`),
  ADD KEY `generated_by` (`generated_by`);

--
-- Indexes for table `sdg_goals`
--
ALTER TABLE `sdg_goals`
  ADD PRIMARY KEY (`sdg_id`),
  ADD UNIQUE KEY `goal_number` (`goal_number`);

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
-- AUTO_INCREMENT for table `allocations`
--
ALTER TABLE `allocations`
  MODIFY `allocation_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `applications`
--
ALTER TABLE `applications`
  MODIFY `application_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT for table `donors`
--
ALTER TABLE `donors`
  MODIFY `donor_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `funding_opportunities`
--
ALTER TABLE `funding_opportunities`
  MODIFY `opportunity_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `organizations`
--
ALTER TABLE `organizations`
  MODIFY `org_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `projects`
--
ALTER TABLE `projects`
  MODIFY `project_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `reports`
--
ALTER TABLE `reports`
  MODIFY `report_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `sdg_goals`
--
ALTER TABLE `sdg_goals`
  MODIFY `sdg_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `allocations`
--
ALTER TABLE `allocations`
  ADD CONSTRAINT `allocations_ibfk_1` FOREIGN KEY (`donor_id`) REFERENCES `donors` (`donor_id`),
  ADD CONSTRAINT `allocations_ibfk_2` FOREIGN KEY (`project_id`) REFERENCES `projects` (`project_id`),
  ADD CONSTRAINT `allocations_ibfk_3` FOREIGN KEY (`application_id`) REFERENCES `applications` (`application_id`) ON DELETE CASCADE;

--
-- Constraints for table `applications`
--
ALTER TABLE `applications`
  ADD CONSTRAINT `applications_ibfk_1` FOREIGN KEY (`opportunity_id`) REFERENCES `funding_opportunities` (`opportunity_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `applications_ibfk_2` FOREIGN KEY (`project_id`) REFERENCES `projects` (`project_id`) ON DELETE CASCADE;

--
-- Constraints for table `disbursements`
--
ALTER TABLE `disbursements`
  ADD CONSTRAINT `disbursements_ibfk_1` FOREIGN KEY (`allocation_id`) REFERENCES `allocations` (`allocation_id`) ON DELETE CASCADE;

--
-- Constraints for table `donors`
--
ALTER TABLE `donors`
  ADD CONSTRAINT `donors_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- Constraints for table `donor_sdg`
--
ALTER TABLE `donor_sdg`
  ADD CONSTRAINT `donor_sdg_ibfk_1` FOREIGN KEY (`donor_id`) REFERENCES `donors` (`donor_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `donor_sdg_ibfk_2` FOREIGN KEY (`sdg_id`) REFERENCES `sdg_goals` (`sdg_id`);

--
-- Constraints for table `funding_opportunities`
--
ALTER TABLE `funding_opportunities`
  ADD CONSTRAINT `funding_opportunities_ibfk_1` FOREIGN KEY (`donor_id`) REFERENCES `donors` (`donor_id`) ON DELETE CASCADE;

--
-- Constraints for table `milestones`
--
ALTER TABLE `milestones`
  ADD CONSTRAINT `milestones_ibfk_1` FOREIGN KEY (`project_id`) REFERENCES `projects` (`project_id`) ON DELETE CASCADE;

--
-- Constraints for table `opportunity_sdg`
--
ALTER TABLE `opportunity_sdg`
  ADD CONSTRAINT `opportunity_sdg_ibfk_1` FOREIGN KEY (`opportunity_id`) REFERENCES `funding_opportunities` (`opportunity_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `opportunity_sdg_ibfk_2` FOREIGN KEY (`sdg_id`) REFERENCES `sdg_goals` (`sdg_id`);

--
-- Constraints for table `organizations`
--
ALTER TABLE `organizations`
  ADD CONSTRAINT `organizations_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- Constraints for table `outcomes`
--
ALTER TABLE `outcomes`
  ADD CONSTRAINT `outcomes_ibfk_1` FOREIGN KEY (`project_id`) REFERENCES `projects` (`project_id`) ON DELETE CASCADE;

--
-- Constraints for table `projects`
--
ALTER TABLE `projects`
  ADD CONSTRAINT `projects_ibfk_1` FOREIGN KEY (`org_id`) REFERENCES `organizations` (`org_id`) ON DELETE CASCADE;

--
-- Constraints for table `project_sdg`
--
ALTER TABLE `project_sdg`
  ADD CONSTRAINT `project_sdg_ibfk_1` FOREIGN KEY (`project_id`) REFERENCES `projects` (`project_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `project_sdg_ibfk_2` FOREIGN KEY (`sdg_id`) REFERENCES `sdg_goals` (`sdg_id`);

--
-- Constraints for table `reports`
--
ALTER TABLE `reports`
  ADD CONSTRAINT `reports_ibfk_1` FOREIGN KEY (`generated_by`) REFERENCES `users` (`user_id`);
SET FOREIGN_KEY_CHECKS=1;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
