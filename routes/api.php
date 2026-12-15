<?php

use App\Http\Controllers\Api\PollStatsController;
use Illuminate\Support\Facades\Route;

/*
| API статистики. Токен проверяется раньше привязки модели (см. bootstrap/app.php),
| поэтому без токена ответ 401 даже для несуществующего опроса.
*/
Route::middleware(['api.token', 'throttle:api-token'])->group(function () {
    Route::get('polls/{poll}/stats', [PollStatsController::class, 'show'])
        ->whereNumber('poll')
        ->name('api.polls.stats');
});
