<?php

namespace App\Http\Controllers;

use App\Models\Process;
use App\Models\ProductionEntry;
use App\Services\InventoryService;
use Illuminate\Http\Request;

class InventoryController extends Controller
{
    public function index(Request $request, InventoryService $inventory)
    {
        $q = trim((string) $request->query('q', ''));

        $stockRows = collect($inventory->stockRows($q));
        $stockSummary = $inventory->stockSummary();
        $wip = collect($inventory->wipRows())
            ->sortByDesc('remaining_total')
            ->values();

        $cuttingWip = collect($inventory->cuttingWipRows())
            ->sortByDesc('cutting_remaining_total')
            ->values();

        $packingWip = collect($inventory->packingAvailableRows())
            ->sortByDesc('packing_available_total')
            ->values();

        $complete = Process::query()->where('slug', 'complete')->firstOrFail();

        $stockIns = ProductionEntry::query()
            ->with(['employee', 'items.article', 'items.color'])
            ->where('process_id', $complete->id)
            ->orderByDesc('entry_date')
            ->orderByDesc('id')
            ->paginate(8)
            ->withQueryString();

        $stats = $inventory->totals();

        return view('inventory.index', compact(
            'q',
            'stockRows',
            'stockSummary',
            'wip',
            'stockIns',
            'cuttingWip',
            'packingWip',
            'stats'
        ));
    }
}
