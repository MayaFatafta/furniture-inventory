<?php
declare(strict_types=1);

// Collect form values here. UserModel and Settings save the account or setting.

final class AdminController
{
    public static function accounts(): void
    {
        if (is_post() && post('do') === 'delete') {
            UserModel::delete((int)post('id'), Auth::id());
            flash('ok', 'Account deleted.');
            redirect('accounts');
        }
        if (is_post() && post('do') === 'unlock') {
            LoginThrottle::unlock((int)post('id'), Auth::id());
            flash('ok', 'Sign-in lock cleared. The user can sign in again now.');
            redirect('accounts');
        }
        if (is_post() && in_array(post('do'), ['activate', 'deactivate'], true)) {
            $u = UserModel::find((int)post('id'));
            UserModel::save((int)$u['user_id'], ['full_name' => $u['full_name'], 'email' => $u['email'], 'role_id' => $u['role_id'],
                'account_status' => post('do') === 'activate' ? 'Active' : 'Inactive'], Auth::id());
            flash('ok', post('do') === 'activate' ? 'Account activated.' : 'Account deactivated. Any open session is ended on its next request.');
            redirect('accounts');
        }
        View::render('admin/accounts', ['title' => 'Administration', 'rows' => UserModel::all()]);
    }

    public static function editUser(): void
    {
        $id = (int)query('id') ?: null;
        $u = $id ? UserModel::find($id) : null;
        if (is_post()) {
            $in = ['full_name' => post('full_name'), 'email' => post('email'), 'role_id' => post('role_id'),
                   'account_status' => post('account_status'), 'password' => (string)($_POST['password'] ?? '')];
            try {
                UserModel::save($id, $in, Auth::id());
                flash('ok', $id ? 'Account updated.' : 'Account created.');
                redirect('accounts');
            } catch (BusinessRuleException $ex) {
                flash('err', $ex->getMessage());
                $u = array_merge($u ?? [], $in);
            }
        }
        View::render('admin/user_edit', ['title' => 'Administration', 'u' => $u, 'id' => $id, 'roles' => UserModel::roles()]);
    }

    private static function denySetting(string $message): void
    {
        // Record the reason without saving the value that was typed.
        Audit::log(Auth::id(), 'Change setting', 'setting', 0, 'Denied', 'Validation failed. ' . $message);
        throw new BusinessRuleException($message);
    }

    public static function settings(): void
    {
        if (is_post()) {
            $name = post('business_name');
            $tz = post('report_time_zone');
            $age = whole_number(post('review_age_days'));
            $idle = whole_number(post('idle_timeout_minutes'));
            // Check every rule before saving any changes. Stop at the first invalid field.
            if ($name === '' || mb_strlen($name) > 100) {
                self::denySetting('Enter a business display name of up to 100 characters.');
            }
            if (!in_array($tz, DateTimeZone::listIdentifiers(), true)) {
                self::denySetting('Choose a valid time zone.');
            }
            if ($age === null || $age < 1 || $age > 60) {
                self::denySetting('Review age must be between 1 and 60 days.');
            }
            if ($idle === null || $idle < Settings::IDLE_MIN || $idle > Settings::IDLE_MAX) {
                self::denySetting('Idle sign-out must be between ' . Settings::IDLE_MIN . ' and ' . Settings::IDLE_MAX . ' minutes.');
            }

            foreach (['business_name' => $name, 'report_time_zone' => $tz, 'review_age_days' => (string)$age,
                      'idle_timeout_minutes' => (string)$idle] as $k => $v) {
                $old = $k === 'idle_timeout_minutes' ? (string)Settings::idleTimeoutMinutes() : Settings::get($k);
                if ($old !== $v) {
                    Settings::set($k, $v, Auth::id());
                    Audit::log(Auth::id(), 'Change setting', 'setting', 0, 'Success', "$k: $old to $v");
                }
            }
            flash('ok', 'Settings saved. Stored timestamps were not changed; only how times are displayed.');
            redirect('settings');
        }
        View::render('admin/settings', ['title' => 'Administration', 'zones' => DateTimeZone::listIdentifiers()]);
    }

    public static function audit(): void
    {
        $f = ['outcome' => query('outcome'), 'type' => query('type')];
        View::render('shared/audit', ['title' => 'Administration', 'heading' => 'Account, settings and sign-in audit', 'page' => 'admin_audit',
            'sub' => 'Read-only. Inventory actions are not shown here; they belong to the Store Manager’s stock audit.',
            'rows' => Audit::list(Audit::ADMIN, $f), 'types' => Audit::ADMIN, 'f' => $f, 'tabs' => true]);
    }
}
