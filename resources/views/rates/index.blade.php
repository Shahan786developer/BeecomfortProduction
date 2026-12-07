@extends('layouts.app')

@section('title', 'Rate Master')

@section('content')
    <div class="page-heading">
        <div class="page-heading-icon"><i class="bi bi-cash-coin"></i></div>
        <div class="page-heading-text">
            <h1>Rate Master</h1>
            <p>Standard rate for sizes 32–42 and plus-size rate for 44–50, per article and process.</p>
        </div>
        <div class="page-heading-actions">
            <a href="{{ route('rates.create') }}" class="btn btn-primary">
                <i class="bi bi-plus-lg"></i> Add Rate
            </a>
        </div>
    </div>

    <div class="table-card">
        <div class="list-toolbar">
            <form method="GET" action="{{ route('rates.index') }}" class="toolbar-form">
                <div class="toolbar-search">
                    <i class="bi bi-search"></i>
                    <input type="text" name="q" value="{{ $q }}" class="form-control" placeholder="Search article…">
                </div>
                <select name="article_id" class="form-select" style="max-width: 220px;">
                    <option value="">All articles</option>
                    @foreach ($articles as $article)
                        <option value="{{ $article->id }}" @selected((string) $articleId === (string) $article->id)>{{ $article->name }}</option>
                    @endforeach
                </select>
                <select name="process_id" class="form-select" style="max-width: 170px;">
                    <option value="">All processes</option>
                    @foreach ($processes as $process)
                        <option value="{{ $process->id }}" @selected((string) $processId === (string) $process->id)>{{ $process->name }}</option>
                    @endforeach
                </select>
                <button class="btn btn-light" type="submit"><i class="bi bi-funnel"></i> Filter</button>
                @if ($q !== '' || $articleId || $processId)
                    <a href="{{ route('rates.index') }}" class="btn btn-light" title="Clear filters"><i class="bi bi-x-lg"></i></a>
                @endif
            </form>
            <span class="text-muted fs-7">{{ $rates->total() }} rate(s)</span>
        </div>

        @if ($rates->isEmpty())
            <div class="empty-state">
                <div class="empty-icon"><i class="bi bi-cash-coin"></i></div>
                <h5>No rates found</h5>
                <p>{{ $q !== '' || $articleId || $processId ? 'Try different filters.' : 'Set Ruff and Complete rates before recording production.' }}</p>
                <a href="{{ route('rates.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg"></i> Add Rate</a>
            </div>
        @else
            <div class="table-responsive">
                <table class="table app-table table-scroll">
                    <thead>
                        <tr>
                            <th>Article</th>
                            <th>Process</th>
                            <th class="text-end">Sizes 32–42</th>
                            <th class="text-end">Sizes 44–50</th>
                            <th>Last Updated</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rates as $rate)
                            <tr>
                                <td>
                                    <div class="fw-semibold">{{ $rate->article->name }}</div>
                                    <div class="text-muted fs-8 font-monospace">{{ $rate->article->code ?: 'No code' }}</div>
                                </td>
                                <td>
                                    <span class="badge-soft {{ $rate->process->slug === 'ruff' ? 'badge-soft-blue' : 'badge-soft-purple' }}">
                                        {{ $rate->process->name }}
                                    </span>
                                </td>
                                <td class="text-end money fw-semibold">{{ money($rate->rate_std) }}</td>
                                <td class="text-end money fw-semibold">{{ money($rate->rate_plus) }}</td>
                                <td class="text-muted fs-7 text-nowrap">{{ display_date($rate->updated_at) }}</td>
                                <td>
                                    <div class="table-actions">
                                        <a href="{{ route('rates.edit', $rate) }}" class="btn btn-sm btn-light btn-icon" title="Edit">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <form method="POST" action="{{ route('rates.destroy', $rate) }}"
                                              data-confirm="Delete this rate? Existing production entries keep their saved rates.">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-light btn-icon text-danger" title="Delete">
                                                <i class="bi bi-trash3"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="d-flex justify-content-between align-items-center p-3 border-top">
                <span class="text-muted fs-7">Showing {{ $rates->firstItem() }}–{{ $rates->lastItem() }} of {{ $rates->total() }}</span>
                {{ $rates->links() }}
            </div>
        @endif
    </div>

    <div class="app-card mt-4">
        <div class="card-body d-flex gap-3 align-items-start">
            <div class="payable-icon" style="background: var(--primary-soft); color: var(--primary);"><i class="bi bi-info-circle"></i></div>
            <div>
                <h6 class="fw-bold mb-1">How rates are used</h6>
                <p class="text-muted fs-7 mb-0">
                    Ruff and Complete forms load the rate automatically when an article is selected.
                    Sizes 32, 34, 36, 38, 40 and 42 use the standard rate; sizes 44, 46, 48 and 50 use the plus-size rate.
                    Existing entries keep the rate saved on the day they were recorded.
                </p>
            </div>
        </div>
    </div>
@endsection
