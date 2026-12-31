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
