@php
    $rangeLabel = $all
        ? 'All work dates'
        : (($from && $to)
            ? display_date($from).' – '.display_date($to)
            : ($from
                ? 'From '.display_date($from)
                : ($to ? 'Up to '.display_date($to) : 'All work dates')));
@endphp

<div class="work-report">
    <div class="report-section-head">
        <div>
            <h5><i class="bi bi-clipboard-data me-1 text-primary"></i> Work Report — {{ $payment->employee->name }}</h5>
            <p>
                Production work, items, quantities, rates and totals for the selected period.
                @if ($isDefaultRange) Default: last 7 days ending on the payment date. @endif
            </p>
        </div>
        <span class="badge-soft {{ $all ? 'badge-soft-slate' : 'badge-soft-blue' }}">
            <i class="bi bi-calendar3"></i> {{ $rangeLabel }}
        </span>
    </div>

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
            <span>entered in pieces</span>
        </div>
        <div class="report-summary-item">
            <small>Total Work Qty</small>
            <strong>{{ format_qty($summary['qty']) }} pcs</strong>
        </div>
        <div class="report-summary-item highlight">
            <small>Work Value</small>
            <strong>{{ money($summary['amount']) }}</strong>
        </div>
    </div>

    @if ($entries->isEmpty())
        <div class="empty-state py-4">
            <div class="empty-icon"><i class="bi bi-clipboard-x"></i></div>
            <h5>No production work in this period</h5>
            <p>No Cutting, Ruff, Complete or Packing entries were found for {{ $payment->employee->name }} in this date range.</p>
        </div>
    @else
        <div class="table-responsive">
            <table class="table report-table work-table align-middle">
                <thead>
                    <tr>
                        <th>Date / Work</th>
                        <th>Item (Article / Color)</th>
                        <th>Sizes 32–42 (Std · dozens)</th>
                        <th>Sizes 44–50 (Plus · pcs)</th>
                        <th class="text-end">Qty</th>
                        <th class="text-end">Rate 32–42</th>
                        <th class="text-end">Rate 44–50</th>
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
                                @endif
                                <td>
                                    <strong>{{ $item->article?->name ?? 'Unknown article' }}</strong>
                                    <div class="text-muted fs-8">{{ $item->color?->name ?? 'Unknown color' }}</div>
                                </td>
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
                                <td class="fs-8">
                                    @if ($stdParts === [])
                                        <span class="text-muted">—</span>
                                    @else
                                        {!! implode('<br>', array_map(fn ($line) => e($line), $stdParts)) !!}
                                    @endif
                                </td>
                                <td class="fs-8">
                                    @if ($plusParts === [])
                                        <span class="text-muted">—</span>
                                    @else
                                        {!! implode('<br>', array_map(fn ($line) => e($line), $plusParts)) !!}
                                    @endif
                                </td>
                                <td class="text-end font-monospace fw-semibold">{{ format_qty($item->total_qty) }}</td>
                                <td class="text-end font-monospace">{{ money($item->rate_std) }}</td>
                                <td class="text-end font-monospace">{{ money($item->rate_plus) }}</td>
                                <td class="text-end font-monospace fw-bold">
                                    {{ money($item->amount) }}
                                    <div class="fs-8 fw-normal text-muted text-nowrap">
                                        Std {{ money($item->std_qty * $item->rate_std) }} · Plus {{ money($item->plus_qty * $item->rate_plus) }}
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td>
                                    <strong>{{ $entry->process->name ?? 'Process' }}</strong>
                                    <div class="font-monospace fw-semibold fs-7">{{ $entry->voucher_no }}</div>
                                    <div class="text-muted fs-8">{{ display_date($entry->entry_date, 'd M Y') }}</div>
                                </td>
                                <td colspan="7" class="text-muted">No items recorded on this entry.</td>
                            </tr>
                        @endforelse
                    @endforeach
                </tbody>
                <tfoot>
                    <tr class="report-total-row">
                        <td colspan="2">Grand Total — {{ $entries->count() }} work entr{{ $entries->count() === 1 ? 'y' : 'ies' }}</td>
                        <td class="font-monospace">{{ format_dozen($summary['std_qty'] / 12) }} dz <span class="fs-8 text-muted">({{ format_qty($summary['std_qty']) }} pcs)</span></td>
                        <td class="font-monospace">{{ format_qty($summary['plus_qty']) }} pcs</td>
                        <td class="text-end font-monospace">{{ format_qty($summary['qty']) }}</td>
                        <td colspan="2"></td>
                        <td class="text-end font-monospace">{{ money($summary['amount']) }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    @endif
</div>
