<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $user = $request->user();

        return Inertia::render('Dashboard', [
            'administrator' => ['name' => $user->name],
            'company' => ['name' => $user->company->name],
            'activeEmployees' => $user->company->employees()->where('is_active', true)->count(),
            'recentSchedules' => DB::table('monthly_schedules')->where('company_id', $user->company_id)->orderByDesc('month')->limit(5)->get(['month', 'updated_at']),
        ]);
    }
}
