<?php
declare(strict_types=1);

// Count unsuccessful sign-ins and apply a temporary lock when the configured limit is reached.

/**
 * DEF-02 / NFR14: account-level sign-in throttling.
 *
 * The first FREE_ATTEMPTS wrong passwords in a row are only refused. Each further wrong password
 * locks the account for an increasing time (1, 2, 4, 8 minutes, then 15 minutes at most).
 * The lock is always temporary, so the only Administrator can never be locked out for good,
 * and another Administrator can clear it early from the accounts page. While locked, sign-in is
 * refused without checking the password, and those refusals do not lengthen the lock.
 * A successful sign-in resets the counter. Each lock writes an alert to the Administrator's audit.
 */
final class LoginThrottle
{
    public const FREE_ATTEMPTS = 4;
    public const FIRST_LOCK_MINUTES = 1;
    public const MAX_LOCK_MINUTES = 15;
    public const ALERT_ACTION = 'Sign-in lock alert';

    /** Minutes of lock that the given number of consecutive failures earns (0 = no lock). */
    public static function lockMinutes(int $failures): int
    {
        if ($failures <= self::FREE_ATTEMPTS) {
            return 0;
        }
        $step = min($failures - self::FREE_ATTEMPTS - 1, 10);
        return min(self::FIRST_LOCK_MINUTES * (2 ** $step), self::MAX_LOCK_MINUTES);
    }

    /** Seconds the account is still locked for at $now (0 when not locked). */
    public static function remainingSeconds(array $user, ?int $now = null): int
    {
        $until = $user['sign_in_locked_until'] ?? null;
        if (!$until) {
            return 0;
        }
        $left = (new DateTime($until, new DateTimeZone('UTC')))->getTimestamp() - ($now ?? time());
        return max(0, $left);
    }

    /** Record one wrong password; returns the lock length in minutes that it caused (0 = none). */
    public static function recordFailure(int $userId, ?int $now = null): int
    {
        $now ??= time();
        Schema::ensure();
        Database::run('UPDATE users SET failed_sign_ins = failed_sign_ins + 1 WHERE user_id = ?', [$userId]);
        $failures = (int)Database::value('SELECT failed_sign_ins FROM users WHERE user_id = ?', [$userId]);
        $minutes = self::lockMinutes($failures);
        if ($minutes > 0) {
            Database::run('UPDATE users SET sign_in_locked_until = ? WHERE user_id = ?',
                [gmdate('Y-m-d H:i:s', $now + $minutes * 60), $userId]);
            Audit::log($userId, self::ALERT_ACTION, 'signin', $userId, 'Denied',
                "Account locked for $minutes min after $failures wrong passwords in a row");
        }
        return $minutes;
    }

    public static function reset(int $userId): void
    {
        Schema::ensure();
        Database::run('UPDATE users SET failed_sign_ins = 0, sign_in_locked_until = NULL WHERE user_id = ?', [$userId]);
    }

    /** Administrator clears a lock early. */
    public static function unlock(int $userId, int $adminId): void
    {
        $u = UserModel::find($userId);
        if (!$u) {
            throw new BusinessRuleException('That account no longer exists.');
        }
        self::reset($userId);
        Audit::log($adminId, 'Clear sign-in lock', 'user', $userId, 'Success', $u['full_name']);
    }

    public static function message(int $seconds): string
    {
        $min = max(1, (int)ceil($seconds / 60));
        return "Too many wrong passwords. This account is locked for $min more minute" . ($min === 1 ? '' : 's')
            . '. Try again later or ask the Administrator to clear the lock.';
    }

    /** Lock alerts for the Administrator's dashboard (most recent first). */
    public static function recentAlerts(int $days = 7): array
    {
        return Database::all(
            'SELECT a.*, u.full_name, u.email FROM audit_records a JOIN users u ON u.user_id = a.user_id
             WHERE a.action = ? AND a.recorded_at >= ? ORDER BY a.recorded_at DESC, a.audit_id DESC LIMIT 20',
            [self::ALERT_ACTION, gmdate('Y-m-d H:i:s', time() - $days * 86400)]
        );
    }
}
