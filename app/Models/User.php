<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

final class User
{
    public static function find(int $id): ?array
    {
        $statement = Database::connection()->prepare('SELECT users.*, themes.slug AS theme_slug FROM users LEFT JOIN themes ON themes.id = users.theme_id WHERE users.id = ? LIMIT 1');
        $statement->execute([$id]);
        $user = $statement->fetch();
        return $user ?: null;
    }

    public static function findByEmail(string $email): ?array
    {
        $statement = Database::connection()->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
        $statement->execute([strtolower(trim($email))]);
        $user = $statement->fetch();
        return $user ?: null;
    }

    public static function findByRememberToken(string $tokenHash): ?array
    {
        $statement = Database::connection()->prepare('SELECT * FROM users WHERE remember_token = ? LIMIT 1');
        $statement->execute([$tokenHash]);
        $user = $statement->fetch();
        return $user ?: null;
    }

    public static function create(array $data): array
    {
        $pdo = Database::connection();
        $themeId = Theme::defaultId();
        $verificationToken = bin2hex(random_bytes(32));

        $statement = $pdo->prepare(
            'INSERT INTO users (name, email, password_hash, theme_id, email_verification_token, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, NOW(), NOW())'
        );
        $statement->execute([
            trim((string) $data['name']),
            strtolower(trim((string) $data['email'])),
            password_hash((string) $data['password'], PASSWORD_DEFAULT),
            $themeId,
            $verificationToken,
        ]);

        return self::find((int) $pdo->lastInsertId());
    }

    public static function storeRememberToken(int $userId, ?string $tokenHash): void
    {
        $statement = Database::connection()->prepare('UPDATE users SET remember_token = ?, updated_at = NOW() WHERE id = ?');
        $statement->execute([$tokenHash, $userId]);
    }

    public static function verifyByToken(int $userId, string $token): bool
    {
        $statement = Database::connection()->prepare(
            'UPDATE users SET email_verified_at = NOW(), email_verification_token = NULL, updated_at = NOW()
             WHERE id = ? AND email_verification_token = ?'
        );
        $statement->execute([$userId, $token]);
        return $statement->rowCount() > 0;
    }

    public static function setResetToken(string $email): ?array
    {
        $user = self::findByEmail($email);
        if (! $user) {
            return null;
        }

        $token = bin2hex(random_bytes(32));
        $statement = Database::connection()->prepare(
            'UPDATE users SET password_reset_token = ?, password_reset_expires_at = DATE_ADD(NOW(), INTERVAL 60 MINUTE), updated_at = NOW() WHERE id = ?'
        );
        $statement->execute([$token, (int) $user['id']]);

        return ['user' => $user, 'token' => $token];
    }

    public static function resetPassword(string $token, string $password): bool
    {
        $statement = Database::connection()->prepare(
            'UPDATE users SET password_hash = ?, password_reset_token = NULL, password_reset_expires_at = NULL, updated_at = NOW()
             WHERE password_reset_token = ? AND password_reset_expires_at > NOW()'
        );
        $statement->execute([password_hash($password, PASSWORD_DEFAULT), $token]);
        return $statement->rowCount() > 0;
    }

    public static function updateTheme(int $userId, int $themeId): void
    {
        $statement = Database::connection()->prepare('UPDATE users SET theme_id = ?, updated_at = NOW() WHERE id = ?');
        $statement->execute([$themeId, $userId]);
    }

    public static function statistics(int $userId): array
    {
        $statement = Database::connection()->prepare(
            'SELECT
                COALESCE(SUM(CASE WHEN categories.slug = "study" AND tasks.status = "done" THEN tasks.duration_minutes ELSE 0 END), 0) AS study_minutes,
                COUNT(CASE WHEN tasks.status = "done" THEN 1 END) AS completed_tasks,
                COUNT(tasks.id) AS total_tasks
             FROM tasks
             LEFT JOIN categories ON categories.id = tasks.category_id
             WHERE tasks.user_id = ?'
        );
        $statement->execute([$userId]);
        return $statement->fetch(PDO::FETCH_ASSOC) ?: ['study_minutes' => 0, 'completed_tasks' => 0, 'total_tasks' => 0];
    }
}
