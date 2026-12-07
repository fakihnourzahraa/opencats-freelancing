/*M!999999\- enable the sandbox mode */ 
-- MariaDB dump 10.19  Distrib 10.11.14-MariaDB, for debian-linux-gnu (x86_64)
--
-- Host: localhost    Database: opencats
-- ------------------------------------------------------
-- Server version	10.11.14-MariaDB-0ubuntu0.24.04.1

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
-- Table structure for table `evaluation_template`
--

DROP TABLE IF EXISTS `evaluation_template`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `evaluation_template` (
  `template_id` int(11) NOT NULL AUTO_INCREMENT,
  `site_id` int(11) DEFAULT NULL,
  `job_order_id` int(11) DEFAULT NULL,
  PRIMARY KEY (`template_id`)
) ENGINE=InnoDB AUTO_INCREMENT=18 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `evaluation_stage`
--

DROP TABLE IF EXISTS `evaluation_stage`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `evaluation_stage` (
  `stage_id` int(11) NOT NULL AUTO_INCREMENT,
  `template_id` int(11) NOT NULL,
  `site_id` int(11) DEFAULT NULL,
  `stage_name` varchar(255) NOT NULL,
  `position` int(11) NOT NULL DEFAULT 0,
  `weight` decimal(6,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`stage_id`)
) ENGINE=InnoDB AUTO_INCREMENT=78 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `evaluation_stage_evaluator`
--

DROP TABLE IF EXISTS `evaluation_stage_evaluator`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `evaluation_stage_evaluator` (
  `evaluator_id` int(11) NOT NULL AUTO_INCREMENT,
  `instance_stage_id` int(11) NOT NULL,
  `site_id` int(11) DEFAULT NULL,
  `evaluator_name` varchar(255) NOT NULL,
  PRIMARY KEY (`evaluator_id`),
  KEY `idx_stage` (`instance_stage_id`),
  KEY `idx_name` (`site_id`,`evaluator_name`(191))
) ENGINE=MyISAM AUTO_INCREMENT=40 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `evaluation_criteria`
--

DROP TABLE IF EXISTS `evaluation_criteria`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `evaluation_criteria` (
  `criteria_id` int(11) NOT NULL AUTO_INCREMENT,
  `stage_id` int(11) NOT NULL,
  `site_id` int(11) DEFAULT NULL,
  `criteria_name` varchar(255) NOT NULL,
  `data_type` enum('text','date','number','score') NOT NULL DEFAULT 'text',
  `is_gradeable` tinyint(1) NOT NULL DEFAULT 0,
  `position` int(11) NOT NULL DEFAULT 0,
  `weight` decimal(6,2) NOT NULL DEFAULT 0.00,
  `max_range` decimal(8,2) NOT NULL DEFAULT 5.00,
  `score_max` decimal(6,2) DEFAULT NULL,
  PRIMARY KEY (`criteria_id`)
) ENGINE=InnoDB AUTO_INCREMENT=197 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `evaluation_criteria_value`
--

DROP TABLE IF EXISTS `evaluation_criteria_value`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `evaluation_criteria_value` (
  `value_id` int(11) NOT NULL AUTO_INCREMENT,
  `evaluator_id` int(11) NOT NULL,
  `instance_criteria_id` int(11) NOT NULL,
  `site_id` int(11) DEFAULT NULL,
  `value` text DEFAULT NULL,
  `grade` decimal(8,2) DEFAULT NULL,
  PRIMARY KEY (`value_id`),
  UNIQUE KEY `idx_upsert` (`evaluator_id`,`instance_criteria_id`),
  KEY `idx_criteria` (`instance_criteria_id`)
) ENGINE=MyISAM AUTO_INCREMENT=121 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `evaluation_instance`
--

DROP TABLE IF EXISTS `evaluation_instance`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `evaluation_instance` (
  `instance_id` int(11) NOT NULL AUTO_INCREMENT,
  `site_id` int(11) DEFAULT NULL,
  `candidate_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL DEFAULT '',
  `date_created` datetime DEFAULT NULL,
  `date_modified` datetime DEFAULT NULL,
  `last_seed_job_order_id` int(11) DEFAULT NULL,
  `is_locked` tinyint(1) NOT NULL DEFAULT 0,
  `locked_by` int(11) DEFAULT NULL,
  `locked_date` datetime DEFAULT NULL,
  `final_opinion` text DEFAULT NULL,
  PRIMARY KEY (`instance_id`),
  KEY `idx_candidate` (`site_id`,`candidate_id`)
) ENGINE=MyISAM AUTO_INCREMENT=53 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `evaluation_instance_stage`
--

DROP TABLE IF EXISTS `evaluation_instance_stage`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `evaluation_instance_stage` (
  `instance_stage_id` int(11) NOT NULL AUTO_INCREMENT,
  `instance_id` int(11) NOT NULL,
  `site_id` int(11) DEFAULT NULL,
  `stage_name` varchar(255) NOT NULL,
  `position` int(11) NOT NULL DEFAULT 0,
  `weight` decimal(6,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`instance_stage_id`),
  KEY `idx_instance` (`instance_id`,`position`)
) ENGINE=MyISAM AUTO_INCREMENT=134 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `evaluation_instance_criteria`
--

DROP TABLE IF EXISTS `evaluation_instance_criteria`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `evaluation_instance_criteria` (
  `instance_criteria_id` int(11) NOT NULL AUTO_INCREMENT,
  `instance_stage_id` int(11) NOT NULL,
  `site_id` int(11) DEFAULT NULL,
  `criteria_name` varchar(255) NOT NULL,
  `data_type` enum('text','date','number','score') NOT NULL DEFAULT 'text',
  `is_gradeable` tinyint(1) NOT NULL DEFAULT 0,
  `position` int(11) NOT NULL DEFAULT 0,
  `weight` decimal(6,2) NOT NULL DEFAULT 0.00,
  `max_range` decimal(8,2) NOT NULL DEFAULT 5.00,
  PRIMARY KEY (`instance_criteria_id`),
  KEY `idx_stage` (`instance_stage_id`,`position`)
) ENGINE=MyISAM AUTO_INCREMENT=377 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `extra_field_history`
--

DROP TABLE IF EXISTS `extra_field_history`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `extra_field_history` (
  `extra_field_history_id` int(11) NOT NULL AUTO_INCREMENT,
  `data_item_type` int(11) DEFAULT NULL,
  `data_item_id` int(11) DEFAULT NULL,
  `the_field` varchar(64) DEFAULT NULL,
  `previous_value` text DEFAULT NULL,
  `new_value` text DEFAULT NULL,
  `description` varchar(192) DEFAULT NULL,
  `set_date` datetime DEFAULT NULL,
  `entered_by` int(11) DEFAULT NULL,
  `site_id` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`extra_field_history_id`),
  KEY `idx_data_item` (`data_item_id`,`data_item_type`),
  KEY `idx_the_field` (`the_field`)
) ENGINE=InnoDB AUTO_INCREMENT=37 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-07  7:44:00
