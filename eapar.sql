-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 19, 2026 at 11:42 AM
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
-- Database: `eapar`
--

-- --------------------------------------------------------

--
-- Table structure for table `apars`
--

CREATE TABLE `apars` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `reference` char(36) NOT NULL,
  `apar_cycle_id` bigint(20) UNSIGNED NOT NULL,
  `employee_id` bigint(20) UNSIGNED NOT NULL,
  `form_template_id` bigint(20) UNSIGNED NOT NULL,
  `form_snapshot` longtext NOT NULL,
  `employee_designation` varchar(150) NOT NULL,
  `employee_office` varchar(150) NOT NULL,
  `reporting_officer_id` bigint(20) UNSIGNED DEFAULT NULL,
  `reviewing_officer_id` bigint(20) UNSIGNED DEFAULT NULL,
  `stage` varchar(20) NOT NULL,
  `employee_data` longtext DEFAULT NULL,
  `reporting_data` longtext DEFAULT NULL,
  `reporting_grades` longtext DEFAULT NULL,
  `reporting_score` text DEFAULT NULL,
  `reviewing_data` longtext DEFAULT NULL,
  `reviewing_grades` longtext DEFAULT NULL,
  `reviewing_score` text DEFAULT NULL,
  `final_score` text DEFAULT NULL,
  `final_grade` text DEFAULT NULL,
  `return_remark` text DEFAULT NULL,
  `self_submitted_at` timestamp NULL DEFAULT NULL,
  `reporting_submitted_at` timestamp NULL DEFAULT NULL,
  `reviewing_submitted_at` timestamp NULL DEFAULT NULL,
  `accepted_at` timestamp NULL DEFAULT NULL,
  `accepted_by` bigint(20) UNSIGNED DEFAULT NULL,
  `disclosed_at` timestamp NULL DEFAULT NULL,
  `representation_due` date DEFAULT NULL,
  `finalised_at` timestamp NULL DEFAULT NULL,
  `pdf_path` varchar(255) DEFAULT NULL,
  `pdf_sha256` varchar(64) DEFAULT NULL,
  `last_reminded_at` timestamp NULL DEFAULT NULL,
  `lock_version` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `apars`
--

