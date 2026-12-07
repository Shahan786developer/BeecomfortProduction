@extends('layouts.app')

@section('title', 'Articles')

@section('content')
    <div class="page-heading">
        <div class="page-heading-icon"><i class="bi bi-box-seam"></i></div>
        <div class="page-heading-text">
            <h1>Articles</h1>
            <p>Products manufactured in Ruff and Complete processes.</p>
        </div>
        <div class="page-heading-actions">
            <a href="{{ route('articles.create') }}" class="btn btn-primary">
                <i class="bi bi-plus-lg"></i> Add Article
            </a>
        </div>
    </div>

    <div class="table-card">
        <div class="list-toolbar">
            <form method="GET" action="{{ route('articles.index') }}" class="toolbar-form">
                <div class="toolbar-search">
                    <i class="bi bi-search"></i>
                    <input type="text" name="q" value="{{ $q }}" class="form-control" placeholder="Search article name or code…">
                </div>
                <select name="status" class="form-select" style="max-width: 150px;">
                    <option value="">All status</option>
                    <option value="active" @selected($status === 'active')>Active</option>
                    <option value="inactive" @selected($status === 'inactive')>Inactive</option>
                </select>
                <button class="btn btn-light" type="submit"><i class="bi bi-funnel"></i> Filter</button>
                @if ($q !== '' || $status !== '')
                    <a href="{{ route('articles.index') }}" class="btn btn-light" title="Clear filters"><i class="bi bi-x-lg"></i></a>
                @endif
            </form>
            <span class="text-muted fs-7">{{ $articles->total() }} article(s)</span>
        </div>

        @if ($articles->isEmpty())
            <div class="empty-state">
                <div class="empty-icon"><i class="bi bi-box-seam"></i></div>
                <h5>No articles found</h5>
                <p>{{ $q !== '' || $status !== '' ? 'Try a different search or filter.' : 'Add your first article to set rates and record production.' }}</p>
                <a href="{{ route('articles.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg"></i> Add Article</a>
            </div>
        @else
            <div class="table-responsive">
                <table class="table app-table table-scroll">
                    <thead>
                        <tr>
                            <th>Article</th>
                            <th>Code</th>
                            <th>Description</th>
                            <th class="text-center">Rates</th>
                            <th class="text-center">Item Rows</th>
                            <th>Status</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($articles as $article)
                            <tr>
                                <td>
                                    <div class="fw-semibold">{{ $article->name }}</div>
                                    <div class="text-muted fs-8">Added {{ display_date($article->created_at) }}</div>
                                </td>
                                <td class="font-monospace fs-7">{{ $article->code ?: '—' }}</td>
                                <td class="text-muted fs-7">{{ \Illuminate\Support\Str::limit($article->description, 60) ?: '—' }}</td>
                                <td class="text-center">
                                    <span class="badge-soft {{ $article->process_rates_count ? 'badge-soft-blue' : 'badge-soft-warning' }}">
                                        {{ $article->process_rates_count }}
                                    </span>
                                </td>
                                <td class="text-center">
                                    <span class="badge-soft badge-soft-slate">{{ $article->production_items_count }}</span>
                                </td>
                                <td>
                                    @if ($article->is_active)
                                        <span class="badge-soft badge-soft-success"><i class="bi bi-check-circle"></i> Active</span>
                                    @else
                                        <span class="badge-soft badge-soft-slate"><i class="bi bi-pause-circle"></i> Inactive</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="table-actions">
                                        <a href="{{ route('rates.index', ['article_id' => $article->id]) }}" class="btn btn-sm btn-light btn-icon" title="Rates">
                                            <i class="bi bi-cash-coin"></i>
                                        </a>
                                        <a href="{{ route('articles.edit', $article) }}" class="btn btn-sm btn-light btn-icon" title="Edit">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <form method="POST" action="{{ route('articles.destroy', $article) }}"
                                              data-confirm="Delete {{ $article->name }}? This cannot be undone.">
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
                <span class="text-muted fs-7">Showing {{ $articles->firstItem() }}–{{ $articles->lastItem() }} of {{ $articles->total() }}</span>
                {{ $articles->links() }}
            </div>
        @endif
    </div>
@endsection
