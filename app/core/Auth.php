<?php
declare(strict_types=1);

final class Auth
{
    public const ADMIN = 'Administrator';
    public const MANAGER = 'Store Manager';
    public const CLERK = 'Stock Clerk';

    private static ?array $user = null;
    private static bool $loaded = false;

    /** FR1: verify credentials against the stored hash; inactive accounts are refused. */
    public static function attempt(string $email, string $password): string
    {
        $u = Database::one(
            'SELECT u.*, r.role_name FROM users u JOIN roles r ON r.role_id = u.role_id WHERE u.email = ?',
            [$email]
        );
        if (!$u || !password_verify($password, $u['password_hash'])) {
            if ($u) Audit::log((int)$u['user_id'], 'Sign in', 'signin', (int)$u['user_id'], 'Denied', 'Wrong password');
            return 'The email or password is not correct.';
        }
        if ($u['account_status'] !== 'Active') {
            Audit::log((int)$u['user_id'], 'Sign in', 'signin', (int)$u['user_id'], 'Denied', 'Inactive account');
            return 'This account is inactive. Ask the Administrator to reactivate it.';
        }
        session_regenerate_id(true);
        $_SESSION = ['uid' => (int)$u['user_id']]; // also resets the popup dismissal for the new session (FR23)
        Audit::log((int)$u['user_id'], 'Sign in', 'signin', (int)$u['user_id'], 'Success');
        return '';
    }

    public static function logout(): void
    {
        if ($u = self::user()) {
            Audit::log((int)$u['user_id'], 'Sign out', 'signin', (int)$u['user_id']);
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
            if ($uid) {
                $u = Database::one(
                    'SELECT u.user_id, u.full_name, u.email, u.account_status, r.role_name
                     FROM users u JOIN roles r ON r.role_id = u.role_id WHERE u.user_id = ?',
                    [$uid]
                );
                if ($u && $u['account_status'] === 'Active') {
                    self::$user = $u;
                } else {
                    $_SESSION = [];
                }
            }
        }
        return self::$user;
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
        $u = self::user();
        if (!$u) {
            flash('err', 'Please sign in to continue.');
            redirect('signin');
        }
        if (!in_array($u['role_name'], $roles, true)) {
            Audit::log((int)$u['user_id'], $action, $entity, 0, 'Denied', 'Role ' . $u['role_name'] . ' is not permitted');
            http_response_code(403);
            View::render('shared/denied', ['title' => 'Access denied', 'action' => $action]);
            exit;
        }
    }
}
