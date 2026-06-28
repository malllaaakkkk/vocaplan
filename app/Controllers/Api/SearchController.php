<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Auth;
use App\Core\Controller;
use App\Models\Task;

final class SearchController extends Controller
{
    public function index(): void
    {
        $this->json([
            'results' => Task::search((int) Auth::id(), $_GET),
        ]);
    }
}
