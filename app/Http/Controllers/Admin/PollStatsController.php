<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PollStatsRequest;
use App\Models\Poll;
use App\Services\PollStatsService;
use Illuminate\View\View;

class PollStatsController extends Controller
{
    public function show(PollStatsRequest $request, Poll $poll, PollStatsService $stats): View
    {
        $filters = $request->filters();

        return view('admin.stats.show', [
            'poll' => $poll,
            'filters' => $filters,
            'links' => $poll->shortLinks()->withTrashed()->orderBy('id')->get(),
            'stats' => $stats->forPoll($poll, $filters),
        ]);
    }
}
