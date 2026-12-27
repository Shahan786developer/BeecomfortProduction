@extends('layouts.app')

@section('title', 'Weekly Report')

@section('content')
    @php
        $resetParams = array_filter([
            'q' => null,
            'employee_id' => $employeeId,
        ], fn ($value) => $value !== null && $value !== '');
        $printParams = array_filter([
            'from' => $from,
            'to' => $to,
            'employee_id' => $employeeId,
            'all' => $all ? 1 : null,
        ], fn ($value) => $value !== null && $value !== '');
        $rangeLabel = $all
            ? 'All dates'
            : (($from && $to)
                ? display_date($from).' – '.display_date($to)
                : ($from
                    ? 'From '.display_date($from)
                    : ($to ? 'Up to '.display_date($to) : 'All dates')));
    @endphp

    <div class="page-heading">
        <div class="page-heading-icon"><i class="bi bi-calendar-week"></i></div>
        <div class="page-heading-text">
            <h1>Weekly Production Report</h1>
            <p>All processes combined — Cutting, Ruff, Complete and Packing. Defaults to the last 7 days and all members.</p>
        </div>
        <div class="page-heading-actions">
            <a href="{{ route('reports.weekly.print', $printParams) }}" target="_blank" rel="noopener" class="btn btn-primary">
                <i class="bi bi-printer"></i> Print Report
            </a>
        </div>
    </div>

    <div class="table-card mb-4">
        <div class="list-toolbar">
            <form method="GET" action="{{ route('reports.weekly') }}" class="toolbar-form">
                <input type="date" name="from" value="{{ $from }}" class="form-control" style="max-width: 155px;" title="Start date">
                <input type="date" name="to" value="{{ $to }}" class="form-control" style="max-width: 155px;" title="End date">
                <select name="employee_id" class="form-select" style="max-width: 220px;" aria-label="Employee">
                    <option value="">All members</option>
                    @foreach ($employees as $employee)
                        <option value="{{ $employee->id }}" @selected((string) $employeeId === (string) $employee->id)>
                            {{ $employee->name }}{{ $employee->designation ? ' — '.$employee->designation : '' }}
                        </option>
                    @endforeach
                </select>
                @if ($all)
                    <input type="hidden" name="all" value="1">
                @endif
                <button class="btn btn-light" type="submit"><i class="bi bi-funnel"></i> Filter</button>
                @if ($all)
                    <a href="{{ route('reports.weekly', $resetParams) }}" class="btn btn-light" title="Show last 7 days">
                        <i class="bi bi-calendar-week"></i> Last 7 Days
                    </a>
                @else
                    <a href="{{ route('reports.weekly', array_merge($resetParams, ['all' => 1])) }}" class="btn btn-light" title="Show all dates">
                        <i class="bi bi-calendar3"></i> All Time
                    </a>
                @endif
                @if (request()->filled('from') || request()->filled('to') || $employeeId || $all)
                    <a href="{{ route('reports.weekly') }}" class="btn btn-light" title="Reset filters"><i class="bi bi-x-lg"></i></a>
                @endif
            </form>
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <span class="badge-soft {{ $all ? 'badge-soft-slate' : 'badge-soft-blue' }}">
                    <i class="bi bi-calendar3"></i> {{ $rangeLabel }}
                    @if ($isDefaultRange) · last 7 days @endif
                </span>
                <span class="badge-soft badge-soft-slate">
                    <i class="bi bi-person"></i> {{ $selectedEmployee?->name ?? 'All members' }}
                </span>
            </div>
        </div>
    </div>

    <div class="app-card">
        <div class="card-body p-3 p-lg-4">
            @include('reports._weekly-content')
        </div>
    </div>
@endsection
