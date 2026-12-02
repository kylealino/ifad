-- VRP: Vehicle Request Portal and Job Order / Repair Request System
-- (IFAD Portal system 3). Tables live in the FODS database (ifad-local),
-- access codes are FODS families 48-54:
--   48 VRP Approval       - 48001 View, 48005 Approve
--   49 VRP Scheduling     - 49001 View, 49003 Update   (scheduling / assignment)
--   50 VRP Service        - 50001 View, 50003 Update   (utilization / service, completion)
--   51 VRP Vehicles, 52 VRP Drivers, 53 VRP Facilities & Equipment,
--   54 VRP Maintenance Records - each x001 View, x002 Add, x003 Update, x004 Delete
-- Submitting and following one's own requests needs no code (everyone signed in).
-- Re-runnable; runs on MariaDB and MySQL 8. Take a backup dump first.

-- 1. Requests (vehicle requests and job orders, one row each)
CREATE TABLE IF NOT EXISTS `tbl_vrp_request` (
  `recid` int(11) NOT NULL AUTO_INCREMENT,
  `request_no` varchar(30) NOT NULL DEFAULT '',
  `request_type` varchar(10) NOT NULL DEFAULT 'vehicle',   -- vehicle | job
  `requested_by` varchar(50) NOT NULL DEFAULT '',          -- username
  `requester_name` varchar(150) NOT NULL DEFAULT '',
  `division` varchar(100) NOT NULL DEFAULT '',
  `section` varchar(100) NOT NULL DEFAULT '',
  `contact_no` varchar(50) NOT NULL DEFAULT '',
  `purpose` text,
  -- vehicle request
  `destination` varchar(250) NOT NULL DEFAULT '',
  `trip_from` datetime DEFAULT NULL,
  `trip_to` datetime DEFAULT NULL,
  `passenger_count` int(11) NOT NULL DEFAULT 0,
  `passengers` text,
  `vehicle_type_pref` varchar(50) NOT NULL DEFAULT '',
  -- job order / repair request
  `job_category` varchar(50) NOT NULL DEFAULT '',
  `location` varchar(250) NOT NULL DEFAULT '',
  `asset_id` int(11) NOT NULL DEFAULT 0,
  `job_vehicle_id` int(11) NOT NULL DEFAULT 0,
  `priority` varchar(10) NOT NULL DEFAULT 'Normal',
  `preferred_date` date DEFAULT NULL,
  -- review and approval (one step)
  `is_pending` int(11) NOT NULL DEFAULT 1,
  `is_approved` int(11) NOT NULL DEFAULT 0,
  `is_disapproved` int(11) NOT NULL DEFAULT 0,
  `approver` varchar(50) NOT NULL DEFAULT '',
  `approver_name` varchar(150) NOT NULL DEFAULT '',
  `approved_at` datetime DEFAULT NULL,
  `remarks` varchar(250) NOT NULL DEFAULT '',
  -- scheduling and assignment
  `is_scheduled` int(11) NOT NULL DEFAULT 0,
  `vehicle_id` int(11) NOT NULL DEFAULT 0,
  `driver_id` int(11) NOT NULL DEFAULT 0,
  `assigned_to` varchar(150) NOT NULL DEFAULT '',
  `schedule_start` datetime DEFAULT NULL,
  `schedule_end` datetime DEFAULT NULL,
  `schedule_notes` varchar(250) NOT NULL DEFAULT '',
  `scheduled_by` varchar(50) NOT NULL DEFAULT '',
  `scheduled_at` datetime DEFAULT NULL,
  -- utilization / service implementation
  `is_started` int(11) NOT NULL DEFAULT 0,
  `actual_start` datetime DEFAULT NULL,
  `actual_end` datetime DEFAULT NULL,
  `odometer_start` int(11) NOT NULL DEFAULT 0,
  `odometer_end` int(11) NOT NULL DEFAULT 0,
  `fuel_liters` decimal(10,2) NOT NULL DEFAULT 0.00,
  `fuel_cost` decimal(25,2) NOT NULL DEFAULT 0.00,
  `work_done` text,
  `materials` text,
  `service_cost` decimal(25,2) NOT NULL DEFAULT 0.00,
  `service_notes` varchar(250) NOT NULL DEFAULT '',
  -- completion and feedback
  `is_completed` int(11) NOT NULL DEFAULT 0,
  `completed_by` varchar(50) NOT NULL DEFAULT '',
  `completed_at` datetime DEFAULT NULL,
  `rating` int(11) NOT NULL DEFAULT 0,
  `feedback` text,
  `feedback_at` datetime DEFAULT NULL,
  -- cancelled by the requester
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- 1b. Feedback reasons picked with the rating (e.g. "On time; Courteous driver"),
--     for databases that got tbl_vrp_request before the column existed
SET @s := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tbl_vrp_request' AND COLUMN_NAME = 'feedback_tags') = 0,
  "ALTER TABLE `tbl_vrp_request` ADD COLUMN `feedback_tags` varchar(500) NOT NULL DEFAULT '' AFTER `rating`", "DO 0");
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

