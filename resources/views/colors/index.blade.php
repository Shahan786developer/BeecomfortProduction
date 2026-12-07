@extends('layouts.app')

@section('title', 'Colors')

@section('content')
    <div class="page-heading">
        <div class="page-heading-icon"><i class="bi bi-palette"></i></div>
        <div class="page-heading-text">
            <h1>Colors</h1>
            <p>Color options used on production rows and stock tracking.</p>
        </div>
        <div class="page-heading-actions">
            <a href="{{ route('colors.create') }}" class="btn btn-primary">
                <i class="bi bi-plus-lg"></i> Add Color
            </a>
        </div>
    </div>

    <div class="table-card">
        <div class="list-toolbar">
            <form method="GET" action="{{ route('colors.index') }}" class="toolbar-form">
                <div class="toolbar-search">
                    <i class="bi bi-search"></i>
                    <input type="text" name="q" value="{{ $q }}" class="form-control" placeholder="Search color name…">
                </div>
                <button class="btn btn-light" type="submit"><i class="bi bi-funnel"></i> Filter</button>
                @if ($q !== '')
                    <a href="{{ route('colors.index') }}" class="btn btn-light" title="Clear search"><i class="bi bi-x-lg"></i></a>
                @endif
            </form>
            <span class="text-muted fs-7">{{ $colors->total() }} color(s)</span>
        </div>

        @if ($colors->isEmpty())
            <div class="empty-state">
                <div class="empty-icon"><i class="bi bi-palette"></i></div>
                <h5>No colors found</h5>
                <p>{{ $q !== '' ? 'Try a different search.' : 'Add colors so production rows can be tracked by shade.' }}</p>
                <a href="{{ route('colors.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg"></i> Add Color</a>
            </div>
        @else
            <div class="table-responsive">
                <table class="table app-table table-scroll">
                    <thead>
                        <tr>
                            <th>Color</th>
                            <th>Background</th>
                            <th>Text</th>
                            <th class="text-center">Used In</th>
                            <th>Status</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($colors as $color)
                            <tr>
                                <td>
                                    <span class="color-chip">
                                        <span style="background: {{ $color->hex_code }}; border-color: {{ $color->hex_code }};"></span>
                                        <strong>{{ $color->name }}</strong>
                                    </span>
                                </td>
                                <td class="font-monospace fs-7">{{ $color->hex_code }}</td>
                                <td class="font-monospace fs-7">{{ $color->text_color }}</td>
                                <td class="text-center">
                                    <span class="badge-soft badge-soft-slate">{{ $color->production_items_count }}</span>
                                </td>
                                <td>
                                    @if ($color->is_active)
                                        <span class="badge-soft badge-soft-success"><i class="bi bi-check-circle"></i> Active</span>
                                    @else
                                        <span class="badge-soft badge-soft-slate"><i class="bi bi-pause-circle"></i> Inactive</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="table-actions">
                                        <a href="{{ route('colors.edit', $color) }}" class="btn btn-sm btn-light btn-icon" title="Edit">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <form method="POST" action="{{ route('colors.destroy', $color) }}"
                                              data-confirm="Delete {{ $color->name }}? This cannot be undone.">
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
                <span class="text-muted fs-7">Showing {{ $colors->firstItem() }}–{{ $colors->lastItem() }} of {{ $colors->total() }}</span>
                {{ $colors->links() }}
            </div>
        @endif
    </div>
@endsection
