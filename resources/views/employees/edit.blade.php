@extends('layouts.app')

@section('title', 'Edit Employee')

@section('content')
    <div class="page-heading">
        <div class="page-heading-icon"><i class="bi bi-pencil-square"></i></div>
        <div class="page-heading-text">
            <h1>Edit Employee</h1>
            <p>Update details for {{ $employee->name }}.</p>
        </div>
        <div class="page-heading-actions">
            <a href="{{ route('ledgers.show', $employee) }}" class="btn btn-light"><i class="bi bi-journal-text"></i> Ledger</a>
            <a href="{{ route('employees.index') }}" class="btn btn-light"><i class="bi bi-arrow-left"></i> Back</a>
        </div>
    </div>

    <div class="row justify-content-center">
        <div class="col-xl-9">
            @include('employees._form')
        </div>
    </div>
@endsection
