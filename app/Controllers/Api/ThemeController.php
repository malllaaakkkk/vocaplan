<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Auth;
use App\Core\Controller;
use App\Models\Theme;
use App\Models\User;

final class ThemeController extends Controller
{
    public function update(): void
    {
        $this->requireCsrf();
        $themeId = (int) ($this->input()['theme_id'] ?? 0);
        $theme = Theme::find($themeId);

        if (! $theme) {
            $this->json(['message' => 'Theme not found.'], 404);
            return;
        }

        User::updateTheme((int) Auth::id(), $themeId);
        $this->json(['theme' => $theme]);
    }
}
