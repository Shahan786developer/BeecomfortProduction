<?php

namespace App\Http\Controllers;

use App\Services\InventoryService;

class CrossCheckReportController extends Controller
{
    public function index(InventoryService $inventory)
    {
        return view('reports.cross-check', $this->reportData($inventory) + ['isPrint' => false]);
    }

    public function print(InventoryService $inventory)
    {
        return view('reports.cross-check-print', $this->reportData($inventory) + ['isPrint' => true]);
    }

    private function reportData(InventoryService $inventory): array
    {
        $rows = collect($inventory->crossCheckRows());
        $totals = $inventory->crossCheckTotals($rows->all());

        return [
            'rows' => $rows,
            'totals' => $totals,
            'completeValue' => round((float) $rows->sum('complete_value'), 2),
            'packingValue' => round((float) $rows->sum('packing_value'), 2),
        ];
    }
}