-- 2. Vehicles (the fleet)
CREATE TABLE IF NOT EXISTS `tbl_vrp_vehicle` (
  `recid` int(11) NOT NULL AUTO_INCREMENT,
  `plate_no` varchar(20) NOT NULL DEFAULT '',
  `vehicle_name` varchar(100) NOT NULL DEFAULT '',          -- make / model
  `vehicle_type` varchar(50) NOT NULL DEFAULT '',
  `seats` int(11) NOT NULL DEFAULT 0,
  `fuel_type` varchar(20) NOT NULL DEFAULT '',
  `odometer` int(11) NOT NULL DEFAULT 0,
  `status` varchar(20) NOT NULL DEFAULT 'available',       -- available | maintenance | retired
  `remarks` varchar(250) NOT NULL DEFAULT '',
  `added_by` varchar(50) NOT NULL DEFAULT '',
  `added_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`recid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- 3. Drivers
CREATE TABLE IF NOT EXISTS `tbl_vrp_driver` (
  `recid` int(11) NOT NULL AUTO_INCREMENT,
  `full_name` varchar(150) NOT NULL DEFAULT '',
  `contact_no` varchar(50) NOT NULL DEFAULT '',
  `license_no` varchar(50) NOT NULL DEFAULT '',
  `license_expiry` date DEFAULT NULL,
  `is_active` int(11) NOT NULL DEFAULT 1,
  `added_by` varchar(50) NOT NULL DEFAULT '',
  `added_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`recid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- 4. Facilities and equipment (what job orders are filed on)
CREATE TABLE IF NOT EXISTS `tbl_vrp_asset` (
  `recid` int(11) NOT NULL AUTO_INCREMENT,
  `asset_code` varchar(50) NOT NULL DEFAULT '',
  `asset_name` varchar(150) NOT NULL DEFAULT '',
  `category` varchar(50) NOT NULL DEFAULT '',
  `location` varchar(150) NOT NULL DEFAULT '',
  `is_active` int(11) NOT NULL DEFAULT 1,
  `remarks` varchar(250) NOT NULL DEFAULT '',
  `added_by` varchar(50) NOT NULL DEFAULT '',
  `added_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`recid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- 5. Maintenance records (one per service on a vehicle or an asset; a completed
--    job order on one adds its record here)
CREATE TABLE IF NOT EXISTS `tbl_vrp_maintenance` (
  `recid` int(11) NOT NULL AUTO_INCREMENT,
  `vehicle_id` int(11) NOT NULL DEFAULT 0,
  `asset_id` int(11) NOT NULL DEFAULT 0,
  `request_id` int(11) NOT NULL DEFAULT 0,
  `service_date` date DEFAULT NULL,
  `service_type` varchar(50) NOT NULL DEFAULT '',
  `description` text,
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- 5b. Fuel: each vehicle's fuel efficiency (km per liter), from which a closed trip's
--     liters are worked out (km travelled / km per liter); 0 = not set
SET @s := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tbl_vrp_vehicle' AND COLUMN_NAME = 'km_per_liter') = 0,
  "ALTER TABLE `tbl_vrp_vehicle` ADD COLUMN `km_per_liter` decimal(6,2) NOT NULL DEFAULT 0.00 AFTER `fuel_type`", "DO 0");
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

-- 5c. Files kept with a request (kind 'fuel_receipt': the fuel receipt attached when a
--     trip is closed with a fuel cost), stored under writable/uploads/vrp/<year>/
CREATE TABLE IF NOT EXISTS `tbl_vrp_attachment` (
  `recid` int(11) NOT NULL AUTO_INCREMENT,
  `request_id` int(11) NOT NULL DEFAULT 0,
  `kind` varchar(30) NOT NULL DEFAULT 'fuel_receipt',
  `file_name` varchar(100) NOT NULL DEFAULT '',
  `orig_name` varchar(255) NOT NULL DEFAULT '',
  `mime_type` varchar(150) NOT NULL DEFAULT '',
  `file_size` int(11) NOT NULL DEFAULT 0,
  `is_image` int(11) NOT NULL DEFAULT 0,
  `added_by` varchar(50) NOT NULL DEFAULT '',
  `added_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`recid`),
  KEY `idx_request` (`request_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- 5d. Route for live tracking (set when a vehicle request is scheduled): origin = the
--     office, the places picked on the map, and back to the office if route_return
-- the places the scheduler set: [{name, lat, lng}], the destination last (the office is the origin)
SET @s := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tbl_vrp_request' AND COLUMN_NAME = 'route_points') = 0,
  "ALTER TABLE `tbl_vrp_request` ADD COLUMN `route_points` text NULL", "DO 0");
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;
-- 1 = the trip comes back to the office
SET @s := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tbl_vrp_request' AND COLUMN_NAME = 'route_return') = 0,
  "ALTER TABLE `tbl_vrp_request` ADD COLUMN `route_return` int(11) NOT NULL DEFAULT 1", "DO 0");
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;
-- the road route from OSRM, encoded polyline (precision 5), the whole trip
SET @s := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tbl_vrp_request' AND COLUMN_NAME = 'route_geometry') = 0,
  "ALTER TABLE `tbl_vrp_request` ADD COLUMN `route_geometry` mediumtext NULL", "DO 0");
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;
-- [{km, min}] per leg of that route
SET @s := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tbl_vrp_request' AND COLUMN_NAME = 'route_legs') = 0,
  "ALTER TABLE `tbl_vrp_request` ADD COLUMN `route_legs` text NULL", "DO 0");
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;
SET @s := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tbl_vrp_request' AND COLUMN_NAME = 'route_km') = 0,
  "ALTER TABLE `tbl_vrp_request` ADD COLUMN `route_km` decimal(10,2) NOT NULL DEFAULT 0.00", "DO 0");
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;
SET @s := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tbl_vrp_request' AND COLUMN_NAME = 'route_minutes') = 0,
  "ALTER TABLE `tbl_vrp_request` ADD COLUMN `route_minutes` int(11) NOT NULL DEFAULT 0", "DO 0");
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

