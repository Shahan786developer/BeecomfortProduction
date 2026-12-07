@extends('layouts.app')

@section('title', 'Edit Article')

@section('content')
    <div class="page-heading">
        <div class="page-heading-icon"><i class="bi bi-pencil-square"></i></div>
        <div class="page-heading-text">
            <h1>Edit Article</h1>
            <p>Update details for {{ $article->name }}.</p>
        </div>
        <div class="page-heading-actions">
            <a href="{{ route('rates.index', ['article_id' => $article->id]) }}" class="btn btn-light"><i class="bi bi-cash-coin"></i> Rates</a>
            <a href="{{ route('articles.index') }}" class="btn btn-light"><i class="bi bi-arrow-left"></i> Back</a>
        </div>
    </div>

    <div class="row justify-content-center">
        <div class="col-xl-9">
            @include('articles._form')
        </div>
    </div>
@endsection
