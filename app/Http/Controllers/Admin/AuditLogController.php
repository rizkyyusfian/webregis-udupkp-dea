<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate(['actor_id' => ['nullable', 'integer', 'exists:users,id'], 'action' => ['nullable', 'string', 'max:120'], 'subject_type' => ['nullable', 'string', 'max:255'], 'from' => ['nullable', 'date'], 'until' => ['nullable', 'date', 'after_or_equal:from']]);
        $logs = ActivityLog::with('actor')->when($filters['actor_id'] ?? null, fn ($q, $v) => $q->where('actor_id', $v))
            ->when($filters['action'] ?? null, fn ($q, $v) => $q->where('action', 'like', "%{$v}%"))
            ->when($filters['subject_type'] ?? null, fn ($q, $v) => $q->where('subject_type', $v))
            ->when($filters['from'] ?? null, fn ($q, $v) => $q->whereDate('created_at', '>=', $v))
            ->when($filters['until'] ?? null, fn ($q, $v) => $q->whereDate('created_at', '<=', $v))->latest()->paginate(50)->withQueryString();

        return view('admin.audit.index', ['logs' => $logs, 'admins' => User::whereNotNull('username')->orderBy('name')->get()]);
    }
}
