-- Migration for an EXISTING furniture_inventory database (keeps all data).
-- Adds DEF-02 sign-in lock columns and the DEF-03 idle sign-out setting.
-- New installs do not need this: database/schema.sql already contains both.
-- Safe to run more than once (MariaDB 10.4+ / XAMPP).
--
--   C:\xampp2\mysql\bin\mysql.exe -u root furniture_inventory < database\migrations\2026-12-13_def02_def03_signin_lock_idle_timeout.sql
--
-- Take a backup first (scripts\backup.bat).

USE furniture_inventory;

ALTER TABLE users
  ADD COLUMN IF NOT EXISTS failed_sign_ins INT UNSIGNED NOT NULL DEFAULT 0 AFTER account_status,
  ADD COLUMN IF NOT EXISTS sign_in_locked_until DATETIME NULL AFTER failed_sign_ins;

-- Default 30 minutes, recorded as set by the first Administrator account.
INSERT IGNORE INTO application_settings (setting_name, setting_value, updated_by_user_id, updated_at)
SELECT 'idle_timeout_minutes', '30', MIN(u.user_id), UTC_TIMESTAMP()
FROM users u JOIN roles r ON r.role_id = u.role_id WHERE r.role_name = 'Administrator';
