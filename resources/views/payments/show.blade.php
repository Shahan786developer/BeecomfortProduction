@extends('layouts.app')

@section('title', 'Payment Voucher')

@section('content')
    @php
        $printParams = array_filter([
            'from' => request('from'),
            'to' => request('to'),
            'all' => $all ? 1 : null,
        ], fn ($value) => $value !== null && $value !== '');
        $resetParams = array_filter(['q' => request('q')], fn ($value) => $value !== null && $value !== '');
        $rangeLabel = $all
            ? 'All work dates'
            : (($from && $to)
                ? display_date($from).' – '.display_date($to)
                : ($from
                    ? 'From '.display_date($from)
                    : ($to ? 'Up to '.display_date($to) : 'All work dates')));
    @endphp

    <div class="page-heading no-print">
        <div class="page-heading-icon"><i class="bi bi-receipt"></i></div>
        <div class="page-heading-text">
            <h1>Payment Voucher</h1>
            <p>{{ $payment->voucher_no }} · {{ $payment->employee->name }} · {{ display_date($payment->payment_date, 'd M Y') }}</p>
        </div>
        <div class="page-heading-actions">
            <a href="{{ route('payments.print', array_merge(['payment' => $payment], $printParams)) }}" target="_blank" rel="noopener" class="btn btn-primary">
                <i class="bi bi-printer"></i> Print Voucher & Work Report
            </a>
            <a href="{{ route('payments.edit', $payment) }}" class="btn btn-light"><i class="bi bi-pencil"></i> Edit</a>
            <a href="{{ route('payments.create', ['employee_id' => $payment->employee_id]) }}" class="btn btn-light">
                <i class="bi bi-cash-stack"></i> New Payment
            </a>
            <a href="{{ route('payments.index') }}" class="btn btn-light"><i class="bi bi-arrow-left"></i> Back</a>
        </div>
    </div>

    <div class="voucher-wrap mb-4">
        <div class="voucher-card">
            <div class="voucher-header">
                <div class="voucher-brand">
                    <span class="brand-mark"><i class="bi bi-layers-half"></i></span>
                    <div>
                        <h4>Hashmi Brothers</h4>
                        <p>Production Manager · Cash Voucher</p>
                    </div>
                </div>
                <div class="voucher-type">
                    <h3>CASH PAYMENT</h3>
                    <p>{{ $payment->voucher_no }}</p>
                </div>
            </div>

            <div class="voucher-body">
                <div class="voucher-meta">
                    <div>
                        <small>Voucher No</small>
                        <strong class="font-monospace">{{ $payment->voucher_no }}</strong>
                    </div>
                    <div>
                        <small>Payment Date</small>
                        <strong>{{ display_date($payment->payment_date, 'd M Y') }}</strong>
                    </div>
                    <div>
                        <small>Payment Method</small>
                        <strong>{{ $payment->method }}</strong>
                    </div>
                </div>

                <div class="row g-4 mb-4">
                    <div class="col-md-7">
                        <small class="text-muted fs-8 text-uppercase fw-bold" style="letter-spacing: .8px;">Paid To</small>
                        <h5 class="fw-bold mt-1 mb-2">{{ $payment->employee->name }}</h5>
                        <div class="text-muted fs-7">
                            <div><i class="bi bi-person-vcard me-1"></i> {{ $payment->employee->cnic }}</div>
                            @if ($payment->employee->phone)
                                <div class="mt-1"><i class="bi bi-phone me-1"></i> {{ $payment->employee->phone }}</div>
                            @endif
                            @if ($payment->employee->designation)
                                <div class="mt-1"><i class="bi bi-briefcase me-1"></i> {{ $payment->employee->designation }}</div>
                            @endif
                        </div>
                    </div>
                    <div class="col-md-5 text-md-end">
                        <small class="text-muted fs-8 text-uppercase fw-bold" style="letter-spacing: .8px;">Voucher Status</small>
                        <div class="mt-2">
                            <span class="badge-soft badge-soft-success"><i class="bi bi-check-circle"></i> Recorded</span>
                        </div>
                        <div class="text-muted fs-8 mt-2">Saved {{ display_date($payment->created_at, 'd M Y, h:i A') }}</div>
                    </div>
                </div>

                <div class="voucher-amount-box">
                    <div>
                        <small>Amount Paid</small>
                        <div class="amount">{{ money($payment->amount) }}</div>
                    </div>
                    <span class="badge-soft badge-soft-success" style="font-size: .72rem;">
                        <i class="bi bi-cash-stack"></i> {{ strtoupper($payment->method) }}
                    </span>
                </div>

                <div class="voucher-words">
                    <strong>Amount in words:</strong> {{ $payment->amount_in_words }}
                </div>

                @if ($payment->notes)
                    <div class="voucher-note">
                        <strong>Notes:</strong> {{ $payment->notes }}
                    </div>
                @endif
            </div>

            <div class="voucher-footer">
                <span>Hashmi Brothers · Production Manager</span>
                <span>System generated voucher</span>
            </div>
        </div>
    </div>

    <div class="table-card mb-4 no-print">
        <div class="list-toolbar">
            <form method="GET" action="{{ route('payments.show', $payment) }}" class="toolbar-form">
                <span class="fw-semibold fs-7"><i class="bi bi-calendar-range me-1 text-primary"></i> Work report period</span>
                <input type="date" name="from" value="{{ $from }}" class="form-control" style="max-width: 155px;" title="From date">
                <input type="date" name="to" value="{{ $to }}" class="form-control" style="max-width: 155px;" title="To date">
                @if ($all)
                    <input type="hidden" name="all" value="1">
                @endif
                <button class="btn btn-light" type="submit"><i class="bi bi-funnel"></i> Filter</button>
                @if ($all)
                    <a href="{{ route('payments.show', $payment) }}" class="btn btn-light" title="Last 7 days">
                        <i class="bi bi-calendar-week"></i> Last 7 Days
                    </a>
                @else
                    <a href="{{ route('payments.show', array_merge(['payment' => $payment], ['all' => 1])) }}" class="btn btn-light" title="Show all work dates">
                        <i class="bi bi-calendar3"></i> All Time
                    </a>
                @endif
                @if (request()->filled('from') || request()->filled('to') || $all)
                    <a href="{{ route('payments.show', $payment) }}" class="btn btn-light" title="Reset to last 7 days"><i class="bi bi-x-lg"></i></a>
                @endif
            </form>
            <span class="badge-soft {{ $all ? 'badge-soft-slate' : 'badge-soft-blue' }}">
                <i class="bi bi-calendar3"></i> {{ $rangeLabel }}
                @if ($isDefaultRange) · last 7 days @endif
            </span>
        </div>
    </div>

    <div class="app-card">
        <div class="card-body p-0">
            <div class="p-3 p-lg-4">
                @include('payments._work-report')
            </div>
        </div>
    </div>

    <div class="d-flex justify-content-between align-items-center mt-3 no-print">
        <a href="{{ route('payments.index') }}" class="btn btn-light btn-sm"><i class="bi bi-arrow-left"></i> Back to Payments</a>
        <div class="d-flex gap-2">
            <a href="{{ route('ledgers.show', $payment->employee) }}" class="btn btn-light btn-sm">
                <i class="bi bi-journal-text"></i> Employee Ledger
            </a>
            <form method="POST" action="{{ route('payments.destroy', $payment) }}"
                  data-confirm="Delete {{ $payment->voucher_no }}? The employee ledger will be updated.">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-sm btn-outline-danger">
                    <i class="bi bi-trash3"></i> Delete Voucher
                </button>
            </form>
        </div>
    </div>
@endsection
