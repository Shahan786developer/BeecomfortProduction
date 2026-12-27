@php
    $packedPct = (float) ($totals['packed_pct'] ?? 0);
@endphp

<div class="crosscheck-formula">
    <div class="crosscheck-formula-text">
        <i class="bi bi-calculator"></i>
        <span><strong>Complete</strong> {{ format_qty($totals['complete']) }} − <strong>Damaged</strong> {{ format_qty($totals['damage']) }} − <strong>Packed</strong> {{ format_qty($totals['packing']) }} = <strong>Balance {{ format_qty($totals['balance']) }} pcs</strong></span>
    </div>
    <span class="badge-soft badge-soft-blue"><i class="bi bi-box-seam"></i> {{ number_format($packedPct, 1) }}% packed</span>
</div>

<div class="crosscheck-cards">
    <div class="crosscheck-card complete">
        <small>Complete Production</small>
        <strong>{{ format_qty($totals['complete']) }} <span>pcs</span></strong>
        <div>{{ money($completeValue) }}</div>
    </div>
    <div class="crosscheck-card damage">
        <small>Damaged</small>
        <strong>{{ format_qty($totals['damage']) }} <span>pcs</span></strong>
        <div>Removed from packable stock</div>
    </div>
    <div class="crosscheck-card packing">
        <small>Packed</small>
        <strong>{{ format_qty($totals['packing']) }} <span>pcs</span></strong>
        <div>{{ money($packingValue) }}</div>
    </div>
    <div class="crosscheck-card balance">
        <small>Balance (Not Packed)</small>
        <strong>{{ format_qty($totals['balance']) }} <span>pcs</span></strong>
        <div>Complete − Damaged − Packed</div>
    </div>
</div>

@if ($rows->isEmpty())
    <div class="empty-state">
        <div class="empty-icon"><i class="bi bi-clipboard-check"></i></div>
        <h5>No Complete, Packing or Damage records yet</h5>
        <p>Once Complete production is recorded, this report cross-checks it against packing and damage.</p>
        <a href="{{ route('complete.create') }}" class="btn btn-primary btn-sm">
            <i class="bi bi-plus-lg"></i> New Complete Entry
        </a>
    </div>
@else
    <div class="table-responsive">
        <table class="table report-table align-middle table-wide">
            <thead>
                <tr>
                    <th>Article / Color</th>
                    <th class="text-end">Complete</th>
                    <th class="text-end">Damaged</th>
                    <th class="text-end">Packed</th>
                    <th class="text-end">Balance</th>
                    <th>Balance by Size</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($rows as $row)
                    <tr>
                        <td>
                            <strong>{{ $row['article'] }}</strong>
                            <div class="color-chip mt-1">
                                <span style="background: {{ $row['color_code'] }};"></span>
                                {{ $row['color'] }}
                            </div>
                        </td>
                        <td class="text-end font-monospace fw-semibold">{{ format_qty($row['complete_total']) }}</td>
                        <td class="text-end font-monospace {{ $row['damage_total'] > 0 ? 'text-danger fw-semibold' : 'text-muted' }}">
                            {{ format_qty($row['damage_total']) }}
                        </td>
                        <td class="text-end font-monospace fw-semibold">{{ format_qty($row['packing_total']) }}</td>
                        <td class="text-end font-monospace">
                            <span class="badge-soft {{ $row['balance_total'] > 0 ? 'badge-soft-warning' : 'badge-soft-success' }}">
                                {{ format_qty($row['balance_total']) }} pcs
                            </span>
                        </td>
                        <td>
                            @php
                                $balanceSizes = array_filter($row['packing_available'], fn ($qty) => $qty > 0);
                            @endphp
                            @if ($balanceSizes === [])
                                <span class="text-muted fs-8">All accounted for</span>
                            @else
                                <div class="avail-sizes">
                                    @foreach ($balanceSizes as $size => $qty)
                                        <span class="avail-chip low"><b>{{ $size }}</b> · {{ format_qty($qty) }}</span>
                                    @endforeach
                                </div>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr class="report-total-row">
                    <td>Grand Total</td>
                    <td class="text-end font-monospace">{{ format_qty($totals['complete']) }}</td>
                    <td class="text-end font-monospace">{{ format_qty($totals['damage']) }}</td>
                    <td class="text-end font-monospace">{{ format_qty($totals['packing']) }}</td>
                    <td class="text-end font-monospace">{{ format_qty($totals['balance']) }}</td>
                    <td></td>
                </tr>
            </tfoot>
        </table>
    </div>
@endif
