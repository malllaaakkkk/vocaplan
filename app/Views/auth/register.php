<header class="auth-header">
    <h1>Create account</h1>
    <p>Start organizing your day with voice-first planning.</p>
</header>

<form class="stack-form" method="post" action="/register">
    <?= \App\Core\Csrf::field() ?>
    <label>
        <span>Name</span>
        <input type="text" name="name" autocomplete="name" required>
    </label>
    <label>
        <span>Email</span>
        <input type="email" name="email" autocomplete="email" required>
    </label>
    <label>
        <span>Password</span>
        <input type="password" name="password" autocomplete="new-password" minlength="8" required>
    </label>
    <label>
        <span>Confirm password</span>
        <input type="password" name="password_confirmation" autocomplete="new-password" minlength="8" required>
    </label>
    <button class="primary-action" type="submit">Register</button>
</form>

<footer class="auth-links">
    <a href="/login">I already have an account</a>
</footer>
