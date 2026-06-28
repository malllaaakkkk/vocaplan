<?php

declare(strict_types=1);

namespace App\Core;

use App\Models\User;

final class Auth
{
    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function id(): ?int
    {
        $user = self::user();
        return $user ? (int) $user['id'] : null;
    }

    public static function user(): ?array
    {
        if (! empty($_SESSION['user_id'])) {
            return User::find((int) $_SESSION['user_id']);
        }

        $remember = $_COOKIE['speakplan_remember'] ?? null;
        if (is_string($remember) && $remember !== '') {
            $user = User::findByRememberToken(hash('sha256', $remember));
            if ($user) {
                $_SESSION['user_id'] = (int) $user['id'];
                return $user;
            }
        }

        return null;
    }

    public static function attempt(string $email, string $password, bool $remember = false): bool
    {
        $user = User::findByEmail($email);

        if (! $user || ! password_verify($password, $user['password_hash'])) {
            return false;
        }

        self::login((int) $user['id'], $remember);
        return true;
    }

    public static function login(int $userId, bool $remember = false): void
    {
        session_regenerate_id(true);
        $_SESSION['user_id'] = $userId;

        if ($remember) {
            $token = bin2hex(random_bytes(32));
            User::storeRememberToken($userId, hash('sha256', $token));
            setcookie('speakplan_remember', $token, [
                'expires' => time() + 60 * 60 * 24 * 30,
                'path' => '/',
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
        }
    }

    public static function logout(): void
    {
        if (! empty($_SESSION['user_id'])) {
            User::storeRememberToken((int) $_SESSION['user_id'], null);
        }

        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], (bool) $params['secure'], (bool) $params['httponly']);
        }
        setcookie('speakplan_remember', '', time() - 3600, '/');
        session_destroy();
    }

    public static function requireLogin(bool $json = false): void
    {
        if (self::check()) {
            return;
        }

        if ($json) {
            http_response_code(401);
            header('Content-Type: application/json');
            echo json_encode(['message' => 'Authentication required.']);
            exit;
        }

        redirect('/login');
    }

    public static function requireVerified(bool $json = false): void
    {
        $user = self::user();
        if ($user && $user['email_verified_at'] !== null) {
            return;
        }

        if ($json) {
            http_response_code(403);
            header('Content-Type: application/json');
            echo json_encode(['message' => 'Email verification required.']);
            exit;
        }

        redirect('/verify-email');
    }
}
