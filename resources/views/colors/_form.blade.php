@php
    $color = $color ?? null;
    $bg = old('hex_code', $color?->hex_code ?? '#0060df');
    $fg = old('text_color', $color?->text_color ?? '#ffffff');
@endphp

<form method="POST" action="{{ $color ? route('colors.update', $color) : route('colors.store') }}">
    @csrf
    @if ($color)
        @method('PUT')
    @endif

    <div class="form-card">
        <div class="form-card-header">
            <div>
                <h5>{{ $color ? 'Edit Color' : 'Add Color' }}</h5>
                <p>Pick the shade used on the factory floor.</p>
            </div>
            <span class="badge-soft badge-soft-blue"><i class="bi bi-palette"></i> Color</span>
        </div>

        <div class="form-card-body">
            <div class="row g-4">
                <div class="col-lg-7">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label" for="name">Color Name <span class="req">*</span></label>
                            <input type="text" id="name" name="name" value="{{ old('name', $color?->name) }}"
                                   class="form-control @error('name') is-invalid @enderror" placeholder="e.g. Navy" required>
                            @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="col-md-6">
                            <label class="form-label" for="hex_code">Background Color <span class="req">*</span></label>
                            <div class="input-group">
                                <input type="color" id="hex_code" name="hex_code" value="{{ $bg }}"
                                       class="form-control form-control-color @error('hex_code') is-invalid @enderror"
                                       title="Choose background color" required>
                                <input type="text" id="hex_code_text" value="{{ $bg }}" class="form-control font-monospace" maxlength="7"
                                       aria-label="Background hex value">
                            </div>
                            @error('hex_code') <div class="text-danger fs-7 mt-1">{{ $message }}</div> @enderror
                        </div>

                        <div class="col-md-6">
                            <label class="form-label" for="text_color">Text Color <span class="req">*</span></label>
                            <div class="input-group">
                                <input type="color" id="text_color" name="text_color" value="{{ $fg }}"
                                       class="form-control form-control-color @error('text_color') is-invalid @enderror"
                                       title="Choose text color" required>
                                <input type="text" id="text_color_text" value="{{ $fg }}" class="form-control font-monospace" maxlength="7"
                                       aria-label="Text hex value">
                            </div>
                            @error('text_color') <div class="text-danger fs-7 mt-1">{{ $message }}</div> @enderror
                        </div>

                        <div class="col-12">
                            <div class="form-check form-switch">
                                <input type="hidden" name="is_active" value="0">
                                <input class="form-check-input" type="checkbox" role="switch" id="is_active" name="is_active" value="1"
                                       @checked(old('is_active', $color?->is_active ?? true))>
                                <label class="form-check-label" for="is_active">Active color</label>
                                <div class="form-hint">Inactive colors stay in history but do not appear in new production entries.</div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-5">
                    <div class="color-preview h-100 d-flex flex-column justify-content-center">
                        <div class="color-preview-swatch" id="colorPreview" style="background: {{ $bg }}; color: {{ $fg }};">
                            {{ old('name', $color?->name) ?: 'Color Preview' }}
                        </div>
                        <div class="text-muted fs-7">This is how the color chip will appear in production rows.</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="form-card-footer">
            <a href="{{ route('colors.index') }}" class="btn btn-light">Cancel</a>
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-check-lg"></i> {{ $color ? 'Update Color' : 'Save Color' }}
            </button>
        </div>
    </div>
</form>

@push('scripts')
<script>
    (function () {
        const bg = document.getElementById('hex_code');
        const bgText = document.getElementById('hex_code_text');
        const fg = document.getElementById('text_color');
        const fgText = document.getElementById('text_color_text');
        const name = document.getElementById('name');
        const preview = document.getElementById('colorPreview');

        function paint() {
            preview.style.background = bg.value;
            preview.style.color = fg.value;
            preview.textContent = name.value.trim() || 'Color Preview';
        }

        bg.addEventListener('input', function () { bgText.value = bg.value; paint(); });
        fg.addEventListener('input', function () { fgText.value = fg.value; paint(); });
        name.addEventListener('input', paint);

        bgText.addEventListener('input', function () {
            if (/^#[0-9a-fA-F]{6}$/.test(bgText.value)) {
                bg.value = bgText.value;
                paint();
            }
        });

        fgText.addEventListener('input', function () {
            if (/^#[0-9a-fA-F]{6}$/.test(fgText.value)) {
                fg.value = fgText.value;
                paint();
            }
        });
    })();
</script>
@endpush
