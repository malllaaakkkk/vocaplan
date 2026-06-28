<?php

declare(strict_types=1);

use App\Controllers\Api\AiTaskController;
use App\Controllers\Api\AttachmentController;
use App\Controllers\Api\BootstrapController;
use App\Controllers\Api\CategoryController;
use App\Controllers\Api\JournalController;
use App\Controllers\Api\SearchController;
use App\Controllers\Api\TaskController;
use App\Controllers\Api\ThemeController;
use App\Controllers\AuthController;
use App\Controllers\DashboardController;
use App\Controllers\ExportController;

$router->get('/login', [AuthController::class, 'showLogin'], ['guest']);
$router->post('/login', [AuthController::class, 'login'], ['guest']);
$router->get('/register', [AuthController::class, 'showRegister'], ['guest']);
$router->post('/register', [AuthController::class, 'register'], ['guest']);
$router->get('/forgot-password', [AuthController::class, 'showForgot'], ['guest']);
$router->post('/forgot-password', [AuthController::class, 'forgot'], ['guest']);
$router->get('/reset-password', [AuthController::class, 'showReset'], ['guest']);
$router->post('/reset-password', [AuthController::class, 'reset'], ['guest']);
$router->get('/verify-email', [AuthController::class, 'verifyNotice'], ['auth']);
$router->get('/verify-email/{token}', [AuthController::class, 'verifyEmail'], ['auth']);
$router->post('/logout', [AuthController::class, 'logout'], ['auth']);

$router->get('/', [DashboardController::class, 'index'], ['auth', 'verified']);
$router->get('/export/tasks', [ExportController::class, 'tasks'], ['auth', 'verified']);

$router->get('/api/bootstrap', [BootstrapController::class, 'index'], ['auth', 'verified']);
$router->get('/api/search', [SearchController::class, 'index'], ['auth', 'verified']);
$router->post('/api/ai/extract-tasks', [AiTaskController::class, 'extractTasks'], ['auth', 'verified']);
$router->post('/api/tasks', [TaskController::class, 'store'], ['auth', 'verified']);
$router->put('/api/tasks/{id}', [TaskController::class, 'update'], ['auth', 'verified']);
$router->delete('/api/tasks/{id}', [TaskController::class, 'destroy'], ['auth', 'verified']);
$router->post('/api/tasks/{id}/move-tomorrow', [TaskController::class, 'moveTomorrow'], ['auth', 'verified']);
$router->post('/api/tasks/{id}/attachments', [AttachmentController::class, 'store'], ['auth', 'verified']);
$router->delete('/api/attachments/{id}', [AttachmentController::class, 'destroy'], ['auth', 'verified']);
$router->post('/api/categories', [CategoryController::class, 'store'], ['auth', 'verified']);
$router->post('/api/theme', [ThemeController::class, 'update'], ['auth', 'verified']);
$router->put('/api/journal', [JournalController::class, 'update'], ['auth', 'verified']);
