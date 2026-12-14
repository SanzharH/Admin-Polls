<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * В админ-панель допускаются только администратор и аналитик.
 */
class EnsureStaff
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        abort_unless($user !== null && ($user->isAdmin() || $user->isAnalyst()), Response::HTTP_FORBIDDEN);

        return $next($request);
    }
}
