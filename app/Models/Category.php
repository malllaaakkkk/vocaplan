<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Category
{
    public static function allForUser(int $userId): array
    {
        $statement = Database::connection()->prepare(
            'SELECT * FROM categories WHERE user_id IS NULL OR user_id = ? ORDER BY is_default DESC, name ASC'
        );
        $statement->execute([$userId]);
        return $statement->fetchAll();
    }

    public static function create(int $userId, string $name, string $color): array
    {
        $slug = strtolower(preg_replace('/[^a-z0-9]+/i', '-', trim($name)) ?: 'custom');
        $statement = Database::connection()->prepare(
            'INSERT INTO categories (user_id, name, slug, color, is_default, created_at, updated_at) VALUES (?, ?, ?, ?, 0, NOW(), NOW())'
        );
        $statement->execute([$userId, trim($name), $slug, $color]);

        return self::find((int) Database::connection()->lastInsertId());
    }

    public static function find(int $id): ?array
    {
        $statement = Database::connection()->prepare('SELECT * FROM categories WHERE id = ? LIMIT 1');
        $statement->execute([$id]);
        $category = $statement->fetch();
        return $category ?: null;
    }

    public static function defaultId(): int
    {
        $statement = Database::connection()->query('SELECT id FROM categories WHERE slug = "personal" AND user_id IS NULL LIMIT 1');
        $id = $statement->fetchColumn();
        return $id ? (int) $id : 1;
    }
}
