@extends('layouts.app')

@section('title', 'Print Cross-Check Report')

@section('content')
    <div class="page-heading no-print">
        <div class="page-heading-icon"><i class="bi bi-printer"></i></div>
        <div class="page-heading-text">
            <h1>Print Cross-Check Report</h1>
            <p>Complete vs Damaged vs Packed vs Balance</p>
        </div>
        <div class="page-heading-actions">
            <button type="button" class="btn btn-primary" data-print><i class="bi bi-printer"></i> Print</button>
            <a href="{{ route('reports.cross-check') }}" class="btn btn-light"><i class="bi bi-arrow-left"></i> Back to Report</a>
        </div>
    </div>

    <div class="report-sheet print-sheet">
        <div class="report-sheet-head">
            <div class="voucher-brand">
                <span class="brand-mark"><i class="bi bi-layers-half"></i></span>
                <div>
                    <h4>Hashmi Brothers</h4>
                    <p>Production Manager · Post-Packing Cross-Check Report</p>
                </div>
            </div>
            <div class="report-sheet-meta">
                <strong>Live Production Stock</strong>
                <span>Printed {{ now()->format('d M Y, h:i A') }}</span>
            </div>
        </div>

        <div class="p-3 p-lg-4">
            @include('reports._cross-check-content')
        </div>

        <div class="print-signature-row">
            <div class="signature-line">Prepared By</div>
            <div class="signature-line">Packing Incharge</div>
            <div class="signature-line">Authorized By</div>
        </div>
    </div>
@endsection
