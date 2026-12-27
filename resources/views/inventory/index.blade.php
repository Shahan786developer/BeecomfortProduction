@extends('layouts.app')

@section('title', 'Inventory')

@section('content')
    <div class="page-heading">
        <div class="page-heading-icon"><i class="bi bi-boxes"></i></div>
        <div class="page-heading-text">
            <h1>Inventory</h1>
            <p>Finished goods from Complete Production, minus packed and damaged pieces, plus work still in process.</p>
        </div>
        <div class="page-heading-actions">
            <a href="{{ route('reports.cross-check') }}" class="btn btn-light">
                <i class="bi bi-clipboard-check"></i> Cross-check Report
            </a>
            <a href="{{ route('complete.create') }}" class="btn btn-primary">
                <i class="bi bi-plus-lg"></i> New Complete Entry
            </a>
            <a href="{{ route('complete.index') }}" class="btn btn-light">
                <i class="bi bi-check2-circle"></i> Complete Production
            </a>
        </div>
    </div>

    <div class="inventory-note">
        <i class="bi bi-info-circle-fill"></i>
        <span>
            Stock is updated automatically. Complete Production adds finished pieces; Packing and Damage Products deduct them.
            Available stock = Complete − Packed − Damaged.
        </span>
    </div>

    <div class="summary-strip">
        <div class="summary-item">
            <small>Pieces in Stock</small>
            <strong>{{ format_qty($stockSummary['pieces']) }}</strong>
        </div>
        <div class="summary-item">
            <small>Stock Value</small>
            <strong>{{ money($stockSummary['value']) }}</strong>
        </div>
        <div class="summary-item">
            <small>Articles in Stock</small>
            <strong>{{ format_qty($stockSummary['articles']) }}</strong>
        </div>
    </div>

    <div class="table-card mb-4">
        <div class="list-toolbar">
            <form method="GET" action="{{ route('inventory.index') }}" class="toolbar-form">
                <div class="toolbar-search">
                    <i class="bi bi-search"></i>
                    <input type="text" name="q" value="{{ $q }}" class="form-control" placeholder="Search article or color…">
                </div>
                <button class="btn btn-light" type="submit"><i class="bi bi-funnel"></i> Filter</button>
                @if ($q !== '')
                    <a href="{{ route('inventory.index') }}" class="btn btn-light" title="Clear search"><i class="bi bi-x-lg"></i></a>
                @endif
            </form>
            <span class="text-muted fs-7">
                {{ $stockRows->count() }} stock row{{ $stockRows->count() === 1 ? '' : 's' }}
                @if ($stockSummary['last_stock_in'])
                    · last stock in {{ display_date($stockSummary['last_stock_in']) }}
                @endif
            </span>
        </div>

        @if ($stockRows->isEmpty())
            <div class="empty-state">
                <div class="empty-icon"><i class="bi bi-box-seam"></i></div>
                <h5>{{ $q !== '' ? 'No stock matches your search' : 'No finished stock yet' }}</h5>
                <p>
                    {{ $q !== ''
                        ? 'Try a different article or color name.'
                        : 'Complete Production adds finished pieces to inventory automatically.' }}
                </p>
                @if ($q !== '')
                    <a href="{{ route('inventory.index') }}" class="btn btn-light btn-sm">Clear search</a>
                @else
                    <a href="{{ route('complete.create') }}" class="btn btn-primary btn-sm">
                        <i class="bi bi-plus-lg"></i> New Complete Entry
                    </a>
                @endif
            </div>
        @else
            <div class="table-responsive">
                <table class="table app-table table-scroll">
                    <thead>
                        <tr>
                            <th>Article / Color</th>
                            <th class="text-end">In Stock</th>
                            <th>Stock by Size</th>
                            <th class="text-end">Stock Value</th>
                            <th>Last Stock In</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($stockRows as $row)
                            <tr>
                                <td>
                                    <div class="fw-semibold">{{ $row['article'] }}</div>
                                    <div class="color-chip mt-1">
                                        <span style="background: {{ $row['color_code'] }};"></span>
                                        {{ $row['color'] }}
                                    </div>
                                </td>
                                <td class="text-end">
                                    <span class="badge-soft badge-soft-success">
                                        {{ format_qty($row['stock_total']) }} pcs
                                    </span>
                                    <div class="text-muted fs-8 mt-1">
                                        Complete {{ format_qty($row['complete_total']) }} · Packed {{ format_qty($row['packing_total']) }} · Damage {{ format_qty($row['damage_total']) }}
                                    </div>
                                </td>
                                <td>
                                    <div class="avail-sizes">
                                        @foreach ($row['stock'] as $size => $qty)
                                            @if ($qty > 0)
                                                <span class="avail-chip"><b>{{ $size }}</b> · {{ format_qty($qty) }}</span>
                                            @endif
                                        @endforeach
                                    </div>
                                </td>
                                <td class="text-end money">{{ money($row['stock_value']) }}</td>
                                <td class="text-muted fs-7 text-nowrap">{{ display_date($row['last_complete_date']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr class="table-total-row">
                            <td>Total</td>
                            <td class="text-end money">{{ format_qty($stockRows->sum(fn ($row) => $row['stock_total'])) }} pcs</td>
                            <td></td>
                            <td class="text-end money">{{ money($stockRows->sum(fn ($row) => $row['stock_value'])) }}</td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        @endif
    </div>

    <div class="app-card mb-4">
        <div class="card-head">
            <div>
                <h5><i class="bi bi-box-arrow-in-down me-1 text-primary"></i> Stock In — Complete Production</h5>
                <p>Each saved Complete entry adds its finished pieces to inventory.</p>
            </div>
            <a href="{{ route('complete.index') }}" class="btn btn-sm btn-light">View Complete Production</a>
        </div>

        @if ($stockIns->isEmpty())
            <div class="empty-state py-4">
                <p class="mb-0">No stock has been received from Complete Production yet.</p>
            </div>
        @else
            <div class="table-responsive">
                <table class="table app-table table-scroll">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Voucher</th>
                            <th>Employee</th>
                            <th>Items Received</th>
                            <th class="text-end">Qty</th>
                            <th class="text-end">Value</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($stockIns as $entry)
                            <tr>
                                <td class="text-muted fs-7 text-nowrap">{{ display_date($entry->entry_date) }}</td>
                                <td>
                                    <a href="{{ route('complete.edit', $entry) }}" class="fw-semibold font-monospace">
                                        {{ $entry->voucher_no }}
                                    </a>
                                </td>
                                <td>{{ $entry->employee->name }}</td>
                                <td>
                                    <div class="stock-in-items">
                                        @foreach ($entry->items as $item)
                                            <span class="stock-in-item">
                                                {{ $item->article?->name ?? 'Unknown article' }} /
                                                {{ $item->color?->name ?? 'Unknown color' }}
                                                <b>{{ format_qty($item->total_qty) }}</b>
                                            </span>
                                        @endforeach
                                    </div>
                                </td>
                                <td class="text-end money">{{ format_qty($entry->total_qty) }}</td>
                                <td class="text-end money">{{ money($entry->total_amount) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="d-flex justify-content-between align-items-center p-3 border-top">
                <span class="text-muted fs-7">
                    Showing {{ $stockIns->firstItem() }}–{{ $stockIns->lastItem() }} of {{ $stockIns->total() }}
                </span>
                {{ $stockIns->links() }}
            </div>
        @endif
    </div>

    <div class="app-card">
        <div class="card-head">
            <div>
                <h5><i class="bi bi-scissors me-1 text-primary"></i> Cutting — Cut but Not Yet Ruffled</h5>
                <p>These pieces are cut in Cutting but have not been picked up by the Ruff stage.</p>
            </div>
            <a href="{{ route('cutting.index') }}" class="btn btn-sm btn-light">View Cutting Production</a>
        </div>

        @if ($cuttingWip->isEmpty())
            <div class="empty-state py-4">
                <p class="mb-0">No cut work is waiting for the Ruff stage.</p>
            </div>
        @else
            <div class="table-responsive">
                <table class="table app-table table-scroll">
                    <thead>
                        <tr>
                            <th>Article / Color</th>
                            <th class="text-end">Cut</th>
                            <th class="text-end">Ruff</th>
                            <th class="text-end">Waiting</th>
                            <th>Waiting by Size</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($cuttingWip as $row)
                            <tr>
                                <td>
                                    <div class="fw-semibold">{{ $row['article'] }}</div>
                                    <div class="color-chip mt-1">
                                        <span style="background: {{ $row['color_code'] }};"></span>
                                        {{ $row['color'] }}
                                    </div>
                                </td>
                                <td class="text-end money">{{ format_qty($row['cutting_total']) }}</td>
                                <td class="text-end money">{{ format_qty($row['ruff_total']) }}</td>
                                <td class="text-end">
                                    <span class="badge-soft badge-soft-warning">{{ format_qty($row['cutting_remaining_total']) }} pcs</span>
                                </td>
                                <td>
                                    <div class="avail-sizes">
                                        @foreach ($row['cutting_remaining'] as $size => $qty)
                                            @if ($qty > 0)
                                                <span class="avail-chip"><b>{{ $size }}</b> · {{ format_qty($qty) }}</span>
                                            @endif
                                        @endforeach
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <div class="app-card">
        <div class="card-head">
            <div>
                <h5><i class="bi bi-scissors me-1 text-primary"></i> Ruff — Waiting to be Completed</h5>
                <p>These pieces are produced in Ruff but have not reached Complete production yet.</p>
            </div>
            <a href="{{ route('ruff.index') }}" class="btn btn-sm btn-light">View Ruff Production</a>
        </div>

        @if ($wip->isEmpty())
            <div class="empty-state py-4">
                <p class="mb-0">No Ruff work is waiting. All produced pieces are completed.</p>
            </div>
        @else
            <div class="table-responsive">
                <table class="table app-table table-scroll">
                    <thead>
                        <tr>
                            <th>Article / Color</th>
                            <th class="text-end">Ruff</th>
                            <th class="text-end">Completed</th>
                            <th class="text-end">Waiting</th>
                            <th>Waiting by Size</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($wip as $row)
                            <tr>
                                <td>
                                    <div class="fw-semibold">{{ $row['article'] }}</div>
                                    <div class="color-chip mt-1">
                                        <span style="background: {{ $row['color_code'] }};"></span>
                                        {{ $row['color'] }}
                                    </div>
                                </td>
                                <td class="text-end money">{{ format_qty($row['ruff_total']) }}</td>
                                <td class="text-end money">{{ format_qty($row['complete_total']) }}</td>
                                <td class="text-end">
                                    <span class="badge-soft badge-soft-warning">{{ format_qty($row['remaining_total']) }} pcs</span>
                                </td>
                                <td>
                                    <div class="avail-sizes">
                                        @foreach ($row['remaining'] as $size => $qty)
                                            @if ($qty > 0)
                                                <span class="avail-chip"><b>{{ $size }}</b> · {{ format_qty($qty) }}</span>
                                            @endif
                                        @endforeach
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <div class="app-card">
        <div class="card-head">
            <div>
                <h5><i class="bi bi-box-seam me-1 text-primary"></i> Packing — Completed but Not Yet Packed or Damaged</h5>
                <p>Finished pieces available to pack. Packing or marking damaged removes them from this list.</p>
            </div>
            <div class="d-flex gap-2">
                <a href="{{ route('damage.index') }}" class="btn btn-sm btn-light"><i class="bi bi-exclamation-diamond"></i> Damage</a>
                <a href="{{ route('packing.index') }}" class="btn btn-sm btn-light">View Packing Production</a>
            </div>
        </div>

        @if ($packingWip->isEmpty())
            <div class="empty-state py-4">
                <p class="mb-0">No completed pieces are waiting to be packed. Everything is either packed or marked damaged.</p>
            </div>
        @else
            <div class="table-responsive">
                <table class="table app-table table-scroll">
                    <thead>
                        <tr>
                            <th>Article / Color</th>
                            <th class="text-end">Complete</th>
                            <th class="text-end">Damaged</th>
                            <th class="text-end">Packed</th>
                            <th class="text-end">Waiting to Pack</th>
                            <th>Waiting by Size</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($packingWip as $row)
                            <tr>
                                <td>
                                    <div class="fw-semibold">{{ $row['article'] }}</div>
                                    <div class="color-chip mt-1">
                                        <span style="background: {{ $row['color_code'] }};"></span>
                                        {{ $row['color'] }}
                                    </div>
                                </td>
                                <td class="text-end money">{{ format_qty($row['complete_total']) }}</td>
                                <td class="text-end money">{{ format_qty($row['damage_total']) }}</td>
                                <td class="text-end money">{{ format_qty($row['packing_total']) }}</td>
                                <td class="text-end">
                                    <span class="badge-soft badge-soft-warning">{{ format_qty($row['packing_available_total']) }} pcs</span>
                                </td>
                                <td>
                                    <div class="avail-sizes">
                                        @foreach ($row['packing_available'] as $size => $qty)
                                            @if ($qty > 0)
                                                <span class="avail-chip"><b>{{ $size }}</b> · {{ format_qty($qty) }}</span>
                                            @endif
                                        @endforeach
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
@endsection
