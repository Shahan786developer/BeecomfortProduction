@extends('layouts.app')

@section('title', 'Edit Payment')

@section('content')
    <div class="page-heading">
        <div class="page-heading-icon"><i class="bi bi-pencil-square"></i></div>
        <div class="page-heading-text">
            <h1>Edit Payment</h1>
            <p>{{ $payment->voucher_no }} · {{ $payment->employee->name }}</p>
        </div>
        <div class="page-heading-actions">
            <a href="{{ route('payments.show', $payment) }}" class="btn btn-light"><i class="bi bi-receipt"></i> View Voucher</a>
            <a href="{{ route('payments.index') }}" class="btn btn-light"><i class="bi bi-arrow-left"></i> Back</a>
        </div>
    </div>

    @include('payments._form')
@endsection
