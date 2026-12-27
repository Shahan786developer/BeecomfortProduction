<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\Process;
use App\Models\ProductionEntry;
use Illuminate\Http\Request;

class WeeklyReportController extends Controller
{
    public function index(Request $request)
    {
        return view('reports.weekly', $this->reportData($request, true));
    }

    public function print(Request $request)
    {
        return view('reports.weekly-print', $this->reportData($request, false));
    }

    private function reportData(Request $request, bool $paginate): array
    {
        $dateFilter = resolve_date_filter($request);
        $employees = Employee::query()->orderBy('name')->get(['id', 'name', 'designation']);
        $employeeId = $request->filled('employee_id') ? (int) $request->query('employee_id') : null;

        $makeQuery = function () use ($dateFilter, $employeeId) {
            $query = ProductionEntry::query()
                ->with(['employee', 'process', 'items.article', 'items.color'])
                ->when($employeeId, fn ($sub) => $sub->where('employee_id', $employeeId));

            apply_date_filter($query, 'entry_date', $dateFilter['from'], $dateFilter['to']);

            return $query;
        };

        $summaryQuery = $makeQuery();

        $summary = [
            'entries' => (clone $summaryQuery)->count(),
            'std_qty' => (int) (clone $summaryQuery)->sum('total_std_qty'),
            'plus_qty' => (int) (clone $summaryQuery)->sum('total_plus_qty'),
            'qty' => (int) (clone $summaryQuery)->sum('total_qty'),
            'amount' => round((float) (clone $summaryQuery)->sum('total_amount'), 2),
        ];

        $processSummaries = Process::query()
            ->orderBy('sort_order')
            ->get()
            ->map(function (Process $process) use ($dateFilter, $employeeId) {
                $query = ProductionEntry::query()
                    ->where('process_id', $process->id)
                    ->when($employeeId, fn ($sub) => $sub->where('employee_id', $employeeId));

                apply_date_filter($query, 'entry_date', $dateFilter['from'], $dateFilter['to']);

                $entries = (clone $query)->count();

                return [
                    'process' => $process,
                    'entries' => $entries,
                    'qty' => (int) (clone $query)->sum('total_qty'),
                    'amount' => round((float) (clone $query)->sum('total_amount'), 2),
                ];
            })
            ->filter(fn (array $row) => $row['entries'] > 0)
            ->values();

        $ordered = $makeQuery()
            ->orderByDesc('entry_date')
            ->orderByDesc('id');

        $entries = $paginate
            ? $ordered->paginate(12)->withQueryString()
            : $ordered->get();

        $selectedEmployee = $employeeId ? $employees->firstWhere('id', $employeeId) : null;

        return [
            'entries' => $entries,
            'summary' => $summary,
            'processSummaries' => $processSummaries,
            'employees' => $employees,
            'employeeId' => $employeeId,
            'selectedEmployee' => $selectedEmployee,
            'from' => $dateFilter['from'],
            'to' => $dateFilter['to'],
            'all' => $dateFilter['all'],
            'isDefaultRange' => $dateFilter['is_default'],
            'isPrint' => ! $paginate,
        ];
    }
}
