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
-- Table structure for table `tbl_vrp_maintenance`
--

DROP TABLE IF EXISTS `tbl_vrp_maintenance`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tbl_vrp_maintenance` (
  `recid` int(11) NOT NULL AUTO_INCREMENT,
  `vehicle_id` int(11) NOT NULL DEFAULT 0,
  `asset_id` int(11) NOT NULL DEFAULT 0,
  `request_id` int(11) NOT NULL DEFAULT 0,
  `service_date` date DEFAULT NULL,
  `service_type` varchar(50) NOT NULL DEFAULT '',
  `description` text DEFAULT NULL,
  `odometer` int(11) NOT NULL DEFAULT 0,
  `cost` decimal(25,2) NOT NULL DEFAULT 0.00,
  `performed_by` varchar(150) NOT NULL DEFAULT '',
  `next_due_date` date DEFAULT NULL,
  `next_due_odometer` int(11) NOT NULL DEFAULT 0,
  `added_by` varchar(50) NOT NULL DEFAULT '',
  `added_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`recid`),
  KEY `idx_vehicle` (`vehicle_id`),
  KEY `idx_asset` (`asset_id`)
) ENGINE=InnoDB AUTO_INCREMENT=22 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `tbl_vrp_maintenance`
--

LOCK TABLES `tbl_vrp_maintenance` WRITE;
/*!40000 ALTER TABLE `tbl_vrp_maintenance` DISABLE KEYS */;
INSERT INTO `tbl_vrp_maintenance` VALUES (1,1,0,0,'2026-12-01','Preventive Maintenance','PMS',68420,5000.00,'MASTER GARAGE','2027-06-01',78420,'ADMIN-KYLE','2026-12-01 10:14:50'),(2,1,0,0,'2026-03-14','Change Oil','Engine oil and oil filter change (fully synthetic 5W-30), checked fluids and belts',58600,3850.00,'Toyota Bicutan Service Center','2026-09-14',63600,'ADMIN-KYLE','2026-03-14 15:20:00'),(3,1,0,0,'2026-08-22','Tire Replacement','Replaced two front tires (265/65 R17), wheel alignment and balancing',64210,16400.00,'Goodyear Autocare Sucat',NULL,0,'ADMIN-KYLE','2026-08-22 11:05:00'),(4,2,0,0,'2026-02-09','Preventive Maintenance','80,000 km PMS: oil, oil filter, fuel filter, air filter, brake fluid',80150,9870.00,'Mitsubishi Motors Sucat','2026-08-09',90150,'ADMIN-KYLE','2026-02-09 16:40:00'),(5,2,0,0,'2026-10-05','Repair','Replaced front brake pads and resurfaced rotors; brake noise reported by the driver',91200,6750.00,'Mitsubishi Motors Sucat','2026-12-20',95000,'ADMIN-KYLE','2026-10-05 14:10:00'),(6,3,0,0,'2026-04-18','Preventive Maintenance','30,000 km PMS: oil and filters, tire rotation, brake inspection',30080,8420.00,'Nissan Alabang Service Center','2026-10-18',40080,'ADMIN-KYLE','2026-04-18 13:30:00'),(7,3,0,0,'2026-09-30','Cleaning','Aircon cleaning and cabin filter replacement (weak cooling)',40950,4200.00,'Cool Air Car Aircon Specialist, Paranaque','2027-03-30',0,'ADMIN-KYLE','2026-09-30 10:25:00'),(8,4,0,0,'2026-05-06','Preventive Maintenance','10,000 km PMS: oil and filter, inspection (under warranty)',10040,5150.00,'Isuzu Alabang Service Center','2026-11-06',20040,'ADMIN-KYLE','2026-05-06 09:45:00'),(9,4,0,0,'2026-07-21','Inspection','Pre-trip inspection before the Region IV-A survey: lights, tires, brakes, wipers',14300,0.00,'FNRI Motor Pool',NULL,0,'ADMIN-KYLE','2026-07-21 08:15:00'),(10,5,0,0,'2026-01-27','Battery','Replaced battery (3SM / NS70), old one would not hold charge',76320,6900.00,'Motolite Express, Bicutan','2028-01-27',0,'ADMIN-KYLE','2026-01-27 12:00:00'),(11,5,0,0,'2026-06-15','Preventive Maintenance','80,000 km PMS: oil, filters, coolant flush, brake fluid, spark plug check',80040,11250.00,'Toyota Bicutan Service Center','2026-12-15',90040,'ADMIN-KYLE','2026-06-15 15:50:00'),(12,6,0,0,'2026-03-02','Change Oil','Engine oil and oil filter change, topped up fluids',48110,3600.00,'Petron Car Care Center, Taguig','2026-09-02',53110,'ADMIN-KYLE','2026-03-02 10:30:00'),(13,6,0,0,'2026-09-10','Preventive Maintenance','50,000 km PMS: oil and filters, tire rotation, brake cleaning',53480,9300.00,'Toyota Bicutan Service Center','2027-03-10',63480,'ADMIN-KYLE','2026-09-10 14:05:00'),(14,7,0,0,'2026-06-04','Preventive Maintenance','100,000 km PMS: oil, filters, timing check, coolant flush',100210,12400.00,'Nissan Alabang Service Center','2026-12-04',110210,'ADMIN-KYLE','2026-06-04 16:20:00'),(15,7,0,0,'2026-11-24','Vehicle Repair','Clutch slipping: clutch disc, pressure plate and release bearing for replacement; parts on order (vehicle under maintenance)',112430,24800.00,'Nissan Alabang Service Center','2026-12-08',0,'ADMIN-KYLE','2026-11-24 11:40:00'),(16,8,0,0,'2026-02-20','Repair','Replaced leaking radiator hose and thermostat; engine overheating on SLEX',117900,5400.00,'Rapide Auto Service, Bicutan',NULL,0,'ADMIN-KYLE','2026-02-20 17:10:00'),(17,8,0,0,'2026-08-03','Preventive Maintenance','120,000 km PMS: oil, filters, brake shoes, suspension check',120310,13600.00,'Foton Motors Paranaque','2026-12-10',130310,'ADMIN-KYLE','2026-08-03 13:55:00'),(18,9,0,0,'2026-04-08','Preventive Maintenance','1,000 km initial check-up (free labor under warranty)',1020,1850.00,'Hyundai Alabang Service Center','2026-10-08',10020,'ADMIN-KYLE','2026-04-08 10:00:00'),(19,9,0,0,'2026-10-12','Preventive Maintenance','10,000 km PMS: oil and filter, inspection',9640,5900.00,'Hyundai Alabang Service Center','2027-04-12',19640,'ADMIN-KYLE','2026-10-12 15:15:00'),(20,10,0,0,'2026-03-25','Tire Replacement','Replaced four all-terrain tires (265/65 R17) after the Quezon field trip',66040,28800.00,'Goodyear Autocare Sucat',NULL,0,'ADMIN-KYLE','2026-03-25 11:30:00'),(21,10,0,0,'2026-09-18','Preventive Maintenance','70,000 km PMS: oil, filters, 4x4 transfer case and differential oil',70120,10950.00,'Toyota Bicutan Service Center','2026-12-18',80120,'ADMIN-KYLE','2026-09-18 16:00:00');
/*!40000 ALTER TABLE `tbl_vrp_maintenance` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-01 10:25:18
