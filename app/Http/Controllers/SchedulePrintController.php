<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class SchedulePrintController extends Controller
{
    public function __invoke(Request $request)
    {
        Gate::authorize('viewAny', Employee::class);
        $data = $request->validate([
            'month' => ['required', 'date_format:Y-m', 'after_or_equal:1900-01', 'before_or_equal:2100-12'],
            'page' => ['sometimes', 'integer', 'min:1'],
        ]);

        $month = CarbonImmutable::createFromFormat('!Y-m', $data['month']);
        $company = $request->user()->company;
        $schedule = DB::table('monthly_schedules')
            ->where('company_id', $company->id)
            ->where('month', $month->format('Y-m'))
            ->firstOrFail();
        $snapshot = DB::table('monthly_schedule_revisions')
            ->where('monthly_schedule_id', $schedule->id)
            ->where('revision', $schedule->revision)
            ->value('snapshot');
        abort_if($snapshot === null, 404);

        $saved = json_decode($snapshot, true, flags: JSON_THROW_ON_ERROR);
        $employees = $saved['employees'] ?? [];
        $perPage = 100;
        $total = count($employees);
        $pages = max(1, (int) ceil($total / $perPage));
        $page = (int) ($data['page'] ?? 1);
        abort_if($page > $pages, 404);

        $days = [];
        for ($date = $month; $date <= $month->endOfMonth(); $date = $date->addDay()) {
            $days[] = $date->day;
        }

        return response()->view('schedule-print', [
            'company' => $company->name,
            'month' => $month->format('m/Y'),
            'monthQuery' => $month->format('Y-m'),
            'revision' => $schedule->revision,
            'days' => $days,
            'employees' => array_slice($employees, ($page - 1) * $perPage, $perPage),
            'total' => $total,
            'page' => $page,
            'pages' => $pages,
            'generatedAt' => now()->format('d/m/Y H:i'),
        ])->header('Cache-Control', 'private, no-store');
    }
}
