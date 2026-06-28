<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Csrf;

final class DashboardController extends Controller
{
    public function index(): void
    {
        $this->render('dashboard', [
            'title' => 'Dashboard',
            'user' => Auth::user(),
            'csrf' => Csrf::token(),
        ]);
    }
}
