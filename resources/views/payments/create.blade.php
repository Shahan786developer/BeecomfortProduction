@extends('layouts.app')

@section('title', 'New Payment')

@section('content')
    <div class="page-heading">
        <div class="page-heading-icon"><i class="bi bi-cash-stack"></i></div>
        <div class="page-heading-text">
            <h1>New Cash Payment</h1>
            <p>Pay an employee and update their ledger balance.</p>
        </div>
        <div class="page-heading-actions">
            <a href="{{ route('payments.index') }}" class="btn btn-light"><i class="bi bi-arrow-left"></i> Back to Payments</a>
        </div>
    </div>

    @include('payments._form')
@endsection
