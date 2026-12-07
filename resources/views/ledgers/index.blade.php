@extends('layouts.app')

@section('title', 'Employee Ledger')

@section('content')
    <div class="page-heading">
        <div class="page-heading-icon"><i class="bi bi-journal-text"></i></div>
        <div class="page-heading-text">
            <h1>Employee Ledger</h1>
            <p>Production credits, cash payments and payable balances.</p>
        </div>
        <div class="page-heading-actions">
            <a href="{{ route('payments.create') }}" class="btn btn-primary"><i class="bi bi-cash-stack"></i> Pay Employee</a>
        </div>
    </div>

    <div class="summary-strip">
        <div class="summary-item">
            <small>Employees</small>
            <strong>{{ format_qty($employees->total()) }}</strong>
        </div>
        <div class="summary-item">
            <small>Total Payable</small>
            <strong>{{ money($totalPayable) }}</strong>
        </div>
        <div class="summary-item">
            <small>Ledger Basis</small>
            <strong>Credit − Debit</strong>
        </div>
    </div>

    <div class="table-card">
        <div class="list-toolbar">
            <form method="GET" action="{{ route('ledgers.index') }}" class="toolbar-form">
                <div class="toolbar-search">
                    <i class="bi bi-search"></i>
                    <input type="text" name="q" value="{{ $q }}" class="form-control" placeholder="Search employee, CNIC or phone…">
                </div>
                <button class="btn btn-light" type="submit"><i class="bi bi-funnel"></i> Filter</button>
                @if ($q !== '')
                    <a href="{{ route('ledgers.index') }}" class="btn btn-light" title="Clear search"><i class="bi bi-x-lg"></i></a>
                @endif
            </form>
            <span class="text-muted fs-7">{{ $employees->total() }} employee(s)</span>
        </div>

        @if ($employees->isEmpty())
            <div class="empty-state">
                <div class="empty-icon"><i class="bi bi-journal-text"></i></div>
                <h5>No employees found</h5>
                <p>{{ $q !== '' ? 'Try a different search.' : 'Add employees and record production to build ledgers.' }}</p>
                <a href="{{ route('employees.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-person-plus"></i> Add Employee</a>
            </div>
        @else
            <div class="table-responsive">
                <table class="table app-table table-scroll">
                    <thead>
                        <tr>
                            <th>Employee</th>
                            <th>CNIC</th>
                            <th class="text-end">Total Credit</th>
                            <th class="text-end">Total Debit</th>
                            <th class="text-end">Balance</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($employees as $employee)
                            @php
                                $credit = (float) ($employee->total_credit ?? 0);
                                $debit = (float) ($employee->total_debit ?? 0);
                                $balance = $credit - $debit;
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
                                <td class="text-end money credit-text">{{ money($credit) }}</td>
                                <td class="text-end money debit-text">{{ money($debit) }}</td>
                                <td class="text-end">
                                    <span class="money fw-bold {{ $balance < 0 ? 'debit-text' : '' }}">{{ money($balance) }}</span>
                                </td>
                                <td>
                                    <div class="table-actions">
                                        <a href="{{ route('ledgers.show', $employee) }}" class="btn btn-sm btn-light">
                                            <i class="bi bi-journal-text"></i> Ledger
                                        </a>
                                        <a href="{{ route('payments.create', ['employee_id' => $employee->id]) }}" class="btn btn-sm btn-primary btn-icon" title="Pay employee">
                                            <i class="bi bi-cash"></i>
                                        </a>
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
