@props([
    'pageTitle' => 'ValveDesk · Valve technical datasheets, made simple',
    'description' => 'ValveDesk makes industrial valve technical datasheets simple, consistent, and easy to manage.',
])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="{{ $description }}">
    <link rel="canonical" href="{{ url()->current() }}">
    <title>{{ $pageTitle }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-full bg-slate-50 text-slate-950 antialiased selection:bg-blue-200">
    <div class="relative isolate min-h-screen overflow-hidden">
        <div class="pointer-events-none absolute inset-x-0 top-0 -z-10 h-[34rem] bg-linear-to-b from-blue-50 via-white to-transparent"></div>
        <div class="pointer-events-none absolute -left-28 top-40 -z-10 h-72 w-72 rounded-full bg-cyan-100/70 blur-3xl"></div>
        <div class="pointer-events-none absolute -right-28 top-12 -z-10 h-80 w-80 rounded-full bg-blue-100/80 blur-3xl"></div>

        <x-public-navigation />

        <main class="mx-auto w-full max-w-7xl px-5 sm:px-8 lg:px-10">
            {{ $slot }}
        </main>

        <footer class="mx-auto flex w-full max-w-7xl items-center justify-between gap-4 border-t border-slate-200 px-5 py-6 text-xs text-slate-400 sm:px-8 lg:px-10">
            <p>&copy; {{ date('Y') }} ValveDesk</p>
            <a href="https://valvedesk.in" class="transition hover:text-slate-600">valvedesk.in</a>
        </footer>
    </div>
</body>
</html>
