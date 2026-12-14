<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PollEditMode;
use App\Enums\PollStatus;
use App\Enums\QuestionType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PollIndexRequest;
use App\Http\Requests\Admin\PollRequest;
use App\Models\Category;
use App\Models\Poll;
use App\Services\PollListService;
use App\Services\PollService;
use App\Services\PollStatusService;
use App\Support\DisplayTime;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PollController extends Controller
{
    public function __construct(
        private readonly PollListService $polls,
        private readonly PollService $pollService,
    ) {}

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

    public function show(Poll $poll, PollStatusService $statuses): View
    {
        Gate::authorize('view', $poll);

        $poll->load(['category', 'questions.options'])->loadCount('responses');

        return view('admin.polls.show', [
            'poll' => $poll,
            'publicationProblems' => $poll->isDraft() && ! $poll->trashed() ? $statuses->publicationProblems($poll) : [],
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Poll::class);

        return $this->form(new Poll, PollEditMode::Full);
    }

    public function store(PollRequest $request): RedirectResponse
    {
        try {
            $poll = $this->pollService->create($request->pollData(), $request->user());
        } catch (UniqueConstraintViolationException) {
            return back()->withInput()->with('error', 'Варианты ответа в одном вопросе должны быть уникальны.');
        }

        return redirect()->route('admin.polls.show', $poll)->with('success', 'Опрос создан (черновик).');
    }

    public function edit(Poll $poll): View
    {
        Gate::authorize('update', $poll);

        return $this->form($poll, $this->pollService->editMode($poll));
    }

    public function update(PollRequest $request, Poll $poll): RedirectResponse
    {
        try {
            $this->pollService->update($poll, $request->pollData());
        } catch (UniqueConstraintViolationException) {
            return back()->withInput()->with('error', 'Варианты ответа в одном вопросе должны быть уникальны.');
        }

        return redirect()->route('admin.polls.show', $poll)->with('success', 'Опрос сохранён.');
    }

    public function destroy(Poll $poll): RedirectResponse
    {
        Gate::authorize('delete', $poll);

        $this->polls->delete($poll);

        return redirect()->route('admin.polls.index')->with('success', "Опрос «{$poll->title}» удалён.");
    }

    /**
     * Форма опроса. После ошибки валидации вопросы берутся из old(),
     * поэтому динамически добавленные вопросы и варианты не теряются.
     */
    private function form(Poll $poll, PollEditMode $mode): View
    {
        $poll->loadMissing('questions.options');

        $questions = old('questions', $poll->questions->map(fn ($question) => [
            'id' => $question->id,
            'type' => $question->type->value,
            'text' => $question->text,
            'is_required' => $question->is_required ? '1' : '0',
            'min_choices' => $question->min_choices,
            'max_choices' => $question->max_choices,
            'scale_max' => $question->scale_max,
            'options' => $question->options->map(fn ($option) => ['id' => $option->id, 'text' => $option->text])->all(),
        ])->all());

        return view('admin.polls.form', [
            'poll' => $poll,
            'mode' => $mode,
            'questions' => is_array($questions) ? $questions : [],
            'categories' => Category::orderBy('title')->get(['id', 'title']),
            'types' => QuestionType::cases(),
            'startsAt' => old('starts_at', DisplayTime::toInput($poll->starts_at)),
            'endsAt' => old('ends_at', DisplayTime::toInput($poll->ends_at)),
        ]);
    }
}
