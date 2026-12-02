-- QMIS (IFAD Portal system 4): the Work Instructions Manual (qmis/mymanual?type=wi).
-- Run on the FODS database after migration-qmis-pm-12012026.sql (which adds the functional
-- unit and series no. it uses too). Re-runnable; MariaDB and MySQL 8.

-- 1. Access codes: 57 QMIS Work Instructions Manual (document control). Reading is open to
--    everyone signed in, so there is no View code.
INSERT INTO tbl_access_modules (access_code, access_name, added_by)
SELECT c.access_code, c.access_name, 'SYSTEM'
FROM (
  SELECT '57002' access_code, 'QMIS Work Instructions Manual - Add' access_name
  UNION ALL SELECT '57003', 'QMIS Work Instructions Manual - Update'
  UNION ALL SELECT '57004', 'QMIS Work Instructions Manual - Delete'
) c
WHERE NOT EXISTS (SELECT 1 FROM tbl_access_modules am WHERE am.access_code = c.access_code);

-- 1a. The Administrator role gets them
INSERT INTO tbl_role_access (role_id, access_code, added_by)
SELECT r.recid, c.access_code, 'SYSTEM'
FROM tbl_roles r
CROSS JOIN (SELECT access_code FROM tbl_access_modules WHERE access_code BETWEEN '57000' AND '57999') c
WHERE r.role_name = 'Administrator'
  AND NOT EXISTS (SELECT 1 FROM tbl_role_access x WHERE x.role_id = r.recid AND x.access_code = c.access_code);

-- 1b. Per-user cache (tbl_user_access) for users on the Administrator role.
--     Other roles: tick "QMIS Work Instructions Manual" in User Management > Roles.
INSERT INTO tbl_user_access (username, access_code, is_active, added_by)
SELECT u.username, c.access_code, 1, 'SYSTEM'
FROM myua_user u
CROSS JOIN (SELECT access_code FROM tbl_access_modules WHERE access_code BETWEEN '57000' AND '57999') c
WHERE u.is_active = 1
  AND u.role_id IN (SELECT recid FROM tbl_roles WHERE role_name = 'Administrator')
  AND NOT EXISTS (SELECT 1 FROM tbl_user_access x WHERE x.username = u.username AND x.access_code = c.access_code);
