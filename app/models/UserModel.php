<?php
declare(strict_types=1);

// Check the role and account details before saving. Historical movements still refer to the same user ID.

/** Users, Roles and Settings component (FR4, FR5). */
final class UserModel
{
    public static function all(): array
    {
        return Database::all('SELECT u.*, r.role_name FROM users u JOIN roles r ON r.role_id = u.role_id ORDER BY u.account_status, r.role_id, u.full_name');
    }

    public static function find(int $id): ?array
    {
        return Database::one('SELECT u.*, r.role_name FROM users u JOIN roles r ON r.role_id = u.role_id WHERE u.user_id = ?', [$id]);
    }

    public static function roles(): array
    {
        return Database::all('SELECT * FROM roles ORDER BY role_id');
    }

    private static function passwordError(string $password): string
    {
        if (mb_strlen($password) < 8 || trim($password) === '') {
            return 'The password must be at least 8 characters.';
        }
        if (strlen($password) > 72 || str_contains($password, chr(0))) {
            return 'Use at most 72 bytes and no null characters.';
        }
        return '';
    }

    // Return an empty string on success. Never put passwords into audit details.
    public static function changePassword(int $id, string $current, string $new, string $confirmation): string
    {
        Schema::ensure();
        return Database::transaction(function (PDO $pdo) use ($id, $current, $new, $confirmation) {
            $account = Database::one('SELECT * FROM users WHERE user_id = ? FOR UPDATE', [$id]);
            if (!$account || $account['account_status'] !== 'Active'
                || (int)$account['password_version'] !== ($_SESSION['password_version'] ?? null)) {
                return 'Your account changed. Sign in again.';
            }

            $error = self::passwordError($new);
            if (LoginThrottle::remainingSeconds($account) > 0) {
                $error = LoginThrottle::message(LoginThrottle::remainingSeconds($account));
            } elseif (str_contains($current, chr(0)) || !password_verify($current, $account['password_hash'])) {
                $minutes = LoginThrottle::recordFailure($id);
                $error = $minutes ? LoginThrottle::message($minutes * 60) : 'The current password is incorrect.';
            } elseif ($new !== $confirmation) {
                $error = 'The new passwords do not match.';
            } elseif ($error === '' && password_verify($new, $account['password_hash'])) {
                $error = 'Choose a different password.';
            }
            if ($error !== '') {
                Audit::log($id, 'Change password', 'user', $id, 'Denied', $error);
                return $error;
            }

            $hash = password_hash($new, PASSWORD_DEFAULT);
            Database::run('UPDATE users SET password_hash = ?, must_change_password = 0,
                          password_version = password_version + 1 WHERE user_id = ?', [$hash, $id]);
            LoginThrottle::reset($id);
            Audit::log($id, 'Change password', 'user', $id, 'Success');
            return '';
        });
    }

    public static function save(?int $id, array $in, int $adminId): int
    {
        $name = trim($in['full_name'] ?? '');
        $email = strtolower(trim($in['email'] ?? ''));
        $roleId = (int)($in['role_id'] ?? 0);
        $status = ($in['account_status'] ?? 'Active') === 'Inactive' ? 'Inactive' : 'Active';
        $password = (string)($in['password'] ?? '');
        if ($name === '' || mb_strlen($name) > 120) {
            throw new BusinessRuleException('Enter the full name.');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new BusinessRuleException('Enter a valid email address.');
        }
        if (!Database::value('SELECT 1 FROM roles WHERE role_id = ?', [$roleId])) {
            throw new BusinessRuleException('Choose one role.');
        }
        if (Database::value('SELECT 1 FROM users WHERE email = ? AND user_id <> ?', [$email, $id ?? 0])) {
            throw new BusinessRuleException('That email is already used by another account.');
        }
        if ($id === $adminId && $password !== '') {
            throw new BusinessRuleException('Use Change password to update your own password.');
        }
        if (!$id || $password !== '') {
            $error = self::passwordError($password);
            if ($error !== '') throw new BusinessRuleException($error);
        }
        if ($id === $adminId && ($status !== 'Active' || $roleId !== 1)) {
            throw new BusinessRuleException('You cannot deactivate your own account or remove your own Administrator role.');
        }

        if ($id) {
            Schema::ensure();
            return Database::transaction(function (PDO $pdo) use ($id, $name, $email, $roleId, $status, $password, $adminId) {
                $old = self::find($id);
                if (!$old) throw new BusinessRuleException('Account not found.');
                Database::run('UPDATE users SET full_name=?, email=?, role_id=?, account_status=? WHERE user_id=?', [$name, $email, $roleId, $status, $id]);
                if ($password !== '') {
                    if (password_verify($password, $old['password_hash'])) {
                        throw new BusinessRuleException('Choose a different temporary password.');
                    }
                    Database::run('UPDATE users SET password_hash=?, must_change_password=1,
                                   password_version=password_version+1 WHERE user_id=?', [password_hash($password, PASSWORD_DEFAULT), $id]);
                    LoginThrottle::reset($id);
                    Audit::log($adminId, 'Reset password', 'user', $id);
                }
                $role = Database::value('SELECT role_name FROM roles WHERE role_id=?', [$roleId]);
                if ($old['role_name'] !== $role) {
                    Audit::log($adminId, 'Change role', 'user', $id, 'Success', "{$old['role_name']} to $role");
                }
                if ($old['account_status'] !== $status) {
                    Audit::log($adminId, $status === 'Active' ? 'Activate user' : 'Deactivate user', 'user', $id, 'Success', $name);
                }
                if ($old['full_name'] !== $name || $old['email'] !== $email) {
                    Audit::log($adminId, 'Update user', 'user', $id, 'Success', $name);
                }
                return $id;
            });
        }
        Database::run('INSERT INTO users (role_id, full_name, email, password_hash, account_status) VALUES (?,?,?,?,?)',
            [$roleId, $name, $email, password_hash($password, PASSWORD_DEFAULT), $status]);
        $newId = Database::lastId();
        Audit::log($adminId, 'Create user', 'user', $newId, 'Success', $name);
        return $newId;
    }

    /** Only an inactive account that was never used can be deleted; others keep their history. */
    public static function delete(int $id, int $adminId): void
    {
        $account = self::find($id);
        if (!$account || $account['account_status'] !== 'Inactive') {
            throw new BusinessRuleException('Only inactive accounts can be deleted.');
        }
        $used = Database::value(
            'SELECT (SELECT COUNT(*) FROM stock_movements WHERE recorded_by_user_id=?) + (SELECT COUNT(*) FROM physical_counts WHERE submitted_by_user_id=?)
                  + (SELECT COUNT(*) FROM adjustment_requests WHERE requested_by_user_id=? OR reviewed_by_user_id=?)
                  + (SELECT COUNT(*) FROM count_decisions WHERE reviewed_by_user_id=?) + (SELECT COUNT(*) FROM audit_records WHERE user_id=?)
                  + (SELECT COUNT(*) FROM application_settings WHERE updated_by_user_id=?)',
            [$id, $id, $id, $id, $id, $id, $id]
        );
        if ($used) {
            throw new BusinessRuleException('This account has history, so it stays deactivated instead of being deleted.');
        }
        Database::run('DELETE FROM users WHERE user_id = ?', [$id]);
        Audit::log($adminId, 'Delete user', 'user', $id, 'Success', $account['full_name']);
    }
}
