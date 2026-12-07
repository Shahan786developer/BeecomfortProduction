@extends('layouts.app')

@section('title', 'Edit Color')

@section('content')
    <div class="page-heading">
        <div class="page-heading-icon"><i class="bi bi-pencil-square"></i></div>
        <div class="page-heading-text">
            <h1>Edit Color</h1>
            <p>Update the shade for {{ $color->name }}.</p>
        </div>
        <div class="page-heading-actions">
            <a href="{{ route('colors.index') }}" class="btn btn-light"><i class="bi bi-arrow-left"></i> Back</a>
        </div>
    </div>

    <div class="row justify-content-center">
        <div class="col-xl-9">
            @include('colors._form')
        </div>
    </div>
@endsection
