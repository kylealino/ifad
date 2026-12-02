-- QMIS (IFAD Portal system 4): the Procedures Manual (qmis/mymanual?type=pm).
-- Run on the FODS database after migration-qmis-12012026.sql. Re-runnable; MariaDB and MySQL 8.

-- 1. Its document code can carry a functional unit and a series no.
--    (PM-FAD-MS 07-01: division FAD, functional unit MS, clause 07, sub-clause 01)
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tbl_qms_document' AND COLUMN_NAME = 'unit');
SET @s := IF(@c = 0, 'ALTER TABLE tbl_qms_document ADD COLUMN `unit` varchar(30) NOT NULL DEFAULT '''' AFTER `office`', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tbl_qms_document' AND COLUMN_NAME = 'series_no');
SET @s := IF(@c = 0, 'ALTER TABLE tbl_qms_document ADD COLUMN `series_no` varchar(10) NOT NULL DEFAULT '''' AFTER `subject_no`', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

-- 2. Access codes: 56 QMIS Procedures Manual (document control). Reading is open to
--    everyone signed in, so there is no View code.
INSERT INTO tbl_access_modules (access_code, access_name, added_by)
SELECT c.access_code, c.access_name, 'SYSTEM'
FROM (
  SELECT '56002' access_code, 'QMIS Procedures Manual - Add' access_name
  UNION ALL SELECT '56003', 'QMIS Procedures Manual - Update'
  UNION ALL SELECT '56004', 'QMIS Procedures Manual - Delete'
) c
WHERE NOT EXISTS (SELECT 1 FROM tbl_access_modules am WHERE am.access_code = c.access_code);

-- 2a. The Administrator role gets them
INSERT INTO tbl_role_access (role_id, access_code, added_by)
SELECT r.recid, c.access_code, 'SYSTEM'
FROM tbl_roles r
CROSS JOIN (SELECT access_code FROM tbl_access_modules WHERE access_code BETWEEN '56000' AND '56999') c
WHERE r.role_name = 'Administrator'
  AND NOT EXISTS (SELECT 1 FROM tbl_role_access x WHERE x.role_id = r.recid AND x.access_code = c.access_code);

-- 2b. Per-user cache (tbl_user_access) for users on the Administrator role.
--     Other roles: tick "QMIS Procedures Manual" in User Management > Roles.
INSERT INTO tbl_user_access (username, access_code, is_active, added_by)
SELECT u.username, c.access_code, 1, 'SYSTEM'
FROM myua_user u
CROSS JOIN (SELECT access_code FROM tbl_access_modules WHERE access_code BETWEEN '56000' AND '56999') c
WHERE u.is_active = 1
  AND u.role_id IN (SELECT recid FROM tbl_roles WHERE role_name = 'Administrator')
  AND NOT EXISTS (SELECT 1 FROM tbl_user_access x WHERE x.username = u.username AND x.access_code = c.access_code);