-- 5e. Trip log: departures and arrivals recorded by hand (no GPS yet), one row per
--     checkpoint of the route in order (0 = left the office, 1 = arrived at the first
--     place, ...); MyTripLogModel
CREATE TABLE IF NOT EXISTS `tbl_vrp_trip_log` (
  `recid` int(11) NOT NULL AUTO_INCREMENT,
  `request_id` int(11) NOT NULL,
  `checkpoint` int(11) NOT NULL,
  `event` varchar(10) NOT NULL,
  `stop_no` int(11) NOT NULL DEFAULT 0,
  `place_name` varchar(200) NOT NULL DEFAULT '',
  `event_at` datetime NOT NULL,
  `remarks` varchar(250) NOT NULL DEFAULT '',
  `added_by` varchar(100) NOT NULL DEFAULT '',
  `added_at` datetime DEFAULT NULL,
  PRIMARY KEY (`recid`),
  UNIQUE KEY `uq_vrp_trip_log` (`request_id`, `checkpoint`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- 5f. Driver documents for audit (Library > Drivers, Documents tab): the license, NBI /
--     police clearance, medical certificate, ... one file each, with its number and
--     dates; files under writable/uploads/vrp/<year>/ (MyDriversModel::DOC_TYPES)
CREATE TABLE IF NOT EXISTS `tbl_vrp_driver_doc` (
  `recid` int(11) NOT NULL AUTO_INCREMENT,
  `driver_id` int(11) NOT NULL,
  `doc_type` varchar(30) NOT NULL,
  `doc_no` varchar(80) NOT NULL DEFAULT '',
  `issued_on` date DEFAULT NULL,
  `expires_on` date DEFAULT NULL,
  `remarks` varchar(250) NOT NULL DEFAULT '',
  `file_name` varchar(255) NOT NULL,
  `orig_name` varchar(255) NOT NULL DEFAULT '',
  `mime_type` varchar(100) NOT NULL DEFAULT '',
  `file_size` int(11) NOT NULL DEFAULT 0,
  `is_image` int(11) NOT NULL DEFAULT 0,
  `added_by` varchar(100) NOT NULL DEFAULT '',
  `added_at` datetime DEFAULT NULL,
  PRIMARY KEY (`recid`),
  KEY `idx_vrp_driver_doc` (`driver_id`, `doc_type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- 5g. Vehicle documents and stickers (Library > Vehicles, Documents tab): CR, OR, insurance,
--     emission test, ... and the stickers / passes on it (RFID, LTO sticker, gate pass), with
--     their numbers, dates and the fee paid (counted in the Costs tab); a sticker may have
--     no file (file_name ''); MyVehiclesModel::DOC_TYPES
CREATE TABLE IF NOT EXISTS `tbl_vrp_vehicle_doc` (
  `recid` int(11) NOT NULL AUTO_INCREMENT,
  `vehicle_id` int(11) NOT NULL,
  `doc_type` varchar(30) NOT NULL,
  `doc_no` varchar(80) NOT NULL DEFAULT '',
  `issued_on` date DEFAULT NULL,
  `expires_on` date DEFAULT NULL,
  `amount` decimal(25,2) NOT NULL DEFAULT 0.00,
  `remarks` varchar(250) NOT NULL DEFAULT '',
  `file_name` varchar(255) NOT NULL DEFAULT '',
  `orig_name` varchar(255) NOT NULL DEFAULT '',
  `mime_type` varchar(100) NOT NULL DEFAULT '',
  `file_size` int(11) NOT NULL DEFAULT 0,
  `is_image` int(11) NOT NULL DEFAULT 0,
  `added_by` varchar(100) NOT NULL DEFAULT '',
  `added_at` datetime DEFAULT NULL,
  PRIMARY KEY (`recid`),
  KEY `idx_vrp_vehicle_doc` (`vehicle_id`, `doc_type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- 6. Access codes (one family per module; the Library and Maintenance Records
--    are separate modules)
INSERT INTO tbl_access_modules (access_code, access_name, added_by)
SELECT c.access_code, c.access_name, 'SYSTEM'
FROM (
  SELECT '48001' access_code, 'VRP Approval - View' access_name
  UNION ALL SELECT '48005', 'VRP Approval - Approve'
  UNION ALL SELECT '49001', 'VRP Scheduling - View'
  UNION ALL SELECT '49003', 'VRP Scheduling - Update'
  UNION ALL SELECT '50001', 'VRP Service - View'
  UNION ALL SELECT '50003', 'VRP Service - Update'
  UNION ALL SELECT '51001', 'VRP Vehicles - View'
  UNION ALL SELECT '51002', 'VRP Vehicles - Add'
  UNION ALL SELECT '51003', 'VRP Vehicles - Update'
  UNION ALL SELECT '51004', 'VRP Vehicles - Delete'
  UNION ALL SELECT '52001', 'VRP Drivers - View'
  UNION ALL SELECT '52002', 'VRP Drivers - Add'
  UNION ALL SELECT '52003', 'VRP Drivers - Update'
  UNION ALL SELECT '52004', 'VRP Drivers - Delete'
  UNION ALL SELECT '53001', 'VRP Facilities & Equipment - View'
  UNION ALL SELECT '53002', 'VRP Facilities & Equipment - Add'
  UNION ALL SELECT '53003', 'VRP Facilities & Equipment - Update'
  UNION ALL SELECT '53004', 'VRP Facilities & Equipment - Delete'
  UNION ALL SELECT '54001', 'VRP Maintenance Records - View'
  UNION ALL SELECT '54002', 'VRP Maintenance Records - Add'
  UNION ALL SELECT '54003', 'VRP Maintenance Records - Update'
  UNION ALL SELECT '54004', 'VRP Maintenance Records - Delete'
) c
WHERE NOT EXISTS (SELECT 1 FROM tbl_access_modules am WHERE am.access_code = c.access_code);

-- 51 was "VRP Assets" (all four lists) before they became separate modules
UPDATE tbl_access_modules SET access_name = REPLACE(access_name, 'VRP Assets - ', 'VRP Vehicles - ')
WHERE access_code IN ('51001', '51002', '51003', '51004') AND access_name LIKE 'VRP Assets - %';

-- 7a. The Administrator role gets all of them
INSERT INTO tbl_role_access (role_id, access_code, added_by)
SELECT r.recid, c.access_code, 'SYSTEM'
FROM tbl_roles r
CROSS JOIN (SELECT access_code FROM tbl_access_modules WHERE access_code BETWEEN '48000' AND '54999') c
WHERE r.role_name = 'Administrator'
  AND NOT EXISTS (SELECT 1 FROM tbl_role_access x WHERE x.role_id = r.recid AND x.access_code = c.access_code);

-- 7b. Per-user cache (tbl_user_access) for users on the Administrator role.
--     Other roles: tick the VRP modules in User Management > Roles.
INSERT INTO tbl_user_access (username, access_code, is_active, added_by)
SELECT u.username, c.access_code, 1, 'SYSTEM'
FROM myua_user u
CROSS JOIN (SELECT access_code FROM tbl_access_modules WHERE access_code BETWEEN '48000' AND '54999') c
WHERE u.is_active = 1
  AND u.role_id IN (SELECT recid FROM tbl_roles WHERE role_name = 'Administrator')
  AND NOT EXISTS (SELECT 1 FROM tbl_user_access x WHERE x.username = u.username AND x.access_code = c.access_code);
