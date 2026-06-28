<header class="auth-header">
    <h1>New password</h1>
    <p>Use a strong password for your planner.</p>
</header>

<form class="stack-form" method="post" action="/reset-password">
    <?= \App\Core\Csrf::field() ?>
    <input type="hidden" name="token" value="<?= e($token ?? '') ?>">
    <label>
        <span>Password</span>
        <input type="password" name="password" autocomplete="new-password" minlength="8" required>
    </label>
    <label>
        <span>Confirm password</span>
        <input type="password" name="password_confirmation" autocomplete="new-password" minlength="8" required>
    </label>
    <button class="primary-action" type="submit">Update password</button>
</form>

<footer class="auth-links">
    <a href="/login">Back to login</a>
</footer>
