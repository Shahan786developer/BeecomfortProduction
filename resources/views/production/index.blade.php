@extends('layouts.app')

@section('title', $process->name . ' Production')

@section('content')
    @php
        $processIcon = match ($process->slug) {
            'complete' => 'bi-check2-circle',
            'packing' => 'bi-box-seam',
            default => 'bi-scissors',
        };
        $resetParams = array_filter(['q' => request('q')], fn ($value) => $value !== null && $value !== '');
        $rangeLabel = $all
            ? 'All dates'
            : (($from && $to)
                ? display_date($from).' – '.display_date($to)
                : ($from
                    ? 'From '.display_date($from)
                    : ($to ? 'Up to '.display_date($to) : 'All dates')));
    @endphp

    <div class="page-heading">
        <div class="page-heading-icon">
            <i class="bi {{ $processIcon }}"></i>
        </div>
        <div class="page-heading-text">
            <h1>{{ $process->name }} Production</h1>
            <p>
                @if ($process->slug === 'cutting')
                    Record pieces cut in the Cutting process. Sizes 32–42 are entered in dozens.
                @elseif ($process->slug === 'ruff')
                    Record pieces produced in the Ruff process. Sizes 32–42 are entered in dozens.
                @elseif ($process->slug === 'packing')
                    Record packed pieces. Quantities cannot exceed Complete minus damaged and already packed pieces.
                @else
                    Record completed pieces; quantities are deducted from Ruff remaining and added to Inventory.
                @endif
            </p>
        </div>
        <div class="page-heading-actions">
            @if ($process->slug === 'complete')
                <a href="{{ route('inventory.index') }}" class="btn btn-light">
                    <i class="bi bi-boxes"></i> View Inventory
                </a>
            @endif
            @if ($process->slug === 'packing')
                <a href="{{ route('reports.cross-check') }}" class="btn btn-light">
                    <i class="bi bi-clipboard-check"></i> Cross-check Report
                </a>
            @endif
            <a href="{{ route($process->slug . '.create') }}" class="btn btn-primary">
                <i class="bi bi-plus-lg"></i> New {{ $process->name }} Entry
            </a>
        </div>
    </div>

    <div class="summary-strip">
        <div class="summary-item">
            <small>Entries</small>
            <strong>{{ format_qty($summary['entries']) }}</strong>
        </div>
        <div class="summary-item">
            <small>Total Pieces</small>
            <strong>{{ format_qty($summary['qty']) }}</strong>
        </div>
        <div class="summary-item">
            <small>Total Amount</small>
            <strong>{{ money($summary['amount']) }}</strong>
        </div>
    </div>

    <div class="table-card">
        <div class="list-toolbar">
            <form method="GET" action="{{ route($process->slug . '.index') }}" class="toolbar-form">
                <div class="toolbar-search">
                    <i class="bi bi-search"></i>
                    <input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="Search voucher or employee…">
                </div>
                <input type="date" name="from" value="{{ $from }}" class="form-control" style="max-width: 155px;" title="From date">
                <input type="date" name="to" value="{{ $to }}" class="form-control" style="max-width: 155px;" title="To date">
                @if ($all)
                    <input type="hidden" name="all" value="1">
                @endif
                <button class="btn btn-light" type="submit"><i class="bi bi-funnel"></i> Filter</button>
                @if ($all)
                    <a href="{{ route($process->slug . '.index', $resetParams) }}" class="btn btn-light" title="Show last 7 days">
                        <i class="bi bi-calendar-week"></i> Last 7 Days
                    </a>
                @else
                    <a href="{{ route($process->slug . '.index', array_merge($resetParams, ['all' => 1])) }}" class="btn btn-light" title="Show all dates">
                        <i class="bi bi-calendar3"></i> All Time
                    </a>
                @endif
                @if (request()->filled('q') || request()->filled('from') || request()->filled('to') || $all)
                    <a href="{{ route($process->slug . '.index') }}" class="btn btn-light" title="Reset filters"><i class="bi bi-x-lg"></i></a>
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
                <div class="empty-icon">
                    <i class="bi {{ $processIcon }}"></i>
                </div>
                <h5>No {{ strtolower($process->name) }} entries found</h5>
                <p>{{ request()->filled('q') || request()->filled('from') || request()->filled('to') || $all ? 'Try different filters or switch to All Time.' : 'Create the first entry for this process in the last 7 days.' }}</p>
                <a href="{{ route($process->slug . '.create') }}" class="btn btn-primary btn-sm">
                    <i class="bi bi-plus-lg"></i> New Entry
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
                            <th class="text-end">Total Qty</th>
                            <th class="text-end">Amount</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($entries as $entry)
                            <tr>
                                <td>
                                    <a href="{{ route($process->slug . '.edit', $entry) }}" class="fw-semibold font-monospace">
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
                                <td class="text-end money">{{ format_qty($entry->total_qty) }}</td>
                                <td class="text-end money fw-semibold">{{ money($entry->total_amount) }}</td>
                                <td>
                                    <div class="table-actions">
                                        <a href="{{ route($process->slug . '.print', $entry) }}" target="_blank" rel="noopener"
                                           class="btn btn-sm btn-light btn-icon" title="Print entry">
                                            <i class="bi bi-printer"></i>
                                        </a>
                                        <a href="{{ route($process->slug . '.edit', $entry) }}" class="btn btn-sm btn-light btn-icon" title="Edit">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <form method="POST" action="{{ route($process->slug . '.destroy', $entry) }}"
                                              data-confirm="Delete {{ $entry->voucher_no }}? The employee ledger will be updated.">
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
