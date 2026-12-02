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
-- Table structure for table `tbl_access_modules`
--

DROP TABLE IF EXISTS `tbl_access_modules`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tbl_access_modules` (
  `recid` int(11) NOT NULL AUTO_INCREMENT,
  `access_code` varchar(50) NOT NULL,
  `access_name` varchar(100) NOT NULL,
  `added_at` datetime NOT NULL DEFAULT current_timestamp(),
  `added_by` varchar(50) NOT NULL,
  PRIMARY KEY (`recid`)
) ENGINE=InnoDB AUTO_INCREMENT=233 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `tbl_access_modules`
--

LOCK TABLES `tbl_access_modules` WRITE;
/*!40000 ALTER TABLE `tbl_access_modules` DISABLE KEYS */;
INSERT INTO `tbl_access_modules` VALUES (34,'20001','Payee - View','2026-09-30 13:35:24','SYSTEM'),(35,'20002','Payee - Add','2026-09-30 13:35:24','SYSTEM'),(36,'20003','Payee - Update','2026-09-30 13:35:24','SYSTEM'),(37,'20004','Payee - Delete','2026-09-30 13:35:24','SYSTEM'),(38,'21001','Supplies - View','2026-09-30 13:35:24','SYSTEM'),(39,'21002','Supplies - Add','2026-09-30 13:35:24','SYSTEM'),(40,'21003','Supplies - Update','2026-09-30 13:35:24','SYSTEM'),(41,'21004','Supplies - Delete','2026-09-30 13:35:24','SYSTEM'),(42,'22001','Projects - View','2026-09-30 13:35:24','SYSTEM'),(43,'22002','Projects - Add','2026-09-30 13:35:24','SYSTEM'),(44,'22003','Projects - Update','2026-09-30 13:35:24','SYSTEM'),(45,'22004','Projects - Delete','2026-09-30 13:35:24','SYSTEM'),(46,'23001','UACS - View','2026-09-30 13:35:24','SYSTEM'),(47,'23002','UACS - Add','2026-09-30 13:35:24','SYSTEM'),(48,'23003','UACS - Update','2026-09-30 13:35:24','SYSTEM'),(49,'23004','UACS - Delete','2026-09-30 13:35:24','SYSTEM'),(50,'24001','User Management - View','2026-09-30 13:35:24','SYSTEM'),(51,'24002','User Management - Add','2026-09-30 13:35:24','SYSTEM'),(52,'24003','User Management - Update','2026-09-30 13:35:24','SYSTEM'),(53,'24004','User Management - Delete','2026-09-30 13:35:24','SYSTEM'),(54,'25001','Budget Allotment - View','2026-09-30 13:35:24','SYSTEM'),(55,'25002','Budget Allotment - Add','2026-09-30 13:35:24','SYSTEM'),(56,'25003','Budget Allotment - Update','2026-09-30 13:35:24','SYSTEM'),(57,'25004','Budget Allotment - Delete','2026-09-30 13:35:24','SYSTEM'),(59,'26001','ORS - View','2026-09-30 13:35:24','SYSTEM'),(60,'26002','ORS - Add','2026-09-30 13:35:24','SYSTEM'),(61,'26003','ORS - Update','2026-09-30 13:35:24','SYSTEM'),(62,'26004','ORS - Delete','2026-09-30 13:35:24','SYSTEM'),(65,'27001','BURS - View','2026-09-30 13:35:24','SYSTEM'),(66,'27002','BURS - Add','2026-09-30 13:35:24','SYSTEM'),(67,'27003','BURS - Update','2026-09-30 13:35:24','SYSTEM'),(68,'27004','BURS - Delete','2026-09-30 13:35:24','SYSTEM'),(71,'28001','SAOB - View','2026-09-30 13:35:24','SYSTEM'),(72,'28002','SAOB - Add','2026-09-30 13:35:24','SYSTEM'),(73,'28003','SAOB - Update','2026-09-30 13:35:24','SYSTEM'),(74,'28004','SAOB - Delete','2026-09-30 13:35:24','SYSTEM'),(75,'29001','PPMP - View','2026-09-30 13:35:24','SYSTEM'),(76,'29002','PPMP - Add','2026-09-30 13:35:24','SYSTEM'),(77,'29003','PPMP - Update','2026-09-30 13:35:24','SYSTEM'),(78,'29004','PPMP - Delete','2026-09-30 13:35:24','SYSTEM'),(79,'30001','Purchase Request - View','2026-09-30 13:35:24','SYSTEM'),(80,'30002','Purchase Request - Add','2026-09-30 13:35:24','SYSTEM'),(81,'30003','Purchase Request - Update','2026-09-30 13:35:24','SYSTEM'),(82,'30004','Purchase Request - Delete','2026-09-30 13:35:24','SYSTEM'),(83,'31001','Abstract - View','2026-09-30 13:35:24','SYSTEM'),(84,'31002','Abstract - Add','2026-09-30 13:35:24','SYSTEM'),(85,'31003','Abstract - Update','2026-09-30 13:35:24','SYSTEM'),(86,'31004','Abstract - Delete','2026-09-30 13:35:24','SYSTEM'),(87,'32001','Disbursement - View','2026-09-30 13:35:24','SYSTEM'),(88,'32002','Disbursement - Add','2026-09-30 13:35:24','SYSTEM'),(89,'32003','Disbursement - Update','2026-09-30 13:35:24','SYSTEM'),(90,'32004','Disbursement - Delete','2026-09-30 13:35:24','SYSTEM'),(93,'33001','LDDAP-ADA - View','2026-09-30 13:35:24','SYSTEM'),(94,'33002','LDDAP-ADA - Add','2026-09-30 13:35:24','SYSTEM'),(95,'33003','LDDAP-ADA - Update','2026-09-30 13:35:24','SYSTEM'),(96,'33004','LDDAP-ADA - Delete','2026-09-30 13:35:24','SYSTEM'),(97,'34001','ADA - View','2026-09-30 13:35:24','SYSTEM'),(98,'34002','ADA - Add','2026-09-30 13:35:24','SYSTEM'),(99,'34003','ADA - Update','2026-09-30 13:35:24','SYSTEM'),(100,'34004','ADA - Delete','2026-09-30 13:35:24','SYSTEM'),(101,'35001','RCI - View','2026-09-30 13:35:24','SYSTEM'),(102,'35002','RCI - Add','2026-09-30 13:35:24','SYSTEM'),(103,'35003','RCI - Update','2026-09-30 13:35:24','SYSTEM'),(104,'35004','RCI - Delete','2026-09-30 13:35:24','SYSTEM'),(161,'36001','Budget Approval - View','2026-09-30 13:35:24','SYSTEM'),(162,'36005','Budget Approval - Approve','2026-09-30 13:35:24','SYSTEM'),(167,'38001','ORS Approval - View','2026-09-30 13:35:26','SYSTEM'),(168,'38005','ORS Approval - Approve','2026-09-30 13:35:26','SYSTEM'),(169,'39001','BURS Approval - View','2026-09-30 13:35:26','SYSTEM'),(170,'39005','BURS Approval - Approve','2026-09-30 13:35:26','SYSTEM'),(171,'40001','Disbursement Approval - View','2026-09-30 13:35:26','SYSTEM'),(172,'40005','Disbursement Approval - Approve','2026-09-30 13:35:26','SYSTEM'),(173,'41001','LDDAP-ADA Approval - View','2026-09-30 13:35:26','SYSTEM'),(174,'41005','LDDAP-ADA Approval - Approve','2026-09-30 13:35:26','SYSTEM'),(175,'42001','ADA Approval - View','2026-09-30 13:35:26','SYSTEM'),(176,'42005','ADA Approval - Approve','2026-09-30 13:35:26','SYSTEM'),(182,'37001','Support Tickets - View','2026-09-30 13:35:26','SYSTEM'),(183,'37003','Support Tickets - Update','2026-09-30 13:35:26','SYSTEM'),(185,'45001','PR Approval - View','2026-10-05 16:53:45','SYSTEM'),(186,'45005','PR Approval - Approve','2026-10-05 16:53:45','SYSTEM'),(188,'43001','Purchase Order - View','2026-10-05 16:53:53','SYSTEM'),(189,'43002','Purchase Order - Add','2026-10-05 16:53:53','SYSTEM'),(190,'43003','Purchase Order - Update','2026-10-05 16:53:53','SYSTEM'),(191,'43004','Purchase Order - Delete','2026-10-05 16:53:53','SYSTEM'),(195,'44001','PO Approval - View','2026-10-05 16:54:08','SYSTEM'),(196,'44005','PO Approval - Approve','2026-10-05 16:54:08','SYSTEM'),(199,'46001','Approver Mapping - View','2026-11-04 13:56:05','SYSTEM'),(200,'46002','Approver Mapping - Add','2026-11-04 13:56:05','SYSTEM'),(201,'46003','Approver Mapping - Update','2026-11-04 13:56:05','SYSTEM'),(202,'46004','Approver Mapping - Delete','2026-11-04 13:56:05','SYSTEM'),(203,'47001','PPMP Approval - View','2026-11-26 08:35:24','SYSTEM'),(204,'47005','PPMP Approval - Approve','2026-11-26 08:35:24','SYSTEM'),(206,'48001','VRP Approval - View','2026-11-26 13:45:48','SYSTEM'),(207,'48005','VRP Approval - Approve','2026-11-26 13:45:48','SYSTEM'),(208,'49001','VRP Scheduling - View','2026-11-26 13:45:48','SYSTEM'),(209,'49003','VRP Scheduling - Update','2026-11-26 13:45:48','SYSTEM'),(210,'50001','VRP Service - View','2026-11-26 13:45:48','SYSTEM'),(211,'50003','VRP Service - Update','2026-11-26 13:45:48','SYSTEM'),(212,'51001','VRP Vehicles - View','2026-11-26 13:45:48','SYSTEM'),(213,'51002','VRP Vehicles - Add','2026-11-26 13:45:48','SYSTEM'),(214,'51003','VRP Vehicles - Update','2026-11-26 13:45:48','SYSTEM'),(215,'51004','VRP Vehicles - Delete','2026-11-26 13:45:48','SYSTEM'),(221,'52001','VRP Drivers - View','2026-11-26 14:29:09','SYSTEM'),(222,'52002','VRP Drivers - Add','2026-11-26 14:29:09','SYSTEM'),(223,'52003','VRP Drivers - Update','2026-11-26 14:29:09','SYSTEM'),(224,'52004','VRP Drivers - Delete','2026-11-26 14:29:09','SYSTEM'),(225,'53001','VRP Facilities & Equipment - View','2026-11-26 14:29:09','SYSTEM'),(226,'53002','VRP Facilities & Equipment - Add','2026-11-26 14:29:09','SYSTEM'),(227,'53003','VRP Facilities & Equipment - Update','2026-11-26 14:29:09','SYSTEM'),(228,'53004','VRP Facilities & Equipment - Delete','2026-11-26 14:29:09','SYSTEM'),(229,'54001','VRP Maintenance Records - View','2026-11-26 14:29:09','SYSTEM'),(230,'54002','VRP Maintenance Records - Add','2026-11-26 14:29:09','SYSTEM'),(231,'54003','VRP Maintenance Records - Update','2026-11-26 14:29:09','SYSTEM'),(232,'54004','VRP Maintenance Records - Delete','2026-11-26 14:29:09','SYSTEM');
/*!40000 ALTER TABLE `tbl_access_modules` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-01 11:11:21