INSERT INTO `apars` (`id`, `reference`, `apar_cycle_id`, `employee_id`, `form_template_id`, `form_snapshot`, `employee_designation`, `employee_office`, `reporting_officer_id`, `reviewing_officer_id`, `stage`, `employee_data`, `reporting_data`, `reporting_grades`, `reporting_score`, `reviewing_data`, `reviewing_grades`, `reviewing_score`, `final_score`, `final_grade`, `return_remark`, `self_submitted_at`, `reporting_submitted_at`, `reviewing_submitted_at`, `accepted_at`, `accepted_by`, `disclosed_at`, `representation_due`, `finalised_at`, `pdf_path`, `pdf_sha256`, `last_reminded_at`, `lock_version`, `created_at`, `updated_at`) VALUES
(1, '3566aeb9-2016-4182-8d21-6ad345605c63', 1, 1, 1, '{\"template_id\":1,\"template_name\":\"Standard APAR form\",\"version\":1,\"fields\":[{\"key\":\"duties_heading\",\"stage\":\"employee\",\"type\":\"heading\",\"label\":\"Duties and achievements\",\"help_text\":null,\"required\":false,\"options\":[],\"min\":null,\"max\":null},{\"key\":\"duties\",\"stage\":\"employee\",\"type\":\"textarea\",\"label\":\"Brief description of duties\",\"help_text\":\"In about 100 words.\",\"required\":true,\"options\":[],\"min\":20,\"max\":1500},{\"key\":\"targets\",\"stage\":\"employee\",\"type\":\"textarea\",\"label\":\"Annual work plan \\/ targets set\",\"help_text\":null,\"required\":true,\"options\":[],\"min\":20,\"max\":3000},{\"key\":\"achievements\",\"stage\":\"employee\",\"type\":\"textarea\",\"label\":\"Achievements against targets\",\"help_text\":null,\"required\":true,\"options\":[],\"min\":20,\"max\":3000},{\"key\":\"shortfalls\",\"stage\":\"employee\",\"type\":\"textarea\",\"label\":\"Shortfalls and constraints, if any\",\"help_text\":null,\"required\":false,\"options\":[],\"min\":null,\"max\":2000},{\"key\":\"training\",\"stage\":\"employee\",\"type\":\"text\",\"label\":\"Trainings attended during the year\",\"help_text\":null,\"required\":false,\"options\":[],\"min\":null,\"max\":255},{\"key\":\"property_return\",\"stage\":\"employee\",\"type\":\"yes_no\",\"label\":\"Annual immovable property return filed on time?\",\"help_text\":null,\"required\":true,\"options\":[],\"min\":null,\"max\":null},{\"key\":\"ro_targets_agreed\",\"stage\":\"reporting\",\"type\":\"yes_no\",\"label\":\"Do you agree with the achievements stated by the employee?\",\"help_text\":null,\"required\":true,\"options\":[],\"min\":null,\"max\":null}],\"grading\":[{\"id\":1,\"name\":\"Work output\",\"weight\":40,\"parameters\":[{\"id\":1,\"name\":\"Accomplishment of planned work\"},{\"id\":2,\"name\":\"Quality of output\"},{\"id\":3,\"name\":\"Analytical ability\"}]},{\"id\":2,\"name\":\"Personal attributes\",\"weight\":30,\"parameters\":[{\"id\":4,\"name\":\"Attitude to work\"},{\"id\":5,\"name\":\"Sense of responsibility\"},{\"id\":6,\"name\":\"Communication skills\"}]},{\"id\":3,\"name\":\"Functional competency\",\"weight\":30,\"parameters\":[{\"id\":7,\"name\":\"Knowledge of rules and procedures\"},{\"id\":8,\"name\":\"Coordination ability\"}]}],\"bands\":[{\"label\":\"Outstanding\",\"min\":9},{\"label\":\"Very Good\",\"min\":8},{\"label\":\"Good\",\"min\":6},{\"label\":\"Average\",\"min\":4},{\"label\":\"Below Average\",\"min\":0}]}', 'Programme Director', 'ICCR Headquarters, New Delhi', NULL, NULL, 'self_appraisal', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, '2026-12-19 10:41:46', '2026-12-19 10:41:46'),
(2, '916d7084-7548-4411-867a-9feab4e5b59c', 1, 2, 1, '{\"template_id\":1,\"template_name\":\"Standard APAR form\",\"version\":1,\"fields\":[{\"key\":\"duties_heading\",\"stage\":\"employee\",\"type\":\"heading\",\"label\":\"Duties and achievements\",\"help_text\":null,\"required\":false,\"options\":[],\"min\":null,\"max\":null},{\"key\":\"duties\",\"stage\":\"employee\",\"type\":\"textarea\",\"label\":\"Brief description of duties\",\"help_text\":\"In about 100 words.\",\"required\":true,\"options\":[],\"min\":20,\"max\":1500},{\"key\":\"targets\",\"stage\":\"employee\",\"type\":\"textarea\",\"label\":\"Annual work plan \\/ targets set\",\"help_text\":null,\"required\":true,\"options\":[],\"min\":20,\"max\":3000},{\"key\":\"achievements\",\"stage\":\"employee\",\"type\":\"textarea\",\"label\":\"Achievements against targets\",\"help_text\":null,\"required\":true,\"options\":[],\"min\":20,\"max\":3000},{\"key\":\"shortfalls\",\"stage\":\"employee\",\"type\":\"textarea\",\"label\":\"Shortfalls and constraints, if any\",\"help_text\":null,\"required\":false,\"options\":[],\"min\":null,\"max\":2000},{\"key\":\"training\",\"stage\":\"employee\",\"type\":\"text\",\"label\":\"Trainings attended during the year\",\"help_text\":null,\"required\":false,\"options\":[],\"min\":null,\"max\":255},{\"key\":\"property_return\",\"stage\":\"employee\",\"type\":\"yes_no\",\"label\":\"Annual immovable property return filed on time?\",\"help_text\":null,\"required\":true,\"options\":[],\"min\":null,\"max\":null},{\"key\":\"ro_targets_agreed\",\"stage\":\"reporting\",\"type\":\"yes_no\",\"label\":\"Do you agree with the achievements stated by the employee?\",\"help_text\":null,\"required\":true,\"options\":[],\"min\":null,\"max\":null}],\"grading\":[{\"id\":1,\"name\":\"Work output\",\"weight\":40,\"parameters\":[{\"id\":1,\"name\":\"Accomplishment of planned work\"},{\"id\":2,\"name\":\"Quality of output\"},{\"id\":3,\"name\":\"Analytical ability\"}]},{\"id\":2,\"name\":\"Personal attributes\",\"weight\":30,\"parameters\":[{\"id\":4,\"name\":\"Attitude to work\"},{\"id\":5,\"name\":\"Sense of responsibility\"},{\"id\":6,\"name\":\"Communication skills\"}]},{\"id\":3,\"name\":\"Functional competency\",\"weight\":30,\"parameters\":[{\"id\":7,\"name\":\"Knowledge of rules and procedures\"},{\"id\":8,\"name\":\"Coordination ability\"}]}],\"bands\":[{\"label\":\"Outstanding\",\"min\":9},{\"label\":\"Very Good\",\"min\":8},{\"label\":\"Good\",\"min\":6},{\"label\":\"Average\",\"min\":4},{\"label\":\"Below Average\",\"min\":0}]}', 'Assistant Programme Officer', 'ICCR Headquarters, New Delhi', NULL, NULL, 'self_appraisal', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, '2026-12-19 10:41:46', '2026-12-19 10:41:46'),
(3, '58ea4108-77c1-410b-9e7c-2dc1d011831d', 1, 3, 1, '{\"template_id\":1,\"template_name\":\"Standard APAR form\",\"version\":1,\"fields\":[{\"key\":\"duties_heading\",\"stage\":\"employee\",\"type\":\"heading\",\"label\":\"Duties and achievements\",\"help_text\":null,\"required\":false,\"options\":[],\"min\":null,\"max\":null},{\"key\":\"duties\",\"stage\":\"employee\",\"type\":\"textarea\",\"label\":\"Brief description of duties\",\"help_text\":\"In about 100 words.\",\"required\":true,\"options\":[],\"min\":20,\"max\":1500},{\"key\":\"targets\",\"stage\":\"employee\",\"type\":\"textarea\",\"label\":\"Annual work plan \\/ targets set\",\"help_text\":null,\"required\":true,\"options\":[],\"min\":20,\"max\":3000},{\"key\":\"achievements\",\"stage\":\"employee\",\"type\":\"textarea\",\"label\":\"Achievements against targets\",\"help_text\":null,\"required\":true,\"options\":[],\"min\":20,\"max\":3000},{\"key\":\"shortfalls\",\"stage\":\"employee\",\"type\":\"textarea\",\"label\":\"Shortfalls and constraints, if any\",\"help_text\":null,\"required\":false,\"options\":[],\"min\":null,\"max\":2000},{\"key\":\"training\",\"stage\":\"employee\",\"type\":\"text\",\"label\":\"Trainings attended during the year\",\"help_text\":null,\"required\":false,\"options\":[],\"min\":null,\"max\":255},{\"key\":\"property_return\",\"stage\":\"employee\",\"type\":\"yes_no\",\"label\":\"Annual immovable property return filed on time?\",\"help_text\":null,\"required\":true,\"options\":[],\"min\":null,\"max\":null},{\"key\":\"ro_targets_agreed\",\"stage\":\"reporting\",\"type\":\"yes_no\",\"label\":\"Do you agree with the achievements stated by the employee?\",\"help_text\":null,\"required\":true,\"options\":[],\"min\":null,\"max\":null}],\"grading\":[{\"id\":1,\"name\":\"Work output\",\"weight\":40,\"parameters\":[{\"id\":1,\"name\":\"Accomplishment of planned work\"},{\"id\":2,\"name\":\"Quality of output\"},{\"id\":3,\"name\":\"Analytical ability\"}]},{\"id\":2,\"name\":\"Personal attributes\",\"weight\":30,\"parameters\":[{\"id\":4,\"name\":\"Attitude to work\"},{\"id\":5,\"name\":\"Sense of responsibility\"},{\"id\":6,\"name\":\"Communication skills\"}]},{\"id\":3,\"name\":\"Functional competency\",\"weight\":30,\"parameters\":[{\"id\":7,\"name\":\"Knowledge of rules and procedures\"},{\"id\":8,\"name\":\"Coordination ability\"}]}],\"bands\":[{\"label\":\"Outstanding\",\"min\":9},{\"label\":\"Very Good\",\"min\":8},{\"label\":\"Good\",\"min\":6},{\"label\":\"Average\",\"min\":4},{\"label\":\"Below Average\",\"min\":0}]}', 'Director General', 'ICCR Headquarters, New Delhi', NULL, NULL, 'self_appraisal', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, '2026-12-19 10:41:46', '2026-12-19 10:41:46'),
(4, '0d58f870-4d6e-49b5-8edd-3cacdd6ab84a', 1, 4, 1, '{\"template_id\":1,\"template_name\":\"Standard APAR form\",\"version\":1,\"fields\":[{\"key\":\"duties_heading\",\"stage\":\"employee\",\"type\":\"heading\",\"label\":\"Duties and achievements\",\"help_text\":null,\"required\":false,\"options\":[],\"min\":null,\"max\":null},{\"key\":\"duties\",\"stage\":\"employee\",\"type\":\"textarea\",\"label\":\"Brief description of duties\",\"help_text\":\"In about 100 words.\",\"required\":true,\"options\":[],\"min\":20,\"max\":1500},{\"key\":\"targets\",\"stage\":\"employee\",\"type\":\"textarea\",\"label\":\"Annual work plan \\/ targets set\",\"help_text\":null,\"required\":true,\"options\":[],\"min\":20,\"max\":3000},{\"key\":\"achievements\",\"stage\":\"employee\",\"type\":\"textarea\",\"label\":\"Achievements against targets\",\"help_text\":null,\"required\":true,\"options\":[],\"min\":20,\"max\":3000},{\"key\":\"shortfalls\",\"stage\":\"employee\",\"type\":\"textarea\",\"label\":\"Shortfalls and constraints, if any\",\"help_text\":null,\"required\":false,\"options\":[],\"min\":null,\"max\":2000},{\"key\":\"training\",\"stage\":\"employee\",\"type\":\"text\",\"label\":\"Trainings attended during the year\",\"help_text\":null,\"required\":false,\"options\":[],\"min\":null,\"max\":255},{\"key\":\"property_return\",\"stage\":\"employee\",\"type\":\"yes_no\",\"label\":\"Annual immovable property return filed on time?\",\"help_text\":null,\"required\":true,\"options\":[],\"min\":null,\"max\":null},{\"key\":\"ro_targets_agreed\",\"stage\":\"reporting\",\"type\":\"yes_no\",\"label\":\"Do you agree with the achievements stated by the employee?\",\"help_text\":null,\"required\":true,\"options\":[],\"min\":null,\"max\":null}],\"grading\":[{\"id\":1,\"name\":\"Work output\",\"weight\":40,\"parameters\":[{\"id\":1,\"name\":\"Accomplishment of planned work\"},{\"id\":2,\"name\":\"Quality of output\"},{\"id\":3,\"name\":\"Analytical ability\"}]},{\"id\":2,\"name\":\"Personal attributes\",\"weight\":30,\"parameters\":[{\"id\":4,\"name\":\"Attitude to work\"},{\"id\":5,\"name\":\"Sense of responsibility\"},{\"id\":6,\"name\":\"Communication skills\"}]},{\"id\":3,\"name\":\"Functional competency\",\"weight\":30,\"parameters\":[{\"id\":7,\"name\":\"Knowledge of rules and procedures\"},{\"id\":8,\"name\":\"Coordination ability\"}]}],\"bands\":[{\"label\":\"Outstanding\",\"min\":9},{\"label\":\"Very Good\",\"min\":8},{\"label\":\"Good\",\"min\":6},{\"label\":\"Average\",\"min\":4},{\"label\":\"Below Average\",\"min\":0}]}', 'Deputy Director General', 'ICCR Headquarters, New Delhi', NULL, NULL, 'self_appraisal', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, '2026-12-19 10:41:46', '2026-12-19 10:41:46'),
(5, '58d184fc-d96c-465e-aa18-813c57a89472', 1, 5, 1, '{\"template_id\":1,\"template_name\":\"Standard APAR form\",\"version\":1,\"fields\":[{\"key\":\"duties_heading\",\"stage\":\"employee\",\"type\":\"heading\",\"label\":\"Duties and achievements\",\"help_text\":null,\"required\":false,\"options\":[],\"min\":null,\"max\":null},{\"key\":\"duties\",\"stage\":\"employee\",\"type\":\"textarea\",\"label\":\"Brief description of duties\",\"help_text\":\"In about 100 words.\",\"required\":true,\"options\":[],\"min\":20,\"max\":1500},{\"key\":\"targets\",\"stage\":\"employee\",\"type\":\"textarea\",\"label\":\"Annual work plan \\/ targets set\",\"help_text\":null,\"required\":true,\"options\":[],\"min\":20,\"max\":3000},{\"key\":\"achievements\",\"stage\":\"employee\",\"type\":\"textarea\",\"label\":\"Achievements against targets\",\"help_text\":null,\"required\":true,\"options\":[],\"min\":20,\"max\":3000},{\"key\":\"shortfalls\",\"stage\":\"employee\",\"type\":\"textarea\",\"label\":\"Shortfalls and constraints, if any\",\"help_text\":null,\"required\":false,\"options\":[],\"min\":null,\"max\":2000},{\"key\":\"training\",\"stage\":\"employee\",\"type\":\"text\",\"label\":\"Trainings attended during the year\",\"help_text\":null,\"required\":false,\"options\":[],\"min\":null,\"max\":255},{\"key\":\"property_return\",\"stage\":\"employee\",\"type\":\"yes_no\",\"label\":\"Annual immovable property return filed on time?\",\"help_text\":null,\"required\":true,\"options\":[],\"min\":null,\"max\":null},{\"key\":\"ro_targets_agreed\",\"stage\":\"reporting\",\"type\":\"yes_no\",\"label\":\"Do you agree with the achievements stated by the employee?\",\"help_text\":null,\"required\":true,\"options\":[],\"min\":null,\"max\":null}],\"grading\":[{\"id\":1,\"name\":\"Work output\",\"weight\":40,\"parameters\":[{\"id\":1,\"name\":\"Accomplishment of planned work\"},{\"id\":2,\"name\":\"Quality of output\"},{\"id\":3,\"name\":\"Analytical ability\"}]},{\"id\":2,\"name\":\"Personal attributes\",\"weight\":30,\"parameters\":[{\"id\":4,\"name\":\"Attitude to work\"},{\"id\":5,\"name\":\"Sense of responsibility\"},{\"id\":6,\"name\":\"Communication skills\"}]},{\"id\":3,\"name\":\"Functional competency\",\"weight\":30,\"parameters\":[{\"id\":7,\"name\":\"Knowledge of rules and procedures\"},{\"id\":8,\"name\":\"Coordination ability\"}]}],\"bands\":[{\"label\":\"Outstanding\",\"min\":9},{\"label\":\"Very Good\",\"min\":8},{\"label\":\"Good\",\"min\":6},{\"label\":\"Average\",\"min\":4},{\"label\":\"Below Average\",\"min\":0}]}', 'Senior Programme Director', 'ICCR Headquarters, New Delhi', NULL, NULL, 'self_appraisal', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, '2026-12-19 10:41:46', '2026-12-19 10:41:46'),
(6, '28d585bb-519b-4aa7-a49b-a29f306c9567', 1, 6, 1, '{\"template_id\":1,\"template_name\":\"Standard APAR form\",\"version\":1,\"fields\":[{\"key\":\"duties_heading\",\"stage\":\"employee\",\"type\":\"heading\",\"label\":\"Duties and achievements\",\"help_text\":null,\"required\":false,\"options\":[],\"min\":null,\"max\":null},{\"key\":\"duties\",\"stage\":\"employee\",\"type\":\"textarea\",\"label\":\"Brief description of duties\",\"help_text\":\"In about 100 words.\",\"required\":true,\"options\":[],\"min\":20,\"max\":1500},{\"key\":\"targets\",\"stage\":\"employee\",\"type\":\"textarea\",\"label\":\"Annual work plan \\/ targets set\",\"help_text\":null,\"required\":true,\"options\":[],\"min\":20,\"max\":3000},{\"key\":\"achievements\",\"stage\":\"employee\",\"type\":\"textarea\",\"label\":\"Achievements against targets\",\"help_text\":null,\"required\":true,\"options\":[],\"min\":20,\"max\":3000},{\"key\":\"shortfalls\",\"stage\":\"employee\",\"type\":\"textarea\",\"label\":\"Shortfalls and constraints, if any\",\"help_text\":null,\"required\":false,\"options\":[],\"min\":null,\"max\":2000},{\"key\":\"training\",\"stage\":\"employee\",\"type\":\"text\",\"label\":\"Trainings attended during the year\",\"help_text\":null,\"required\":false,\"options\":[],\"min\":null,\"max\":255},{\"key\":\"property_return\",\"stage\":\"employee\",\"type\":\"yes_no\",\"label\":\"Annual immovable property return filed on time?\",\"help_text\":null,\"required\":true,\"options\":[],\"min\":null,\"max\":null},{\"key\":\"ro_targets_agreed\",\"stage\":\"reporting\",\"type\":\"yes_no\",\"label\":\"Do you agree with the achievements stated by the employee?\",\"help_text\":null,\"required\":true,\"options\":[],\"min\":null,\"max\":null}],\"grading\":[{\"id\":1,\"name\":\"Work output\",\"weight\":40,\"parameters\":[{\"id\":1,\"name\":\"Accomplishment of planned work\"},{\"id\":2,\"name\":\"Quality of output\"},{\"id\":3,\"name\":\"Analytical ability\"}]},{\"id\":2,\"name\":\"Personal attributes\",\"weight\":30,\"parameters\":[{\"id\":4,\"name\":\"Attitude to work\"},{\"id\":5,\"name\":\"Sense of responsibility\"},{\"id\":6,\"name\":\"Communication skills\"}]},{\"id\":3,\"name\":\"Functional competency\",\"weight\":30,\"parameters\":[{\"id\":7,\"name\":\"Knowledge of rules and procedures\"},{\"id\":8,\"name\":\"Coordination ability\"}]}],\"bands\":[{\"label\":\"Outstanding\",\"min\":9},{\"label\":\"Very Good\",\"min\":8},{\"label\":\"Good\",\"min\":6},{\"label\":\"Average\",\"min\":4},{\"label\":\"Below Average\",\"min\":0}]}', 'Director', 'Indian Cultural Centre, Paris', NULL, NULL, 'self_appraisal', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, '2026-12-19 10:41:46', '2026-12-19 10:41:46'),
(7, 'c1519d19-0251-4449-98ae-c7eff63bc0b4', 1, 7, 1, '{\"template_id\":1,\"template_name\":\"Standard APAR form\",\"version\":1,\"fields\":[{\"key\":\"duties_heading\",\"stage\":\"employee\",\"type\":\"heading\",\"label\":\"Duties and achievements\",\"help_text\":null,\"required\":false,\"options\":[],\"min\":null,\"max\":null},{\"key\":\"duties\",\"stage\":\"employee\",\"type\":\"textarea\",\"label\":\"Brief description of duties\",\"help_text\":\"In about 100 words.\",\"required\":true,\"options\":[],\"min\":20,\"max\":1500},{\"key\":\"targets\",\"stage\":\"employee\",\"type\":\"textarea\",\"label\":\"Annual work plan \\/ targets set\",\"help_text\":null,\"required\":true,\"options\":[],\"min\":20,\"max\":3000},{\"key\":\"achievements\",\"stage\":\"employee\",\"type\":\"textarea\",\"label\":\"Achievements against targets\",\"help_text\":null,\"required\":true,\"options\":[],\"min\":20,\"max\":3000},{\"key\":\"shortfalls\",\"stage\":\"employee\",\"type\":\"textarea\",\"label\":\"Shortfalls and constraints, if any\",\"help_text\":null,\"required\":false,\"options\":[],\"min\":null,\"max\":2000},{\"key\":\"training\",\"stage\":\"employee\",\"type\":\"text\",\"label\":\"Trainings attended during the year\",\"help_text\":null,\"required\":false,\"options\":[],\"min\":null,\"max\":255},{\"key\":\"property_return\",\"stage\":\"employee\",\"type\":\"yes_no\",\"label\":\"Annual immovable property return filed on time?\",\"help_text\":null,\"required\":true,\"options\":[],\"min\":null,\"max\":null},{\"key\":\"ro_targets_agreed\",\"stage\":\"reporting\",\"type\":\"yes_no\",\"label\":\"Do you agree with the achievements stated by the employee?\",\"help_text\":null,\"required\":true,\"options\":[],\"min\":null,\"max\":null}],\"grading\":[{\"id\":1,\"name\":\"Work output\",\"weight\":40,\"parameters\":[{\"id\":1,\"name\":\"Accomplishment of planned work\"},{\"id\":2,\"name\":\"Quality of output\"},{\"id\":3,\"name\":\"Analytical ability\"}]},{\"id\":2,\"name\":\"Personal attributes\",\"weight\":30,\"parameters\":[{\"id\":4,\"name\":\"Attitude to work\"},{\"id\":5,\"name\":\"Sense of responsibility\"},{\"id\":6,\"name\":\"Communication skills\"}]},{\"id\":3,\"name\":\"Functional competency\",\"weight\":30,\"parameters\":[{\"id\":7,\"name\":\"Knowledge of rules and procedures\"},{\"id\":8,\"name\":\"Coordination ability\"}]}],\"bands\":[{\"label\":\"Outstanding\",\"min\":9},{\"label\":\"Very Good\",\"min\":8},{\"label\":\"Good\",\"min\":6},{\"label\":\"Average\",\"min\":4},{\"label\":\"Below Average\",\"min\":0}]}', 'Programme Officer', 'ICCR Headquarters, New Delhi', 4, 3, 'self_appraisal', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, '2026-12-19 10:41:46', '2026-12-19 10:41:46'),
(8, '7fb260c0-cd7b-4100-89fe-cd025450c0d5', 1, 8, 1, '{\"template_id\":1,\"template_name\":\"Standard APAR form\",\"version\":1,\"fields\":[{\"key\":\"duties_heading\",\"stage\":\"employee\",\"type\":\"heading\",\"label\":\"Duties and achievements\",\"help_text\":null,\"required\":false,\"options\":[],\"min\":null,\"max\":null},{\"key\":\"duties\",\"stage\":\"employee\",\"type\":\"textarea\",\"label\":\"Brief description of duties\",\"help_text\":\"In about 100 words.\",\"required\":true,\"options\":[],\"min\":20,\"max\":1500},{\"key\":\"targets\",\"stage\":\"employee\",\"type\":\"textarea\",\"label\":\"Annual work plan \\/ targets set\",\"help_text\":null,\"required\":true,\"options\":[],\"min\":20,\"max\":3000},{\"key\":\"achievements\",\"stage\":\"employee\",\"type\":\"textarea\",\"label\":\"Achievements against targets\",\"help_text\":null,\"required\":true,\"options\":[],\"min\":20,\"max\":3000},{\"key\":\"shortfalls\",\"stage\":\"employee\",\"type\":\"textarea\",\"label\":\"Shortfalls and constraints, if any\",\"help_text\":null,\"required\":false,\"options\":[],\"min\":null,\"max\":2000},{\"key\":\"training\",\"stage\":\"employee\",\"type\":\"text\",\"label\":\"Trainings attended during the year\",\"help_text\":null,\"required\":false,\"options\":[],\"min\":null,\"max\":255},{\"key\":\"property_return\",\"stage\":\"employee\",\"type\":\"yes_no\",\"label\":\"Annual immovable property return filed on time?\",\"help_text\":null,\"required\":true,\"options\":[],\"min\":null,\"max\":null},{\"key\":\"ro_targets_agreed\",\"stage\":\"reporting\",\"type\":\"yes_no\",\"label\":\"Do you agree with the achievements stated by the employee?\",\"help_text\":null,\"required\":true,\"options\":[],\"min\":null,\"max\":null}],\"grading\":[{\"id\":1,\"name\":\"Work output\",\"weight\":40,\"parameters\":[{\"id\":1,\"name\":\"Accomplishment of planned work\"},{\"id\":2,\"name\":\"Quality of output\"},{\"id\":3,\"name\":\"Analytical ability\"}]},{\"id\":2,\"name\":\"Personal attributes\",\"weight\":30,\"parameters\":[{\"id\":4,\"name\":\"Attitude to work\"},{\"id\":5,\"name\":\"Sense of responsibility\"},{\"id\":6,\"name\":\"Communication skills\"}]},{\"id\":3,\"name\":\"Functional competency\",\"weight\":30,\"parameters\":[{\"id\":7,\"name\":\"Knowledge of rules and procedures\"},{\"id\":8,\"name\":\"Coordination ability\"}]}],\"bands\":[{\"label\":\"Outstanding\",\"min\":9},{\"label\":\"Very Good\",\"min\":8},{\"label\":\"Good\",\"min\":6},{\"label\":\"Average\",\"min\":4},{\"label\":\"Below Average\",\"min\":0}]}', 'Assistant', 'Indian Cultural Centre, Paris', 6, 4, 'self_appraisal', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, '2026-12-19 10:41:46', '2026-12-19 10:41:46');

