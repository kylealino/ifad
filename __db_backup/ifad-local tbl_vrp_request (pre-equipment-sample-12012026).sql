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
  `route_points` text DEFAULT NULL,
  `route_return` int(11) NOT NULL DEFAULT 1,
  `route_geometry` mediumtext DEFAULT NULL,
  `route_legs` text DEFAULT NULL,
  `route_km` decimal(10,2) NOT NULL DEFAULT 0.00,
  `route_minutes` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`recid`),
  KEY `idx_requested_by` (`requested_by`),
  KEY `idx_vehicle` (`vehicle_id`),
  KEY `idx_driver` (`driver_id`),
  KEY `idx_request_no` (`request_no`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `tbl_vrp_request`
--

LOCK TABLES `tbl_vrp_request` WRITE;
/*!40000 ALTER TABLE `tbl_vrp_request` DISABLE KEYS */;
INSERT INTO `tbl_vrp_request` VALUES (1,'VR-2026-0001','vehicle','ADMIN-KYLE','KYLE ANDRAE ALINO','FAD','CDS','','SURVEY','CAVITE','2026-11-26 14:21:00','2026-11-27 14:21:00',1,'KYLE,\nANGEL\nBRYAN\nELEK\nPRINCESS','Van','','',0,0,'Normal',NULL,0,1,0,'ADMIN-KYLE','KYLE ANDRAE ALINO','2026-11-26 14:22:42','TEST',1,6,9,'Benigno L. Castillo','2026-11-26 14:21:00','2026-11-27 14:21:00','','ADMIN-KYLE','2026-11-26 15:46:06',1,'2026-11-26 15:46:00','2026-11-26 15:47:00',55710,56000,10.00,1000.00,'','',0.00,'test',1,'ADMIN-KYLE','2026-11-26 15:47:26',1,'Driver was rude or disrespectful; Driver used foul or offensive language; Driver made inappropriate remarks or advances; Driver asked for money or tips; Vehicle was not clean; Air-conditioning not working; Late pick-up','','2026-11-26 16:40:47',0,NULL,'','ADMIN-KYLE','2026-11-26 14:22:17','2026-11-26 16:40:47',NULL,1,NULL,NULL,0.00,0),(2,'VR-2026-0002','vehicle','ADMIN-KYLE','KYLE ANDRAE ALINO','FAD','CDS','09158018602','Bank deposit','LANDBANK TAGUIG','2026-11-26 16:44:00','2026-11-26 17:44:00',1,'Darlyn','SUV','','',0,0,'Normal',NULL,0,1,0,'ADMIN-KYLE','KYLE ANDRAE ALINO','2026-11-26 16:45:08','test',1,2,2,'Ernesto P. Dela Cruz','2026-11-26 16:44:00','2026-11-26 17:44:00','','ADMIN-KYLE','2026-11-26 16:45:18',1,'2026-11-26 16:44:00','2026-11-26 17:12:00',91305,92000,66.19,2500.00,'','',0.00,'test',1,'ADMIN-KYLE','2026-11-26 17:12:26',3,'Driver made inappropriate remarks or advances; Driver smoked in or near the vehicle','','2026-11-26 17:12:38',0,NULL,'','ADMIN-KYLE','2026-11-26 16:44:46','2026-11-26 17:12:38',NULL,1,NULL,NULL,0.00,0),(3,'VR-2026-0003','vehicle','ADMIN-KYLE','KYLE ANDRAE ALINO','FAD','CDS','09158018602','test','LANDBANK TAGUIG','2026-11-26 17:12:00','2026-11-26 18:12:00',1,'test','Any','','',0,0,'Normal',NULL,0,1,0,'ADMIN-KYLE','KYLE ANDRAE ALINO','2026-11-26 17:13:08','',1,2,6,'Reynaldo T. Reyes Jr.','2026-11-26 17:12:00','2026-11-26 18:12:00','','ADMIN-KYLE','2026-11-26 17:14:07',1,'2026-11-26 17:12:00','2026-11-26 17:25:00',92000,92150,14.29,600.00,'','',0.00,'',1,'ADMIN-KYLE','2026-11-26 17:25:49',1,'Driver used foul or offensive language; Driver made inappropriate remarks or advances; Driver smoked in or near the vehicle; Reckless driving or overspeeding; Ignored traffic rules or signals; Vehicle was not clean; Air-conditioning not working','','2026-11-26 17:31:04',0,NULL,'','ADMIN-KYLE','2026-11-26 17:13:01','2026-11-26 17:31:04','[{\"name\":\"Landbank, General Paulino Santos Avenue, Sitio De Asis, Central Bicutan, Taguig District 2, Taguig, Southern Manila District, Metro Manila, 1713, Philippines\",\"lat\":14.487379,\"lng\":121.047246},{\"name\":\"Pinned place 2\",\"lat\":14.486242,\"lng\":121.047292},{\"name\":\"Pinned place 3\",\"lat\":14.489838,\"lng\":121.053218}]',1,'w}lwAydzaVAT?R?J?N?ZB`@j@pCn@jDxAzGHb@^hB@DDDFDDFDFXtAZdBDNDR@P?RCPOVILAL@LDHHFHBJ?HAHGDIBK?G?CAA@OAQGWJCB?FCB@@B@BJb@MJA@QFAACIGGIEKAK@IDILAL@LDHHFHBJ?PFJFJLZlAV|@@DDLNh@R?[}@??AGM_@GUYuAKULEj@Sp@URIl@Qz@WTM??HEVORGXMJ@d@@P@H??nAAHCDYREDKDa@LQDM@]Fw@JMB_@DU@K?MAQ?a@AC?e@CK?KUEMKY?CAA@OAQGWSaACOy@qDKQIKGM_@gBKa@uA}GOq@CKAK]aBi@yCAQAS?O?Y?U@SKA???B','[{\"km\":0.82,\"min\":1},{\"km\":0.58,\"min\":1},{\"km\":1.12,\"min\":2},{\"km\":0,\"min\":0}]',2.52,4),(4,'VR-2026-0004','vehicle','ADMIN-KYLE','KYLE ANDRAE ALINO','FAD','CDS','09158018602','test','LANDBANK TAGUIG','2026-11-26 17:16:00','2026-11-26 18:16:00',1,'test','Any','','',0,0,'Normal',NULL,0,1,0,'ADMIN-KYLE','KYLE ANDRAE ALINO','2026-11-26 17:16:26','',1,6,5,'Danilo R. Mendoza','2026-11-26 17:16:00','2026-11-26 18:16:00','','ADMIN-KYLE','2026-11-26 17:17:25',1,'2026-11-26 17:16:00','2026-11-26 18:16:00',56000,57000,111.11,0.00,'','',0.00,'',1,'ADMIN-KYLE','2026-12-01 09:15:26',3,'Did not know the route; Air-conditioning not working','','2026-12-01 09:15:34',0,NULL,'','ADMIN-KYLE','2026-11-26 17:16:19','2026-12-01 09:15:34','[{\"name\":\"Landbank, General Paulino Santos Avenue, Sitio De Asis, Central Bicutan, Taguig District 2, Taguig, Southern Manila District, Metro Manila, 1713, Philippines\",\"lat\":14.487425,\"lng\":121.047224},{\"name\":\"Pinned place 2\",\"lat\":14.493529,\"lng\":121.049306},{\"name\":\"Pinned place 3\",\"lat\":14.489962,\"lng\":121.053222}]',1,'w}lwAydzaVAT?R?J?N?ZB`@j@pCn@jDxAzGHb@^hB@DDDFDDFDFXtAZdBDNDR@P?RCPOVILAL@LDHHFHBJ?HAHGDIBK?G?CAA@OAQGWJCB?FCB@@B@DJ`@MJA@QFAACIGGIEKAK@IDILOFM@K@m@@uAYMCK?I?G?G?ECCCEAGCmM}AOCKGOGA?GCa@Uc@WOIKEOEMAe@Ci@CcAAG?{EXAKQgBMgAE_@fBWxASNAJz@Jx@XxBF?bA@h@Bd@BL@NDJDNHb@V`@TFB@?NFJFNBlM|AFBD@BBDBF?F?H?J?LBtAX|@Ph@LHBJ?HAHGDIBK?G?CAA@OAQGWSaACOy@qDKQIKGM_@gBKa@uA}GOq@CKAK]aBi@yCAQAS?O?Y?U@SKA???B','[{\"km\":0.83,\"min\":1},{\"km\":1.05,\"min\":3},{\"km\":1.51,\"min\":3},{\"km\":0,\"min\":0}]',3.38,6),(5,'VR-2026-0005','vehicle','ADMIN-KYLE','KYLE ANDRAE ALINO','FAD','CDS','','test','LANDBANK TAGUIG','2026-11-26 17:27:00','2026-11-26 18:26:00',1,'53w','Any','','',0,0,'Normal',NULL,0,1,0,'ADMIN-KYLE','KYLE ANDRAE ALINO','2026-11-26 17:26:40','',1,2,1,'Rodolfo M. Santos','2026-11-26 17:27:00','2026-11-26 18:26:00','','ADMIN-KYLE','2026-11-26 17:29:00',1,'2026-11-26 17:27:00','2026-11-26 18:26:00',92150,93000,80.95,0.00,'','',0.00,'',1,'ADMIN-KYLE','2026-12-01 09:15:11',5,'','','2026-12-01 09:15:16',0,NULL,'','ADMIN-KYLE','2026-11-26 17:26:35','2026-12-01 09:15:16','[{\"name\":\"Landbank, General Paulino Santos Avenue, Sitio De Asis, Central Bicutan, Taguig District 2, Taguig, Southern Manila District, Metro Manila, 1713, Philippines\",\"lat\":14.487379,\"lng\":121.047246}]',1,'w}lwAydzaVAT?R?J?N?ZB`@j@pCn@jDxAzGHb@^hB@DDDFDDFDFXtAZdBDNDR@P?RCPOVILAL@LDHHFHBJ?HAHGDIBK?G?CPG@ALKKc@ACACCAGBC?KBSaACOy@qDKQIKGM_@gBKa@uA}GOq@CKAK]aBi@yCAQAS?O?Y?U@SKA?B','[{\"km\":0.81,\"min\":1},{\"km\":0.69,\"min\":1}]',1.51,2),(6,'VR-2026-0006','vehicle','ADMIN-KYLE','KYLE ANDRAE ALINO','FAD','CDS','09158018602','TEST','BACOOR CAVITE','2026-11-26 17:29:00','2026-11-26 18:30:00',1,'TEST','SUV','','',0,0,'Normal',NULL,0,1,0,'ADMIN-KYLE','KYLE ANDRAE ALINO','2026-11-26 17:30:12','',1,8,6,'Reynaldo T. Reyes Jr.','2026-11-26 17:29:00','2026-11-26 18:30:00','','ADMIN-KYLE','2026-11-26 17:30:26',1,'2026-11-26 17:29:00','2026-11-26 18:30:00',128770,128880,13.75,0.00,'','',0.00,'',1,'ADMIN-KYLE','2026-12-01 09:14:46',5,'','','2026-12-01 09:14:52',0,NULL,'','ADMIN-KYLE','2026-11-26 17:30:08','2026-12-01 09:14:52','[{\"name\":\"Bacoor, Cavite, Calabarzon, 4102, Philippines\",\"lat\":14.45935,\"lng\":120.940191}]',1,'w}lwAydzaVAT?R?J?N?ZB`@j@pCn@jDxAzGHb@^hB@DDDFDDFDFXtAZdBDNDR@P?RCPOVILAL@LDHHFHBJ?PFJFJLZlAV|@@DDLNh@HVNf@ZtAJ`@FXBJFXBLBNLj@Jd@Fb@ZtA?@@BBHDTJ^Jb@P|@Nn@h@fBBJLj@@BDRHXJ^@BLh@Rt@Pj@Pj@f@~@Nf@Lh@VrAP|@Lv@@DBFFFzI~BXLZP@@DDFHFHBJ@H?JCH?Bs@`C]vAQl@o@bC_@xAs@jCc@bBOf@EPQl@_@tAs@rCAFABADCFg@`BIRETCLCNGd@CJSjAERQv@Qn@Wr@MVIJGNGLCDQTMN]^MLSTUTCBs@v@]`@s@x@c@`@KPOZKXY|@CLQx@]`BAHELAF?H?HAv@@f@ATCTEZGVEPAFCJCJK\\]nAQr@CJSdAIZG\\UfAU`AYbAwA`FELADCJgAzDENSp@Uv@GLEDEFUL_@PKHOLYb@i@z@W`@OZYb@EHMRU`@Wb@]n@IP]r@GLEHc@jAELCFAF?FAd@CbA?BC~@eA?k@?M?}@@W@C?W@_ADwANc@Dc@Fi@LODYHi@N_@L]N_A^c@Re@PMDKBO@a@Dg@FUBIBG@MBMDQF_@NWJC@WH]NEB[NCBGBKFE@_@RYNMF}@b@i@Xe@\\MJMNi@`A[l@c@x@Q^IXG\\Il@AL?J?T@DFjABh@Bj@@VATCn@IR[h@A@QXIJy@hA]b@Rb@t@zA^t@j@jA^v@b@~@PTBB@@B@FBDBFDDDDDDFT`@RZPVJLJJLLPNLJJHJDLHb@R`Af@DBDDBBBB@D@BAD?DADCHCHCHEFINU^GLGJ?@GLCJCH?BADAH?J@HjBdEl@nAJTP\\t@`BzB~EHPv@xAXn@Tb@r@fBJVh@pABFFNHNHTlBnFFNFNNTLLTLTHTFR@r@@tCFjA@b@ATG\\KROHGPQRSL[Le@f@kCNg@Pa@NYTW\\[hBcBd@e@j@i@PORMRMTId@MVCZ?f@AR@XFVD\\JVJPLPLHHRR|AjBb@h@\\`@n@v@HLz@dALNJPHNFRDNDPBPBP?L@N?J?LALALCLEPENIVIZQn@ERENALAL?H?JDn@D`@D\\J\\PXPXRVPVRTVXRRTRVRPNPJXPzFdDFDFDDDDDHNFPFTXpABL@DDNBV@T?NATGZW|@U|@GTALAJ?J?B?B@THVhArCLXPb@T\\TPDDTJXJTHzBv@XJZJ|CjA^V`@ZBBXTBBJJtBvBTVh@j@HJ^`@PPbIrI~A`BpDtDjAlADD^^~@`Al@n@HHFHNRZb@Xh@Zt@Xp@N^H\\D`@VxD?NCPERKXEPQj@ELEPFNJNP\\BDVf@DJn@rAVd@j@x@BDBDJLPVJLRXj@t@VZNTHJT^LRFLR`@LV\\p@HPbAdC|@|BnArCR`@DHtA~BHLXb@TZDFHJFHFFd@l@Z^t@x@d@^`@Pl@PVHB@^Lz@b@hAt@DD`@XZTj@`@PNb@VHHLZFJDHHHNLb@\\f@^h@^RJdAv@HDj@Z|@f@L@ZZZd@b@t@DHJRPXR`@HLFLLPfAjBd@x@~@`BDHXd@Vf@n@fAj@fAVf@Jb@BRBRAPIj@CHADMd@i@rBSlAC^A\\?R@XDXFb@Jl@PfAH^BR@FBHF\\Hd@n@bD@DJl@RdAvAdIX|Aj@bDLt@F\\RfAPnAHb@BN@HTjBF`AFdAJfB@JFjA@F@\\Bd@Dx@@P@J@ZB`@FxAJrBBb@@\\Dh@Bx@Bd@@X@H@d@Dh@B^@l@@P@f@?F@h@?Z?H@j@BpB?FFpELbDFvA?L^dIDfBNApAMHnD}AJ?IAM?MKeCEgB_@eI?MGwAMcDGqE?GCqBAk@?I?[Ai@?GAg@AQAm@C_@Ei@Ae@AIAYCe@Cy@Ei@A]Cc@KsBGyACa@A[AKAQEy@Ce@A]AGGkAAKKgBGeAGaAUkBAICOIc@QoASgAG]Mu@k@cDY}AwAeISeAKm@AEo@cDIe@G]CIAGCSI_@QgAKm@Gc@EYAY?S@]B_@RmAh@sBLe@@EBIFOHMHMLM]q@S]Wg@k@gAo@gAWg@Ye@EI_AaBe@y@gAkBMQGMIMSa@QYKSEIc@u@[e@[[EMYUsA}@e@[[UIGg@a@QMa@WcAs@g@_@IIc@WQOk@a@[Ua@YEEiAu@{@c@_@MCAWIm@Qa@Qe@_@u@y@[_@e@m@GGGIIKEGU[Yc@IMuA_CEISa@oAsC}@}BcAeCIQ]q@MWSa@GMMSU_@IKOUW[k@u@SYKMQWKMCECEk@y@We@o@sAEKWg@CEQ]HY^wAJ[DQDU@WIoAKyACUCe@Ga@Qc@Ym@e@q@Yk@]g@GIGK_CaC_@a@aGoG_B_BmFoFe@g@g@g@MKQQiBoBoBsBGIKKCAa@]EEWQe@W_Bo@{@][KYMuDyAWQUWWi@KYmAqCEQAS@QBSDSV}@T}@F]BW?S?WE[CQCGCK[qAKWKQMUECEEEEIEgGkDOKQOSMOOWUSSUWSUQSSWIMGKIKEMEMEKG_@Ag@AO?Q@OBSBSDQJa@ZiAJe@BOBQ@O?U?QAQCQCSEOGQGOGKIMIMKMKMq@{@u@{@]e@g@i@_BmB[[WQOMSIOGOE_@KSCSCSAa@@]@YDa@H[LWLSLUPo@j@g@b@aB|AYX[^QXQb@Qh@m@vCGTO^QTOLMHSJMFMBW@yACuCEq@CQAQEIEKCOIKKKMKSEOwBcGkAuCM[y@mBYo@_AkBeCqFm@qAGKGMy@kB_@u@qAsCACAC?C@C?C@EBIBKDKDI\\i@NWBGHU@E@E?E?E?EAEACCCEECEGCCCs@_@MGWMIGOIIGMGIIQOSQSUS]i@{@CEEEECEEECIEICYMc@_A_@w@k@kA_@u@u@{ASc@\\c@x@iAHKPY@AZi@HSBo@@UAWCk@Ci@GkAAE?U?K@MHm@F]HYP_@b@y@Zm@h@aALOLKd@]h@Y|@c@LGXO^SDAJGFCBCZODC\\OVIBAVK^OPGLELCFAHCTCf@G`@ENAJCLEd@Qb@S~@_@\\O^Mh@OXINEh@Mb@Gb@EvAO~@EVAB?VA|@AL?j@?dA?B_A?CBcA@e@?G@GBGDMb@kADIFM\\s@HQ\\o@Vc@Ta@LSDIXc@N[Va@h@{@Xc@NMJI^QTMDGDEFMTw@Rq@DOfA{DBK@EDMvAaFXcATaATgAF]H[ReABKPs@\\oAJ]BKBK@GDQFWD[BU@UAg@@w@?I?I@GDM@I\\aBPy@BMX}@JYN[JQb@a@r@y@\\a@r@w@BCTURULM\\_@LOPUBEFMFOHKLWVs@Po@Pw@DSRkABKFe@BOBMDUHSf@aBBG@E@C@Gr@sC^uAPm@DQNg@b@cBr@kC^yAn@cCPm@\\wAr@aC?CBI?KAICKGIGIEEAA[QYM{I_CGGCGAEMw@Q}@WsAMi@Og@g@_AQk@Qk@Su@Mi@ACK_@IYESACMk@CKYkBOq@Mc@?Ac@iB?A?AAAACAKKc@Ou@Ko@GYMs@CMG[AKI[Ic@]wAK_@KW[}@??AGM_@GUYuAKUEMKY?CAA@OAQGWSaACOy@qDKQIKGM_@gBKa@uA}GOq@CKAK]aBi@yCAQAS?O?Y?U@SKA?B','[{\"km\":16.22,\"min\":19},{\"km\":16.08,\"min\":18}]',32.31,37),(7,'VR-2026-0007','vehicle','ADMIN-KYLE','KYLE ANDRAE ALINO','FAD','CDS','09158018602','test','LANDBANK TAGUIG','2026-12-01 09:18:00','2026-12-01 10:18:00',1,'test','Any','','',0,0,'Normal',NULL,0,1,0,'ADMIN-KYLE','KYLE ANDRAE ALINO','2026-12-01 09:18:35','',1,9,2,'Ernesto P. Dela Cruz','2026-12-01 09:18:00','2026-12-01 10:18:00','','ADMIN-KYLE','2026-12-01 09:36:23',1,'2026-12-01 09:41:00','2026-12-01 09:42:00',9840,9850,1.00,0.00,'','',0.00,'',1,'ADMIN-KYLE','2026-12-01 09:48:20',4,'Safe and smooth driving; Clean vehicle','','2026-12-01 09:54:17',0,NULL,'','ADMIN-KYLE','2026-12-01 09:18:29','2026-12-01 09:54:17','[{\"name\":\"Landbank, General Paulino Santos Avenue, Sitio De Asis, Central Bicutan, Taguig District 2, Taguig, Southern Manila District, Metro Manila, 1713, Philippines\",\"lat\":14.487379,\"lng\":121.047246},{\"name\":\"SM Bicutan Tower, West Service Road, Don Bosco, Parañaque, Metro Manila\",\"lat\":14.485954,\"lng\":121.044351}]',1,'w}lwAydzaVAT?R?J?N?ZB`@j@pCn@jDxAzGHb@^hB@DDDFDDFDFXtAZdBDNDR@P?RCPOVILAL@LDHHFHBJ?HAHGDIBK?G?CAA@OAQGWJCB?FCB@@B@BJb@MJA@QFAACIGGIEKAK@IDILAL@LDHHFHBJ?PFJFJLZlAV|@@DDLNh@HVNf@ZtAJ`@FXBJPAHAH?JAlAYLEh@QDAHE\\Wq@RsA\\}@TI@G?I[Ic@]wAK_@KW[}@??AGM_@GUYuAKUEMKY?CAA@OAQGWSaACOy@qDKQIKGM_@gBKa@uA}GOq@CKAK]aBi@yCAQAS?O?Y?U@SKA?B','[{\"km\":0.82,\"min\":1},{\"km\":0.49,\"min\":1},{\"km\":1.17,\"min\":2}]',2.48,3);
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

-- Dump completed on 2026-12-01 10:25:18
