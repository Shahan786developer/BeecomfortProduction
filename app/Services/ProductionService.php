<?php

namespace App\Services;

use App\Models\Article;
use App\Models\Color;
use App\Models\EmployeeLedger;
use App\Models\Process;
use App\Models\ProcessRate;
use App\Models\ProductionEntry;
use App\Models\ProductionEntryItem;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ProductionService
{
    public function __construct(
        private VoucherNumberService $voucherNumbers,
        private InventoryService $inventory,
    ) {
    }

    public function create(Process $process, array $data): ProductionEntry
    {
        return DB::transaction(function () use ($process, $data) {
            $items = $this->buildItems($process, $data['items']);

            if ($process->slug === 'complete') {
                $this->assertAvailability($items);
            }

            $totals = $this->totals($items);

            $entry = ProductionEntry::create([
                'voucher_no' => $this->voucherNumbers->next($process->slug, $process->prefix),
                'process_id' => $process->id,
                'employee_id' => $data['employee_id'],
                'entry_date' => $data['entry_date'],
                'notes' => $data['notes'] ?? null,
                'total_std_qty' => $totals['std'],
                'total_plus_qty' => $totals['plus'],
                'total_qty' => $totals['qty'],
                'total_amount' => $totals['amount'],
            ]);

            $entry->items()->createMany($items);
            $this->syncLedger($entry->load('process'));

            return $entry;
        });
    }

    public function update(ProductionEntry $entry, array $data): ProductionEntry
    {
        return DB::transaction(function () use ($entry, $data) {
            $entry->loadMissing('process', 'items');
            $existingItems = $entry->items->keyBy('id');
            $items = $this->buildItems($entry->process, $data['items'], $existingItems);

            if ($entry->process->slug === 'complete') {
                $this->assertAvailability($items, $entry->id);
            }

            if ($entry->process->slug === 'ruff') {
                $this->assertRuffNotBelowCompleted($entry, $items);
            }

            $totals = $this->totals($items);

            $entry->update([
                'employee_id' => $data['employee_id'],
                'entry_date' => $data['entry_date'],
                'notes' => $data['notes'] ?? null,
                'total_std_qty' => $totals['std'],
                'total_plus_qty' => $totals['plus'],
                'total_qty' => $totals['qty'],
                'total_amount' => $totals['amount'],
            ]);

            $entry->items()->delete();
            $entry->items()->createMany($items);
            $this->syncLedger($entry->load('process'));

            return $entry;
        });
    }

    public function delete(ProductionEntry $entry): void
    {
        DB::transaction(function () use ($entry) {
            $entry->loadMissing('process', 'items');

            if ($entry->process->slug === 'ruff') {
                $this->assertRuffDeleteAllowed($entry);
            }

            EmployeeLedger::query()
                ->where('reference_type', ProductionEntry::class)
                ->where('reference_id', $entry->id)
                ->delete();

            $entry->items()->delete();
            $entry->delete();
        });
    }

    private function buildItems(Process $process, array $inputItems, ?Collection $existingItems = null): array
    {
        $existingItems ??= collect();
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
                throw ValidationException::withMessages([
                    'items' => "Row {$rowNumber}: select a valid article.",
                ]);
            }

            if (! $color) {
                throw ValidationException::withMessages([
                    'items' => "Row {$rowNumber}: select a valid color.",
                ]);
            }

            $existingItem = null;
            if (! empty($item['item_id'])) {
                $existingItem = $existingItems->get((int) $item['item_id']);
            }

            if ($existingItem && (int) $existingItem->article_id === $articleId) {
                $rateStd = (float) $existingItem->rate_std;
                $ratePlus = (float) $existingItem->rate_plus;
            } else {
                $rate = ProcessRate::query()
                    ->where('article_id', $articleId)
                    ->where('process_id', $process->id)
                    ->first();

                if (! $rate) {
                    throw ValidationException::withMessages([
                        'items' => "Rate is not defined for {$article->name} in the {$process->name} process. Add it in Rate Master first.",
                    ]);
                }

                $rateStd = (float) $rate->rate_std;
                $ratePlus = (float) $rate->rate_plus;
            }

            $sizes = [];
            $stdQty = 0;
            $plusQty = 0;

            foreach (ProductionEntryItem::SIZES as $size) {
                $qty = max(0, (int) ($item['size_'.$size] ?? 0));
                $sizes['size_'.$size] = $qty;

                if (in_array($size, ProductionEntryItem::STD_SIZES, true)) {
                    $stdQty += $qty;
                } else {
                    $plusQty += $qty;
                }
            }

            $qty = $stdQty + $plusQty;

            if ($qty <= 0) {
                throw ValidationException::withMessages([
                    'items' => "Row {$rowNumber}: enter quantity in at least one size.",
                ]);
            }

            $amount = round(($stdQty * $rateStd) + ($plusQty * $ratePlus), 2);

            $built[] = array_merge($sizes, [
                'article_id' => $articleId,
                'color_id' => $colorId,
                'rate_std' => $rateStd,
                'rate_plus' => $ratePlus,
                'std_qty' => $stdQty,
                'plus_qty' => $plusQty,
                'total_qty' => $qty,
                'amount' => $amount,
            ]);
        }

        if ($built === []) {
            throw ValidationException::withMessages([
                'items' => 'Add at least one production item.',
            ]);
        }

        return $built;
    }

    private function totals(array $items): array
    {
        return [
            'std' => array_sum(array_column($items, 'std_qty')),
            'plus' => array_sum(array_column($items, 'plus_qty')),
            'qty' => array_sum(array_column($items, 'total_qty')),
            'amount' => round(array_sum(array_column($items, 'amount')), 2),
        ];
    }

    private function assertAvailability(array $items, ?int $excludeEntryId = null): void
    {
        $matrix = $this->inventory->matrix($excludeEntryId);

        foreach ($items as $item) {
            $row = $matrix[$item['article_id'].'-'.$item['color_id']] ?? null;
            $article = Article::find($item['article_id']);
            $color = Color::find($item['color_id']);

            foreach (ProductionEntryItem::SIZES as $size) {
                $requested = (int) $item['size_'.$size];

                if ($requested <= 0) {
                    continue;
                }

                $available = $row ? (int) $row['remaining'][$size] : 0;

                if ($requested > $available) {
                    throw ValidationException::withMessages([
                        'items' => "Only {$available} pcs of {$article->name} ({$color->name}, size {$size}) are available to complete. You entered {$requested}.",
                    ]);
                }
            }
        }
    }

    private function assertRuffNotBelowCompleted(ProductionEntry $entry, array $newItems): void
    {
        $newMap = [];
        foreach ($newItems as $item) {
            $newMap[$item['article_id'].'-'.$item['color_id']] = $item;
        }

        $relevantKeys = $entry->items
            ->map(fn (ProductionEntryItem $item) => $item->article_id.'-'.$item->color_id)
            ->merge(array_keys($newMap))
            ->unique();

        $matrix = $this->inventory->matrix($entry->id);

        foreach ($relevantKeys as $key) {
            $row = $matrix[$key] ?? null;

            if (! $row) {
                continue;
            }

            foreach (ProductionEntryItem::SIZES as $size) {
                $remainingWithoutThisEntry = (int) $row['remaining'][$size];
                $required = max(0, -$remainingWithoutThisEntry);
                $newQty = isset($newMap[$key]) ? (int) $newMap[$key]['size_'.$size] : 0;

                if ($newQty < $required) {
                    throw ValidationException::withMessages([
                        'items' => "You must keep at least {$required} pcs of {$row['article']} ({$row['color']}, size {$size}) in this Ruff entry because that quantity is already completed.",
                    ]);
                }
            }
        }
    }

    private function assertRuffDeleteAllowed(ProductionEntry $entry): void
    {
        $matrix = $this->inventory->matrix($entry->id);

        foreach ($entry->items as $item) {
            $row = $matrix[$item->article_id.'-'.$item->color_id] ?? null;

            if (! $row) {
                continue;
            }

            foreach (ProductionEntryItem::SIZES as $size) {
                if ((int) $row['remaining'][$size] < 0) {
                    throw ValidationException::withMessages([
                        'delete' => "Cannot delete this Ruff entry because {$row['article']} ({$row['color']}, size {$size}) already has completed pieces. Remove the Complete entry first.",
                    ]);
                }
            }
        }
    }

    private function syncLedger(ProductionEntry $entry): void
    {
        EmployeeLedger::updateOrCreate(
            [
                'reference_type' => ProductionEntry::class,
                'reference_id' => $entry->id,
            ],
            [
                'employee_id' => $entry->employee_id,
                'entry_date' => $entry->entry_date,
                'type' => 'credit',
                'amount' => $entry->total_amount,
                'description' => "{$entry->process->name} production - {$entry->voucher_no} ({$entry->total_qty} pcs)",
            ]
        );
    }
}
