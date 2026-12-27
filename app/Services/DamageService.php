<?php

namespace App\Services;

use App\Models\Article;
use App\Models\Color;
use App\Models\DamageEntry;
use App\Models\ProductionEntryItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DamageService
{
    public function __construct(
        private VoucherNumberService $voucherNumbers,
        private InventoryService $inventory,
    ) {
    }

    public function create(array $data): DamageEntry
    {
        return DB::transaction(function () use ($data) {
            $items = $this->buildItems($data['items']);
            $this->assertDamageAvailable($items);

            $entry = DamageEntry::create([
                'voucher_no' => $this->voucherNumbers->next('damage', 'DMG'),
                'employee_id' => $data['employee_id'],
                'entry_date' => $data['entry_date'],
                'notes' => $data['notes'] ?? null,
                'total_qty' => array_sum(array_column($items, 'total_qty')),
            ]);

            $entry->items()->createMany($items);

            return $entry;
        });
    }

    public function update(DamageEntry $entry, array $data): DamageEntry
    {
        return DB::transaction(function () use ($entry, $data) {
            $items = $this->buildItems($data['items']);
            $this->assertDamageAvailable($items, $entry->id);

            $entry->update([
                'employee_id' => $data['employee_id'],
                'entry_date' => $data['entry_date'],
                'notes' => $data['notes'] ?? null,
                'total_qty' => array_sum(array_column($items, 'total_qty')),
            ]);

            $entry->items()->delete();
            $entry->items()->createMany($items);

            return $entry;
        });
    }

    public function delete(DamageEntry $entry): void
    {
        DB::transaction(function () use ($entry) {
            $entry->items()->delete();
            $entry->delete();
        });
    }

    private function buildItems(array $inputItems): array
    {
        $built = [];
        $seen = [];
        $rowNumber = 0;

        foreach ($inputItems as $item) {
            $rowNumber++;
            $articleId = (int) ($item['article_id'] ?? 0);
            $colorId = (int) ($item['color_id'] ?? 0);
            $key = $articleId.'-'.$colorId;

            if (isset($seen[$key])) {
                throw ValidationException::withMessages([
                    'items' => "Row {$rowNumber}: the same article and color has been added more than once.",
                ]);
            }
            $seen[$key] = true;

            $article = Article::find($articleId);
            $color = Color::find($colorId);

            if (! $article) {
                throw ValidationException::withMessages(['items' => "Row {$rowNumber}: select a valid article."]);
            }

            if (! $color) {
                throw ValidationException::withMessages(['items' => "Row {$rowNumber}: select a valid color."]);
            }

            $sizes = [];
            $total = 0;

            foreach (ProductionEntryItem::SIZES as $size) {
                // Consistent with production forms: 32-42 are entered in
                // dozens, 44-50 directly in pieces.
                $qty = ProductionEntryItem::piecesFromInput($size, $item['size_'.$size] ?? 0);
                $sizes['size_'.$size] = $qty;
                $total += $qty;
            }

            if ($total <= 0) {
                throw ValidationException::withMessages([
                    'items' => "Row {$rowNumber}: enter quantity in at least one size.",
                ]);
            }

            $built[] = array_merge($sizes, [
                'article_id' => $articleId,
                'color_id' => $colorId,
                'total_qty' => $total,
            ]);
        }

        if ($built === []) {
            throw ValidationException::withMessages(['items' => 'Add at least one damage item.']);
        }

        return $built;
    }

    private function assertDamageAvailable(array $items, ?int $excludeDamageEntryId = null): void
    {
        $matrix = $this->inventory->matrix(null, $excludeDamageEntryId);

        foreach ($items as $item) {
            $row = $matrix[$item['article_id'].'-'.$item['color_id']] ?? null;
            $article = Article::find($item['article_id']);
            $color = Color::find($item['color_id']);

            foreach (ProductionEntryItem::SIZES as $size) {
                $requested = (int) $item['size_'.$size];

                if ($requested <= 0) {
                    continue;
                }

                // Complete − Packed − already Damaged.
                $available = $row ? max(0, (int) $row['packing_available'][$size]) : 0;

                if ($requested > $available) {
                    throw ValidationException::withMessages([
                        'items' => "Only {$available} pcs of {$article->name} ({$color->name}, size {$size}) are available to mark damaged (Complete minus packed and already damaged). You entered {$requested}.",
                    ]);
                }
            }
        }
    }
}
