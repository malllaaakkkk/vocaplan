<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Auth;
use App\Core\Controller;
use App\Models\Category;

final class CategoryController extends Controller
{
    public function store(): void
    {
        $this->requireCsrf();
        $data = $this->input();
        $name = trim((string) ($data['name'] ?? ''));
        $color = (string) ($data['color'] ?? '#4f46e5');

        if ($name === '') {
            $this->json(['message' => 'Category name is required.'], 422);
            return;
        }

        if (! preg_match('/^#[0-9a-fA-F]{6}$/', $color)) {
            $color = '#4f46e5';
        }

        $this->json(['category' => Category::create((int) Auth::id(), $name, $color)], 201);
    }
}
