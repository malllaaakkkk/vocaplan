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
    <title><?= e($title ?? 'SpeakPlan') ?> | SpeakPlan</title>
    <link rel="stylesheet" href="/assets/css/styles.css">
</head>
<body class="auth-page">
    <main class="auth-shell">
        <section class="auth-panel">
            <a class="brand-mark" href="/">
                <span class="brand-symbol">S</span>
                <span>SpeakPlan</span>
            </a>
            <?php if ($error): ?>
                <div class="alert alert-error"><?= e($error) ?></div>
            <?php endif; ?>
            <?php if ($success): ?>
                <div class="alert alert-success"><?= e($success) ?></div>
            <?php endif; ?>
            <?= $content ?>
        </section>
    </main>
</body>
</html>
