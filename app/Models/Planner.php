<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Planner
{
    public static function findOrCreate(int $userId, string $date): array
    {
        $statement = Database::connection()->prepare('SELECT * FROM planners WHERE user_id = ? AND planner_date = ? LIMIT 1');
        $statement->execute([$userId, $date]);
        $planner = $statement->fetch();
        if ($planner) {
            return $planner;
        }

        $insert = Database::connection()->prepare('INSERT INTO planners (user_id, planner_date, created_at, updated_at) VALUES (?, ?, NOW(), NOW())');
        $insert->execute([$userId, $date]);

        $statement->execute([$userId, $date]);
        return $statement->fetch();
    }

    public static function journal(int $plannerId): ?array
    {
        $statement = Database::connection()->prepare('SELECT * FROM journals WHERE planner_id = ? LIMIT 1');
        $statement->execute([$plannerId]);
        $journal = $statement->fetch();
        return $journal ?: null;
    }

    public static function upsertJournal(int $userId, int $plannerId, array $data): array
    {
        $existing = self::journal($plannerId);
        if ($existing) {
            $statement = Database::connection()->prepare(
                'UPDATE journals SET body = ?, voice_transcript = ?, mood = ?, updated_at = NOW() WHERE planner_id = ? AND user_id = ?'
            );
            $statement->execute([
                trim((string) ($data['body'] ?? '')),
                trim((string) ($data['voice_transcript'] ?? '')),
                trim((string) ($data['mood'] ?? 'steady')),
                $plannerId,
                $userId,
            ]);
        } else {
            $statement = Database::connection()->prepare(
                'INSERT INTO journals (planner_id, user_id, body, voice_transcript, mood, created_at, updated_at)
                 VALUES (?, ?, ?, ?, ?, NOW(), NOW())'
            );
            $statement->execute([
                $plannerId,
                $userId,
                trim((string) ($data['body'] ?? '')),
                trim((string) ($data['voice_transcript'] ?? '')),
                trim((string) ($data['mood'] ?? 'steady')),
            ]);
        }

        return self::journal($plannerId);
    }
}
