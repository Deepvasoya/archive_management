<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Spatie\Activitylog\Models\Activity;

class LogController extends Controller
{
    public function index(Request $request)
    {
        $logs = Activity::with('causer')
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json($logs);
    }
}
