<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Auth;
use App\Core\Controller;
use App\Models\Task;
use InvalidArgumentException;

final class TaskController extends Controller
{
    public function store(): void
    {
        $this->requireCsrf();
        $data = $this->input();

        if (trim((string) ($data['title'] ?? '')) === '') {
            $this->json(['message' => 'Task title is required.'], 422);
            return;
        }

        try {
            $task = Task::create((int) Auth::id(), $data);
        } catch (InvalidArgumentException $exception) {
            $this->json(['message' => $exception->getMessage()], 422);
            return;
        }

        $this->json(['task' => $task], 201);
    }

    public function update(string $id): void
    {
        $this->requireCsrf();
        try {
            $task = Task::update((int) Auth::id(), (int) $id, $this->input());
        } catch (InvalidArgumentException $exception) {
            $this->json(['message' => $exception->getMessage()], 422);
            return;
        }

        if (! $task) {
            $this->json(['message' => 'Task not found.'], 404);
            return;
        }

        $this->json(['task' => $task]);
    }

    public function destroy(string $id): void
    {
        $this->requireCsrf();
        $deleted = Task::delete((int) Auth::id(), (int) $id);
        $this->json(['deleted' => $deleted], $deleted ? 200 : 404);
    }

    public function moveTomorrow(string $id): void
    {
        $this->requireCsrf();
        $task = Task::moveTomorrow((int) Auth::id(), (int) $id);

        if (! $task) {
            $this->json(['message' => 'Task not found.'], 404);
            return;
        }

        $this->json(['task' => $task]);
    }
}
