<!DOCTYPE html>
<html lang="en" style="height: 100%;">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} · ValveTDS</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="auth-page">
    <main class="auth-shell">
        <section class="auth-card">
            <a href="{{ $admin ? route('admin.login') : route('login') }}" class="auth-brand">
                <span class="auth-brand-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path d="M5 7h14M5 12h14M5 17h14"/><circle cx="8" cy="7" r="2"/><circle cx="15" cy="12" r="2"/><circle cx="10" cy="17" r="2"/>
                    </svg>
                </span>
                <span class="auth-brand-text">ValveTDS</span>
            </a>

            <h1 class="auth-title">{{ $title }}</h1>
            <p class="auth-subtitle">
                {{ $admin ? 'Manage tenant workspaces and subscriptions.' : "Access your company's technical workspace." }}
            </p>

            @if ($errors->any())
                <div class="alert alert-error mt-4" role="alert">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ $action }}" class="auth-form">
                @csrf
                <div>
                    <label for="email" class="form-label">Email address</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username" class="form-control">
                </div>
                <div>
                    <label for="password" class="form-label">Password</label>
                    <input id="password" name="password" type="password" required autocomplete="current-password" class="form-control">
                </div>
                <label class="form-checkbox-label">
                    <input name="remember" type="checkbox" value="1">
                    Remember me
                </label>
                <button type="submit" class="btn btn-primary btn-primary--solid auth-submit">
                    Sign in
                </button>
            </form>

            @if ($admin)
                <p class="auth-footer">
                    Tenant user? <a href="{{ route('login') }}" class="text-link font-medium">Sign in to your workspace</a>
                </p>
            @endif
        </section>
    </main>
</body>
</html>
