<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;

class AuditLogController extends Controller
{
    public function __invoke()
    {
        $logs = AuditLog::with('user')->latest('created_at')->latest('id')->paginate(50);

        return view('admin.audit-log', compact('logs'));
    }
}
