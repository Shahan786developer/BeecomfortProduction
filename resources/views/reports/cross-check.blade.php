@extends('layouts.app')

@section('title', 'Cross-Check Report')

@section('content')
    <div class="page-heading">
        <div class="page-heading-icon"><i class="bi bi-clipboard-check"></i></div>
        <div class="page-heading-text">
            <h1>Post-Packing Cross-Check Report</h1>
            <p>Complete pieces checked against damaged and packed quantities. Balance = Complete − Damaged − Packed.</p>
        </div>
        <div class="page-heading-actions">
            <a href="{{ route('reports.cross-check.print') }}" target="_blank" rel="noopener" class="btn btn-primary">
                <i class="bi bi-printer"></i> Print Report
            </a>
            <a href="{{ route('packing.index') }}" class="btn btn-light">
                <i class="bi bi-box-seam"></i> Packing Production
            </a>
            <a href="{{ route('damage.index') }}" class="btn btn-light">
                <i class="bi bi-exclamation-diamond"></i> Damage Products
            </a>
        </div>
    </div>

    <div class="app-card">
        <div class="card-body p-3 p-lg-4">
            @include('reports._cross-check-content')
        </div>
    </div>
@endsection
