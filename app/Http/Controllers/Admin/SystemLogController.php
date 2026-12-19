<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\{Competition, SystemLog};
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Nhật ký hệ thống: xem các thao tác sửa, xóa, đổi trạng thái dự án. */
class SystemLogController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:200'], 'actor' => ['nullable', 'string', 'max:200'],
            'competition_id' => ['nullable', 'integer'], 'action' => ['nullable', Rule::in(array_keys(SystemLog::ACTIONS))],
            'actor_type' => ['nullable', Rule::in(array_keys(SystemLog::ACTORS))],
            'from' => ['nullable', 'date'], 'to' => ['nullable', 'date'],
        ]);
        $logs = SystemLog::with('competition:id,name')
            ->when($filters['q'] ?? null, fn ($query, $keyword) => $query->where(fn ($query) => $query
                ->where('project_code', 'like', '%'.$keyword.'%')->orWhere('project_title', 'like', '%'.$keyword.'%')->orWhere('summary', 'like', '%'.$keyword.'%')))
            ->when($filters['actor'] ?? null, fn ($query, $actor) => $query->where('actor_name', 'like', '%'.$actor.'%'))
            ->when($filters['competition_id'] ?? null, fn ($query, $id) => $query->where('competition_id', $id))
            ->when($filters['action'] ?? null, fn ($query, $action) => $query->where('action', $action))
            ->when($filters['actor_type'] ?? null, fn ($query, $type) => $query->where('actor_type', $type))
            ->when($filters['from'] ?? null, fn ($query, $from) => $query->where('created_at', '>=', \Carbon\Carbon::parse($from)->startOfDay()))
            ->when($filters['to'] ?? null, fn ($query, $to) => $query->where('created_at', '<=', \Carbon\Carbon::parse($to)->endOfDay()))
            ->latest('id')->paginate(30)->withQueryString();

        return view('admin.system-logs.index', [
            'logs' => $logs, 'filters' => $filters,
            'competitions' => Competition::orderByDesc('id')->pluck('name', 'id'),
            'filtered' => collect($filters)->filter(fn ($value) => filled($value))->isNotEmpty(),
        ]);
    }
}