-- --------------------------------------------------------

--
-- Table structure for table `apar_cycles`
--

CREATE TABLE `apar_cycles` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(20) NOT NULL,
  `period_from` date NOT NULL,
  `period_to` date NOT NULL,
  `self_appraisal_due` date NOT NULL,
  `reporting_due` date NOT NULL,
  `reviewing_due` date NOT NULL,
  `admin_due` date NOT NULL,
  `reviewing_enabled` tinyint(1) NOT NULL DEFAULT 1,
  `representation_enabled` tinyint(1) NOT NULL DEFAULT 1,
  `representation_days` smallint(5) UNSIGNED NOT NULL DEFAULT 15,
  `reminder_days` varchar(30) NOT NULL DEFAULT '7,2',
  `status` varchar(20) NOT NULL DEFAULT 'draft',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `apar_cycles`
--

INSERT INTO `apar_cycles` (`id`, `name`, `period_from`, `period_to`, `self_appraisal_due`, `reporting_due`, `reviewing_due`, `admin_due`, `reviewing_enabled`, `representation_enabled`, `representation_days`, `reminder_days`, `status`, `created_at`, `updated_at`) VALUES
(1, '2025-26', '2025-04-01', '2026-03-31', '2026-12-29', '2027-01-13', '2027-01-28', '2027-02-07', 1, 1, 15, '7,2', 'active', '2026-12-19 10:41:46', '2026-12-19 10:41:46');

