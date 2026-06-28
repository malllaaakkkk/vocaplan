<header class="auth-header">
    <h1>Verify email</h1>
    <p>Use the local verification link below to activate the account.</p>
</header>

<div class="verification-box">
    <a href="<?= e($verificationLink) ?>"><?= e($verificationLink) ?></a>
</div>

<form method="post" action="/logout">
    <?= \App\Core\Csrf::field() ?>
    <button class="secondary-action full-width" type="submit">Logout</button>
</form>
