<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\DomainRuleException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CategoryRequest;
use App\Models\Category;
use App\Services\CategoryService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function __construct(private readonly CategoryService $categories) {}

    public function index(): View
    {
        Gate::authorize('viewAny', Category::class);

        // Количество опросов считается подзапросом в том же SQL (без N+1),
        // мягко удалённые опросы не учитываются.
        $categories = Category::query()
            ->withCount('polls')
            ->orderBy('title')
            ->get();

        return view('admin.categories.index', compact('categories'));
    }

    public function create(): View
    {
        Gate::authorize('create', Category::class);

        return view('admin.categories.form', ['category' => new Category]);
    }

    public function store(CategoryRequest $request): RedirectResponse
    {
        try {
            $this->categories->create($request->validated('title'));
        } catch (UniqueConstraintViolationException) {
            return $this->duplicateTitle();
        }

        return redirect()->route('admin.categories.index')->with('success', 'Категория создана.');
    }

    public function edit(Category $category): View
    {
        Gate::authorize('update', $category);

        return view('admin.categories.form', compact('category'));
    }

    public function update(CategoryRequest $request, Category $category): RedirectResponse
    {
        try {
            $this->categories->update($category, $request->validated('title'));
        } catch (UniqueConstraintViolationException) {
            return $this->duplicateTitle();
        }

        return redirect()->route('admin.categories.index')->with('success', 'Категория сохранена.');
    }

    public function destroy(Category $category): RedirectResponse
    {
        Gate::authorize('delete', $category);

        try {
            $this->categories->delete($category);
        } catch (DomainRuleException $exception) {
            return redirect()->route('admin.categories.index')->with('error', $exception->getMessage());
        }

        return redirect()->route('admin.categories.index')->with('success', 'Категория удалена.');
    }

    /**
     * Защита от гонки: две одновременные формы с одинаковым заголовком
     * прошли валидацию, но уникальный индекс в БД пропустил только одну.
     */
    private function duplicateTitle(): RedirectResponse
    {
        return back()->withInput()->withErrors([
            'title' => 'Категория с таким заголовком уже существует.',
        ]);
    }
}
