-- QMIS (IFAD Portal system 4, Quality Management Information System): the QMS
-- document register, starting with the Quality Manual (12/01/2026). Re-runnable;
-- runs on MariaDB and MySQL 8. Take a backup dump first.
--
-- A document (tbl_qms_document) is one controlled document of a manual: its code
-- (type, office, section no., subject no.), section and subject. Each approved
-- version of it is a revision (tbl_qms_document_rev): revision no., effectivity
-- date, why it was made, page count, prepared / approved by, with its own files
-- (tbl_qms_document_file). A new revision becomes the current one; the earlier
-- revisions and their files stay, so every past version can still be opened.
-- Who opened a document, and when first / last, is in tbl_qms_document_seen.

-- 1. Documents (doc_type: QM = Quality Manual; PM, WI, FM later)
CREATE TABLE IF NOT EXISTS `tbl_qms_document` (
  `recid` int(11) NOT NULL AUTO_INCREMENT,
  `doc_type` varchar(10) NOT NULL,
  `office` varchar(50) NOT NULL DEFAULT '',
  `section_no` varchar(10) NOT NULL DEFAULT '',
  `subject_no` varchar(10) NOT NULL DEFAULT '',
  `doc_code` varchar(100) NOT NULL DEFAULT '',
  `section` varchar(150) NOT NULL DEFAULT '',
  `subject` varchar(250) NOT NULL DEFAULT '',
  `current_rev_id` int(11) NOT NULL DEFAULT 0,
  `added_by` varchar(50) NOT NULL DEFAULT '',
  `added_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`recid`),
  UNIQUE KEY `uq_qms_document_code` (`doc_type`, `doc_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- 2. Revisions (one row per version; is_current = 1 on the one in effect)
CREATE TABLE IF NOT EXISTS `tbl_qms_document_rev` (
  `recid` int(11) NOT NULL AUTO_INCREMENT,
  `document_id` int(11) NOT NULL,
  `revision_no` int(11) NOT NULL DEFAULT 0,
  `effectivity_date` date DEFAULT NULL,
  `request_status` varchar(20) NOT NULL DEFAULT 'New',          -- New | Revision
  `entry_type` varchar(30) NOT NULL DEFAULT 'Manual Entry',      -- Manual Entry (Document Change Request later)
  `revision_status` varchar(20) NOT NULL DEFAULT 'Approved',
  `reason` text,
  `details` text,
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
  KEY `idx_qms_rev_document` (`document_id`, `is_current`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- 3. Files of each revision, under writable/uploads/qmis/<year>/
CREATE TABLE IF NOT EXISTS `tbl_qms_document_file` (
  `recid` int(11) NOT NULL AUTO_INCREMENT,
  `document_id` int(11) NOT NULL,
  `rev_id` int(11) NOT NULL,
  `file_name` varchar(255) NOT NULL,
  `orig_name` varchar(255) NOT NULL DEFAULT '',
  `mime_type` varchar(100) NOT NULL DEFAULT '',
  `file_size` int(11) NOT NULL DEFAULT 0,
  `added_by` varchar(50) NOT NULL DEFAULT '',
  `added_at` datetime DEFAULT NULL,
  PRIMARY KEY (`recid`),
  KEY `idx_qms_file_rev` (`rev_id`),
  KEY `idx_qms_file_document` (`document_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- 4. Seen by: one row per reader and document
CREATE TABLE IF NOT EXISTS `tbl_qms_document_seen` (
  `recid` int(11) NOT NULL AUTO_INCREMENT,
  `document_id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `first_seen` datetime DEFAULT NULL,
  `last_seen` datetime DEFAULT NULL,
  `times` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`recid`),
  UNIQUE KEY `uq_qms_seen` (`document_id`, `username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- 5. Access codes: 55 QMIS Quality Manual (document control). Everyone signed in
--    reads the manuals; these add, revise / update and delete documents.
INSERT INTO tbl_access_modules (access_code, access_name, added_by)
SELECT c.access_code, c.access_name, 'SYSTEM'
FROM (
  SELECT '55002' access_code, 'QMIS Quality Manual - Add' access_name
  UNION ALL SELECT '55003', 'QMIS Quality Manual - Update'
  UNION ALL SELECT '55004', 'QMIS Quality Manual - Delete'
) c
WHERE NOT EXISTS (SELECT 1 FROM tbl_access_modules am WHERE am.access_code = c.access_code);

-- 6a. The Administrator role gets them
INSERT INTO tbl_role_access (role_id, access_code, added_by)
SELECT r.recid, c.access_code, 'SYSTEM'
FROM tbl_roles r
CROSS JOIN (SELECT access_code FROM tbl_access_modules WHERE access_code BETWEEN '55000' AND '55999') c
WHERE r.role_name = 'Administrator'
  AND NOT EXISTS (SELECT 1 FROM tbl_role_access x WHERE x.role_id = r.recid AND x.access_code = c.access_code);

-- 6b. Per-user cache (tbl_user_access) for users on the Administrator role.
--     Other roles: tick "QMIS Quality Manual" in User Management > Roles.
INSERT INTO tbl_user_access (username, access_code, is_active, added_by)
SELECT u.username, c.access_code, 1, 'SYSTEM'
FROM myua_user u
CROSS JOIN (SELECT access_code FROM tbl_access_modules WHERE access_code BETWEEN '55000' AND '55999') c
WHERE u.is_active = 1
  AND u.role_id IN (SELECT recid FROM tbl_roles WHERE role_name = 'Administrator')
  AND NOT EXISTS (SELECT 1 FROM tbl_user_access x WHERE x.username = u.username AND x.access_code = c.access_code);
