<?php

namespace App\Http\Middleware;

use App\Enums\UserRole;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserRole
{
    public function handle(Request $request, Closure $next, string $role): Response
    {
        $user = $request->user();

        if ($user?->role === $role) {
            return $next($request);
        }

        abort_if($user === null || $request->expectsJson() || $request->is('api/*'), 403);

        return response()->view('auth.wrong-role', [
            'currentRole' => UserRole::tryFrom((string) $user->role),
        ], 403);
    }
}
