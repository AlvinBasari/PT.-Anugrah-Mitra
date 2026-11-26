<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use Illuminate\Http\Request;

class ActivityLogController extends Controller
{
    public function index(Request $request)
    {
        $query = ActivityLog::with('user')->latest();

        if ($request->filled('module')) {
            $query->where('module', $request->string('module')->toString());
        }

        if ($request->filled('action')) {
            $query->where('action', $request->string('action')->toString());
        }

        $logs = $query->paginate(25)->withQueryString();
        $modules = ActivityLog::select('module')->distinct()->pluck('module');

        return view('activity-logs.index', compact('logs', 'modules'));
    }
}
