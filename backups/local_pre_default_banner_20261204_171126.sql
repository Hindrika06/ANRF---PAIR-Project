-- MariaDB dump 10.19  Distrib 10.4.32-MariaDB, for Win64 (AMD64)
--
-- Host: localhost    Database: anrf
-- ------------------------------------------------------
-- Server version	10.4.32-MariaDB

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `all_conferences`
--

DROP TABLE IF EXISTS `all_conferences`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `all_conferences` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `taskno` varchar(50) DEFAULT NULL,
  `title` varchar(255) NOT NULL,
  `organizer` varchar(255) DEFAULT NULL,
  `start_date` date DEFAULT NULL,
  `end_date` date DEFAULT NULL,
  `location` varchar(255) DEFAULT NULL,
  `submission_deadline` date DEFAULT NULL,
  `website_url` varchar(1000) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_conf_dates` (`start_date`,`end_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `all_conferences`
--

LOCK TABLES `all_conferences` WRITE;
/*!40000 ALTER TABLE `all_conferences` DISABLE KEYS */;
/*!40000 ALTER TABLE `all_conferences` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `all_webinars`
--

DROP TABLE IF EXISTS `all_webinars`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `all_webinars` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `taskno` varchar(50) DEFAULT NULL,
  `title` varchar(255) NOT NULL,
  `speaker_name` varchar(255) NOT NULL,
  `affiliation` varchar(255) DEFAULT NULL,
  `webinar_date` datetime NOT NULL,
  `link` varchar(1000) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `publish_status` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_webinar_date` (`webinar_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `all_webinars`
--

LOCK TABLES `all_webinars` WRITE;
/*!40000 ALTER TABLE `all_webinars` DISABLE KEYS */;
/*!40000 ALTER TABLE `all_webinars` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `announcements`
--

DROP TABLE IF EXISTS `announcements`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `announcements` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(500) NOT NULL,
  `link` varchar(500) DEFAULT '',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `sort_order` int(11) NOT NULL DEFAULT 10,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=38 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `announcements`
--

LOCK TABLES `announcements` WRITE;
/*!40000 ALTER TABLE `announcements` DISABLE KEYS */;
INSERT INTO `announcements` VALUES (1,'📢 Webinar on SMART NANO BIOSENSORS – May 20, 2026','event-detail.html',1,10,'2026-08-03 09:36:34','2026-08-03 09:36:34'),(2,'🎓 Osmania University Education Week: May 11–17, 2026','events_activities.php',1,10,'2026-08-03 09:36:34','2026-08-03 09:36:34'),(3,'📸 New Event Photos Uploaded in Gallery','gallery.php',1,10,'2026-08-03 09:36:34','2026-08-03 09:36:34'),(37,'this is new text','',1,10,'2026-12-04 11:31:12','2026-12-04 11:31:12');
/*!40000 ALTER TABLE `announcements` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `approval_requests`
--

DROP TABLE IF EXISTS `approval_requests`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `approval_requests` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `module_name` varchar(255) NOT NULL,
  `table_name` varchar(255) NOT NULL,
  `institute_prefix` varchar(50) NOT NULL DEFAULT 'all',
  `record_id` int(11) DEFAULT NULL,
  `action_type` varchar(50) NOT NULL,
  `old_data` longtext DEFAULT NULL,
  `new_data` longtext DEFAULT NULL,
  `requested_by` varchar(255) NOT NULL,
  `requested_at` datetime DEFAULT current_timestamp(),
  `status` varchar(50) NOT NULL DEFAULT 'Pending',
  `approved_by` varchar(255) DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `rejection_reason` text DEFAULT NULL,
  `sql_query` longtext DEFAULT NULL,
  `sql_params` longtext DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=112 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `approval_requests`
--

LOCK TABLES `approval_requests` WRITE;
/*!40000 ALTER TABLE `approval_requests` DISABLE KEYS */;
INSERT INTO `approval_requests` VALUES (13,'Progress Reports','cuk_progress_reports','cuk',4,'CREATE',NULL,'{\":project_title\":\"fsd\",\":pi_name\":\"AAVR\",\":co_pi_name\":\"AACC\",\":task_no\":\"Task 4.5\",\":approved_objects\":\"asddf\",\":methodology\":\"dsgfdhghn\",\":summary_progress\":\"cvbxgcnnbx\",\":approval_status\":\"Pending\",\":work_package_no\":\"qwqw\"}','Idsathyan@cuk.ac.in','2026-08-06 11:34:39','Approved','superadmin@uoh.ac.in','2026-08-06 19:44:29',NULL,NULL,NULL),(15,'Publications','cuk_publications','cuk',5,'CREATE',NULL,'{\"task_no\":\"Task 4.5\",\"publication_title\":\"An Advanced Study on Actuator Controls\",\"author_name\":\"Dr. John Doe\",\"doi_number\":\"10.1109\\/TAC.2024.001\",\"publication_date\":\"2026-08-07\",\"publication_journal\":\"IEEE Transactions on Automatic Control\",\"impact_factor\":0.1,\"approval_status\":\"Pending\"}','Idsathyan@cuk.ac.in','2026-08-06 20:01:09','Approved','superadmin@uoh.ac.in','2026-08-06 20:20:40',NULL,NULL,NULL),(17,'Progress Reports','cuk_progress_reports','cuk',4,'UPDATE',NULL,'{\":task_no\":\"Task 4.5\",\":project_title\":\"CUK Project Title Test\",\":pi_name\":\"Dr. John Doe\",\":co_pi_name\":\"Dr. Jane Smith\",\":work_package_no\":\"WP-01\",\":approved_objects\":\"Approved Objectives UAT Test\",\":methodology\":\"Methodology UAT Test\",\":summary_progress\":\"UAT Verification Summary Test 1787850188\",\":interns_trained_count\":5,\":approval_status\":\"Pending\",\":id\":4}','Idsathyan@cuk.ac.in','2026-08-27 22:33:08','Approved',NULL,NULL,NULL,NULL,NULL),(18,'Progress Reports','cuk_progress_reports','cuk',4,'UPDATE',NULL,'{\":task_no\":\"Task 4.5\",\":project_title\":\"CUK Project Title Test\",\":pi_name\":\"Dr. John Doe\",\":co_pi_name\":\"Dr. Jane Smith\",\":work_package_no\":\"WP-01\",\":approved_objects\":\"Approved Objectives UAT Test\",\":methodology\":\"Methodology UAT Test\",\":summary_progress\":\"UAT Verification Summary Test 1787850208\",\":interns_trained_count\":5,\":approval_status\":\"Pending\",\":id\":4}','Idsathyan@cuk.ac.in','2026-08-27 22:33:29','Approved',NULL,NULL,NULL,NULL,NULL),(19,'Progress Reports','cuk_progress_reports','cuk',4,'UPDATE',NULL,'{\":task_no\":\"Task 4.5\",\":project_title\":\"CUK Project Title Test\",\":pi_name\":\"Dr. John Doe\",\":co_pi_name\":\"Dr. Jane Smith\",\":work_package_no\":\"WP-01\",\":approved_objects\":\"Approved Objectives UAT Test\",\":methodology\":\"Methodology UAT Test\",\":summary_progress\":\"UAT Verification Summary Test 1787850217\",\":interns_trained_count\":5,\":approval_status\":\"Pending\",\":id\":4}','Idsathyan@cuk.ac.in','2026-08-27 22:33:37','Approved',NULL,NULL,NULL,NULL,NULL),(20,'Progress Reports','cuk_progress_reports','cuk',4,'UPDATE',NULL,'{\":task_no\":\"Task 4.5\",\":project_title\":\"CUK Project Title Test\",\":pi_name\":\"Dr. John Doe\",\":co_pi_name\":\"Dr. Jane Smith\",\":work_package_no\":\"WP-01\",\":approved_objects\":\"Approved Objectives UAT Test\",\":methodology\":\"Methodology UAT Test\",\":summary_progress\":\"UAT Verification Summary Test 1787850272\",\":interns_trained_count\":5,\":approval_status\":\"Pending\",\":id\":4}','Idsathyan@cuk.ac.in','2026-08-27 22:34:32','Approved',NULL,NULL,NULL,NULL,NULL),(21,'Progress Reports','cuk_progress_reports','cuk',4,'UPDATE',NULL,'{\":task_no\":\"Task 4.5\",\":project_title\":\"CUK Project Title Test\",\":pi_name\":\"Dr. John Doe\",\":co_pi_name\":\"Dr. Jane Smith\",\":work_package_no\":\"WP-01\",\":approved_objects\":\"Approved Objectives UAT Test\",\":methodology\":\"Methodology UAT Test\",\":summary_progress\":\"UAT Verification Summary Test 1787850281\",\":interns_trained_count\":5,\":approval_status\":\"Pending\",\":id\":4}','Idsathyan@cuk.ac.in','2026-08-27 22:34:41','Approved',NULL,NULL,NULL,NULL,NULL),(22,'Progress Reports','cuk_progress_reports','cuk',4,'UPDATE',NULL,'{\":task_no\":\"Task 4.5\",\":project_title\":\"CUK Project Title Test\",\":pi_name\":\"Dr. John Doe\",\":co_pi_name\":\"Dr. Jane Smith\",\":work_package_no\":\"WP-01\",\":approved_objects\":\"Approved Objectives UAT Test\",\":methodology\":\"Methodology UAT Test\",\":summary_progress\":\"UAT Verification Summary Test 1787850331\",\":interns_trained_count\":5,\":approval_status\":\"Pending\",\":id\":4}','Idsathyan@cuk.ac.in','2026-08-27 22:35:31','Approved',NULL,NULL,NULL,NULL,NULL),(31,'Progress Reports','cuk_progress_reports','cuk',36,'CREATE',NULL,'{\"project_title\":\"Direct Super Admin Report\",\"approval_status\":\"Approved\"}','superadmin','2026-09-08 14:30:20','Approved','superadmin','2026-09-08 14:30:20',NULL,NULL,NULL),(38,'Progress Reports','uoh_progress_reports','uoh',36,'CREATE',NULL,'{\"id\":36,\"project_title\":\"Automated E2E Test Project\",\"pi_name\":\"Dr. Smith\",\"co_pi_name\":\"Dr. Jones\",\"task_no\":\"TASK-888\",\"work_package_no\":\"WP-1\",\"approved_objects\":null,\"methodology\":null,\"summary_progress\":null,\"interns_trained_count\":0,\"created_at\":\"2026-09-08 16:20:30\",\"approval_status\":\"Pending\",\"include_publications\":1,\"include_capacity_building\":1,\"include_workshops\":1,\"include_training\":1,\"include_interns\":1,\"workshops_narrative\":null,\"training_narrative\":null,\"include_conferences\":0,\"include_webinars\":0,\"include_internships\":0,\"include_patents\":0,\"selected_publication_ids\":null,\"selected_conference_ids\":null,\"selected_webinar_ids\":null,\"selected_internship_ids\":null,\"selected_patent_ids\":null,\"selected_workshop_ids\":null,\"selected_training_ids\":null}','admin@uoh.ac.in','2026-09-08 16:20:30','Approved','superadmin@uoh.ac.in','2026-09-08 16:20:30',NULL,NULL,NULL),(39,'Progress Reports','uoh_progress_reports','uoh',36,'UPDATE','{\"id\":36,\"project_title\":\"Automated E2E Test Project\",\"pi_name\":\"Dr. Smith\",\"co_pi_name\":\"Dr. Jones\",\"task_no\":\"TASK-888\",\"work_package_no\":\"WP-1\",\"approved_objects\":null,\"methodology\":null,\"summary_progress\":null,\"interns_trained_count\":0,\"created_at\":\"2026-09-08 16:20:30\",\"approval_status\":\"Pending\",\"include_publications\":1,\"include_capacity_building\":1,\"include_workshops\":1,\"include_training\":1,\"include_interns\":1,\"workshops_narrative\":null,\"training_narrative\":null,\"include_conferences\":0,\"include_webinars\":0,\"include_internships\":0,\"include_patents\":0,\"selected_publication_ids\":null,\"selected_conference_ids\":null,\"selected_webinar_ids\":null,\"selected_internship_ids\":null,\"selected_patent_ids\":null,\"selected_workshop_ids\":null,\"selected_training_ids\":null}','{\"id\":36,\"project_title\":\"Automated E2E Test Project - Edit 1\",\"pi_name\":\"Dr. Smith\",\"co_pi_name\":\"Dr. Jones\",\"task_no\":\"TASK-888\",\"work_package_no\":\"WP-1\",\"approved_objects\":null,\"methodology\":null,\"summary_progress\":null,\"interns_trained_count\":0,\"created_at\":\"2026-09-08 16:20:30\",\"approval_status\":\"Pending\",\"include_publications\":1,\"include_capacity_building\":1,\"include_workshops\":1,\"include_training\":1,\"include_interns\":1,\"workshops_narrative\":null,\"training_narrative\":null,\"include_conferences\":0,\"include_webinars\":0,\"include_internships\":0,\"include_patents\":0,\"selected_publication_ids\":null,\"selected_conference_ids\":null,\"selected_webinar_ids\":null,\"selected_internship_ids\":null,\"selected_patent_ids\":null,\"selected_workshop_ids\":null,\"selected_training_ids\":null}','admin@uoh.ac.in','2026-09-08 16:20:30','Approved','superadmin@uoh.ac.in','2026-09-08 16:20:30',NULL,NULL,NULL),(40,'Progress Reports','uoh_progress_reports','uoh',36,'UPDATE','{\"id\":36,\"project_title\":\"Automated E2E Test Project - Edit 1\",\"pi_name\":\"Dr. Smith\",\"co_pi_name\":\"Dr. Jones\",\"task_no\":\"TASK-888\",\"work_package_no\":\"WP-1\",\"approved_objects\":null,\"methodology\":null,\"summary_progress\":null,\"interns_trained_count\":0,\"created_at\":\"2026-09-08 16:20:30\",\"approval_status\":\"Pending\",\"include_publications\":1,\"include_capacity_building\":1,\"include_workshops\":1,\"include_training\":1,\"include_interns\":1,\"workshops_narrative\":null,\"training_narrative\":null,\"include_conferences\":0,\"include_webinars\":0,\"include_internships\":0,\"include_patents\":0,\"selected_publication_ids\":null,\"selected_conference_ids\":null,\"selected_webinar_ids\":null,\"selected_internship_ids\":null,\"selected_patent_ids\":null,\"selected_workshop_ids\":null,\"selected_training_ids\":null}','{\"id\":36,\"project_title\":\"Automated E2E Test Project - Edit 2\",\"pi_name\":\"Dr. Smith\",\"co_pi_name\":\"Dr. Jones\",\"task_no\":\"TASK-888\",\"work_package_no\":\"WP-1\",\"approved_objects\":null,\"methodology\":null,\"summary_progress\":null,\"interns_trained_count\":0,\"created_at\":\"2026-09-08 16:20:30\",\"approval_status\":\"Pending\",\"include_publications\":1,\"include_capacity_building\":1,\"include_workshops\":1,\"include_training\":1,\"include_interns\":1,\"workshops_narrative\":null,\"training_narrative\":null,\"include_conferences\":0,\"include_webinars\":0,\"include_internships\":0,\"include_patents\":0,\"selected_publication_ids\":null,\"selected_conference_ids\":null,\"selected_webinar_ids\":null,\"selected_internship_ids\":null,\"selected_patent_ids\":null,\"selected_workshop_ids\":null,\"selected_training_ids\":null}','admin@uoh.ac.in','2026-09-08 16:20:30','Approved','superadmin@uoh.ac.in','2026-09-08 16:20:30',NULL,NULL,NULL),(41,'Progress Reports','uoh_progress_reports','uoh',36,'UPDATE','{\"id\":36,\"project_title\":\"Automated E2E Test Project - Edit 2\",\"pi_name\":\"Dr. Smith\",\"co_pi_name\":\"Dr. Jones\",\"task_no\":\"TASK-888\",\"work_package_no\":\"WP-1\",\"approved_objects\":null,\"methodology\":null,\"summary_progress\":null,\"interns_trained_count\":0,\"created_at\":\"2026-09-08 16:20:30\",\"approval_status\":\"Pending\",\"include_publications\":1,\"include_capacity_building\":1,\"include_workshops\":1,\"include_training\":1,\"include_interns\":1,\"workshops_narrative\":null,\"training_narrative\":null,\"include_conferences\":0,\"include_webinars\":0,\"include_internships\":0,\"include_patents\":0,\"selected_publication_ids\":null,\"selected_conference_ids\":null,\"selected_webinar_ids\":null,\"selected_internship_ids\":null,\"selected_patent_ids\":null,\"selected_workshop_ids\":null,\"selected_training_ids\":null}','{\"id\":36,\"project_title\":\"Automated E2E Test Project - Edit 3\",\"pi_name\":\"Dr. Smith\",\"co_pi_name\":\"Dr. Jones\",\"task_no\":\"TASK-888\",\"work_package_no\":\"WP-1\",\"approved_objects\":null,\"methodology\":null,\"summary_progress\":null,\"interns_trained_count\":0,\"created_at\":\"2026-09-08 16:20:30\",\"approval_status\":\"Pending\",\"include_publications\":1,\"include_capacity_building\":1,\"include_workshops\":1,\"include_training\":1,\"include_interns\":1,\"workshops_narrative\":null,\"training_narrative\":null,\"include_conferences\":0,\"include_webinars\":0,\"include_internships\":0,\"include_patents\":0,\"selected_publication_ids\":null,\"selected_conference_ids\":null,\"selected_webinar_ids\":null,\"selected_internship_ids\":null,\"selected_patent_ids\":null,\"selected_workshop_ids\":null,\"selected_training_ids\":null}','admin@uoh.ac.in','2026-09-08 16:20:30','Rejected','superadmin@uoh.ac.in','2026-09-08 16:20:30','Incomplete details provided for Edit 3.',NULL,NULL),(42,'Progress Reports','uoh_progress_reports','uoh',37,'CREATE',NULL,'{\"id\":37,\"project_title\":\"Automated E2E Test Project\",\"pi_name\":\"Dr. Smith\",\"co_pi_name\":\"Dr. Jones\",\"task_no\":\"TASK-888\",\"work_package_no\":\"WP-1\",\"approved_objects\":null,\"methodology\":null,\"summary_progress\":null,\"interns_trained_count\":0,\"created_at\":\"2026-09-08 16:20:50\",\"approval_status\":\"Pending\",\"include_publications\":1,\"include_capacity_building\":1,\"include_workshops\":1,\"include_training\":1,\"include_interns\":1,\"workshops_narrative\":null,\"training_narrative\":null,\"include_conferences\":0,\"include_webinars\":0,\"include_internships\":0,\"include_patents\":0,\"selected_publication_ids\":null,\"selected_conference_ids\":null,\"selected_webinar_ids\":null,\"selected_internship_ids\":null,\"selected_patent_ids\":null,\"selected_workshop_ids\":null,\"selected_training_ids\":null}','unknown_admin','2026-09-08 16:20:50','Approved','superadmin@uoh.ac.in','2026-09-08 16:20:50',NULL,NULL,NULL),(43,'Progress Reports','uoh_progress_reports','uoh',37,'UPDATE','{\"id\":37,\"project_title\":\"Automated E2E Test Project\",\"pi_name\":\"Dr. Smith\",\"co_pi_name\":\"Dr. Jones\",\"task_no\":\"TASK-888\",\"work_package_no\":\"WP-1\",\"approved_objects\":null,\"methodology\":null,\"summary_progress\":null,\"interns_trained_count\":0,\"created_at\":\"2026-09-08 16:20:50\",\"approval_status\":\"Pending\",\"include_publications\":1,\"include_capacity_building\":1,\"include_workshops\":1,\"include_training\":1,\"include_interns\":1,\"workshops_narrative\":null,\"training_narrative\":null,\"include_conferences\":0,\"include_webinars\":0,\"include_internships\":0,\"include_patents\":0,\"selected_publication_ids\":null,\"selected_conference_ids\":null,\"selected_webinar_ids\":null,\"selected_internship_ids\":null,\"selected_patent_ids\":null,\"selected_workshop_ids\":null,\"selected_training_ids\":null}','{\"id\":37,\"project_title\":\"Automated E2E Test Project - Edit 1\",\"pi_name\":\"Dr. Smith\",\"co_pi_name\":\"Dr. Jones\",\"task_no\":\"TASK-888\",\"work_package_no\":\"WP-1\",\"approved_objects\":null,\"methodology\":null,\"summary_progress\":null,\"interns_trained_count\":0,\"created_at\":\"2026-09-08 16:20:50\",\"approval_status\":\"Pending\",\"include_publications\":1,\"include_capacity_building\":1,\"include_workshops\":1,\"include_training\":1,\"include_interns\":1,\"workshops_narrative\":null,\"training_narrative\":null,\"include_conferences\":0,\"include_webinars\":0,\"include_internships\":0,\"include_patents\":0,\"selected_publication_ids\":null,\"selected_conference_ids\":null,\"selected_webinar_ids\":null,\"selected_internship_ids\":null,\"selected_patent_ids\":null,\"selected_workshop_ids\":null,\"selected_training_ids\":null}','unknown_admin','2026-09-08 16:20:50','Approved','superadmin@uoh.ac.in','2026-09-08 16:20:50',NULL,NULL,NULL),(44,'Progress Reports','uoh_progress_reports','uoh',37,'UPDATE','{\"id\":37,\"project_title\":\"Automated E2E Test Project - Edit 1\",\"pi_name\":\"Dr. Smith\",\"co_pi_name\":\"Dr. Jones\",\"task_no\":\"TASK-888\",\"work_package_no\":\"WP-1\",\"approved_objects\":null,\"methodology\":null,\"summary_progress\":null,\"interns_trained_count\":0,\"created_at\":\"2026-09-08 16:20:50\",\"approval_status\":\"Pending\",\"include_publications\":1,\"include_capacity_building\":1,\"include_workshops\":1,\"include_training\":1,\"include_interns\":1,\"workshops_narrative\":null,\"training_narrative\":null,\"include_conferences\":0,\"include_webinars\":0,\"include_internships\":0,\"include_patents\":0,\"selected_publication_ids\":null,\"selected_conference_ids\":null,\"selected_webinar_ids\":null,\"selected_internship_ids\":null,\"selected_patent_ids\":null,\"selected_workshop_ids\":null,\"selected_training_ids\":null}','{\"id\":37,\"project_title\":\"Automated E2E Test Project - Edit 2\",\"pi_name\":\"Dr. Smith\",\"co_pi_name\":\"Dr. Jones\",\"task_no\":\"TASK-888\",\"work_package_no\":\"WP-1\",\"approved_objects\":null,\"methodology\":null,\"summary_progress\":null,\"interns_trained_count\":0,\"created_at\":\"2026-09-08 16:20:50\",\"approval_status\":\"Pending\",\"include_publications\":1,\"include_capacity_building\":1,\"include_workshops\":1,\"include_training\":1,\"include_interns\":1,\"workshops_narrative\":null,\"training_narrative\":null,\"include_conferences\":0,\"include_webinars\":0,\"include_internships\":0,\"include_patents\":0,\"selected_publication_ids\":null,\"selected_conference_ids\":null,\"selected_webinar_ids\":null,\"selected_internship_ids\":null,\"selected_patent_ids\":null,\"selected_workshop_ids\":null,\"selected_training_ids\":null}','unknown_admin','2026-09-08 16:20:50','Approved','superadmin@uoh.ac.in','2026-09-08 16:20:50',NULL,NULL,NULL),(45,'Progress Reports','uoh_progress_reports','uoh',37,'UPDATE','{\"id\":37,\"project_title\":\"Automated E2E Test Project - Edit 2\",\"pi_name\":\"Dr. Smith\",\"co_pi_name\":\"Dr. Jones\",\"task_no\":\"TASK-888\",\"work_package_no\":\"WP-1\",\"approved_objects\":null,\"methodology\":null,\"summary_progress\":null,\"interns_trained_count\":0,\"created_at\":\"2026-09-08 16:20:50\",\"approval_status\":\"Pending\",\"include_publications\":1,\"include_capacity_building\":1,\"include_workshops\":1,\"include_training\":1,\"include_interns\":1,\"workshops_narrative\":null,\"training_narrative\":null,\"include_conferences\":0,\"include_webinars\":0,\"include_internships\":0,\"include_patents\":0,\"selected_publication_ids\":null,\"selected_conference_ids\":null,\"selected_webinar_ids\":null,\"selected_internship_ids\":null,\"selected_patent_ids\":null,\"selected_workshop_ids\":null,\"selected_training_ids\":null}','{\"id\":37,\"project_title\":\"Automated E2E Test Project - Edit 3\",\"pi_name\":\"Dr. Smith\",\"co_pi_name\":\"Dr. Jones\",\"task_no\":\"TASK-888\",\"work_package_no\":\"WP-1\",\"approved_objects\":null,\"methodology\":null,\"summary_progress\":null,\"interns_trained_count\":0,\"created_at\":\"2026-09-08 16:20:50\",\"approval_status\":\"Pending\",\"include_publications\":1,\"include_capacity_building\":1,\"include_workshops\":1,\"include_training\":1,\"include_interns\":1,\"workshops_narrative\":null,\"training_narrative\":null,\"include_conferences\":0,\"include_webinars\":0,\"include_internships\":0,\"include_patents\":0,\"selected_publication_ids\":null,\"selected_conference_ids\":null,\"selected_webinar_ids\":null,\"selected_internship_ids\":null,\"selected_patent_ids\":null,\"selected_workshop_ids\":null,\"selected_training_ids\":null}','unknown_admin','2026-09-08 16:20:50','Rejected','superadmin@uoh.ac.in','2026-09-08 16:20:50','Incomplete details provided for Edit 3.',NULL,NULL),(46,'Progress Reports','uoh_progress_reports','uoh',38,'CREATE',NULL,'{\"id\":38,\"project_title\":\"E2E Flow Test Report\",\"pi_name\":\"Dr. Alan\",\"co_pi_name\":\"Dr. Beth\",\"task_no\":\"TASK-999\",\"work_package_no\":\"WP-2\",\"approved_objects\":null,\"methodology\":null,\"summary_progress\":null,\"interns_trained_count\":0,\"created_at\":\"2026-09-08 16:47:22\",\"approval_status\":\"Pending\",\"include_publications\":1,\"include_capacity_building\":1,\"include_workshops\":1,\"include_training\":1,\"include_interns\":1,\"workshops_narrative\":null,\"training_narrative\":null,\"include_conferences\":0,\"include_webinars\":0,\"include_internships\":0,\"include_patents\":0,\"selected_publication_ids\":null,\"selected_conference_ids\":null,\"selected_webinar_ids\":null,\"selected_internship_ids\":null,\"selected_patent_ids\":null,\"selected_workshop_ids\":null,\"selected_training_ids\":null}','admin@uoh.ac.in','2026-09-08 16:47:22','Approved','superadmin@uoh.ac.in','2026-09-08 16:47:22',NULL,NULL,NULL),(47,'Progress Reports','uoh_progress_reports','uoh',38,'UPDATE','{\"id\":38,\"project_title\":\"E2E Flow Test Report\",\"pi_name\":\"Dr. Alan\",\"co_pi_name\":\"Dr. Beth\",\"task_no\":\"TASK-999\",\"work_package_no\":\"WP-2\",\"approved_objects\":null,\"methodology\":null,\"summary_progress\":null,\"interns_trained_count\":0,\"created_at\":\"2026-09-08 16:47:22\",\"approval_status\":\"Pending\",\"include_publications\":1,\"include_capacity_building\":1,\"include_workshops\":1,\"include_training\":1,\"include_interns\":1,\"workshops_narrative\":null,\"training_narrative\":null,\"include_conferences\":0,\"include_webinars\":0,\"include_internships\":0,\"include_patents\":0,\"selected_publication_ids\":null,\"selected_conference_ids\":null,\"selected_webinar_ids\":null,\"selected_internship_ids\":null,\"selected_patent_ids\":null,\"selected_workshop_ids\":null,\"selected_training_ids\":null}','{\"id\":38,\"project_title\":\"E2E Flow Test Report - Update 1\",\"pi_name\":\"Dr. Alan\",\"co_pi_name\":\"Dr. Beth\",\"task_no\":\"TASK-999\",\"work_package_no\":\"WP-2\",\"approved_objects\":null,\"methodology\":null,\"summary_progress\":null,\"interns_trained_count\":0,\"created_at\":\"2026-09-08 16:47:22\",\"approval_status\":\"Pending\",\"include_publications\":1,\"include_capacity_building\":1,\"include_workshops\":1,\"include_training\":1,\"include_interns\":1,\"workshops_narrative\":null,\"training_narrative\":null,\"include_conferences\":0,\"include_webinars\":0,\"include_internships\":0,\"include_patents\":0,\"selected_publication_ids\":null,\"selected_conference_ids\":null,\"selected_webinar_ids\":null,\"selected_internship_ids\":null,\"selected_patent_ids\":null,\"selected_workshop_ids\":null,\"selected_training_ids\":null}','admin@uoh.ac.in','2026-09-08 16:47:22','Approved','superadmin@uoh.ac.in','2026-09-08 16:47:22',NULL,NULL,NULL),(48,'Progress Reports','uoh_progress_reports','uoh',38,'UPDATE','{\"id\":38,\"project_title\":\"E2E Flow Test Report - Update 1\",\"pi_name\":\"Dr. Alan\",\"co_pi_name\":\"Dr. Beth\",\"task_no\":\"TASK-999\",\"work_package_no\":\"WP-2\",\"approved_objects\":null,\"methodology\":null,\"summary_progress\":null,\"interns_trained_count\":0,\"created_at\":\"2026-09-08 16:47:22\",\"approval_status\":\"Pending\",\"include_publications\":1,\"include_capacity_building\":1,\"include_workshops\":1,\"include_training\":1,\"include_interns\":1,\"workshops_narrative\":null,\"training_narrative\":null,\"include_conferences\":0,\"include_webinars\":0,\"include_internships\":0,\"include_patents\":0,\"selected_publication_ids\":null,\"selected_conference_ids\":null,\"selected_webinar_ids\":null,\"selected_internship_ids\":null,\"selected_patent_ids\":null,\"selected_workshop_ids\":null,\"selected_training_ids\":null}','{\"id\":38,\"project_title\":\"E2E Flow Test Report - Update 2\",\"pi_name\":\"Dr. Alan\",\"co_pi_name\":\"Dr. Beth\",\"task_no\":\"TASK-999\",\"work_package_no\":\"WP-2\",\"approved_objects\":null,\"methodology\":null,\"summary_progress\":null,\"interns_trained_count\":0,\"created_at\":\"2026-09-08 16:47:22\",\"approval_status\":\"Pending\",\"include_publications\":1,\"include_capacity_building\":1,\"include_workshops\":1,\"include_training\":1,\"include_interns\":1,\"workshops_narrative\":null,\"training_narrative\":null,\"include_conferences\":0,\"include_webinars\":0,\"include_internships\":0,\"include_patents\":0,\"selected_publication_ids\":null,\"selected_conference_ids\":null,\"selected_webinar_ids\":null,\"selected_internship_ids\":null,\"selected_patent_ids\":null,\"selected_workshop_ids\":null,\"selected_training_ids\":null}','admin@uoh.ac.in','2026-09-08 16:47:22','Approved','superadmin@uoh.ac.in','2026-09-08 16:47:22',NULL,NULL,NULL),(49,'Progress Reports','uoh_progress_reports','uoh',38,'UPDATE','{\"id\":38,\"project_title\":\"E2E Flow Test Report - Update 2\",\"pi_name\":\"Dr. Alan\",\"co_pi_name\":\"Dr. Beth\",\"task_no\":\"TASK-999\",\"work_package_no\":\"WP-2\",\"approved_objects\":null,\"methodology\":null,\"summary_progress\":null,\"interns_trained_count\":0,\"created_at\":\"2026-09-08 16:47:22\",\"approval_status\":\"Pending\",\"include_publications\":1,\"include_capacity_building\":1,\"include_workshops\":1,\"include_training\":1,\"include_interns\":1,\"workshops_narrative\":null,\"training_narrative\":null,\"include_conferences\":0,\"include_webinars\":0,\"include_internships\":0,\"include_patents\":0,\"selected_publication_ids\":null,\"selected_conference_ids\":null,\"selected_webinar_ids\":null,\"selected_internship_ids\":null,\"selected_patent_ids\":null,\"selected_workshop_ids\":null,\"selected_training_ids\":null}','{\"id\":38,\"project_title\":\"E2E Flow Test Report - Update 3\",\"pi_name\":\"Dr. Alan\",\"co_pi_name\":\"Dr. Beth\",\"task_no\":\"TASK-999\",\"work_package_no\":\"WP-2\",\"approved_objects\":null,\"methodology\":null,\"summary_progress\":null,\"interns_trained_count\":0,\"created_at\":\"2026-09-08 16:47:22\",\"approval_status\":\"Pending\",\"include_publications\":1,\"include_capacity_building\":1,\"include_workshops\":1,\"include_training\":1,\"include_interns\":1,\"workshops_narrative\":null,\"training_narrative\":null,\"include_conferences\":0,\"include_webinars\":0,\"include_internships\":0,\"include_patents\":0,\"selected_publication_ids\":null,\"selected_conference_ids\":null,\"selected_webinar_ids\":null,\"selected_internship_ids\":null,\"selected_patent_ids\":null,\"selected_workshop_ids\":null,\"selected_training_ids\":null}','admin@uoh.ac.in','2026-09-08 16:47:22','Rejected','superadmin@uoh.ac.in','2026-09-08 16:47:22','Rejection Test: Insufficient experimental data',NULL,NULL),(52,'Progress Reports','cuk_progress_reports','cuk',28,'UPDATE','{\"id\":28,\"project_title\":\"Quantum Computing Initiative\",\"pi_name\":\"Dr. Alice\",\"co_pi_name\":null,\"task_no\":\"UAT-TEST-TASK-01\",\"work_package_no\":null,\"approved_objects\":\"Obj 1, Obj 2\",\"methodology\":\"Method A\",\"summary_progress\":\"Progress updated to 75%\",\"interns_trained_count\":0,\"created_at\":\"2026-08-31 16:10:54\",\"approval_status\":\"Approved\",\"include_publications\":1,\"include_capacity_building\":1,\"include_workshops\":1,\"include_training\":0,\"include_interns\":1,\"workshops_narrative\":null,\"training_narrative\":null,\"include_conferences\":0,\"include_webinars\":0,\"include_internships\":0,\"include_patents\":0,\"selected_publication_ids\":null,\"selected_conference_ids\":null,\"selected_webinar_ids\":null,\"selected_internship_ids\":null,\"selected_patent_ids\":null,\"selected_workshop_ids\":null,\"selected_training_ids\":null}','{\"id\":28,\"project_title\":\"Quantum Computing Initiative\",\"pi_name\":\"Dr. Alice\",\"co_pi_name\":\"\",\"task_no\":\"UAT-TEST-TASK-01\",\"work_package_no\":\"\",\"approved_objects\":\"Obj 1, Obj 2\",\"methodology\":\"Method A\",\"summary_progress\":\"Progress updated to 75%\",\"interns_trained_count\":0,\"created_at\":\"2026-08-31 16:10:54\",\"approval_status\":\"Pending\",\"include_publications\":0,\"include_capacity_building\":1,\"include_workshops\":1,\"include_training\":0,\"include_interns\":1,\"workshops_narrative\":null,\"training_narrative\":null,\"include_conferences\":0,\"include_webinars\":0,\"include_internships\":0,\"include_patents\":0,\"selected_publication_ids\":\"[]\",\"selected_conference_ids\":\"[]\",\"selected_webinar_ids\":\"[]\",\"selected_internship_ids\":\"[]\",\"selected_patent_ids\":\"[]\",\"selected_workshop_ids\":\"[]\",\"selected_training_ids\":\"[]\"}','Idsathyan@cuk.ac.in','2026-09-09 11:31:56','Approved','superadmin@uoh.ac.in','2026-11-03 14:35:21',NULL,NULL,NULL),(54,'Publications','mgu_publications','mgu',22,'CREATE',NULL,'{\"task_no\":\"2\",\"publication_title\":\"gandhi\",\"author_name\":\"saffadsf\",\"doi_number\":\"0022\",\"publication_date\":\"2026-09-23\",\"publication_journal\":\"vuih\",\"impact_factor\":0.04,\"approval_status\":\"Pending\",\"publication_type\":\"Joint\",\"participating_institutes\":[\"mgu\",\"uoh\"],\"owner_institute\":\"mgu\"}','radhakrishnanek@mgu.ac.in','2026-09-10 17:28:54','Approved','superadmin@uoh.ac.in','2026-09-10 17:29:38',NULL,NULL,NULL),(55,'Publications','mgu_publications','mgu',23,'CREATE',NULL,'{\"task_no\":\"2\",\"publication_title\":\"gandhi\",\"author_name\":\"saffadsf\",\"doi_number\":\"0022\",\"publication_date\":\"2026-09-23\",\"publication_journal\":\"vuih\",\"impact_factor\":0.03,\"approval_status\":\"Pending\",\"publication_type\":\"Joint\",\"participating_institutes\":[\"mgu\",\"uoh\"],\"owner_institute\":\"mgu\"}','radhakrishnanek@mgu.ac.in','2026-09-10 17:40:01','Approved','superadmin@uoh.ac.in','2026-09-10 17:40:48',NULL,NULL,NULL),(76,'Publications','cuk_publications','cuk',46,'CREATE',NULL,'{\"task_no\":\"TASK-UI-JOINT\",\"publication_title\":\"Comprehensive Multi-Institute Collaborative Study\",\"author_name\":\"Dr. A. Researcher et al.\",\"doi_number\":\"10.1000\\/ui-joint-test\",\"publication_date\":\"2026-09-25\",\"publication_journal\":\"International Journal of Multi-Institutes\",\"impact_factor\":5.5,\"approval_status\":\"Pending\",\"publication_type\":\"Joint\",\"participating_institutes\":[\"cuk\",\"mgu\",\"ou\",\"svu\",\"uoh\"],\"owner_institute\":\"cuk\"}','Idsathyan@cuk.ac.in','2026-09-25 18:05:17','Approved','superadmin@uoh.ac.in','2026-09-25 18:47:52',NULL,NULL,NULL),(77,'Progress Reports','uoh_progress_reports','uoh',13,'UPDATE','{\"id\":13,\"project_title\":\"anrf\",\"pi_name\":\"\",\"co_pi_name\":\"\",\"task_no\":\"2\",\"work_package_no\":\"\",\"approved_objects\":\"\",\"methodology\":\"\",\"summary_progress\":\"Persistence check\",\"interns_trained_count\":0,\"created_at\":\"2026-08-27 11:57:47\",\"approval_status\":\"Approved\",\"include_publications\":1,\"include_capacity_building\":1,\"include_workshops\":1,\"include_training\":1,\"include_interns\":1,\"workshops_narrative\":null,\"training_narrative\":null,\"include_conferences\":0,\"include_webinars\":0,\"include_internships\":0,\"include_patents\":0,\"selected_publication_ids\":null,\"selected_conference_ids\":null,\"selected_webinar_ids\":null,\"selected_internship_ids\":null,\"selected_patent_ids\":null,\"selected_workshop_ids\":null,\"selected_training_ids\":null}','{\"id\":13,\"project_title\":\"Test Project\",\"pi_name\":\"Dr. Gutti\",\"co_pi_name\":\"\",\"task_no\":\"2\",\"work_package_no\":\"\",\"approved_objects\":\"\",\"methodology\":\"\",\"summary_progress\":\"Testing Update 1792213584\",\"interns_trained_count\":0,\"created_at\":\"2026-08-27 11:57:47\",\"approval_status\":\"Approved\",\"include_publications\":0,\"include_capacity_building\":0,\"include_workshops\":0,\"include_training\":0,\"include_interns\":0,\"workshops_narrative\":null,\"training_narrative\":null,\"include_conferences\":0,\"include_webinars\":0,\"include_internships\":0,\"include_patents\":0,\"selected_publication_ids\":\"[]\",\"selected_conference_ids\":\"[]\",\"selected_webinar_ids\":\"[]\",\"selected_internship_ids\":\"[]\",\"selected_patent_ids\":\"[]\",\"selected_workshop_ids\":\"[]\",\"selected_training_ids\":\"[]\"}','superadmin','2026-10-17 10:36:24','Approved','superadmin','2026-10-17 10:36:24',NULL,NULL,NULL),(78,'Progress Reports','cuk_progress_reports','cuk',4,'UPDATE','{\"id\":4,\"project_title\":\"CUK Project Title Test\",\"pi_name\":\"Dr. John Doe\",\"co_pi_name\":\"Dr. Jane Smith\",\"task_no\":\"Task 4.5\",\"work_package_no\":\"WP-01\",\"approved_objects\":\"Approved Objectives UAT Test\",\"methodology\":\"Methodology UAT Test\",\"summary_progress\":\"UAT Verification Summary Test 1787850331\",\"interns_trained_count\":5,\"created_at\":\"2026-08-06 11:34:39\",\"approval_status\":\"Approved\",\"include_publications\":1,\"include_capacity_building\":1,\"include_workshops\":1,\"include_training\":1,\"include_interns\":1,\"workshops_narrative\":null,\"training_narrative\":null,\"include_conferences\":0,\"include_webinars\":0,\"include_internships\":0,\"include_patents\":0,\"selected_publication_ids\":null,\"selected_conference_ids\":null,\"selected_webinar_ids\":null,\"selected_internship_ids\":null,\"selected_patent_ids\":null,\"selected_workshop_ids\":null,\"selected_training_ids\":null}','{\"id\":4,\"project_title\":\"CUK Project Title Test\",\"pi_name\":\"Dr. John Doe\",\"co_pi_name\":\"Dr. Jane Smith\",\"task_no\":\"Task 4.5\",\"work_package_no\":\"WP-01\",\"approved_objects\":\"Approved Objectives UAT Test\",\"methodology\":\"Methodology UAT Test\",\"summary_progress\":\"UAT Verification Summary Test 1792213623\",\"interns_trained_count\":5,\"created_at\":\"2026-08-06 11:34:39\",\"approval_status\":\"Pending\",\"include_publications\":0,\"include_capacity_building\":0,\"include_workshops\":0,\"include_training\":0,\"include_interns\":0,\"workshops_narrative\":null,\"training_narrative\":null,\"include_conferences\":0,\"include_webinars\":0,\"include_internships\":0,\"include_patents\":0,\"selected_publication_ids\":\"[]\",\"selected_conference_ids\":\"[]\",\"selected_webinar_ids\":\"[]\",\"selected_internship_ids\":\"[]\",\"selected_patent_ids\":\"[]\",\"selected_workshop_ids\":\"[]\",\"selected_training_ids\":\"[]\"}','Idsathyan@cuk.ac.in','2026-10-17 10:37:03','Approved',NULL,NULL,NULL,NULL,NULL),(79,'Progress Reports','uoh_progress_reports','uoh',13,'UPDATE','{\"id\":13,\"project_title\":\"Test Project\",\"pi_name\":\"Dr. Gutti\",\"co_pi_name\":\"\",\"task_no\":\"2\",\"work_package_no\":\"\",\"approved_objects\":\"\",\"methodology\":\"\",\"summary_progress\":\"Testing Update 1792213584\",\"interns_trained_count\":0,\"created_at\":\"2026-08-27 11:57:47\",\"approval_status\":\"Approved\",\"include_publications\":0,\"include_capacity_building\":0,\"include_workshops\":0,\"include_training\":0,\"include_interns\":0,\"workshops_narrative\":null,\"training_narrative\":null,\"include_conferences\":0,\"include_webinars\":0,\"include_internships\":0,\"include_patents\":0,\"selected_publication_ids\":\"[]\",\"selected_conference_ids\":\"[]\",\"selected_webinar_ids\":\"[]\",\"selected_internship_ids\":\"[]\",\"selected_patent_ids\":\"[]\",\"selected_workshop_ids\":\"[]\",\"selected_training_ids\":\"[]\"}','{\"id\":13,\"project_title\":\"Test Project\",\"pi_name\":\"Dr. Gutti\",\"co_pi_name\":\"Co-PI\",\"task_no\":\"2\",\"work_package_no\":\"WP-2\",\"approved_objects\":\"Objectives #13\",\"methodology\":\"Methodology #13\",\"summary_progress\":\"Super Admin Edit Test 1792213623\",\"interns_trained_count\":0,\"created_at\":\"2026-08-27 11:57:47\",\"approval_status\":\"Approved\",\"include_publications\":0,\"include_capacity_building\":0,\"include_workshops\":0,\"include_training\":0,\"include_interns\":0,\"workshops_narrative\":null,\"training_narrative\":null,\"include_conferences\":0,\"include_webinars\":0,\"include_internships\":0,\"include_patents\":0,\"selected_publication_ids\":\"[]\",\"selected_conference_ids\":\"[]\",\"selected_webinar_ids\":\"[]\",\"selected_internship_ids\":\"[]\",\"selected_patent_ids\":\"[]\",\"selected_workshop_ids\":\"[]\",\"selected_training_ids\":\"[]\"}','superadmin','2026-10-17 10:37:03','Approved','superadmin','2026-10-17 10:37:03',NULL,NULL,NULL),(80,'Progress Reports','uoh_progress_reports','uoh',13,'UPDATE','{\"id\":13,\"project_title\":\"Test Project\",\"pi_name\":\"Dr. Gutti\",\"co_pi_name\":\"Co-PI\",\"task_no\":\"2\",\"work_package_no\":\"WP-2\",\"approved_objects\":\"Objectives #13\",\"methodology\":\"Methodology #13\",\"summary_progress\":\"Super Admin Edit Test 1792213623\",\"interns_trained_count\":0,\"created_at\":\"2026-08-27 11:57:47\",\"approval_status\":\"Approved\",\"include_publications\":0,\"include_capacity_building\":0,\"include_workshops\":0,\"include_training\":0,\"include_interns\":0,\"workshops_narrative\":null,\"training_narrative\":null,\"include_conferences\":0,\"include_webinars\":0,\"include_internships\":0,\"include_patents\":0,\"selected_publication_ids\":\"[]\",\"selected_conference_ids\":\"[]\",\"selected_webinar_ids\":\"[]\",\"selected_internship_ids\":\"[]\",\"selected_patent_ids\":\"[]\",\"selected_workshop_ids\":\"[]\",\"selected_training_ids\":\"[]\"}','{\"id\":13,\"project_title\":\"Test Project\",\"pi_name\":\"Dr. Gutti\",\"co_pi_name\":\"\",\"task_no\":\"2\",\"work_package_no\":\"\",\"approved_objects\":\"\",\"methodology\":\"\",\"summary_progress\":\"Persistence check\",\"interns_trained_count\":0,\"created_at\":\"2026-08-27 11:57:47\",\"approval_status\":\"Approved\",\"include_publications\":0,\"include_capacity_building\":0,\"include_workshops\":0,\"include_training\":0,\"include_interns\":0,\"workshops_narrative\":null,\"training_narrative\":null,\"include_conferences\":0,\"include_webinars\":0,\"include_internships\":0,\"include_patents\":0,\"selected_publication_ids\":\"[]\",\"selected_conference_ids\":\"[]\",\"selected_webinar_ids\":\"[]\",\"selected_internship_ids\":\"[]\",\"selected_patent_ids\":\"[]\",\"selected_workshop_ids\":\"[]\",\"selected_training_ids\":\"[]\"}','superadmin','2026-10-17 10:37:03','Approved','superadmin','2026-10-17 10:37:03',NULL,NULL,NULL),(81,'Progress Reports','cuk_progress_reports','cuk',4,'UPDATE','{\"id\":4,\"project_title\":\"CUK Project Title Test\",\"pi_name\":\"Dr. John Doe\",\"co_pi_name\":\"Dr. Jane Smith\",\"task_no\":\"Task 4.5\",\"work_package_no\":\"WP-01\",\"trl_level\":null,\"trl_notes\":null,\"approved_objects\":\"Approved Objectives UAT Test\",\"methodology\":\"Methodology UAT Test\",\"summary_progress\":\"UAT Verification Summary Test 1792213623\",\"interns_trained_count\":5,\"created_at\":\"2026-08-06 11:34:39\",\"approval_status\":\"Approved\",\"include_publications\":0,\"include_capacity_building\":0,\"include_workshops\":0,\"include_training\":0,\"include_interns\":0,\"workshops_narrative\":null,\"training_narrative\":null,\"include_conferences\":0,\"include_webinars\":0,\"include_internships\":0,\"include_patents\":0,\"selected_publication_ids\":\"[]\",\"selected_conference_ids\":\"[]\",\"selected_webinar_ids\":\"[]\",\"selected_internship_ids\":\"[]\",\"selected_patent_ids\":\"[]\",\"selected_workshop_ids\":\"[]\",\"selected_training_ids\":\"[]\"}','{\"id\":4,\"project_title\":\"CUK Project Title Test\",\"pi_name\":\"Dr. John Doe\",\"co_pi_name\":\"Dr. Jane Smith\",\"task_no\":\"Task 4.5\",\"work_package_no\":\"WP-01\",\"trl_level\":4,\"trl_notes\":\"Laboratory breadboard validation test\",\"approved_objects\":\"Approved Objectives UAT Test\",\"methodology\":\"Methodology UAT Test\",\"summary_progress\":\"UAT Verification Summary Test 1792213623\",\"interns_trained_count\":5,\"created_at\":\"2026-08-06 11:34:39\",\"approval_status\":\"Pending\",\"include_publications\":0,\"include_capacity_building\":0,\"include_workshops\":0,\"include_training\":0,\"include_interns\":0,\"workshops_narrative\":null,\"training_narrative\":null,\"include_conferences\":0,\"include_webinars\":0,\"include_internships\":0,\"include_patents\":0,\"selected_publication_ids\":\"[]\",\"selected_conference_ids\":\"[]\",\"selected_webinar_ids\":\"[]\",\"selected_internship_ids\":\"[]\",\"selected_patent_ids\":\"[]\",\"selected_workshop_ids\":\"[]\",\"selected_training_ids\":\"[]\"}','Idsathyan@cuk.ac.in','2026-10-26 21:04:45','Approved',NULL,NULL,NULL,NULL,NULL),(82,'Progress Reports','cuk_progress_reports','cuk',4,'UPDATE','{\"id\":4,\"project_title\":\"CUK Project Title Test\",\"pi_name\":\"Dr. John Doe\",\"co_pi_name\":\"Dr. Jane Smith\",\"task_no\":\"Task 4.5\",\"work_package_no\":\"WP-01\",\"trl_level\":null,\"trl_notes\":null,\"approved_objects\":\"Approved Objectives UAT Test\",\"methodology\":\"Methodology UAT Test\",\"summary_progress\":\"UAT Verification Summary Test 1792213623\",\"interns_trained_count\":5,\"created_at\":\"2026-08-06 11:34:39\",\"approval_status\":\"Pending\",\"include_publications\":0,\"include_capacity_building\":0,\"include_workshops\":0,\"include_training\":0,\"include_interns\":0,\"workshops_narrative\":null,\"training_narrative\":null,\"include_conferences\":0,\"include_webinars\":0,\"include_internships\":0,\"include_patents\":0,\"selected_publication_ids\":\"[]\",\"selected_conference_ids\":\"[]\",\"selected_webinar_ids\":\"[]\",\"selected_internship_ids\":\"[]\",\"selected_patent_ids\":\"[]\",\"selected_workshop_ids\":\"[]\",\"selected_training_ids\":\"[]\"}','{\"id\":4,\"project_title\":\"CUK Project Title Test\",\"pi_name\":\"Dr. John Doe\",\"co_pi_name\":\"Dr. Jane Smith\",\"task_no\":\"Task 4.5\",\"work_package_no\":\"WP-01\",\"trl_level\":4,\"trl_notes\":\"Laboratory breadboard validation test\",\"approved_objects\":\"Approved Objectives UAT Test\",\"methodology\":\"Methodology UAT Test\",\"summary_progress\":\"UAT Verification Summary Test 1792213623\",\"interns_trained_count\":5,\"created_at\":\"2026-08-06 11:34:39\",\"approval_status\":\"Pending\",\"include_publications\":0,\"include_capacity_building\":0,\"include_workshops\":0,\"include_training\":0,\"include_interns\":0,\"workshops_narrative\":null,\"training_narrative\":null,\"include_conferences\":0,\"include_webinars\":0,\"include_internships\":0,\"include_patents\":0,\"selected_publication_ids\":\"[]\",\"selected_conference_ids\":\"[]\",\"selected_webinar_ids\":\"[]\",\"selected_internship_ids\":\"[]\",\"selected_patent_ids\":\"[]\",\"selected_workshop_ids\":\"[]\",\"selected_training_ids\":\"[]\"}','Idsathyan@cuk.ac.in','2026-10-26 21:06:01','Approved',NULL,NULL,NULL,NULL,NULL),(83,'Progress Reports','cuk_progress_reports','cuk',4,'UPDATE','{\"id\":4,\"project_title\":\"CUK Project Title Test\",\"pi_name\":\"Dr. John Doe\",\"co_pi_name\":\"Dr. Jane Smith\",\"task_no\":\"Task 4.5\",\"work_package_no\":\"WP-01\",\"trl_level\":null,\"trl_notes\":null,\"approved_objects\":\"Approved Objectives UAT Test\",\"methodology\":\"Methodology UAT Test\",\"summary_progress\":\"UAT Verification Summary Test 1792213623\",\"interns_trained_count\":5,\"created_at\":\"2026-08-06 11:34:39\",\"approval_status\":\"Pending\",\"include_publications\":0,\"include_capacity_building\":0,\"include_workshops\":0,\"include_training\":0,\"include_interns\":0,\"workshops_narrative\":null,\"training_narrative\":null,\"include_conferences\":0,\"include_webinars\":0,\"include_internships\":0,\"include_patents\":0,\"selected_publication_ids\":\"[]\",\"selected_conference_ids\":\"[]\",\"selected_webinar_ids\":\"[]\",\"selected_internship_ids\":\"[]\",\"selected_patent_ids\":\"[]\",\"selected_workshop_ids\":\"[]\",\"selected_training_ids\":\"[]\"}','{\"id\":4,\"project_title\":\"CUK Project Title Test\",\"pi_name\":\"Dr. John Doe\",\"co_pi_name\":\"Dr. Jane Smith\",\"task_no\":\"Task 4.5\",\"work_package_no\":\"WP-01\",\"trl_level\":4,\"trl_notes\":\"Laboratory breadboard validation test\",\"approved_objects\":\"Approved Objectives UAT Test\",\"methodology\":\"Methodology UAT Test\",\"summary_progress\":\"UAT Verification Summary Test 1792213623\",\"interns_trained_count\":5,\"created_at\":\"2026-08-06 11:34:39\",\"approval_status\":\"Pending\",\"include_publications\":0,\"include_capacity_building\":0,\"include_workshops\":0,\"include_training\":0,\"include_interns\":0,\"workshops_narrative\":null,\"training_narrative\":null,\"include_conferences\":0,\"include_webinars\":0,\"include_internships\":0,\"include_patents\":0,\"selected_publication_ids\":\"[]\",\"selected_conference_ids\":\"[]\",\"selected_webinar_ids\":\"[]\",\"selected_internship_ids\":\"[]\",\"selected_patent_ids\":\"[]\",\"selected_workshop_ids\":\"[]\",\"selected_training_ids\":\"[]\"}','Idsathyan@cuk.ac.in','2026-10-26 21:17:47','Approved',NULL,NULL,NULL,NULL,NULL),(84,'Progress Reports','cuk_progress_reports','cuk',4,'UPDATE','{\"id\":4,\"project_title\":\"CUK Project Title Test\",\"pi_name\":\"Dr. John Doe\",\"co_pi_name\":\"Dr. Jane Smith\",\"task_no\":\"Task 4.5\",\"work_package_no\":\"WP-01\",\"trl_level\":null,\"trl_notes\":null,\"approved_objects\":\"Approved Objectives UAT Test\",\"methodology\":\"Methodology UAT Test\",\"summary_progress\":\"UAT Verification Summary Test 1792213623\",\"interns_trained_count\":5,\"created_at\":\"2026-08-06 11:34:39\",\"approval_status\":\"Pending\",\"include_publications\":0,\"include_capacity_building\":0,\"include_workshops\":0,\"include_training\":0,\"include_interns\":0,\"workshops_narrative\":null,\"training_narrative\":null,\"include_conferences\":0,\"include_webinars\":0,\"include_internships\":0,\"include_patents\":0,\"selected_publication_ids\":\"[]\",\"selected_conference_ids\":\"[]\",\"selected_webinar_ids\":\"[]\",\"selected_internship_ids\":\"[]\",\"selected_patent_ids\":\"[]\",\"selected_workshop_ids\":\"[]\",\"selected_training_ids\":\"[]\"}','{\"id\":4,\"project_title\":\"CUK Project Title Test\",\"pi_name\":\"Dr. John Doe\",\"co_pi_name\":\"Dr. Jane Smith\",\"task_no\":\"Task 4.5\",\"work_package_no\":\"WP-01\",\"trl_level\":4,\"trl_notes\":\"Laboratory breadboard validation test\",\"approved_objects\":\"Approved Objectives UAT Test\",\"methodology\":\"Methodology UAT Test\",\"summary_progress\":\"UAT Verification Summary Test 1792213623\",\"interns_trained_count\":5,\"created_at\":\"2026-08-06 11:34:39\",\"approval_status\":\"Pending\",\"include_publications\":0,\"include_capacity_building\":0,\"include_workshops\":0,\"include_training\":0,\"include_interns\":0,\"workshops_narrative\":null,\"training_narrative\":null,\"include_conferences\":0,\"include_webinars\":0,\"include_internships\":0,\"include_patents\":0,\"selected_publication_ids\":\"[]\",\"selected_conference_ids\":\"[]\",\"selected_webinar_ids\":\"[]\",\"selected_internship_ids\":\"[]\",\"selected_patent_ids\":\"[]\",\"selected_workshop_ids\":\"[]\",\"selected_training_ids\":\"[]\"}','Idsathyan@cuk.ac.in','2026-10-26 21:23:38','Approved','superadmin@uoh.ac.in','2026-10-27 12:57:58',NULL,NULL,NULL),(89,'Progress Reports','uoh_progress_reports','uoh',13,'UPDATE','{\"id\":13,\"project_title\":\"Test Project\",\"pi_name\":\"Dr. Gutti\",\"co_pi_name\":\"\",\"task_no\":\"2\",\"work_package_no\":\"\",\"trl_level\":null,\"trl_notes\":null,\"approved_objects\":\"\",\"methodology\":\"\",\"summary_progress\":\"Persistence check\",\"interns_trained_count\":0,\"created_at\":\"2026-08-27 11:57:47\",\"approval_status\":\"Approved\",\"include_publications\":0,\"include_capacity_building\":0,\"include_workshops\":0,\"include_training\":0,\"include_interns\":0,\"workshops_narrative\":null,\"training_narrative\":null,\"include_conferences\":0,\"include_webinars\":0,\"include_internships\":0,\"include_patents\":0,\"selected_publication_ids\":\"[]\",\"selected_conference_ids\":\"[]\",\"selected_webinar_ids\":\"[]\",\"selected_internship_ids\":\"[]\",\"selected_patent_ids\":\"[]\",\"selected_workshop_ids\":\"[]\",\"selected_training_ids\":\"[]\"}','{\"id\":13,\"project_title\":\"Test Project\",\"pi_name\":\"Dr. Gutti\",\"co_pi_name\":\"Co-PI\",\"task_no\":\"2\",\"work_package_no\":\"WP-2\",\"trl_level\":null,\"trl_notes\":null,\"approved_objects\":\"Objectives #13\",\"methodology\":\"Methodology #13\",\"summary_progress\":\"Super Admin Edit Test 1793676277\",\"interns_trained_count\":0,\"created_at\":\"2026-08-27 11:57:47\",\"approval_status\":\"Approved\",\"include_publications\":0,\"include_capacity_building\":0,\"include_workshops\":0,\"include_training\":0,\"include_interns\":0,\"workshops_narrative\":null,\"training_narrative\":null,\"include_conferences\":0,\"include_webinars\":0,\"include_internships\":0,\"include_patents\":0,\"selected_publication_ids\":\"[]\",\"selected_conference_ids\":\"[]\",\"selected_webinar_ids\":\"[]\",\"selected_internship_ids\":\"[]\",\"selected_patent_ids\":\"[]\",\"selected_workshop_ids\":\"[]\",\"selected_training_ids\":\"[]\"}','superadmin','2026-11-03 08:54:37','Approved','superadmin','2026-11-03 08:54:37',NULL,NULL,NULL),(90,'Progress Reports','uoh_progress_reports','uoh',13,'UPDATE','{\"id\":13,\"project_title\":\"Test Project\",\"pi_name\":\"Dr. Gutti\",\"co_pi_name\":\"Co-PI\",\"task_no\":\"2\",\"work_package_no\":\"WP-2\",\"trl_level\":null,\"trl_notes\":null,\"approved_objects\":\"Objectives #13\",\"methodology\":\"Methodology #13\",\"summary_progress\":\"Super Admin Edit Test 1793676277\",\"interns_trained_count\":0,\"created_at\":\"2026-08-27 11:57:47\",\"approval_status\":\"Approved\",\"include_publications\":0,\"include_capacity_building\":0,\"include_workshops\":0,\"include_training\":0,\"include_interns\":0,\"workshops_narrative\":null,\"training_narrative\":null,\"include_conferences\":0,\"include_webinars\":0,\"include_internships\":0,\"include_patents\":0,\"selected_publication_ids\":\"[]\",\"selected_conference_ids\":\"[]\",\"selected_webinar_ids\":\"[]\",\"selected_internship_ids\":\"[]\",\"selected_patent_ids\":\"[]\",\"selected_workshop_ids\":\"[]\",\"selected_training_ids\":\"[]\"}','{\"id\":13,\"project_title\":\"Test Project\",\"pi_name\":\"Dr. Gutti\",\"co_pi_name\":\"\",\"task_no\":\"2\",\"work_package_no\":\"\",\"trl_level\":null,\"trl_notes\":null,\"approved_objects\":\"\",\"methodology\":\"\",\"summary_progress\":\"Persistence check\",\"interns_trained_count\":0,\"created_at\":\"2026-08-27 11:57:47\",\"approval_status\":\"Approved\",\"include_publications\":0,\"include_capacity_building\":0,\"include_workshops\":0,\"include_training\":0,\"include_interns\":0,\"workshops_narrative\":null,\"training_narrative\":null,\"include_conferences\":0,\"include_webinars\":0,\"include_internships\":0,\"include_patents\":0,\"selected_publication_ids\":\"[]\",\"selected_conference_ids\":\"[]\",\"selected_webinar_ids\":\"[]\",\"selected_internship_ids\":\"[]\",\"selected_patent_ids\":\"[]\",\"selected_workshop_ids\":\"[]\",\"selected_training_ids\":\"[]\"}','superadmin','2026-11-03 08:54:37','Approved','superadmin','2026-11-03 08:54:37',NULL,NULL,NULL),(91,'Progress Reports','cuk_progress_reports','cuk',43,'UPDATE','{\"id\":43,\"project_title\":\"anrf7\",\"pi_name\":\"sanjay\",\"co_pi_name\":\"virat\",\"task_no\":\"46, 63\",\"work_package_no\":\"008\",\"trl_level\":null,\"trl_notes\":null,\"approved_objects\":\"this is approvede logs\",\"methodology\":\"\",\"summary_progress\":\"\",\"interns_trained_count\":0,\"created_at\":\"2026-11-03 14:41:32\",\"approval_status\":\"Pending\",\"include_publications\":1,\"include_capacity_building\":1,\"include_workshops\":1,\"include_training\":1,\"include_interns\":1,\"workshops_narrative\":null,\"training_narrative\":null,\"include_conferences\":0,\"include_webinars\":1,\"include_internships\":0,\"include_patents\":0,\"selected_publication_ids\":\"[7]\",\"selected_conference_ids\":\"[]\",\"selected_webinar_ids\":\"[4]\",\"selected_internship_ids\":\"[]\",\"selected_patent_ids\":\"[]\",\"selected_workshop_ids\":\"[]\",\"selected_training_ids\":\"[]\"}','{\"id\":43,\"project_title\":\"anrf7\",\"pi_name\":\"sanjay\",\"co_pi_name\":\"virat\",\"task_no\":\"46, 63\",\"work_package_no\":\"008\",\"trl_level\":null,\"trl_notes\":null,\"approved_objects\":\"this is approvede logs\",\"methodology\":\"\",\"summary_progress\":\"\",\"interns_trained_count\":2,\"created_at\":\"2026-11-03 14:41:32\",\"approval_status\":\"Pending\",\"include_publications\":1,\"include_capacity_building\":1,\"include_workshops\":1,\"include_training\":1,\"include_interns\":1,\"workshops_narrative\":null,\"training_narrative\":null,\"include_conferences\":0,\"include_webinars\":1,\"include_internships\":0,\"include_patents\":0,\"selected_publication_ids\":\"[7]\",\"selected_conference_ids\":\"[]\",\"selected_webinar_ids\":\"[4]\",\"selected_internship_ids\":\"[]\",\"selected_patent_ids\":\"[]\",\"selected_workshop_ids\":\"[]\",\"selected_training_ids\":\"[]\",\"has_attachment\":true}','Idsathyan@cuk.ac.in','2026-11-03 14:43:35','Pending',NULL,NULL,NULL,NULL,NULL),(92,'Progress Reports','uoh_progress_reports','uoh',48,'UPDATE','{\"id\":48,\"project_title\":\"\",\"pi_name\":\"\",\"co_pi_name\":null,\"task_no\":\"1.1\",\"work_package_no\":null,\"trl_level\":null,\"trl_notes\":null,\"approved_objects\":null,\"methodology\":null,\"summary_progress\":null,\"interns_trained_count\":0,\"created_at\":\"2026-11-03 14:31:06\",\"approval_status\":\"Draft\",\"include_publications\":1,\"include_capacity_building\":1,\"include_workshops\":1,\"include_training\":1,\"include_interns\":1,\"workshops_narrative\":null,\"training_narrative\":null,\"include_conferences\":0,\"include_webinars\":0,\"include_internships\":0,\"include_patents\":0,\"selected_publication_ids\":null,\"selected_conference_ids\":null,\"selected_webinar_ids\":null,\"selected_internship_ids\":null,\"selected_patent_ids\":null,\"selected_workshop_ids\":null,\"selected_training_ids\":null,\"correction_comments\":null,\"rejection_reason\":null,\"reviewed_by\":null,\"reviewed_at\":null}','{\"id\":48,\"project_title\":\"Automated Workflow Test Project Title\",\"pi_name\":\"Prof. R. Sharma\",\"co_pi_name\":\"Dr. K. Verma\",\"task_no\":\"Task 1.1\",\"work_package_no\":\"WP-1\",\"trl_level\":null,\"trl_notes\":\"TRL level 4 achieved with validated experimental prototype.\",\"approved_objects\":\"Comprehensive testing of approval workflow\",\"methodology\":\"Automated integration testing and state machine verification\",\"summary_progress\":\"Progress report has been authored and verified.\",\"interns_trained_count\":0,\"created_at\":\"2026-11-03 14:31:06\",\"approval_status\":\"Submitted\",\"include_publications\":0,\"include_capacity_building\":1,\"include_workshops\":1,\"include_training\":1,\"include_interns\":1,\"workshops_narrative\":null,\"training_narrative\":null,\"include_conferences\":0,\"include_webinars\":0,\"include_internships\":0,\"include_patents\":0,\"selected_publication_ids\":\"[]\",\"selected_conference_ids\":\"[]\",\"selected_webinar_ids\":\"[]\",\"selected_internship_ids\":\"[]\",\"selected_patent_ids\":\"[]\",\"selected_workshop_ids\":\"[]\",\"selected_training_ids\":\"[]\",\"correction_comments\":null,\"rejection_reason\":null,\"reviewed_by\":null,\"reviewed_at\":null,\"has_attachment\":false}','admin@uoh.ac.in','2026-11-03 22:43:26','Corrections Required','superadmin@uoh.ac.in','2026-11-03 22:43:27','Please expand on the TRL methodology section and verify patent numbers.',NULL,NULL),(93,'Progress Reports','uoh_progress_reports','uoh',48,'UPDATE','{\"id\":48,\"project_title\":\"Automated Workflow Test Project Title - Revised v2\",\"pi_name\":\"Prof. R. Sharma\",\"co_pi_name\":\"Dr. K. Verma\",\"task_no\":\"Task 1.1\",\"work_package_no\":\"WP-1\",\"trl_level\":null,\"trl_notes\":\"TRL level 4 achieved with validated experimental prototype.\",\"approved_objects\":\"Comprehensive testing of approval workflow\",\"methodology\":\"Updated revised methodology addressing Hub Admin comments.\",\"summary_progress\":\"Progress report has been authored and verified.\",\"interns_trained_count\":0,\"created_at\":\"2026-11-03 14:31:06\",\"approval_status\":\"Corrections Required\",\"include_publications\":0,\"include_capacity_building\":1,\"include_workshops\":1,\"include_training\":1,\"include_interns\":1,\"workshops_narrative\":null,\"training_narrative\":null,\"include_conferences\":0,\"include_webinars\":0,\"include_internships\":0,\"include_patents\":0,\"selected_publication_ids\":\"[]\",\"selected_conference_ids\":\"[]\",\"selected_webinar_ids\":\"[]\",\"selected_internship_ids\":\"[]\",\"selected_patent_ids\":\"[]\",\"selected_workshop_ids\":\"[]\",\"selected_training_ids\":\"[]\",\"correction_comments\":\"Please expand on the TRL methodology section and verify patent numbers.\",\"rejection_reason\":null,\"reviewed_by\":\"superadmin@uoh.ac.in\",\"reviewed_at\":\"2026-11-03 22:43:27\"}','{\"id\":48,\"project_title\":\"Automated Workflow Test Project Title - Revised v2\",\"pi_name\":\"Prof. R. Sharma\",\"co_pi_name\":\"Dr. K. Verma\",\"task_no\":\"Task 1.1\",\"work_package_no\":\"WP-1\",\"trl_level\":null,\"trl_notes\":\"TRL level 4 achieved with validated experimental prototype.\",\"approved_objects\":\"Comprehensive testing of approval workflow\",\"methodology\":\"Updated revised methodology addressing Hub Admin comments.\",\"summary_progress\":\"Progress report has been authored and verified.\",\"interns_trained_count\":0,\"created_at\":\"2026-11-03 14:31:06\",\"approval_status\":\"Resubmitted\",\"include_publications\":0,\"include_capacity_building\":1,\"include_workshops\":1,\"include_training\":1,\"include_interns\":1,\"workshops_narrative\":null,\"training_narrative\":null,\"include_conferences\":0,\"include_webinars\":0,\"include_internships\":0,\"include_patents\":0,\"selected_publication_ids\":\"[]\",\"selected_conference_ids\":\"[]\",\"selected_webinar_ids\":\"[]\",\"selected_internship_ids\":\"[]\",\"selected_patent_ids\":\"[]\",\"selected_workshop_ids\":\"[]\",\"selected_training_ids\":\"[]\",\"correction_comments\":\"Please expand on the TRL methodology section and verify patent numbers.\",\"rejection_reason\":null,\"reviewed_by\":\"superadmin@uoh.ac.in\",\"reviewed_at\":\"2026-11-03 22:43:27\",\"has_attachment\":false}','admin@uoh.ac.in','2026-11-03 22:43:28','Corrections Required','superadmin@uoh.ac.in','2026-11-03 22:44:55','Please update section 2',NULL,NULL),(94,'Progress Reports','uoh_progress_reports','uoh',50,'UPDATE','{\"id\":50,\"project_title\":\"\",\"pi_name\":\"\",\"co_pi_name\":null,\"task_no\":\"1.1\",\"work_package_no\":null,\"trl_level\":null,\"trl_notes\":null,\"approved_objects\":null,\"methodology\":null,\"summary_progress\":null,\"interns_trained_count\":0,\"created_at\":\"2026-11-03 22:43:28\",\"approval_status\":\"Pending\",\"include_publications\":1,\"include_capacity_building\":1,\"include_workshops\":1,\"include_training\":1,\"include_interns\":1,\"workshops_narrative\":null,\"training_narrative\":null,\"include_conferences\":0,\"include_webinars\":0,\"include_internships\":0,\"include_patents\":0,\"selected_publication_ids\":null,\"selected_conference_ids\":null,\"selected_webinar_ids\":null,\"selected_internship_ids\":null,\"selected_patent_ids\":null,\"selected_workshop_ids\":null,\"selected_training_ids\":null,\"correction_comments\":null,\"rejection_reason\":null,\"reviewed_by\":null,\"reviewed_at\":null}','{\"id\":50,\"project_title\":\"Project for Rejection Test\",\"pi_name\":\"Dr. Candidate\",\"co_pi_name\":\"\",\"task_no\":\"Task 2.0\",\"work_package_no\":\"\",\"trl_level\":null,\"trl_notes\":null,\"approved_objects\":\"\",\"methodology\":\"\",\"summary_progress\":\"\",\"interns_trained_count\":0,\"created_at\":\"2026-11-03 22:43:28\",\"approval_status\":\"Submitted\",\"include_publications\":0,\"include_capacity_building\":1,\"include_workshops\":1,\"include_training\":1,\"include_interns\":1,\"workshops_narrative\":null,\"training_narrative\":null,\"include_conferences\":0,\"include_webinars\":0,\"include_internships\":0,\"include_patents\":0,\"selected_publication_ids\":\"[]\",\"selected_conference_ids\":\"[]\",\"selected_webinar_ids\":\"[]\",\"selected_internship_ids\":\"[]\",\"selected_patent_ids\":\"[]\",\"selected_workshop_ids\":\"[]\",\"selected_training_ids\":\"[]\",\"correction_comments\":null,\"rejection_reason\":null,\"reviewed_by\":null,\"reviewed_at\":null,\"has_attachment\":false}','admin@uoh.ac.in','2026-11-03 22:43:28','Rejected','superadmin@uoh.ac.in','2026-11-03 22:43:29','Objectives do not align with ANRF research package milestones.',NULL,NULL),(95,'Progress Reports','uoh_progress_reports','uoh',51,'UPDATE','{\"id\":51,\"project_title\":\"\",\"pi_name\":\"\",\"co_pi_name\":null,\"task_no\":\"1.1\",\"work_package_no\":null,\"trl_level\":null,\"trl_notes\":null,\"approved_objects\":null,\"methodology\":null,\"summary_progress\":null,\"interns_trained_count\":0,\"created_at\":\"2026-11-03 22:46:02\",\"approval_status\":\"Pending\",\"include_publications\":1,\"include_capacity_building\":1,\"include_workshops\":1,\"include_training\":1,\"include_interns\":1,\"workshops_narrative\":null,\"training_narrative\":null,\"include_conferences\":0,\"include_webinars\":0,\"include_internships\":0,\"include_patents\":0,\"selected_publication_ids\":null,\"selected_conference_ids\":null,\"selected_webinar_ids\":null,\"selected_internship_ids\":null,\"selected_patent_ids\":null,\"selected_workshop_ids\":null,\"selected_training_ids\":null,\"correction_comments\":null,\"rejection_reason\":null,\"reviewed_by\":null,\"reviewed_at\":null}','{\"id\":51,\"project_title\":\"Automated Workflow Test Project Title\",\"pi_name\":\"Prof. R. Sharma\",\"co_pi_name\":\"Dr. K. Verma\",\"task_no\":\"Task 1.1\",\"work_package_no\":\"WP-1\",\"trl_level\":null,\"trl_notes\":\"TRL level 4 achieved with validated experimental prototype.\",\"approved_objects\":\"Comprehensive testing of approval workflow\",\"methodology\":\"Automated integration testing and state machine verification\",\"summary_progress\":\"Progress report has been authored and verified.\",\"interns_trained_count\":0,\"created_at\":\"2026-11-03 22:46:02\",\"approval_status\":\"Submitted\",\"include_publications\":0,\"include_capacity_building\":1,\"include_workshops\":1,\"include_training\":1,\"include_interns\":1,\"workshops_narrative\":null,\"training_narrative\":null,\"include_conferences\":0,\"include_webinars\":0,\"include_internships\":0,\"include_patents\":0,\"selected_publication_ids\":\"[]\",\"selected_conference_ids\":\"[]\",\"selected_webinar_ids\":\"[]\",\"selected_internship_ids\":\"[]\",\"selected_patent_ids\":\"[]\",\"selected_workshop_ids\":\"[]\",\"selected_training_ids\":\"[]\",\"correction_comments\":null,\"rejection_reason\":null,\"reviewed_by\":null,\"reviewed_at\":null,\"has_attachment\":false}','admin@uoh.ac.in','2026-11-03 22:46:02','Corrections Required','superadmin@uoh.ac.in','2026-11-03 22:46:03','Please expand on the TRL methodology section and verify patent numbers.',NULL,NULL),(96,'Progress Reports','uoh_progress_reports','uoh',51,'UPDATE','{\"id\":51,\"project_title\":\"Automated Workflow Test Project Title - Revised v2\",\"pi_name\":\"Prof. R. Sharma\",\"co_pi_name\":\"Dr. K. Verma\",\"task_no\":\"Task 1.1\",\"work_package_no\":\"WP-1\",\"trl_level\":null,\"trl_notes\":\"TRL level 4 achieved with validated experimental prototype.\",\"approved_objects\":\"Comprehensive testing of approval workflow\",\"methodology\":\"Updated revised methodology addressing Hub Admin comments.\",\"summary_progress\":\"Progress report has been authored and verified.\",\"interns_trained_count\":0,\"created_at\":\"2026-11-03 22:46:02\",\"approval_status\":\"Corrections Required\",\"include_publications\":0,\"include_capacity_building\":1,\"include_workshops\":1,\"include_training\":1,\"include_interns\":1,\"workshops_narrative\":null,\"training_narrative\":null,\"include_conferences\":0,\"include_webinars\":0,\"include_internships\":0,\"include_patents\":0,\"selected_publication_ids\":\"[]\",\"selected_conference_ids\":\"[]\",\"selected_webinar_ids\":\"[]\",\"selected_internship_ids\":\"[]\",\"selected_patent_ids\":\"[]\",\"selected_workshop_ids\":\"[]\",\"selected_training_ids\":\"[]\",\"correction_comments\":\"Please expand on the TRL methodology section and verify patent numbers.\",\"rejection_reason\":null,\"reviewed_by\":\"superadmin@uoh.ac.in\",\"reviewed_at\":\"2026-11-03 22:46:03\"}','{\"id\":51,\"project_title\":\"Automated Workflow Test Project Title - Revised v2\",\"pi_name\":\"Prof. R. Sharma\",\"co_pi_name\":\"Dr. K. Verma\",\"task_no\":\"Task 1.1\",\"work_package_no\":\"WP-1\",\"trl_level\":null,\"trl_notes\":\"TRL level 4 achieved with validated experimental prototype.\",\"approved_objects\":\"Comprehensive testing of approval workflow\",\"methodology\":\"Updated revised methodology addressing Hub Admin comments.\",\"summary_progress\":\"Progress report has been authored and verified.\",\"interns_trained_count\":0,\"created_at\":\"2026-11-03 22:46:02\",\"approval_status\":\"Resubmitted\",\"include_publications\":0,\"include_capacity_building\":1,\"include_workshops\":1,\"include_training\":1,\"include_interns\":1,\"workshops_narrative\":null,\"training_narrative\":null,\"include_conferences\":0,\"include_webinars\":0,\"include_internships\":0,\"include_patents\":0,\"selected_publication_ids\":\"[]\",\"selected_conference_ids\":\"[]\",\"selected_webinar_ids\":\"[]\",\"selected_internship_ids\":\"[]\",\"selected_patent_ids\":\"[]\",\"selected_workshop_ids\":\"[]\",\"selected_training_ids\":\"[]\",\"correction_comments\":\"Please expand on the TRL methodology section and verify patent numbers.\",\"rejection_reason\":null,\"reviewed_by\":\"superadmin@uoh.ac.in\",\"reviewed_at\":\"2026-11-03 22:46:03\",\"has_attachment\":false}','admin@uoh.ac.in','2026-11-03 22:46:03','Approved','superadmin@uoh.ac.in','2026-11-03 22:46:04',NULL,NULL,NULL),(97,'Progress Reports','uoh_progress_reports','uoh',52,'UPDATE','{\"id\":52,\"project_title\":\"\",\"pi_name\":\"\",\"co_pi_name\":null,\"task_no\":\"1.1\",\"work_package_no\":null,\"trl_level\":null,\"trl_notes\":null,\"approved_objects\":null,\"methodology\":null,\"summary_progress\":null,\"interns_trained_count\":0,\"created_at\":\"2026-11-03 22:46:04\",\"approval_status\":\"Pending\",\"include_publications\":1,\"include_capacity_building\":1,\"include_workshops\":1,\"include_training\":1,\"include_interns\":1,\"workshops_narrative\":null,\"training_narrative\":null,\"include_conferences\":0,\"include_webinars\":0,\"include_internships\":0,\"include_patents\":0,\"selected_publication_ids\":null,\"selected_conference_ids\":null,\"selected_webinar_ids\":null,\"selected_internship_ids\":null,\"selected_patent_ids\":null,\"selected_workshop_ids\":null,\"selected_training_ids\":null,\"correction_comments\":null,\"rejection_reason\":null,\"reviewed_by\":null,\"reviewed_at\":null}','{\"id\":52,\"project_title\":\"Project for Rejection Test\",\"pi_name\":\"Dr. Candidate\",\"co_pi_name\":\"\",\"task_no\":\"Task 2.0\",\"work_package_no\":\"\",\"trl_level\":null,\"trl_notes\":null,\"approved_objects\":\"\",\"methodology\":\"\",\"summary_progress\":\"\",\"interns_trained_count\":0,\"created_at\":\"2026-11-03 22:46:04\",\"approval_status\":\"Submitted\",\"include_publications\":0,\"include_capacity_building\":1,\"include_workshops\":1,\"include_training\":1,\"include_interns\":1,\"workshops_narrative\":null,\"training_narrative\":null,\"include_conferences\":0,\"include_webinars\":0,\"include_internships\":0,\"include_patents\":0,\"selected_publication_ids\":\"[]\",\"selected_conference_ids\":\"[]\",\"selected_webinar_ids\":\"[]\",\"selected_internship_ids\":\"[]\",\"selected_patent_ids\":\"[]\",\"selected_workshop_ids\":\"[]\",\"selected_training_ids\":\"[]\",\"correction_comments\":null,\"rejection_reason\":null,\"reviewed_by\":null,\"reviewed_at\":null,\"has_attachment\":false}','admin@uoh.ac.in','2026-11-03 22:46:04','Rejected','superadmin@uoh.ac.in','2026-11-03 22:46:04','Objectives do not align with ANRF research package milestones.',NULL,NULL),(98,'Progress Reports','uoh_progress_reports','uoh',53,'UPDATE','{\"id\":53,\"project_title\":\"\",\"pi_name\":\"\",\"co_pi_name\":null,\"task_no\":\"1.1\",\"work_package_no\":null,\"trl_level\":null,\"trl_notes\":null,\"approved_objects\":null,\"methodology\":null,\"summary_progress\":null,\"interns_trained_count\":0,\"created_at\":\"2026-11-03 22:47:14\",\"approval_status\":\"Pending\",\"include_publications\":1,\"include_capacity_building\":1,\"include_workshops\":1,\"include_training\":1,\"include_interns\":1,\"workshops_narrative\":null,\"training_narrative\":null,\"include_conferences\":0,\"include_webinars\":0,\"include_internships\":0,\"include_patents\":0,\"selected_publication_ids\":null,\"selected_conference_ids\":null,\"selected_webinar_ids\":null,\"selected_internship_ids\":null,\"selected_patent_ids\":null,\"selected_workshop_ids\":null,\"selected_training_ids\":null,\"correction_comments\":null,\"rejection_reason\":null,\"reviewed_by\":null,\"reviewed_at\":null}','{\"id\":53,\"project_title\":\"Automated Workflow Test Project Title\",\"pi_name\":\"Prof. R. Sharma\",\"co_pi_name\":\"Dr. K. Verma\",\"task_no\":\"Task 1.1\",\"work_package_no\":\"WP-1\",\"trl_level\":null,\"trl_notes\":\"TRL level 4 achieved with validated experimental prototype.\",\"approved_objects\":\"Comprehensive testing of approval workflow\",\"methodology\":\"Automated integration testing and state machine verification\",\"summary_progress\":\"Progress report has been authored and verified.\",\"interns_trained_count\":0,\"created_at\":\"2026-11-03 22:47:14\",\"approval_status\":\"Submitted\",\"include_publications\":0,\"include_capacity_building\":1,\"include_workshops\":1,\"include_training\":1,\"include_interns\":1,\"workshops_narrative\":null,\"training_narrative\":null,\"include_conferences\":0,\"include_webinars\":0,\"include_internships\":0,\"include_patents\":0,\"selected_publication_ids\":\"[]\",\"selected_conference_ids\":\"[]\",\"selected_webinar_ids\":\"[]\",\"selected_internship_ids\":\"[]\",\"selected_patent_ids\":\"[]\",\"selected_workshop_ids\":\"[]\",\"selected_training_ids\":\"[]\",\"correction_comments\":null,\"rejection_reason\":null,\"reviewed_by\":null,\"reviewed_at\":null,\"has_attachment\":false}','admin@uoh.ac.in','2026-11-03 22:47:14','Corrections Required','superadmin@uoh.ac.in','2026-11-03 22:47:15','Please expand on the TRL methodology section and verify patent numbers.',NULL,NULL),(99,'Progress Reports','uoh_progress_reports','uoh',53,'UPDATE','{\"id\":53,\"project_title\":\"Automated Workflow Test Project Title - Revised v2\",\"pi_name\":\"Prof. R. Sharma\",\"co_pi_name\":\"Dr. K. Verma\",\"task_no\":\"Task 1.1\",\"work_package_no\":\"WP-1\",\"trl_level\":null,\"trl_notes\":\"TRL level 4 achieved with validated experimental prototype.\",\"approved_objects\":\"Comprehensive testing of approval workflow\",\"methodology\":\"Updated revised methodology addressing Hub Admin comments.\",\"summary_progress\":\"Progress report has been authored and verified.\",\"interns_trained_count\":0,\"created_at\":\"2026-11-03 22:47:14\",\"approval_status\":\"Corrections Required\",\"include_publications\":0,\"include_capacity_building\":1,\"include_workshops\":1,\"include_training\":1,\"include_interns\":1,\"workshops_narrative\":null,\"training_narrative\":null,\"include_conferences\":0,\"include_webinars\":0,\"include_internships\":0,\"include_patents\":0,\"selected_publication_ids\":\"[]\",\"selected_conference_ids\":\"[]\",\"selected_webinar_ids\":\"[]\",\"selected_internship_ids\":\"[]\",\"selected_patent_ids\":\"[]\",\"selected_workshop_ids\":\"[]\",\"selected_training_ids\":\"[]\",\"correction_comments\":\"Please expand on the TRL methodology section and verify patent numbers.\",\"rejection_reason\":null,\"reviewed_by\":\"superadmin@uoh.ac.in\",\"reviewed_at\":\"2026-11-03 22:47:15\"}','{\"id\":53,\"project_title\":\"Automated Workflow Test Project Title - Revised v2\",\"pi_name\":\"Prof. R. Sharma\",\"co_pi_name\":\"Dr. K. Verma\",\"task_no\":\"Task 1.1\",\"work_package_no\":\"WP-1\",\"trl_level\":null,\"trl_notes\":\"TRL level 4 achieved with validated experimental prototype.\",\"approved_objects\":\"Comprehensive testing of approval workflow\",\"methodology\":\"Updated revised methodology addressing Hub Admin comments.\",\"summary_progress\":\"Progress report has been authored and verified.\",\"interns_trained_count\":0,\"created_at\":\"2026-11-03 22:47:14\",\"approval_status\":\"Resubmitted\",\"include_publications\":0,\"include_capacity_building\":1,\"include_workshops\":1,\"include_training\":1,\"include_interns\":1,\"workshops_narrative\":null,\"training_narrative\":null,\"include_conferences\":0,\"include_webinars\":0,\"include_internships\":0,\"include_patents\":0,\"selected_publication_ids\":\"[]\",\"selected_conference_ids\":\"[]\",\"selected_webinar_ids\":\"[]\",\"selected_internship_ids\":\"[]\",\"selected_patent_ids\":\"[]\",\"selected_workshop_ids\":\"[]\",\"selected_training_ids\":\"[]\",\"correction_comments\":\"Please expand on the TRL methodology section and verify patent numbers.\",\"rejection_reason\":null,\"reviewed_by\":\"superadmin@uoh.ac.in\",\"reviewed_at\":\"2026-11-03 22:47:15\",\"has_attachment\":false}','admin@uoh.ac.in','2026-11-03 22:47:15','Approved','superadmin@uoh.ac.in','2026-11-03 22:47:16',NULL,NULL,NULL),(100,'Progress Reports','uoh_progress_reports','uoh',54,'UPDATE','{\"id\":54,\"project_title\":\"\",\"pi_name\":\"\",\"co_pi_name\":null,\"task_no\":\"1.1\",\"work_package_no\":null,\"trl_level\":null,\"trl_notes\":null,\"approved_objects\":null,\"methodology\":null,\"summary_progress\":null,\"interns_trained_count\":0,\"created_at\":\"2026-11-03 22:47:16\",\"approval_status\":\"Pending\",\"include_publications\":1,\"include_capacity_building\":1,\"include_workshops\":1,\"include_training\":1,\"include_interns\":1,\"workshops_narrative\":null,\"training_narrative\":null,\"include_conferences\":0,\"include_webinars\":0,\"include_internships\":0,\"include_patents\":0,\"selected_publication_ids\":null,\"selected_conference_ids\":null,\"selected_webinar_ids\":null,\"selected_internship_ids\":null,\"selected_patent_ids\":null,\"selected_workshop_ids\":null,\"selected_training_ids\":null,\"correction_comments\":null,\"rejection_reason\":null,\"reviewed_by\":null,\"reviewed_at\":null}','{\"id\":54,\"project_title\":\"Project for Rejection Test\",\"pi_name\":\"Dr. Candidate\",\"co_pi_name\":\"\",\"task_no\":\"Task 2.0\",\"work_package_no\":\"\",\"trl_level\":null,\"trl_notes\":null,\"approved_objects\":\"\",\"methodology\":\"\",\"summary_progress\":\"\",\"interns_trained_count\":0,\"created_at\":\"2026-11-03 22:47:16\",\"approval_status\":\"Submitted\",\"include_publications\":0,\"include_capacity_building\":1,\"include_workshops\":1,\"include_training\":1,\"include_interns\":1,\"workshops_narrative\":null,\"training_narrative\":null,\"include_conferences\":0,\"include_webinars\":0,\"include_internships\":0,\"include_patents\":0,\"selected_publication_ids\":\"[]\",\"selected_conference_ids\":\"[]\",\"selected_webinar_ids\":\"[]\",\"selected_internship_ids\":\"[]\",\"selected_patent_ids\":\"[]\",\"selected_workshop_ids\":\"[]\",\"selected_training_ids\":\"[]\",\"correction_comments\":null,\"rejection_reason\":null,\"reviewed_by\":null,\"reviewed_at\":null,\"has_attachment\":false}','admin@uoh.ac.in','2026-11-03 22:47:16','Rejected','superadmin@uoh.ac.in','2026-11-03 22:47:16','Objectives do not align with ANRF research package milestones.',NULL,NULL),(101,'Progress Reports','uoh_progress_reports','uoh',55,'UPDATE','{\"id\":55,\"project_title\":\"\",\"pi_name\":\"\",\"co_pi_name\":null,\"task_no\":\"1.1\",\"work_package_no\":null,\"trl_level\":null,\"trl_notes\":null,\"approved_objects\":null,\"methodology\":null,\"summary_progress\":null,\"interns_trained_count\":0,\"created_at\":\"2026-11-03 22:48:00\",\"approval_status\":\"Pending\",\"include_publications\":1,\"include_capacity_building\":1,\"include_workshops\":1,\"include_training\":1,\"include_interns\":1,\"workshops_narrative\":null,\"training_narrative\":null,\"include_conferences\":0,\"include_webinars\":0,\"include_internships\":0,\"include_patents\":0,\"selected_publication_ids\":null,\"selected_conference_ids\":null,\"selected_webinar_ids\":null,\"selected_internship_ids\":null,\"selected_patent_ids\":null,\"selected_workshop_ids\":null,\"selected_training_ids\":null,\"correction_comments\":null,\"rejection_reason\":null,\"reviewed_by\":null,\"reviewed_at\":null}','{\"id\":55,\"project_title\":\"Advanced Photonic Integrated Circuits for Quantum Sensors\",\"pi_name\":\"Prof. S. R. Rao\",\"co_pi_name\":\"Dr. Ananya Sen\",\"task_no\":\"Task 3.2\",\"work_package_no\":\"Work Package 2 (Optics)\",\"trl_level\":null,\"trl_notes\":\"TRL 4 achieved with lab verification of optical insertion loss < 0.2 dB.\",\"approved_objects\":\"Development of low-noise photonic waveguide components.\",\"methodology\":\"Silicon photonics fabrication and laser optical characterization.\",\"summary_progress\":\"Phase 1 wafer fabrication completed. Test fixtures assembled.\",\"interns_trained_count\":0,\"created_at\":\"2026-11-03 22:48:00\",\"approval_status\":\"Submitted\",\"include_publications\":0,\"include_capacity_building\":1,\"include_workshops\":1,\"include_training\":1,\"include_interns\":1,\"workshops_narrative\":null,\"training_narrative\":null,\"include_conferences\":0,\"include_webinars\":0,\"include_internships\":0,\"include_patents\":0,\"selected_publication_ids\":\"[]\",\"selected_conference_ids\":\"[]\",\"selected_webinar_ids\":\"[]\",\"selected_internship_ids\":\"[]\",\"selected_patent_ids\":\"[]\",\"selected_workshop_ids\":\"[]\",\"selected_training_ids\":\"[]\",\"correction_comments\":null,\"rejection_reason\":null,\"reviewed_by\":null,\"reviewed_at\":null,\"has_attachment\":false}','admin@uoh.ac.in','2026-11-03 22:48:00','Pending',NULL,NULL,NULL,NULL,NULL),(102,'Progress Reports','uoh_progress_reports','uoh',56,'UPDATE','{\"id\":56,\"project_title\":\"\",\"pi_name\":\"\",\"co_pi_name\":null,\"task_no\":\"1.1\",\"work_package_no\":null,\"trl_level\":null,\"trl_notes\":null,\"approved_objects\":null,\"methodology\":null,\"summary_progress\":null,\"interns_trained_count\":0,\"created_at\":\"2026-11-03 22:48:00\",\"approval_status\":\"Pending\",\"include_publications\":1,\"include_capacity_building\":1,\"include_workshops\":1,\"include_training\":1,\"include_interns\":1,\"workshops_narrative\":null,\"training_narrative\":null,\"include_conferences\":0,\"include_webinars\":0,\"include_internships\":0,\"include_patents\":0,\"selected_publication_ids\":null,\"selected_conference_ids\":null,\"selected_webinar_ids\":null,\"selected_internship_ids\":null,\"selected_patent_ids\":null,\"selected_workshop_ids\":null,\"selected_training_ids\":null,\"correction_comments\":null,\"rejection_reason\":null,\"reviewed_by\":null,\"reviewed_at\":null}','{\"id\":56,\"project_title\":\"AI-Powered Adaptive Energy Management in Microgrids\",\"pi_name\":\"Dr. V. K. Raman\",\"co_pi_name\":\"Dr. B. Das\",\"task_no\":\"Task 1.4\",\"work_package_no\":\"Work Package 1 (Smart Grids)\",\"trl_level\":null,\"trl_notes\":\"TRL 3 proof-of-concept demonstrated in numerical simulations.\",\"approved_objects\":\"Algorithm development for solar inverter frequency regulation.\",\"methodology\":\"Neural predictive control on FPGA real-time simulation hardware.\",\"summary_progress\":\"Simulation models benchmarked against real microgrid traces.\",\"interns_trained_count\":0,\"created_at\":\"2026-11-03 22:48:00\",\"approval_status\":\"Submitted\",\"include_publications\":0,\"include_capacity_building\":1,\"include_workshops\":1,\"include_training\":1,\"include_interns\":1,\"workshops_narrative\":null,\"training_narrative\":null,\"include_conferences\":0,\"include_webinars\":0,\"include_internships\":0,\"include_patents\":0,\"selected_publication_ids\":\"[]\",\"selected_conference_ids\":\"[]\",\"selected_webinar_ids\":\"[]\",\"selected_internship_ids\":\"[]\",\"selected_patent_ids\":\"[]\",\"selected_workshop_ids\":\"[]\",\"selected_training_ids\":\"[]\",\"correction_comments\":null,\"rejection_reason\":null,\"reviewed_by\":null,\"reviewed_at\":null,\"has_attachment\":false}','admin@uoh.ac.in','2026-11-03 22:48:00','Corrections Required','superadmin@uoh.ac.in','2026-11-03 22:48:00','Please include the comparative efficiency data table in Summary of Progress, add the registered conference presentation, and provide more detail on the FPGA hardware specification.',NULL,NULL),(103,'Progress Reports','uoh_progress_reports','uoh',59,'UPDATE','{\"id\":59,\"project_title\":\"\",\"pi_name\":\"\",\"co_pi_name\":null,\"task_no\":\"1.1\",\"work_package_no\":null,\"trl_level\":null,\"trl_notes\":null,\"approved_objects\":null,\"methodology\":null,\"summary_progress\":null,\"interns_trained_count\":0,\"created_at\":\"2026-11-05 18:43:40\",\"approval_status\":\"Pending\",\"include_publications\":1,\"include_capacity_building\":1,\"include_workshops\":1,\"include_training\":1,\"include_interns\":1,\"workshops_narrative\":null,\"training_narrative\":null,\"include_conferences\":0,\"include_webinars\":0,\"include_internships\":0,\"include_patents\":0,\"selected_publication_ids\":null,\"selected_conference_ids\":null,\"selected_webinar_ids\":null,\"selected_internship_ids\":null,\"selected_patent_ids\":null,\"selected_workshop_ids\":null,\"selected_training_ids\":null,\"correction_comments\":null,\"rejection_reason\":null,\"reviewed_by\":null,\"reviewed_at\":null}','{\"id\":59,\"project_title\":\"Automated Workflow Test Project Title\",\"pi_name\":\"Prof. R. Sharma\",\"co_pi_name\":\"Dr. K. Verma\",\"task_no\":\"Task 1.1\",\"work_package_no\":\"WP-1\",\"trl_level\":null,\"trl_notes\":\"TRL level 4 achieved with validated experimental prototype.\",\"approved_objects\":\"Comprehensive testing of approval workflow\",\"methodology\":\"Automated integration testing and state machine verification\",\"summary_progress\":\"Progress report has been authored and verified.\",\"interns_trained_count\":0,\"created_at\":\"2026-11-05 18:43:40\",\"approval_status\":\"Submitted\",\"include_publications\":0,\"include_capacity_building\":1,\"include_workshops\":1,\"include_training\":1,\"include_interns\":1,\"workshops_narrative\":null,\"training_narrative\":null,\"include_conferences\":0,\"include_webinars\":0,\"include_internships\":0,\"include_patents\":0,\"selected_publication_ids\":\"[]\",\"selected_conference_ids\":\"[]\",\"selected_webinar_ids\":\"[]\",\"selected_internship_ids\":\"[]\",\"selected_patent_ids\":\"[]\",\"selected_workshop_ids\":\"[]\",\"selected_training_ids\":\"[]\",\"correction_comments\":null,\"rejection_reason\":null,\"reviewed_by\":null,\"reviewed_at\":null,\"has_attachment\":false}','admin@uoh.ac.in','2026-11-05 18:43:40','Corrections Required','superadmin@uoh.ac.in','2026-11-05 18:43:41','Please expand on the TRL methodology section and verify patent numbers.',NULL,NULL),(104,'Progress Reports','uoh_progress_reports','uoh',59,'UPDATE','{\"id\":59,\"project_title\":\"Automated Workflow Test Project Title - Revised v2\",\"pi_name\":\"Prof. R. Sharma\",\"co_pi_name\":\"Dr. K. Verma\",\"task_no\":\"Task 1.1\",\"work_package_no\":\"WP-1\",\"trl_level\":null,\"trl_notes\":\"TRL level 4 achieved with validated experimental prototype.\",\"approved_objects\":\"Comprehensive testing of approval workflow\",\"methodology\":\"Updated revised methodology addressing Hub Admin comments.\",\"summary_progress\":\"Progress report has been authored and verified.\",\"interns_trained_count\":0,\"created_at\":\"2026-11-05 18:43:40\",\"approval_status\":\"Corrections Required\",\"include_publications\":0,\"include_capacity_building\":1,\"include_workshops\":1,\"include_training\":1,\"include_interns\":1,\"workshops_narrative\":null,\"training_narrative\":null,\"include_conferences\":0,\"include_webinars\":0,\"include_internships\":0,\"include_patents\":0,\"selected_publication_ids\":\"[]\",\"selected_conference_ids\":\"[]\",\"selected_webinar_ids\":\"[]\",\"selected_internship_ids\":\"[]\",\"selected_patent_ids\":\"[]\",\"selected_workshop_ids\":\"[]\",\"selected_training_ids\":\"[]\",\"correction_comments\":\"Please expand on the TRL methodology section and verify patent numbers.\",\"rejection_reason\":null,\"reviewed_by\":\"superadmin@uoh.ac.in\",\"reviewed_at\":\"2026-11-05 18:43:41\"}','{\"id\":59,\"project_title\":\"Automated Workflow Test Project Title - Revised v2\",\"pi_name\":\"Prof. R. Sharma\",\"co_pi_name\":\"Dr. K. Verma\",\"task_no\":\"Task 1.1\",\"work_package_no\":\"WP-1\",\"trl_level\":null,\"trl_notes\":\"TRL level 4 achieved with validated experimental prototype.\",\"approved_objects\":\"Comprehensive testing of approval workflow\",\"methodology\":\"Updated revised methodology addressing Hub Admin comments.\",\"summary_progress\":\"Progress report has been authored and verified.\",\"interns_trained_count\":0,\"created_at\":\"2026-11-05 18:43:40\",\"approval_status\":\"Resubmitted\",\"include_publications\":0,\"include_capacity_building\":1,\"include_workshops\":1,\"include_training\":1,\"include_interns\":1,\"workshops_narrative\":null,\"training_narrative\":null,\"include_conferences\":0,\"include_webinars\":0,\"include_internships\":0,\"include_patents\":0,\"selected_publication_ids\":\"[]\",\"selected_conference_ids\":\"[]\",\"selected_webinar_ids\":\"[]\",\"selected_internship_ids\":\"[]\",\"selected_patent_ids\":\"[]\",\"selected_workshop_ids\":\"[]\",\"selected_training_ids\":\"[]\",\"correction_comments\":\"Please expand on the TRL methodology section and verify patent numbers.\",\"rejection_reason\":null,\"reviewed_by\":\"superadmin@uoh.ac.in\",\"reviewed_at\":\"2026-11-05 18:43:41\",\"has_attachment\":false}','admin@uoh.ac.in','2026-11-05 18:43:41','Approved','superadmin@uoh.ac.in','2026-11-05 18:43:43',NULL,NULL,NULL),(105,'Progress Reports','uoh_progress_reports','uoh',60,'UPDATE','{\"id\":60,\"project_title\":\"\",\"pi_name\":\"\",\"co_pi_name\":null,\"task_no\":\"1.1\",\"work_package_no\":null,\"trl_level\":null,\"trl_notes\":null,\"approved_objects\":null,\"methodology\":null,\"summary_progress\":null,\"interns_trained_count\":0,\"created_at\":\"2026-11-05 18:43:42\",\"approval_status\":\"Pending\",\"include_publications\":1,\"include_capacity_building\":1,\"include_workshops\":1,\"include_training\":1,\"include_interns\":1,\"workshops_narrative\":null,\"training_narrative\":null,\"include_conferences\":0,\"include_webinars\":0,\"include_internships\":0,\"include_patents\":0,\"selected_publication_ids\":null,\"selected_conference_ids\":null,\"selected_webinar_ids\":null,\"selected_internship_ids\":null,\"selected_patent_ids\":null,\"selected_workshop_ids\":null,\"selected_training_ids\":null,\"correction_comments\":null,\"rejection_reason\":null,\"reviewed_by\":null,\"reviewed_at\":null}','{\"id\":60,\"project_title\":\"Project for Rejection Test\",\"pi_name\":\"Dr. Candidate\",\"co_pi_name\":\"\",\"task_no\":\"Task 2.0\",\"work_package_no\":\"\",\"trl_level\":null,\"trl_notes\":null,\"approved_objects\":\"\",\"methodology\":\"\",\"summary_progress\":\"\",\"interns_trained_count\":0,\"created_at\":\"2026-11-05 18:43:42\",\"approval_status\":\"Submitted\",\"include_publications\":0,\"include_capacity_building\":1,\"include_workshops\":1,\"include_training\":1,\"include_interns\":1,\"workshops_narrative\":null,\"training_narrative\":null,\"include_conferences\":0,\"include_webinars\":0,\"include_internships\":0,\"include_patents\":0,\"selected_publication_ids\":\"[]\",\"selected_conference_ids\":\"[]\",\"selected_webinar_ids\":\"[]\",\"selected_internship_ids\":\"[]\",\"selected_patent_ids\":\"[]\",\"selected_workshop_ids\":\"[]\",\"selected_training_ids\":\"[]\",\"correction_comments\":null,\"rejection_reason\":null,\"reviewed_by\":null,\"reviewed_at\":null,\"has_attachment\":false}','admin@uoh.ac.in','2026-11-05 18:43:43','Rejected','superadmin@uoh.ac.in','2026-11-05 18:43:43','Objectives do not align with ANRF research package milestones.',NULL,NULL);
/*!40000 ALTER TABLE `approval_requests` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `collaborations`
--

DROP TABLE IF EXISTS `collaborations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `collaborations` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `partner_name` varchar(255) NOT NULL,
  `logo_path` varchar(255) NOT NULL,
  `profile_description` text DEFAULT NULL,
  `collab_type` enum('Academic','Research','Industry') NOT NULL DEFAULT 'Academic',
  `website_url` varchar(255) DEFAULT '',
  `institute_prefix` varchar(50) NOT NULL DEFAULT 'all',
  `display_order` int(11) NOT NULL DEFAULT 10,
  `status` enum('Active','Inactive') NOT NULL DEFAULT 'Active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `approval_status` enum('Pending','Approved','Rejected') NOT NULL DEFAULT 'Approved',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=44 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `collaborations`
--

LOCK TABLES `collaborations` WRITE;
/*!40000 ALTER TABLE `collaborations` DISABLE KEYS */;
/*!40000 ALTER TABLE `collaborations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cuk_conferences`
--

DROP TABLE IF EXISTS `cuk_conferences`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `cuk_conferences` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `conf_date` date NOT NULL,
  `organisers` varchar(255) DEFAULT NULL,
  `institute` varchar(255) DEFAULT NULL,
  `investigator` varchar(255) DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `content` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `taskno` varchar(50) DEFAULT NULL,
  `approval_status` enum('Pending','Approved','Rejected') NOT NULL DEFAULT 'Approved',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cuk_conferences`
--

LOCK TABLES `cuk_conferences` WRITE;
/*!40000 ALTER TABLE `cuk_conferences` DISABLE KEYS */;
/*!40000 ALTER TABLE `cuk_conferences` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cuk_gallery_events`
--

DROP TABLE IF EXISTS `cuk_gallery_events`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `cuk_gallery_events` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `event_name` varchar(300) NOT NULL,
  `coordinator_name` varchar(200) DEFAULT '',
  `event_date` date DEFAULT NULL,
  `photos_drive_link` varchar(1000) DEFAULT '',
  `category` varchar(100) DEFAULT 'General',
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cuk_gallery_events`
--

LOCK TABLES `cuk_gallery_events` WRITE;
/*!40000 ALTER TABLE `cuk_gallery_events` DISABLE KEYS */;
/*!40000 ALTER TABLE `cuk_gallery_events` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cuk_internships`
--

DROP TABLE IF EXISTS `cuk_internships`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `cuk_internships` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `task_no` varchar(50) DEFAULT NULL,
  `title` varchar(255) NOT NULL,
  `project_investigator` varchar(255) NOT NULL,
  `no_students_trained` int(11) NOT NULL DEFAULT 0,
  `students_names` text DEFAULT NULL,
  `no_days_trained` int(11) DEFAULT NULL,
  `content` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `approval_status` enum('Pending','Approved','Rejected') NOT NULL DEFAULT 'Approved',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=29 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cuk_internships`
--

LOCK TABLES `cuk_internships` WRITE;
/*!40000 ALTER TABLE `cuk_internships` DISABLE KEYS */;
INSERT INTO `cuk_internships` VALUES (27,'UAT-TEST-TASK-01','Quantum Internship A','',15,NULL,NULL,NULL,'2026-08-31 16:10:54','Approved'),(28,'UAT-TEST-TASK-01','Quantum Internship B','',10,NULL,NULL,NULL,'2026-08-31 16:10:54','Approved');
/*!40000 ALTER TABLE `cuk_internships` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cuk_patent`
--

DROP TABLE IF EXISTS `cuk_patent`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `cuk_patent` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `task_no` varchar(50) DEFAULT NULL,
  `patent_id` varchar(20) NOT NULL,
  `patent_title` varchar(500) NOT NULL,
  `inventor_name` varchar(255) NOT NULL,
  `co_inventors` varchar(500) DEFAULT NULL,
  `application_no` varchar(100) DEFAULT NULL,
  `patent_no` varchar(100) DEFAULT NULL,
  `country` varchar(100) DEFAULT NULL,
  `filing_date` date DEFAULT NULL,
  `publication_date` date DEFAULT NULL,
  `grant_date` date DEFAULT NULL,
  `status` enum('Filed','Published','Granted','Rejected','Pending') NOT NULL DEFAULT 'Filed',
  `technology_area` varchar(200) DEFAULT NULL,
  `abstract` text DEFAULT NULL,
  `patent_file` varchar(500) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `approval_status` enum('Pending','Approved','Rejected') NOT NULL DEFAULT 'Approved',
  PRIMARY KEY (`id`),
  UNIQUE KEY `patent_id` (`patent_id`),
  KEY `idx_inventor` (`inventor_name`),
  KEY `idx_status` (`status`),
  KEY `idx_country` (`country`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cuk_patent`
--

LOCK TABLES `cuk_patent` WRITE;
/*!40000 ALTER TABLE `cuk_patent` DISABLE KEYS */;
/*!40000 ALTER TABLE `cuk_patent` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cuk_patents`
--

DROP TABLE IF EXISTS `cuk_patents`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `cuk_patents` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `task_no` varchar(50) DEFAULT NULL,
  `patent_title` varchar(500) NOT NULL,
  `inventor_name` varchar(500) DEFAULT NULL,
  `patent_number` varchar(255) DEFAULT NULL,
  `application_number` varchar(255) DEFAULT NULL,
  `filing_date` date DEFAULT NULL,
  `grant_date` date DEFAULT NULL,
  `patent_status` varchar(100) DEFAULT 'Filed',
  `approval_status` enum('Approved','Pending','Rejected') DEFAULT 'Approved',
  `publish_status` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cuk_patents`
--

LOCK TABLES `cuk_patents` WRITE;
/*!40000 ALTER TABLE `cuk_patents` DISABLE KEYS */;
/*!40000 ALTER TABLE `cuk_patents` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cuk_progress_report_capacity_events`
--

DROP TABLE IF EXISTS `cuk_progress_report_capacity_events`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `cuk_progress_report_capacity_events` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `progress_report_id` int(11) NOT NULL,
  `category` enum('Workshop_Conference','Training_Program') NOT NULL,
  `title` varchar(255) NOT NULL,
  `event_date` date DEFAULT NULL,
  `duration` varchar(100) DEFAULT NULL,
  `venue_mode` varchar(255) DEFAULT NULL,
  `organizing_institution` varchar(255) DEFAULT NULL,
  `participant_count` int(10) unsigned NOT NULL DEFAULT 0,
  `description` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_pr_events_id` (`progress_report_id`),
  KEY `idx_category` (`category`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cuk_progress_report_capacity_events`
--

LOCK TABLES `cuk_progress_report_capacity_events` WRITE;
/*!40000 ALTER TABLE `cuk_progress_report_capacity_events` DISABLE KEYS */;
/*!40000 ALTER TABLE `cuk_progress_report_capacity_events` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cuk_progress_report_publications`
--

DROP TABLE IF EXISTS `cuk_progress_report_publications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `cuk_progress_report_publications` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `progress_report_id` int(11) NOT NULL,
  `task_no` varchar(50) DEFAULT NULL,
  `publication_title` varchar(500) NOT NULL,
  `author_name` varchar(255) NOT NULL,
  `doi_number` varchar(255) DEFAULT NULL,
  `publication_date` date DEFAULT NULL,
  `publication_journal` varchar(300) NOT NULL,
  `impact_factor` decimal(6,3) DEFAULT NULL,
  `approval_status` enum('Pending','Approved','Rejected') NOT NULL DEFAULT 'Approved',
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_pr_id` (`progress_report_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cuk_progress_report_publications`
--

LOCK TABLES `cuk_progress_report_publications` WRITE;
/*!40000 ALTER TABLE `cuk_progress_report_publications` DISABLE KEYS */;
/*!40000 ALTER TABLE `cuk_progress_report_publications` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cuk_progress_reports`
--

DROP TABLE IF EXISTS `cuk_progress_reports`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `cuk_progress_reports` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `project_title` varchar(255) NOT NULL,
  `pi_name` varchar(255) NOT NULL,
  `co_pi_name` varchar(255) DEFAULT NULL,
  `task_no` varchar(50) NOT NULL,
  `work_package_no` varchar(100) DEFAULT NULL,
  `trl_level` tinyint(3) unsigned DEFAULT NULL,
  `trl_notes` text DEFAULT NULL,
  `approved_objects` text DEFAULT NULL,
  `methodology` text DEFAULT NULL,
  `summary_progress` text DEFAULT NULL,
  `interns_trained_count` int(10) unsigned NOT NULL DEFAULT 0,
  `created_at` datetime DEFAULT current_timestamp(),
  `approval_status` varchar(50) NOT NULL DEFAULT 'Draft',
  `include_publications` tinyint(1) NOT NULL DEFAULT 1,
  `include_capacity_building` tinyint(1) NOT NULL DEFAULT 1,
  `include_workshops` tinyint(1) NOT NULL DEFAULT 1,
  `include_training` tinyint(1) NOT NULL DEFAULT 1,
  `include_interns` tinyint(1) NOT NULL DEFAULT 1,
  `workshops_narrative` text DEFAULT NULL,
  `training_narrative` text DEFAULT NULL,
  `include_conferences` tinyint(1) NOT NULL DEFAULT 0,
  `include_webinars` tinyint(1) NOT NULL DEFAULT 0,
  `include_internships` tinyint(1) NOT NULL DEFAULT 0,
  `include_patents` tinyint(1) NOT NULL DEFAULT 0,
  `selected_publication_ids` text DEFAULT NULL,
  `selected_conference_ids` text DEFAULT NULL,
  `selected_webinar_ids` text DEFAULT NULL,
  `selected_internship_ids` text DEFAULT NULL,
  `selected_patent_ids` text DEFAULT NULL,
  `selected_workshop_ids` text DEFAULT NULL,
  `selected_training_ids` text DEFAULT NULL,
  `correction_comments` text DEFAULT NULL,
  `rejection_reason` text DEFAULT NULL,
  `reviewed_by` varchar(255) DEFAULT NULL,
  `reviewed_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=48 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cuk_progress_reports`
--

LOCK TABLES `cuk_progress_reports` WRITE;
/*!40000 ALTER TABLE `cuk_progress_reports` DISABLE KEYS */;
INSERT INTO `cuk_progress_reports` VALUES (4,'CUK Project Title Test','Dr. John Doe','Dr. Jane Smith','Task 4.5','WP-01',NULL,NULL,'Approved Objectives UAT Test','Methodology UAT Test','UAT Verification Summary Test 1792213623',5,'2026-08-06 11:34:39','Approved',0,0,0,0,0,NULL,NULL,0,0,0,0,'[]','[]','[]','[]','[]','[]','[]',NULL,NULL,NULL,NULL),(28,'Quantum Computing Initiative','Dr. Alice','Dr. Bob','UAT-TEST-TASK-01','',NULL,'This project has demonstrated high-precision photonic circuits operating in relevant laboratory conditions. Preliminary validation confirms insertion loss below 0.2 dB/cm across optical frequencies.','Obj 1, Obj 2','Method A','Progress updated to 75%',0,'2026-08-31 16:10:54','Approved',0,1,1,0,1,NULL,NULL,0,0,0,0,'[]','[]','[]','[]','[]','[]','[]',NULL,NULL,NULL,NULL),(43,'anrf7','sanjay','virat','46, 63','008',NULL,NULL,'this is approvede logs','','',2,'2026-11-03 14:41:32','Submitted',1,1,1,1,1,NULL,NULL,0,1,0,0,'[7]','[]','[4]','[]','[]','[]','[]',NULL,NULL,NULL,NULL);
/*!40000 ALTER TABLE `cuk_progress_reports` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cuk_publications`
--

DROP TABLE IF EXISTS `cuk_publications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `cuk_publications` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `task_no` varchar(50) DEFAULT NULL,
  `publication_title` varchar(500) NOT NULL,
  `author_name` varchar(255) NOT NULL,
  `doi_number` varchar(255) DEFAULT NULL,
  `publication_date` date DEFAULT NULL,
  `publication_journal` varchar(300) NOT NULL,
  `impact_factor` decimal(6,3) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `approval_status` enum('Pending','Approved','Rejected') NOT NULL DEFAULT 'Approved',
  `publication_type` enum('Single','Joint') NOT NULL DEFAULT 'Single',
  PRIMARY KEY (`id`),
  KEY `idx_author` (`author_name`),
  KEY `idx_journal` (`publication_journal`),
  KEY `idx_date` (`publication_date`)
) ENGINE=InnoDB AUTO_INCREMENT=47 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cuk_publications`
--

LOCK TABLES `cuk_publications` WRITE;
/*!40000 ALTER TABLE `cuk_publications` DISABLE KEYS */;
INSERT INTO `cuk_publications` VALUES (5,'Task 4.5','An Advanced Study on Actuator Controls','Dr. John Doe','10.1109/TAC.2024.001','2026-08-07','IEEE Transactions on Automatic Control',0.100,'2026-08-06 20:01:09','Approved','Single'),(7,'46, 63','Structure-guided design of aspalathin-inspired chalcone analogs as direct AMPK activators with superior antihyperglycemic and hepatorenal protective effects','Harish Holla','https://doi.org/10.1016/j.bioorg.2026.109819','2026-07-15','Bioorganic Chemistry',5.100,'2026-08-15 12:06:18','Approved','Single'),(29,'UAT-TEST-TASK-01','UAT Quantum Paper','Dr. Tester',NULL,NULL,'',NULL,'2026-08-31 16:10:54','Approved','Single'),(46,'TASK-UI-JOINT','Comprehensive Multi-Institute Collaborative Study','Dr. A. Researcher et al.','10.1000/ui-joint-test','2026-09-25','International Journal of Multi-Institutes',5.500,'2026-09-25 18:05:17','Approved','Joint');
/*!40000 ALTER TABLE `cuk_publications` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cuk_research_infrastructure`
--

DROP TABLE IF EXISTS `cuk_research_infrastructure`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `cuk_research_infrastructure` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `equipment_name` varchar(255) NOT NULL,
  `department` varchar(255) DEFAULT NULL,
  `specifications` text DEFAULT NULL,
  `incharge_name` varchar(255) DEFAULT NULL,
  `status` varchar(50) DEFAULT 'Operational',
  `approval_status` enum('Approved','Pending','Rejected') DEFAULT 'Approved',
  `publish_status` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cuk_research_infrastructure`
--

LOCK TABLES `cuk_research_infrastructure` WRITE;
/*!40000 ALTER TABLE `cuk_research_infrastructure` DISABLE KEYS */;
/*!40000 ALTER TABLE `cuk_research_infrastructure` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cuk_webinars`
--

DROP TABLE IF EXISTS `cuk_webinars`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `cuk_webinars` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `taskno` varchar(50) NOT NULL DEFAULT '',
  `title` varchar(255) NOT NULL,
  `speaker_name` varchar(255) DEFAULT NULL,
  `affiliation` varchar(255) DEFAULT NULL,
  `webinar_date` datetime NOT NULL,
  `link` varchar(1000) DEFAULT NULL,
  `whatsapp_link` varchar(1000) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `publish_status` tinyint(1) NOT NULL DEFAULT 1,
  `organisers` varchar(255) NOT NULL,
  `institute` varchar(255) DEFAULT NULL,
  `investigator` varchar(255) DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `content` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `approval_status` enum('Pending','Approved','Rejected') NOT NULL DEFAULT 'Approved',
  `keynote_speaker` varchar(255) DEFAULT NULL,
  `resource_persons` text DEFAULT NULL,
  `conveners` varchar(255) DEFAULT NULL,
  `official_email` varchar(255) DEFAULT NULL,
  `contact_phone` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cuk_webinars`
--

LOCK TABLES `cuk_webinars` WRITE;
/*!40000 ALTER TABLE `cuk_webinars` DISABLE KEYS */;
INSERT INTO `cuk_webinars` VALUES (4,'WEB-CUK-2026-01','Advanced Radiomics and Predictive Modeling: Mapping Tumor Invasiveness and Patient Survival','Prof. H. P. Rani','Professor, Department of Mathematics, National Institute of Technology Warangal','2026-08-20 16:00:00','https://meet.google.com/rnz-mbbv-ohq',NULL,'ANRF-PAIR Project Webinar on Advanced Radiomics and Predictive Modeling: Mapping Tumor Invasiveness and Patient Survival\n\nSpeaker: Prof. H. P. Rani\nDesignation: Professor\nDepartment: Department of Mathematics\nInstitution: National Institute of Technology Warangal\n\nDate: 20th August 2026 (Thursday)\nTime: 4:00 PM – 5:00 PM\nMode: Online\n\nMeeting Information:\nGoogle Meet Link: https://meet.google.com/rnz-mbbv-ohq\nPhone Dial-in (US): +1 408-831-0282 (PIN: 777 332 746#)\n\nProject Investigator: Prof. Sathyanarayana\nOrganisers: Prof. G. Janardhana Reddy, Dr. Krishna Chaithanya\nCoordinator: Dr. Ponnam Anjaneyulu',1,'Prof. G. Janardhana Reddy, Dr. Krishna Chaithanya','Central University of Karnataka (CUK)','Prof. Sathyanarayana','uploads/webinars/cuk_radiomics_webinar_poster.jpg','ANRF-PAIR Project Webinar on Advanced Radiomics and Predictive Modeling: Mapping Tumor Invasiveness and Patient Survival\n\nSpeaker: Prof. H. P. Rani\nDesignation: Professor\nDepartment: Department of Mathematics\nInstitution: National Institute of Technology Warangal\n\nDate: 20th August 2026 (Thursday)\nTime: 4:00 PM – 5:00 PM\nMode: Online\n\nMeeting Information:\nGoogle Meet Link: https://meet.google.com/rnz-mbbv-ohq\nPhone Dial-in (US): +1 408-831-0282 (PIN: 777 332 746#)\n\nProject Investigator: Prof. Sathyanarayana\nOrganisers: Prof. G. Janardhana Reddy, Dr. Krishna Chaithanya\nCoordinator: Dr. Ponnam Anjaneyulu','2026-08-20 17:46:31','Approved','Prof. H. P. Rani','Prof. H. P. Rani (NIT Warangal)','Dr. Ponnam Anjaneyulu',NULL,'+1 408-831-0282 (PIN: 777 332 746#)');
/*!40000 ALTER TABLE `cuk_webinars` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `events`
--

DROP TABLE IF EXISTS `events`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `events` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `university_id` varchar(50) NOT NULL DEFAULT 'all',
  `event_date` date NOT NULL,
  `end_date` date DEFAULT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `venue` varchar(255) NOT NULL,
  `event_type` varchar(100) DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `qr_code_image` varchar(255) DEFAULT NULL,
  `visibility` enum('public','university_only') NOT NULL DEFAULT 'public',
  `status` enum('upcoming','ongoing','completed') NOT NULL DEFAULT 'upcoming',
  `publish_status` tinyint(1) NOT NULL DEFAULT 1,
  `coordinator` varchar(255) DEFAULT NULL,
  `created_by` varchar(255) NOT NULL DEFAULT 'admin',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `resource_person` text DEFAULT NULL,
  `organizer` text DEFAULT NULL,
  `chief_patron` text DEFAULT NULL,
  `patrons` text DEFAULT NULL,
  `convener` text DEFAULT NULL,
  `organising_committee` text DEFAULT NULL,
  `registration_guidelines` text DEFAULT NULL,
  `training_schedule` text DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=140 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `events`
--

LOCK TABLES `events` WRITE;
/*!40000 ALTER TABLE `events` DISABLE KEYS */;
INSERT INTO `events` VALUES (5,'WORKSHOP ON Flow Cytometry: Principles, Applications, and Hands-on Training for Biomedical Research','Organized by ANRF-PAIR Project in association with BD Bioscience, India.','yvu','2026-07-22','2026-07-23','10:30:00','17:00:00','Tallapaka Annamacharya Senate Hall, YVU','Workshop','uploads/events/flow_cytometry_poster.jpg','uploads/events/registration_qr.jpg','public','completed',1,'Prof. L. Dakshayani','super_admin','2026-08-03 11:16:08','2026-08-25 06:33:45','Mr. Karuna Kumar Kondaveeti, Sr. Application Specialist, BD Bioscience, India','ANRF-PAIR Project in association with BD Bioscience, India.','Prof. Bellamkonda Raja Shekhar - Honorable Vice Chancellor, YVU','Prof P. Padma - Registrar, YVU\nProf. T. Srinivas - Principal, YVUC','Prof. L. Dakshayani, Dept. of Genetics & Genomics','All ANRF PAIR Investigators','All are welcome for the theory lecture.\nHands-on training limited to 15 members only.\nFirst come, first served.\nA certificate will be provided only for hands-on training participants.','DAY 1 – 22 JULY 2026\n11:00 AM to 1:00 PM\n- Basics of Flow Cytometry\n- BD Accuri C6 Plus hardware overview\n\n2:00 PM to 5:00 PM\n- Software Overview\n- Instrument Maintenance & Quality Control\n- Four-color Immunophenotyping\n\nDAY 2 – 23 JULY 2026\n10:00 AM to 1:00 PM\n- DNA Cell Cycle Analysis\n- Apoptosis Assay\n- Live/Dead Cell Assays\n\n2:00 PM to 5:00 PM\n- Hands-On Practice by participants'),(134,'NATIONAL SYMPOSIUM ON Advanced Biomaterials and Nanotechnology in Translational Medicine','A national symposium bringing together experts in biomedical engineering, nanomedicine, and translational healthcare technologies.','uoh','2026-08-25','2026-08-25','09:00:00','18:00:00','CV Raman Auditorium, University of Hyderabad','Symposium',NULL,NULL,'public','completed',1,'Prof. R. K. Sharma','uoh_admin','2026-08-25 06:35:03','2026-08-27 06:19:37',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL),(135,'INTERNATIONAL CONFERENCE ON Frontier Research in Molecular Biology & Cancer Therapeutics','International conference covering novel drug targets, genomic profiling, molecular diagnostics, and cancer therapeutic strategies.','cuk','2026-09-15','2026-09-17','09:30:00','17:30:00','Main Auditorium, Central University of Kerala','Conference',NULL,NULL,'public','completed',1,'Dr. A. Nambiar','cuk_admin','2026-08-25 06:35:03','2026-09-20 07:28:07',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL),(136,'One-Day Hands-on Workshop on SARAL AI','One-Day Hands-on Workshop on SARAL AI','mgu','2026-11-03','2026-11-03','10:00:00','19:00:00','ANRF PAIR Project, Mahatma Gandhi University, Kottayam','workshop','uploads/events/event_6ad300667fd5d9.38474450.jpeg',NULL,'public','completed',1,'','superadmin','2026-12-04 11:25:53','2026-12-04 11:25:53','','',NULL,NULL,NULL,NULL,'link:https://forms.gle/QzqqXZ5auDxy2SCJA',NULL),(137,'Winter School on chemistry with computers','','uoh','2026-12-07','2026-12-19','10:00:00','17:00:00','Chimistry','workshop','uploads/events/event_6b115dd0295f11.70890892.jpg','uploads/events/qr_6b115dd029c670.85860160.jpg','public','upcoming',1,'Prof Mahapatra','superadmin','2026-12-04 11:25:53','2026-12-04 11:25:53','Dr.Anupam Bera','University of Hyderabad',NULL,NULL,NULL,NULL,'',NULL);
/*!40000 ALTER TABLE `events` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `gallery_albums`
--

DROP TABLE IF EXISTS `gallery_albums`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `gallery_albums` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `album_name` varchar(255) NOT NULL,
  `album_date` date DEFAULT NULL,
  `description` text DEFAULT NULL,
  `institute_prefix` varchar(50) NOT NULL DEFAULT 'all',
  `cover_photo_id` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=131 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `gallery_albums`
--

LOCK TABLES `gallery_albums` WRITE;
/*!40000 ALTER TABLE `gallery_albums` DISABLE KEYS */;
INSERT INTO `gallery_albums` VALUES (124,'Spoke Visit : OU, CUK ,MGU,KANNUR,YVU and SV Universities',NULL,'','uoh',59,'2026-12-04 11:25:53','2026-12-04 11:25:53'),(125,'Kick off Meeting and Workshop Photos',NULL,'Legacy gallery folder: gallery/kickoff meeting','uoh',23,'2026-12-04 05:40:15','2026-12-04 11:25:53'),(126,'PAIR Office Inauguration Photos',NULL,'Legacy gallery folder: gallery/pair office Inaguration','uoh',40,'2026-12-04 05:40:15','2026-12-04 11:25:53'),(127,'Osmania University Two Day National Workshop',NULL,'Legacy gallery folder: gallery/osmania University two day national workshop','ou',51,'2026-12-04 05:40:15','2026-12-04 11:25:53'),(130,'winter schools',NULL,'','uoh',68,'2026-12-04 11:29:31','2026-12-04 11:29:31');
/*!40000 ALTER TABLE `gallery_albums` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `gallery_photos`
--

DROP TABLE IF EXISTS `gallery_photos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `gallery_photos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `album_id` int(11) NOT NULL,
  `photo_path` varchar(255) NOT NULL,
  `caption` varchar(255) DEFAULT '',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `fk_gallery_photos_album` (`album_id`),
  CONSTRAINT `fk_gallery_photos_album` FOREIGN KEY (`album_id`) REFERENCES `gallery_albums` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=69 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `gallery_photos`
--

LOCK TABLES `gallery_photos` WRITE;
/*!40000 ALTER TABLE `gallery_photos` DISABLE KEYS */;
INSERT INTO `gallery_photos` VALUES (23,125,'gallery/kickoff meeting/IMG_0133.JPG','','2026-12-04 05:40:15'),(24,125,'gallery/kickoff meeting/IMG_0135.JPG','','2026-12-04 05:40:15'),(25,125,'gallery/kickoff meeting/IMG_0138.JPG','','2026-12-04 05:40:15'),(26,125,'gallery/kickoff meeting/IMG_0139.JPG','','2026-12-04 05:40:15'),(27,125,'gallery/kickoff meeting/IMG_9568.JPG','','2026-12-04 05:40:15'),(28,125,'gallery/kickoff meeting/IMG_9570.JPG','','2026-12-04 05:40:15'),(29,125,'gallery/kickoff meeting/IMG_9577.JPG','','2026-12-04 05:40:15'),(30,125,'gallery/kickoff meeting/IMG_9580.JPG','','2026-12-04 05:40:15'),(31,125,'gallery/kickoff meeting/IMG_9590.JPG','','2026-12-04 05:40:15'),(32,125,'gallery/kickoff meeting/IMG_9591.JPG','','2026-12-04 05:40:15'),(33,125,'gallery/kickoff meeting/IMG_9600.JPG','','2026-12-04 05:40:15'),(34,125,'gallery/kickoff meeting/IMG_9646.JPG','','2026-12-04 05:40:15'),(35,125,'gallery/kickoff meeting/IMG_9667.JPG','','2026-12-04 05:40:15'),(36,125,'gallery/kickoff meeting/IMG_9695.JPG','','2026-12-04 05:40:15'),(37,125,'gallery/kickoff meeting/IMG_9708.JPG','','2026-12-04 05:40:15'),(38,125,'gallery/kickoff meeting/IMG_9715.JPG','','2026-12-04 05:40:15'),(39,125,'gallery/kickoff meeting/IMG_9718.JPG','','2026-12-04 05:40:15'),(40,126,'gallery/pair office Inaguration/WhatsApp Image 2026-06-02 at 12.38.18.jpeg','','2026-12-04 05:40:15'),(41,126,'gallery/pair office Inaguration/IMG_0030.JPG','','2026-12-04 05:40:15'),(42,126,'gallery/pair office Inaguration/IMG_0079.JPG','','2026-12-04 05:40:15'),(43,126,'gallery/pair office Inaguration/IMG_9552.png','','2026-12-04 05:40:15'),(44,126,'gallery/pair office Inaguration/IMG_9884.JPG','','2026-12-04 05:40:15'),(45,126,'gallery/pair office Inaguration/IMG_9899.JPG','','2026-12-04 05:40:15'),(46,126,'gallery/pair office Inaguration/IMG_9917.JPG','','2026-12-04 05:40:15'),(47,126,'gallery/pair office Inaguration/IMG_9933.JPG','','2026-12-04 05:40:15'),(48,126,'gallery/pair office Inaguration/IMG_9938.JPG','','2026-12-04 05:40:15'),(49,126,'gallery/pair office Inaguration/IMG_9942.JPG','','2026-12-04 05:40:15'),(50,126,'gallery/pair office Inaguration/IMG_9997.JPG','','2026-12-04 05:40:15'),(51,127,'gallery/osmania University two day national workshop/WhatsApp Image 2026-05-22 at 11.23.07.jpeg','','2026-12-04 05:40:15'),(52,127,'gallery/osmania University two day national workshop/WhatsApp Image 2026-05-22 at 11.23.08 (1).jpeg','','2026-12-04 05:40:15'),(53,127,'gallery/osmania University two day national workshop/WhatsApp Image 2026-05-22 at 11.23.08 (2).jpeg','','2026-12-04 05:40:15'),(54,127,'gallery/osmania University two day national workshop/WhatsApp Image 2026-05-22 at 11.23.08.jpeg','','2026-12-04 05:40:15'),(55,127,'gallery/osmania University two day national workshop/WhatsApp Image 2026-05-22 at 11.25.08.jpeg','','2026-12-04 05:40:15'),(56,127,'gallery/osmania University two day national workshop/WhatsApp Image 2026-06-02 at 12.38.08.jpeg','','2026-12-04 05:40:15'),(59,124,'uploads/gallery/img_6b12675de4add7.73115589.jpg','','2026-12-04 11:25:53'),(60,124,'uploads/gallery/img_6b1267df8078c7.59819343.jpg','','2026-12-04 11:25:53'),(61,124,'uploads/gallery/img_6b126816847429.28822576.jpg','','2026-12-04 11:25:53'),(62,124,'uploads/gallery/img_6b1269127fdee7.64903028.jpg','','2026-12-04 11:25:53'),(63,124,'uploads/gallery/img_6b126946596411.09304267.jpg','','2026-12-04 11:25:53'),(64,124,'uploads/gallery/img_6b12695e257532.79758313.jpg','','2026-12-04 11:25:53'),(65,124,'uploads/gallery/img_6b1269ea7b08f3.40904652.jpg','','2026-12-04 11:25:53'),(66,124,'uploads/gallery/img_6b126a02644c79.40115302.jpg','','2026-12-04 11:25:53'),(67,124,'uploads/gallery/img_6b126a338f3574.54451120.jpg','','2026-12-04 11:25:53'),(68,130,'uploads/gallery/6d5f77d020589dfc5b4002bd71c552d6.jpg','','2026-12-04 11:29:31');
/*!40000 ALTER TABLE `gallery_photos` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `homepage_banners`
--

DROP TABLE IF EXISTS `homepage_banners`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `homepage_banners` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL DEFAULT '',
  `short_description` text DEFAULT NULL,
  `target_url` varchar(1000) DEFAULT '',
  `start_datetime` datetime DEFAULT NULL,
  `end_datetime` datetime DEFAULT NULL,
  `institute_prefix` varchar(50) NOT NULL DEFAULT 'all',
  `image_path` varchar(255) NOT NULL,
  `caption` varchar(500) DEFAULT '',
  `display_order` int(11) NOT NULL DEFAULT 10,
  `status` enum('Active','Inactive') NOT NULL DEFAULT 'Active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_status_dates` (`status`,`start_datetime`,`end_datetime`),
  KEY `idx_display_order` (`display_order`),
  KEY `idx_inst_prefix` (`institute_prefix`)
) ENGINE=InnoDB AUTO_INCREMENT=352 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `homepage_banners`
--

LOCK TABLES `homepage_banners` WRITE;
/*!40000 ALTER TABLE `homepage_banners` DISABLE KEYS */;
INSERT INTO `homepage_banners` VALUES (265,'ANRF-PAIR Webinar: Advanced Radiomics and Predictive Modeling (CUK)','Webinar on 20th August 2026 by Prof. H. P. Rani','webinars.php?prefix=cuk','2026-08-20 09:00:00','2026-08-20 18:00:00','cuk','uploads/webinars/cuk_radiomics_webinar_poster.jpg','CUK Webinar Poster 20 Aug 2026',1,'Active','2026-08-25 05:34:46','2026-12-04 09:41:44'),(331,'SARAL AI – Hands-on Workshop on Creating, Sharing and Accessing Knowledge with AI Tools','','https://www.mgu.ac.in/orders-notifications/hands-on-workshop-saral-ai-anrf-pair-project-mgu/','2026-10-19 09:00:00','2026-11-03 11:00:00','mgu','uploads/slider/poster_6ad5a764c385d3.61385631.jpeg','SARAL AI – Hands-on Workshop on Creating, Sharing and Accessing Knowledge with AI Tools',1,'Active','2026-10-19 05:15:16','2026-12-04 09:41:44'),(334,'Saral AI Workshop','','',NULL,NULL,'all','uploads/slider/poster_saral_ai_workshop.jpeg','Saral AI Workshop',10,'Inactive','2026-12-04 05:40:15','2026-12-04 11:25:53'),(351,'Winter School on chemistry with computers','','event-detail.php?id=137',NULL,NULL,'all','uploads/slider/poster_6dd302b49a162b7fe0a8590fb215e8ae.jpg','Winter School on chemistry with computers',1,'Active','2026-12-04 11:25:53','2026-12-04 11:25:53');
/*!40000 ALTER TABLE `homepage_banners` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `infrastructure_facilities`
--

DROP TABLE IF EXISTS `infrastructure_facilities`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `infrastructure_facilities` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `description` text NOT NULL,
  `equipment_details` text DEFAULT NULL,
  `image_path` varchar(255) DEFAULT NULL,
  `institute_prefix` varchar(50) NOT NULL DEFAULT 'all',
  `display_order` int(11) NOT NULL DEFAULT 10,
  `status` enum('Active','Inactive') NOT NULL DEFAULT 'Active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `approval_status` enum('Pending','Approved','Rejected') NOT NULL DEFAULT 'Approved',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `infrastructure_facilities`
--

LOCK TABLES `infrastructure_facilities` WRITE;
/*!40000 ALTER TABLE `infrastructure_facilities` DISABLE KEYS */;
/*!40000 ALTER TABLE `infrastructure_facilities` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `kannur_conferences`
--

DROP TABLE IF EXISTS `kannur_conferences`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `kannur_conferences` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `conf_date` date NOT NULL,
  `organisers` varchar(255) DEFAULT NULL,
  `institute` varchar(255) DEFAULT NULL,
  `investigator` varchar(255) DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `content` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `taskno` varchar(50) DEFAULT NULL,
  `approval_status` enum('Pending','Approved','Rejected') NOT NULL DEFAULT 'Approved',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `kannur_conferences`
--

LOCK TABLES `kannur_conferences` WRITE;
/*!40000 ALTER TABLE `kannur_conferences` DISABLE KEYS */;
/*!40000 ALTER TABLE `kannur_conferences` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `kannur_gallery_events`
--

DROP TABLE IF EXISTS `kannur_gallery_events`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `kannur_gallery_events` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `event_name` varchar(300) NOT NULL,
  `coordinator_name` varchar(200) DEFAULT '',
  `event_date` date DEFAULT NULL,
  `photos_drive_link` varchar(1000) DEFAULT '',
  `category` varchar(100) DEFAULT 'General',
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `kannur_gallery_events`
--

LOCK TABLES `kannur_gallery_events` WRITE;
/*!40000 ALTER TABLE `kannur_gallery_events` DISABLE KEYS */;
/*!40000 ALTER TABLE `kannur_gallery_events` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `kannur_internships`
--

DROP TABLE IF EXISTS `kannur_internships`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `kannur_internships` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `task_no` varchar(50) DEFAULT NULL,
  `title` varchar(255) NOT NULL,
  `project_investigator` varchar(255) NOT NULL,
  `no_students_trained` int(11) NOT NULL DEFAULT 0,
  `students_names` text DEFAULT NULL,
  `no_days_trained` int(11) DEFAULT NULL,
  `content` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `approval_status` enum('Pending','Approved','Rejected') NOT NULL DEFAULT 'Approved',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `kannur_internships`
--

LOCK TABLES `kannur_internships` WRITE;
/*!40000 ALTER TABLE `kannur_internships` DISABLE KEYS */;
/*!40000 ALTER TABLE `kannur_internships` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `kannur_patent`
--

DROP TABLE IF EXISTS `kannur_patent`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `kannur_patent` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `task_no` varchar(50) DEFAULT NULL,
  `patent_id` varchar(20) NOT NULL,
  `patent_title` varchar(500) NOT NULL,
  `inventor_name` varchar(255) NOT NULL,
  `co_inventors` varchar(500) DEFAULT NULL,
  `application_no` varchar(100) DEFAULT NULL,
  `patent_no` varchar(100) DEFAULT NULL,
  `country` varchar(100) DEFAULT NULL,
  `filing_date` date DEFAULT NULL,
  `publication_date` date DEFAULT NULL,
  `grant_date` date DEFAULT NULL,
  `status` enum('Filed','Published','Granted','Rejected','Pending') NOT NULL DEFAULT 'Filed',
  `technology_area` varchar(200) DEFAULT NULL,
  `abstract` text DEFAULT NULL,
  `patent_file` varchar(500) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `approval_status` enum('Pending','Approved','Rejected') NOT NULL DEFAULT 'Approved',
  PRIMARY KEY (`id`),
  UNIQUE KEY `patent_id` (`patent_id`),
  KEY `idx_inventor` (`inventor_name`),
  KEY `idx_status` (`status`),
  KEY `idx_country` (`country`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `kannur_patent`
--

LOCK TABLES `kannur_patent` WRITE;
/*!40000 ALTER TABLE `kannur_patent` DISABLE KEYS */;
/*!40000 ALTER TABLE `kannur_patent` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `kannur_patents`
--

DROP TABLE IF EXISTS `kannur_patents`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `kannur_patents` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `task_no` varchar(50) DEFAULT NULL,
  `patent_title` varchar(500) NOT NULL,
  `inventor_name` varchar(500) DEFAULT NULL,
  `patent_number` varchar(255) DEFAULT NULL,
  `application_number` varchar(255) DEFAULT NULL,
  `filing_date` date DEFAULT NULL,
  `grant_date` date DEFAULT NULL,
  `patent_status` varchar(100) DEFAULT 'Filed',
  `approval_status` enum('Approved','Pending','Rejected') DEFAULT 'Approved',
  `publish_status` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `kannur_patents`
--

LOCK TABLES `kannur_patents` WRITE;
/*!40000 ALTER TABLE `kannur_patents` DISABLE KEYS */;
/*!40000 ALTER TABLE `kannur_patents` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `kannur_progress_report_capacity_events`
--

DROP TABLE IF EXISTS `kannur_progress_report_capacity_events`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `kannur_progress_report_capacity_events` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `progress_report_id` int(11) NOT NULL,
  `category` enum('Workshop_Conference','Training_Program') NOT NULL,
  `title` varchar(255) NOT NULL,
  `event_date` date DEFAULT NULL,
  `duration` varchar(100) DEFAULT NULL,
  `venue_mode` varchar(255) DEFAULT NULL,
  `organizing_institution` varchar(255) DEFAULT NULL,
  `participant_count` int(10) unsigned NOT NULL DEFAULT 0,
  `description` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_pr_events_id` (`progress_report_id`),
  KEY `idx_category` (`category`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `kannur_progress_report_capacity_events`
--

LOCK TABLES `kannur_progress_report_capacity_events` WRITE;
/*!40000 ALTER TABLE `kannur_progress_report_capacity_events` DISABLE KEYS */;
/*!40000 ALTER TABLE `kannur_progress_report_capacity_events` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `kannur_progress_report_publications`
--

DROP TABLE IF EXISTS `kannur_progress_report_publications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `kannur_progress_report_publications` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `progress_report_id` int(11) NOT NULL,
  `task_no` varchar(50) DEFAULT NULL,
  `publication_title` varchar(500) NOT NULL,
  `author_name` varchar(255) NOT NULL,
  `doi_number` varchar(255) DEFAULT NULL,
  `publication_date` date DEFAULT NULL,
  `publication_journal` varchar(300) NOT NULL,
  `impact_factor` decimal(6,3) DEFAULT NULL,
  `approval_status` enum('Pending','Approved','Rejected') NOT NULL DEFAULT 'Approved',
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_pr_id` (`progress_report_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `kannur_progress_report_publications`
--

LOCK TABLES `kannur_progress_report_publications` WRITE;
/*!40000 ALTER TABLE `kannur_progress_report_publications` DISABLE KEYS */;
/*!40000 ALTER TABLE `kannur_progress_report_publications` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `kannur_progress_reports`
--

DROP TABLE IF EXISTS `kannur_progress_reports`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `kannur_progress_reports` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `project_title` varchar(255) NOT NULL,
  `pi_name` varchar(255) NOT NULL,
  `co_pi_name` varchar(255) DEFAULT NULL,
  `task_no` varchar(50) NOT NULL,
  `work_package_no` varchar(100) DEFAULT NULL,
  `trl_level` tinyint(3) unsigned DEFAULT NULL,
  `trl_notes` text DEFAULT NULL,
  `approved_objects` text DEFAULT NULL,
  `methodology` text DEFAULT NULL,
  `summary_progress` text DEFAULT NULL,
  `interns_trained_count` int(10) unsigned NOT NULL DEFAULT 0,
  `created_at` datetime DEFAULT current_timestamp(),
  `approval_status` varchar(50) NOT NULL DEFAULT 'Draft',
  `include_publications` tinyint(1) NOT NULL DEFAULT 1,
  `include_capacity_building` tinyint(1) NOT NULL DEFAULT 1,
  `include_workshops` tinyint(1) NOT NULL DEFAULT 1,
  `include_training` tinyint(1) NOT NULL DEFAULT 1,
  `include_interns` tinyint(1) NOT NULL DEFAULT 1,
  `workshops_narrative` text DEFAULT NULL,
  `training_narrative` text DEFAULT NULL,
  `include_conferences` tinyint(1) NOT NULL DEFAULT 0,
  `include_webinars` tinyint(1) NOT NULL DEFAULT 0,
  `include_internships` tinyint(1) NOT NULL DEFAULT 0,
  `include_patents` tinyint(1) NOT NULL DEFAULT 0,
  `selected_publication_ids` text DEFAULT NULL,
  `selected_conference_ids` text DEFAULT NULL,
  `selected_webinar_ids` text DEFAULT NULL,
  `selected_internship_ids` text DEFAULT NULL,
  `selected_patent_ids` text DEFAULT NULL,
  `selected_workshop_ids` text DEFAULT NULL,
  `selected_training_ids` text DEFAULT NULL,
  `correction_comments` text DEFAULT NULL,
  `rejection_reason` text DEFAULT NULL,
  `reviewed_by` varchar(255) DEFAULT NULL,
  `reviewed_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `kannur_progress_reports`
--

LOCK TABLES `kannur_progress_reports` WRITE;
/*!40000 ALTER TABLE `kannur_progress_reports` DISABLE KEYS */;
/*!40000 ALTER TABLE `kannur_progress_reports` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `kannur_publications`
--

DROP TABLE IF EXISTS `kannur_publications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `kannur_publications` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `task_no` varchar(50) DEFAULT NULL,
  `publication_title` varchar(500) NOT NULL,
  `author_name` varchar(255) NOT NULL,
  `doi_number` varchar(255) DEFAULT NULL,
  `publication_date` date DEFAULT NULL,
  `publication_journal` varchar(300) NOT NULL,
  `impact_factor` decimal(6,3) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `approval_status` enum('Pending','Approved','Rejected') NOT NULL DEFAULT 'Approved',
  `publication_type` enum('Single','Joint') NOT NULL DEFAULT 'Single',
  PRIMARY KEY (`id`),
  KEY `idx_author` (`author_name`),
  KEY `idx_journal` (`publication_journal`),
  KEY `idx_date` (`publication_date`)
) ENGINE=InnoDB AUTO_INCREMENT=23 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `kannur_publications`
--

LOCK TABLES `kannur_publications` WRITE;
/*!40000 ALTER TABLE `kannur_publications` DISABLE KEYS */;
INSERT INTO `kannur_publications` VALUES (5,'19','Coral‐Structured CuO/Cu2O on Copper Foil as a Binder‐Free Electrode for Dopamine Sensing and Supercapacitor Applications','Vijayan Baiju K','10.1002/slct.20250414','2025-10-27','ChemistrySelect',2.300,'2026-08-15 12:06:18','Approved','Single'),(6,'19','Effect of cerium concentration on supercapacitor performance of BiVO4 nanosheets','Vijayan Baiju K','10.1007/s10854-025-15669-z','2025-09-08','Journal of Materials Science: Materials in Electronics',3.200,'2026-08-15 12:06:18','Approved','Single'),(7,'19','Carbon dots as sustainable electrolyte additives in high-energy-density supercapacitor prototypes based on Co3O4/ZnO electrodes.','Vijayan Baiju K','https://doi.org/10.1016/j.jacomc.2026.100186','2026-04-22','Journal of Alloys and Compounds Communications.',6.700,'2026-08-15 12:06:18','Approved','Single'),(8,'19','Graphitic carbon nitride-based nanozymes: Emerging platforms for biosensing, therapeutics, food monitoring and environmental applications.','Vijayan Baiju K','Under review',NULL,'Materials Chemistry Frontiers',8.100,'2026-08-15 12:06:18','Approved','Single'),(9,'24','Seeing the canopies for the forest: Habitat utilization mapping using habitat structure and composition','Joseph J','American Journal of Primatology','2026-01-05','American Journal of Primatology.',1.700,'2026-08-15 12:06:18','Approved','Single');
/*!40000 ALTER TABLE `kannur_publications` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `kannur_research_infrastructure`
--

DROP TABLE IF EXISTS `kannur_research_infrastructure`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `kannur_research_infrastructure` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `equipment_name` varchar(255) NOT NULL,
  `department` varchar(255) DEFAULT NULL,
  `specifications` text DEFAULT NULL,
  `incharge_name` varchar(255) DEFAULT NULL,
  `status` varchar(50) DEFAULT 'Operational',
  `approval_status` enum('Approved','Pending','Rejected') DEFAULT 'Approved',
  `publish_status` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `kannur_research_infrastructure`
--

LOCK TABLES `kannur_research_infrastructure` WRITE;
/*!40000 ALTER TABLE `kannur_research_infrastructure` DISABLE KEYS */;
/*!40000 ALTER TABLE `kannur_research_infrastructure` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `kannur_webinars`
--

DROP TABLE IF EXISTS `kannur_webinars`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `kannur_webinars` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `taskno` varchar(50) NOT NULL DEFAULT '',
  `title` varchar(255) NOT NULL,
  `webinar_date` datetime NOT NULL,
  `organisers` varchar(255) NOT NULL,
  `institute` varchar(255) DEFAULT NULL,
  `investigator` varchar(255) DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `content` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `approval_status` enum('Pending','Approved','Rejected') NOT NULL DEFAULT 'Approved',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `kannur_webinars`
--

LOCK TABLES `kannur_webinars` WRITE;
/*!40000 ALTER TABLE `kannur_webinars` DISABLE KEYS */;
/*!40000 ALTER TABLE `kannur_webinars` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `mgu_conferences`
--

DROP TABLE IF EXISTS `mgu_conferences`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `mgu_conferences` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `conf_date` date NOT NULL,
  `organisers` varchar(255) DEFAULT NULL,
  `institute` varchar(255) DEFAULT NULL,
  `investigator` varchar(255) DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `content` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `taskno` varchar(50) DEFAULT NULL,
  `approval_status` enum('Pending','Approved','Rejected') NOT NULL DEFAULT 'Approved',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `mgu_conferences`
--

LOCK TABLES `mgu_conferences` WRITE;
/*!40000 ALTER TABLE `mgu_conferences` DISABLE KEYS */;
/*!40000 ALTER TABLE `mgu_conferences` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `mgu_gallery_events`
--

DROP TABLE IF EXISTS `mgu_gallery_events`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `mgu_gallery_events` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `event_name` varchar(300) NOT NULL,
  `coordinator_name` varchar(200) DEFAULT '',
  `event_date` date DEFAULT NULL,
  `photos_drive_link` varchar(1000) DEFAULT '',
  `category` varchar(100) DEFAULT 'General',
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `mgu_gallery_events`
--

LOCK TABLES `mgu_gallery_events` WRITE;
/*!40000 ALTER TABLE `mgu_gallery_events` DISABLE KEYS */;
/*!40000 ALTER TABLE `mgu_gallery_events` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `mgu_internships`
--

DROP TABLE IF EXISTS `mgu_internships`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `mgu_internships` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `task_no` varchar(50) DEFAULT NULL,
  `title` varchar(255) NOT NULL,
  `project_investigator` varchar(255) NOT NULL,
  `no_students_trained` int(11) NOT NULL DEFAULT 0,
  `students_names` text DEFAULT NULL,
  `no_days_trained` int(11) DEFAULT NULL,
  `content` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `approval_status` enum('Pending','Approved','Rejected') NOT NULL DEFAULT 'Approved',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `mgu_internships`
--

LOCK TABLES `mgu_internships` WRITE;
/*!40000 ALTER TABLE `mgu_internships` DISABLE KEYS */;
/*!40000 ALTER TABLE `mgu_internships` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `mgu_patent`
--

DROP TABLE IF EXISTS `mgu_patent`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `mgu_patent` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `task_no` varchar(50) DEFAULT NULL,
  `patent_id` varchar(20) NOT NULL,
  `patent_title` varchar(500) NOT NULL,
  `inventor_name` varchar(255) NOT NULL,
  `co_inventors` varchar(500) DEFAULT NULL,
  `application_no` varchar(100) DEFAULT NULL,
  `patent_no` varchar(100) DEFAULT NULL,
  `country` varchar(100) DEFAULT NULL,
  `filing_date` date DEFAULT NULL,
  `publication_date` date DEFAULT NULL,
  `grant_date` date DEFAULT NULL,
  `status` enum('Filed','Published','Granted','Rejected','Pending') NOT NULL DEFAULT 'Filed',
  `technology_area` varchar(200) DEFAULT NULL,
  `abstract` text DEFAULT NULL,
  `patent_file` varchar(500) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `approval_status` enum('Pending','Approved','Rejected') NOT NULL DEFAULT 'Approved',
  PRIMARY KEY (`id`),
  UNIQUE KEY `patent_id` (`patent_id`),
  KEY `idx_inventor` (`inventor_name`),
  KEY `idx_status` (`status`),
  KEY `idx_country` (`country`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `mgu_patent`
--

LOCK TABLES `mgu_patent` WRITE;
/*!40000 ALTER TABLE `mgu_patent` DISABLE KEYS */;
/*!40000 ALTER TABLE `mgu_patent` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `mgu_patents`
--

DROP TABLE IF EXISTS `mgu_patents`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `mgu_patents` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `task_no` varchar(50) DEFAULT NULL,
  `patent_title` varchar(500) NOT NULL,
  `inventor_name` varchar(500) DEFAULT NULL,
  `patent_number` varchar(255) DEFAULT NULL,
  `application_number` varchar(255) DEFAULT NULL,
  `filing_date` date DEFAULT NULL,
  `grant_date` date DEFAULT NULL,
  `patent_status` varchar(100) DEFAULT 'Filed',
  `approval_status` enum('Approved','Pending','Rejected') DEFAULT 'Approved',
  `publish_status` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `mgu_patents`
--

LOCK TABLES `mgu_patents` WRITE;
/*!40000 ALTER TABLE `mgu_patents` DISABLE KEYS */;
/*!40000 ALTER TABLE `mgu_patents` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `mgu_progress_report_capacity_events`
--

DROP TABLE IF EXISTS `mgu_progress_report_capacity_events`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `mgu_progress_report_capacity_events` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `progress_report_id` int(11) NOT NULL,
  `category` enum('Workshop_Conference','Training_Program') NOT NULL,
  `title` varchar(255) NOT NULL,
  `event_date` date DEFAULT NULL,
  `duration` varchar(100) DEFAULT NULL,
  `venue_mode` varchar(255) DEFAULT NULL,
  `organizing_institution` varchar(255) DEFAULT NULL,
  `participant_count` int(10) unsigned NOT NULL DEFAULT 0,
  `description` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_pr_events_id` (`progress_report_id`),
  KEY `idx_category` (`category`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `mgu_progress_report_capacity_events`
--

LOCK TABLES `mgu_progress_report_capacity_events` WRITE;
/*!40000 ALTER TABLE `mgu_progress_report_capacity_events` DISABLE KEYS */;
/*!40000 ALTER TABLE `mgu_progress_report_capacity_events` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `mgu_progress_report_publications`
--

DROP TABLE IF EXISTS `mgu_progress_report_publications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `mgu_progress_report_publications` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `progress_report_id` int(11) NOT NULL,
  `task_no` varchar(50) DEFAULT NULL,
  `publication_title` varchar(500) NOT NULL,
  `author_name` varchar(255) NOT NULL,
  `doi_number` varchar(255) DEFAULT NULL,
  `publication_date` date DEFAULT NULL,
  `publication_journal` varchar(300) NOT NULL,
  `impact_factor` decimal(6,3) DEFAULT NULL,
  `approval_status` enum('Pending','Approved','Rejected') NOT NULL DEFAULT 'Approved',
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_pr_id` (`progress_report_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `mgu_progress_report_publications`
--

LOCK TABLES `mgu_progress_report_publications` WRITE;
/*!40000 ALTER TABLE `mgu_progress_report_publications` DISABLE KEYS */;
/*!40000 ALTER TABLE `mgu_progress_report_publications` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `mgu_progress_reports`
--

DROP TABLE IF EXISTS `mgu_progress_reports`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `mgu_progress_reports` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `project_title` varchar(255) NOT NULL,
  `pi_name` varchar(255) NOT NULL,
  `co_pi_name` varchar(255) DEFAULT NULL,
  `task_no` varchar(50) NOT NULL,
  `work_package_no` varchar(100) DEFAULT NULL,
  `trl_level` tinyint(3) unsigned DEFAULT NULL,
  `trl_notes` text DEFAULT NULL,
  `approved_objects` text DEFAULT NULL,
  `methodology` text DEFAULT NULL,
  `summary_progress` text DEFAULT NULL,
  `interns_trained_count` int(10) unsigned NOT NULL DEFAULT 0,
  `created_at` datetime DEFAULT current_timestamp(),
  `approval_status` varchar(50) NOT NULL DEFAULT 'Draft',
  `include_publications` tinyint(1) NOT NULL DEFAULT 1,
  `include_capacity_building` tinyint(1) NOT NULL DEFAULT 1,
  `include_workshops` tinyint(1) NOT NULL DEFAULT 1,
  `include_training` tinyint(1) NOT NULL DEFAULT 1,
  `include_interns` tinyint(1) NOT NULL DEFAULT 1,
  `workshops_narrative` text DEFAULT NULL,
  `training_narrative` text DEFAULT NULL,
  `include_conferences` tinyint(1) NOT NULL DEFAULT 0,
  `include_webinars` tinyint(1) NOT NULL DEFAULT 0,
  `include_internships` tinyint(1) NOT NULL DEFAULT 0,
  `include_patents` tinyint(1) NOT NULL DEFAULT 0,
  `selected_publication_ids` text DEFAULT NULL,
  `selected_conference_ids` text DEFAULT NULL,
  `selected_webinar_ids` text DEFAULT NULL,
  `selected_internship_ids` text DEFAULT NULL,
  `selected_patent_ids` text DEFAULT NULL,
  `selected_workshop_ids` text DEFAULT NULL,
  `selected_training_ids` text DEFAULT NULL,
  `correction_comments` text DEFAULT NULL,
  `rejection_reason` text DEFAULT NULL,
  `reviewed_by` varchar(255) DEFAULT NULL,
  `reviewed_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `mgu_progress_reports`
--

LOCK TABLES `mgu_progress_reports` WRITE;
/*!40000 ALTER TABLE `mgu_progress_reports` DISABLE KEYS */;
/*!40000 ALTER TABLE `mgu_progress_reports` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `mgu_publications`
--

DROP TABLE IF EXISTS `mgu_publications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `mgu_publications` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `task_no` varchar(50) DEFAULT NULL,
  `publication_title` varchar(500) NOT NULL,
  `author_name` varchar(255) NOT NULL,
  `doi_number` varchar(255) DEFAULT NULL,
  `publication_date` date DEFAULT NULL,
  `publication_journal` varchar(300) NOT NULL,
  `impact_factor` decimal(6,3) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `approval_status` enum('Pending','Approved','Rejected') NOT NULL DEFAULT 'Approved',
  `publication_type` enum('Single','Joint') NOT NULL DEFAULT 'Single',
  PRIMARY KEY (`id`),
  KEY `idx_author` (`author_name`),
  KEY `idx_journal` (`publication_journal`),
  KEY `idx_date` (`publication_date`)
) ENGINE=InnoDB AUTO_INCREMENT=24 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `mgu_publications`
--

LOCK TABLES `mgu_publications` WRITE;
/*!40000 ALTER TABLE `mgu_publications` DISABLE KEYS */;
INSERT INTO `mgu_publications` VALUES (5,'16','Structural and luminescence studies of SrBi2TeO7: Sm3+ phosphors with high CRI value for horticulture lighting and forensic applications','Biju, P.R.','https://doi.org/10.1016/j.jallcom.2025.185425','2026-01-15','Journal of Alloys and Compounds',6.300,'2026-08-15 12:06:18','Approved','Single'),(6,'16','Enhanced red emission and optical performance of novel Eu3+-doped low phonon tellurofluoroborate glasses for photonic applications','Biju, P.R.','https://doi.org/10.1016/j.jallcom.2026.187462','2026-04-05','Journal of Alloys and Compounds.',6.300,'2026-08-15 12:06:18','Approved','Single'),(22,'2','gandhi','saffadsf','0022','2026-09-23','vuih',0.040,'2026-09-10 17:28:54','Approved','Single'),(23,'2','gandhi','saffadsf','0022','2026-09-23','vuih',0.030,'2026-09-10 17:40:01','Approved','Single');
/*!40000 ALTER TABLE `mgu_publications` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `mgu_research_infrastructure`
--

DROP TABLE IF EXISTS `mgu_research_infrastructure`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `mgu_research_infrastructure` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `equipment_name` varchar(255) NOT NULL,
  `department` varchar(255) DEFAULT NULL,
  `specifications` text DEFAULT NULL,
  `incharge_name` varchar(255) DEFAULT NULL,
  `status` varchar(50) DEFAULT 'Operational',
  `approval_status` enum('Approved','Pending','Rejected') DEFAULT 'Approved',
  `publish_status` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `mgu_research_infrastructure`
--

LOCK TABLES `mgu_research_infrastructure` WRITE;
/*!40000 ALTER TABLE `mgu_research_infrastructure` DISABLE KEYS */;
/*!40000 ALTER TABLE `mgu_research_infrastructure` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `mgu_webinars`
--

DROP TABLE IF EXISTS `mgu_webinars`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `mgu_webinars` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `taskno` varchar(50) NOT NULL DEFAULT '',
  `title` varchar(255) NOT NULL,
  `webinar_date` datetime NOT NULL,
  `organisers` varchar(255) NOT NULL,
  `institute` varchar(255) DEFAULT NULL,
  `investigator` varchar(255) DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `content` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `approval_status` enum('Pending','Approved','Rejected') NOT NULL DEFAULT 'Approved',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `mgu_webinars`
--

LOCK TABLES `mgu_webinars` WRITE;
/*!40000 ALTER TABLE `mgu_webinars` DISABLE KEYS */;
/*!40000 ALTER TABLE `mgu_webinars` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ou_conferences`
--

DROP TABLE IF EXISTS `ou_conferences`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ou_conferences` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `conf_date` date NOT NULL,
  `organisers` varchar(255) DEFAULT NULL,
  `institute` varchar(255) DEFAULT NULL,
  `investigator` varchar(255) DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `content` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `taskno` varchar(50) DEFAULT NULL,
  `approval_status` enum('Pending','Approved','Rejected') NOT NULL DEFAULT 'Approved',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ou_conferences`
--

LOCK TABLES `ou_conferences` WRITE;
/*!40000 ALTER TABLE `ou_conferences` DISABLE KEYS */;
/*!40000 ALTER TABLE `ou_conferences` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ou_gallery_events`
--

DROP TABLE IF EXISTS `ou_gallery_events`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ou_gallery_events` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `event_name` varchar(300) NOT NULL,
  `coordinator_name` varchar(200) DEFAULT '',
  `event_date` date DEFAULT NULL,
  `photos_drive_link` varchar(1000) DEFAULT '',
  `category` varchar(100) DEFAULT 'General',
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ou_gallery_events`
--

LOCK TABLES `ou_gallery_events` WRITE;
/*!40000 ALTER TABLE `ou_gallery_events` DISABLE KEYS */;
/*!40000 ALTER TABLE `ou_gallery_events` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ou_internships`
--

DROP TABLE IF EXISTS `ou_internships`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ou_internships` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `task_no` varchar(50) DEFAULT NULL,
  `title` varchar(255) NOT NULL,
  `project_investigator` varchar(255) NOT NULL,
  `no_students_trained` int(11) NOT NULL DEFAULT 0,
  `students_names` text DEFAULT NULL,
  `no_days_trained` int(11) DEFAULT NULL,
  `content` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `approval_status` enum('Pending','Approved','Rejected') NOT NULL DEFAULT 'Approved',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ou_internships`
--

LOCK TABLES `ou_internships` WRITE;
/*!40000 ALTER TABLE `ou_internships` DISABLE KEYS */;
/*!40000 ALTER TABLE `ou_internships` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ou_patent`
--

DROP TABLE IF EXISTS `ou_patent`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ou_patent` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `task_no` varchar(50) DEFAULT NULL,
  `patent_id` varchar(20) NOT NULL,
  `patent_title` varchar(500) NOT NULL,
  `inventor_name` varchar(255) NOT NULL,
  `co_inventors` varchar(500) DEFAULT NULL,
  `application_no` varchar(100) DEFAULT NULL,
  `patent_no` varchar(100) DEFAULT NULL,
  `country` varchar(100) DEFAULT NULL,
  `filing_date` date DEFAULT NULL,
  `publication_date` date DEFAULT NULL,
  `grant_date` date DEFAULT NULL,
  `status` enum('Filed','Published','Granted','Rejected','Pending') NOT NULL DEFAULT 'Filed',
  `technology_area` varchar(200) DEFAULT NULL,
  `abstract` text DEFAULT NULL,
  `patent_file` varchar(500) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `approval_status` enum('Pending','Approved','Rejected') NOT NULL DEFAULT 'Approved',
  PRIMARY KEY (`id`),
  UNIQUE KEY `patent_id` (`patent_id`),
  KEY `idx_inventor` (`inventor_name`),
  KEY `idx_status` (`status`),
  KEY `idx_country` (`country`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ou_patent`
--

LOCK TABLES `ou_patent` WRITE;
/*!40000 ALTER TABLE `ou_patent` DISABLE KEYS */;
/*!40000 ALTER TABLE `ou_patent` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ou_patents`
--

DROP TABLE IF EXISTS `ou_patents`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ou_patents` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `task_no` varchar(50) DEFAULT NULL,
  `patent_title` varchar(500) NOT NULL,
  `inventor_name` varchar(500) DEFAULT NULL,
  `patent_number` varchar(255) DEFAULT NULL,
  `application_number` varchar(255) DEFAULT NULL,
  `filing_date` date DEFAULT NULL,
  `grant_date` date DEFAULT NULL,
  `patent_status` varchar(100) DEFAULT 'Filed',
  `approval_status` enum('Approved','Pending','Rejected') DEFAULT 'Approved',
  `publish_status` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ou_patents`
--

LOCK TABLES `ou_patents` WRITE;
/*!40000 ALTER TABLE `ou_patents` DISABLE KEYS */;
/*!40000 ALTER TABLE `ou_patents` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ou_progress_report_capacity_events`
--

DROP TABLE IF EXISTS `ou_progress_report_capacity_events`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ou_progress_report_capacity_events` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `progress_report_id` int(11) NOT NULL,
  `category` enum('Workshop_Conference','Training_Program') NOT NULL,
  `title` varchar(255) NOT NULL,
  `event_date` date DEFAULT NULL,
  `duration` varchar(100) DEFAULT NULL,
  `venue_mode` varchar(255) DEFAULT NULL,
  `organizing_institution` varchar(255) DEFAULT NULL,
  `participant_count` int(10) unsigned NOT NULL DEFAULT 0,
  `description` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_pr_events_id` (`progress_report_id`),
  KEY `idx_category` (`category`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ou_progress_report_capacity_events`
--

LOCK TABLES `ou_progress_report_capacity_events` WRITE;
/*!40000 ALTER TABLE `ou_progress_report_capacity_events` DISABLE KEYS */;
/*!40000 ALTER TABLE `ou_progress_report_capacity_events` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ou_progress_report_publications`
--

DROP TABLE IF EXISTS `ou_progress_report_publications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ou_progress_report_publications` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `progress_report_id` int(11) NOT NULL,
  `task_no` varchar(50) DEFAULT NULL,
  `publication_title` varchar(500) NOT NULL,
  `author_name` varchar(255) NOT NULL,
  `doi_number` varchar(255) DEFAULT NULL,
  `publication_date` date DEFAULT NULL,
  `publication_journal` varchar(300) NOT NULL,
  `impact_factor` decimal(6,3) DEFAULT NULL,
  `approval_status` enum('Pending','Approved','Rejected') NOT NULL DEFAULT 'Approved',
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_pr_id` (`progress_report_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ou_progress_report_publications`
--

LOCK TABLES `ou_progress_report_publications` WRITE;
/*!40000 ALTER TABLE `ou_progress_report_publications` DISABLE KEYS */;
/*!40000 ALTER TABLE `ou_progress_report_publications` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ou_progress_reports`
--

DROP TABLE IF EXISTS `ou_progress_reports`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ou_progress_reports` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `project_title` varchar(255) NOT NULL,
  `pi_name` varchar(255) NOT NULL,
  `co_pi_name` varchar(255) DEFAULT NULL,
  `task_no` varchar(50) NOT NULL,
  `work_package_no` varchar(100) DEFAULT NULL,
  `trl_level` tinyint(3) unsigned DEFAULT NULL,
  `trl_notes` text DEFAULT NULL,
  `approved_objects` text DEFAULT NULL,
  `methodology` text DEFAULT NULL,
  `summary_progress` text DEFAULT NULL,
  `interns_trained_count` int(10) unsigned NOT NULL DEFAULT 0,
  `created_at` datetime DEFAULT current_timestamp(),
  `approval_status` varchar(50) NOT NULL DEFAULT 'Draft',
  `include_publications` tinyint(1) NOT NULL DEFAULT 1,
  `include_capacity_building` tinyint(1) NOT NULL DEFAULT 1,
  `include_workshops` tinyint(1) NOT NULL DEFAULT 1,
  `include_training` tinyint(1) NOT NULL DEFAULT 1,
  `include_interns` tinyint(1) NOT NULL DEFAULT 1,
  `workshops_narrative` text DEFAULT NULL,
  `training_narrative` text DEFAULT NULL,
  `include_conferences` tinyint(1) NOT NULL DEFAULT 0,
  `include_webinars` tinyint(1) NOT NULL DEFAULT 0,
  `include_internships` tinyint(1) NOT NULL DEFAULT 0,
  `include_patents` tinyint(1) NOT NULL DEFAULT 0,
  `selected_publication_ids` text DEFAULT NULL,
  `selected_conference_ids` text DEFAULT NULL,
  `selected_webinar_ids` text DEFAULT NULL,
  `selected_internship_ids` text DEFAULT NULL,
  `selected_patent_ids` text DEFAULT NULL,
  `selected_workshop_ids` text DEFAULT NULL,
  `selected_training_ids` text DEFAULT NULL,
  `correction_comments` text DEFAULT NULL,
  `rejection_reason` text DEFAULT NULL,
  `reviewed_by` varchar(255) DEFAULT NULL,
  `reviewed_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ou_progress_reports`
--

LOCK TABLES `ou_progress_reports` WRITE;
/*!40000 ALTER TABLE `ou_progress_reports` DISABLE KEYS */;
/*!40000 ALTER TABLE `ou_progress_reports` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ou_publications`
--

DROP TABLE IF EXISTS `ou_publications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ou_publications` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `task_no` varchar(50) DEFAULT NULL,
  `publication_title` varchar(500) NOT NULL,
  `author_name` varchar(255) NOT NULL,
  `doi_number` varchar(255) DEFAULT NULL,
  `publication_date` date DEFAULT NULL,
  `publication_journal` varchar(300) NOT NULL,
  `impact_factor` decimal(6,3) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `approval_status` enum('Pending','Approved','Rejected') NOT NULL DEFAULT 'Approved',
  `publication_type` enum('Single','Joint') NOT NULL DEFAULT 'Single',
  PRIMARY KEY (`id`),
  KEY `idx_author` (`author_name`),
  KEY `idx_journal` (`publication_journal`),
  KEY `idx_date` (`publication_date`)
) ENGINE=InnoDB AUTO_INCREMENT=24 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ou_publications`
--

LOCK TABLES `ou_publications` WRITE;
/*!40000 ALTER TABLE `ou_publications` DISABLE KEYS */;
INSERT INTO `ou_publications` VALUES (6,'50/66/70','Exploring indole-1,3,4-thiadiazole Schiff base derivatives as anticancer agents: Design, synthesis, in vitro and in silico evaluation','Vijjulatha M','https://doi.org/10.1002/cmdc.202500231','2025-10-10','ChemMedChem.',3.500,'2026-08-15 12:06:18','Approved','Single'),(7,'36/64/71','Substrate-Directed Annulative-Sulfonylation/Desulfonylation Cascade Using (E)-β-Iodovinyl Sulfones: A Diverse Approach for the Synthesis of Imidazo[1,2-a]pyridines with Sulfone Motifs','Dr Raju Jannapa Reddy','10.1021/acs.joc.5c01427','2025-11-04','The Journal of Organic Chemistry',3.300,'2026-08-15 12:06:18','Approved','Single'),(8,'36/64/71','Base-mediated convenient synthesis of sulfonyl-1,2,3-NH-triazoles and β-amidovinyl sulfones using (E)-β-iodovinyl sulfones','Dr Raju Jannapa Reddy','10.1055/a-2932-0679','2026-08-05','Theime Synthesis',2.200,'2026-08-15 12:06:18','Approved','Single'),(9,'36/64/71','Cs₂CO₃-promoted hydrothiolation of ortho-(alkynyl) benzyl bromides for the construction of 3-isothiochromene derivatives','Dr Raju Jannapu Reddy',NULL,NULL,'',NULL,'2026-08-15 12:06:18','Approved','Single'),(10,'14','High-performance aza-coronene-based organic semiconductors for thin-film transistors and ultrasensitive herbicide detection','Dr. Someshwar Pola','https://doi.org/10.1002/asia.70728','2026-04-11','Chemistry – An Asian Journal',3.200,'2026-08-15 12:06:18','Approved','Single');
/*!40000 ALTER TABLE `ou_publications` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ou_research_infrastructure`
--

DROP TABLE IF EXISTS `ou_research_infrastructure`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ou_research_infrastructure` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `equipment_name` varchar(255) NOT NULL,
  `department` varchar(255) DEFAULT NULL,
  `specifications` text DEFAULT NULL,
  `incharge_name` varchar(255) DEFAULT NULL,
  `status` varchar(50) DEFAULT 'Operational',
  `approval_status` enum('Approved','Pending','Rejected') DEFAULT 'Approved',
  `publish_status` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ou_research_infrastructure`
--

LOCK TABLES `ou_research_infrastructure` WRITE;
/*!40000 ALTER TABLE `ou_research_infrastructure` DISABLE KEYS */;
/*!40000 ALTER TABLE `ou_research_infrastructure` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ou_webinars`
--

DROP TABLE IF EXISTS `ou_webinars`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ou_webinars` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `taskno` varchar(50) NOT NULL DEFAULT '',
  `title` varchar(255) NOT NULL,
  `webinar_date` datetime NOT NULL,
  `organisers` varchar(255) NOT NULL,
  `institute` varchar(255) DEFAULT NULL,
  `investigator` varchar(255) DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `content` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `approval_status` enum('Pending','Approved','Rejected') NOT NULL DEFAULT 'Approved',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ou_webinars`
--

LOCK TABLES `ou_webinars` WRITE;
/*!40000 ALTER TABLE `ou_webinars` DISABLE KEYS */;
/*!40000 ALTER TABLE `ou_webinars` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `progress_report_attachments`
--

DROP TABLE IF EXISTS `progress_report_attachments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `progress_report_attachments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `institute_prefix` varchar(20) NOT NULL,
  `progress_report_id` int(11) NOT NULL,
  `original_filename` varchar(255) NOT NULL,
  `stored_filename` varchar(255) NOT NULL,
  `file_path` varchar(500) NOT NULL,
  `mime_type` varchar(100) NOT NULL,
  `file_size` int(10) unsigned NOT NULL,
  `uploaded_by` varchar(100) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_report` (`institute_prefix`,`progress_report_id`),
  KEY `idx_stored_name` (`stored_filename`)
) ENGINE=InnoDB AUTO_INCREMENT=32 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `progress_report_attachments`
--

LOCK TABLES `progress_report_attachments` WRITE;
/*!40000 ALTER TABLE `progress_report_attachments` DISABLE KEYS */;
INSERT INTO `progress_report_attachments` VALUES (14,'uoh',40,'DOC-20261022-WA0019.docx','pra_uoh_40_fd9336d65f05ae4cbb1d196f_1793696690.docx','uploads/progress_reports_attachments/pra_uoh_40_fd9336d65f05ae4cbb1d196f_1793696690.docx','application/vnd.openxmlformats-officedocument.wordprocessingml.document',1452674,'superadmin@uoh.ac.in','2026-11-03 14:34:50',NULL),(15,'cuk',43,'DOC-20261022-WA0019.docx','pra_cuk_43_e9daebaff4ed1f88d0e11610_1793697215.docx','uploads/progress_reports_attachments/pra_cuk_43_e9daebaff4ed1f88d0e11610_1793697215.docx','application/vnd.openxmlformats-officedocument.wordprocessingml.document',1452674,'Idsathyan@cuk.ac.in','2026-11-03 14:43:35',NULL);
/*!40000 ALTER TABLE `progress_report_attachments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `progress_report_history`
--

DROP TABLE IF EXISTS `progress_report_history`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `progress_report_history` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `institute_prefix` varchar(20) NOT NULL,
  `report_id` int(11) NOT NULL,
  `previous_status` varchar(50) NOT NULL,
  `new_status` varchar(50) NOT NULL,
  `action_performed` varchar(50) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `user_role` varchar(50) NOT NULL,
  `username` varchar(255) NOT NULL,
  `comments` text DEFAULT NULL,
  `edit_summary` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_report` (`institute_prefix`,`report_id`),
  KEY `idx_created_at` (`created_at`)
) ENGINE=InnoDB AUTO_INCREMENT=104 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `progress_report_history`
--

LOCK TABLES `progress_report_history` WRITE;
/*!40000 ALTER TABLE `progress_report_history` DISABLE KEYS */;
INSERT INTO `progress_report_history` VALUES (1,'cuk',4,'Draft','Submitted','Submitted',NULL,'Spoke Admin','Idsathyan@cuk.ac.in',NULL,'Initial request logged via approval queue','2026-08-06 11:34:39'),(2,'cuk',4,'Submitted','Approved','Approved',NULL,'Hub Admin','superadmin@uoh.ac.in','Approved by Hub Admin',NULL,'2026-08-06 19:44:29'),(3,'cuk',4,'Draft','Submitted','Resubmitted',NULL,'Spoke Admin','Idsathyan@cuk.ac.in',NULL,'Initial request logged via approval queue','2026-08-27 22:33:08'),(4,'cuk',4,'Submitted','Approved','Approved',NULL,'Hub Admin','Hub Admin','Approved by Hub Admin',NULL,'2026-08-27 22:33:08'),(5,'cuk',4,'Draft','Submitted','Resubmitted',NULL,'Spoke Admin','Idsathyan@cuk.ac.in',NULL,'Initial request logged via approval queue','2026-08-27 22:33:29'),(6,'cuk',4,'Submitted','Approved','Approved',NULL,'Hub Admin','Hub Admin','Approved by Hub Admin',NULL,'2026-08-27 22:33:29'),(7,'cuk',4,'Draft','Submitted','Resubmitted',NULL,'Spoke Admin','Idsathyan@cuk.ac.in',NULL,'Initial request logged via approval queue','2026-08-27 22:33:37'),(8,'cuk',4,'Submitted','Approved','Approved',NULL,'Hub Admin','Hub Admin','Approved by Hub Admin',NULL,'2026-08-27 22:33:37'),(9,'cuk',4,'Draft','Submitted','Resubmitted',NULL,'Spoke Admin','Idsathyan@cuk.ac.in',NULL,'Initial request logged via approval queue','2026-08-27 22:34:32'),(10,'cuk',4,'Submitted','Approved','Approved',NULL,'Hub Admin','Hub Admin','Approved by Hub Admin',NULL,'2026-08-27 22:34:32'),(11,'cuk',4,'Draft','Submitted','Resubmitted',NULL,'Spoke Admin','Idsathyan@cuk.ac.in',NULL,'Initial request logged via approval queue','2026-08-27 22:34:41'),(12,'cuk',4,'Submitted','Approved','Approved',NULL,'Hub Admin','Hub Admin','Approved by Hub Admin',NULL,'2026-08-27 22:34:41'),(13,'cuk',4,'Draft','Submitted','Resubmitted',NULL,'Spoke Admin','Idsathyan@cuk.ac.in',NULL,'Initial request logged via approval queue','2026-08-27 22:35:31'),(14,'cuk',4,'Submitted','Approved','Approved',NULL,'Hub Admin','Hub Admin','Approved by Hub Admin',NULL,'2026-08-27 22:35:31'),(15,'cuk',36,'Draft','Submitted','Submitted',NULL,'Spoke Admin','superadmin',NULL,'Initial request logged via approval queue','2026-09-08 14:30:20'),(16,'cuk',36,'Submitted','Approved','Approved',NULL,'Hub Admin','superadmin','Approved by Hub Admin',NULL,'2026-09-08 14:30:20'),(17,'uoh',36,'Draft','Submitted','Submitted',NULL,'Spoke Admin','admin@uoh.ac.in',NULL,'Initial request logged via approval queue','2026-09-08 16:20:30'),(18,'uoh',36,'Submitted','Approved','Approved',NULL,'Hub Admin','superadmin@uoh.ac.in','Approved by Hub Admin',NULL,'2026-09-08 16:20:30'),(19,'uoh',36,'Draft','Submitted','Resubmitted',NULL,'Spoke Admin','admin@uoh.ac.in',NULL,'Initial request logged via approval queue','2026-09-08 16:20:30'),(20,'uoh',36,'Submitted','Approved','Approved',NULL,'Hub Admin','superadmin@uoh.ac.in','Approved by Hub Admin',NULL,'2026-09-08 16:20:30'),(21,'uoh',36,'Draft','Submitted','Resubmitted',NULL,'Spoke Admin','admin@uoh.ac.in',NULL,'Initial request logged via approval queue','2026-09-08 16:20:30'),(22,'uoh',36,'Submitted','Approved','Approved',NULL,'Hub Admin','superadmin@uoh.ac.in','Approved by Hub Admin',NULL,'2026-09-08 16:20:30'),(23,'uoh',36,'Draft','Submitted','Resubmitted',NULL,'Spoke Admin','admin@uoh.ac.in',NULL,'Initial request logged via approval queue','2026-09-08 16:20:30'),(24,'uoh',36,'Submitted','Rejected','Rejected',NULL,'Hub Admin','superadmin@uoh.ac.in','Incomplete details provided for Edit 3.',NULL,'2026-09-08 16:20:30'),(25,'uoh',37,'Draft','Submitted','Submitted',NULL,'Spoke Admin','unknown_admin',NULL,'Initial request logged via approval queue','2026-09-08 16:20:50'),(26,'uoh',37,'Submitted','Approved','Approved',NULL,'Hub Admin','superadmin@uoh.ac.in','Approved by Hub Admin',NULL,'2026-09-08 16:20:50'),(27,'uoh',37,'Draft','Submitted','Resubmitted',NULL,'Spoke Admin','unknown_admin',NULL,'Initial request logged via approval queue','2026-09-08 16:20:50'),(28,'uoh',37,'Submitted','Approved','Approved',NULL,'Hub Admin','superadmin@uoh.ac.in','Approved by Hub Admin',NULL,'2026-09-08 16:20:50'),(29,'uoh',37,'Draft','Submitted','Resubmitted',NULL,'Spoke Admin','unknown_admin',NULL,'Initial request logged via approval queue','2026-09-08 16:20:50'),(30,'uoh',37,'Submitted','Approved','Approved',NULL,'Hub Admin','superadmin@uoh.ac.in','Approved by Hub Admin',NULL,'2026-09-08 16:20:50'),(31,'uoh',37,'Draft','Submitted','Resubmitted',NULL,'Spoke Admin','unknown_admin',NULL,'Initial request logged via approval queue','2026-09-08 16:20:50'),(32,'uoh',37,'Submitted','Rejected','Rejected',NULL,'Hub Admin','superadmin@uoh.ac.in','Incomplete details provided for Edit 3.',NULL,'2026-09-08 16:20:50'),(33,'uoh',38,'Draft','Submitted','Submitted',NULL,'Spoke Admin','admin@uoh.ac.in',NULL,'Initial request logged via approval queue','2026-09-08 16:47:22'),(34,'uoh',38,'Submitted','Approved','Approved',NULL,'Hub Admin','superadmin@uoh.ac.in','Approved by Hub Admin',NULL,'2026-09-08 16:47:22'),(35,'uoh',38,'Draft','Submitted','Resubmitted',NULL,'Spoke Admin','admin@uoh.ac.in',NULL,'Initial request logged via approval queue','2026-09-08 16:47:22'),(36,'uoh',38,'Submitted','Approved','Approved',NULL,'Hub Admin','superadmin@uoh.ac.in','Approved by Hub Admin',NULL,'2026-09-08 16:47:22'),(37,'uoh',38,'Draft','Submitted','Resubmitted',NULL,'Spoke Admin','admin@uoh.ac.in',NULL,'Initial request logged via approval queue','2026-09-08 16:47:22'),(38,'uoh',38,'Submitted','Approved','Approved',NULL,'Hub Admin','superadmin@uoh.ac.in','Approved by Hub Admin',NULL,'2026-09-08 16:47:22'),(39,'uoh',38,'Draft','Submitted','Resubmitted',NULL,'Spoke Admin','admin@uoh.ac.in',NULL,'Initial request logged via approval queue','2026-09-08 16:47:22'),(40,'uoh',38,'Submitted','Rejected','Rejected',NULL,'Hub Admin','superadmin@uoh.ac.in','Rejection Test: Insufficient experimental data',NULL,'2026-09-08 16:47:22'),(41,'cuk',28,'Draft','Submitted','Resubmitted',NULL,'Spoke Admin','Idsathyan@cuk.ac.in',NULL,'Initial request logged via approval queue','2026-09-09 11:31:56'),(42,'cuk',28,'Submitted','Approved','Approved',NULL,'Hub Admin','superadmin@uoh.ac.in','Approved by Hub Admin',NULL,'2026-11-03 14:35:21'),(43,'uoh',13,'Draft','Submitted','Resubmitted',NULL,'Spoke Admin','superadmin',NULL,'Initial request logged via approval queue','2026-10-17 10:36:24'),(44,'uoh',13,'Submitted','Approved','Approved',NULL,'Hub Admin','superadmin','Approved by Hub Admin',NULL,'2026-10-17 10:36:24'),(45,'cuk',4,'Draft','Submitted','Resubmitted',NULL,'Spoke Admin','Idsathyan@cuk.ac.in',NULL,'Initial request logged via approval queue','2026-10-17 10:37:03'),(46,'cuk',4,'Submitted','Approved','Approved',NULL,'Hub Admin','Hub Admin','Approved by Hub Admin',NULL,'2026-10-17 10:37:03'),(47,'uoh',13,'Draft','Submitted','Resubmitted',NULL,'Spoke Admin','superadmin',NULL,'Initial request logged via approval queue','2026-10-17 10:37:03'),(48,'uoh',13,'Submitted','Approved','Approved',NULL,'Hub Admin','superadmin','Approved by Hub Admin',NULL,'2026-10-17 10:37:03'),(49,'uoh',13,'Draft','Submitted','Resubmitted',NULL,'Spoke Admin','superadmin',NULL,'Initial request logged via approval queue','2026-10-17 10:37:03'),(50,'uoh',13,'Submitted','Approved','Approved',NULL,'Hub Admin','superadmin','Approved by Hub Admin',NULL,'2026-10-17 10:37:03'),(51,'cuk',4,'Draft','Submitted','Resubmitted',NULL,'Spoke Admin','Idsathyan@cuk.ac.in',NULL,'Initial request logged via approval queue','2026-10-26 21:04:45'),(52,'cuk',4,'Submitted','Approved','Approved',NULL,'Hub Admin','Hub Admin','Approved by Hub Admin',NULL,'2026-10-26 21:04:45'),(53,'cuk',4,'Draft','Submitted','Resubmitted',NULL,'Spoke Admin','Idsathyan@cuk.ac.in',NULL,'Initial request logged via approval queue','2026-10-26 21:06:01'),(54,'cuk',4,'Submitted','Approved','Approved',NULL,'Hub Admin','Hub Admin','Approved by Hub Admin',NULL,'2026-10-26 21:06:01'),(55,'cuk',4,'Draft','Submitted','Resubmitted',NULL,'Spoke Admin','Idsathyan@cuk.ac.in',NULL,'Initial request logged via approval queue','2026-10-26 21:17:47'),(56,'cuk',4,'Submitted','Approved','Approved',NULL,'Hub Admin','Hub Admin','Approved by Hub Admin',NULL,'2026-10-26 21:17:47'),(57,'cuk',4,'Draft','Submitted','Resubmitted',NULL,'Spoke Admin','Idsathyan@cuk.ac.in',NULL,'Initial request logged via approval queue','2026-10-26 21:23:38'),(58,'cuk',4,'Submitted','Approved','Approved',NULL,'Hub Admin','superadmin@uoh.ac.in','Approved by Hub Admin',NULL,'2026-10-27 12:57:58'),(59,'uoh',13,'Draft','Submitted','Resubmitted',NULL,'Spoke Admin','superadmin',NULL,'Initial request logged via approval queue','2026-11-03 08:54:37'),(60,'uoh',13,'Submitted','Approved','Approved',NULL,'Hub Admin','superadmin','Approved by Hub Admin',NULL,'2026-11-03 08:54:37'),(61,'uoh',13,'Draft','Submitted','Resubmitted',NULL,'Spoke Admin','superadmin',NULL,'Initial request logged via approval queue','2026-11-03 08:54:37'),(62,'uoh',13,'Submitted','Approved','Approved',NULL,'Hub Admin','superadmin','Approved by Hub Admin',NULL,'2026-11-03 08:54:37'),(63,'cuk',43,'Draft','Submitted','Resubmitted',NULL,'Spoke Admin','Idsathyan@cuk.ac.in',NULL,'Initial request logged via approval queue','2026-11-03 14:43:35'),(64,'uoh',48,'Draft','Submitted','Submitted',6,'Spoke Admin','admin@uoh.ac.in',NULL,'Report submitted for review','2026-11-03 22:43:26'),(65,'uoh',48,'Submitted','Corrections Required','Corrections Required',8,'Hub Admin','superadmin@uoh.ac.in','Please expand on the TRL methodology section and verify patent numbers.',NULL,'2026-11-03 22:43:27'),(66,'uoh',48,'Corrections Required','Corrections Required','Draft Saved',6,'Spoke Admin','admin@uoh.ac.in',NULL,'Corrections draft saved','2026-11-03 22:43:28'),(67,'uoh',48,'Corrections Required','Resubmitted','Resubmitted',6,'Spoke Admin','admin@uoh.ac.in',NULL,'Corrected report resubmitted for approval','2026-11-03 22:43:28'),(68,'uoh',48,'Resubmitted','Resubmitted','Administrative Edit',8,'Hub Admin','superadmin@uoh.ac.in','Administrative corrections saved against report','Modified: Project Title, Approved Objectives','2026-11-03 22:43:28'),(69,'uoh',50,'Draft','Submitted','Submitted',6,'Spoke Admin','admin@uoh.ac.in',NULL,'Report submitted for review','2026-11-03 22:43:28'),(70,'uoh',50,'Submitted','Rejected','Rejected',8,'Hub Admin','superadmin@uoh.ac.in','Objectives do not align with ANRF research package milestones.',NULL,'2026-11-03 22:43:29'),(71,'uoh',48,'Resubmitted','Corrections Required','Corrections Required',8,'Hub Admin','superadmin@uoh.ac.in','Please update section 2',NULL,'2026-11-03 22:44:55'),(72,'uoh',48,'Corrections Required','Corrections Required','Corrections Required',8,'Hub Admin','superadmin@uoh.ac.in','Please update section 2',NULL,'2026-11-03 22:45:13'),(73,'uoh',51,'Draft','Submitted','Submitted',6,'Spoke Admin','admin@uoh.ac.in',NULL,'Report submitted for review','2026-11-03 22:46:02'),(74,'uoh',51,'Submitted','Corrections Required','Corrections Required',8,'Hub Admin','superadmin@uoh.ac.in','Please expand on the TRL methodology section and verify patent numbers.',NULL,'2026-11-03 22:46:03'),(75,'uoh',51,'Corrections Required','Corrections Required','Draft Saved',6,'Spoke Admin','admin@uoh.ac.in',NULL,'Corrections draft saved','2026-11-03 22:46:03'),(76,'uoh',51,'Corrections Required','Resubmitted','Resubmitted',6,'Spoke Admin','admin@uoh.ac.in',NULL,'Corrected report resubmitted for approval','2026-11-03 22:46:03'),(77,'uoh',51,'Resubmitted','Resubmitted','Administrative Edit',8,'Hub Admin','superadmin@uoh.ac.in','Administrative corrections saved against report','Modified: Project Title, Approved Objectives','2026-11-03 22:46:03'),(78,'uoh',52,'Draft','Submitted','Submitted',6,'Spoke Admin','admin@uoh.ac.in',NULL,'Report submitted for review','2026-11-03 22:46:04'),(79,'uoh',52,'Submitted','Rejected','Rejected',8,'Hub Admin','superadmin@uoh.ac.in','Objectives do not align with ANRF research package milestones.',NULL,'2026-11-03 22:46:04'),(80,'uoh',51,'Resubmitted','Approved','Approved',8,'Hub Admin','superadmin@uoh.ac.in','Approved by Hub Admin',NULL,'2026-11-03 22:46:04'),(81,'uoh',53,'Draft','Submitted','Submitted',6,'Spoke Admin','admin@uoh.ac.in',NULL,'Report submitted for review','2026-11-03 22:47:14'),(82,'uoh',53,'Submitted','Corrections Required','Corrections Required',8,'Hub Admin','superadmin@uoh.ac.in','Please expand on the TRL methodology section and verify patent numbers.',NULL,'2026-11-03 22:47:15'),(83,'uoh',53,'Corrections Required','Corrections Required','Draft Saved',6,'Spoke Admin','admin@uoh.ac.in',NULL,'Corrections draft saved','2026-11-03 22:47:15'),(84,'uoh',53,'Corrections Required','Resubmitted','Resubmitted',6,'Spoke Admin','admin@uoh.ac.in',NULL,'Corrected report resubmitted for approval','2026-11-03 22:47:15'),(85,'uoh',53,'Resubmitted','Resubmitted','Administrative Edit',8,'Hub Admin','superadmin@uoh.ac.in','Administrative corrections saved against report','Modified: Project Title, Approved Objectives','2026-11-03 22:47:15'),(86,'uoh',54,'Draft','Submitted','Submitted',6,'Spoke Admin','admin@uoh.ac.in',NULL,'Report submitted for review','2026-11-03 22:47:16'),(87,'uoh',54,'Submitted','Rejected','Rejected',8,'Hub Admin','superadmin@uoh.ac.in','Objectives do not align with ANRF research package milestones.',NULL,'2026-11-03 22:47:16'),(88,'uoh',53,'Resubmitted','Approved','Approved',8,'Hub Admin','superadmin@uoh.ac.in','Approved by Hub Admin',NULL,'2026-11-03 22:47:16'),(89,'cuk',53,'Draft','Draft','Draft Saved',1,'Spoke Admin','Idsathyan@cuk.ac.in',NULL,'Draft saved','2026-11-03 22:47:17'),(90,'uoh',55,'Draft','Submitted','Submitted',6,'Spoke Admin','admin@uoh.ac.in',NULL,'Report submitted for review','2026-11-03 22:48:00'),(91,'uoh',56,'Draft','Submitted','Submitted',6,'Spoke Admin','admin@uoh.ac.in',NULL,'Report submitted for review','2026-11-03 22:48:00'),(92,'uoh',56,'Submitted','Corrections Required','Corrections Required',8,'Hub Admin','superadmin@uoh.ac.in','Please include the comparative efficiency data table in Summary of Progress, add the registered conference presentation, and provide more detail on the FPGA hardware specification.',NULL,'2026-11-03 22:48:00'),(93,'uoh',59,'Draft','Submitted','Submitted',6,'Spoke Admin','admin@uoh.ac.in',NULL,'Report submitted for review','2026-11-05 18:43:40'),(94,'uoh',59,'Submitted','Corrections Required','Corrections Required',8,'Hub Admin','superadmin@uoh.ac.in','Please expand on the TRL methodology section and verify patent numbers.',NULL,'2026-11-05 18:43:41'),(95,'uoh',59,'Corrections Required','Corrections Required','Draft Saved',6,'Spoke Admin','admin@uoh.ac.in',NULL,'Corrections draft saved','2026-11-05 18:43:41'),(96,'uoh',59,'Corrections Required','Resubmitted','Resubmitted',6,'Spoke Admin','admin@uoh.ac.in',NULL,'Corrected report resubmitted for approval','2026-11-05 18:43:41'),(97,'uoh',59,'Resubmitted','Resubmitted','Administrative Edit',8,'Hub Admin','superadmin@uoh.ac.in','Administrative corrections saved against report','Modified: Project Title, Approved Objectives','2026-11-05 18:43:42'),(98,'uoh',60,'Draft','Submitted','Submitted',6,'Spoke Admin','admin@uoh.ac.in',NULL,'Report submitted for review','2026-11-05 18:43:43'),(99,'uoh',60,'Submitted','Rejected','Rejected',8,'Hub Admin','superadmin@uoh.ac.in','Objectives do not align with ANRF research package milestones.',NULL,'2026-11-05 18:43:43'),(100,'uoh',59,'Resubmitted','Approved','Approved',8,'Hub Admin','superadmin@uoh.ac.in','Approved by Hub Admin',NULL,'2026-11-05 18:43:43'),(101,'cuk',59,'Draft','Draft','Draft Saved',1,'Spoke Admin','Idsathyan@cuk.ac.in',NULL,'Draft saved','2026-11-05 18:43:44');
/*!40000 ALTER TABLE `progress_report_history` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `progress_report_metadata`
--

DROP TABLE IF EXISTS `progress_report_metadata`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `progress_report_metadata` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `institute_prefix` varchar(20) NOT NULL,
  `progress_report_id` int(11) NOT NULL,
  `is_draft` tinyint(1) NOT NULL DEFAULT 1,
  `completion_percent` int(11) NOT NULL DEFAULT 0,
  `last_saved_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_inst_rep` (`institute_prefix`,`progress_report_id`),
  KEY `idx_draft` (`institute_prefix`,`is_draft`)
) ENGINE=InnoDB AUTO_INCREMENT=143 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `progress_report_metadata`
--

LOCK TABLES `progress_report_metadata` WRITE;
/*!40000 ALTER TABLE `progress_report_metadata` DISABLE KEYS */;
INSERT INTO `progress_report_metadata` VALUES (7,'uoh',48,1,85,'2026-11-03 22:45:13','2026-11-03 14:31:06'),(8,'uoh',40,0,60,'2026-11-03 14:34:50','2026-11-03 14:34:26'),(11,'uoh',49,1,50,'2026-11-03 14:38:11','2026-11-03 14:37:27'),(14,'cuk',43,0,75,'2026-11-03 14:43:35','2026-11-03 14:41:32'),(31,'uoh',50,0,45,'2026-11-03 22:43:29','2026-11-03 22:43:28'),(36,'uoh',51,0,85,'2026-11-03 22:46:04','2026-11-03 22:46:02'),(42,'uoh',52,0,45,'2026-11-03 22:46:04','2026-11-03 22:46:04'),(46,'uoh',53,0,85,'2026-11-03 22:47:16','2026-11-03 22:47:14'),(52,'uoh',54,0,45,'2026-11-03 22:47:16','2026-11-03 22:47:16'),(56,'cuk',53,1,0,'2026-11-03 22:47:17','2026-11-03 22:47:17'),(57,'uoh',55,0,85,'2026-11-03 22:48:00','2026-11-03 22:48:00'),(59,'uoh',56,1,85,'2026-11-03 22:48:00','2026-11-03 22:48:00'),(68,'uoh',59,0,85,'2026-11-05 18:43:43','2026-11-05 18:43:40'),(74,'uoh',60,0,45,'2026-11-05 18:43:43','2026-11-05 18:43:42'),(78,'cuk',59,1,0,'2026-11-05 18:43:44','2026-11-05 18:43:44'),(84,'uoh',62,1,0,'2026-11-06 15:53:25','2026-11-05 19:29:46'),(102,'uoh',75,1,0,'2026-11-06 15:54:40','2026-11-06 15:54:40'),(111,'uoh',82,1,0,'2026-11-06 16:02:23','2026-11-06 16:02:23'),(131,'uoh',100,1,10,'2026-11-06 18:03:05','2026-11-06 18:03:05');
/*!40000 ALTER TABLE `progress_report_metadata` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `progress_reports`
--

DROP TABLE IF EXISTS `progress_reports`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `progress_reports` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `report_title` varchar(255) NOT NULL,
  `year` int(11) DEFAULT 2026,
  `institute_prefix` varchar(50) DEFAULT 'uoh',
  `pdf_path` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `progress_reports`
--

LOCK TABLES `progress_reports` WRITE;
/*!40000 ALTER TABLE `progress_reports` DISABLE KEYS */;
/*!40000 ALTER TABLE `progress_reports` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `publication_institutes`
--

DROP TABLE IF EXISTS `publication_institutes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `publication_institutes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `publication_id` int(11) NOT NULL,
  `owner_prefix` varchar(20) NOT NULL COMMENT 'prefix of owner table',
  `institute_prefix` varchar(20) NOT NULL COMMENT 'Participating institute',
  `relationship` enum('OWNER','COLLABORATOR') NOT NULL DEFAULT 'COLLABORATOR',
  `status` enum('Invited','Accepted','Rejected') NOT NULL DEFAULT 'Accepted',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_pub_inst` (`publication_id`,`owner_prefix`,`institute_prefix`)
) ENGINE=InnoDB AUTO_INCREMENT=91 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `publication_institutes`
--

LOCK TABLES `publication_institutes` WRITE;
/*!40000 ALTER TABLE `publication_institutes` DISABLE KEYS */;
INSERT INTO `publication_institutes` VALUES (1,7,'cuk','ou','COLLABORATOR','Accepted','2026-09-10 15:52:37'),(2,29,'cuk','ou','COLLABORATOR','Accepted','2026-09-10 15:52:37'),(3,29,'cuk','uoh','COLLABORATOR','Accepted','2026-09-10 15:52:37'),(4,29,'cuk','svu','COLLABORATOR','Invited','2026-09-10 15:52:37'),(86,46,'cuk','cuk','OWNER','Accepted','2026-09-25 12:35:17'),(87,46,'cuk','mgu','COLLABORATOR','Accepted','2026-09-25 12:35:17'),(88,46,'cuk','ou','COLLABORATOR','Accepted','2026-09-25 12:35:17'),(89,46,'cuk','svu','COLLABORATOR','Accepted','2026-09-25 12:35:17'),(90,46,'cuk','uoh','COLLABORATOR','Accepted','2026-09-25 12:35:17');
/*!40000 ALTER TABLE `publication_institutes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `research_areas`
--

DROP TABLE IF EXISTS `research_areas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `research_areas` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `description` text NOT NULL,
  `image_path` varchar(255) DEFAULT NULL,
  `display_order` int(11) NOT NULL DEFAULT 10,
  `status` enum('Active','Inactive') NOT NULL DEFAULT 'Active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `research_areas`
--

LOCK TABLES `research_areas` WRITE;
/*!40000 ALTER TABLE `research_areas` DISABLE KEYS */;
/*!40000 ALTER TABLE `research_areas` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `svu_conferences`
--

DROP TABLE IF EXISTS `svu_conferences`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `svu_conferences` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `conf_date` date NOT NULL,
  `organisers` varchar(255) DEFAULT NULL,
  `institute` varchar(255) DEFAULT NULL,
  `investigator` varchar(255) DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `content` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `taskno` varchar(50) DEFAULT NULL,
  `approval_status` enum('Pending','Approved','Rejected') NOT NULL DEFAULT 'Approved',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `svu_conferences`
--

LOCK TABLES `svu_conferences` WRITE;
/*!40000 ALTER TABLE `svu_conferences` DISABLE KEYS */;
/*!40000 ALTER TABLE `svu_conferences` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `svu_gallery_events`
--

DROP TABLE IF EXISTS `svu_gallery_events`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `svu_gallery_events` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `event_name` varchar(300) NOT NULL,
  `coordinator_name` varchar(200) DEFAULT '',
  `event_date` date DEFAULT NULL,
  `photos_drive_link` varchar(1000) DEFAULT '',
  `category` varchar(100) DEFAULT 'General',
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `svu_gallery_events`
--

LOCK TABLES `svu_gallery_events` WRITE;
/*!40000 ALTER TABLE `svu_gallery_events` DISABLE KEYS */;
/*!40000 ALTER TABLE `svu_gallery_events` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `svu_internships`
--

DROP TABLE IF EXISTS `svu_internships`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `svu_internships` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `task_no` varchar(50) DEFAULT NULL,
  `title` varchar(255) NOT NULL,
  `project_investigator` varchar(255) NOT NULL,
  `no_students_trained` int(11) NOT NULL DEFAULT 0,
  `students_names` text DEFAULT NULL,
  `no_days_trained` int(11) DEFAULT NULL,
  `content` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `approval_status` enum('Pending','Approved','Rejected') NOT NULL DEFAULT 'Approved',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `svu_internships`
--

LOCK TABLES `svu_internships` WRITE;
/*!40000 ALTER TABLE `svu_internships` DISABLE KEYS */;
/*!40000 ALTER TABLE `svu_internships` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `svu_patent`
--

DROP TABLE IF EXISTS `svu_patent`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `svu_patent` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `task_no` varchar(50) DEFAULT NULL,
  `patent_id` varchar(20) NOT NULL,
  `patent_title` varchar(500) NOT NULL,
  `inventor_name` varchar(255) NOT NULL,
  `co_inventors` varchar(500) DEFAULT NULL,
  `application_no` varchar(100) DEFAULT NULL,
  `patent_no` varchar(100) DEFAULT NULL,
  `country` varchar(100) DEFAULT NULL,
  `filing_date` date DEFAULT NULL,
  `publication_date` date DEFAULT NULL,
  `grant_date` date DEFAULT NULL,
  `status` enum('Filed','Published','Granted','Rejected','Pending') NOT NULL DEFAULT 'Filed',
  `technology_area` varchar(200) DEFAULT NULL,
  `abstract` text DEFAULT NULL,
  `patent_file` varchar(500) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `approval_status` enum('Pending','Approved','Rejected') NOT NULL DEFAULT 'Approved',
  PRIMARY KEY (`id`),
  UNIQUE KEY `patent_id` (`patent_id`),
  KEY `idx_inventor` (`inventor_name`),
  KEY `idx_status` (`status`),
  KEY `idx_country` (`country`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `svu_patent`
--

LOCK TABLES `svu_patent` WRITE;
/*!40000 ALTER TABLE `svu_patent` DISABLE KEYS */;
/*!40000 ALTER TABLE `svu_patent` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `svu_patents`
--

DROP TABLE IF EXISTS `svu_patents`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `svu_patents` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `task_no` varchar(50) DEFAULT NULL,
  `patent_title` varchar(500) NOT NULL,
  `inventor_name` varchar(500) DEFAULT NULL,
  `patent_number` varchar(255) DEFAULT NULL,
  `application_number` varchar(255) DEFAULT NULL,
  `filing_date` date DEFAULT NULL,
  `grant_date` date DEFAULT NULL,
  `patent_status` varchar(100) DEFAULT 'Filed',
  `approval_status` enum('Approved','Pending','Rejected') DEFAULT 'Approved',
  `publish_status` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `svu_patents`
--

LOCK TABLES `svu_patents` WRITE;
/*!40000 ALTER TABLE `svu_patents` DISABLE KEYS */;
/*!40000 ALTER TABLE `svu_patents` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `svu_progress_report_capacity_events`
--

DROP TABLE IF EXISTS `svu_progress_report_capacity_events`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `svu_progress_report_capacity_events` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `progress_report_id` int(11) NOT NULL,
  `category` enum('Workshop_Conference','Training_Program') NOT NULL,
  `title` varchar(255) NOT NULL,
  `event_date` date DEFAULT NULL,
  `duration` varchar(100) DEFAULT NULL,
  `venue_mode` varchar(255) DEFAULT NULL,
  `organizing_institution` varchar(255) DEFAULT NULL,
  `participant_count` int(10) unsigned NOT NULL DEFAULT 0,
  `description` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_pr_events_id` (`progress_report_id`),
  KEY `idx_category` (`category`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `svu_progress_report_capacity_events`
--

LOCK TABLES `svu_progress_report_capacity_events` WRITE;
/*!40000 ALTER TABLE `svu_progress_report_capacity_events` DISABLE KEYS */;
/*!40000 ALTER TABLE `svu_progress_report_capacity_events` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `svu_progress_report_publications`
--

DROP TABLE IF EXISTS `svu_progress_report_publications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `svu_progress_report_publications` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `progress_report_id` int(11) NOT NULL,
  `task_no` varchar(50) DEFAULT NULL,
  `publication_title` varchar(500) NOT NULL,
  `author_name` varchar(255) NOT NULL,
  `doi_number` varchar(255) DEFAULT NULL,
  `publication_date` date DEFAULT NULL,
  `publication_journal` varchar(300) NOT NULL,
  `impact_factor` decimal(6,3) DEFAULT NULL,
  `approval_status` enum('Pending','Approved','Rejected') NOT NULL DEFAULT 'Approved',
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_pr_id` (`progress_report_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `svu_progress_report_publications`
--

LOCK TABLES `svu_progress_report_publications` WRITE;
/*!40000 ALTER TABLE `svu_progress_report_publications` DISABLE KEYS */;
/*!40000 ALTER TABLE `svu_progress_report_publications` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `svu_progress_reports`
--

DROP TABLE IF EXISTS `svu_progress_reports`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `svu_progress_reports` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `project_title` varchar(255) NOT NULL,
  `pi_name` varchar(255) NOT NULL,
  `co_pi_name` varchar(255) DEFAULT NULL,
  `task_no` varchar(50) NOT NULL,
  `work_package_no` varchar(100) DEFAULT NULL,
  `trl_level` tinyint(3) unsigned DEFAULT NULL,
  `trl_notes` text DEFAULT NULL,
  `approved_objects` text DEFAULT NULL,
  `methodology` text DEFAULT NULL,
  `summary_progress` text DEFAULT NULL,
  `interns_trained_count` int(10) unsigned NOT NULL DEFAULT 0,
  `created_at` datetime DEFAULT current_timestamp(),
  `approval_status` varchar(50) NOT NULL DEFAULT 'Draft',
  `include_publications` tinyint(1) NOT NULL DEFAULT 1,
  `include_capacity_building` tinyint(1) NOT NULL DEFAULT 1,
  `include_workshops` tinyint(1) NOT NULL DEFAULT 1,
  `include_training` tinyint(1) NOT NULL DEFAULT 1,
  `include_interns` tinyint(1) NOT NULL DEFAULT 1,
  `workshops_narrative` text DEFAULT NULL,
  `training_narrative` text DEFAULT NULL,
  `include_conferences` tinyint(1) NOT NULL DEFAULT 0,
  `include_webinars` tinyint(1) NOT NULL DEFAULT 0,
  `include_internships` tinyint(1) NOT NULL DEFAULT 0,
  `include_patents` tinyint(1) NOT NULL DEFAULT 0,
  `selected_publication_ids` text DEFAULT NULL,
  `selected_conference_ids` text DEFAULT NULL,
  `selected_webinar_ids` text DEFAULT NULL,
  `selected_internship_ids` text DEFAULT NULL,
  `selected_patent_ids` text DEFAULT NULL,
  `selected_workshop_ids` text DEFAULT NULL,
  `selected_training_ids` text DEFAULT NULL,
  `correction_comments` text DEFAULT NULL,
  `rejection_reason` text DEFAULT NULL,
  `reviewed_by` varchar(255) DEFAULT NULL,
  `reviewed_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `svu_progress_reports`
--

LOCK TABLES `svu_progress_reports` WRITE;
/*!40000 ALTER TABLE `svu_progress_reports` DISABLE KEYS */;
/*!40000 ALTER TABLE `svu_progress_reports` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `svu_publications`
--

DROP TABLE IF EXISTS `svu_publications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `svu_publications` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `task_no` varchar(50) DEFAULT NULL,
  `publication_title` varchar(500) NOT NULL,
  `author_name` varchar(255) NOT NULL,
  `doi_number` varchar(255) DEFAULT NULL,
  `publication_date` date DEFAULT NULL,
  `publication_journal` varchar(300) NOT NULL,
  `impact_factor` decimal(6,3) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `approval_status` enum('Pending','Approved','Rejected') NOT NULL DEFAULT 'Approved',
  `publication_type` enum('Single','Joint') NOT NULL DEFAULT 'Single',
  PRIMARY KEY (`id`),
  KEY `idx_author` (`author_name`),
  KEY `idx_journal` (`publication_journal`),
  KEY `idx_date` (`publication_date`)
) ENGINE=InnoDB AUTO_INCREMENT=18 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `svu_publications`
--

LOCK TABLES `svu_publications` WRITE;
/*!40000 ALTER TABLE `svu_publications` DISABLE KEYS */;
/*!40000 ALTER TABLE `svu_publications` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `svu_research_infrastructure`
--

DROP TABLE IF EXISTS `svu_research_infrastructure`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `svu_research_infrastructure` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `equipment_name` varchar(255) NOT NULL,
  `department` varchar(255) DEFAULT NULL,
  `specifications` text DEFAULT NULL,
  `incharge_name` varchar(255) DEFAULT NULL,
  `status` varchar(50) DEFAULT 'Operational',
  `approval_status` enum('Approved','Pending','Rejected') DEFAULT 'Approved',
  `publish_status` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `svu_research_infrastructure`
--

LOCK TABLES `svu_research_infrastructure` WRITE;
/*!40000 ALTER TABLE `svu_research_infrastructure` DISABLE KEYS */;
/*!40000 ALTER TABLE `svu_research_infrastructure` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `svu_webinars`
--

DROP TABLE IF EXISTS `svu_webinars`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `svu_webinars` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `taskno` varchar(50) NOT NULL DEFAULT '',
  `title` varchar(255) NOT NULL,
  `speaker_name` varchar(255) DEFAULT NULL,
  `affiliation` varchar(255) DEFAULT NULL,
  `webinar_date` datetime NOT NULL,
  `link` varchar(1000) DEFAULT NULL,
  `whatsapp_link` varchar(1000) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `publish_status` tinyint(1) NOT NULL DEFAULT 1,
  `organisers` varchar(255) NOT NULL,
  `institute` varchar(255) DEFAULT NULL,
  `investigator` varchar(255) DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `content` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `keynote_speaker` varchar(255) DEFAULT NULL,
  `resource_persons` text DEFAULT NULL,
  `conveners` varchar(255) DEFAULT NULL,
  `official_email` varchar(255) DEFAULT NULL,
  `contact_phone` varchar(255) DEFAULT NULL,
  `approval_status` enum('Pending','Approved','Rejected') NOT NULL DEFAULT 'Approved',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `svu_webinars`
--

LOCK TABLES `svu_webinars` WRITE;
/*!40000 ALTER TABLE `svu_webinars` DISABLE KEYS */;
INSERT INTO `svu_webinars` VALUES (4,'WEB-SVU-2026-01','Webinar on Smart Nano Biosensors for Rapid Healthcare Diagnostics','Prof. Tata Narasinga Rao (Keynote Speaker)','Sri Venkateswara University, Tirupati','2026-05-20 10:00:00','https://forms.gle/4CbPrh75gUiolg869','https://chat.whatsapp.com/I5TsRTkwkw8KIBfJw31pZC','This webinar aims to provide insights into recent advances in smart nano biosensors, rapid healthcare diagnostics, electrochemical sensing technologies and emerging nanomaterial-based biomedical applications.\n\nKeynote Speaker: Prof. Tata Narasinga Rao (Vice-Chancellor, SV University)\n\nResource Persons:\n• Prof. V.V.S.S. Srikanth (University of Hyderabad)\n• Prof. G. Madhavi (SV University)\n• Prof. A. Rajanikanth (University of Hyderabad)\n• Prof. Baiju Vijayan (Kannur University)\n• Prof. L.S. Sharma (Yogi Vemana University)\n• Dr. Y.V. Manohara Reddy (Delhi University)\n\nConveners: Prof. G. Madhavi & Prof. V.V.S.S. Srikanth\nRegistration Fee: No Registration Fee\nCertificate: e-Certificates will be provided to the registered participants.\nOfficial Email: anrfpairsvu@gmail.com\nContact: 91 94400 96500\nWhatsApp Group: https://chat.whatsapp.com/I5TsRTkwkw8KIBfJw31pZC',1,'SVU ANRF-PAIR Project Group','Sri Venkateswara University, Tirupati','Prof. G. Madhavi & Prof. V.V.S.S. Srikanth','uploads/webinars/smart_nano_biosensors_webinar.jpg','This webinar aims to provide insights into recent advances in smart nano biosensors, rapid healthcare diagnostics, electrochemical sensing technologies and emerging nanomaterial-based biomedical applications.\n\nKeynote Speaker: Prof. Tata Narasinga Rao (Vice-Chancellor, SV University)\n\nResource Persons:\n• Prof. V.V.S.S. Srikanth (University of Hyderabad)\n• Prof. G. Madhavi (SV University)\n• Prof. A. Rajanikanth (University of Hyderabad)\n• Prof. Baiju Vijayan (Kannur University)\n• Prof. L.S. Sharma (Yogi Vemana University)\n• Dr. Y.V. Manohara Reddy (Delhi University)\n\nConveners: Prof. G. Madhavi & Prof. V.V.S.S. Srikanth\nRegistration Fee: No Registration Fee\nCertificate: e-Certificates will be provided to the registered participants.\nOfficial Email: anrfpairsvu@gmail.com\nContact: 91 94400 96500\nWhatsApp Group: https://chat.whatsapp.com/I5TsRTkwkw8KIBfJw31pZC','2026-08-03 16:57:35','Prof. Tata Narasinga Rao (Vice-Chancellor, SV University)','Prof. V.V.S.S. Srikanth — University of Hyderabad\nProf. G. Madhavi — SV University\nProf. A. Rajanikanth — University of Hyderabad\nProf. Baiju Vijayan — Kannur University\nProf. L.S. Sharma — Yogi Vemana University\nDr. Y.V. Manohara Reddy — Delhi University','Prof. G. Madhavi & Prof. V.V.S.S. Srikanth','anrfpairsvu@gmail.com','91 94400 96500','Approved'),(5,'WEB-SVU-2025-01','Research Training Program: YVU-UoH-ANRF-PAIR Initiative','ANRF-PAIR Team','Yogi Vemana University & University of Hyderabad','2025-03-30 09:00:00',NULL,NULL,'Successfully conducted a comprehensive 15-day research training program for 7 students from Yogi Vemana University (YVU). This program was held under the collaborative YVU-UoH-ANRF-PAIR initiative, focusing on advanced research methodologies and academic development.',1,'YVU-UoH-ANRF-PAIR Initiative','Yogi Vemana University / University of Hyderabad','ANRF-PAIR Team',NULL,'Successfully conducted a comprehensive 15-day research training program for 7 students from Yogi Vemana University (YVU). This program was held under the collaborative YVU-UoH-ANRF-PAIR initiative, focusing on advanced research methodologies and academic development.','2026-08-03 22:33:34',NULL,NULL,NULL,NULL,NULL,'Approved'),(6,'WEB-SVU-2026-02','Invited Lecture: Main Group Materials for Health, Energy, Environment','Invited Speaker','IIT Kanpur / ANRF-PAIR','2026-03-06 09:00:00',NULL,NULL,'Delivered an invited lecture on “Main Group Materials for Health, Energy, Environment” during the Symposium on “Advanced Materials” held at IIT Kanpur on 6th–7th March 2026. The lecture highlighted recent advancements and emerging applications of main group materials in healthcare, sustainable energy solutions, and environmental technologies.',1,'IIT Kanpur Symposium on Advanced Materials','IIT Kanpur','ANRF-PAIR Team',NULL,'Delivered an invited lecture on “Main Group Materials for Health, Energy, Environment” during the Symposium on “Advanced Materials” held at IIT Kanpur on 6th–7th March 2026. The lecture highlighted recent advancements and emerging applications of main group materials in healthcare, sustainable energy solutions, and environmental technologies.','2026-08-03 22:33:34',NULL,NULL,NULL,NULL,NULL,'Approved');
/*!40000 ALTER TABLE `svu_webinars` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `team`
--

DROP TABLE IF EXISTS `team`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `team` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `full_name` varchar(255) NOT NULL,
  `designation` varchar(255) NOT NULL,
  `department` varchar(255) DEFAULT NULL,
  `university` varchar(255) DEFAULT NULL,
  `profile_image` varchar(255) DEFAULT NULL,
  `biography` text DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `phone` varchar(255) DEFAULT NULL,
  `linkedin` varchar(500) DEFAULT NULL,
  `google_scholar` varchar(500) DEFAULT NULL,
  `orcid` varchar(100) DEFAULT NULL,
  `research_area` varchar(255) DEFAULT NULL,
  `display_order` int(11) NOT NULL DEFAULT 10,
  `status` enum('Active','Inactive') NOT NULL DEFAULT 'Active',
  `approval_status` enum('Pending','Approved','Rejected') NOT NULL DEFAULT 'Approved',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=30 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `team`
--

LOCK TABLES `team` WRITE;
/*!40000 ALTER TABLE `team` DISABLE KEYS */;
INSERT INTO `team` VALUES (1,'Dr. Bramanandam Manavathi','Project Director','Dept. of Biochemistry','University of Hyderabad',NULL,'Provides overall leadership, strategic planning, and coordination for the project. Based at the University of Hyderabad, leading international research collaborations.','manavathibsl@uohyd.ac.in','040-23132316',NULL,NULL,NULL,NULL,1,'Active','Approved','2026-07-12 19:32:36','2026-08-23 10:50:23'),(2,'Prof. Siba K Udgata','Co-Project Director','School of Computer and Information Sciences','University of Hyderabad',NULL,'Shares cross-disciplinary leadership, driving key technological and infrastructural architectures within the framework of the research initiatives.','sudgata@uohyd.ac.in',NULL,NULL,NULL,NULL,NULL,2,'Active','Approved','2026-07-12 19:32:36','2026-07-12 19:32:36');
/*!40000 ALTER TABLE `team` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `uoh_conferences`
--

DROP TABLE IF EXISTS `uoh_conferences`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `uoh_conferences` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `conf_date` date NOT NULL,
  `organisers` varchar(255) DEFAULT NULL,
  `institute` varchar(255) DEFAULT NULL,
  `investigator` varchar(255) DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `content` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `taskno` varchar(50) DEFAULT NULL,
  `approval_status` enum('Pending','Approved','Rejected') NOT NULL DEFAULT 'Approved',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=18 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `uoh_conferences`
--

LOCK TABLES `uoh_conferences` WRITE;
/*!40000 ALTER TABLE `uoh_conferences` DISABLE KEYS */;
INSERT INTO `uoh_conferences` VALUES (16,'National Conference on Actuator Controls & Quantum Photonics','2025-03-15','Department of Physics, UoH','University of Hyderabad','Dr. John Doe',NULL,NULL,'2026-09-02 08:44:56','1.2','Approved'),(17,'International Seminar on Advanced Nanomaterials','2025-06-20','School of Chemistry, UoH','UoH Campus','Dr. Ravi Kumar',NULL,NULL,'2026-09-02 08:44:56','2.4','Approved');
/*!40000 ALTER TABLE `uoh_conferences` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `uoh_gallery_events`
--

DROP TABLE IF EXISTS `uoh_gallery_events`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `uoh_gallery_events` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `event_name` varchar(300) NOT NULL,
  `coordinator_name` varchar(200) DEFAULT '',
  `event_date` date DEFAULT NULL,
  `photos_drive_link` varchar(1000) DEFAULT '',
  `category` varchar(100) DEFAULT 'General',
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `uoh_gallery_events`
--

LOCK TABLES `uoh_gallery_events` WRITE;
/*!40000 ALTER TABLE `uoh_gallery_events` DISABLE KEYS */;
INSERT INTO `uoh_gallery_events` VALUES (1,'Annual Research Symposium 2024','Dr. Meena Iyer','2024-11-15','https://drive.google.com/drive/folders/sample1','Symposium','Annual research showcase bringing together all project PIs.','2026-08-03 09:46:35'),(2,'Lab Inauguration Ceremony','Prof. K. Ramachandran','2024-09-02','https://drive.google.com/drive/folders/sample2','Ceremony','Inauguration of the new Biomedical Instrumentation Lab.','2026-08-03 09:46:35'),(3,'International Conference on Medical AI','Dr. Aris Thorne','2025-01-20','https://drive.google.com/drive/folders/sample3','Conference','Participation in ICMAI 2025 with paper presentations.','2026-08-03 09:46:35'),(4,'Student Training Workshop – Bioinformatics','Dr. Leila Hasan','2025-03-10','https://drive.google.com/drive/folders/sample4','Workshop','3-day hands-on bioinformatics workshop for graduate students.','2026-08-03 09:46:35'),(5,'Project Review Meeting – Q2 2025','Prof. Ishaan Gupta','2025-04-05','https://drive.google.com/drive/folders/sample5','Meeting','Quarterly review with ANRF–PAIR project committee.','2026-08-03 09:46:35'),(6,'Field Visit – AIIMS Delhi','Dr. Sanya Mehta','2025-02-22','https://drive.google.com/drive/folders/sample6','Field Visit','Team visit to AIIMS for collaborative clinical research.','2026-08-03 09:46:35');
/*!40000 ALTER TABLE `uoh_gallery_events` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `uoh_internships`
--

DROP TABLE IF EXISTS `uoh_internships`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `uoh_internships` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `task_no` varchar(50) DEFAULT NULL,
  `title` varchar(255) NOT NULL,
  `project_investigator` varchar(255) NOT NULL,
  `no_students_trained` int(11) NOT NULL DEFAULT 0,
  `students_names` text DEFAULT NULL,
  `no_days_trained` int(11) DEFAULT NULL,
  `content` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `approval_status` enum('Pending','Approved','Rejected') NOT NULL DEFAULT 'Approved',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `uoh_internships`
--

LOCK TABLES `uoh_internships` WRITE;
/*!40000 ALTER TABLE `uoh_internships` DISABLE KEYS */;
INSERT INTO `uoh_internships` VALUES (15,'2','UoH Bioinformatic Internship 2025','Ravi Kumar Gutti',25,'Student A',30,'Bioinformatics and leukemia research','2026-08-31 14:37:06','Approved');
/*!40000 ALTER TABLE `uoh_internships` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `uoh_patent`
--

DROP TABLE IF EXISTS `uoh_patent`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `uoh_patent` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `task_no` varchar(50) DEFAULT NULL,
  `patent_id` varchar(20) NOT NULL,
  `patent_title` varchar(500) NOT NULL,
  `inventor_name` varchar(255) NOT NULL,
  `co_inventors` varchar(500) DEFAULT NULL,
  `application_no` varchar(100) DEFAULT NULL,
  `patent_no` varchar(100) DEFAULT NULL,
  `country` varchar(100) DEFAULT NULL,
  `filing_date` date DEFAULT NULL,
  `publication_date` date DEFAULT NULL,
  `grant_date` date DEFAULT NULL,
  `status` enum('Filed','Published','Granted','Rejected','Pending') NOT NULL DEFAULT 'Filed',
  `technology_area` varchar(200) DEFAULT NULL,
  `abstract` text DEFAULT NULL,
  `patent_file` varchar(500) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `approval_status` enum('Pending','Approved','Rejected') NOT NULL DEFAULT 'Approved',
  PRIMARY KEY (`id`),
  UNIQUE KEY `patent_id` (`patent_id`),
  KEY `idx_inventor` (`inventor_name`),
  KEY `idx_status` (`status`),
  KEY `idx_country` (`country`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `uoh_patent`
--

LOCK TABLES `uoh_patent` WRITE;
/*!40000 ALTER TABLE `uoh_patent` DISABLE KEYS */;
/*!40000 ALTER TABLE `uoh_patent` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `uoh_patents`
--

DROP TABLE IF EXISTS `uoh_patents`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `uoh_patents` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `task_no` varchar(50) DEFAULT NULL,
  `patent_title` varchar(500) NOT NULL,
  `inventor_name` varchar(500) DEFAULT NULL,
  `patent_number` varchar(255) DEFAULT NULL,
  `application_number` varchar(255) DEFAULT NULL,
  `filing_date` date DEFAULT NULL,
  `grant_date` date DEFAULT NULL,
  `patent_status` varchar(100) DEFAULT 'Filed',
  `approval_status` enum('Approved','Pending','Rejected') DEFAULT 'Approved',
  `publish_status` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `uoh_patents`
--

LOCK TABLES `uoh_patents` WRITE;
/*!40000 ALTER TABLE `uoh_patents` DISABLE KEYS */;
INSERT INTO `uoh_patents` VALUES (14,'4.1','Method and Apparatus for Low-Latency Optical Switching','Dr. John Doe, Dr. Jane Smith','PAT-2025-8892','APP-2025-00129','2025-01-15',NULL,'Filed','Approved',1,'2026-09-02 08:44:56'),(15,'2.3','Novel Quantum Dot Synthesizing Protocol','Dr. Ravi Kumar','PAT-2024-4410','APP-2024-00981','2024-11-02',NULL,'Granted','Approved',1,'2026-09-02 08:44:56');
/*!40000 ALTER TABLE `uoh_patents` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `uoh_progress_report_capacity_events`
--

DROP TABLE IF EXISTS `uoh_progress_report_capacity_events`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `uoh_progress_report_capacity_events` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `progress_report_id` int(11) NOT NULL,
  `category` enum('Workshop_Conference','Training_Program') NOT NULL,
  `title` varchar(255) NOT NULL,
  `event_date` date DEFAULT NULL,
  `duration` varchar(100) DEFAULT NULL,
  `venue_mode` varchar(255) DEFAULT NULL,
  `organizing_institution` varchar(255) DEFAULT NULL,
  `participant_count` int(10) unsigned NOT NULL DEFAULT 0,
  `description` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_pr_events_id` (`progress_report_id`),
  KEY `idx_category` (`category`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `uoh_progress_report_capacity_events`
--

LOCK TABLES `uoh_progress_report_capacity_events` WRITE;
/*!40000 ALTER TABLE `uoh_progress_report_capacity_events` DISABLE KEYS */;
/*!40000 ALTER TABLE `uoh_progress_report_capacity_events` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `uoh_progress_report_publications`
--

DROP TABLE IF EXISTS `uoh_progress_report_publications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `uoh_progress_report_publications` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `progress_report_id` int(11) NOT NULL,
  `task_no` varchar(50) DEFAULT NULL,
  `publication_title` varchar(500) NOT NULL,
  `author_name` varchar(255) NOT NULL,
  `doi_number` varchar(255) DEFAULT NULL,
  `publication_date` date DEFAULT NULL,
  `publication_journal` varchar(300) NOT NULL,
  `impact_factor` decimal(6,3) DEFAULT NULL,
  `approval_status` enum('Pending','Approved','Rejected') NOT NULL DEFAULT 'Approved',
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_pr_id` (`progress_report_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `uoh_progress_report_publications`
--

LOCK TABLES `uoh_progress_report_publications` WRITE;
/*!40000 ALTER TABLE `uoh_progress_report_publications` DISABLE KEYS */;
/*!40000 ALTER TABLE `uoh_progress_report_publications` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `uoh_progress_reports`
--

DROP TABLE IF EXISTS `uoh_progress_reports`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `uoh_progress_reports` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `project_title` varchar(255) NOT NULL,
  `pi_name` varchar(255) NOT NULL,
  `co_pi_name` varchar(255) DEFAULT NULL,
  `task_no` varchar(50) NOT NULL,
  `work_package_no` varchar(100) DEFAULT NULL,
  `trl_level` tinyint(3) unsigned DEFAULT NULL,
  `trl_notes` text DEFAULT NULL,
  `approved_objects` text DEFAULT NULL,
  `methodology` text DEFAULT NULL,
  `summary_progress` text DEFAULT NULL,
  `interns_trained_count` int(10) unsigned NOT NULL DEFAULT 0,
  `created_at` datetime DEFAULT current_timestamp(),
  `approval_status` varchar(50) NOT NULL DEFAULT 'Draft',
  `include_publications` tinyint(1) NOT NULL DEFAULT 1,
  `include_capacity_building` tinyint(1) NOT NULL DEFAULT 1,
  `include_workshops` tinyint(1) NOT NULL DEFAULT 1,
  `include_training` tinyint(1) NOT NULL DEFAULT 1,
  `include_interns` tinyint(1) NOT NULL DEFAULT 1,
  `workshops_narrative` text DEFAULT NULL,
  `training_narrative` text DEFAULT NULL,
  `include_conferences` tinyint(1) NOT NULL DEFAULT 0,
  `include_webinars` tinyint(1) NOT NULL DEFAULT 0,
  `include_internships` tinyint(1) NOT NULL DEFAULT 0,
  `include_patents` tinyint(1) NOT NULL DEFAULT 0,
  `selected_publication_ids` text DEFAULT NULL,
  `selected_conference_ids` text DEFAULT NULL,
  `selected_webinar_ids` text DEFAULT NULL,
  `selected_internship_ids` text DEFAULT NULL,
  `selected_patent_ids` text DEFAULT NULL,
  `selected_workshop_ids` text DEFAULT NULL,
  `selected_training_ids` text DEFAULT NULL,
  `correction_comments` text DEFAULT NULL,
  `rejection_reason` text DEFAULT NULL,
  `reviewed_by` varchar(255) DEFAULT NULL,
  `reviewed_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=111 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `uoh_progress_reports`
--

LOCK TABLES `uoh_progress_reports` WRITE;
/*!40000 ALTER TABLE `uoh_progress_reports` DISABLE KEYS */;
INSERT INTO `uoh_progress_reports` VALUES (13,'Test Project','Dr. Gutti','','2','',NULL,NULL,'','','Persistence check',0,'2026-08-27 11:57:47','Approved',0,0,0,0,0,NULL,NULL,0,0,0,0,'[]','[]','[]','[]','[]','[]','[]',NULL,NULL,NULL,NULL),(19,'ANRF-PAIR Advanced Nanomaterials Research Project','Prof. M. V. Rajasekharan','Dr. K. V. Raman','2','WP-03 (Synthesis & Characterization)',NULL,NULL,'1. Synthesize high-purity nanostructures for catalytic evaluation.\r\n2. Characterize crystalline phases via XRD and SEM spectroscopy.\r\n3. Conduct inter-institutional capacity building workshops.','Sol-gel synthesis followed by X-ray diffraction (XRD), scanning electron microscopy (SEM), and spectroscopic validation across partner institutions.','Successfully completed Phase I synthesis with 98% purity. Edited for isolation test.',25,'2026-08-27 17:50:53','Approved',1,1,1,1,1,'Organized National Workshop on Advanced Nanomaterials Characterization.','Conducted hands-on training webinar series on SEM & XRD spectroscopic analysis.',0,0,0,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL),(20,'Modified Title Report A','Prof. M. V. Rajasekharan','Dr. K. V. Raman','2','WP-03 (Synthesis & Characterization)',NULL,NULL,'1. Synthesize high-purity nanostructures. 2. Evaluate catalytic efficiency. 3. Conduct inter-institutional capacity building.','Sol-gel synthesis followed by X-ray diffraction (XRD), scanning electron microscopy (SEM), and spectroscopic validation.','Successfully completed Phase I synthesis with 98% purity. Published findings and completed capacity building for scholars.',25,'2026-08-31 14:49:42','Approved',1,1,1,1,1,'','',0,0,0,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL),(21,'Automated Verification Project','Dr. Verification Lead','Dr. Co-Lead','Task 99.9','WP-VERIFY',NULL,NULL,'Test objective details','Test methodologyAdopted','Test progress summary achieved',15,'2026-09-02 14:13:31','Approved',1,1,1,1,1,NULL,NULL,1,1,1,1,'[19]','[]','[]','[15]','[]','[]','[]',NULL,NULL,NULL,NULL),(22,'Automated Verification Project','Dr. Verification Lead','Dr. Co-Lead','Task 99.9','WP-VERIFY',NULL,NULL,'Test objective details','Test methodologyAdopted','Test progress summary achieved',15,'2026-09-02 14:13:42','Approved',1,1,1,1,1,NULL,NULL,1,1,1,1,'[19]','[]','[]','[15]','[]','[]','[]',NULL,NULL,NULL,NULL),(23,'Advanced Integrated Photonics and Quantum Actuator Systems','Dr. John Doe','Dr. Ravi Kumar','4.5','WP-04 Quantum Sensors',NULL,NULL,'Design and implement high-efficiency photonic integrated circuits.','Electron beam lithography followed by optical characterization.','Successfully fabricated 8 waveguide samples with low insertion loss.',25,'2026-09-02 15:01:32','Approved',1,1,1,1,1,NULL,NULL,1,1,1,1,'[]','[17]','[12]','[15]','[15]','[17]','[12]',NULL,NULL,NULL,NULL),(24,'Spoke Admin Submission Test','Dr. Spoke Lead',NULL,'1.1',NULL,NULL,NULL,NULL,NULL,NULL,0,'2026-09-02 15:19:10','Submitted',1,1,1,1,1,NULL,NULL,0,0,0,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL),(25,'Spoke Admin Malicious Edit','Dr. Spoke Lead',NULL,'1.1',NULL,NULL,NULL,NULL,NULL,NULL,0,'2026-09-02 15:19:45','Submitted',1,1,1,1,1,NULL,NULL,0,0,0,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL),(26,'Spoke Admin Malicious Edit','Dr. Spoke Lead',NULL,'1.1',NULL,NULL,NULL,NULL,NULL,NULL,0,'2026-09-02 15:32:12','Submitted',1,1,1,1,1,NULL,NULL,0,0,0,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL),(27,'Advanced Integrated Photonics and Quantum Actuator Systems','Dr. John Doe','Dr. Ravi Kumar','4.5','WP-04 Quantum Sensors',NULL,NULL,'Design and implement high-efficiency photonic integrated circuits.','Electron beam lithography followed by optical characterization.','Successfully fabricated 8 waveguide samples with low insertion loss.',25,'2026-09-02 15:32:38','Approved',1,1,1,1,1,NULL,NULL,1,1,1,1,'[]','[17]','[12]','[15]','[15]','[17]','[12]',NULL,NULL,NULL,NULL),(28,'Spoke Admin Malicious Edit','Dr. Spoke Lead',NULL,'1.1',NULL,NULL,NULL,NULL,NULL,NULL,0,'2026-09-02 15:40:21','Submitted',1,1,1,1,1,NULL,NULL,0,0,0,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL),(29,'Advanced Integrated Photonics and Quantum Actuator Systems','Dr. John Doe','Dr. Ravi Kumar','4.5','WP-04 Quantum Sensors',NULL,NULL,'Design and implement high-efficiency photonic integrated circuits.','Electron beam lithography followed by optical characterization.','Successfully fabricated 8 waveguide samples with low insertion loss.',25,'2026-09-02 15:40:32','Approved',1,1,1,1,1,NULL,NULL,1,1,1,1,'[]','[17]','[12]','[15]','[15]','[17]','[12]',NULL,NULL,NULL,NULL),(30,'Spoke Admin Malicious Edit','Dr. Spoke Lead',NULL,'1.1',NULL,NULL,NULL,NULL,NULL,NULL,0,'2026-09-02 15:47:03','Submitted',1,1,1,1,1,NULL,NULL,0,0,0,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL),(31,'Advanced Integrated Photonics and Quantum Actuator Systems','Dr. John Doe','Dr. Ravi Kumar','4.5','WP-04 Quantum Sensors',NULL,NULL,'Design and implement high-efficiency photonic integrated circuits.','Electron beam lithography followed by optical characterization.','Successfully fabricated 8 waveguide samples with low insertion loss.',25,'2026-09-02 15:47:09','Approved',1,1,1,1,1,NULL,NULL,1,1,1,1,'[]','[17]','[12]','[15]','[15]','[17]','[12]',NULL,NULL,NULL,NULL),(32,'Spoke Admin Malicious Edit','Dr. Spoke Lead','','1.1','',NULL,NULL,'','','',0,'2026-09-02 15:53:05','Approved',0,1,1,1,1,NULL,NULL,0,0,0,0,'[]','[]','[]','[]','[]','[]','[]',NULL,NULL,NULL,NULL),(33,'Advanced Integrated Photonics and Quantum Actuator Systems','Dr. John Doe','Dr. Ravi Kumar','4.5','WP-04 Quantum Sensors',NULL,NULL,'Design and implement high-efficiency photonic integrated circuits.','Electron beam lithography followed by optical characterization.','Successfully fabricated 8 waveguide samples with low insertion loss.',25,'2026-09-02 15:53:11','Approved',1,1,1,1,1,NULL,NULL,1,1,1,1,'[]','[17]','[12]','[15]','[15]','[17]','[12]',NULL,NULL,NULL,NULL),(36,'Automated E2E Test Project - Edit 2','Dr. Smith','Dr. Jones','TASK-888','WP-1',NULL,NULL,NULL,NULL,NULL,0,'2026-09-08 16:20:30','Rejected',1,1,1,1,1,NULL,NULL,0,0,0,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL),(37,'Automated E2E Test Project - Edit 2','Dr. Smith','Dr. Jones','TASK-888','WP-1',NULL,NULL,NULL,NULL,NULL,0,'2026-09-08 16:20:50','Rejected',1,1,1,1,1,NULL,NULL,0,0,0,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL),(38,'E2E Flow Test Report - Update 2','Dr. Alan','Dr. Beth','TASK-999','WP-2',NULL,NULL,NULL,NULL,NULL,0,'2026-09-08 16:47:22','Rejected',1,1,1,1,1,NULL,NULL,0,0,0,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL),(40,'Attachment Test Project','Dr. Tester','virat','99','',NULL,NULL,'','','Summary test',2,'2026-11-03 08:50:14','Approved',0,1,1,1,1,NULL,NULL,0,0,0,0,'[]','[]','[]','[]','[]','[]','[]',NULL,NULL,NULL,NULL),(48,'Automated Workflow Test Project Title - Hub Admin Revised','Prof. R. Sharma','Dr. K. Verma','Task 1.1','WP-1',NULL,'TRL level 4 achieved with validated experimental prototype.','Administrative correction applied.','Updated revised methodology addressing Hub Admin comments.','Progress report has been authored and verified.',0,'2026-11-03 14:31:06','Corrections Required',0,1,1,1,1,NULL,NULL,0,0,0,0,'[]','[]','[]','[]','[]','[]','[]','Please update section 2',NULL,'superadmin@uoh.ac.in','2026-11-03 22:45:13'),(49,'anrf','sanjay','virat','99','008',NULL,NULL,'','','',0,'2026-11-03 14:37:27','Draft',1,0,0,0,0,NULL,NULL,0,0,0,0,'[18]','[]','[]','[]','[]','[]','[]',NULL,NULL,NULL,NULL),(50,'Project for Rejection Test','Dr. Candidate','','Task 2.0','',NULL,NULL,'','','',0,'2026-11-03 22:43:28','Rejected',0,1,1,1,1,NULL,NULL,0,0,0,0,'[]','[]','[]','[]','[]','[]','[]',NULL,'Objectives do not align with ANRF research package milestones.','superadmin@uoh.ac.in','2026-11-03 22:43:29'),(51,'Automated Workflow Test Project Title - Hub Admin Revised','Prof. R. Sharma','Dr. K. Verma','Task 1.1','WP-1',NULL,'TRL level 4 achieved with validated experimental prototype.','Administrative correction applied.','Updated revised methodology addressing Hub Admin comments.','Progress report has been authored and verified.',0,'2026-11-03 22:46:02','Approved',0,1,1,1,1,NULL,NULL,0,0,0,0,'[]','[]','[]','[]','[]','[]','[]','Please expand on the TRL methodology section and verify patent numbers.',NULL,'superadmin@uoh.ac.in','2026-11-03 22:46:04'),(52,'Project for Rejection Test','Dr. Candidate','','Task 2.0','',NULL,NULL,'','','',0,'2026-11-03 22:46:04','Rejected',0,1,1,1,1,NULL,NULL,0,0,0,0,'[]','[]','[]','[]','[]','[]','[]',NULL,'Objectives do not align with ANRF research package milestones.','superadmin@uoh.ac.in','2026-11-03 22:46:04'),(53,'Automated Workflow Test Project Title - Hub Admin Revised','Prof. R. Sharma','Dr. K. Verma','Task 1.1','WP-1',NULL,'TRL level 4 achieved with validated experimental prototype.','Administrative correction applied.','Updated revised methodology addressing Hub Admin comments.','Progress report has been authored and verified.',0,'2026-11-03 22:47:14','Approved',0,1,1,1,1,NULL,NULL,0,0,0,0,'[]','[]','[]','[]','[]','[]','[]','Please expand on the TRL methodology section and verify patent numbers.',NULL,'superadmin@uoh.ac.in','2026-11-03 22:47:16'),(54,'Project for Rejection Test','Dr. Candidate','','Task 2.0','',NULL,NULL,'','','',0,'2026-11-03 22:47:16','Rejected',0,1,1,1,1,NULL,NULL,0,0,0,0,'[]','[]','[]','[]','[]','[]','[]',NULL,'Objectives do not align with ANRF research package milestones.','superadmin@uoh.ac.in','2026-11-03 22:47:16'),(55,'Advanced Photonic Integrated Circuits for Quantum Sensors','Prof. S. R. Rao','Dr. Ananya Sen','Task 3.2','Work Package 2 (Optics)',NULL,'TRL 4 achieved with lab verification of optical insertion loss < 0.2 dB.','Development of low-noise photonic waveguide components.','Silicon photonics fabrication and laser optical characterization.','Phase 1 wafer fabrication completed. Test fixtures assembled.',0,'2026-11-03 22:48:00','Submitted',0,1,1,1,1,NULL,NULL,0,0,0,0,'[]','[]','[]','[]','[]','[]','[]',NULL,NULL,NULL,NULL),(56,'AI-Powered Adaptive Energy Management in Microgrids','Dr. V. K. Raman','Dr. B. Das','Task 1.4','Work Package 1 (Smart Grids)',NULL,'TRL 3 proof-of-concept demonstrated in numerical simulations.','Algorithm development for solar inverter frequency regulation.','Neural predictive control on FPGA real-time simulation hardware.','Simulation models benchmarked against real microgrid traces.',0,'2026-11-03 22:48:00','Corrections Required',0,1,1,1,1,NULL,NULL,0,0,0,0,'[]','[]','[]','[]','[]','[]','[]','Please include the comparative efficiency data table in Summary of Progress, add the registered conference presentation, and provide more detail on the FPGA hardware specification.',NULL,'superadmin@uoh.ac.in','2026-11-03 22:48:00'),(59,'Automated Workflow Test Project Title - Hub Admin Revised','Prof. R. Sharma','Dr. K. Verma','Task 1.1','WP-1',NULL,'TRL level 4 achieved with validated experimental prototype.','Administrative correction applied.','Updated revised methodology addressing Hub Admin comments.','Progress report has been authored and verified.',0,'2026-11-05 18:43:40','Approved',0,1,1,1,1,NULL,NULL,0,0,0,0,'[]','[]','[]','[]','[]','[]','[]','Please expand on the TRL methodology section and verify patent numbers.',NULL,'superadmin@uoh.ac.in','2026-11-05 18:43:43'),(60,'Project for Rejection Test','Dr. Candidate','','Task 2.0','',NULL,NULL,'','','',0,'2026-11-05 18:43:42','Rejected',0,1,1,1,1,NULL,NULL,0,0,0,0,'[]','[]','[]','[]','[]','[]','[]',NULL,'Objectives do not align with ANRF research package milestones.','superadmin@uoh.ac.in','2026-11-05 18:43:43'),(62,'Resumable Draft Persistence Test','Prof. Verifier','','Task 99','',NULL,NULL,'','','',0,'2026-11-05 19:29:46','Pending',0,1,1,1,1,NULL,NULL,0,0,0,0,'[]','[]','[]','[]','[]','[]','[]',NULL,NULL,NULL,NULL),(75,'Resumable Draft Persistence Test','Prof. Verifier','','Task 99','',NULL,NULL,'','','',0,'2026-11-06 15:54:40','Pending',0,1,1,1,1,NULL,NULL,0,0,0,0,'[]','[]','[]','[]','[]','[]','[]',NULL,NULL,NULL,NULL),(82,'Resumable Draft Persistence Test','Prof. Verifier','','Task 99','',NULL,NULL,'','','',0,'2026-11-06 16:02:23','Pending',0,1,1,1,1,NULL,NULL,0,0,0,0,'[]','[]','[]','[]','[]','[]','[]',NULL,NULL,NULL,NULL),(90,'[AUTOMATED TEST DRAFT - TEMPORARY]','',NULL,'',NULL,NULL,NULL,NULL,NULL,'Test Summary',0,'2026-11-06 17:47:09','Draft',1,1,1,1,1,NULL,NULL,0,0,0,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL),(100,'[TEST SUITE REPORT]','',NULL,'',NULL,NULL,NULL,NULL,NULL,'Summary',0,'2026-11-06 18:03:05','Pending',1,1,1,1,1,NULL,NULL,0,0,0,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL);
/*!40000 ALTER TABLE `uoh_progress_reports` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `uoh_publications`
--

DROP TABLE IF EXISTS `uoh_publications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `uoh_publications` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `task_no` varchar(50) DEFAULT NULL,
  `publication_title` varchar(500) NOT NULL,
  `author_name` varchar(255) NOT NULL,
  `doi_number` varchar(255) DEFAULT NULL,
  `publication_date` date DEFAULT NULL,
  `publication_journal` varchar(300) NOT NULL,
  `impact_factor` decimal(6,3) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `approval_status` enum('Pending','Approved','Rejected') NOT NULL DEFAULT 'Approved',
  `publication_type` enum('Single','Joint') NOT NULL DEFAULT 'Single',
  PRIMARY KEY (`id`),
  KEY `idx_author` (`author_name`),
  KEY `idx_journal` (`publication_journal`),
  KEY `idx_date` (`publication_date`)
) ENGINE=InnoDB AUTO_INCREMENT=37 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `uoh_publications`
--

LOCK TABLES `uoh_publications` WRITE;
/*!40000 ALTER TABLE `uoh_publications` DISABLE KEYS */;
INSERT INTO `uoh_publications` VALUES (5,'2','Identification of miR\'s regulating oncogenes and tumor suppressor genes in acute myeloid leukemia: A bioinformatic approach (2025)','Ravi Kumar Gutti','https://doi.org/10.1016/j.compbiomed.2025.110978','2025-08-20','Computers in Biology and Medicine',6.300,'2026-08-15 12:06:18','Approved','Single'),(6,'2','Association of long non-coding RNA in lipid metabolism: Implications in leukemia.','Ravi Kumar Gutti','10.1016/j.biocel.2025.106785','2025-04-15','International Journal of Biochemistry and Cell Biology',3.500,'2026-08-15 12:06:18','Approved','Single'),(7,'2','Platelet biology in cancer and leukemia: Mechanisms and therapeutic insights','Ravi Kumar Gutti','10.36922/GPD025120026','2025-07-21','Gene & Protein in Disease (2025)',14.600,'2026-08-15 12:06:18','Approved','Single'),(8,'44, 84','Redox Switchable Smart Anti-Cancer Polymer Coated Nano-Surface','Tushar Jana','https://doi.org/10.1016/j.eurpolymj.2026.114501','2026-02-11','European Polymer Journal',6.800,'2026-08-15 12:06:18','Approved','Single'),(9,'44, 84','Enzyme Tagged Poly (Acrylic Acid)-grafted-Nanoparticles: A Unique Strategy to Improve Stability and Activity of Enzyme','Tushar Jana','https://doi.org/10.1002/macp.202500457','2026-02-05','Macromolecular Chemistry and Physics',2.770,'2026-08-15 12:06:18','Approved','Single'),(10,'44, 84','Bio-inspired polyhydroxyurethane/polyoxometallate nanocomposite as hydrogen evolution reaction electrocatalyst','Tushar Jana','https://doi.org/10.1016/j.nxener.2026.100549','2026-03-10','Next Energy',6.400,'2026-08-15 12:06:18','Approved','Single'),(11,'44, 84','Non-toxic, Green Polyhydroxyurethanes Synthesized from Abundant Glucose Sources','Tushar Jana','https://doi.org/10.1002/marc.202500964','2026-03-22','Macromolecular Rapid Communications',4.100,'2026-08-15 12:06:18','Approved','Single'),(12,'61','Brønsted Acid Catalyzed Three-Component Synthesis of Functionalized Dihydro m-Terphenyl Derivatives','Vellaisamy Sridharan','https://doi.org/10.1016/j.tet.2026.135228','2026-03-02','Tetrahedron',2.300,'2026-08-15 12:06:18','Approved','Single'),(13,'4','A Meta-analysis to Identify Common Key Genes Across Ageing, Alzheimer’s and Parkinson’s Diseases','Dr Vaibhav Vindal','10.1177/09727531261420619','2026-03-06','Annals of Neurosciences',3.100,'2026-08-15 12:06:18','Approved','Single'),(14,'4','Estimating drivers of breast tissue transitions from normal to tumor state','Dr Vaibhav Vindal','https://doi.org/10.1016/j.humgen.2025.201506','2025-10-30','Human Gene',0.900,'2026-08-15 12:06:18','Approved','Single'),(15,'72,80','Influence of Yttrium (Y) Substitution in pH-Responsive 5-Fluorouracil Delivery of Y–ZnO Nanoformulation','DibakarDas','10.1021/acsomega.5c02271','2025-12-12','ACS OMEGA',5.200,'2026-08-15 12:06:18','Approved','Single'),(16,'66,70','Elucidating the structural basis of Fgd1-mediated resistance to Delamanid in Mycobacterium tuberculosis','Lalitha Guruprasad','https://doi.org/10.1016/j.jmgm.2026.109382','2026-03-27','Journal of Molecular Graphics and Modelling',3.150,'2026-08-15 12:06:18','Approved','Single'),(17,'66,70','De Novo Design and In Silico Validation of New Inhibitors Against PIKfyve as a Treatment for Cancer and Viral Diseases','Lalitha Guruprasad','https://doi.org/10.1002/slct.202505425','2026-03-27','ChemistrySelect',2.100,'2026-08-15 12:06:18','Approved','Single'),(18,'18','Cobalt (II)-MOF-Derived Electrocatalysts for Durable Water Oxidation: Ambient Synthesis versus Solvothermal synthesis','Samar K. Das','https://doi.org/10.1002/cctc.70795','2026-08-04','ChemCatChem',4.100,'2026-08-15 12:06:18','Approved','Single'),(19,'4, 5, 11, 30, 45, 63, 66, 72, 81','Decoding Rho GTPase signalling networks in directed cell migration','Manavathi B','https://doi.org/10.3389/fcell.2026.1818051',NULL,'Frontiers in Cell and Developmental Biology',5.300,'2026-08-15 12:06:18','Approved','Single');
/*!40000 ALTER TABLE `uoh_publications` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `uoh_research_infrastructure`
--

DROP TABLE IF EXISTS `uoh_research_infrastructure`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `uoh_research_infrastructure` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `equipment_name` varchar(255) NOT NULL,
  `department` varchar(255) DEFAULT NULL,
  `specifications` text DEFAULT NULL,
  `incharge_name` varchar(255) DEFAULT NULL,
  `status` varchar(50) DEFAULT 'Operational',
  `approval_status` enum('Approved','Pending','Rejected') DEFAULT 'Approved',
  `publish_status` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `uoh_research_infrastructure`
--

LOCK TABLES `uoh_research_infrastructure` WRITE;
/*!40000 ALTER TABLE `uoh_research_infrastructure` DISABLE KEYS */;
/*!40000 ALTER TABLE `uoh_research_infrastructure` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `uoh_webinars`
--

DROP TABLE IF EXISTS `uoh_webinars`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `uoh_webinars` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `taskno` varchar(50) NOT NULL DEFAULT '',
  `title` varchar(255) NOT NULL,
  `speaker_name` varchar(255) DEFAULT NULL,
  `affiliation` varchar(255) DEFAULT NULL,
  `webinar_date` datetime NOT NULL,
  `link` varchar(1000) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `organisers` varchar(255) NOT NULL,
  `institute` varchar(255) DEFAULT NULL,
  `investigator` varchar(255) DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `content` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `publish_status` tinyint(1) NOT NULL DEFAULT 1,
  `approval_status` enum('Pending','Approved','Rejected') NOT NULL DEFAULT 'Approved',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `uoh_webinars`
--

LOCK TABLES `uoh_webinars` WRITE;
/*!40000 ALTER TABLE `uoh_webinars` DISABLE KEYS */;
INSERT INTO `uoh_webinars` VALUES (11,'1.2','Webinar on High-Precision Optical Sensing','Prof. Sarah Jenkins','MIT Photonics Lab','2025-04-10 14:00:00',NULL,'Technical talk on optical sensors.','Physics Dept','University of Hyderabad',NULL,NULL,NULL,'2026-09-02 14:14:56',1,'Approved'),(12,'3.1','Workshop on Cleanroom Fabrication Techniques','Dr. Alok Verma','IISc Bangalore','2025-05-18 10:00:00',NULL,'Hands-on cleanroom workshop.','PAIR Hub','University of Hyderabad',NULL,NULL,NULL,'2026-09-02 14:14:56',1,'Approved');
/*!40000 ALTER TABLE `uoh_webinars` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `institute_prefix` varchar(50) NOT NULL,
  `role` varchar(50) DEFAULT 'admin',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `last_login` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`)
) ENGINE=InnoDB AUTO_INCREMENT=39 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'Idsathyan@cuk.ac.in','$2y$10$zcxXL5D86pjMKyHZfsNPieBrmmkb9.I7GUJMTgesYmLOsHLJuadX2','cuk','admin',1,NULL,'2026-07-01 22:24:47'),(2,'anupkesavan@kannuriuniv.ac.in','$2y$10$esI6He.P94coL6uMQP4yB.y/E/fqu13btAyXPlJ1jhY4F3SDD9UVy','kannur','admin',1,NULL,'2026-07-01 22:24:47'),(3,'radhakrishnanek@mgu.ac.in','$2y$10$Bri2VFHARYm4vMQY09Myk.c3UzLdrQbMskV1sSGS6D4fvh3nKGnkm','mgu','admin',1,NULL,'2026-07-01 22:24:47'),(4,'vijjulatha@osmania.ac.in','$2y$10$A.mawYknS0wZG/sL3doft.Cg0Z8FMaQFzS/NttHunzZunDbj2ME86','ou','admin',1,NULL,'2026-07-01 22:24:47'),(5,'balaji.meriga@gmail.com','$2y$10$GYPTgmcj0remO5xPitFR5euEjtAyo1L94sLsWmV5E3NCFQ42gC.Z6','svu','admin',1,NULL,'2026-07-01 22:24:47'),(6,'admin@uoh.ac.in','$2y$10$luzm10fhDseL2FFrzlQa4e7Iqek.CRo6rDfyN4QVODfYAFSThnsAW','uoh','admin',1,NULL,'2026-07-01 22:24:47'),(7,'sarma7@yogivemanauniversity.ac.in','$2y$10$T0.UyX2pfF5o5XLA3.70jOdTgt4bsFCMuQZV2eNHu9m1wYA/TR56G','yvu','admin',1,NULL,'2026-07-01 22:24:47'),(8,'superadmin@uoh.ac.in','$2y$10$HIW1K8vEcdeD9/.O9LEApOGf.GdKtqy/TZrXF.eMH9zGPqKwlHsBC','uoh','super_admin',1,'2026-12-04 16:58:59','2026-07-01 22:24:47'),(10,'superadmin','$2y$10$BgAj3PD3hnQgKdGEzdOMBOklAfdl6FCSZvUqUNZN6qBmbQhx4gOlm','uoh','super_admin',1,NULL,'2026-08-06 20:11:36'),(37,'qa_hub@uoh.ac.in','$2y$10$YZxvawid9wubFX9e8LnX.edgnMjWhrLr2xyjof33Ae4sQKKJU1eTy','uoh','super_admin',1,'2026-12-04 13:58:24','2026-12-04 09:36:39'),(38,'qa_spoke@cuk.ac.in','$2y$10$YZxvawid9wubFX9e8LnX.edgnMjWhrLr2xyjof33Ae4sQKKJU1eTy','cuk','admin',1,'2026-12-04 13:29:53','2026-12-04 09:36:39');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `website_visitors`
--

DROP TABLE IF EXISTS `website_visitors`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `website_visitors` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `ip_address` varchar(45) NOT NULL,
  `first_visit_at` datetime NOT NULL,
  `last_visit_at` datetime NOT NULL,
  `visit_count` int(11) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `ip_address` (`ip_address`),
  KEY `idx_ip` (`ip_address`)
) ENGINE=InnoDB AUTO_INCREMENT=18 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `website_visitors`
--

LOCK TABLES `website_visitors` WRITE;
/*!40000 ALTER TABLE `website_visitors` DISABLE KEYS */;
INSERT INTO `website_visitors` VALUES (1,'127.0.0.1','2026-08-20 20:29:41','2026-12-04 17:01:44',869);
/*!40000 ALTER TABLE `website_visitors` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `yvu_conferences`
--

DROP TABLE IF EXISTS `yvu_conferences`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `yvu_conferences` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `conf_date` date NOT NULL,
  `end_date` date DEFAULT NULL,
  `organisers` varchar(255) DEFAULT NULL,
  `institute` varchar(255) DEFAULT NULL,
  `location` varchar(255) DEFAULT NULL,
  `investigator` varchar(255) DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `qr_code_image` varchar(255) DEFAULT NULL,
  `content` text DEFAULT NULL,
  `publish_status` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `taskno` varchar(50) DEFAULT NULL,
  `resource_person` text DEFAULT NULL,
  `chief_patron` text DEFAULT NULL,
  `patrons` text DEFAULT NULL,
  `convener` text DEFAULT NULL,
  `organising_committee` text DEFAULT NULL,
  `registration_guidelines` text DEFAULT NULL,
  `training_schedule` text DEFAULT NULL,
  `approval_status` enum('Pending','Approved','Rejected') NOT NULL DEFAULT 'Approved',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=24 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `yvu_conferences`
--

LOCK TABLES `yvu_conferences` WRITE;
/*!40000 ALTER TABLE `yvu_conferences` DISABLE KEYS */;
/*!40000 ALTER TABLE `yvu_conferences` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `yvu_gallery_events`
--

DROP TABLE IF EXISTS `yvu_gallery_events`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `yvu_gallery_events` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `event_name` varchar(300) NOT NULL,
  `coordinator_name` varchar(200) DEFAULT '',
  `event_date` date DEFAULT NULL,
  `photos_drive_link` varchar(1000) DEFAULT '',
  `category` varchar(100) DEFAULT 'General',
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `yvu_gallery_events`
--

LOCK TABLES `yvu_gallery_events` WRITE;
/*!40000 ALTER TABLE `yvu_gallery_events` DISABLE KEYS */;
/*!40000 ALTER TABLE `yvu_gallery_events` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `yvu_internships`
--

DROP TABLE IF EXISTS `yvu_internships`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `yvu_internships` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `task_no` varchar(50) DEFAULT NULL,
  `title` varchar(255) NOT NULL,
  `project_investigator` varchar(255) NOT NULL,
  `no_students_trained` int(11) NOT NULL DEFAULT 0,
  `students_names` text DEFAULT NULL,
  `no_days_trained` int(11) DEFAULT NULL,
  `content` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `approval_status` enum('Pending','Approved','Rejected') NOT NULL DEFAULT 'Approved',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `yvu_internships`
--

LOCK TABLES `yvu_internships` WRITE;
/*!40000 ALTER TABLE `yvu_internships` DISABLE KEYS */;
/*!40000 ALTER TABLE `yvu_internships` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `yvu_patent`
--

DROP TABLE IF EXISTS `yvu_patent`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `yvu_patent` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `task_no` varchar(50) DEFAULT NULL,
  `patent_id` varchar(20) NOT NULL,
  `patent_title` varchar(500) NOT NULL,
  `inventor_name` varchar(255) NOT NULL,
  `co_inventors` varchar(500) DEFAULT NULL,
  `application_no` varchar(100) DEFAULT NULL,
  `patent_no` varchar(100) DEFAULT NULL,
  `country` varchar(100) DEFAULT NULL,
  `filing_date` date DEFAULT NULL,
  `publication_date` date DEFAULT NULL,
  `grant_date` date DEFAULT NULL,
  `status` enum('Filed','Published','Granted','Rejected','Pending') NOT NULL DEFAULT 'Filed',
  `technology_area` varchar(200) DEFAULT NULL,
  `abstract` text DEFAULT NULL,
  `patent_file` varchar(500) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `approval_status` enum('Pending','Approved','Rejected') NOT NULL DEFAULT 'Approved',
  PRIMARY KEY (`id`),
  UNIQUE KEY `patent_id` (`patent_id`),
  KEY `idx_inventor` (`inventor_name`),
  KEY `idx_status` (`status`),
  KEY `idx_country` (`country`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `yvu_patent`
--

LOCK TABLES `yvu_patent` WRITE;
/*!40000 ALTER TABLE `yvu_patent` DISABLE KEYS */;
/*!40000 ALTER TABLE `yvu_patent` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `yvu_patents`
--

DROP TABLE IF EXISTS `yvu_patents`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `yvu_patents` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `task_no` varchar(50) DEFAULT NULL,
  `patent_title` varchar(500) NOT NULL,
  `inventor_name` varchar(500) DEFAULT NULL,
  `patent_number` varchar(255) DEFAULT NULL,
  `application_number` varchar(255) DEFAULT NULL,
  `filing_date` date DEFAULT NULL,
  `grant_date` date DEFAULT NULL,
  `patent_status` varchar(100) DEFAULT 'Filed',
  `approval_status` enum('Approved','Pending','Rejected') DEFAULT 'Approved',
  `publish_status` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `yvu_patents`
--

LOCK TABLES `yvu_patents` WRITE;
/*!40000 ALTER TABLE `yvu_patents` DISABLE KEYS */;
/*!40000 ALTER TABLE `yvu_patents` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `yvu_progress_report_capacity_events`
--

DROP TABLE IF EXISTS `yvu_progress_report_capacity_events`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `yvu_progress_report_capacity_events` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `progress_report_id` int(11) NOT NULL,
  `category` enum('Workshop_Conference','Training_Program') NOT NULL,
  `title` varchar(255) NOT NULL,
  `event_date` date DEFAULT NULL,
  `duration` varchar(100) DEFAULT NULL,
  `venue_mode` varchar(255) DEFAULT NULL,
  `organizing_institution` varchar(255) DEFAULT NULL,
  `participant_count` int(10) unsigned NOT NULL DEFAULT 0,
  `description` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_pr_events_id` (`progress_report_id`),
  KEY `idx_category` (`category`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `yvu_progress_report_capacity_events`
--

LOCK TABLES `yvu_progress_report_capacity_events` WRITE;
/*!40000 ALTER TABLE `yvu_progress_report_capacity_events` DISABLE KEYS */;
/*!40000 ALTER TABLE `yvu_progress_report_capacity_events` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `yvu_progress_report_publications`
--

DROP TABLE IF EXISTS `yvu_progress_report_publications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `yvu_progress_report_publications` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `progress_report_id` int(11) NOT NULL,
  `task_no` varchar(50) DEFAULT NULL,
  `publication_title` varchar(500) NOT NULL,
  `author_name` varchar(255) NOT NULL,
  `doi_number` varchar(255) DEFAULT NULL,
  `publication_date` date DEFAULT NULL,
  `publication_journal` varchar(300) NOT NULL,
  `impact_factor` decimal(6,3) DEFAULT NULL,
  `approval_status` enum('Pending','Approved','Rejected') NOT NULL DEFAULT 'Approved',
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_pr_id` (`progress_report_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `yvu_progress_report_publications`
--

LOCK TABLES `yvu_progress_report_publications` WRITE;
/*!40000 ALTER TABLE `yvu_progress_report_publications` DISABLE KEYS */;
/*!40000 ALTER TABLE `yvu_progress_report_publications` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `yvu_progress_reports`
--

DROP TABLE IF EXISTS `yvu_progress_reports`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `yvu_progress_reports` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `project_title` varchar(255) NOT NULL,
  `pi_name` varchar(255) NOT NULL,
  `co_pi_name` varchar(255) DEFAULT NULL,
  `task_no` varchar(50) NOT NULL,
  `work_package_no` varchar(100) DEFAULT NULL,
  `trl_level` tinyint(3) unsigned DEFAULT NULL,
  `trl_notes` text DEFAULT NULL,
  `approved_objects` text DEFAULT NULL,
  `methodology` text DEFAULT NULL,
  `summary_progress` text DEFAULT NULL,
  `interns_trained_count` int(10) unsigned NOT NULL DEFAULT 0,
  `created_at` datetime DEFAULT current_timestamp(),
  `approval_status` varchar(50) NOT NULL DEFAULT 'Draft',
  `include_publications` tinyint(1) NOT NULL DEFAULT 1,
  `include_capacity_building` tinyint(1) NOT NULL DEFAULT 1,
  `include_workshops` tinyint(1) NOT NULL DEFAULT 1,
  `include_training` tinyint(1) NOT NULL DEFAULT 1,
  `include_interns` tinyint(1) NOT NULL DEFAULT 1,
  `workshops_narrative` text DEFAULT NULL,
  `training_narrative` text DEFAULT NULL,
  `include_conferences` tinyint(1) NOT NULL DEFAULT 0,
  `include_webinars` tinyint(1) NOT NULL DEFAULT 0,
  `include_internships` tinyint(1) NOT NULL DEFAULT 0,
  `include_patents` tinyint(1) NOT NULL DEFAULT 0,
  `selected_publication_ids` text DEFAULT NULL,
  `selected_conference_ids` text DEFAULT NULL,
  `selected_webinar_ids` text DEFAULT NULL,
  `selected_internship_ids` text DEFAULT NULL,
  `selected_patent_ids` text DEFAULT NULL,
  `selected_workshop_ids` text DEFAULT NULL,
  `selected_training_ids` text DEFAULT NULL,
  `correction_comments` text DEFAULT NULL,
  `rejection_reason` text DEFAULT NULL,
  `reviewed_by` varchar(255) DEFAULT NULL,
  `reviewed_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `yvu_progress_reports`
--

LOCK TABLES `yvu_progress_reports` WRITE;
/*!40000 ALTER TABLE `yvu_progress_reports` DISABLE KEYS */;
/*!40000 ALTER TABLE `yvu_progress_reports` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `yvu_publications`
--

DROP TABLE IF EXISTS `yvu_publications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `yvu_publications` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `task_no` varchar(50) DEFAULT NULL,
  `publication_title` varchar(500) NOT NULL,
  `author_name` varchar(255) NOT NULL,
  `doi_number` varchar(255) DEFAULT NULL,
  `publication_date` date DEFAULT NULL,
  `publication_journal` varchar(300) NOT NULL,
  `impact_factor` decimal(6,3) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `approval_status` enum('Pending','Approved','Rejected') NOT NULL DEFAULT 'Approved',
  `publication_type` enum('Single','Joint') NOT NULL DEFAULT 'Single',
  PRIMARY KEY (`id`),
  KEY `idx_author` (`author_name`),
  KEY `idx_journal` (`publication_journal`),
  KEY `idx_date` (`publication_date`)
) ENGINE=InnoDB AUTO_INCREMENT=22 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `yvu_publications`
--

LOCK TABLES `yvu_publications` WRITE;
/*!40000 ALTER TABLE `yvu_publications` DISABLE KEYS */;
INSERT INTO `yvu_publications` VALUES (5,'15, 52, 68','Engineered nanoparticle systems targeting tumor angiogenesis: bridging molecular mechanisms and therapeutic innovations','Dr. Dakshayani, Veeranjaneya Reddy Lebaka,Madhava C. Reddy','https://doi.org/10.1039/D5BM01787D','2026-02-24','Biomaterials Science',6.100,'2026-08-15 12:06:18','Approved','Single'),(6,'17','Catalyst- and solvent-free solid-solid melt synthesis of multi-colour emissive 2-functionalized quinoxaline-based fluorophores','Chinna Gangi Reddy Nallagondu','https://doi.org/10.1039/D6RA01059H','2026-04-24','Royal Society of Chemistry Advances',4.600,'2026-08-15 12:06:18','Approved','Single'),(7,'72','Quinoxaline–triazole hybrids: Exploring the impact of substituent architecture on cytotoxic potency and receptor interaction (2026)','P. Vasu Govardhana Reddy','Not Found',NULL,'Chemistry & Biodiversity',2.900,'2026-08-15 12:06:18','Approved','Single');
/*!40000 ALTER TABLE `yvu_publications` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `yvu_research_infrastructure`
--

DROP TABLE IF EXISTS `yvu_research_infrastructure`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `yvu_research_infrastructure` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `equipment_name` varchar(255) NOT NULL,
  `department` varchar(255) DEFAULT NULL,
  `specifications` text DEFAULT NULL,
  `incharge_name` varchar(255) DEFAULT NULL,
  `status` varchar(50) DEFAULT 'Operational',
  `approval_status` enum('Approved','Pending','Rejected') DEFAULT 'Approved',
  `publish_status` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `yvu_research_infrastructure`
--

LOCK TABLES `yvu_research_infrastructure` WRITE;
/*!40000 ALTER TABLE `yvu_research_infrastructure` DISABLE KEYS */;
/*!40000 ALTER TABLE `yvu_research_infrastructure` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `yvu_webinars`
--

DROP TABLE IF EXISTS `yvu_webinars`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `yvu_webinars` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `taskno` varchar(50) NOT NULL DEFAULT '',
  `title` varchar(255) NOT NULL,
  `webinar_date` datetime NOT NULL,
  `organisers` varchar(255) NOT NULL,
  `institute` varchar(255) DEFAULT NULL,
  `investigator` varchar(255) DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `content` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `approval_status` enum('Pending','Approved','Rejected') NOT NULL DEFAULT 'Approved',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `yvu_webinars`
--

LOCK TABLES `yvu_webinars` WRITE;
/*!40000 ALTER TABLE `yvu_webinars` DISABLE KEYS */;
/*!40000 ALTER TABLE `yvu_webinars` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping routines for database 'anrf'
--
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-04 17:11:27
