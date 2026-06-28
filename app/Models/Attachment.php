<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Attachment
{
    public static function forTasks(array $taskIds): array
    {
        if ($taskIds === []) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($taskIds), '?'));
        $statement = Database::connection()->prepare("SELECT * FROM attachments WHERE task_id IN ({$placeholders}) ORDER BY created_at DESC");
        $statement->execute($taskIds);

        $grouped = [];
        foreach ($statement->fetchAll() as $attachment) {
            $grouped[(int) $attachment['task_id']][] = $attachment;
        }

        return $grouped;
    }

    public static function create(int $userId, int $taskId, array $data): array
    {
        $statement = Database::connection()->prepare(
            'INSERT INTO attachments (task_id, user_id, type, path, url, note, original_name, mime_type, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())'
        );
        $statement->execute([
            $taskId,
            $userId,
            $data['type'],
            $data['path'] ?? null,
            $data['url'] ?? null,
            $data['note'] ?? null,
            $data['original_name'] ?? null,
            $data['mime_type'] ?? null,
        ]);

        $id = (int) Database::connection()->lastInsertId();
        $find = Database::connection()->prepare('SELECT * FROM attachments WHERE id = ? LIMIT 1');
        $find->execute([$id]);
        return $find->fetch();
    }

    public static function delete(int $userId, int $id): bool
    {
        $statement = Database::connection()->prepare('SELECT * FROM attachments WHERE id = ? AND user_id = ? LIMIT 1');
        $statement->execute([$id, $userId]);
        $attachment = $statement->fetch();
        if (! $attachment) {
            return false;
        }

        if (! empty($attachment['path'])) {
            $path = BASE_PATH . '/public' . $attachment['path'];
            if (is_file($path)) {
                unlink($path);
            }
        }

        $delete = Database::connection()->prepare('DELETE FROM attachments WHERE id = ? AND user_id = ?');
        $delete->execute([$id, $userId]);
        return $delete->rowCount() > 0;
    }
}
