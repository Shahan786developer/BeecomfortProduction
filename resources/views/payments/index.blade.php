@extends('layouts.app')

@section('title', 'Cash Payments')

@section('content')
    <div class="page-heading">
        <div class="page-heading-icon"><i class="bi bi-wallet2"></i></div>
        <div class="page-heading-text">
            <h1>Cash Payments</h1>
            <p>Pay employees and record the debit in their ledger.</p>
        </div>
        <div class="page-heading-actions">
            <a href="{{ route('payments.create') }}" class="btn btn-primary">
                <i class="bi bi-plus-lg"></i> New Payment
            </a>
        </div>
    </div>

    <div class="summary-strip">
        <div class="summary-item">
            <small>Vouchers</small>
            <strong>{{ format_qty($summary['count']) }}</strong>
        </div>
        <div class="summary-item">
            <small>Total Paid</small>
            <strong>{{ money($summary['amount']) }}</strong>
        </div>
        <div class="summary-item">
            <small>Payment Method</small>
            <strong>Cash</strong>
        </div>
    </div>

    <div class="table-card">
        <div class="list-toolbar">
            <form method="GET" action="{{ route('payments.index') }}" class="toolbar-form">
                <div class="toolbar-search">
                    <i class="bi bi-search"></i>
                    <input type="text" name="q" value="{{ $q }}" class="form-control" placeholder="Search voucher or employee…">
                </div>
                <input type="date" name="from" value="{{ $from }}" class="form-control" style="max-width: 155px;" title="From date">
                <input type="date" name="to" value="{{ $to }}" class="form-control" style="max-width: 155px;" title="To date">
                <button class="btn btn-light" type="submit"><i class="bi bi-funnel"></i> Filter</button>
                @if ($q !== '' || $from || $to)
                    <a href="{{ route('payments.index') }}" class="btn btn-light" title="Clear filters"><i class="bi bi-x-lg"></i></a>
                @endif
            </form>
            <span class="text-muted fs-7">{{ $payments->total() }} voucher(s)</span>
        </div>

        @if ($payments->isEmpty())
            <div class="empty-state">
                <div class="empty-icon"><i class="bi bi-receipt"></i></div>
                <h5>No payments found</h5>
                <p>{{ $q !== '' || $from || $to ? 'Try different filters.' : 'Record a cash payment to an employee.' }}</p>
                <a href="{{ route('payments.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg"></i> New Payment</a>
            </div>
        @else
            <div class="table-responsive">
                <table class="table app-table table-scroll">
                    <thead>
                        <tr>
                            <th>Voucher</th>
                            <th>Date</th>
                            <th>Employee</th>
                            <th>Method</th>
                            <th>Notes</th>
                            <th class="text-end">Amount</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($payments as $payment)
                            <tr>
                                <td>
                                    <a href="{{ route('payments.show', $payment) }}" class="fw-semibold font-monospace">
                                        {{ $payment->voucher_no }}
                                    </a>
                                </td>
                                <td class="text-muted fs-7 text-nowrap">{{ display_date($payment->payment_date) }}</td>
                                <td>
                                    <div class="employee-cell">
                                        <div class="avatar avatar-sm">{{ $payment->employee->initials }}</div>
                                        <div>
                                            <strong>{{ $payment->employee->name }}</strong>
                                            <small>{{ $payment->employee->cnic }}</small>
                                        </div>
                                    </div>
                                </td>
                                <td><span class="badge-soft badge-soft-success"><i class="bi bi-cash"></i> {{ $payment->method }}</span></td>
                                <td class="text-muted fs-7">{{ \Illuminate\Support\Str::limit($payment->notes, 40) ?: '—' }}</td>
                                <td class="text-end money fw-semibold">{{ money($payment->amount) }}</td>
                                <td>
                                    <div class="table-actions">
                                        <a href="{{ route('payments.show', $payment) }}" class="btn btn-sm btn-light btn-icon" title="View voucher">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                        <a href="{{ route('payments.edit', $payment) }}" class="btn btn-sm btn-light btn-icon" title="Edit">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <form method="POST" action="{{ route('payments.destroy', $payment) }}"
                                              data-confirm="Delete {{ $payment->voucher_no }}? The employee ledger will be updated.">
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
                <span class="text-muted fs-7">Showing {{ $payments->firstItem() }}–{{ $payments->lastItem() }} of {{ $payments->total() }}</span>
                {{ $payments->links() }}
            </div>
        @endif
    </div>
@endsection
