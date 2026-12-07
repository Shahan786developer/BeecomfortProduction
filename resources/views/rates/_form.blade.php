@php $rate = $rate ?? null; @endphp

<form method="POST" action="{{ $rate ? route('rates.update', $rate) : route('rates.store') }}">
    @csrf
    @if ($rate)
        @method('PUT')
    @endif

    <div class="form-card">
        <div class="form-card-header">
            <div>
                <h5>{{ $rate ? 'Edit Rate' : 'Add Rate' }}</h5>
                <p>One rate per article and process. Use Rate Master to update prices later.</p>
            </div>
            <span class="badge-soft badge-soft-blue"><i class="bi bi-cash-coin"></i> Rate</span>
        </div>

        <div class="form-card-body">
            <div class="row g-4">
                <div class="col-lg-7">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label" for="article_id">Article <span class="req">*</span></label>
                            <select id="article_id" name="article_id" class="form-select tom-select @error('article_id') is-invalid @enderror" required>
                                <option value="">Select article</option>
                                @foreach ($articles as $article)
                                    <option value="{{ $article->id }}" @selected((string) old('article_id', $rate?->article_id) === (string) $article->id)>
                                        {{ $article->display_name }}
                                    </option>
                                @endforeach
                            </select>
                            @error('article_id') <div class="text-danger fs-7 mt-1">{{ $message }}</div> @enderror
                        </div>

                        <div class="col-12">
                            <label class="form-label" for="process_id">Process <span class="req">*</span></label>
                            <select id="process_id" name="process_id" class="form-select @error('process_id') is-invalid @enderror" required>
                                <option value="">Select process</option>
                                @foreach ($processes as $process)
                                    <option value="{{ $process->id }}" @selected((string) old('process_id', $rate?->process_id) === (string) $process->id)>
                                        {{ $process->name }}
                                    </option>
                                @endforeach
                            </select>
                            @error('process_id') <div class="text-danger fs-7 mt-1">{{ $message }}</div> @enderror
                        </div>

                        <div class="col-md-6">
                            <label class="form-label" for="rate_std">Standard Rate (32–42) <span class="req">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text">Rs</span>
                                <input type="number" id="rate_std" name="rate_std" value="{{ old('rate_std', $rate?->rate_std) }}"
                                       class="form-control font-monospace @error('rate_std') is-invalid @enderror"
                                       min="0.01" max="999999" step="0.01" placeholder="0.00" required>
                            </div>
                            @error('rate_std') <div class="text-danger fs-7 mt-1">{{ $message }}</div> @enderror
                        </div>

                        <div class="col-md-6">
                            <label class="form-label" for="rate_plus">Plus-Size Rate (44–50) <span class="req">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text">Rs</span>
                                <input type="number" id="rate_plus" name="rate_plus" value="{{ old('rate_plus', $rate?->rate_plus) }}"
                                       class="form-control font-monospace @error('rate_plus') is-invalid @enderror"
                                       min="0.01" max="999999" step="0.01" placeholder="0.00" required>
                            </div>
                            @error('rate_plus') <div class="text-danger fs-7 mt-1">{{ $message }}</div> @enderror
                        </div>
                    </div>
                </div>

                <div class="col-lg-5">
                    <div class="rate-preview h-100">
                        <h6><i class="bi bi-calculator me-1"></i> Rate Preview</h6>
                        <div class="rate-preview-row">
                            <span>Sizes 32, 34, 36, 38, 40, 42</span>
                            <strong id="previewStd">Rs 0.00</strong>
                        </div>
                        <div class="rate-preview-row">
                            <span>Sizes 44, 46, 48, 50</span>
                            <strong id="previewPlus">Rs 0.00</strong>
                        </div>
                        <div class="rate-preview-row">
                            <span>Example: 10 std + 2 plus</span>
                            <strong id="previewExample">Rs 0.00</strong>
                        </div>
                        <div class="form-hint mt-2">
                            These rates are copied into each production item when it is saved, so old entries stay unchanged.
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="form-card-footer">
            <a href="{{ route('rates.index') }}" class="btn btn-light">Cancel</a>
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-check-lg"></i> {{ $rate ? 'Update Rate' : 'Save Rate' }}
            </button>
        </div>
    </div>
</form>

@push('scripts')
<script>
    (function () {
        const std = document.getElementById('rate_std');
        const plus = document.getElementById('rate_plus');
        const outStd = document.getElementById('previewStd');
        const outPlus = document.getElementById('previewPlus');
        const outExample = document.getElementById('previewExample');

        function money(value) {
            return 'Rs ' + (Number(value) || 0).toLocaleString('en-US', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2,
            });
        }

        function paint() {
            const s = Number(std.value) || 0;
            const p = Number(plus.value) || 0;
            outStd.textContent = money(s);
            outPlus.textContent = money(p);
            outExample.textContent = money((s * 10) + (p * 2));
        }

        std.addEventListener('input', paint);
        plus.addEventListener('input', paint);
        paint();
    })();
</script>
@endpush
