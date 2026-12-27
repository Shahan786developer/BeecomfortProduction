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

            if ($process->slug === 'ruff') {
                $this->assertRuffWithinCutting($items);
            }

            if ($process->slug === 'complete') {
                $this->assertAvailability($items);
            }

            if ($process->slug === 'packing') {
                $this->assertPackingAvailable($items);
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

            if ($entry->process->slug === 'ruff') {
                $this->assertRuffWithinCutting($items, $entry->id);
                $this->assertRuffNotBelowCompleted($entry, $items);
            }

            if ($entry->process->slug === 'complete') {
                $this->assertAvailability($items, $entry->id);
                $this->assertCompleteCoversPackingAndDamage($entry, $items);
            }

            if ($entry->process->slug === 'cutting') {
                $this->assertCuttingCoversRuff($items, $entry->id);
            }

            if ($entry->process->slug === 'packing') {
                $this->assertPackingAvailable($items, $entry->id);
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

            if ($entry->process->slug === 'cutting') {
                $this->assertCuttingCoversRuff([], $entry->id);
            }

            if ($entry->process->slug === 'complete') {
                $this->assertCompleteDeleteAllowed($entry);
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
                // Sizes 32-42 are entered in dozens (x12 pieces); sizes
                // 44-50 are entered directly in pieces.
                $qty = ProductionEntryItem::piecesFromInput($size, $item['size_'.$size] ?? 0);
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

    private function assertRuffWithinCutting(array $items, ?int $excludeEntryId = null): void
    {
        $matrix = $this->inventory->matrix($excludeEntryId);

        // Legacy data may contain Ruff entries without Cutting history.
        // The Cutting limit is enforced once Cutting entries exist.
        $hasCutting = collect($matrix)->contains(fn ($row) => ((int) ($row['cutting_total'] ?? 0)) > 0);

        if (! $hasCutting) {
            return;
        }

        // Aggregate the requested quantities per article/color and size so
        // the whole entry is checked against the Cutting remaining stock.
        $requested = [];

        foreach ($items as $item) {
            $key = $item['article_id'].'-'.$item['color_id'];

            foreach (ProductionEntryItem::SIZES as $size) {
                $requested[$key][$size] = ($requested[$key][$size] ?? 0) + (int) $item['size_'.$size];
            }
        }

        foreach ($requested as $key => $sizes) {
            $row = $matrix[$key] ?? null;
            $articleId = (int) explode('-', $key)[0];
            $colorId = (int) explode('-', $key)[1];

            foreach (ProductionEntryItem::SIZES as $size) {
                $available = 0;

                if ($row) {
                    $available = ((int) $row['cutting'][$size]) - ((int) $row['ruff'][$size]);
                }

                $need = (int) ($sizes[$size] ?? 0);

                if ($need > $available) {
                    throw ValidationException::withMessages([
                        'items' => "Only {$available} pcs of size {$size} for {$key} are available to cut. You entered {$need}.",
                    ]);
                }
            }
        }
    }

    private function assertCuttingCoversRuff(array $items, ?int $excludeEntryId = null): void
    {
        $matrix = $this->inventory->matrix($excludeEntryId);

        // New cutting quantities for the edited entry.
        $newCutting = [];

        foreach ($items as $item) {
            $key = $item['article_id'].'-'.$item['color_id'];

            foreach (ProductionEntryItem::SIZES as $size) {
                $newCutting[$key][$size] = ($newCutting[$key][$size] ?? 0) + (int) $item['size_'.$size];
            }
        }

        foreach ($matrix as $key => $row) {
            foreach (ProductionEntryItem::SIZES as $size) {
                $cut = ((int) $row['cutting'][$size]) + ((int) ($newCutting[$key][$size] ?? 0));
                $ruff = ((int) $row['ruff'][$size]);

                if ($cut < $ruff) {
                    throw ValidationException::withMessages([
                        'items' => "Cutting has only {$cut} pcs of size {$size} for {$row['article']} ({$row['color']}) but {$ruff} pcs are already required by the Ruff entries. Increase the cutting quantity.",
                    ]);
                }
            }
        }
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

    private function assertPackingAvailable(array $items, ?int $excludeEntryId = null): void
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

                $available = $row ? max(0, (int) $row['packing_available'][$size]) : 0;

                if ($requested > $available) {
                    throw ValidationException::withMessages([
                        'items' => "Only {$available} pcs of {$article->name} ({$color->name}, size {$size}) are available to pack. You entered {$requested}.",
                    ]);
                }
            }
        }
    }

    private function assertCompleteCoversPackingAndDamage(ProductionEntry $entry, array $newItems): void
    {
        $newMap = [];
        foreach ($newItems as $item) {
            $newMap[$item['article_id'].'-'.$item['color_id']] = $item;
        }

        $relevantKeys = $entry->items
            ->map(fn (ProductionEntryItem $item) => $item->article_id.'-'.$item->color_id)
            ->merge(array_keys($newMap))
            ->unique();

        // Matrix excluding this Complete entry still contains every other
        // Complete entry, plus all Packing and Damage quantities.
        $matrix = $this->inventory->matrix($entry->id);

        foreach ($relevantKeys as $key) {
            $row = $matrix[$key] ?? null;

            if (! $row) {
                continue;
            }

            foreach (ProductionEntryItem::SIZES as $size) {
                $requiredTotal = (int) $row['packing'][$size] + (int) $row['damage'][$size];
                $otherComplete = (int) $row['complete'][$size];
                $neededFromThisEntry = max(0, $requiredTotal - $otherComplete);
                $newQty = isset($newMap[$key]) ? (int) $newMap[$key]['size_'.$size] : 0;

                if ($newQty < $neededFromThisEntry) {
                    throw ValidationException::withMessages([
                        'items' => "You must keep at least {$neededFromThisEntry} pcs of {$row['article']} ({$row['color']}, size {$size}) in this Complete entry because that quantity is already packed or marked damaged.",
                    ]);
                }
            }
        }
    }

    private function assertCompleteDeleteAllowed(ProductionEntry $entry): void
    {
        // Matrix excluding this Complete entry; check whether the remaining
        // Complete pieces still cover everything packed or damaged.
        $matrix = $this->inventory->matrix($entry->id);

        foreach ($entry->items as $item) {
            $row = $matrix[$item->article_id.'-'.$item->color_id] ?? null;

            if (! $row) {
                continue;
            }

            foreach (ProductionEntryItem::SIZES as $size) {
                $required = (int) $row['packing'][$size] + (int) $row['damage'][$size];
                $remainingComplete = (int) $row['complete'][$size];

                if ($remainingComplete < $required) {
                    throw ValidationException::withMessages([
                        'delete' => "Cannot delete this Complete entry because {$row['article']} ({$row['color']}, size {$size}) already has packed or damaged pieces. Remove those Packing/Damage entries first.",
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
