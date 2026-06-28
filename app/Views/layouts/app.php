<?php

use App\Core\Csrf;

$error = flash('error');
$success = flash('success');
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?= e(Csrf::token()) ?>">
    <title><?= e($title ?? 'Dashboard') ?> | SpeakPlan</title>
    <link rel="stylesheet" href="/assets/css/styles.css?v=<?= filemtime(BASE_PATH . '/public/assets/css/styles.css') ?>">
    <link rel="preconnect" href="https://cdn.jsdelivr.net">
</head>
<body class="app-page" data-theme="<?= e($user['theme_slug'] ?? 'light') ?>">
    <?php if ($error): ?>
        <div class="toast toast-error"><?= e($error) ?></div>
    <?php endif; ?>
    <?php if ($success): ?>
        <div class="toast toast-success"><?= e($success) ?></div>
    <?php endif; ?>
    <?= $content ?>
    <script src="https://cdn.jsdelivr.net/npm/lucide@0.468.0/dist/umd/lucide.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.15/index.global.min.js"></script>
    <script src="/assets/js/app.js?v=<?= filemtime(BASE_PATH . '/public/assets/js/app.js') ?>" defer></script>
</body>
</html>
