-- MariaDB dump 10.19  Distrib 10.4.32-MariaDB, for Win64 (AMD64)
--
-- Host: localhost    Database: ifad-local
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
-- Table structure for table `tbl_qms_document_rev`
--

DROP TABLE IF EXISTS `tbl_qms_document_rev`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tbl_qms_document_rev` (
  `recid` int(11) NOT NULL AUTO_INCREMENT,
  `document_id` int(11) NOT NULL,
  `revision_no` int(11) NOT NULL DEFAULT 0,
  `effectivity_date` date DEFAULT NULL,
  `request_status` varchar(20) NOT NULL DEFAULT 'New',
  `entry_type` varchar(30) NOT NULL DEFAULT 'Manual Entry',
  `revision_status` varchar(20) NOT NULL DEFAULT 'Approved',
  `reason` text DEFAULT NULL,
  `details` text DEFAULT NULL,
  `page_count` int(11) NOT NULL DEFAULT 0,
  `remarks` varchar(250) NOT NULL DEFAULT '',
  `prepared_by` varchar(150) NOT NULL DEFAULT '',
  `prepared_division` varchar(150) NOT NULL DEFAULT '',
  `prepared_designation` varchar(150) NOT NULL DEFAULT '',
  `prepared_at` datetime DEFAULT NULL,
  `approved_by` varchar(150) NOT NULL DEFAULT '',
  `approved_division` varchar(150) NOT NULL DEFAULT '',
  `approved_designation` varchar(150) NOT NULL DEFAULT '',
  `approved_at` datetime DEFAULT NULL,
  `is_current` int(11) NOT NULL DEFAULT 0,
  `added_by` varchar(50) NOT NULL DEFAULT '',
  `added_at` datetime DEFAULT NULL,
  PRIMARY KEY (`recid`),
  KEY `idx_qms_rev_document` (`document_id`,`is_current`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `tbl_qms_document_rev`
--

LOCK TABLES `tbl_qms_document_rev` WRITE;
/*!40000 ALTER TABLE `tbl_qms_document_rev` DISABLE KEYS */;
/*!40000 ALTER TABLE `tbl_qms_document_rev` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-01 11:36:29
