<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditLogWebController extends Controller
{
    /**
     * Display a paginated list of system audit logs.
     * Restricted strictly to administrators.
     */
    public function index(Request $request): View
    {
        if (! $request->user()->isAdmin()) {
            abort(403, 'Akses Ditolak: Hanya Administrator yang berhak mengakses jejak Audit Logs platform.');
        }

        $auditLogs = AuditLog::with('user')->latest('created_at')->paginate(15);

        return view('dashboard.audit-logs', compact('auditLogs'));
    }
}
