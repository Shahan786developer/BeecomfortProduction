@extends('layouts.app')

@section('title', 'Add Employee')

@section('content')
    <div class="page-heading">
        <div class="page-heading-icon"><i class="bi bi-person-plus"></i></div>
        <div class="page-heading-text">
            <h1>Add Employee</h1>
            <p>Create a worker record for production and payments.</p>
        </div>
        <div class="page-heading-actions">
            <a href="{{ route('employees.index') }}" class="btn btn-light"><i class="bi bi-arrow-left"></i> Back to Employees</a>
        </div>
    </div>

    <div class="row justify-content-center">
        <div class="col-xl-9">
            @include('employees._form')
        </div>
    </div>
@endsection
