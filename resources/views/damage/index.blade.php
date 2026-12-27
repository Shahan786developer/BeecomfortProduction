@extends('layouts.app')

@section('title', 'Damage Products')

@section('content')
    @php
        $resetParams = array_filter(['q' => $q], fn ($value) => $value !== null && $value !== '');
        $rangeLabel = $all
            ? 'All dates'
            : (($from && $to)
                ? display_date($from).' – '.display_date($to)
                : ($from
                    ? 'From '.display_date($from)
                    : ($to ? 'Up to '.display_date($to) : 'All dates')));
    @endphp

    <div class="page-heading">
        <div class="page-heading-icon"><i class="bi bi-exclamation-diamond"></i></div>
        <div class="page-heading-text">
            <h1>Damage Products</h1>
            <p>Record damaged finished pieces. Damaged quantity reduces the balance available for Packing.</p>
        </div>
        <div class="page-heading-actions">
            <a href="{{ route('reports.cross-check') }}" class="btn btn-light">
                <i class="bi bi-clipboard-check"></i> Cross-check Report
            </a>
            <a href="{{ route('damage.create') }}" class="btn btn-primary">
                <i class="bi bi-plus-lg"></i> New Damage Entry
            </a>
        </div>
    </div>

    <div class="summary-strip">
        <div class="summary-item">
            <small>Damage Entries</small>
            <strong>{{ format_qty($summary['entries']) }}</strong>
        </div>
        <div class="summary-item">
            <small>Damaged Pieces</small>
            <strong>{{ format_qty($summary['qty']) }}</strong>
        </div>
        <div class="summary-item">
            <small>Date Range</small>
            <strong class="fs-6">{{ $rangeLabel }}</strong>
        </div>
    </div>

    <div class="table-card">
        <div class="list-toolbar">
            <form method="GET" action="{{ route('damage.index') }}" class="toolbar-form">
                <div class="toolbar-search">
                    <i class="bi bi-search"></i>
                    <input type="text" name="q" value="{{ $q }}" class="form-control" placeholder="Search voucher or employee…">
                </div>
                <input type="date" name="from" value="{{ $from }}" class="form-control" style="max-width: 155px;" title="From date">
                <input type="date" name="to" value="{{ $to }}" class="form-control" style="max-width: 155px;" title="To date">
                @if ($all)
                    <input type="hidden" name="all" value="1">
                @endif
                <button class="btn btn-light" type="submit"><i class="bi bi-funnel"></i> Filter</button>
                @if ($all)
                    <a href="{{ route('damage.index', $resetParams) }}" class="btn btn-light" title="Show last 7 days">
                        <i class="bi bi-calendar-week"></i> Last 7 Days
                    </a>
                @else
                    <a href="{{ route('damage.index', array_merge($resetParams, ['all' => 1])) }}" class="btn btn-light" title="Show all dates">
                        <i class="bi bi-calendar3"></i> All Time
                    </a>
                @endif
                @if ($q !== '' || request()->filled('from') || request()->filled('to') || $all)
                    <a href="{{ route('damage.index') }}" class="btn btn-light" title="Reset filters"><i class="bi bi-x-lg"></i></a>
                @endif
            </form>
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <span class="badge-soft {{ $all ? 'badge-soft-slate' : 'badge-soft-blue' }}">
                    <i class="bi bi-calendar3"></i> {{ $rangeLabel }}
                    @if ($isDefaultRange) · last 7 days @endif
                </span>
                <span class="text-muted fs-7">{{ $entries->total() }} entr{{ $entries->total() === 1 ? 'y' : 'ies' }}</span>
            </div>
        </div>

        @if ($entries->isEmpty())
            <div class="empty-state">
                <div class="empty-icon"><i class="bi bi-exclamation-diamond"></i></div>
                <h5>No damage entries found</h5>
                <p>{{ $q !== '' || request()->filled('from') || request()->filled('to') || $all ? 'Try different filters or switch to All Time.' : 'No damaged pieces have been recorded in the last 7 days.' }}</p>
                <a href="{{ route('damage.create') }}" class="btn btn-primary btn-sm">
                    <i class="bi bi-plus-lg"></i> New Damage Entry
                </a>
            </div>
        @else
            <div class="table-responsive">
                <table class="table app-table table-scroll">
                    <thead>
                        <tr>
                            <th>Voucher</th>
                            <th>Date</th>
                            <th>Employee</th>
                            <th class="text-center">Items</th>
                            <th class="text-end">Damaged Qty</th>
                            <th>Notes</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($entries as $entry)
                            <tr>
                                <td>
                                    <a href="{{ route('damage.edit', $entry) }}" class="fw-semibold font-monospace">
                                        {{ $entry->voucher_no }}
                                    </a>
                                </td>
                                <td class="text-muted fs-7 text-nowrap">{{ display_date($entry->entry_date) }}</td>
                                <td>
                                    <div class="employee-cell">
                                        <div class="avatar avatar-sm">{{ $entry->employee->initials }}</div>
                                        <div>
                                            <strong>{{ $entry->employee->name }}</strong>
                                            <small>{{ $entry->employee->designation ?: 'Worker' }}</small>
                                        </div>
                                    </div>
                                </td>
                                <td class="text-center">
                                    <span class="badge-soft badge-soft-slate">{{ $entry->items_count }}</span>
                                </td>
                                <td class="text-end money fw-semibold text-danger">{{ format_qty($entry->total_qty) }} pcs</td>
                                <td class="text-muted fs-7">{{ \Illuminate\Support\Str::limit($entry->notes, 40) ?: '—' }}</td>
                                <td>
                                    <div class="table-actions">
                                        <a href="{{ route('damage.edit', $entry) }}" class="btn btn-sm btn-light btn-icon" title="Edit">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <form method="POST" action="{{ route('damage.destroy', $entry) }}"
                                              data-confirm="Delete damage entry {{ $entry->voucher_no }}? Its quantities will return to the packing balance.">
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
                <span class="text-muted fs-7">Showing {{ $entries->firstItem() }}–{{ $entries->lastItem() }} of {{ $entries->total() }}</span>
                {{ $entries->links() }}
            </div>
        @endif
    </div>
@endsection