-- --------------------------------------------------------

--
-- Table structure for table `apar_transfers`
--

CREATE TABLE `apar_transfers` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `apar_id` bigint(20) UNSIGNED NOT NULL,
  `officer_role` varchar(20) NOT NULL,
  `from_user_id` bigint(20) UNSIGNED NOT NULL,
  `to_user_id` bigint(20) UNSIGNED NOT NULL,
  `reason` varchar(500) NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'pending',
  `response_remark` varchar(500) DEFAULT NULL,
  `responded_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `audit_logs`
--

CREATE TABLE `audit_logs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `action` varchar(60) NOT NULL,
  `subject_type` varchar(60) DEFAULT NULL,
  `subject_id` bigint(20) UNSIGNED DEFAULT NULL,
  `description` varchar(1000) NOT NULL,
  `properties` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`properties`)),
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `audit_logs`
--

INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `subject_type`, `subject_id`, `description`, `properties`, `ip_address`, `user_agent`, `created_at`) VALUES
(1, 2, 'apar.initiated', 'AparCycle', 1, 'Initiated 8 APAR(s) in cycle 2025-26; skipped 0', '{\"created\":8,\"skipped\":0}', NULL, 'console', '2026-12-19 10:41:46');

-- --------------------------------------------------------

--
-- Table structure for table `cache`
--

