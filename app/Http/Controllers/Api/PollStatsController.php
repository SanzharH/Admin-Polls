<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\PollStatsResource;
use App\Models\Poll;
use App\Services\PollStatsService;

/**
 * GET /api/polls/{poll}/stats. Удалённый или несуществующий опрос — 404
 * (привязка модели без withTrashed).
 */
class PollStatsController extends Controller
{
    public function show(Poll $poll, PollStatsService $stats): PollStatsResource
    {
        return new PollStatsResource([
            'poll' => $poll,
            'stats' => $stats->forPoll($poll, ['link' => null, 'from' => null, 'to' => null]),
        ]);
    }
}
