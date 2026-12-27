@php
    $isEdit = (bool) $entry;
    $action = $isEdit ? route('damage.update', $entry) : route('damage.store');
    $selectedEmployee = old('employee_id', $entry?->employee_id);
    $entryDate = old('entry_date', $entry?->entry_date?->format('Y-m-d') ?? now()->toDateString());
@endphp

<form method="POST" action="{{ $action }}" id="damageForm">
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif

    <div class="form-card mb-4">
        <div class="form-card-header">
            <div>
                <h5><i class="bi bi-person-badge me-1 text-primary"></i> Damage Entry Details</h5>
                <p>Select the employee and date for these damaged finished pieces.</p>
            </div>
            <span class="badge-soft badge-soft-danger">
                <i class="bi bi-exclamation-diamond"></i> Damage Products
            </span>
        </div>

        <div class="form-card-body">
            <div class="row g-4">
                <div class="col-md-5">
                    <label class="form-label" for="entry_date">Entry Date <span class="req">*</span></label>
                    <input type="date" id="entry_date" name="entry_date" value="{{ $entryDate }}"
                           class="form-control @error('entry_date') is-invalid @enderror" required>
                    @error('entry_date') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div class="col-md-7">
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

                <div class="col-12">
                    <label class="form-label" for="notes">Notes</label>
                    <textarea id="notes" name="notes" rows="2" class="form-control @error('notes') is-invalid @enderror"
                              placeholder="Optional note, e.g. damaged during finishing">{{ old('notes', $entry?->notes) }}</textarea>
                    @error('notes') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
            </div>
        </div>
    </div>

    <div class="section-banner">
        <h5>
            <i class="bi bi-exclamation-diamond"></i> Damaged Items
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
        Sizes <strong>32–42</strong> are entered in <strong>dozens</strong> (enter 2 → 24 pcs). Sizes <strong>44–50</strong> are entered in pieces.
    </div>

    <div class="availability-panel mb-3">
        <div class="avail-head">
            <span><i class="bi bi-exclamation-diamond"></i> Damage entry rule</span>
            <span>Complete − Packed − Damaged</span>
        </div>
        Each size can only be marked damaged up to the completed quantity that is not already packed or damaged.
    </div>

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
            @include('damage._row', ['index' => $index, 'item' => $item])
        @endforeach
    </div>

    <template id="itemRowTemplate">
        @include('damage._row', [
            'index' => '__INDEX__',
            'item' => [
                'item_id' => null,
                'article_id' => null,
                'color_id' => null,
                'sizes' => [],
            ],
        ])
    </template>

    <div class="grand-total-card">
        <div class="grand-total-grid">
            <div class="grand-total-metric">
                <small>Total Damaged Pieces</small>
                <div class="grand-total-value"><span id="totalQty">0</span><span>pcs</span></div>
                <div class="grand-total-sub">
                    Std <span id="totalStd">0</span> pcs · Plus <span id="totalPlus">0</span> pcs
                </div>
            </div>

            <div class="grand-total-metric">
                <small>Rows</small>
                <div class="grand-total-value"><span id="totalRows">{{ count($formItems) }}</span><span>rows</span></div>
                <div class="grand-total-sub">One row per article and color</div>
            </div>

            <div class="grand-total-metric">
                <small>Effect on Stock</small>
                <div class="grand-total-value" style="font-size: 1rem;"><span>Reduces Packing balance</span></div>
                <div class="grand-total-sub">Shown on the Cross-check report</div>
            </div>
        </div>
    </div>

    <div class="form-card mt-4">
        <div class="form-card-footer" style="border-top: 0; background: #fff;">
            <a href="{{ route('damage.index') }}" class="btn btn-light">Cancel</a>
            <button type="submit" class="btn btn-primary" id="saveEntryBtn">
                <i class="bi bi-check-lg"></i> {{ $isEdit ? 'Update Damage Entry' : 'Save Damage Entry' }}
            </button>
        </div>
    </div>

    <script type="application/json" id="damage-config">{!! json_encode([
        'availability' => $availability,
    ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!}</script>
</form>

@push('scripts')
<script src="{{ asset('js/damage-form.js') }}?v={{ filemtime(public_path('js/damage-form.js')) }}"></script>
@endpush