CREATE TABLE `cache` (
  `key` varchar(255) NOT NULL,
  `value` mediumtext NOT NULL,
  `expiration` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `cache_locks`
--

CREATE TABLE `cache_locks` (
  `key` varchar(255) NOT NULL,
  `owner` varchar(255) NOT NULL,
  `expiration` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `designations`
--

CREATE TABLE `designations` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(150) NOT NULL,
  `service_group` varchar(10) NOT NULL,
  `level` smallint(5) UNSIGNED NOT NULL,
  `form_template_id` bigint(20) UNSIGNED DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `designations`
--

INSERT INTO `designations` (`id`, `name`, `service_group`, `level`, `form_template_id`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'Director General', 'A', 95, 1, 1, '2026-12-19 10:41:43', '2026-12-19 10:41:43'),
(2, 'Deputy Director General', 'A', 90, 1, 1, '2026-12-19 10:41:43', '2026-12-19 10:41:43'),
(3, 'Director', 'A', 80, 1, 1, '2026-12-19 10:41:43', '2026-12-19 10:41:43'),
(4, 'Senior Programme Director', 'A', 75, 1, 1, '2026-12-19 10:41:43', '2026-12-19 10:41:43'),
(5, 'Programme Director', 'A', 70, 1, 1, '2026-12-19 10:41:43', '2026-12-19 10:41:43'),
(6, 'Programme Director (F&A)', 'A', 70, 1, 1, '2026-12-19 10:41:43', '2026-12-19 10:41:43'),
(7, 'Programme Officer', 'A', 60, 1, 1, '2026-12-19 10:41:43', '2026-12-19 10:41:43'),
(8, 'Programme Officer (A/Cs)', 'A', 60, 1, 1, '2026-12-19 10:41:43', '2026-12-19 10:41:43'),
(9, 'Assistant Programme Officer', 'B', 50, 1, 1, '2026-12-19 10:41:43', '2026-12-19 10:41:43'),
(10, 'Senior Hindi Translator', 'B', 50, 1, 1, '2026-12-19 10:41:43', '2026-12-19 10:41:43'),
(11, 'Assistant', 'B', 45, 1, 1, '2026-12-19 10:41:43', '2026-12-19 10:41:43'),
(12, 'Senior Stenographer', 'B', 45, 1, 1, '2026-12-19 10:41:43', '2026-12-19 10:41:43'),
(13, 'Junior Hindi Translator', 'B', 45, 1, 1, '2026-12-19 10:41:43', '2026-12-19 10:41:43'),
(14, 'Upper Division Clerk', 'C', 30, 1, 1, '2026-12-19 10:41:43', '2026-12-19 10:41:43'),
(15, 'Junior Stenographer', 'C', 30, 1, 1, '2026-12-19 10:41:43', '2026-12-19 10:41:43'),
(16, 'Refrigeration/Air Condition Mechanic', 'C', 30, 1, 1, '2026-12-19 10:41:43', '2026-12-19 10:41:43'),
(17, 'Electrician/Projectionist', 'C', 30, 1, 1, '2026-12-19 10:41:43', '2026-12-19 10:41:43'),
(18, 'Lower Division Clerk', 'C', 20, 1, 1, '2026-12-19 10:41:43', '2026-12-19 10:41:43'),
(19, 'Staff Car Driver', 'C', 20, 1, 1, '2026-12-19 10:41:43', '2026-12-19 10:41:43'),
(20, 'Dispatch Rider', 'C', 20, 1, 1, '2026-12-19 10:41:43', '2026-12-19 10:41:43'),
(21, 'Multi Tasking Staff', 'C', 10, 1, 1, '2026-12-19 10:41:43', '2026-12-19 10:41:43'),
(22, 'Locally Engaged Staff (Mission)', 'LOCAL', 15, 1, 1, '2026-12-19 10:41:43', '2026-12-19 10:41:43');

-- --------------------------------------------------------

--
-- Table structure for table `failed_jobs`
--

CREATE TABLE `failed_jobs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `uuid` varchar(255) NOT NULL,
  `connection` text NOT NULL,
  `queue` text NOT NULL,
  `payload` longtext NOT NULL,
  `exception` longtext NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `form_fields`
--

CREATE TABLE `form_fields` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `form_template_id` bigint(20) UNSIGNED NOT NULL,
  `stage` varchar(20) NOT NULL,
  `type` varchar(20) NOT NULL,
  `field_key` varchar(50) NOT NULL,
  `label` varchar(300) NOT NULL,
  `help_text` varchar(500) DEFAULT NULL,
  `is_required` tinyint(1) NOT NULL DEFAULT 0,
  `options` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`options`)),
  `min_value` decimal(14,2) DEFAULT NULL,
  `max_value` decimal(14,2) DEFAULT NULL,
  `sort_order` smallint(5) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `form_fields`
--

INSERT INTO `form_fields` (`id`, `form_template_id`, `stage`, `type`, `field_key`, `label`, `help_text`, `is_required`, `options`, `min_value`, `max_value`, `sort_order`, `created_at`, `updated_at`) VALUES
(1, 1, 'employee', 'heading', 'duties_heading', 'Duties and achievements', NULL, 0, NULL, NULL, NULL, 1, '2026-12-19 10:41:42', '2026-12-19 10:41:42'),
(2, 1, 'employee', 'textarea', 'duties', 'Brief description of duties', 'In about 100 words.', 1, NULL, 20.00, 1500.00, 2, '2026-12-19 10:41:42', '2026-12-19 10:41:42'),
(3, 1, 'employee', 'textarea', 'targets', 'Annual work plan / targets set', NULL, 1, NULL, 20.00, 3000.00, 3, '2026-12-19 10:41:42', '2026-12-19 10:41:42'),
(4, 1, 'employee', 'textarea', 'achievements', 'Achievements against targets', NULL, 1, NULL, 20.00, 3000.00, 4, '2026-12-19 10:41:42', '2026-12-19 10:41:42'),
(5, 1, 'employee', 'textarea', 'shortfalls', 'Shortfalls and constraints, if any', NULL, 0, NULL, NULL, 2000.00, 5, '2026-12-19 10:41:42', '2026-12-19 10:41:42'),
(6, 1, 'employee', 'text', 'training', 'Trainings attended during the year', NULL, 0, NULL, NULL, 255.00, 6, '2026-12-19 10:41:42', '2026-12-19 10:41:42'),
(7, 1, 'employee', 'yes_no', 'property_return', 'Annual immovable property return filed on time?', NULL, 1, NULL, NULL, NULL, 7, '2026-12-19 10:41:42', '2026-12-19 10:41:42'),
(8, 1, 'reporting', 'yes_no', 'ro_targets_agreed', 'Do you agree with the achievements stated by the employee?', NULL, 1, NULL, NULL, NULL, 8, '2026-12-19 10:41:42', '2026-12-19 10:41:42');

-- --------------------------------------------------------

--
-- Table structure for table `form_templates`
--

CREATE TABLE `form_templates` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(150) NOT NULL,
  `description` varchar(500) DEFAULT NULL,
  `version` int(10) UNSIGNED NOT NULL DEFAULT 1,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `updated_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `form_templates`
--

INSERT INTO `form_templates` (`id`, `name`, `description`, `version`, `is_active`, `updated_by`, `created_at`, `updated_at`) VALUES
(1, 'Standard APAR form', 'Default self-appraisal and grading. Edit as required.', 1, 1, NULL, '2026-12-19 10:41:42', '2026-12-19 10:41:42');

-- --------------------------------------------------------

--
-- Table structure for table `grade_bands`
--

CREATE TABLE `grade_bands` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `label` varchar(50) NOT NULL,
  `min_score` decimal(4,2) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `grade_bands`
--

INSERT INTO `grade_bands` (`id`, `label`, `min_score`, `created_at`, `updated_at`) VALUES
(1, 'Outstanding', 9.00, '2026-12-19 10:41:42', '2026-12-19 10:41:42'),
(2, 'Very Good', 8.00, '2026-12-19 10:41:42', '2026-12-19 10:41:42'),
(3, 'Good', 6.00, '2026-12-19 10:41:42', '2026-12-19 10:41:42'),
(4, 'Average', 4.00, '2026-12-19 10:41:42', '2026-12-19 10:41:42'),
(5, 'Below Average', 0.00, '2026-12-19 10:41:42', '2026-12-19 10:41:42');

-- --------------------------------------------------------

--
-- Table structure for table `grading_parameters`
--

CREATE TABLE `grading_parameters` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `grading_section_id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(200) NOT NULL,
  `sort_order` smallint(5) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `grading_parameters`
--

INSERT INTO `grading_parameters` (`id`, `grading_section_id`, `name`, `sort_order`, `created_at`, `updated_at`) VALUES
(1, 1, 'Accomplishment of planned work', 1, '2026-12-19 10:41:42', '2026-12-19 10:41:42'),
(2, 1, 'Quality of output', 2, '2026-12-19 10:41:42', '2026-12-19 10:41:42'),
(3, 1, 'Analytical ability', 3, '2026-12-19 10:41:42', '2026-12-19 10:41:42'),
(4, 2, 'Attitude to work', 1, '2026-12-19 10:41:43', '2026-12-19 10:41:43'),
(5, 2, 'Sense of responsibility', 2, '2026-12-19 10:41:43', '2026-12-19 10:41:43'),
(6, 2, 'Communication skills', 3, '2026-12-19 10:41:43', '2026-12-19 10:41:43'),
(7, 3, 'Knowledge of rules and procedures', 1, '2026-12-19 10:41:43', '2026-12-19 10:41:43'),
(8, 3, 'Coordination ability', 2, '2026-12-19 10:41:43', '2026-12-19 10:41:43');

-- --------------------------------------------------------

--
-- Table structure for table `grading_sections`
--

CREATE TABLE `grading_sections` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `form_template_id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(150) NOT NULL,
  `weight` tinyint(3) UNSIGNED NOT NULL,
  `sort_order` smallint(5) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `grading_sections`
--

INSERT INTO `grading_sections` (`id`, `form_template_id`, `name`, `weight`, `sort_order`, `created_at`, `updated_at`) VALUES
(1, 1, 'Work output', 40, 1, '2026-12-19 10:41:42', '2026-12-19 10:41:42'),
(2, 1, 'Personal attributes', 30, 2, '2026-12-19 10:41:43', '2026-12-19 10:41:43'),
(3, 1, 'Functional competency', 30, 3, '2026-12-19 10:41:43', '2026-12-19 10:41:43');

-- --------------------------------------------------------

--
-- Table structure for table `jobs`
--

CREATE TABLE `jobs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `queue` varchar(255) NOT NULL,
  `payload` longtext NOT NULL,
  `attempts` tinyint(3) UNSIGNED NOT NULL,
  `reserved_at` int(10) UNSIGNED DEFAULT NULL,
  `available_at` int(10) UNSIGNED NOT NULL,
  `created_at` int(10) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `job_batches`
--

CREATE TABLE `job_batches` (
  `id` varchar(255) NOT NULL,
  `name` varchar(255) NOT NULL,
  `total_jobs` int(11) NOT NULL,
  `pending_jobs` int(11) NOT NULL,
  `failed_jobs` int(11) NOT NULL,
  `failed_job_ids` longtext NOT NULL,
  `options` mediumtext DEFAULT NULL,
  `cancelled_at` int(11) DEFAULT NULL,
  `created_at` int(11) NOT NULL,
  `finished_at` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `login_otps`
--

CREATE TABLE `login_otps` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `code_hash` varchar(255) NOT NULL,
  `attempts` tinyint(3) UNSIGNED NOT NULL DEFAULT 0,
  `expires_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `consumed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `migrations`
--

CREATE TABLE `migrations` (
  `id` int(10) UNSIGNED NOT NULL,
  `migration` varchar(255) NOT NULL,
  `batch` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `migrations`
--

INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES
(1, '0001_01_01_000000_create_framework_tables', 1),
(2, '2026_01_01_000100_create_master_tables', 1),
(3, '2026_01_01_000200_create_apar_tables', 1);

-- --------------------------------------------------------

--
-- Table structure for table `offices`
--

CREATE TABLE `offices` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(150) NOT NULL,
  `type` varchar(30) NOT NULL,
  `city` varchar(100) DEFAULT NULL,
  `country` varchar(100) NOT NULL DEFAULT 'India',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `offices`
--

INSERT INTO `offices` (`id`, `name`, `type`, `city`, `country`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'ICCR Headquarters, New Delhi', 'headquarters', 'New Delhi', 'India', 1, '2026-12-19 10:41:42', '2026-12-19 10:41:42'),
(2, 'Indian Cultural Centre, Paris', 'mission', 'Paris', 'France', 1, '2026-12-19 10:41:44', '2026-12-19 10:41:44');

-- --------------------------------------------------------

--
-- Table structure for table `password_reset_tokens`
--

CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) NOT NULL,
  `token` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `representations`
--

CREATE TABLE `representations` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `apar_id` bigint(20) UNSIGNED NOT NULL,
  `representation` longtext NOT NULL,
  `submitted_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `status` varchar(20) NOT NULL DEFAULT 'pending',
  `decision` longtext DEFAULT NULL,
  `revised_score` text DEFAULT NULL,
  `decided_by` bigint(20) UNSIGNED DEFAULT NULL,
  `decided_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `sessions`
--

CREATE TABLE `sessions` (
  `id` varchar(255) NOT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `payload` longtext NOT NULL,
  `last_activity` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `employee_code` varchar(30) NOT NULL,
  `name` varchar(150) NOT NULL,
  `email` varchar(191) NOT NULL,
  `mobile` varchar(16) DEFAULT NULL,
  `role` varchar(20) NOT NULL DEFAULT 'employee',
  `designation_id` bigint(20) UNSIGNED NOT NULL,
  `office_id` bigint(20) UNSIGNED NOT NULL,
  `default_reporting_officer_id` bigint(20) UNSIGNED DEFAULT NULL,
  `default_reviewing_officer_id` bigint(20) UNSIGNED DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `password` varchar(255) DEFAULT NULL,
  `password_changed_at` timestamp NULL DEFAULT NULL,
  `last_login_at` timestamp NULL DEFAULT NULL,
  `last_login_ip` varchar(45) DEFAULT NULL,
  `remember_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `employee_code`, `name`, `email`, `mobile`, `role`, `designation_id`, `office_id`, `default_reporting_officer_id`, `default_reviewing_officer_id`, `is_active`, `password`, `password_changed_at`, `last_login_at`, `last_login_ip`, `remember_token`, `created_at`, `updated_at`) VALUES
(1, 'SA-001', 'Super Admin (Demo)', 'superadmin@example.gov.in', NULL, 'super_admin', 5, 1, NULL, NULL, 1, '$2y$12$a/Z80uSAi9zRMO/z12nlPOiPSGvyQ9ICWlb26Q.tVoXUT7sIMKiUy', '2026-12-19 10:41:44', NULL, NULL, NULL, '2026-12-19 10:41:44', '2026-12-19 10:41:44'),
(2, 'AD-001', 'Admin Section (Demo)', 'admin@example.gov.in', NULL, 'admin', 9, 1, NULL, NULL, 1, '$2y$12$XxYn6DW/0oA/6BxfC5NMPeRCyR2x9sOZ5uDOzVM/Xtto1MM3Bt.1u', '2026-12-19 10:41:44', NULL, NULL, NULL, '2026-12-19 10:41:44', '2026-12-19 10:41:44'),
(3, 'DG-001', 'Anita Rao', 'anita.rao@example.gov.in', NULL, 'employee', 1, 1, NULL, NULL, 1, '$2y$12$X3PByE.h4kfFwJU53Vpxr.c1MHW.QhyZ9q0opkC3NjEHtmsGkA.xu', '2026-12-19 10:41:45', NULL, NULL, NULL, '2026-12-19 10:41:45', '2026-12-19 10:41:45'),
(4, 'DDG-001', 'Rakesh Verma', 'rakesh.verma@example.gov.in', NULL, 'employee', 2, 1, NULL, NULL, 1, '$2y$12$cBU/Myd3ixCWPGwy0UXidOCrwrpyk45h2YzUTcOXFA0umo.NqUe9m', '2026-12-19 10:41:45', NULL, NULL, NULL, '2026-12-19 10:41:45', '2026-12-19 10:41:45'),
(5, 'SPD-001', 'Meera Kapoor', 'meera.kapoor@example.gov.in', NULL, 'employee', 4, 1, NULL, NULL, 1, '$2y$12$WoYy6yXBn.J.MCWg8uxaf.V87Yt8ABOumy2DDgkKFZaDlDcgju9DG', '2026-12-19 10:41:45', NULL, NULL, NULL, '2026-12-19 10:41:45', '2026-12-19 10:41:45'),
(6, 'DIR-001', 'Sunil Gupta', 'sunil.gupta@example.gov.in', NULL, 'employee', 3, 2, NULL, NULL, 1, '$2y$12$B3kAnzraQCwFum1Ri8sL.e8q.wtnOEW4YtHbop4xgrkSiiLX8qA4u', '2026-12-19 10:41:45', NULL, NULL, NULL, '2026-12-19 10:41:45', '2026-12-19 10:41:45'),
(7, 'EMP-001', 'Priya Sharma', 'priya.sharma@example.gov.in', NULL, 'employee', 7, 1, 4, 3, 1, '$2y$12$Nz5fjywFUX.qHoFW0HROmund8ZJnVNIrYwCD9XQ8rhCaOxArIcxeS', '2026-12-19 10:41:45', NULL, NULL, NULL, '2026-12-19 10:41:45', '2026-12-19 10:41:46'),
(8, 'EMP-002', 'Amit Kumar', 'amit.kumar@example.gov.in', NULL, 'employee', 11, 2, 6, 4, 1, '$2y$12$xXEOiwTbMglv67XzLYySO.4VZ2R1GxepetayTMCdCwKFVfYllIH1S', '2026-12-19 10:41:46', NULL, NULL, NULL, '2026-12-19 10:41:46', '2026-12-19 10:41:46');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `apars`
--
ALTER TABLE `apars`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `apars_apar_cycle_id_employee_id_unique` (`apar_cycle_id`,`employee_id`),
  ADD UNIQUE KEY `apars_reference_unique` (`reference`),
  ADD KEY `apars_employee_id_foreign` (`employee_id`),
  ADD KEY `apars_form_template_id_foreign` (`form_template_id`),
  ADD KEY `apars_accepted_by_foreign` (`accepted_by`),
  ADD KEY `apars_reporting_officer_id_stage_index` (`reporting_officer_id`,`stage`),
  ADD KEY `apars_reviewing_officer_id_stage_index` (`reviewing_officer_id`,`stage`),
  ADD KEY `apars_stage_index` (`stage`),
  ADD KEY `apars_pdf_sha256_index` (`pdf_sha256`);

--
-- Indexes for table `apar_cycles`
--
ALTER TABLE `apar_cycles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `apar_cycles_name_unique` (`name`);

--
-- Indexes for table `apar_transfers`
--
ALTER TABLE `apar_transfers`
  ADD PRIMARY KEY (`id`),
  ADD KEY `apar_transfers_from_user_id_foreign` (`from_user_id`),
  ADD KEY `apar_transfers_to_user_id_status_index` (`to_user_id`,`status`),
  ADD KEY `apar_transfers_apar_id_status_index` (`apar_id`,`status`);

--
-- Indexes for table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `audit_logs_user_id_foreign` (`user_id`),
  ADD KEY `audit_logs_subject_type_subject_id_index` (`subject_type`,`subject_id`),
  ADD KEY `audit_logs_action_index` (`action`),
  ADD KEY `audit_logs_created_at_index` (`created_at`);

--
-- Indexes for table `cache`
--
ALTER TABLE `cache`
  ADD PRIMARY KEY (`key`),
  ADD KEY `cache_expiration_index` (`expiration`);

--
-- Indexes for table `cache_locks`
--
ALTER TABLE `cache_locks`
  ADD PRIMARY KEY (`key`),
  ADD KEY `cache_locks_expiration_index` (`expiration`);

--
-- Indexes for table `designations`
--
ALTER TABLE `designations`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `designations_name_unique` (`name`),
  ADD KEY `designations_form_template_id_foreign` (`form_template_id`);

--
-- Indexes for table `failed_jobs`
--
ALTER TABLE `failed_jobs`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`);

