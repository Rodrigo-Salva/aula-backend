<?php

namespace App\Http\Controllers\API\v1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\v1\AuditLogResource;
use App\Models\AuditLog;
use Illuminate\Http\Request;

class AuditController extends Controller
{
    public function index(Request $request)
    {
        $logs = AuditLog::with('user')
            ->when($request->filled('type'), fn ($q) => $q->where('subject_type', $request->query('type')))
            ->latest('id')->paginate($this->perPage($request, 25))->withQueryString();

        return AuditLogResource::collection($logs)->additional(['meta_types' => AuditLog::distinct()->orderBy('subject_type')->pluck('subject_type')]);
    }
}
