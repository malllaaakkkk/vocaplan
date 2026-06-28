<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Priority
{
    public static function all(): array
    {
        return Database::connection()->query('SELECT * FROM priorities ORDER BY rank DESC')->fetchAll();
    }

    public static function idBySlug(string $slug): int
    {
        $statement = Database::connection()->prepare('SELECT id FROM priorities WHERE slug = ? LIMIT 1');
        $statement->execute([$slug]);
        $id = $statement->fetchColumn();
        return $id ? (int) $id : 2;
    }
}
