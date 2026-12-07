@extends('layouts.app')

@section('title', 'Payment Voucher')

@section('content')
    <div class="page-heading no-print">
        <div class="page-heading-icon"><i class="bi bi-receipt"></i></div>
        <div class="page-heading-text">
            <h1>Payment Voucher</h1>
            <p>{{ $payment->voucher_no }} · {{ $payment->employee->name }}</p>
        </div>
        <div class="page-heading-actions">
            <button type="button" class="btn btn-primary" data-print><i class="bi bi-printer"></i> Print</button>
            <a href="{{ route('payments.edit', $payment) }}" class="btn btn-light"><i class="bi bi-pencil"></i> Edit</a>
            <a href="{{ route('payments.create', ['employee_id' => $payment->employee_id]) }}" class="btn btn-light">
                <i class="bi bi-plus-lg"></i> New Payment
            </a>
            <a href="{{ route('payments.index') }}" class="btn btn-light"><i class="bi bi-arrow-left"></i> Back</a>
        </div>
    </div>

    <div class="voucher-wrap">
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

                <div class="signature-row">
                    <div class="signature-line">Prepared By</div>
                    <div class="signature-line">Employee Signature</div>
                    <div class="signature-line">Authorized By</div>
                </div>
            </div>

            <div class="voucher-footer">
                <span>Hashmi Brothers · Production Manager</span>
                <span>System generated voucher</span>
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
    </div>
@endsection
