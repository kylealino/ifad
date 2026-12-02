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
-- Table structure for table `tbl_vrp_vehicle`
--

DROP TABLE IF EXISTS `tbl_vrp_vehicle`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tbl_vrp_vehicle` (
  `recid` int(11) NOT NULL AUTO_INCREMENT,
  `plate_no` varchar(20) NOT NULL DEFAULT '',
  `vehicle_name` varchar(100) NOT NULL DEFAULT '',
  `vehicle_type` varchar(50) NOT NULL DEFAULT '',
  `seats` int(11) NOT NULL DEFAULT 0,
  `fuel_type` varchar(20) NOT NULL DEFAULT '',
  `odometer` int(11) NOT NULL DEFAULT 0,
  `status` varchar(20) NOT NULL DEFAULT 'available',
  `remarks` varchar(250) NOT NULL DEFAULT '',
  `added_by` varchar(50) NOT NULL DEFAULT '',
  `added_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`recid`)
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `tbl_vrp_vehicle`
--

LOCK TABLES `tbl_vrp_vehicle` WRITE;
/*!40000 ALTER TABLE `tbl_vrp_vehicle` DISABLE KEYS */;
INSERT INTO `tbl_vrp_vehicle` VALUES (1,'SJA 4521','Toyota Fortuner 2.4 G 4x2 (2021)','SUV',7,'Diesel',68420,'available','','SYSTEM','2026-11-26 15:45:18'),(2,'SJB 7783','Mitsubishi Montero Sport GLX (2020)','SUV',7,'Diesel',91305,'available','','SYSTEM','2026-11-26 15:45:18'),(3,'SKC 2190','Nissan Terra VE 4x2 (2022)','SUV',7,'Diesel',42880,'available','','SYSTEM','2026-11-26 15:45:18'),(4,'SKD 6604','Isuzu mu-X LS-A (2023)','SUV',7,'Diesel',18960,'available','Assigned to the Director\'s office when not booked','SYSTEM','2026-11-26 15:45:18'),(5,'SJE 3317','Toyota Hiace Commuter Deluxe (2021)','Van',15,'Diesel',84150,'available','','SYSTEM','2026-11-26 15:45:18'),(6,'SJF 8842','Toyota Hiace GL Grandia (2022)','Van',12,'Diesel',56000,'available','','SYSTEM','2026-11-26 15:45:18'),(7,'SKG 1268','Nissan NV350 Urvan Premium (2020)','Van',15,'Diesel',112430,'maintenance','Clutch replacement at the motorpool','SYSTEM','2026-11-26 15:45:18'),(8,'SKH 5039','Foton View Traveller (2019)','Van',15,'Diesel',128770,'available','For field data gathering','SYSTEM','2026-11-26 15:45:18'),(9,'SLK 9012','Hyundai Staria (2023)','Van',11,'Diesel',9840,'available','','SYSTEM','2026-11-26 15:45:18'),(10,'SLJ 4475','Toyota Hilux 2.4 G 4x4 (2021)','Pickup',5,'Diesel',73260,'available','For hauling survey equipment','SYSTEM','2026-11-26 15:45:18');
/*!40000 ALTER TABLE `tbl_vrp_vehicle` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `tbl_vrp_request`
--

DROP TABLE IF EXISTS `tbl_vrp_request`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tbl_vrp_request` (
  `recid` int(11) NOT NULL AUTO_INCREMENT,
  `request_no` varchar(30) NOT NULL DEFAULT '',
  `request_type` varchar(10) NOT NULL DEFAULT 'vehicle',
  `requested_by` varchar(50) NOT NULL DEFAULT '',
  `requester_name` varchar(150) NOT NULL DEFAULT '',
  `division` varchar(100) NOT NULL DEFAULT '',
  `section` varchar(100) NOT NULL DEFAULT '',
  `contact_no` varchar(50) NOT NULL DEFAULT '',
  `purpose` text DEFAULT NULL,
  `destination` varchar(250) NOT NULL DEFAULT '',
  `trip_from` datetime DEFAULT NULL,
  `trip_to` datetime DEFAULT NULL,
  `passenger_count` int(11) NOT NULL DEFAULT 0,
  `passengers` text DEFAULT NULL,
  `vehicle_type_pref` varchar(50) NOT NULL DEFAULT '',
  `job_category` varchar(50) NOT NULL DEFAULT '',
  `location` varchar(250) NOT NULL DEFAULT '',
  `asset_id` int(11) NOT NULL DEFAULT 0,
  `job_vehicle_id` int(11) NOT NULL DEFAULT 0,
  `priority` varchar(10) NOT NULL DEFAULT 'Normal',
  `preferred_date` date DEFAULT NULL,
  `is_pending` int(11) NOT NULL DEFAULT 1,
  `is_approved` int(11) NOT NULL DEFAULT 0,
  `is_disapproved` int(11) NOT NULL DEFAULT 0,
  `approver` varchar(50) NOT NULL DEFAULT '',
  `approver_name` varchar(150) NOT NULL DEFAULT '',
  `approved_at` datetime DEFAULT NULL,
  `remarks` varchar(250) NOT NULL DEFAULT '',
  `is_scheduled` int(11) NOT NULL DEFAULT 0,
  `vehicle_id` int(11) NOT NULL DEFAULT 0,
  `driver_id` int(11) NOT NULL DEFAULT 0,
  `assigned_to` varchar(150) NOT NULL DEFAULT '',
  `schedule_start` datetime DEFAULT NULL,
  `schedule_end` datetime DEFAULT NULL,
  `schedule_notes` varchar(250) NOT NULL DEFAULT '',
  `scheduled_by` varchar(50) NOT NULL DEFAULT '',
  `scheduled_at` datetime DEFAULT NULL,
  `is_started` int(11) NOT NULL DEFAULT 0,
  `actual_start` datetime DEFAULT NULL,
  `actual_end` datetime DEFAULT NULL,
  `odometer_start` int(11) NOT NULL DEFAULT 0,
  `odometer_end` int(11) NOT NULL DEFAULT 0,
  `fuel_liters` decimal(10,2) NOT NULL DEFAULT 0.00,
  `fuel_cost` decimal(25,2) NOT NULL DEFAULT 0.00,
  `work_done` text DEFAULT NULL,
  `materials` text DEFAULT NULL,
  `service_cost` decimal(25,2) NOT NULL DEFAULT 0.00,
  `service_notes` varchar(250) NOT NULL DEFAULT '',
  `is_completed` int(11) NOT NULL DEFAULT 0,
  `completed_by` varchar(50) NOT NULL DEFAULT '',
  `completed_at` datetime DEFAULT NULL,
  `rating` int(11) NOT NULL DEFAULT 0,
  `feedback_tags` varchar(500) NOT NULL DEFAULT '',
  `feedback` text DEFAULT NULL,
  `feedback_at` datetime DEFAULT NULL,
  `is_cancelled` int(11) NOT NULL DEFAULT 0,
  `cancelled_at` datetime DEFAULT NULL,
  `cancel_reason` varchar(250) NOT NULL DEFAULT '',
  `added_by` varchar(50) NOT NULL DEFAULT '',
  `added_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`recid`),
  KEY `idx_requested_by` (`requested_by`),
  KEY `idx_vehicle` (`vehicle_id`),
  KEY `idx_driver` (`driver_id`),
  KEY `idx_request_no` (`request_no`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `tbl_vrp_request`
--

LOCK TABLES `tbl_vrp_request` WRITE;
/*!40000 ALTER TABLE `tbl_vrp_request` DISABLE KEYS */;
INSERT INTO `tbl_vrp_request` VALUES (1,'VR-2026-0001','vehicle','ADMIN-KYLE','KYLE ANDRAE ALINO','FAD','CDS','','SURVEY','CAVITE','2026-11-26 14:21:00','2026-11-27 14:21:00',1,'KYLE,\nANGEL\nBRYAN\nELEK\nPRINCESS','Van','','',0,0,'Normal',NULL,0,1,0,'ADMIN-KYLE','KYLE ANDRAE ALINO','2026-11-26 14:22:42','TEST',1,6,9,'Benigno L. Castillo','2026-11-26 14:21:00','2026-11-27 14:21:00','','ADMIN-KYLE','2026-11-26 15:46:06',1,'2026-11-26 15:46:00','2026-11-26 15:47:00',55710,56000,10.00,1000.00,'','',0.00,'test',1,'ADMIN-KYLE','2026-11-26 15:47:26',1,'Driver was rude or disrespectful; Driver used foul or offensive language; Driver made inappropriate remarks or advances; Driver asked for money or tips; Vehicle was not clean; Air-conditioning not working; Late pick-up','','2026-11-26 16:40:47',0,NULL,'','ADMIN-KYLE','2026-11-26 14:22:17','2026-11-26 16:40:47'),(2,'VR-2026-0002','vehicle','ADMIN-KYLE','KYLE ANDRAE ALINO','FAD','CDS','09158018602','Bank deposit','LANDBANK TAGUIG','2026-11-26 16:44:00','2026-11-26 17:44:00',1,'Darlyn','SUV','','',0,0,'Normal',NULL,0,1,0,'ADMIN-KYLE','KYLE ANDRAE ALINO','2026-11-26 16:45:08','test',1,2,2,'Ernesto P. Dela Cruz','2026-11-26 16:44:00','2026-11-26 17:44:00','','ADMIN-KYLE','2026-11-26 16:45:18',0,NULL,NULL,0,0,0.00,0.00,NULL,NULL,0.00,'',0,'',NULL,0,'',NULL,NULL,0,NULL,'','ADMIN-KYLE','2026-11-26 16:44:46','2026-11-26 16:45:18');
/*!40000 ALTER TABLE `tbl_vrp_request` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-11-26 16:49:35
