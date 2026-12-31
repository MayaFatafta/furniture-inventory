<?php
declare(strict_types=1);

// A session remembers who signed in. The database tells us which permissions that person has now.

final class Auth
{
    public const ADMIN = 'Administrator';
    public const MANAGER = 'Store Manager';
    public const CLERK = 'Stock Clerk';

    private static ?array $user = null;
    private static bool $loaded = false;
    private static bool $timedOut = false;

    /**
     * FR1: verify credentials against the stored hash; inactive accounts are refused.
     * DEF-02: repeated wrong passwords lock the account for an increasing time (LoginThrottle).
     */
    public static function attempt(string $email, string $password): string
    {
        Schema::ensure();
        $account = Database::one(
            'SELECT u.*, r.role_name FROM users u JOIN roles r ON r.role_id = u.role_id WHERE u.email = ?',
            [$email]
        );
        if ($account && ($left = LoginThrottle::remainingSeconds($account)) > 0) {
            // Refused without checking the password, so guessing during a lock learns nothing.
            Audit::log((int)$account['user_id'], 'Sign in', 'signin', (int)$account['user_id'], 'Denied', 'Account temporarily locked');
            return LoginThrottle::message($left);
        }
        if (!$account || !password_verify($password, $account['password_hash'])) {
            if ($account) {
                Audit::log((int)$account['user_id'], 'Sign in', 'signin', (int)$account['user_id'], 'Denied', 'Wrong password');
                $minutes = LoginThrottle::recordFailure((int)$account['user_id']);
                if ($minutes > 0) {
                    return LoginThrottle::message($minutes * 60);
                }
            }
            return 'The email or password is not correct.';
        }
        if ($account['account_status'] !== 'Active') {
            Audit::log((int)$account['user_id'], 'Sign in', 'signin', (int)$account['user_id'], 'Denied', 'Inactive account');
            return 'This account is inactive. Ask the Administrator to reactivate it.';
        }
        LoginThrottle::reset((int)$account['user_id']);
        if (session_status() === PHP_SESSION_ACTIVE) session_regenerate_id(true);
        // also resets the popup dismissal for the new session (FR23); last_seen starts the idle clock (DEF-03)
        $_SESSION = ['uid' => (int)$account['user_id'], 'password_version' => (int)$account['password_version'], 'last_seen' => time()];
        Audit::log((int)$account['user_id'], 'Sign in', 'signin', (int)$account['user_id'], 'Success');
        return '';
    }

    public static function logout(): void
    {
        if ($account = self::user()) {
            Audit::log((int)$account['user_id'], 'Sign out', 'signin', (int)$account['user_id']);
        }
        $_SESSION = [];
        session_regenerate_id(true);
        self::$user = null;
    }

    /**
     * FR20 / FR4: the account and its current role are re-read from the database on every request,
     * so deactivation or a role change takes effect immediately, even in an open session.
     */
    public static function user(): ?array
    {
        if (!self::$loaded) {
            self::$loaded = true;
            $uid = $_SESSION['uid'] ?? null;
            if ($uid && !isset($_SESSION['password_version'])) {
                // Sessions created before this upgrade need a fresh sign-in.
                $_SESSION = [];
                return null;
            }
            if ($uid) {
                $account = Database::one(
                    'SELECT u.user_id, u.full_name, u.email, u.account_status, u.must_change_password, u.password_version, r.role_name
                     FROM users u JOIN roles r ON r.role_id = u.role_id WHERE u.user_id = ?',
                    [$uid]
                );
                // A reset or a change invalidates every session on the previous version.
                if ($account && $account['account_status'] === 'Active'
                    && (int)$account['password_version'] === $_SESSION['password_version']) {
                    if (self::idleExpired($_SESSION['last_seen'] ?? null, time(), Settings::idleTimeoutMinutes())) {
                        self::signOutIdle((int)$account['user_id']);
                    } else {
                        $_SESSION['last_seen'] = time();
                        self::$user = $account;
                    }
                } else {
                    $_SESSION = [];
                }
            }
        }
        return self::$user;
    }

    /**
     * DEF-03 / NFR15: true when the session has been idle for longer than the limit.
     * A session without a recorded last activity (started before this check existed) counts as expired.
     */
    public static function idleExpired(?int $lastSeen, int $now, int $limitMinutes): bool
    {
        return $lastSeen === null || $now - $lastSeen > $limitMinutes * 60;
    }

    private static function signOutIdle(int $userId): void
    {
        $minutes = Settings::idleTimeoutMinutes();
        Audit::log($userId, 'Sign out', 'signin', $userId, 'Success', "Signed out automatically after $minutes min without activity");
        $_SESSION = [];
        if (session_status() === PHP_SESSION_ACTIVE) session_regenerate_id(true);
        self::$timedOut = true;
        flash('err', "You were signed out because there was no activity for $minutes minute" . ($minutes === 1 ? '' : 's') . '. Please sign in again.');
    }

    public static function id(): int
    {
        return (int)(self::user()['user_id'] ?? 0);
    }

    public static function role(): string
    {
        return self::user()['role_name'] ?? '';
    }

    /** Server-side permission check. A denied attempt is audited and changes no business record. */
    public static function requireRole(array $roles, string $action, string $entity = 'page'): void
    {
        $account = self::user();
        if (!$account) {
            if (!self::$timedOut) {
                flash('err', 'Please sign in to continue.');
            }
            redirect('signin');
        }
        if (!in_array($account['role_name'], $roles, true)) {
            Audit::log((int)$account['user_id'], $action, $entity, 0, 'Denied', 'Role ' . $account['role_name'] . ' is not permitted');
            http_response_code(403);
            View::render('shared/denied', ['title' => 'Access denied', 'action' => $action]);
            exit;
        }
    }
}
