<?php

namespace App\Http\Controllers;

use App\Models\CashPayment;
use App\Models\Employee;
use App\Models\ProductionEntry;
use App\Services\InventoryService;

class DashboardController extends Controller
{
    public function index(InventoryService $inventory)
    {
        $stats = $inventory->totals();
        $wip = collect($inventory->wipRows())->sortByDesc('remaining_total')->values();
        $stockRows = collect($inventory->stockRows())->sortByDesc('complete_total')->take(5)->values();
        $stockSummary = $inventory->stockSummary();

        $recent = ProductionEntry::query()
            ->with(['process', 'employee'])
            ->orderByDesc('entry_date')
            ->orderByDesc('id')
            ->limit(6)
            ->get();

        $recentPayments = CashPayment::query()
            ->with('employee')
            ->orderByDesc('payment_date')
            ->orderByDesc('id')
            ->limit(4)
            ->get();

        $counts = [
            'employees' => Employee::query()->where('is_active', true)->count(),
            'entries' => ProductionEntry::query()->count(),
            'paid_month' => (float) CashPayment::query()
                ->whereBetween('payment_date', [now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString()])
                ->sum('amount'),
        ];

        return view('dashboard', compact('stats', 'wip', 'stockRows', 'stockSummary', 'recent', 'recentPayments', 'counts'));
    }
}
