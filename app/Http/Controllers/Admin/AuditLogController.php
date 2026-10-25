<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public const CATEGORIES = [
        'appointment' => 'Appointments',
        'auth' => 'Sign-in activity',
        'account' => 'Account changes',
        'staff' => 'Staff and roles',
        'service' => 'Services',
        'availability' => 'Opening hours',
        'closure' => 'Closures',
        'settings' => 'Booking rules',
        'report' => 'Report exports',
    ];

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'category' => ['nullable', 'in:'.implode(',', array_keys(self::CATEGORIES))],
            'actor' => ['nullable', 'string', 'max:100'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ]);

        $logs = AuditLog::query()
            ->with('user')
            ->when($filters['category'] ?? null, fn ($q, $c) => $q->where('event', 'like', $c.'.%'))
            ->when($filters['actor'] ?? null, fn ($q, $actor) => $q->whereHas('user', fn ($u) => $u
                ->where('email', 'like', '%'.addcslashes($actor, '%_\\').'%')
                ->orWhere('name', 'like', '%'.addcslashes($actor, '%_\\').'%')))
            ->when($filters['from'] ?? null, fn ($q, $from) => $q->where('created_at', '>=', $from.' 00:00:00'))
            ->when($filters['to'] ?? null, fn ($q, $to) => $q->where('created_at', '<=', $to.' 23:59:59'))
            ->latest('created_at')
            ->latest('id')
            ->paginate(30)
            ->withQueryString();

        return view('admin.audit.index', [
            'logs' => $logs,
            'filters' => $filters,
            'categories' => self::CATEGORIES,
        ]);
    }
}
