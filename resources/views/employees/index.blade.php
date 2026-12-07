@extends('layouts.app')

@section('title', 'Employees')

@section('content')
    <div class="page-heading">
        <div class="page-heading-icon"><i class="bi bi-people"></i></div>
        <div class="page-heading-text">
            <h1>Employees</h1>
            <p>Worker details, CNIC and current payable balance.</p>
        </div>
        <div class="page-heading-actions">
            <a href="{{ route('employees.create') }}" class="btn btn-primary">
                <i class="bi bi-person-plus"></i> Add Employee
            </a>
        </div>
    </div>

    <div class="table-card">
        <div class="list-toolbar">
            <form method="GET" action="{{ route('employees.index') }}" class="toolbar-form">
                <div class="toolbar-search">
                    <i class="bi bi-search"></i>
                    <input type="text" name="q" value="{{ $q }}" class="form-control" placeholder="Search name, CNIC or phone…">
                </div>
                <select name="status" class="form-select" style="max-width: 150px;">
                    <option value="">All status</option>
                    <option value="active" @selected($status === 'active')>Active</option>
                    <option value="inactive" @selected($status === 'inactive')>Inactive</option>
                </select>
                <button class="btn btn-light" type="submit"><i class="bi bi-funnel"></i> Filter</button>
                @if ($q !== '' || $status !== '')
                    <a href="{{ route('employees.index') }}" class="btn btn-light" title="Clear filters"><i class="bi bi-x-lg"></i></a>
                @endif
            </form>
            <span class="text-muted fs-7">{{ $employees->total() }} employee(s)</span>
        </div>

        @if ($employees->isEmpty())
            <div class="empty-state">
                <div class="empty-icon"><i class="bi bi-person-plus"></i></div>
                <h5>No employees found</h5>
                <p>{{ $q !== '' || $status !== '' ? 'Try a different search or filter.' : 'Add your first employee to start production.' }}</p>
                <a href="{{ route('employees.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg"></i> Add Employee</a>
            </div>
        @else
            <div class="table-responsive">
                <table class="table app-table table-scroll table-wide">
                    <thead>
                        <tr>
                            <th>Employee</th>
                            <th>CNIC</th>
                            <th>Phone</th>
                            <th>Age</th>
                            <th>Designation</th>
                            <th class="text-end">Balance</th>
                            <th>Status</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($employees as $employee)
                            @php
                                $balance = (float) ($employee->total_credit ?? 0) - (float) ($employee->total_debit ?? 0);
                            @endphp
                            <tr>
                                <td>
                                    <div class="employee-cell">
                                        <div class="avatar">{{ $employee->initials }}</div>
                                        <div>
                                            <strong>{{ $employee->name }}</strong>
                                            <small>{{ $employee->designation ?: 'Worker' }}</small>
                                        </div>
                                    </div>
                                </td>
                                <td class="font-monospace fs-7">{{ $employee->cnic }}</td>
                                <td class="font-monospace fs-7">{{ $employee->phone ?: '—' }}</td>
                                <td>{{ $employee->age ?: '—' }}</td>
                                <td>{{ $employee->designation ?: '—' }}</td>
                                <td class="text-end">
                                    <span class="money fw-semibold {{ $balance < 0 ? 'debit-text' : '' }}">{{ money($balance) }}</span>
                                </td>
                                <td>
                                    @if ($employee->is_active)
                                        <span class="badge-soft badge-soft-success"><i class="bi bi-check-circle"></i> Active</span>
                                    @else
                                        <span class="badge-soft badge-soft-slate"><i class="bi bi-pause-circle"></i> Inactive</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="table-actions">
                                        <a href="{{ route('ledgers.show', $employee) }}" class="btn btn-sm btn-light btn-icon" title="Ledger">
                                            <i class="bi bi-journal-text"></i>
                                        </a>
                                        <a href="{{ route('employees.edit', $employee) }}" class="btn btn-sm btn-light btn-icon" title="Edit">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <form method="POST" action="{{ route('employees.destroy', $employee) }}"
                                              data-confirm="Delete {{ $employee->name }}? This cannot be undone.">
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
                <span class="text-muted fs-7">Showing {{ $employees->firstItem() }}–{{ $employees->lastItem() }} of {{ $employees->total() }}</span>
                {{ $employees->links() }}
            </div>
        @endif
    </div>
@endsection
