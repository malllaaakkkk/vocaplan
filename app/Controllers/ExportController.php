<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Models\Planner;
use App\Models\Task;

final class ExportController extends Controller
{
    public function tasks(): void
    {
        $userId = (int) Auth::id();
        $date = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($_GET['date'] ?? '')) ? (string) $_GET['date'] : today();
        $format = strtolower((string) ($_GET['format'] ?? 'csv'));
        $planner = Planner::findOrCreate($userId, $date);
        $tasks = Task::forPlanner($userId, (int) $planner['id']);

        match ($format) {
            'xls', 'excel' => $this->excel($tasks, $date),
            default => $this->csv($tasks, $date),
        };
    }

    private function csv(array $tasks, string $date): void
    {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="speakplan-' . $date . '.csv"');
        $output = fopen('php://output', 'w');
        fputcsv($output, ['Title', 'Category', 'Priority', 'Duration', 'Due Time', 'Status', 'Notes', 'Link']);
        foreach ($tasks as $task) {
            fputcsv($output, [
                $task['title'],
                $task['category_name'],
                $task['priority_name'],
                $task['duration_minutes'],
                $task['due_time'],
                $task['status'],
                $task['notes'],
                $task['link_url'],
            ]);
        }
        fclose($output);
    }

    private function excel(array $tasks, string $date): void
    {
        header('Content-Type: application/vnd.ms-excel; charset=utf-8');
        header('Content-Disposition: attachment; filename="speakplan-' . $date . '.xls"');
        echo '<table><thead><tr><th>Title</th><th>Category</th><th>Priority</th><th>Duration</th><th>Due Time</th><th>Status</th><th>Notes</th><th>Link</th></tr></thead><tbody>';
        foreach ($tasks as $task) {
            echo '<tr><td>' . e($task['title']) . '</td><td>' . e($task['category_name']) . '</td><td>' . e($task['priority_name']) . '</td><td>' . e($task['duration_minutes']) . '</td><td>' . e($task['due_time']) . '</td><td>' . e($task['status']) . '</td><td>' . e($task['notes']) . '</td><td>' . e($task['link_url']) . '</td></tr>';
        }
        echo '</tbody></table>';
    }
}