<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ActivityLogController extends Controller
{
    public function __invoke(Request $request): View
    {
        $filters = $request->validate([
            'action' => ['nullable', Rule::in(array_keys(ActivityLogger::LABELS))],
            'q' => ['nullable', 'string', 'max:50'],
        ]);

        $logs = ActivityLog::query()
            ->with('user:id,name,username')
            ->when($filters['action'] ?? null, fn ($q, $a) => $q->where('action', $a))
            ->when($filters['q'] ?? null, fn ($q, $term) => $q->where(fn ($q) => $q
                ->where('description', 'like', "%{$term}%")
                ->orWhereHas('user', fn ($q) => $q->where('name', 'like', "%{$term}%"))))
            ->latest('id')
            ->paginate(30)
            ->withQueryString();

        return view('activity-log.index', [
            'logs' => $logs,
            'filters' => $filters,
            'actions' => ActivityLogger::LABELS,
        ]);
    }
}
