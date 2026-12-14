<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AuditIndexRequest;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/**
 * Журнал действий — только просмотр. Маршрутов для изменения и удаления записей нет.
 */
class AuditLogController extends Controller
{
    private const PER_PAGE = 30;

    public function index(AuditIndexRequest $request): View
    {
        $filters = $request->filters();
        $timezone = (string) config('polls.display_timezone');

        $logs = AuditLog::query()
            ->with('user')
            ->when($filters['user'], fn (Builder $query, int $userId) => $query->where('user_id', $userId))
            ->when($filters['entity'], fn (Builder $query, string $entity) => $query->where('entity_type', $entity))
            ->when($filters['from'], fn (Builder $query, string $from) => $query->where('created_at', '>=', Carbon::parse($from, $timezone)->startOfDay()->utc()))
            ->when($filters['to'], fn (Builder $query, string $to) => $query->where('created_at', '<=', Carbon::parse($to, $timezone)->endOfDay()->utc()))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        return view('admin.audit.index', [
            'logs' => $logs,
            'filters' => $filters,
            'users' => User::orderBy('login')->get(['id', 'login', 'role']),
            'entities' => AuditLog::ENTITY_LABELS,
        ]);
    }
}
