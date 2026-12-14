<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Paginator::defaultView('partials.pagination');

        // Обращение к незагруженной связи в разработке выбрасывает исключение — так N+1 видно сразу.
        Model::preventLazyLoading(! $this->app->isProduction());

        // Не более N отправок ответов в минуту с одного IP; сверх лимита — 429.
        RateLimiter::for('poll-submit', fn (Request $request) => Limit::perMinute((int) config('polls.submit_per_minute'))->by($request->ip()));
    }
}
