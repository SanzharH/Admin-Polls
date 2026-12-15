<?php

namespace Tests\Feature;

use App\Models\ApiToken;
use App\Models\Category;
use App\Models\Poll;
use App\Models\PollResponse;
use App\Models\ShortLink;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Route as RouteDefinition;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Обходит все зарегистрированные изменяющие маршруты /admin и проверяет,
 * что аналитик на каждом получает 403. Новые маршруты попадают в проверку автоматически.
 */
class AnalystMutatingRoutesTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @var list<string>
     */
    private const SKIPPED_URIS = ['admin/login', 'admin/logout'];

    public function test_analyst_gets_403_on_every_mutating_admin_route(): void
    {
        $parameters = $this->routeParameters();
        $analyst = $this->analyst();
        $checked = 0;

        foreach ($this->mutatingAdminRoutes() as $route) {
            $uri = preg_replace_callback('/\{(\w+)\??}/', function (array $match) use ($parameters, $route): string {
                $this->assertArrayHasKey($match[1], $parameters, "Нет тестового значения для параметра {$match[1]} в {$route->uri()}");

                return (string) $parameters[$match[1]];
            }, $route->uri());

            foreach (array_diff($route->methods(), ['GET', 'HEAD']) as $method) {
                $this->actingAs($analyst)
                    ->call($method, '/'.$uri)
                    ->assertForbidden();
                $checked++;
            }
        }

        $this->assertGreaterThan(0, $checked);
    }

    /**
     * @return list<RouteDefinition>
     */
    private function mutatingAdminRoutes(): array
    {
        return array_values(array_filter(
            Route::getRoutes()->getRoutes(),
            fn (RouteDefinition $route): bool => str_starts_with($route->uri(), 'admin')
                && ! in_array($route->uri(), self::SKIPPED_URIS, true)
                && array_diff($route->methods(), ['GET', 'HEAD']) !== [],
        ));
    }

    /**
     * Реальные записи для подстановки в параметры маршрутов.
     *
     * @return array<string, int>
     */
    private function routeParameters(): array
    {
        $poll = Poll::factory()->create();

        return [
            'category' => Category::factory()->create()->id,
            'poll' => $poll->id,
            'shortLink' => ShortLink::factory()->create(['poll_id' => $poll->id])->id,
            'response' => PollResponse::factory()->create(['poll_id' => $poll->id])->id,
            'apiToken' => ApiToken::factory()->create()->id,
        ];
    }
}
