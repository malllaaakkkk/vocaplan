<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use InvalidArgumentException;

final class Task
{
    public static function forPlanner(int $userId, int $plannerId): array
    {
        $statement = Database::connection()->prepare(
            'SELECT tasks.*,
                    planners.planner_date,
                    categories.name AS category_name,
                    categories.slug AS category_slug,
                    categories.color AS category_color,
                    priorities.name AS priority_name,
                    priorities.slug AS priority_slug,
                    priorities.color AS priority_color
             FROM tasks
             JOIN planners ON planners.id = tasks.planner_id
             LEFT JOIN categories ON categories.id = tasks.category_id
             LEFT JOIN priorities ON priorities.id = tasks.priority_id
             WHERE tasks.user_id = ? AND tasks.planner_id = ?
             ORDER BY tasks.sort_order ASC, tasks.due_time IS NULL, tasks.due_time ASC, tasks.created_at ASC'
        );
        $statement->execute([$userId, $plannerId]);
        $tasks = $statement->fetchAll();

        $attachments = Attachment::forTasks(array_map(static fn (array $task): int => (int) $task['id'], $tasks));
        foreach ($tasks as &$task) {
            $task['attachments'] = $attachments[(int) $task['id']] ?? [];
        }

        return $tasks;
    }

    public static function create(int $userId, array $data): array
    {
        $date = self::dateValue($data['planner_date'] ?? today());
        if ($date < today()) {
            throw new InvalidArgumentException('Past days are history. Create tasks for today or a future day.');
        }

        $planner = Planner::findOrCreate($userId, $date);

        $categoryId = (int) ($data['category_id'] ?? 0);
        if ($categoryId <= 0) {
            $categoryId = Category::defaultId();
        }

        $priorityId = (int) ($data['priority_id'] ?? 0);
        if ($priorityId <= 0) {
            $priorityId = Priority::idBySlug('medium');
        }

        $status = (string) ($data['status'] ?? 'pending');
        if (! in_array($status, ['pending', 'in_progress', 'done', 'missed'], true)) {
            $status = 'pending';
        }

        $completedAt = $status === 'done' ? 'NOW()' : 'NULL';
        $statement = Database::connection()->prepare(
            'INSERT INTO tasks (
                user_id, planner_id, category_id, priority_id, title, description, duration_minutes, due_time,
                status, notes, link_url, pomodoro_enabled, sort_order, completed_at, created_at, updated_at
             ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ' . $completedAt . ', NOW(), NOW())'
        );
        $statement->execute([
            $userId,
            (int) $planner['id'],
            $categoryId,
            $priorityId,
            self::cleanTitle($data['title'] ?? ''),
            trim((string) ($data['description'] ?? '')),
            max(5, (int) ($data['duration_minutes'] ?? 30)),
            self::timeValue($data['due_time'] ?? null),
            $status,
            trim((string) ($data['notes'] ?? '')),
            self::urlValue($data['link_url'] ?? null),
            ! empty($data['pomodoro_enabled']) ? 1 : 0,
            (int) ($data['sort_order'] ?? 0),
        ]);

