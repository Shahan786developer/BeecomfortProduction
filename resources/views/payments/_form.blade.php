@php
    $payment = $payment ?? null;
    $selectedEmployee = old('employee_id', $payment?->employee_id ?? $selectedEmployeeId ?? null);
    $paymentDate = old('payment_date', $payment?->payment_date?->format('Y-m-d') ?? now()->toDateString());
@endphp

<form method="POST" id="paymentForm" action="{{ $payment ? route('payments.update', $payment) : route('payments.store') }}">
    @csrf
    @if ($payment)
        @method('PUT')
    @endif

    <div class="row g-4">
        <div class="col-lg-7">
            <div class="form-card h-100">
                <div class="form-card-header">
                    <div>
                        <h5>{{ $payment ? 'Edit Payment' : 'New Cash Payment' }}</h5>
                        <p>Pay an employee in cash. A debit entry is added to their ledger.</p>
                    </div>
                    <span class="badge-soft badge-soft-success"><i class="bi bi-cash-stack"></i> Cash</span>
                </div>

                <div class="form-card-body">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label" for="employee_id">Employee <span class="req">*</span></label>
                            <select id="employee_id" name="employee_id" class="form-select tom-select @error('employee_id') is-invalid @enderror"
                                    data-placeholder="Search employee by name…">
                                <option value="">Select employee</option>
                                @foreach ($employees as $employee)
                                    <option value="{{ $employee->id }}" @selected((string) $selectedEmployee === (string) $employee->id)>
                                        {{ $employee->name }}{{ $employee->designation ? ' — '.$employee->designation : '' }}
                                    </option>
                                @endforeach
                            </select>
                            @error('employee_id') <div class="text-danger fs-7 mt-1">{{ $message }}</div> @enderror
                        </div>

                        <div class="col-md-5">
                            <label class="form-label" for="payment_date">Payment Date <span class="req">*</span></label>
                            <input type="date" id="payment_date" name="payment_date" value="{{ $paymentDate }}"
                                   class="form-control @error('payment_date') is-invalid @enderror" required>
                            @error('payment_date') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="col-md-7">
                            <label class="form-label" for="amount">Amount <span class="req">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text">Rs</span>
                                <input type="number" id="amount" name="amount" value="{{ old('amount', $payment?->amount) }}"
                                       class="form-control font-monospace @error('amount') is-invalid @enderror"
                                       min="0.01" max="99999999" step="0.01" placeholder="0.00" required>
                            </div>
                            @error('amount') <div class="text-danger fs-7 mt-1">{{ $message }}</div> @enderror
                        </div>

                        <div class="col-12">
                            <label class="form-label" for="notes">Notes</label>
                            <textarea id="notes" name="notes" rows="3" class="form-control @error('notes') is-invalid @enderror"
                                      placeholder="Optional note, e.g. weekly payment">{{ old('notes', $payment?->notes) }}</textarea>
                            @error('notes') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>

                    <div class="client-errors mt-3" id="paymentErrors"></div>
                </div>

                <div class="form-card-footer">
                    <a href="{{ $payment ? route('payments.show', $payment) : route('payments.index') }}" class="btn btn-light">Cancel</a>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check-lg"></i> {{ $payment ? 'Update Payment' : 'Save Payment' }}
                    </button>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="form-card h-100">
                <div class="form-card-header">
                    <div>
                        <h5>Payment Summary</h5>
                        <p>Live balance for the selected employee.</p>
                    </div>
                    <span class="payable-icon" style="width: 34px; height: 34px; font-size: .95rem;"><i class="bi bi-calculator"></i></span>
                </div>

                <div class="form-card-body">
                    <div class="employee-info-card mb-3">
                        <div class="employee-info-head mb-0">
                            <div class="avatar" id="payEmpAvatar">—</div>
                            <div>
                                <strong id="payEmpName">Select an employee</strong>
                                <small id="payEmpDesignation">CNIC and mobile will appear here</small>
                            </div>
                        </div>
                        <div class="info-grid mt-3 d-none" id="payEmployeeGrid">
                            <div class="info-item">
                                <small>CNIC</small>
                                <strong class="font-monospace" id="payEmpCnic">—</strong>
                            </div>
                            <div class="info-item">
                                <small>Mobile</small>
                                <strong class="font-monospace" id="payEmpPhone">—</strong>
                            </div>
                        </div>
                    </div>

                    <div class="payment-summary-card">
                        <div class="payment-summary-row">
                            <span>Current balance</span>
                            <strong id="payCurrentBalance">Rs 0.00</strong>
                        </div>
                        <div class="payment-summary-row">
                            <span>This payment</span>
                            <strong id="payPaymentAmount">Rs 0.00</strong>
                        </div>
                        <div class="payment-summary-row balance">
                            <span>Balance after payment</span>
                            <strong id="payAfterBalance">Rs 0.00</strong>
                        </div>
                    </div>

                    <div class="payment-warning mt-3 d-none" id="paymentWarning">
                        <i class="bi bi-exclamation-triangle"></i> This payment is more than the current balance and will create an advance.
                    </div>

                    <div class="form-hint mt-3">
                        A cash payment creates a <strong>debit</strong> in the employee ledger. Production entries create credits.
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script type="application/json" id="payment-config">{!! json_encode([
        'employees' => $employeeData,
    ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!}</script>
</form>

@push('scripts')
<script>
    (function () {
        const form = document.getElementById('paymentForm');
        if (!form) return;

        const config = JSON.parse(document.getElementById('payment-config').textContent || '{}');
        const employees = config.employees || {};
        const select = document.getElementById('employee_id');
        const amount = document.getElementById('amount');
        const errors = document.getElementById('paymentErrors');

        function money(value) {
            return 'Rs ' + (Number(value) || 0).toLocaleString('en-US', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2,
            });
        }

        function initials(name) {
            const parts = String(name || '').trim().split(/\s+/).filter(Boolean);
            if (!parts.length) return '—';
            return ((parts[0][0] || '') + (parts.length > 1 ? parts[parts.length - 1][0] : '')).toUpperCase();
        }

        function paint() {
            const data = select && select.value ? employees[select.value] : null;
            const name = document.getElementById('payEmpName');
            const designation = document.getElementById('payEmpDesignation');
            const avatar = document.getElementById('payEmpAvatar');
            const grid = document.getElementById('payEmployeeGrid');
            const cnic = document.getElementById('payEmpCnic');
            const phone = document.getElementById('payEmpPhone');
            const current = document.getElementById('payCurrentBalance');
            const payment = document.getElementById('payPaymentAmount');
            const after = document.getElementById('payAfterBalance');
            const warning = document.getElementById('paymentWarning');

            const balance = data ? Number(data.balance) || 0 : 0;
            const paid = Number(amount && amount.value) || 0;

            if (!data) {
                if (name) name.textContent = 'Select an employee';
                if (designation) designation.textContent = 'CNIC and mobile will appear here';
                if (avatar) avatar.textContent = '—';
                if (grid) grid.classList.add('d-none');
            } else {
                if (name) name.textContent = data.name || 'Employee';
                if (designation) designation.textContent = data.designation || 'Worker';
                if (avatar) avatar.textContent = initials(data.name);
                if (grid) grid.classList.remove('d-none');
                if (cnic) cnic.textContent = data.cnic || '—';
                if (phone) phone.textContent = data.phone || '—';
            }

            if (current) current.textContent = money(balance);
            if (payment) payment.textContent = money(paid);

            const remaining = balance - paid;
            if (after) {
                after.textContent = money(remaining);
                after.classList.toggle('debit-text', remaining < 0);
            }

            if (warning) {
                warning.classList.toggle('d-none', !(data && paid > balance));
            }
        }

        if (select) select.addEventListener('change', paint);
        if (amount) amount.addEventListener('input', paint);

        const saveButton = form.querySelector('button[type="submit"]');

        form.addEventListener('submit', function (event) {
            if (!select || !select.value) {
                event.preventDefault();
                if (errors) {
                    errors.innerHTML = '<strong><i class="bi bi-exclamation-triangle"></i> Select an employee before saving.</strong>';
                    errors.style.display = 'block';
                    errors.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
                if (select && select.tomselect) select.tomselect.focus();
                return;
            }

            if (errors) errors.style.display = 'none';

            if (saveButton) {
                saveButton.disabled = true;
                saveButton.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Saving…';
            }
        });

        paint();
    })();
</script>
@endpush
