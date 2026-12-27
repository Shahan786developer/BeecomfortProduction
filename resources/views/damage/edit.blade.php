@extends('layouts.app')

@section('title', 'Edit Damage Entry')

@section('content')
    <div class="page-heading">
        <div class="page-heading-icon"><i class="bi bi-exclamation-diamond"></i></div>
        <div class="page-heading-text">
            <h1>Edit Damage Entry</h1>
            <p>{{ $entry->voucher_no }} · {{ display_date($entry->entry_date) }} · {{ $entry->employee->name ?? '' }}</p>
        </div>
        <div class="page-heading-actions">
            <a href="{{ route('damage.index') }}" class="btn btn-light">
                <i class="bi bi-arrow-left"></i> Back to Damage Products
            </a>
        </div>
    </div>

    @include('damage._form')
@endsection
