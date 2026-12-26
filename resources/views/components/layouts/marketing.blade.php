@props([
    'pageTitle' => 'ValveDesk · Valve technical datasheets, made simple',
    'description' => 'ValveDesk makes industrial valve technical datasheets simple, consistent, and easy to manage.',
])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="mkt-html">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="{{ $description }}">
    <link rel="canonical" href="{{ url()->current() }}">
    <title>{{ $pageTitle }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="mkt-body">
    <div class="mkt-shell">
        <div class="mkt-bg-top"></div>
        <div class="mkt-blob-left"></div>
        <div class="mkt-blob-right"></div>

        <x-public-navigation />

        <main class="mkt-container">
            {{ $slot }}
        </main>

        <footer class="mkt-container mkt-footer">
            <p>&copy; {{ date('Y') }} ValveDesk</p>
            <a href="https://valvedesk.in">valvedesk.in</a>
        </footer>
    </div>
</body>
</html>
