@extends('layouts.app')

@section('title', 'Edit Rate')

@section('content')
    <div class="page-heading">
        <div class="page-heading-icon"><i class="bi bi-pencil-square"></i></div>
        <div class="page-heading-text">
            <h1>Edit Rate</h1>
            <p>{{ $rate->article->name }} · {{ $rate->process->name }}</p>
        </div>
        <div class="page-heading-actions">
            <a href="{{ route('rates.index') }}" class="btn btn-light"><i class="bi bi-arrow-left"></i> Back</a>
        </div>
    </div>

    <div class="row justify-content-center">
        <div class="col-xl-9">
            @include('rates._form')
        </div>
    </div>
@endsection
