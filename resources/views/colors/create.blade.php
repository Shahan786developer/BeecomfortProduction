@extends('layouts.app')

@section('title', 'Add Color')

@section('content')
    <div class="page-heading">
        <div class="page-heading-icon"><i class="bi bi-plus-square"></i></div>
        <div class="page-heading-text">
            <h1>Add Color</h1>
            <p>Create a shade for production tracking.</p>
        </div>
        <div class="page-heading-actions">
            <a href="{{ route('colors.index') }}" class="btn btn-light"><i class="bi bi-arrow-left"></i> Back to Colors</a>
        </div>
    </div>

    <div class="row justify-content-center">
        <div class="col-xl-9">
            @include('colors._form')
        </div>
    </div>
@endsection
