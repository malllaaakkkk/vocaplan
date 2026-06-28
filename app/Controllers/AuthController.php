<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Csrf;
use App\Models\User;

final class AuthController extends Controller
{
    public function showLogin(): void
    {
        $this->render('auth.login', ['title' => 'Login'], 'auth');
    }

    public function login(): void
    {
        Csrf::verify();

        $email = trim((string) ($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $remember = isset($_POST['remember']);

        if (! filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
            flash('error', 'Enter a valid email and password.');
            redirect('/login');
        }

        if (! Auth::attempt($email, $password, $remember)) {
            flash('error', 'These credentials do not match our records.');
            redirect('/login');
        }

        $user = Auth::user();
        if ($user && $user['email_verified_at'] === null) {
            redirect('/verify-email');
        }

        redirect('/');
    }

    public function showRegister(): void
    {
        $this->render('auth.register', ['title' => 'Register'], 'auth');
    }

    public function register(): void
    {
        Csrf::verify();

        $name = trim((string) ($_POST['name'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $confirm = (string) ($_POST['password_confirmation'] ?? '');

        if ($name === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            flash('error', 'Enter your name and a valid email address.');
            redirect('/register');
        }

        if (strlen($password) < 8 || $password !== $confirm) {
            flash('error', 'Use a matching password of at least 8 characters.');
            redirect('/register');
        }

        if (User::findByEmail($email)) {
            flash('error', 'An account already exists for this email.');
            redirect('/register');
        }

        $user = User::create(['name' => $name, 'email' => $email, 'password' => $password]);
        Auth::login((int) $user['id'], true);
        redirect('/verify-email');
    }

    public function showForgot(): void
    {
        $this->render('auth.forgot', ['title' => 'Forgot Password'], 'auth');
    }

    public function forgot(): void
    {
        Csrf::verify();

        $email = trim((string) ($_POST['email'] ?? ''));
        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            flash('error', 'Enter a valid email address.');
            redirect('/forgot-password');
        }

        $reset = User::setResetToken($email);
        if ($reset) {
            $link = '/reset-password?token=' . urlencode($reset['token']);
            flash('success', 'Password reset link: ' . $link);
        } else {
            flash('success', 'If this email exists, a reset link has been prepared.');
        }

        redirect('/forgot-password');
    }

    public function showReset(): void
    {
        $this->render('auth.reset', [
            'title' => 'Reset Password',
            'token' => (string) ($_GET['token'] ?? ''),
        ], 'auth');
    }

    public function reset(): void
    {
        Csrf::verify();

        $token = (string) ($_POST['token'] ?? '');
        $password = (string) ($_POST['password'] ?? '');
        $confirm = (string) ($_POST['password_confirmation'] ?? '');

        if ($token === '' || strlen($password) < 8 || $password !== $confirm) {
            flash('error', 'Use a valid reset link and matching password.');
            redirect('/reset-password?token=' . urlencode($token));
        }

        if (! User::resetPassword($token, $password)) {
            flash('error', 'This reset link is invalid or expired.');
            redirect('/forgot-password');
        }

        flash('success', 'Password updated. You can log in now.');
        redirect('/login');
    }

    public function verifyNotice(): void
    {
        $user = Auth::user();
        if (! $user) {
            redirect('/login');
        }

        if ($user['email_verified_at'] !== null) {
            redirect('/');
        }

        $this->render('auth.verify', [
            'title' => 'Verify Email',
            'verificationLink' => '/verify-email/' . $user['email_verification_token'],
        ], 'auth');
    }

    public function verifyEmail(string $token): void
    {
        $user = Auth::user();
        if (! $user) {
            redirect('/login');
        }

        if (User::verifyByToken((int) $user['id'], $token)) {
            flash('success', 'Email verified. Your planner is ready.');
            redirect('/');
        }

        flash('error', 'Verification link is invalid.');
        redirect('/verify-email');
    }

    public function logout(): void
    {
        Csrf::verify();
        Auth::logout();
        redirect('/login');
    }
}
