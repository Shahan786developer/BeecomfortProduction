@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    <div class="page-heading">
        <div class="page-heading-icon"><i class="bi bi-speedometer2"></i></div>
        <div class="page-heading-text">
            <h1>Production Dashboard</h1>
            <p>Cutting, Ruff, Complete, Packing, damage, inventory and employee payables at a glance.</p>
        </div>
        <div class="page-heading-actions">
            <a href="{{ route('cutting.create') }}" class="btn btn-primary">
                <i class="bi bi-scissors"></i> New Cutting Entry
            </a>
            <a href="{{ route('ruff.create') }}" class="btn btn-light">
                <i class="bi bi-plus-lg"></i> New Ruff Entry
            </a>
            <a href="{{ route('complete.create') }}" class="btn btn-light">
                <i class="bi bi-check2-circle"></i> New Complete Entry
            </a>
            <a href="{{ route('packing.create') }}" class="btn btn-light">
                <i class="bi bi-box-seam"></i> New Packing Entry
            </a>
        </div>
    </div>

    <div class="dashboard-grid">
        <div class="flow-card">
            <div class="flow-head">
                <span><i class="bi bi-diagram-3 me-1"></i> Production Flow</span>
                <span class="flow-live">Live</span>
            </div>

            <div class="flow-metrics">
                <div class="flow-metric">
                    <small>Cutting Produced</small>
                    <strong>{{ format_qty($stats['cutting'] ?? 0) }}</strong><span>pcs</span>
                </div>
                <div class="flow-metric">
                    <small>Ruff Produced</small>
                    <strong>{{ format_qty($stats['ruff']) }}</strong><span>pcs</span>
                </div>
                <div class="flow-metric">
                    <small>Completed</small>
                    <strong>{{ format_qty($stats['complete']) }}</strong><span>pcs</span>
                </div>
                <div class="flow-metric">
                    <small>Packed</small>
                    <strong>{{ format_qty($stats['packing'] ?? 0) }}</strong><span>pcs</span>
                </div>
                <div class="flow-metric">
                    <small>Damaged</small>
                    <strong>{{ format_qty($stats['damage'] ?? 0) }}</strong><span>pcs</span>
                </div>
                <div class="flow-metric">
                    <small>In Inventory</small>
                    <strong>{{ format_qty($stats['inventory']) }}</strong><span>pcs</span>
                </div>
            </div>

            <div class="flow-progress">
                <div style="width: {{ min(100, max(0, $stats['completion_pct'])) }}%"></div>
            </div>
            <div class="flow-progress-label">
                <span>{{ number_format($stats['completion_pct'], 1) }}% completed</span>
                <span>{{ format_qty($stats['remaining']) }} pcs still in process · {{ format_qty($stats['packing_balance'] ?? 0) }} pcs waiting to pack</span>
            </div>
        </div>

        <div class="payable-card">
            <div class="payable-top">
                <span>Employee Payable</span>
                <span class="payable-icon"><i class="bi bi-wallet2"></i></span>
            </div>
            <div class="payable-amount">{{ money($stats['payable']) }}</div>
            <p>Production credits minus cash payments recorded.</p>
            <div class="payable-actions">
                <a href="{{ route('payments.create') }}" class="btn btn-primary btn-sm">
                    <i class="bi bi-cash-stack"></i> Pay Employee
                </a>
                <a href="{{ route('ledgers.index') }}" class="btn btn-light btn-sm">
                    <i class="bi bi-journal-text"></i> View Ledger
                </a>
            </div>
        </div>
    </div>

    <div class="summary-strip">
        <div class="summary-item">
            <small>Active Employees</small>
            <strong>{{ format_qty($counts['employees']) }}</strong>
        </div>
        <div class="summary-item">
            <small>Production Entries</small>
            <strong>{{ format_qty($counts['entries']) }}</strong>
        </div>
        <div class="summary-item">
            <small>Paid This Month</small>
            <strong>{{ money($counts['paid_month']) }}</strong>
        </div>
    </div>

    <div class="app-card mb-4">
        <div class="card-head">
            <div>
                <h5><i class="bi bi-box-seam me-1 text-primary"></i> Inventory Stock</h5>
                <p>
                    Available finished goods from Complete Production, minus packed and damaged pieces ·
                    {{ format_qty($stockSummary['articles']) }} article{{ $stockSummary['articles'] === 1 ? '' : 's' }} in stock.
                </p>
            </div>
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <span class="badge-soft badge-soft-success">
                    {{ format_qty($stockSummary['pieces']) }} pcs · {{ money($stockSummary['value']) }}
                </span>
                <a href="{{ route('inventory.index') }}" class="btn btn-sm btn-outline-primary">
                    <i class="bi bi-arrow-right-circle"></i> Open Inventory
                </a>
            </div>
        </div>

        @if ($stockRows->isEmpty())
            <div class="empty-state">
                <div class="empty-icon"><i class="bi bi-box-seam"></i></div>
                <h5>No finished stock yet</h5>
                <p>Record a Complete entry and its pieces will appear here automatically.</p>
                <a href="{{ route('complete.create') }}" class="btn btn-primary btn-sm">
                    <i class="bi bi-plus-lg"></i> New Complete Entry
                </a>
            </div>
        @else
            <div class="table-responsive">
                <table class="table app-table table-scroll">
                    <thead>
                        <tr>
                            <th>Article / Color</th>
                            <th class="text-end">In Stock</th>
                            <th>Stock by Size</th>
                            <th class="text-end">Stock Value</th>
                            <th>Last In</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($stockRows as $row)
                            <tr>
                                <td>
                                    <div class="fw-semibold">{{ $row['article'] }}</div>
                                    <div class="color-chip mt-1">
                                        <span style="background: {{ $row['color_code'] }};"></span>
                                        {{ $row['color'] }}
                                    </div>
                                </td>
                                <td class="text-end">
                                    <span class="badge-soft badge-soft-success">{{ format_qty($row['stock_total'] ?? $row['complete_total']) }} pcs</span>
                                    <div class="text-muted fs-8 mt-1">
                                        Complete {{ format_qty($row['complete_total']) }} · Packed {{ format_qty($row['packing_total'] ?? 0) }} · Damage {{ format_qty($row['damage_total'] ?? 0) }}
                                    </div>
                                </td>
                                <td>
                                    <div class="avail-sizes">
                                        @foreach (($row['stock'] ?? $row['complete']) as $size => $qty)
                                            @if ($qty > 0)
                                                <span class="avail-chip"><b>{{ $size }}</b> · {{ format_qty($qty) }}</span>
                                            @endif
                                        @endforeach
                                    </div>
                                </td>
                                <td class="text-end money">{{ money($row['stock_value'] ?? $row['complete_value']) }}</td>
                                <td class="text-muted fs-7 text-nowrap">{{ display_date($row['last_complete_date']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <div class="app-card mb-4">
        <div class="card-head">
            <div>
                <h5><i class="bi bi-boxes me-1 text-primary"></i> Work in Process</h5>
                <p>Waiting in process: Ruff pieces to complete, cut pieces waiting for Ruff, and completed pieces waiting to pack. Details are on the Inventory page.</p>
            </div>
            <a href="{{ route('complete.create') }}" class="btn btn-sm btn-outline-primary">
                <i class="bi bi-arrow-right-circle"></i> Complete Production
            </a>
        </div>

        @if ($wip->isEmpty())
            <div class="empty-state">
                <div class="empty-icon"><i class="bi bi-inboxes"></i></div>
                <h5>No work in process yet</h5>
                <p>Create a Ruff entry to start the production flow.</p>
                <a href="{{ route('ruff.create') }}" class="btn btn-primary btn-sm">
                    <i class="bi bi-plus-lg"></i> New Ruff Entry
                </a>
            </div>
        @else
            <div class="table-responsive">
                <table class="table app-table">
                    <thead>
                        <tr>
                            <th>Article / Color</th>
                            <th class="text-end">Ruff</th>
                            <th class="text-end">Complete</th>
                            <th class="text-end">Remaining</th>
                            <th>Remaining by Size</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($wip as $row)
                            <tr>
                                <td>
                                    <div class="fw-semibold">{{ $row['article'] }}</div>
                                    <div class="color-chip mt-1">
                                        <span style="background: {{ $row['color_code'] }};"></span>
                                        {{ $row['color'] }}
                                    </div>
                                </td>
                                <td class="text-end money">{{ format_qty($row['ruff_total']) }}</td>
                                <td class="text-end money">{{ format_qty($row['complete_total']) }}</td>
                                <td class="text-end">
                                    <span class="badge-soft {{ $row['remaining_total'] > 0 ? 'badge-soft-warning' : 'badge-soft-success' }}">
                                        {{ format_qty($row['remaining_total']) }} pcs
                                    </span>
                                </td>
                                <td>
                                    <div class="avail-sizes">
                                        @foreach ($row['remaining'] as $size => $qty)
                                            @if ($qty > 0)
                                                <span class="avail-chip"><b>{{ $size }}</b> · {{ format_qty($qty) }}</span>
                                            @endif
                                        @endforeach
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <div class="row g-4">
        <div class="col-xl-7">
            <div class="app-card h-100">
                <div class="card-head">
                    <div>
                        <h5><i class="bi bi-clock-history me-1 text-primary"></i> Recent Production</h5>
                        <p>Latest Cutting, Ruff, Complete and Packing entries.</p>
                    </div>
                    <a href="{{ route('ruff.index') }}" class="btn btn-sm btn-light">View all</a>
                </div>

                @if ($recent->isEmpty())
                    <div class="empty-state py-4">
                        <p class="mb-0">No production entries yet.</p>
                    </div>
                @else
                    <div class="table-responsive">
                        <table class="table app-table">
                            <thead>
                                <tr>
                                    <th>Voucher</th>
                                    <th>Employee</th>
                                    <th>Process</th>
                                    <th class="text-end">Qty</th>
                                    <th class="text-end">Amount</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($recent as $entry)
                                    <tr>
                                        <td>
                                            <a href="{{ route($entry->process->slug . '.edit', $entry) }}" class="fw-semibold font-monospace">
                                                {{ $entry->voucher_no }}
                                            </a>
                                            <div class="text-muted fs-8">{{ display_date($entry->entry_date) }}</div>
                                        </td>
                                        <td>{{ $entry->employee->name }}</td>
                                        <td>
                                            <span class="badge-soft {{ $entry->is_ruff ? 'badge-soft-blue' : 'badge-soft-purple' }}">
                                                {{ $entry->process->name }}
                                            </span>
                                        </td>
                                        <td class="text-end money">{{ format_qty($entry->total_qty) }}</td>
                                        <td class="text-end money">{{ money($entry->total_amount) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>

        <div class="col-xl-5">
            <div class="app-card h-100">
                <div class="card-head">
                    <div>
                        <h5><i class="bi bi-receipt me-1 text-primary"></i> Recent Payments</h5>
                        <p>Latest cash vouchers.</p>
                    </div>
                    <a href="{{ route('payments.index') }}" class="btn btn-sm btn-light">View all</a>
                </div>

                @if ($recentPayments->isEmpty())
                    <div class="empty-state py-4">
                        <p class="mb-0">No cash payments yet.</p>
                    </div>
                @else
                    <div class="table-responsive">
                        <table class="table app-table">
                            <thead>
                                <tr>
                                    <th>Voucher</th>
                                    <th>Employee</th>
                                    <th class="text-end">Amount</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($recentPayments as $payment)
                                    <tr>
                                        <td>
                                            <a href="{{ route('payments.show', $payment) }}" class="fw-semibold font-monospace">
                                                {{ $payment->voucher_no }}
                                            </a>
                                            <div class="text-muted fs-8">{{ display_date($payment->payment_date) }}</div>
                                        </td>
                                        <td>{{ $payment->employee->name }}</td>
                                        <td class="text-end money">{{ money($payment->amount) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <div class="quick-actions mt-4">
        <a href="{{ route('ruff.create') }}" class="quick-action">
            <i class="bi bi-scissors"></i> Record Ruff Work
        </a>
        <a href="{{ route('complete.create') }}" class="quick-action">
            <i class="bi bi-check2-circle"></i> Record Complete Work
        </a>
        <a href="{{ route('packing.create') }}" class="quick-action">
            <i class="bi bi-box-seam"></i> Record Packing Work
        </a>
        <a href="{{ route('damage.create') }}" class="quick-action">
            <i class="bi bi-exclamation-diamond"></i> Record Damage
        </a>
        <a href="{{ route('reports.weekly') }}" class="quick-action">
            <i class="bi bi-calendar-week"></i> Weekly Report
        </a>
        <a href="{{ route('reports.cross-check') }}" class="quick-action">
            <i class="bi bi-clipboard-check"></i> Cross-Check Report
        </a>
        <a href="{{ route('payments.create') }}" class="quick-action">
            <i class="bi bi-cash-stack"></i> Cash Payment
        </a>
        <a href="{{ route('employees.create') }}" class="quick-action">
            <i class="bi bi-person-plus"></i> Add Employee
        </a>
        <a href="{{ route('rates.create') }}" class="quick-action">
            <i class="bi bi-cash-coin"></i> Set a Rate
        </a>
    </div>
@endsection
