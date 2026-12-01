<?php

namespace App\Http\Controllers\Kepsek;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditTrailController extends Controller
{
    /**
     * Display immutable audit trail logs for the Kepala Sekolah.
     */
    public function index(Request $request): View
    {
        $selectedAction = trim((string) $request->query('action', ''));

        $logs = AuditLog::query()
            ->with('user')
            ->when($selectedAction !== '', fn ($query) => $query->where('action', $selectedAction))
            ->latest('created_at')
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        $actions = AuditLog::query()
            ->select('action')
            ->distinct()
            ->orderBy('action')
            ->pluck('action');

        return view('kepsek.audit-trail.index', [
            'logs' => $logs,
            'actions' => $actions,
            'selectedAction' => $selectedAction,
        ]);
    }
}
