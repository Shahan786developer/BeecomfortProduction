@php
    $itemId = $item['item_id'] ?? null;
    $sizes = $item['sizes'] ?? [];
    $rowNumber = is_numeric($index) ? ((int) $index + 1) : '__ROW__';
    $isPackingRow = $isPacking ?? false;
    $showAvailability = ($isComplete ?? false) || ($isRuff ?? false) || $isPackingRow;
@endphp

<div class="prod-row"
     data-row
     data-item-id="{{ $itemId }}"
     data-original-article="{{ $item['original_article_id'] ?? $item['article_id'] }}"
     data-rate-std="{{ $item['rate_std'] }}"
     data-rate-plus="{{ $item['rate_plus'] }}">
    <input type="hidden" name="items[{{ $index }}][item_id]" value="{{ $itemId }}" data-item-id-input>

    <div class="prod-row-head">
        <div class="d-flex align-items-center gap-2">
            <span class="row-index"><i class="bi bi-box-seam"></i> Row <span data-row-number>{{ $rowNumber }}</span></span>
            <span class="row-label text-muted" data-row-caption>Select article and color</span>
        </div>
        <button type="button" class="btn btn-sm btn-outline-danger" data-remove-row title="Remove this row">
            <i class="bi bi-trash3"></i> Remove
        </button>
    </div>

    <div class="row g-3">
        <div class="col-lg-5">
            <label class="form-label">Article</label>
            <select name="items[{{ $index }}][article_id]" class="form-select tom-select" data-article data-placeholder="Select article">
                <option value="">Select article</option>
                @foreach ($articles as $article)
                    <option value="{{ $article->id }}" @selected((string) ($item['article_id'] ?? '') === (string) $article->id)>
                        {{ $article->display_name }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="col-lg-4">
            <label class="form-label">Color</label>
            <select name="items[{{ $index }}][color_id]" class="form-select tom-select" data-color data-placeholder="Select color">
                <option value="">Select color</option>
                @foreach ($colors as $color)
                    <option value="{{ $color->id }}" @selected((string) ($item['color_id'] ?? '') === (string) $color->id)>
                        {{ $color->name }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="col-lg-3">
            <label class="form-label">Rate per Piece</label>
            <div class="rate-display" data-rate-display>
                <div class="rate-chip"><span>32–42</span><strong>—</strong></div>
                <div class="rate-chip plus"><span>44–50</span><strong>—</strong></div>
            </div>
        </div>
    </div>

    <div class="size-grid">
        @foreach (\App\Models\ProductionEntryItem::SIZES as $size)
            @php
                $isStdSize = in_array($size, \App\Models\ProductionEntryItem::STD_SIZES, true);
                $rawValue = $sizes[$size] ?? 0;
                $displayValue = $rawValue > 0
                    ? ($isStdSize ? format_dozen($rawValue) : (string) (int) round((float) $rawValue))
                    : '';
            @endphp
            <div class="size-cell {{ $isStdSize ? 'size-std' : 'size-plus' }}">
                <label for="size-{{ $index }}-{{ $size }}">
                    {{ $size }}
                    @if ($isStdSize)
                        <span class="dz-tag" title="Enter in dozens (1 dozen = 12 pieces)">dz</span>
                    @endif
                </label>
                <input type="number"
                       id="size-{{ $index }}-{{ $size }}"
                       name="items[{{ $index }}][size_{{ $size }}]"
                       value="{{ $displayValue }}"
                       class="size-input"
                       data-size="{{ $size }}"
                       min="0" max="100000" step="{{ $isStdSize ? 'any' : '1' }}" inputmode="{{ $isStdSize ? 'decimal' : 'numeric' }}"
                       placeholder="0">
            </div>
        @endforeach
    </div>

    <div class="row-summary">
        <div>
            Std <strong data-std-dozens>0</strong> dz = <strong data-std-qty>0</strong> pcs
            <span class="mx-1">·</span>
            Plus <strong data-plus-qty>0</strong> pcs
            <span class="mx-1">·</span>
            Total <strong data-total-qty>0</strong> pcs
        </div>
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <span class="rate-warning d-none" data-availability-warning></span>
            <span class="row-amount" data-row-amount>Rs 0.00</span>
        </div>
    </div>

    @if ($showAvailability)
        <div class="mt-2" data-availability></div>
    @endif
</div>
