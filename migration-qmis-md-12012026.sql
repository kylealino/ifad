-- QMIS (IFAD Portal system 4): the Mandate (qmis/mymanual?type=md; code M-ISO9001:2015).
-- Run on the FODS database after migration-qmis-pm-12012026.sql (which adds the functional
-- unit column on its form). Re-runnable; MariaDB and MySQL 8.

-- 1. Access codes: 61 QMIS Mandate (document control). Reading is open to
--    everyone signed in, so there is no View code.
INSERT INTO tbl_access_modules (access_code, access_name, added_by)
SELECT c.access_code, c.access_name, 'SYSTEM'
FROM (
  SELECT '61002' access_code, 'QMIS Mandate - Add' access_name
  UNION ALL SELECT '61003', 'QMIS Mandate - Update'
  UNION ALL SELECT '61004', 'QMIS Mandate - Delete'
) c
WHERE NOT EXISTS (SELECT 1 FROM tbl_access_modules am WHERE am.access_code = c.access_code);

-- 1a. The Administrator role gets them
INSERT INTO tbl_role_access (role_id, access_code, added_by)
SELECT r.recid, c.access_code, 'SYSTEM'
FROM tbl_roles r
CROSS JOIN (SELECT access_code FROM tbl_access_modules WHERE access_code BETWEEN '61000' AND '61999') c
WHERE r.role_name = 'Administrator'
  AND NOT EXISTS (SELECT 1 FROM tbl_role_access x WHERE x.role_id = r.recid AND x.access_code = c.access_code);

-- 1b. Per-user cache (tbl_user_access) for users on the Administrator role.
--     Other roles: tick "QMIS Mandate" in User Management > Roles.
INSERT INTO tbl_user_access (username, access_code, is_active, added_by)
SELECT u.username, c.access_code, 1, 'SYSTEM'
FROM myua_user u
CROSS JOIN (SELECT access_code FROM tbl_access_modules WHERE access_code BETWEEN '61000' AND '61999') c
WHERE u.is_active = 1
  AND u.role_id IN (SELECT recid FROM tbl_roles WHERE role_name = 'Administrator')
  AND NOT EXISTS (SELECT 1 FROM tbl_user_access x WHERE x.username = u.username AND x.access_code = c.access_code);
