@extends('layouts.app')

@section('title', 'New Damage Entry')

@section('content')
    <div class="page-heading">
        <div class="page-heading-icon"><i class="bi bi-exclamation-diamond"></i></div>
        <div class="page-heading-text">
            <h1>New Damage Entry</h1>
            <p>Record damaged finished pieces. Sizes 32–42 are in dozens; sizes 44–50 are in pieces.</p>
        </div>
        <div class="page-heading-actions">
            <a href="{{ route('damage.index') }}" class="btn btn-light">
                <i class="bi bi-arrow-left"></i> Back to Damage Products
            </a>
        </div>
    </div>

    @include('damage._form')
@endsection
