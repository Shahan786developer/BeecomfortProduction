@extends('layouts.app')

@section('title', 'Print Payment Voucher & Work Report')

@section('content')
    @php
        $printParams = array_filter([
            'from' => $from,
            'to' => $to,
            'all' => $all ? 1 : null,
        ], fn ($value) => $value !== null && $value !== '');
        $rangeLabel = $all
            ? 'All work dates'
            : (($from && $to)
                ? display_date($from).' – '.display_date($to)
                : ($from
                    ? 'From '.display_date($from)
                    : ($to ? 'Up to '.display_date($to) : 'All work dates')));
    @endphp

    <div class="page-heading no-print">
        <div class="page-heading-icon"><i class="bi bi-printer"></i></div>
        <div class="page-heading-text">
            <h1>Payment Voucher & Work Report</h1>
            <p>{{ $payment->voucher_no }} · {{ $payment->employee->name }} · {{ $rangeLabel }}</p>
        </div>
        <div class="page-heading-actions">
            <button type="button" class="btn btn-primary" data-print><i class="bi bi-printer"></i> Print</button>
            <a href="{{ route('payments.show', array_merge(['payment' => $payment], $printParams)) }}" class="btn btn-light">
                <i class="bi bi-arrow-left"></i> Back to Voucher
            </a>
        </div>
    </div>

    <div class="voucher-wrap voucher-wide">
        <div class="voucher-card print-sheet">
            <div class="voucher-header">
                <div class="voucher-brand">
                    <span class="brand-mark"><i class="bi bi-layers-half"></i></span>
                    <div>
                        <h4>Hashmi Brothers</h4>
                        <p>Production Manager · Payment Voucher & Work Report</p>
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
                    <div>
                        <small>Employee</small>
                        <strong>{{ $payment->employee->name }}</strong>
                    </div>
                </div>

                <div class="row g-3 align-items-center mb-3">
                    <div class="col-md-7">
                        <div class="text-muted fs-7">
                            @if ($payment->employee->cnic)
                                <span class="me-3"><i class="bi bi-person-vcard me-1"></i>{{ $payment->employee->cnic }}</span>
                            @endif
                            @if ($payment->employee->designation)
                                <span><i class="bi bi-briefcase me-1"></i>{{ $payment->employee->designation }}</span>
                            @endif
                        </div>
                        @if ($payment->notes)
                            <div class="voucher-note mt-2 mb-0"><strong>Notes:</strong> {{ $payment->notes }}</div>
                        @endif
                    </div>
                    <div class="col-md-5 text-md-end">
                        <div class="payment-print-total">
                            <small>Amount Paid</small>
                            <strong>{{ money($payment->amount) }}</strong>
                        </div>
                    </div>
                </div>

                <div class="voucher-words mb-3">
                    <strong>Amount in words:</strong> {{ $payment->amount_in_words }}
                </div>

                <div class="divider"></div>

                @include('payments._work-report')

                <div class="signature-row">
                    <div class="signature-line">Prepared By</div>
                    <div class="signature-line">Employee Signature</div>
                    <div class="signature-line">Authorized By</div>
                </div>
            </div>

            <div class="voucher-footer">
                <span>Hashmi Brothers · Production Manager</span>
                <span>{{ $payment->voucher_no }} · {{ $rangeLabel }}</span>
            </div>
        </div>
    </div>
@endsection
