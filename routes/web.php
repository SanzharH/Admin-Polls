<?php

use App\Http\Controllers\Admin\ApiTokenController;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\PollActionController;
use App\Http\Controllers\Admin\PollController;
use App\Http\Controllers\Admin\PollStatsController;
use App\Http\Controllers\Admin\ResponseController;
use App\Http\Controllers\Admin\ShortLinkController;
use App\Http\Controllers\PublicPollController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/admin');

/*
|--------------------------------------------------------------------------
| Админ-панель: все адреса начинаются с /admin
|--------------------------------------------------------------------------
*/

Route::prefix('admin')->name('admin.')->group(function (): void {
    Route::middleware('guest')->group(function (): void {
        Route::get('login', [AuthController::class, 'showLogin'])->name('login');
        Route::post('login', [AuthController::class, 'login'])->name('login.attempt');
    });

    // auth — только после входа; staff — только admin/analyst;
    // analyst.readonly — любой изменяющий запрос аналитика получает 403.
    // Конкретные права дополнительно проверяются Policy в контроллерах.
    Route::middleware(['auth', 'staff', 'analyst.readonly'])->group(function (): void {
        Route::post('logout', [AuthController::class, 'logout'])->name('logout');

        Route::get('/', DashboardController::class)->name('dashboard');
        Route::get('audit', [AuditLogController::class, 'index'])->name('audit.index');

        Route::get('api-tokens', [ApiTokenController::class, 'index'])->name('api-tokens.index');
        Route::post('api-tokens', [ApiTokenController::class, 'store'])->name('api-tokens.store');
        Route::post('api-tokens/{apiToken}/revoke', [ApiTokenController::class, 'revoke'])->name('api-tokens.revoke');

        Route::resource('categories', CategoryController::class)->except('show');

        Route::get('polls', [PollController::class, 'index'])->name('polls.index');
        Route::get('polls/deleted', [PollController::class, 'deleted'])->name('polls.deleted');
        Route::get('polls/create', [PollController::class, 'create'])->name('polls.create');
        Route::post('polls', [PollController::class, 'store'])->name('polls.store');
        Route::get('polls/{poll}/edit', [PollController::class, 'edit'])->name('polls.edit');
        Route::put('polls/{poll}', [PollController::class, 'update'])->name('polls.update');
        // withTrashed: удалённый опрос можно открыть для просмотра.
        Route::get('polls/{poll}', [PollController::class, 'show'])->name('polls.show')->withTrashed();
        Route::delete('polls/{poll}', [PollController::class, 'destroy'])->name('polls.destroy');
        Route::post('polls/{poll}/status', [PollActionController::class, 'changeStatus'])->name('polls.status');
        Route::post('polls/{poll}/copy', [PollActionController::class, 'copy'])->name('polls.copy');

        // Короткие ссылки: {shortLink} ищется только среди ссылок этого опроса (scopeBindings).
        Route::scopeBindings()->prefix('polls/{poll}/links')->name('polls.links.')->group(function (): void {
            Route::get('/', [ShortLinkController::class, 'index'])->name('index');
            Route::post('/', [ShortLinkController::class, 'store'])->name('store');
            Route::post('{shortLink}/activate', [ShortLinkController::class, 'activate'])->name('activate');
            Route::post('{shortLink}/deactivate', [ShortLinkController::class, 'deactivate'])->name('deactivate');
            Route::delete('{shortLink}', [ShortLinkController::class, 'destroy'])->name('destroy');
        });

        // Ответы: просмотр и выгрузка доступны и для удалённого опроса.
        Route::get('polls/{poll}/responses', [ResponseController::class, 'index'])->name('polls.responses.index')->withTrashed();
        Route::get('polls/{poll}/responses/export', [ResponseController::class, 'export'])->name('polls.responses.export')->withTrashed();
        Route::get('polls/{poll}/stats', [PollStatsController::class, 'show'])->name('polls.stats')->withTrashed();
        Route::scopeBindings()->group(function (): void {
            Route::post('polls/{poll}/responses/{response}/exclude', [ResponseController::class, 'exclude'])->name('polls.responses.exclude');
            Route::post('polls/{poll}/responses/{response}/include', [ResponseController::class, 'include'])->name('polls.responses.include');
        });
    });
});

/*
|--------------------------------------------------------------------------
| Прохождение опроса по короткой ссылке (вариант 7: 12 символов [a-f0-9])
|--------------------------------------------------------------------------
*/
Route::get('{code}', [PublicPollController::class, 'show'])
    ->where('code', '[a-f0-9]{12}')
    ->name('public.poll');
Route::post('{code}', [PublicPollController::class, 'submit'])
    ->where('code', '[a-f0-9]{12}')
    ->middleware('throttle:poll-submit')
    ->name('public.poll.submit');
