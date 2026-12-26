<!DOCTYPE html>
<html lang="en" style="height: 100%;">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Subscription inactive · ValveTDS</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="auth-page">
    <main class="auth-shell">
        <section class="auth-card auth-card--lg auth-card--warning">
            <span class="auth-icon-circle">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <path d="M12 3 2.8 19h18.4L12 3Z"/><path d="M12 9v4m0 3v.01"/>
                </svg>
            </span>
            <h1 class="auth-title mt-5">Subscription inactive</h1>
            <p class="auth-subtitle mt-2">
                Access to {{ $companyName }}'s workspace is currently unavailable. Please contact your ValveTDS administrator for assistance.
            </p>
            <form method="POST" action="{{ route('logout') }}" class="mt-6">
                @csrf
                <button type="submit" class="btn btn-outline-neutral">Sign out</button>
            </form>
        </section>
    </main>
</body>
</html>
