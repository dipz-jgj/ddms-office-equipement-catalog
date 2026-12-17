<x-layouts.app title="Sign in" page="login">
    <section class="auth-card" aria-labelledby="page-title">
        <p class="eyebrow">OFFICE EQUIPMENT CATALOG</p>
        <h1 id="page-title">Sign in</h1>
        <p class="muted">Use your catalog account to continue.</p>

        <form id="login-form" class="form-stack" novalidate>
            <label for="email">Email</label>
            <input id="email" name="email" type="email" autocomplete="username" required>

            <label for="password">Password</label>
            <input id="password" name="password" type="password" autocomplete="current-password" required>

            <p id="login-feedback" class="feedback" role="alert" aria-live="polite" hidden></p>
            <button id="login-submit" class="button button-primary" type="submit">Sign in</button>
        </form>
    </section>
</x-layouts.app>
