<?php
declare(strict_types=1);

// Read shared shop settings once and use them for the rest of this request.

final class Settings
{
    private static ?array $cache = null;

    public static function all(): array
    {
        if (self::$cache === null) {
            self::$cache = [];
            foreach (Database::all('SELECT setting_name, setting_value FROM application_settings') as $setting) {
                self::$cache[$setting['setting_name']] = $setting['setting_value'];
            }
        }
        return self::$cache;
    }

    public static function get(string $name, string $default = ''): string
    {
        return self::all()[$name] ?? $default;
    }

    public static function timeZone(): string
    {
        $tz = self::get('report_time_zone', 'UTC');
        // Validate each zone once per request, even for a multi-thousand-row report.
        static $validated = [];
        return $validated[$tz] ??= (in_array($tz, DateTimeZone::listIdentifiers(), true) ? $tz : 'UTC');
    }

    public static function businessName(): string
    {
        return self::get('business_name', 'Furniture Co.');
    }

    public const IDLE_DEFAULT = 30;
    public const IDLE_MIN = 5;
    public const IDLE_MAX = 480;

    /** DEF-03: minutes without activity before a session is signed out (Administrator setting). */
    public static function idleTimeoutMinutes(): int
    {
        $v = whole_number(self::get('idle_timeout_minutes', (string)self::IDLE_DEFAULT));
        return ($v === null || $v < 1 || $v > self::IDLE_MAX) ? self::IDLE_DEFAULT : $v;
    }

    public static function set(string $name, string $value, int $userId): void
    {
        Database::run(
            'INSERT INTO application_settings (setting_name, setting_value, updated_by_user_id, updated_at)
             VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value),
             updated_by_user_id = VALUES(updated_by_user_id), updated_at = VALUES(updated_at)',
            [$name, $value, $userId, now_utc()]
        );
        self::$cache = null;
    }
}
