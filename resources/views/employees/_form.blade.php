@php $employee = $employee ?? null; @endphp

<form method="POST" action="{{ $employee ? route('employees.update', $employee) : route('employees.store') }}">
    @csrf
    @if ($employee)
        @method('PUT')
    @endif

    <div class="form-card">
        <div class="form-card-header">
            <div>
                <h5>{{ $employee ? 'Edit Employee' : 'Add Employee' }}</h5>
                <p>Basic worker details used on production entries and vouchers.</p>
            </div>
            <span class="badge-soft badge-soft-blue"><i class="bi bi-person-vcard"></i> Employee</span>
        </div>

        <div class="form-card-body">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label" for="name">Full Name <span class="req">*</span></label>
                    <input type="text" id="name" name="name" value="{{ old('name', $employee?->name) }}"
                           class="form-control @error('name') is-invalid @enderror" placeholder="e.g. Muhammad Aslam" required>
                    @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div class="col-md-6">
                    <label class="form-label" for="cnic">CNIC <span class="req">*</span></label>
                    <input type="text" id="cnic" name="cnic" value="{{ old('cnic', $employee?->cnic) }}"
                           class="form-control font-monospace @error('cnic') is-invalid @enderror" placeholder="42101-1234567-1" required>
                    @error('cnic') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div class="col-md-4">
                    <label class="form-label" for="phone">Mobile Number</label>
                    <input type="text" id="phone" name="phone" value="{{ old('phone', $employee?->phone) }}"
                           class="form-control font-monospace @error('phone') is-invalid @enderror" placeholder="0300-1234567">
                    @error('phone') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div class="col-md-4">
                    <label class="form-label" for="age">Age</label>
                    <input type="number" id="age" name="age" value="{{ old('age', $employee?->age) }}"
                           class="form-control @error('age') is-invalid @enderror" min="15" max="80" placeholder="e.g. 30">
                    @error('age') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div class="col-md-4">
                    <label class="form-label" for="designation">Designation</label>
                    <input type="text" id="designation" name="designation" value="{{ old('designation', $employee?->designation) }}"
                           class="form-control @error('designation') is-invalid @enderror" placeholder="e.g. Ruff Operator">
                    @error('designation') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div class="col-12">
                    <div class="form-check form-switch">
                        <input type="hidden" name="is_active" value="0">
                        <input class="form-check-input" type="checkbox" role="switch" id="is_active" name="is_active" value="1"
                               @checked(old('is_active', $employee?->is_active ?? true))>
                        <label class="form-check-label" for="is_active">Active employee</label>
                        <div class="form-hint">Inactive employees stay in history but do not appear in new entry dropdowns.</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="form-card-footer">
            <a href="{{ route('employees.index') }}" class="btn btn-light">Cancel</a>
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-check-lg"></i> {{ $employee ? 'Update Employee' : 'Save Employee' }}
            </button>
        </div>
    </div>
</form>
