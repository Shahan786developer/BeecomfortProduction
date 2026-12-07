@extends('layouts.app')

@section('title', 'Ledger · ' . $employee->name)

@section('content')
    <div class="page-heading">
        <div class="page-heading-icon"><i class="bi bi-journal-text"></i></div>
        <div class="page-heading-text">
            <h1>Employee Ledger</h1>
            <p>Account statement for {{ $employee->name }}.</p>
        </div>
        <div class="page-heading-actions">
            <a href="{{ route('payments.create', ['employee_id' => $employee->id]) }}" class="btn btn-primary">
                <i class="bi bi-cash-stack"></i> Pay Employee
            </a>
            <a href="{{ route('employees.edit', $employee) }}" class="btn btn-light"><i class="bi bi-pencil"></i> Edit</a>
            <a href="{{ route('ledgers.index') }}" class="btn btn-light"><i class="bi bi-arrow-left"></i> Back</a>
        </div>
    </div>

    <div class="ledger-hero">
        <div class="ledger-person">
            <div class="avatar avatar-lg">{{ $employee->initials }}</div>
            <div>
                <h4>{{ $employee->name }}</h4>
                <p>
                    {{ $employee->designation ?: 'Worker' }}
                    <span class="mx-1">·</span>
                    <span class="font-monospace">{{ $employee->cnic }}</span>
                    @if ($employee->phone)
                        <span class="mx-1">·</span>
                        <span class="font-monospace">{{ $employee->phone }}</span>
                    @endif
                </p>
                <span class="badge-soft {{ $employee->is_active ? 'badge-soft-success' : 'badge-soft-slate' }} mt-2">
                    <i class="bi {{ $employee->is_active ? 'bi-check-circle' : 'bi-pause-circle' }}"></i>
                    {{ $employee->is_active ? 'Active' : 'Inactive' }}
                </span>
            </div>
        </div>
        <div class="ledger-balance">
            <small>Current Balance</small>
            <strong class="{{ $balance < 0 ? 'negative' : '' }}">{{ money($balance) }}</strong>
            <div class="text-muted fs-8">{{ $balance < 0 ? 'Advance paid to employee' : 'Payable to employee' }}</div>
        </div>
    </div>

    <div class="ledger-summary">
        <div>
            <small>Total Credit</small>
            <strong class="credit-text">{{ money($totalCredit) }}</strong>
        </div>
        <div>
            <small>Total Debit</small>
            <strong class="debit-text">{{ money($totalDebit) }}</strong>
        </div>
        <div>
            <small>Balance</small>
            <strong class="{{ $balance < 0 ? 'debit-text' : '' }}">{{ money($balance) }}</strong>
        </div>
    </div>

    <div class="table-card">
        <div class="card-head">
            <div>
                <h5><i class="bi bi-list-ul me-1 text-primary"></i> Ledger Entries</h5>
                <p>Credits are production earnings. Debits are cash payments.</p>
            </div>
            <span class="text-muted fs-7">{{ count($rows) }} entr{{ count($rows) === 1 ? 'y' : 'ies' }}</span>
        </div>

        @if (empty($rows))
            <div class="empty-state">
                <div class="empty-icon"><i class="bi bi-journal"></i></div>
                <h5>No ledger entries yet</h5>
                <p>Record a Ruff or Complete entry to credit this employee.</p>
                <a href="{{ route('ruff.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg"></i> New Ruff Entry</a>
            </div>
        @else
            <div class="table-responsive">
                <table class="table app-table table-scroll">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Description</th>
                            <th>Type</th>
                            <th class="text-end">Credit</th>
                            <th class="text-end">Debit</th>
                            <th class="text-end">Balance</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rows as $row)
                            @php $ledger = $row['ledger']; @endphp
                            <tr>
                                <td class="text-muted fs-7 text-nowrap">{{ display_date($ledger->entry_date) }}</td>
                                <td>
                                    <div class="fw-semibold">{{ $ledger->description }}</div>
                                    <div class="text-muted fs-8">{{ display_date($ledger->created_at, 'd M Y, h:i A') }}</div>
                                </td>
                                <td>
                                    @if ($ledger->is_credit)
                                        <span class="badge-soft badge-soft-success"><i class="bi bi-arrow-down-left"></i> Credit</span>
                                    @else
                                        <span class="badge-soft badge-soft-danger"><i class="bi bi-arrow-up-right"></i> Debit</span>
                                    @endif
                                </td>
                                <td class="text-end money credit-text">{{ $ledger->is_credit ? money($ledger->amount) : '—' }}</td>
                                <td class="text-end money debit-text">{{ $ledger->is_credit ? '—' : money($ledger->amount) }}</td>
                                <td class="text-end running-balance {{ $row['running'] < 0 ? 'debit-text' : '' }}">
                                    {{ money($row['running']) }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <div class="app-card mt-4">
        <div class="card-body d-flex gap-3 align-items-start">
            <div class="payable-icon" style="background: var(--primary-soft); color: var(--primary);"><i class="bi bi-info-circle"></i></div>
            <div>
                <h6 class="fw-bold mb-1">How the balance works</h6>
                <p class="text-muted fs-7 mb-0">
                    A production entry credits the employee with its total amount. A cash payment debits the employee.
                    The balance is total credits minus total debits. A negative balance means the employee has been paid an advance.
                </p>
            </div>
        </div>
    </div>
@endsection
