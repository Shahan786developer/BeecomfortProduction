@extends('layouts.app')

@section('title', 'New ' . $process->name . ' Entry')

@section('content')
    @php
        $processIcon = match ($process->slug) {
            'complete' => 'bi-check2-circle',
            'packing' => 'bi-box-seam',
            default => 'bi-scissors',
        };
    @endphp

    <div class="page-heading">
        <div class="page-heading-icon">
            <i class="bi {{ $processIcon }}"></i>
        </div>
        <div class="page-heading-text">
            <h1>New {{ $process->name }} Entry</h1>
            <p>Select the employee, then add article and color rows with size quantities. Sizes 32–42 are in dozens.</p>
        </div>
        <div class="page-heading-actions">
            <a href="{{ route($process->slug . '.index') }}" class="btn btn-light">
                <i class="bi bi-arrow-left"></i> Back to {{ $process->name }}
            </a>
        </div>
    </div>

    @include('production._form')
@endsection
