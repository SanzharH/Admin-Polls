<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\DomainRuleException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ChangePollStatusRequest;
use App\Models\Poll;
use App\Services\PollCopyService;
use App\Services\PollStatusService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Действия над опросом: смена статуса и копирование.
 */
class PollActionController extends Controller
{
    public function changeStatus(ChangePollStatusRequest $request, Poll $poll, PollStatusService $statuses): RedirectResponse
    {
        try {
            $statuses->changeStatus($poll, $request->targetStatus());
        } catch (DomainRuleException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', "Статус опроса изменён: {$poll->status->label()}.");
    }

    public function copy(Request $request, Poll $poll, PollCopyService $copier): RedirectResponse
    {
        Gate::authorize('copy', $poll);

        $copy = $copier->copy($poll, $request->user());

        return redirect()->route('admin.polls.show', $copy)->with('success', "Создана копия опроса: «{$copy->title}».");
    }
}
