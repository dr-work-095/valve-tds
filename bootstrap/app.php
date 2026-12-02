<?php

use App\Http\Middleware\EnsureActiveAdmin;
use App\Http\Middleware\EnsureTenantAdmin;
use App\Http\Middleware\InitializeUserTenant;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'admin.active' => EnsureActiveAdmin::class,
            'tenant.initialize' => InitializeUserTenant::class,
            'tenant.admin' => EnsureTenantAdmin::class,
        ]);
        $middleware->redirectGuestsTo(function (Request $request): string {
            $telescopePath = trim((string) config('telescope.path', 'telescope'), '/');
            $isTelescopeRequest = $telescopePath !== ''
                && $request->is($telescopePath, "{$telescopePath}/*");

            return $request->is('admin/*') || $isTelescopeRequest
                ? route('admin.login')
                : route('login');
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
