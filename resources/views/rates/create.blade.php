@extends('layouts.app')

@section('title', 'Add Rate')

@section('content')
    <div class="page-heading">
        <div class="page-heading-icon"><i class="bi bi-plus-square"></i></div>
        <div class="page-heading-text">
            <h1>Add Rate</h1>
            <p>Set the Ruff or Complete rate for an article.</p>
        </div>
        <div class="page-heading-actions">
            <a href="{{ route('rates.index') }}" class="btn btn-light"><i class="bi bi-arrow-left"></i> Back to Rate Master</a>
        </div>
    </div>

    <div class="row justify-content-center">
        <div class="col-xl-9">
            @include('rates._form')
        </div>
    </div>
@endsection
