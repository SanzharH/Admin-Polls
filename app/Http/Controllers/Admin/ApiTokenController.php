<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ApiTokenRequest;
use App\Models\ApiToken;
use App\Services\ApiTokenService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Страница «API-токены» (только администратор).
 */
class ApiTokenController extends Controller
{
    public function __construct(private ApiTokenService $tokens) {}

    public function index(): View
    {
        Gate::authorize('viewAny', ApiToken::class);

        return view('admin.api-tokens.index', ['tokens' => $this->tokens->list()]);
    }

    public function store(ApiTokenRequest $request): RedirectResponse
    {
        ['plain' => $plain] = $this->tokens->issue($request->validated('name'), $request->user());

        // Открытое значение — во flash-сессии: показывается на следующей странице и исчезает.
        return redirect()->route('admin.api-tokens.index')->with('created_token', $plain);
    }

    public function revoke(ApiToken $apiToken): RedirectResponse
    {
        Gate::authorize('revoke', $apiToken);
        $this->tokens->revoke($apiToken);

        return back()->with('success', "Токен «{$apiToken->name}» отозван.");
    }
}
