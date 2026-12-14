<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Второй рубеж защиты для роли «Аналитик»: любой изменяющий запрос
 * (POST, PUT, PATCH, DELETE) в админ-панели отклоняется с кодом 403,
 * даже если в каком-то контроллере забыли вызвать Policy. Выход из системы разрешён.
 */
class ForbidAnalystWrites
{
    /**
     * @var list<string>
     */
    private const ALLOWED_ROUTES = ['admin.logout'];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        $isWrite = ! $request->isMethodSafe();

        if ($user?->isAnalyst() && $isWrite && ! $request->routeIs(...self::ALLOWED_ROUTES)) {
            abort(Response::HTTP_FORBIDDEN, 'Роль «Аналитик» не может изменять данные.');
        }

        return $next($request);
    }
}
