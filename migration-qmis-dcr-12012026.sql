-- QMIS (IFAD Portal system 4): Document Change Requests (qmis/mydcr).
-- A request to add a document to one of the QMS registers (New) or to revise one
-- (Revision); once approved it is written into the register (the document, or its new
-- revision, with the request's files). Run on the FODS database after
-- migration-qmis-pm-12012026.sql. Re-runnable; MariaDB and MySQL 8.

-- 1. The requests
CREATE TABLE IF NOT EXISTS `tbl_qms_dcr` (
  `recid` int(11) NOT NULL AUTO_INCREMENT,
  `dcr_no` varchar(20) NOT NULL DEFAULT '',
  `type_key` varchar(5) NOT NULL DEFAULT '',
  `doc_type` varchar(10) NOT NULL DEFAULT '',
  `request_type` varchar(10) NOT NULL DEFAULT 'New',
  `document_id` int(11) NOT NULL DEFAULT 0,
  `custom_code` int(11) NOT NULL DEFAULT 0,
  `office` varchar(50) NOT NULL DEFAULT '',
  `unit` varchar(30) NOT NULL DEFAULT '',
  `section_no` varchar(10) NOT NULL DEFAULT '',
  `subject_no` varchar(10) NOT NULL DEFAULT '',
  `series_no` varchar(10) NOT NULL DEFAULT '',
  `doc_code` varchar(100) NOT NULL DEFAULT '',
  `section` varchar(150) NOT NULL DEFAULT '',
  `subject` varchar(250) NOT NULL DEFAULT '',
  `effectivity_date` date DEFAULT NULL,
  `revision_no` int(11) NOT NULL DEFAULT 0,
  `reason` text,
  `details` text,
  `page_count` int(11) NOT NULL DEFAULT 0,
  `remarks` varchar(250) NOT NULL DEFAULT '',
  `prepared_by` varchar(150) NOT NULL DEFAULT '',
  `prepared_division` varchar(150) NOT NULL DEFAULT '',
  `prepared_designation` varchar(150) NOT NULL DEFAULT '',
  `prepared_at` datetime DEFAULT NULL,
  `is_pending` int(11) NOT NULL DEFAULT 1,
  `is_approved` int(11) NOT NULL DEFAULT 0,
  `is_disapproved` int(11) NOT NULL DEFAULT 0,
  `approver` varchar(50) NOT NULL DEFAULT '',
  `approver_name` varchar(150) NOT NULL DEFAULT '',
  `approver_division` varchar(150) NOT NULL DEFAULT '',
  `approver_designation` varchar(150) NOT NULL DEFAULT '',
  `decided_at` datetime DEFAULT NULL,
  `decision_remarks` varchar(250) NOT NULL DEFAULT '',
  `rev_id` int(11) NOT NULL DEFAULT 0,
  `requested_by` varchar(50) NOT NULL DEFAULT '',
  `added_by` varchar(50) NOT NULL DEFAULT '',
  `added_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`recid`),
  KEY `idx_qms_dcr_status` (`is_pending`, `is_approved`, `is_disapproved`),
  KEY `idx_qms_dcr_by` (`requested_by`),
  KEY `idx_qms_dcr_document` (`document_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- 2. Their files, under writable/uploads/qmis/<year>/ (copied into the register on approval)
CREATE TABLE IF NOT EXISTS `tbl_qms_dcr_file` (
  `recid` int(11) NOT NULL AUTO_INCREMENT,
  `dcr_id` int(11) NOT NULL,
  `file_name` varchar(255) NOT NULL DEFAULT '',
  `orig_name` varchar(255) NOT NULL DEFAULT '',
  `mime_type` varchar(100) NOT NULL DEFAULT '',
  `file_size` int(11) NOT NULL DEFAULT 0,
  `added_by` varchar(50) NOT NULL DEFAULT '',
  `added_at` datetime DEFAULT NULL,
  PRIMARY KEY (`recid`),
  KEY `idx_qms_dcr_file` (`dcr_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- 3. Comments on a request
CREATE TABLE IF NOT EXISTS `tbl_qms_dcr_comment` (
  `recid` int(11) NOT NULL AUTO_INCREMENT,
  `dcr_id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL DEFAULT '',
  `full_name` varchar(150) NOT NULL DEFAULT '',
  `body` text,
  `added_at` datetime DEFAULT NULL,
  PRIMARY KEY (`recid`),
  KEY `idx_qms_dcr_comment` (`dcr_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- 4. Who opened a request (first / last time, how often)
CREATE TABLE IF NOT EXISTS `tbl_qms_dcr_seen` (
  `recid` int(11) NOT NULL AUTO_INCREMENT,
  `dcr_id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL DEFAULT '',
  `first_seen` datetime DEFAULT NULL,
  `last_seen` datetime DEFAULT NULL,
  `times` int(11) NOT NULL DEFAULT 1,
  PRIMARY KEY (`recid`),
  UNIQUE KEY `uq_qms_dcr_seen` (`dcr_id`, `username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- 5. Access codes: 64 QMIS Document Change Requests. Everyone signed in files requests and
--    follows their own; View lists everyone's, Approve decides them (an approval family:
--    View and Approve only).
INSERT INTO tbl_access_modules (access_code, access_name, added_by)
SELECT c.access_code, c.access_name, 'SYSTEM'
FROM (
  SELECT '64001' access_code, 'QMIS Document Change Requests - View' access_name
  UNION ALL SELECT '64005', 'QMIS Document Change Requests - Approve'
) c
WHERE NOT EXISTS (SELECT 1 FROM tbl_access_modules am WHERE am.access_code = c.access_code);

-- 5a. The Administrator role gets them
INSERT INTO tbl_role_access (role_id, access_code, added_by)
SELECT r.recid, c.access_code, 'SYSTEM'
FROM tbl_roles r
CROSS JOIN (SELECT access_code FROM tbl_access_modules WHERE access_code BETWEEN '64000' AND '64999') c
WHERE r.role_name = 'Administrator'
  AND NOT EXISTS (SELECT 1 FROM tbl_role_access x WHERE x.role_id = r.recid AND x.access_code = c.access_code);

-- 5b. Per-user cache (tbl_user_access) for users on the Administrator role.
--     Other roles: tick "QMIS Document Change Requests" in User Management > Roles.
INSERT INTO tbl_user_access (username, access_code, is_active, added_by)
SELECT u.username, c.access_code, 1, 'SYSTEM'
FROM myua_user u
CROSS JOIN (SELECT access_code FROM tbl_access_modules WHERE access_code BETWEEN '64000' AND '64999') c
WHERE u.is_active = 1
  AND u.role_id IN (SELECT recid FROM tbl_roles WHERE role_name = 'Administrator')
  AND NOT EXISTS (SELECT 1 FROM tbl_user_access x WHERE x.username = u.username AND x.access_code = c.access_code);
