<?php
declare(strict_types=1);

// Show the sign-in form or check the submitted details. The Auth class handles the account checks.

final class AuthController
{
    public static function signin(): void
    {
        if (Auth::user()) {
            redirect('dashboard');
        }
        $error = '';
        $email = '';
        if (is_post()) {
            $email = post('email');
            try {
                $error = Auth::attempt($email, (string)($_POST['password'] ?? ''));
            } catch (BusinessRuleException $ex) {
                $error = $ex->getMessage();
            }
            if ($error === '') {
                redirect('dashboard');
            }
        }
        View::render('shared/signin', ['title' => 'Sign in', 'error' => $error, 'email' => $email], 'layout/bare');
    }

    public static function changePassword(): void
    {
        $required = (bool) Auth::user()['must_change_password'];
        if (is_post()) {
            // Do not trim passwords. Spaces may be intentional.
            $current = $_POST['current_password'] ?? '';
            $new = $_POST['new_password'] ?? '';
            $confirmation = $_POST['confirm_password'] ?? '';
            $error = UserModel::changePassword(
                Auth::id(),
                is_string($current) ? $current : '',
                is_string($new) ? $new : '',
                is_string($confirmation) ? $confirmation : ''
            );
            if ($error !== '') {
                flash('err', $error);
                redirect('change_password');
            }

            // Keep this session and expire all other sessions on the next request.
            session_regenerate_id(true);
            $_SESSION['password_version']++;
            unset($_SESSION['csrf']);
            flash('ok', 'Password changed. Use your new password next time you sign in.');
            redirect('dashboard');
        }

        View::render('shared/change_password', [
            'title' => 'Change password',
            'required' => $required,
        ]);
    }

    public static function signout(): void
    {
        if (!is_post()) {
            redirect('dashboard');
        }
        Auth::logout();
        flash('ok', 'You have signed out.');
        redirect('signin');
    }
}
