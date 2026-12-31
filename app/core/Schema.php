<?php
declare(strict_types=1);

final class Schema
{
    private static bool $checked = false;

    // Existing databases keep their data. Only missing columns are added.
    public static function ensure(): void
    {
        if (self::$checked) return;

        $required = [
            'failed_sign_ins' => 'INT UNSIGNED NOT NULL DEFAULT 0',
            'sign_in_locked_until' => 'DATETIME NULL',
            'must_change_password' => 'TINYINT(1) NOT NULL DEFAULT 0',
            'password_version' => 'INT UNSIGNED NOT NULL DEFAULT 0',
        ];
        $columns = array_column(Database::all('SHOW COLUMNS FROM users'), 'Field');
        foreach ($required as $name => $definition) {
            if (in_array($name, $columns, true)) continue;
            try {
                Database::run("ALTER TABLE users ADD COLUMN $name $definition");
            } catch (PDOException $error) {
                // Another sign-in may have added the same column at the same time.
                if (($error->errorInfo[1] ?? null) !== 1060) {
                    throw new BusinessRuleException('The users table needs an update. Ask the Administrator to check the database migrations.');
                }
            }
        }
        self::$checked = true;
    }
}
