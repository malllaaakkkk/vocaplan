<header class="auth-header">
    <h1>Reset password</h1>
    <p>Enter your account email.</p>
</header>

<form class="stack-form" method="post" action="/forgot-password">
    <?= \App\Core\Csrf::field() ?>
    <label>
        <span>Email</span>
        <input type="email" name="email" autocomplete="email" required>
    </label>
    <button class="primary-action" type="submit">Send reset link</button>
</form>

<footer class="auth-links">
    <a href="/login">Back to login</a>
</footer>
