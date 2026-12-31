-- Run once on an existing database before upgrading if the application cannot ALTER tables.
-- The application also detects missing columns at sign-in. Do not import schema.sql to upgrade.
ALTER TABLE users
    ADD COLUMN must_change_password TINYINT(1) NOT NULL DEFAULT 0,
    ADD COLUMN password_version INT UNSIGNED NOT NULL DEFAULT 0;
