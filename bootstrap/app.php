<?php

use App\Http\Middleware\AuthenticateApiToken;
use App\Http\Middleware\EnsureStaff;
use App\Http\Middleware\ForbidAnalystWrites;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Неавторизованный пользователь попадает на форму входа,
        // авторизованный на /admin/login — в админ-панель.
        $middleware->redirectGuestsTo(fn () => route('admin.login'));
        $middleware->redirectUsersTo(fn () => route('admin.dashboard'));

        $middleware->alias([
            'staff' => EnsureStaff::class,
            'analyst.readonly' => ForbidAnalystWrites::class,
            'api.token' => AuthenticateApiToken::class,
        ]);

        // Сначала токен (401), затем лимит (429), и только потом привязка модели (404).
        $middleware->prependToPriorityList(ThrottleRequests::class, AuthenticateApiToken::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // В API — без внутренних имён моделей: «No query results for model [App\Models\Poll]».
        $exceptions->render(fn (NotFoundHttpException $exception, Request $request) => $request->is('api/*')
            ? response()->json(['message' => 'Опрос не найден.'], 404, [], JSON_UNESCAPED_UNICODE)
            : null);
    })->create();
