@php
    $isPaginator = $entries instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator;
@endphp

<div class="report-summary-grid">
    <div class="report-summary-item">
        <small>Work Entries</small>
        <strong>{{ format_qty($summary['entries']) }}</strong>
    </div>
    <div class="report-summary-item">
        <small>Std 32–42</small>
        <strong>{{ format_dozen($summary['std_qty'] / 12) }} dz</strong>
        <span>{{ format_qty($summary['std_qty']) }} pcs</span>
    </div>
    <div class="report-summary-item">
        <small>Plus 44–50</small>
        <strong>{{ format_qty($summary['plus_qty']) }} pcs</strong>
    </div>
    <div class="report-summary-item">
        <small>Total Quantity</small>
        <strong>{{ format_qty($summary['qty']) }} pcs</strong>
    </div>
    <div class="report-summary-item highlight">
        <small>Total Work Amount</small>
        <strong>{{ money($summary['amount']) }}</strong>
    </div>
</div>

@if ($processSummaries->isNotEmpty())
    <div class="process-summary-strip mb-3">
        @foreach ($processSummaries as $row)
            <div class="process-summary-chip">
                <span class="badge-soft badge-soft-blue">{{ $row['process']->name }}</span>
                <div>
                    <strong>{{ format_qty($row['qty']) }} pcs</strong>
                    <small>{{ $row['entries'] }} entr{{ $row['entries'] === 1 ? 'y' : 'ies' }} · {{ money($row['amount']) }}</small>
                </div>
            </div>
        @endforeach
    </div>
@endif

@if ($entries->isEmpty())
    <div class="empty-state">
        <div class="empty-icon"><i class="bi bi-calendar-x"></i></div>
        <h5>No production entries found</h5>
        <p>{{ $all ? 'No work entries match the selected employee.' : 'No work entries were recorded in this date range for the selected employee.' }}</p>
        <a href="{{ route('reports.weekly', ['all' => 1]) }}" class="btn btn-light btn-sm">
            <i class="bi bi-calendar3"></i> View All Time
        </a>
    </div>
@else
    <div class="table-responsive">
        <table class="table report-table work-table align-middle table-wide">
            <thead>
                <tr>
                    <th>Date / Work</th>
                    <th>Employee</th>
                    <th>Item (Article / Color)</th>
                    <th>Sizes &amp; Dozens</th>
                    <th class="text-end">Qty</th>
                    <th class="text-end">Rate (32–42 / 44–50)</th>
                    <th class="text-end">Amount</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($entries as $entry)
                    @php $rowCount = max(1, $entry->items->count()); @endphp
                    @forelse ($entry->items as $itemIndex => $item)
                        <tr>
                            @if ($itemIndex === 0)
                                <td rowspan="{{ $rowCount }}">
                                    <strong>{{ $entry->process->name ?? 'Process' }}</strong>
                                    <div class="font-monospace fw-semibold fs-7">{{ $entry->voucher_no }}</div>
                                    <div class="text-muted fs-8">{{ display_date($entry->entry_date, 'd M Y') }}</div>
                                </td>
                                <td rowspan="{{ $rowCount }}">
                                    <strong>{{ $entry->employee->name ?? '—' }}</strong>
                                    <div class="text-muted fs-8">{{ $entry->employee->designation ?: 'Worker' }}</div>
                                </td>
                            @endif
                            <td>
                                <strong>{{ $item->article?->name ?? 'Unknown article' }}</strong>
                                <div class="text-muted fs-8">{{ $item->color?->name ?? 'Unknown color' }}</div>
                            </td>
                            <td class="fs-8">
                                @php
                                    $stdParts = [];
                                    $plusParts = [];
                                    foreach (\App\Models\ProductionEntryItem::SIZES as $size) {
                                        $qty = (int) $item->{'size_'.$size};
                                        if ($qty <= 0) {
                                            continue;
                                        }
                                        if (in_array($size, \App\Models\ProductionEntryItem::STD_SIZES, true)) {
                                            $stdParts[] = $size.': '.format_dozen($qty / 12).' dz ('.format_qty($qty).' pcs)';
                                        } else {
                                            $plusParts[] = $size.': '.format_qty($qty).' pcs';
                                        }
                                    }
                                @endphp
                                @if ($stdParts !== [])
                                    <div><span class="dz-tag">dz</span> {!! implode(' · ', array_map(fn ($line) => e($line), $stdParts)) !!}</div>
                                @endif
                                @if ($plusParts !== [])
                                    <div class="text-muted">Plus: {!! implode(' · ', array_map(fn ($line) => e($line), $plusParts)) !!}</div>
                                @endif
                                @if ($stdParts === [] && $plusParts === [])
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td class="text-end font-monospace">
                                <strong>{{ format_qty($item->total_qty) }}</strong>
                                <div class="text-muted fs-8">Std {{ format_qty($item->std_qty) }} · Plus {{ format_qty($item->plus_qty) }}</div>
                            </td>
                            <td class="text-end font-monospace fs-8">
                                <div>Std: {{ money($item->rate_std) }}</div>
                                <div class="text-muted">Plus: {{ money($item->rate_plus) }}</div>
                            </td>
                            <td class="text-end font-monospace fw-bold">{{ money($item->amount) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td>
                                <strong>{{ $entry->process->name ?? 'Process' }}</strong>
                                <div class="font-monospace fw-semibold fs-7">{{ $entry->voucher_no }}</div>
                                <div class="text-muted fs-8">{{ display_date($entry->entry_date, 'd M Y') }}</div>
                            </td>
                            <td>
                                <strong>{{ $entry->employee->name ?? '—' }}</strong>
                            </td>
                            <td colspan="5" class="text-muted">No items recorded on this entry.</td>
                        </tr>
                    @endforelse
                @endforeach
            </tbody>
            <tfoot>
                <tr class="report-total-row">
                    <td colspan="3">Grand Total</td>
                    <td class="font-monospace">
                        {{ format_dozen($summary['std_qty'] / 12) }} dz
                        <span class="text-muted fs-8">({{ format_qty($summary['std_qty']) }} pcs)</span>
                        · {{ format_qty($summary['plus_qty']) }} plus pcs
                    </td>
                    <td class="text-end font-monospace">{{ format_qty($summary['qty']) }}</td>
                    <td></td>
                    <td class="text-end font-monospace">{{ money($summary['amount']) }}</td>
                </tr>
            </tfoot>
        </table>
    </div>

    @if ($isPaginator)
        <div class="d-flex justify-content-between align-items-center p-3 border-top no-print">
            <span class="text-muted fs-7">Showing {{ $entries->firstItem() }}–{{ $entries->lastItem() }} of {{ $entries->total() }}</span>
            {{ $entries->links() }}
        </div>
    @endif
@endif
