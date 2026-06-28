<header class="auth-header">
    <h1>Welcome back</h1>
    <p>Sign in to open today's planner.</p>
</header>

<form class="stack-form" method="post" action="/login">
    <?= \App\Core\Csrf::field() ?>
    <label>
        <span>Email</span>
        <input type="email" name="email" autocomplete="email" required>
    </label>
    <label>
        <span>Password</span>
        <input type="password" name="password" autocomplete="current-password" required>
    </label>
    <label class="check-row">
        <input type="checkbox" name="remember" value="1">
        <span>Remember me</span>
    </label>
    <button class="primary-action" type="submit">Login</button>
</form>

<footer class="auth-links">
    <a href="/forgot-password">Forgot password?</a>
    <a href="/register">Create account</a>
</footer>
