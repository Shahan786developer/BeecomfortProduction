@extends('layouts.app')

@section('title', $process->name . ' Entry ' . $entry->voucher_no)

@section('content')
    @php
        $processIcon = match ($process->slug) {
            'complete' => 'bi-check2-circle',
            'packing' => 'bi-box-seam',
            default => 'bi-scissors',
        };
        $totalDozens = $entry->total_std_qty > 0 ? $entry->total_std_qty / 12 : 0;
    @endphp

    <div class="page-heading no-print">
        <div class="page-heading-icon"><i class="bi bi-printer"></i></div>
        <div class="page-heading-text">
            <h1>Print {{ $process->name }} Entry</h1>
            <p>{{ $entry->voucher_no }} · {{ display_date($entry->entry_date, 'd M Y') }} · {{ $entry->employee->name ?? '' }}</p>
        </div>
        <div class="page-heading-actions">
            <button type="button" class="btn btn-primary" data-print><i class="bi bi-printer"></i> Print</button>
            <a href="{{ route($process->slug . '.index') }}" class="btn btn-light"><i class="bi bi-arrow-left"></i> Back</a>
        </div>
    </div>

    <div class="voucher-wrap voucher-wide">
        <div class="voucher-card print-sheet">
            <div class="voucher-header">
                <div class="voucher-brand">
                    <span class="brand-mark"><i class="bi bi-layers-half"></i></span>
                    <div>
                        <h4>Hashmi Brothers</h4>
                        <p>Production Manager · {{ $process->name }} Entry</p>
                    </div>
                </div>
                <div class="voucher-type">
                    <h3>{{ strtoupper($process->name) }} ENTRY</h3>
                    <p>{{ $entry->voucher_no }}</p>
                </div>
            </div>

            <div class="voucher-body">
                <div class="voucher-meta">
                    <div>
                        <small>Voucher No</small>
                        <strong class="font-monospace">{{ $entry->voucher_no }}</strong>
                    </div>
                    <div>
                        <small>Entry Date</small>
                        <strong>{{ display_date($entry->entry_date, 'd M Y') }}</strong>
                    </div>
                    <div>
                        <small>Process</small>
                        <strong><i class="bi {{ $processIcon }} me-1"></i>{{ $process->name }}</strong>
                    </div>
                </div>

                <div class="row g-4 mb-4">
                    <div class="col-md-7">
                        <small class="text-muted fs-8 text-uppercase fw-bold" style="letter-spacing: .8px;">Employee</small>
                        <h5 class="fw-bold mt-1 mb-2">{{ $entry->employee->name ?? '—' }}</h5>
                        <div class="text-muted fs-7">
                            @if ($entry->employee?->cnic)
                                <div><i class="bi bi-person-vcard me-1"></i> {{ $entry->employee->cnic }}</div>
                            @endif
                            @if ($entry->employee?->designation)
                                <div class="mt-1"><i class="bi bi-briefcase me-1"></i> {{ $entry->employee->designation }}</div>
                            @endif
                        </div>
                    </div>
                    <div class="col-md-5 text-md-end">
                        <small class="text-muted fs-8 text-uppercase fw-bold" style="letter-spacing: .8px;">Entry Total</small>
                        <div class="mt-2">
                            <span class="badge-soft badge-soft-success">{{ format_qty($entry->total_qty) }} pcs</span>
                        </div>
                        <div class="fw-bold font-monospace mt-2" style="font-size: 1.1rem;">{{ money($entry->total_amount) }}</div>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table report-table work-table align-middle">
                        <thead>
                            <tr>
                                <th style="width: 44px;">Sr#</th>
                                <th>Item (Article / Color)</th>
                                <th>Size Details</th>
                                <th class="text-end">Std 32–42 (Dozens)</th>
                                <th class="text-end">Plus 44–50 (Pcs)</th>
                                <th class="text-end">Rate 32–42</th>
                                <th class="text-end">Rate 44–50</th>
                                <th class="text-end">Total Qty</th>
                                <th class="text-end">Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($entry->items as $index => $item)
                                @php
                                    $sizeDetails = [];
                                    foreach (\App\Models\ProductionEntryItem::SIZES as $size) {
                                        $qty = (int) $item->{'size_'.$size};
                                        if ($qty <= 0) {
                                            continue;
                                        }
                                        if (in_array($size, \App\Models\ProductionEntryItem::STD_SIZES, true)) {
                                            $sizeDetails[] = $size.': '.format_dozen($qty / 12).' dz ('.format_qty($qty).' pcs)';
                                        } else {
                                            $sizeDetails[] = $size.': '.format_qty($qty).' pcs';
                                        }
                                    }
                                @endphp
                                <tr>
                                    <td class="fw-semibold">{{ $index + 1 }}</td>
                                    <td>
                                        <div class="fw-semibold">{{ $item->article?->name ?? 'Unknown article' }}</div>
                                        <div class="text-muted fs-8">{{ $item->color?->name ?? 'Unknown color' }}</div>
                                    </td>
                                    <td class="fs-8 text-muted">{{ $sizeDetails === [] ? '—' : implode(' · ', $sizeDetails) }}</td>
                                    <td class="text-end font-monospace">
                                        {{ format_dozen($item->std_qty / 12) }} dz
                                        <div class="fs-8 text-muted">{{ format_qty($item->std_qty) }} pcs</div>
                                    </td>
                                    <td class="text-end font-monospace">{{ format_qty($item->plus_qty) }} pcs</td>
                                    <td class="text-end font-monospace">{{ money($item->rate_std) }}</td>
                                    <td class="text-end font-monospace">{{ money($item->rate_plus) }}</td>
                                    <td class="text-end font-monospace fw-semibold">{{ format_qty($item->total_qty) }}</td>
                                    <td class="text-end font-monospace fw-bold">{{ money($item->amount) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="9" class="text-center text-muted py-3">No items recorded.</td>
                                </tr>
                            @endforelse
                        </tbody>
                        <tfoot>
                            <tr class="table-total-row">
                                <td colspan="3">Grand Total</td>
                                <td class="text-end font-monospace">{{ format_dozen($totalDozens) }} dz <span class="fs-8 text-muted">({{ format_qty($entry->total_std_qty) }} pcs)</span></td>
                                <td class="text-end font-monospace">{{ format_qty($entry->total_plus_qty) }} pcs</td>
                                <td colspan="2"></td>
                                <td class="text-end font-monospace">{{ format_qty($entry->total_qty) }}</td>
                                <td class="text-end font-monospace">{{ money($entry->total_amount) }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <div class="voucher-words mt-3">
                    <strong>Total in words:</strong> {{ amount_in_words($entry->total_amount) }}
                </div>

                @if ($entry->notes)
                    <div class="voucher-note">
                        <strong>Notes:</strong> {{ $entry->notes }}
                    </div>
                @endif

                <div class="signature-row">
                    <div class="signature-line">Prepared By</div>
                    <div class="signature-line">Employee Signature</div>
                    <div class="signature-line">Authorized By</div>
                </div>
            </div>

            <div class="voucher-footer">
                <span>Hashmi Brothers · Production Manager</span>
                <span>{{ $entry->voucher_no }} · {{ display_date($entry->entry_date, 'd M Y') }}</span>
            </div>
        </div>
    </div>
@endsection