--
-- Indexes for table `form_fields`
--
ALTER TABLE `form_fields`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `form_fields_form_template_id_field_key_unique` (`form_template_id`,`field_key`);

--
-- Indexes for table `form_templates`
--
ALTER TABLE `form_templates`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `form_templates_name_unique` (`name`),
  ADD KEY `form_templates_updated_by_foreign` (`updated_by`);

--
-- Indexes for table `grade_bands`
--
ALTER TABLE `grade_bands`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `grade_bands_label_unique` (`label`),
  ADD UNIQUE KEY `grade_bands_min_score_unique` (`min_score`);

--
-- Indexes for table `grading_parameters`
--
ALTER TABLE `grading_parameters`
  ADD PRIMARY KEY (`id`),
  ADD KEY `grading_parameters_grading_section_id_foreign` (`grading_section_id`);

--
-- Indexes for table `grading_sections`
--
ALTER TABLE `grading_sections`
  ADD PRIMARY KEY (`id`),
  ADD KEY `grading_sections_form_template_id_foreign` (`form_template_id`);

--
-- Indexes for table `jobs`
--
ALTER TABLE `jobs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `jobs_queue_index` (`queue`);

--
-- Indexes for table `job_batches`
--
ALTER TABLE `job_batches`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `login_otps`
--
ALTER TABLE `login_otps`
  ADD PRIMARY KEY (`id`),
  ADD KEY `login_otps_user_id_consumed_at_index` (`user_id`,`consumed_at`);

--
-- Indexes for table `migrations`
--
ALTER TABLE `migrations`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `offices`
--
ALTER TABLE `offices`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `offices_name_unique` (`name`);

--
-- Indexes for table `password_reset_tokens`
--
ALTER TABLE `password_reset_tokens`
  ADD PRIMARY KEY (`email`);

--
-- Indexes for table `representations`
--
ALTER TABLE `representations`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `representations_apar_id_unique` (`apar_id`),
  ADD KEY `representations_decided_by_foreign` (`decided_by`);

--
-- Indexes for table `sessions`
--
ALTER TABLE `sessions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `sessions_user_id_index` (`user_id`),
  ADD KEY `sessions_last_activity_index` (`last_activity`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `users_employee_code_unique` (`employee_code`),
  ADD UNIQUE KEY `users_email_unique` (`email`),
  ADD KEY `users_designation_id_foreign` (`designation_id`),
  ADD KEY `users_office_id_foreign` (`office_id`),
  ADD KEY `users_default_reporting_officer_id_foreign` (`default_reporting_officer_id`),
  ADD KEY `users_default_reviewing_officer_id_foreign` (`default_reviewing_officer_id`),
  ADD KEY `users_is_active_role_index` (`is_active`,`role`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `apars`
--
ALTER TABLE `apars`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `apar_cycles`
--
ALTER TABLE `apar_cycles`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `apar_transfers`
--
ALTER TABLE `apar_transfers`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `audit_logs`
--
ALTER TABLE `audit_logs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `designations`
--
ALTER TABLE `designations`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=23;

--
-- AUTO_INCREMENT for table `failed_jobs`
--
ALTER TABLE `failed_jobs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `form_fields`
--
ALTER TABLE `form_fields`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `form_templates`
--
ALTER TABLE `form_templates`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `grade_bands`
--
ALTER TABLE `grade_bands`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `grading_parameters`
--
ALTER TABLE `grading_parameters`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `grading_sections`
--
ALTER TABLE `grading_sections`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `jobs`
--
ALTER TABLE `jobs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `login_otps`
--
ALTER TABLE `login_otps`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `migrations`
--
ALTER TABLE `migrations`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `offices`
--
ALTER TABLE `offices`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `representations`
--
ALTER TABLE `representations`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `apars`
--
ALTER TABLE `apars`
  ADD CONSTRAINT `apars_accepted_by_foreign` FOREIGN KEY (`accepted_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `apars_apar_cycle_id_foreign` FOREIGN KEY (`apar_cycle_id`) REFERENCES `apar_cycles` (`id`),
  ADD CONSTRAINT `apars_employee_id_foreign` FOREIGN KEY (`employee_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `apars_form_template_id_foreign` FOREIGN KEY (`form_template_id`) REFERENCES `form_templates` (`id`),
  ADD CONSTRAINT `apars_reporting_officer_id_foreign` FOREIGN KEY (`reporting_officer_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `apars_reviewing_officer_id_foreign` FOREIGN KEY (`reviewing_officer_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `apar_transfers`
--
ALTER TABLE `apar_transfers`
  ADD CONSTRAINT `apar_transfers_apar_id_foreign` FOREIGN KEY (`apar_id`) REFERENCES `apars` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `apar_transfers_from_user_id_foreign` FOREIGN KEY (`from_user_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `apar_transfers_to_user_id_foreign` FOREIGN KEY (`to_user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD CONSTRAINT `audit_logs_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `designations`
--
ALTER TABLE `designations`
  ADD CONSTRAINT `designations_form_template_id_foreign` FOREIGN KEY (`form_template_id`) REFERENCES `form_templates` (`id`);

--
-- Constraints for table `form_fields`
--
ALTER TABLE `form_fields`
  ADD CONSTRAINT `form_fields_form_template_id_foreign` FOREIGN KEY (`form_template_id`) REFERENCES `form_templates` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `form_templates`
--
ALTER TABLE `form_templates`
  ADD CONSTRAINT `form_templates_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `grading_parameters`
--
ALTER TABLE `grading_parameters`
  ADD CONSTRAINT `grading_parameters_grading_section_id_foreign` FOREIGN KEY (`grading_section_id`) REFERENCES `grading_sections` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `grading_sections`
--
ALTER TABLE `grading_sections`
  ADD CONSTRAINT `grading_sections_form_template_id_foreign` FOREIGN KEY (`form_template_id`) REFERENCES `form_templates` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `login_otps`
--
ALTER TABLE `login_otps`
  ADD CONSTRAINT `login_otps_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `representations`
--
ALTER TABLE `representations`
  ADD CONSTRAINT `representations_apar_id_foreign` FOREIGN KEY (`apar_id`) REFERENCES `apars` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `representations_decided_by_foreign` FOREIGN KEY (`decided_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `users_default_reporting_officer_id_foreign` FOREIGN KEY (`default_reporting_officer_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `users_default_reviewing_officer_id_foreign` FOREIGN KEY (`default_reviewing_officer_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `users_designation_id_foreign` FOREIGN KEY (`designation_id`) REFERENCES `designations` (`id`),
  ADD CONSTRAINT `users_office_id_foreign` FOREIGN KEY (`office_id`) REFERENCES `offices` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
