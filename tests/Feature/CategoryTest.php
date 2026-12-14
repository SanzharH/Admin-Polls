<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Poll;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CategoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_creates_category_with_trimmed_title(): void
    {
        $this->actingAs($this->admin())
            ->post('/admin/categories', ['title' => '  Спорт  '])
            ->assertRedirect('/admin/categories')
            ->assertSessionHas('success', 'Категория создана.');

        $this->assertDatabaseHas('categories', ['title' => 'Спорт']);
    }

    public function test_title_must_be_unique_ignoring_case_and_surrounding_spaces(): void
    {
        Category::factory()->create(['title' => 'Спорт']);

        $this->actingAs($this->admin())
            ->post('/admin/categories', ['title' => ' спорт '])
            ->assertSessionHasErrors('title');

        $this->assertSame(1, Category::count());
    }

    public function test_title_length_is_validated(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post('/admin/categories', ['title' => ' ab '])->assertSessionHasErrors('title');
        $this->actingAs($admin)->post('/admin/categories', ['title' => str_repeat('я', 256)])->assertSessionHasErrors('title');
        $this->actingAs($admin)->post('/admin/categories', ['title' => ''])->assertSessionHasErrors('title');

        $this->assertSame(0, Category::count());
    }

    public function test_admin_renames_category_and_can_keep_own_title(): void
    {
        $category = Category::factory()->create(['title' => 'Спорт']);

        $this->actingAs($this->admin())
            ->put("/admin/categories/{$category->id}", ['title' => 'СПОРТ'])
            ->assertRedirect('/admin/categories')
            ->assertSessionHasNoErrors();

        $this->assertSame('СПОРТ', $category->fresh()->title);
    }

    public function test_list_shows_poll_count_without_deleted_polls_and_without_n_plus_one(): void
    {
        $sport = Category::factory()->create(['title' => 'Спорт']);
        Poll::factory()->count(3)->for($sport)->create();
        Poll::factory()->for($sport)->create()->delete();
        Category::factory()->count(5)->create();

        DB::enableQueryLog();
        $response = $this->actingAs($this->admin())->get('/admin/categories');
        $queries = count(DB::getQueryLog());

        $response->assertOk()->assertSeeInOrder(['Спорт', '3']);
        $this->assertSame(3, $response->viewData('categories')->firstWhere('id', $sport->id)->polls_count);

        // Ещё 10 категорий не добавляют запросов.
        Category::factory()->count(10)->create();
        DB::flushQueryLog();
        $this->actingAs($this->admin())->get('/admin/categories');
        $this->assertSame($queries, count(DB::getQueryLog()));
    }

    public function test_empty_category_can_be_deleted(): void
    {
        $category = Category::factory()->create();

        $this->actingAs($this->admin())
            ->delete("/admin/categories/{$category->id}")
            ->assertRedirect('/admin/categories')
            ->assertSessionHas('success');

        $this->assertModelMissing($category);
    }

    public function test_category_with_polls_including_deleted_cannot_be_deleted(): void
    {
        $category = Category::factory()->create(['title' => 'Питание']);
        Poll::factory()->for($category)->create();
        Poll::factory()->for($category)->create()->delete();

        $this->actingAs($this->admin())
            ->delete("/admin/categories/{$category->id}")
            ->assertRedirect('/admin/categories')
            ->assertSessionHas('error', 'Нельзя удалить категорию «Питание»: в ней 2 опроса (с учётом удалённых).');

        $this->assertModelExists($category);
    }

    public function test_category_with_only_deleted_poll_cannot_be_deleted(): void
    {
        $category = Category::factory()->create();
        Poll::factory()->for($category)->create()->delete();

        $this->actingAs($this->admin())
            ->delete("/admin/categories/{$category->id}")
            ->assertSessionHas('error', fn (string $message): bool => str_contains($message, '1 опрос'));

        $this->assertModelExists($category);
    }

    public function test_database_restricts_deleting_category_with_polls(): void
    {
        $category = Category::factory()->create();
        Poll::factory()->for($category)->create()->delete();

        $this->expectException(QueryException::class);

        DB::table('categories')->where('id', $category->id)->delete();
    }

    public function test_analyst_cannot_open_categories_section(): void
    {
        $category = Category::factory()->create();
        $analyst = $this->analyst();

        $this->actingAs($analyst)->get('/admin/categories')->assertForbidden();
        $this->actingAs($analyst)->post('/admin/categories', ['title' => 'Новая'])->assertForbidden();
        $this->actingAs($analyst)->put("/admin/categories/{$category->id}", ['title' => 'Новая'])->assertForbidden();
        $this->actingAs($analyst)->delete("/admin/categories/{$category->id}")->assertForbidden();

        $this->assertSame(1, Category::count());
    }
}