        return self::find($userId, (int) Database::connection()->lastInsertId());
    }

    public static function find(int $userId, int $id): ?array
    {
        $statement = Database::connection()->prepare(
            'SELECT tasks.*,
                    planners.planner_date,
                    categories.name AS category_name,
                    categories.slug AS category_slug,
                    categories.color AS category_color,
                    priorities.name AS priority_name,
                    priorities.slug AS priority_slug,
                    priorities.color AS priority_color
             FROM tasks
             JOIN planners ON planners.id = tasks.planner_id
             LEFT JOIN categories ON categories.id = tasks.category_id
             LEFT JOIN priorities ON priorities.id = tasks.priority_id
             WHERE tasks.user_id = ? AND tasks.id = ? LIMIT 1'
        );
        $statement->execute([$userId, $id]);
        $task = $statement->fetch();
        if (! $task) {
            return null;
        }
        $task['attachments'] = Attachment::forTasks([(int) $task['id']])[(int) $task['id']] ?? [];
        return $task;
    }

    public static function update(int $userId, int $id, array $data): ?array
    {
        $task = self::find($userId, $id);
        if (! $task) {
            return null;
        }

        $allowed = [
            'category_id', 'priority_id', 'title', 'description', 'duration_minutes', 'due_time',
            'status', 'notes', 'link_url', 'time_spent_seconds', 'pomodoro_enabled', 'sort_order',
        ];
        $set = [];
        $values = [];

        if (array_key_exists('planner_date', $data)) {
            $date = self::dateValue($data['planner_date']);
            if ($date < today() && (string) $task['planner_date'] !== $date) {
                throw new InvalidArgumentException('Past days are history. Create tasks for today or a future day.');
            }

            $planner = Planner::findOrCreate($userId, $date);
            $set[] = 'planner_id = ?';
            $values[] = (int) $planner['id'];
        }

        foreach ($allowed as $field) {
            if (! array_key_exists($field, $data)) {
                continue;
            }

            $set[] = "{$field} = ?";
            $values[] = self::normalizeField($field, $data[$field]);
        }

        if ($set === []) {
            return $task;
        }

        if (($data['status'] ?? null) === 'done') {
            $set[] = 'completed_at = COALESCE(completed_at, NOW())';
        } elseif (array_key_exists('status', $data)) {
            $set[] = 'completed_at = NULL';
        }

        $set[] = 'updated_at = NOW()';
        $values[] = $id;
        $values[] = $userId;

        $statement = Database::connection()->prepare('UPDATE tasks SET ' . implode(', ', $set) . ' WHERE id = ? AND user_id = ?');
        $statement->execute($values);

        return self::find($userId, $id);
    }

    public static function delete(int $userId, int $id): bool
    {
        $statement = Database::connection()->prepare('DELETE FROM tasks WHERE id = ? AND user_id = ?');
        $statement->execute([$id, $userId]);
        return $statement->rowCount() > 0;
    }

    public static function moveTomorrow(int $userId, int $id): ?array
    {
        $task = self::find($userId, $id);
        if (! $task) {
            return null;
        }

        $baseDate = self::dateValue($task['planner_date'] ?? today());
        $nextDay = (new \DateTimeImmutable($baseDate . ' 12:00:00'))->modify('+1 day')->format('Y-m-d');
        $planner = Planner::findOrCreate($userId, $nextDay);
        $statement = Database::connection()->prepare('UPDATE tasks SET planner_id = ?, status = "pending", completed_at = NULL, updated_at = NOW() WHERE id = ? AND user_id = ?');
        $statement->execute([(int) $planner['id'], $id, $userId]);

        return self::find($userId, $id);
    }

    public static function search(int $userId, array $filters): array
    {
        $where = ['tasks.user_id = ?'];
        $values = [$userId];

        if (! empty($filters['q'])) {
            $where[] = '(tasks.title LIKE ? OR tasks.description LIKE ? OR tasks.notes LIKE ?)';
            $term = '%' . trim((string) $filters['q']) . '%';
            array_push($values, $term, $term, $term);
        }

        if (! empty($filters['category_id'])) {
            $where[] = 'tasks.category_id = ?';
            $values[] = (int) $filters['category_id'];
        }

        if (! empty($filters['priority_id'])) {
            $where[] = 'tasks.priority_id = ?';
            $values[] = (int) $filters['priority_id'];
        }

        if (! empty($filters['date'])) {
            $where[] = 'planners.planner_date = ?';
            $values[] = self::dateValue($filters['date']);
        }

        $statement = Database::connection()->prepare(
            'SELECT tasks.*, planners.planner_date, categories.name AS category_name, priorities.name AS priority_name, priorities.color AS priority_color
             FROM tasks
             JOIN planners ON planners.id = tasks.planner_id
             LEFT JOIN categories ON categories.id = tasks.category_id
             LEFT JOIN priorities ON priorities.id = tasks.priority_id
             WHERE ' . implode(' AND ', $where) . '
             ORDER BY planners.planner_date DESC, tasks.due_time ASC
             LIMIT 80'
        );
        $statement->execute($values);

        return $statement->fetchAll();
    }

    public static function weeklySummary(int $userId, string $anchorDate): array
    {
        $anchor = new \DateTimeImmutable($anchorDate);
        $start = $anchor->modify('monday this week')->format('Y-m-d');
        $end = $anchor->modify('sunday this week')->format('Y-m-d');

        $statement = Database::connection()->prepare(
            'SELECT planners.planner_date,
                    COUNT(tasks.id) AS total,
                    COUNT(CASE WHEN tasks.status = "done" THEN 1 END) AS done,
                    COALESCE(SUM(CASE WHEN tasks.status = "done" THEN tasks.duration_minutes ELSE 0 END), 0) AS done_minutes
             FROM planners
             LEFT JOIN tasks ON tasks.planner_id = planners.id
             WHERE planners.user_id = ? AND planners.planner_date BETWEEN ? AND ?
             GROUP BY planners.planner_date
             ORDER BY planners.planner_date'
        );
        $statement->execute([$userId, $start, $end]);

        return $statement->fetchAll();
    }

    private static function normalizeField(string $field, mixed $value): mixed
    {
        return match ($field) {
            'title' => self::cleanTitle($value),
            'duration_minutes' => max(5, (int) $value),
            'due_time' => self::timeValue($value),
            'link_url' => self::urlValue($value),
            'status' => in_array($value, ['pending', 'in_progress', 'done', 'missed'], true) ? $value : 'pending',
            'pomodoro_enabled' => ! empty($value) ? 1 : 0,
            'time_spent_seconds', 'sort_order' => (int) $value,
            'category_id' => (int) $value > 0 ? (int) $value : Category::defaultId(),
            'priority_id' => (int) $value > 0 ? (int) $value : Priority::idBySlug('medium'),
            default => trim((string) $value),
        };
    }

    private static function cleanTitle(mixed $title): string
    {
        $title = trim((string) $title);
        return substr($title === '' ? 'Untitled task' : $title, 0, 160);
    }

    private static function dateValue(mixed $date): string
    {
        $parsed = \DateTimeImmutable::createFromFormat('Y-m-d', (string) $date);
        return $parsed ? $parsed->format('Y-m-d') : today();
    }

    private static function timeValue(mixed $time): ?string
    {
        if (! is_string($time) || trim($time) === '') {
            return null;
        }

        return preg_match('/^\d{2}:\d{2}$/', $time) ? $time : null;
    }

    private static function urlValue(mixed $url): ?string
    {
        $url = trim((string) $url);
        return filter_var($url, FILTER_VALIDATE_URL) ? $url : null;
    }
}
