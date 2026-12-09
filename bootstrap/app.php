<?php

use App\Enums\UserRole;
use App\Http\Middleware\EnsureUserRole;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias(['role' => EnsureUserRole::class]);
        $middleware->prependToPriorityList(SubstituteBindings::class, EnsureUserRole::class);

        $middleware->redirectUsersTo(function (Request $request): string {
            $role = UserRole::tryFrom((string) $request->user()?->role);

            return route($role?->homeRoute() ?? 'welcome');
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->render(function (ThrottleRequestsException $exception, Request $request) {
            if (! $request->isMethod('POST') || ! $request->is('login', 'register')) {
                return null;
            }

            $data = ['message' => 'Terlalu banyak percobaan. Silakan coba lagi sebentar.'];
            $status = $exception->getStatusCode();
            $headers = $exception->getHeaders();

            return $request->expectsJson()
                ? response()->json($data, $status, $headers)
                : response()->view('auth.throttled', $data, $status, $headers);
        });
    })->create();
