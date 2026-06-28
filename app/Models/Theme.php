<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Theme
{
    public static function all(): array
    {
        return Database::connection()->query('SELECT * FROM themes ORDER BY id')->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $statement = Database::connection()->prepare('SELECT * FROM themes WHERE id = ? LIMIT 1');
        $statement->execute([$id]);
        $theme = $statement->fetch();
        return $theme ?: null;
    }

    public static function defaultId(): int
    {
        $statement = Database::connection()->query('SELECT id FROM themes WHERE slug = "light" LIMIT 1');
        $id = $statement->fetchColumn();
        return $id ? (int) $id : 1;
    }
}
