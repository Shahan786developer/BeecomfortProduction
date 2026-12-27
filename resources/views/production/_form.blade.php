@php
    $isEdit = (bool) $entry;
    $action = $isEdit ? route($process->slug . '.update', $entry) : route($process->slug . '.store');
    $selectedEmployee = old('employee_id', $entry?->employee_id);
    $entryDate = old('entry_date', $entry?->entry_date?->format('Y-m-d') ?? now()->toDateString());
    $badgeClass = match ($process->slug) {
        'complete' => 'badge-soft-purple',
        'packing' => 'badge-soft-success',
        default => 'badge-soft-blue',
    };
    $processIcon = match ($process->slug) {
        'complete' => 'bi-check2-circle',
        'packing' => 'bi-box-seam',
        default => 'bi-scissors',
    };
@endphp

<form method="POST" action="{{ $action }}" id="productionForm">
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif

    <div class="form-card mb-4">
        <div class="form-card-header">
            <div>
                <h5><i class="bi bi-person-badge me-1 text-primary"></i> Entry Details</h5>
                <p>Select the employee and date for this {{ strtolower($process->name) }} work.</p>
            </div>
            <span class="badge-soft {{ $badgeClass }}">
                <i class="bi {{ $processIcon }}"></i>
                {{ $process->name }}
            </span>
        </div>

        <div class="form-card-body">
            <div class="row g-4">
                <div class="col-lg-7">
                    <div class="row g-3">
                        <div class="col-md-5">
                            <label class="form-label" for="entry_date">Entry Date <span class="req">*</span></label>
                            <input type="date" id="entry_date" name="entry_date" value="{{ $entryDate }}"
                                   class="form-control @error('entry_date') is-invalid @enderror" required>
                            @error('entry_date') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="col-md-7">
                            <label class="form-label" for="employee_id">Employee <span class="req">*</span></label>
                            <select id="employee_id" name="employee_id" class="form-select tom-select @error('employee_id') is-invalid @enderror"
                                    data-employee-select data-placeholder="Search employee by name…">
                                <option value="">Select employee</option>
                                @foreach ($employees as $employee)
                                    <option value="{{ $employee->id }}" @selected((string) $selectedEmployee === (string) $employee->id)>
                                        {{ $employee->name }}{{ $employee->designation ? ' — '.$employee->designation : '' }}
                                    </option>
                                @endforeach
                            </select>
                            @error('employee_id') <div class="text-danger fs-7 mt-1">{{ $message }}</div> @enderror
                        </div>

                        <div class="col-12">
                            <label class="form-label" for="notes">Notes</label>
                            <textarea id="notes" name="notes" rows="2" class="form-control @error('notes') is-invalid @enderror"
                                      placeholder="Optional note for this entry">{{ old('notes', $entry?->notes) }}</textarea>
                            @error('notes') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>
                </div>

                <div class="col-lg-5">
                    <div class="employee-info-card">
                        <div class="employee-info-head">
                            <div class="avatar" id="empAvatar">—</div>
                            <div>
                                <strong id="empName">Select an employee</strong>
                                <small id="empDesignation">Details will appear here</small>
                            </div>
                        </div>

                        <div class="employee-placeholder" id="employeePlaceholder">
                            <i class="bi bi-person-lines-fill"></i>
                            <span>Choose an employee to see CNIC, mobile, age and balance.</span>
                        </div>

                        <div class="info-grid d-none" id="employeeInfoGrid">
                            <div class="info-item">
                                <small>CNIC</small>
                                <strong class="font-monospace" id="empCnic">—</strong>
                            </div>
                            <div class="info-item">
                                <small>Mobile</small>
                                <strong class="font-monospace" id="empPhone">—</strong>
                            </div>
                            <div class="info-item">
                                <small>Age</small>
                                <strong id="empAge">—</strong>
                            </div>
                            <div class="info-item">
                                <small>Designation</small>
                                <strong id="empDesignationText">—</strong>
                            </div>
                        </div>

                        <div class="d-flex justify-content-between align-items-center mt-3">
                            <span class="text-muted fs-8">Current balance</span>
                            <span class="balance-pill" id="empBalance">Rs 0.00</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="section-banner">
        <h5>
            <i class="bi bi-grid-3x3-gap"></i>
            Production Items
            <span class="badge-soft badge-soft-blue ms-1" style="background: rgba(255,255,255,.2); color: #fff;" id="rowCountBadge">
                {{ count($formItems) }} row{{ count($formItems) === 1 ? '' : 's' }}
            </span>
        </h5>
        <button type="button" class="btn btn-success btn-sm" id="addRowBtn">
            <i class="bi bi-plus-lg"></i> Add Row
        </button>
    </div>

    <div class="availability-panel mb-3">
        <div class="avail-head">
            <span><i class="bi bi-box"></i> Dozens entry for sizes 32–42</span>
            <span>1 dozen = 12 pcs</span>
        </div>
        Sizes <strong>32–42</strong> are entered in <strong>dozens</strong> — for example, enter <strong>2</strong> and it becomes <strong>24 pcs</strong>.
        Sizes <strong>44–50</strong> are entered directly in pieces.
    </div>

    @if ($isRuff ?? false)
        <div class="availability-panel mb-3">
            <div class="avail-head">
                <span><i class="bi bi-scissors"></i> Ruff entry rule</span>
                <span>Cutting available only</span>
            </div>
            @if ($isEdit ?? false)
                Each size can be at most the Cutting quantity still available for that article and color, including the quantity already saved on this entry.
            @else
                Each size can only be cut up to the Cutting quantity still available for that article and color.
            @endif
        </div>
    @endif

    @if ($isComplete)
        <div class="availability-panel mb-3">
            <div class="avail-head">
                <span><i class="bi bi-info-circle"></i> Complete entry rule</span>
                <span>{{ $isEdit ? 'Includes this entry' : 'Ruff remaining only' }}</span>
            </div>
            @if ($isEdit)
                Each size can be completed up to the Ruff quantity available, including the quantity already saved on this entry.
            @else
                Each size can only be completed up to the Ruff quantity still remaining for that article and color.
            @endif
        </div>
    @endif

    @if ($isPacking ?? false)
        <div class="availability-panel mb-3">
            <div class="avail-head">
                <span><i class="bi bi-box-seam"></i> Packing entry rule</span>
                <span>{{ $isEdit ? 'Includes this entry' : 'Complete − Damaged − Packed' }}</span>
            </div>
            @if ($isEdit)
                Each size can be packed up to the Complete quantity still available (Complete minus damaged and other packed pieces), including the quantity already saved on this entry.
            @else
                Each size can only be packed up to the Complete quantity that is not yet packed or marked damaged.
            @endif
        </div>
    @endif

    @if ($errors->has('items') || $errors->has('items.*'))
        <div class="client-errors" style="display: block;">
            <strong><i class="bi bi-exclamation-triangle"></i> Entry could not be saved:</strong>
            <ul>
                @foreach ($errors->get('items') as $message)
                    <li>{{ $message }}</li>
                @endforeach
                @foreach ($errors->get('items.*') as $messages)
                    @foreach ($messages as $message)
                        <li>{{ $message }}</li>
                    @endforeach
                @endforeach
            </ul>
        </div>
    @endif

    <div class="client-errors" id="clientErrors"></div>

    <div id="itemsContainer">
        @foreach ($formItems as $index => $item)
            @include('production._row', ['index' => $index, 'item' => $item])
        @endforeach
    </div>

    <template id="itemRowTemplate">
        @include('production._row', [
            'index' => '__INDEX__',
            'item' => [
                'item_id' => null,
                'article_id' => null,
                'color_id' => null,
                'rate_std' => 0,
                'rate_plus' => 0,
                'sizes' => [],
            ],
        ])
    </template>

    <div class="grand-total-card grand-total-{{ $process->slug }}">
        <div class="grand-total-grid">
            <div class="grand-total-metric">
                <small>Total Pieces</small>
                <div class="grand-total-value"><span id="totalQty">0</span><span>pcs</span></div>
                <div class="grand-total-sub">
                    Std <span id="totalStd">0</span> pcs · Plus <span id="totalPlus">0</span> pcs
                </div>
            </div>

            <div class="grand-total-metric">
                <small>Total Amount</small>
                <div class="grand-total-value" id="totalAmount">Rs 0.00</div>
                <div class="grand-total-sub">Calculated from rate master and saved with this entry</div>
            </div>

            <div class="grand-total-metric">
                <small>Rows</small>
                <div class="grand-total-value"><span id="totalRows">{{ count($formItems) }}</span><span>rows</span></div>
                <div class="grand-total-sub">One row per article and color</div>
            </div>
        </div>
    </div>

    @if ($isComplete)
        <div class="inventory-note compact">
            <i class="bi bi-box-seam"></i>
            <span>Saving this entry adds these finished pieces to Inventory. Editing or deleting the entry updates stock automatically.</span>
        </div>
    @endif

    @if ($isPacking ?? false)
        <div class="inventory-note compact">
            <i class="bi bi-clipboard-check"></i>
            <span>Saving this entry records packed pieces. The Cross-check report shows Complete, Damaged, Packed and Balance side by side.</span>
        </div>
    @endif

    <div class="form-card mt-4">
        <div class="form-card-footer" style="border-top: 0; background: #fff;">
            <a href="{{ route($process->slug . '.index') }}" class="btn btn-light">Cancel</a>
            <button type="submit" class="btn btn-primary" id="saveEntryBtn">
                <i class="bi bi-check-lg"></i> {{ $isEdit ? 'Update Entry' : 'Save Entry' }}
            </button>
        </div>
    </div>

    <script type="application/json" id="production-config">{!! json_encode([
        'rates' => $rates,
        'availability' => $availability,
        'employeeData' => $employeeData,
        'isComplete' => $isComplete,
        'isRuff' => (bool) ($isRuff ?? false),
        'isPacking' => (bool) ($isPacking ?? false),
        'isEdit' => $isEdit,
    ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!}</script>
</form>

@push('scripts')
<script src="{{ asset('js/production-form.js') }}?v={{ filemtime(public_path('js/production-form.js')) }}"></script>
@endpush
