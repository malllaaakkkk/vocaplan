<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Csrf;
use App\Models\Category;
use App\Models\Planner;
use App\Models\Priority;
use App\Models\Task;
use App\Models\Theme;
use App\Models\User;

final class BootstrapController extends Controller
{
    public function index(): void
    {
        $user = Auth::user();
        $userId = (int) $user['id'];
        $date = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($_GET['date'] ?? '')) ? (string) $_GET['date'] : today();
        $planner = Planner::findOrCreate($userId, $date);
        $journal = Planner::journal((int) $planner['id']);

        $this->json([
            'csrf' => Csrf::token(),
            'user' => [
                'id' => $userId,
                'name' => $user['name'],
                'email' => $user['email'],
                'photo_path' => $user['photo_path'],
                'theme_id' => $user['theme_id'],
                'theme_slug' => $user['theme_slug'] ?? 'light',
                'statistics' => User::statistics($userId),
            ],
            'planner' => $planner,
            'journal' => $journal,
            'tasks' => Task::forPlanner($userId, (int) $planner['id']),
            'categories' => Category::allForUser($userId),
            'priorities' => Priority::all(),
            'themes' => Theme::all(),
            'weekly_summary' => Task::weeklySummary($userId, $date),
        ]);
    }
}
