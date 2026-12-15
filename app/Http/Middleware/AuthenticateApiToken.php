<?php

namespace App\Http\Middleware;

use App\Services\ApiTokenService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Проверка Bearer-токена API. Без токена, с неизвестным или отозванным — 401.
 * Найденный токен кладётся в атрибуты запроса: по нему считается лимит запросов.
 */
class AuthenticateApiToken
{
    public function __construct(private ApiTokenService $tokens) {}

    public function handle(Request $request, Closure $next): Response
    {
        $token = $this->tokens->findActive($request->bearerToken());

        if ($token === null) {
            return response()
                ->json(['message' => 'Требуется действующий API-токен.'], Response::HTTP_UNAUTHORIZED, [], JSON_UNESCAPED_UNICODE)
                ->header('WWW-Authenticate', 'Bearer');
        }

        $this->tokens->touch($token);
        $request->attributes->set('api_token', $token);

        return $next($request);
    }
}
