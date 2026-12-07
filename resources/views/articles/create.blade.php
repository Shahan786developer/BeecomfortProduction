@extends('layouts.app')

@section('title', 'Add Article')

@section('content')
    <div class="page-heading">
        <div class="page-heading-icon"><i class="bi bi-plus-square"></i></div>
        <div class="page-heading-text">
            <h1>Add Article</h1>
            <p>Create a product before setting its Ruff and Complete rates.</p>
        </div>
        <div class="page-heading-actions">
            <a href="{{ route('articles.index') }}" class="btn btn-light"><i class="bi bi-arrow-left"></i> Back to Articles</a>
        </div>
    </div>

    <div class="row justify-content-center">
        <div class="col-xl-9">
            @include('articles._form')
        </div>
    </div>
@endsection
