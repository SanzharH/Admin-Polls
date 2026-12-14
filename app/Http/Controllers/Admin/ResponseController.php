<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ResponseIndexRequest;
use App\Models\Poll;
use App\Models\PollResponse;
use App\Services\ResponseCsvExporter;
use App\Services\ResponseQueryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Ответы на опрос: список, исключение из статистики, выгрузка CSV.
 */
class ResponseController extends Controller
{
    public function __construct(private ResponseQueryService $responses) {}

    public function index(ResponseIndexRequest $request, Poll $poll): View
    {
        $filters = $request->filters();

        return view('admin.responses.index', [
            'poll' => $poll,
            'filters' => $filters,
            'questions' => $poll->questions()->get(),
            'links' => $poll->shortLinks()->withTrashed()->orderBy('id')->get(),
            'responses' => $this->responses->paginate($poll, $filters),
        ]);
    }

    public function export(ResponseIndexRequest $request, Poll $poll, ResponseCsvExporter $exporter): StreamedResponse
    {
        $filters = $request->filters();
        $fileName = sprintf('poll-%d-responses-%s.csv', $poll->id, now(config('polls.display_timezone'))->format('Y-m-d-His'));

        return response()->streamDownload(
            function () use ($exporter, $poll, $filters): void {
                $output = fopen('php://output', 'w');
                $exporter->write($output, $poll, $filters);
                fclose($output);
            },
            $fileName,
            ['Content-Type' => 'text/csv; charset=UTF-8'],
        );
    }

    public function exclude(Poll $poll, PollResponse $response): RedirectResponse
    {
        return $this->setExcluded($response, true, "Ответ №{$response->id} исключён из статистики.");
    }

    public function include(Poll $poll, PollResponse $response): RedirectResponse
    {
        return $this->setExcluded($response, false, "Ответ №{$response->id} снова учитывается в статистике.");
    }

    private function setExcluded(PollResponse $response, bool $isExcluded, string $message): RedirectResponse
    {
        Gate::authorize('toggleExcluded', $response);

        $response->is_excluded = $isExcluded;
        $response->save();

        return back()->with('success', $message);
    }
}
