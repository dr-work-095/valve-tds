<!DOCTYPE html>
<html lang="en" style="height: 100%;">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Workspace unavailable · ValveTDS</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="auth-page">
    <main class="auth-shell">
        <section class="auth-card auth-card--lg">
            <h1 class="auth-title">Workspace temporarily unavailable</h1>
            <p class="auth-subtitle mt-2">
                We could not connect to your company workspace. The issue has been logged; please try again shortly or contact your administrator.
            </p>
            <a href="{{ route('login') }}" class="btn btn-primary btn-primary--solid mt-6">Return to sign in</a>
        </section>
    </main>
</body>
</html>
