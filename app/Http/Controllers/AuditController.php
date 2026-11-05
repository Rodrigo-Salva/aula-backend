<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Illuminate\Http\Request;

class AuditController extends Controller
{
    public function index(Request $request)
    {
        $logs = AuditLog::with('user')->when($request->filled('type'), fn ($q) => $q->where('subject_type', $request->query('type')))->latest('id')->paginate(25)->withQueryString();

        return view('audit.index', ['logs' => $logs, 'types' => AuditLog::distinct()->orderBy('subject_type')->pluck('subject_type')]);
    }
}
