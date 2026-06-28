<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Auth;
use App\Core\Controller;
use App\Models\Category;
use App\Models\Priority;
use App\Models\Task;
use App\Services\GeminiPlannerService;
use App\Services\OpenAIPlannerService;
use Throwable;

final class AiTaskController extends Controller
{
    public function extractTasks(): void
    {
        $this->requireCsrf();

        $data = $this->input();
        $transcript = trim((string) ($data['transcript'] ?? ''));
        $date = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($data['planner_date'] ?? '')) ? (string) $data['planner_date'] : today();

        if ($transcript === '') {
            $this->json(['message' => 'Voice transcript is required.'], 422);
            return;
        }

        if ($date < today()) {
            $this->json(['message' => 'Past days are history. Create tasks for today or a future day.'], 422);
            return;
        }

        $userId = (int) Auth::id();
        $categories = Category::allForUser($userId);
        $priorities = Priority::all();

        try {
            $provider = strtolower((string) env('AI_PROVIDER', 'gemini'));
            $service = $provider === 'openai'
                ? new OpenAIPlannerService()
                : new GeminiPlannerService();
            $source = $service instanceof GeminiPlannerService ? 'gemini' : 'openai';
            $items = $service->extractTasks($transcript, [
                'categories' => $categories,
                'priorities' => $priorities,
                'date' => $date,
                'timezone' => (string) env('APP_TIMEZONE', 'UTC'),
            ]);
        } catch (Throwable $exception) {
            $this->json([
                'message' => $exception->getMessage(),
                'fallback_required' => true,
            ], 503);
            return;
        }

        $tasks = [];
        foreach ($items as $item) {
            if (! is_array($item) || trim((string) ($item['title'] ?? '')) === '') {
                continue;
            }

            $tasks[] = Task::create($userId, [
                'planner_date' => $date,
                'title' => (string) $item['title'],
                'description' => (string) ($item['description'] ?? ''),
                'category_id' => $this->categoryId($categories, (string) ($item['category'] ?? 'Personal')),
                'priority_id' => $this->priorityId($priorities, (string) ($item['priority'] ?? 'Medium')),
                'duration_minutes' => max(5, min(720, (int) ($item['duration_minutes'] ?? 30))),
                'due_time' => $this->dueTime((string) ($item['due_time'] ?? '')),
                'notes' => trim((string) ($item['notes'] ?? 'Created by AI from voice.')),
                'link_url' => trim((string) ($item['link_url'] ?? '')) ?: null,
                'pomodoro_enabled' => ((int) ($item['duration_minutes'] ?? 30)) >= 25 ? 1 : 0,
            ]);
        }

        if ($tasks === []) {
            $this->json(['message' => 'No tasks could be extracted from this voice note.'], 422);
            return;
        }

        $this->json([
            'tasks' => $tasks,
            'source' => $source ?? strtolower((string) env('AI_PROVIDER', 'gemini')),
        ], 201);
    }

    private function categoryId(array $categories, string $name): int
    {
        $needle = strtolower(trim($name));
        foreach ($categories as $category) {
            if (strtolower((string) $category['name']) === $needle || strtolower((string) $category['slug']) === $needle) {
                return (int) $category['id'];
            }
        }

        foreach ($categories as $category) {
            if ((string) $category['slug'] === 'personal') {
                return (int) $category['id'];
            }
        }

        return Category::defaultId();
    }

    private function priorityId(array $priorities, string $name): int
    {
        $needle = strtolower(trim($name));
        foreach ($priorities as $priority) {
            if (strtolower((string) $priority['name']) === $needle || strtolower((string) $priority['slug']) === $needle) {
                return (int) $priority['id'];
            }
        }

        return Priority::idBySlug('medium');
    }

    private function dueTime(string $time): ?string
    {
        $time = trim($time);
        return preg_match('/^\d{2}:\d{2}$/', $time) ? $time : null;
    }
}