@extends('layouts.app')

@section('title', 'Edit ' . $process->name . ' Entry')

@section('content')
    <div class="page-heading">
        <div class="page-heading-icon">
            <i class="bi {{ $process->slug === 'complete' ? 'bi-check2-circle' : 'bi-scissors' }}"></i>
        </div>
        <div class="page-heading-text">
            <h1>Edit {{ $process->name }} Entry</h1>
            <p>{{ $entry->voucher_no }} · {{ display_date($entry->entry_date) }} · {{ $entry->employee->name ?? '' }}</p>
        </div>
        <div class="page-heading-actions">
            <a href="{{ route($process->slug . '.index') }}" class="btn btn-light">
                <i class="bi bi-arrow-left"></i> Back to {{ $process->name }}
            </a>
        </div>
    </div>

    @include('production._form')
@endsection
