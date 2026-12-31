<?php
declare(strict_types=1);

// Check that the database has the fields required by the application.

/**
 * Brings an older database up to the current structure, so updating the code without running
 * the migration script does not break sign-in. Only adds what is missing; never removes data.
 * Same change as database/migrations/2026-12-13_def02_def03_signin_lock_idle_timeout.sql.
 */
final class Schema
{
    private static bool $checked = false;

    public static function ensure(): void
    {
        if (self::$checked) return;
        self::$checked = true;
        if (Database::value("SHOW COLUMNS FROM users LIKE 'sign_in_locked_until'")) return;
        try {
            Database::pdo()->exec(
                'ALTER TABLE users
                   ADD COLUMN IF NOT EXISTS failed_sign_ins INT UNSIGNED NOT NULL DEFAULT 0 AFTER account_status,
                   ADD COLUMN IF NOT EXISTS sign_in_locked_until DATETIME NULL AFTER failed_sign_ins'
            );
        } catch (PDOException $ex) {
            error_log((string)$ex);
            throw new BusinessRuleException('The database needs the 13 December 2026 update. Ask the Administrator to run '
                . 'database\\migrations\\2026-12-13_def02_def03_signin_lock_idle_timeout.sql (see the README).');
        }
    }
}
