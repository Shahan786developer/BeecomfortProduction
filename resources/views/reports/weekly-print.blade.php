@extends('layouts.app')

@section('title', 'Print Weekly Report')

@section('content')
    @php
        $printParams = array_filter([
            'from' => $from,
            'to' => $to,
            'employee_id' => $employeeId,
            'all' => $all ? 1 : null,
        ], fn ($value) => $value !== null && $value !== '');
        $rangeLabel = $all
            ? 'All dates'
            : (($from && $to)
                ? display_date($from).' – '.display_date($to)
                : ($from
                    ? 'From '.display_date($from)
                    : ($to ? 'Up to '.display_date($to) : 'All dates')));
    @endphp

    <div class="page-heading no-print">
        <div class="page-heading-icon"><i class="bi bi-printer"></i></div>
        <div class="page-heading-text">
            <h1>Print Weekly Report</h1>
            <p>{{ $rangeLabel }} · {{ $selectedEmployee?->name ?? 'All members' }}</p>
        </div>
        <div class="page-heading-actions">
            <button type="button" class="btn btn-primary" data-print><i class="bi bi-printer"></i> Print</button>
            <a href="{{ route('reports.weekly', $printParams) }}" class="btn btn-light"><i class="bi bi-arrow-left"></i> Back to Report</a>
        </div>
    </div>

    <div class="report-sheet print-sheet">
        <div class="report-sheet-head">
            <div class="voucher-brand">
                <span class="brand-mark"><i class="bi bi-layers-half"></i></span>
                <div>
                    <h4>Hashmi Brothers</h4>
                    <p>Production Manager · Weekly Production Report</p>
                </div>
            </div>
            <div class="report-sheet-meta">
                <strong>{{ $rangeLabel }}</strong>
                <span>{{ $selectedEmployee?->name ?? 'All members' }}</span>
                <span>Printed {{ now()->format('d M Y, h:i A') }}</span>
            </div>
        </div>

        <div class="p-3 p-lg-4">
            @include('reports._weekly-content')
        </div>

        <div class="print-signature-row">
            <div class="signature-line">Prepared By</div>
            <div class="signature-line">Checked By</div>
            <div class="signature-line">Authorized By</div>
        </div>
    </div>
@endsection
