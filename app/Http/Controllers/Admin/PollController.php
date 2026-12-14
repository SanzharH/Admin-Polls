<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PollStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PollIndexRequest;
use App\Models\Category;
use App\Models\Poll;
use App\Services\PollListService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PollController extends Controller
{
    public function __construct(private readonly PollListService $polls) {}

    public function index(PollIndexRequest $request): View
    {
        return view('admin.polls.index', [
            'polls' => $this->polls->paginate($request->filters()),
            'filters' => $request->filters(),
            'categories' => Category::orderBy('title')->get(['id', 'title']),
            'statuses' => PollStatus::cases(),
        ]);
    }

    public function deleted(): View
    {
        Gate::authorize('viewAny', Poll::class);

        return view('admin.polls.deleted', ['polls' => $this->polls->paginateDeleted()]);
    }

    public function show(Poll $poll): View
    {
        Gate::authorize('view', $poll);

        $poll->load(['category', 'questions.options'])->loadCount('responses');

        return view('admin.polls.show', compact('poll'));
    }

    public function destroy(Poll $poll): RedirectResponse
    {
        Gate::authorize('delete', $poll);

        $this->polls->delete($poll);

        return redirect()->route('admin.polls.index')->with('success', "Опрос «{$poll->title}» удалён.");
    }
}
