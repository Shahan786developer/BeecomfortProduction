@php $article = $article ?? null; @endphp

<form method="POST" action="{{ $article ? route('articles.update', $article) : route('articles.store') }}">
    @csrf
    @if ($article)
        @method('PUT')
    @endif

    <div class="form-card">
        <div class="form-card-header">
            <div>
                <h5>{{ $article ? 'Edit Article' : 'Add Article' }}</h5>
                <p>Article details. Rates are managed separately in Rate Master.</p>
            </div>
            <span class="badge-soft badge-soft-blue"><i class="bi bi-box-seam"></i> Article</span>
        </div>

        <div class="form-card-body">
            <div class="row g-3">
                <div class="col-md-8">
                    <label class="form-label" for="name">Article Name <span class="req">*</span></label>
                    <input type="text" id="name" name="name" value="{{ old('name', $article?->name) }}"
                           class="form-control @error('name') is-invalid @enderror" placeholder="e.g. Mens Vest" required>
                    @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div class="col-md-4">
                    <label class="form-label" for="code">Code</label>
                    <input type="text" id="code" name="code" value="{{ old('code', $article?->code) }}"
                           class="form-control font-monospace @error('code') is-invalid @enderror" placeholder="e.g. MV-001">
                    @error('code') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div class="col-12">
                    <label class="form-label" for="description">Description</label>
                    <textarea id="description" name="description" rows="3"
                              class="form-control @error('description') is-invalid @enderror"
                              placeholder="Optional notes about this article">{{ old('description', $article?->description) }}</textarea>
                    @error('description') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div class="col-12">
                    <div class="form-check form-switch">
                        <input type="hidden" name="is_active" value="0">
                        <input class="form-check-input" type="checkbox" role="switch" id="is_active" name="is_active" value="1"
                               @checked(old('is_active', $article?->is_active ?? true))>
                        <label class="form-check-label" for="is_active">Active article</label>
                        <div class="form-hint">Inactive articles stay in history but do not appear in new production entries.</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="form-card-footer">
            <a href="{{ route('articles.index') }}" class="btn btn-light">Cancel</a>
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-check-lg"></i> {{ $article ? 'Update Article' : 'Save Article' }}
            </button>
        </div>
    </div>
</form>
