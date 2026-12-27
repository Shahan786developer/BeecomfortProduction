<?php

namespace App\Services;

use App\Models\Article;
use App\Models\Color;
use App\Models\EmployeeLedger;
use App\Models\ProductionEntryItem;
use Illuminate\Support\Facades\DB;

class InventoryService
{
    /**
     * Build a matrix of Cutting, Ruff, Complete, Packing and Damage quantities
     * keyed by "article_id-color_id". Production and damage entries can be
     * excluded while editing.
     */
    public function matrix(?int $excludeEntryId = null, ?int $excludeDamageEntryId = null): array
    {
        $selects = ['i.article_id', 'i.color_id', 'p.slug'];
        $selects[] = DB::raw('SUM(i.amount) as item_amount');
        $selects[] = DB::raw('SUM(i.std_qty) as std_qty_sum');
        $selects[] = DB::raw('SUM(i.plus_qty) as plus_qty_sum');
        $selects[] = DB::raw('SUM(i.std_qty * i.rate_std) as std_value_sum');
        $selects[] = DB::raw('SUM(i.plus_qty * i.rate_plus) as plus_value_sum');
        $selects[] = DB::raw('MAX(e.entry_date) as last_entry_date');

        foreach (ProductionEntryItem::SIZES as $size) {
            $selects[] = DB::raw("SUM(i.size_{$size}) as size_{$size}");
        }

        $rows = DB::table('production_entry_items as i')
            ->join('production_entries as e', 'e.id', '=', 'i.production_entry_id')
            ->join('processes as p', 'p.id', '=', 'e.process_id')
            ->select($selects)
            ->when($excludeEntryId, fn ($query) => $query->where('e.id', '!=', $excludeEntryId))
            ->groupBy('i.article_id', 'i.color_id', 'p.slug')
            ->get();

        $damageSelects = ['di.article_id', 'di.color_id'];

        foreach (ProductionEntryItem::SIZES as $size) {
            $damageSelects[] = DB::raw("SUM(di.size_{$size}) as size_{$size}");
        }

        $damageRows = DB::table('damage_entry_items as di')
            ->join('damage_entries as d', 'd.id', '=', 'di.damage_entry_id')
            ->select($damageSelects)
            ->when($excludeDamageEntryId, fn ($query) => $query->where('d.id', '!=', $excludeDamageEntryId))
            ->groupBy('di.article_id', 'di.color_id')
            ->get();

        $articles = Article::query()->pluck('name', 'id');
        $colors = Color::query()->get(['id', 'name', 'hex_code'])->keyBy('id');

        $matrix = [];

        $makeRow = function (int $articleId, int $colorId) use ($articles, $colors): array {
            $sizeKeys = array_fill_keys(ProductionEntryItem::SIZES, 0);
            $color = $colors->get($colorId);

            return [
                'article_id' => $articleId,
                'article' => $articles[$articleId] ?? 'Unknown article',
                'color_id' => $colorId,
                'color' => $color?->name ?? 'Unknown color',
                'color_code' => $color?->hex_code ?? '#e2e8f0',
                'cutting' => $sizeKeys,
                'ruff' => $sizeKeys,
                'complete' => $sizeKeys,
                'packing' => $sizeKeys,
                'damage' => $sizeKeys,
                'remaining' => $sizeKeys,
                'cutting_remaining' => $sizeKeys,
                'packing_available' => $sizeKeys,
                'stock' => $sizeKeys,
                'cutting_total' => 0,
                'ruff_total' => 0,
                'complete_total' => 0,
                'packing_total' => 0,
                'damage_total' => 0,
                'remaining_total' => 0,
                'cutting_remaining_total' => 0,
                'packing_available_total' => 0,
                'stock_total' => 0,
                'balance_total' => 0,
                'complete_std_qty' => 0,
                'complete_plus_qty' => 0,
                'complete_std_value' => 0.0,
                'complete_plus_value' => 0.0,
                'packing_std_qty' => 0,
                'packing_plus_qty' => 0,
                'packing_value' => 0.0,
                'stock_value' => 0.0,
                'complete_value' => 0.0,
                'last_complete_date' => null,
            ];
        };

        foreach ($rows as $row) {
            if (! in_array($row->slug, ['cutting', 'ruff', 'complete', 'packing'], true)) {
                continue;
            }

            $articleId = (int) $row->article_id;
            $colorId = (int) $row->color_id;
            $key = $articleId.'-'.$colorId;

            if (! isset($matrix[$key])) {
                $matrix[$key] = $makeRow($articleId, $colorId);
            }

            if ($row->slug === 'complete') {
                $matrix[$key]['complete_value'] += (float) $row->item_amount;
                $matrix[$key]['complete_std_qty'] += (int) $row->std_qty_sum;
                $matrix[$key]['complete_plus_qty'] += (int) $row->plus_qty_sum;
                $matrix[$key]['complete_std_value'] += (float) $row->std_value_sum;
                $matrix[$key]['complete_plus_value'] += (float) $row->plus_value_sum;

                if ($row->last_entry_date && (! $matrix[$key]['last_complete_date'] || $row->last_entry_date > $matrix[$key]['last_complete_date'])) {
                    $matrix[$key]['last_complete_date'] = $row->last_entry_date;
                }
            }

            if ($row->slug === 'packing') {
                $matrix[$key]['packing_std_qty'] += (int) $row->std_qty_sum;
                $matrix[$key]['packing_plus_qty'] += (int) $row->plus_qty_sum;
            }

            foreach (ProductionEntryItem::SIZES as $size) {
                $matrix[$key][$row->slug][$size] += (int) $row->{'size_'.$size};
            }
        }

        foreach ($damageRows as $row) {
            $articleId = (int) $row->article_id;
            $colorId = (int) $row->color_id;
            $key = $articleId.'-'.$colorId;

            if (! isset($matrix[$key])) {
                $matrix[$key] = $makeRow($articleId, $colorId);
            }

            foreach (ProductionEntryItem::SIZES as $size) {
                $matrix[$key]['damage'][$size] += (int) $row->{'size_'.$size};
            }
        }

        foreach ($matrix as &$row) {
            $row['ruff_total'] = array_sum($row['ruff']);
            $row['complete_total'] = array_sum($row['complete']);
            $row['cutting_total'] = array_sum($row['cutting']);
            $row['packing_total'] = array_sum($row['packing']);
            $row['damage_total'] = array_sum($row['damage']);

            $availableStd = 0;
            $availablePlus = 0;

            foreach (ProductionEntryItem::SIZES as $size) {
                $row['remaining'][$size] = $row['ruff'][$size] - $row['complete'][$size];
                $row['cutting_remaining'][$size] = $row['cutting'][$size] - $row['ruff'][$size];
                // Finished pieces not damaged and not already packed.
                $row['packing_available'][$size] = $row['complete'][$size] - $row['damage'][$size] - $row['packing'][$size];
                $row['stock'][$size] = $row['packing_available'][$size];

                if (in_array((string) $size, ProductionEntryItem::STD_SIZES, true)) {
                    $availableStd += $row['packing_available'][$size];
                } else {
                    $availablePlus += $row['packing_available'][$size];
                }
            }

            $row['remaining_total'] = array_sum($row['remaining']);
            $row['cutting_remaining_total'] = array_sum($row['cutting_remaining']);
            $row['packing_available_total'] = array_sum($row['packing_available']);
            $row['stock_total'] = $row['packing_available_total'];
            $row['balance_total'] = $row['packing_available_total'];
            $row['complete_value'] = round($row['complete_value'], 2);

            $avgStd = $row['complete_std_qty'] > 0 ? $row['complete_std_value'] / $row['complete_std_qty'] : 0.0;
            $avgPlus = $row['complete_plus_qty'] > 0 ? $row['complete_plus_value'] / $row['complete_plus_qty'] : 0.0;

            $row['stock_value'] = round(($availableStd * $avgStd) + ($availablePlus * $avgPlus), 2);
            $row['packing_value'] = round(($row['packing_std_qty'] * $avgStd) + ($row['packing_plus_qty'] * $avgPlus), 2);
        }
        unset($row);

        uasort($matrix, function (array $a, array $b): int {
            return [$a['article'], $a['color']] <=> [$b['article'], $b['color']];
        });

        return $matrix;
    }

    /**
     * A shape that is convenient for the production and damage form JavaScript.
     */
    public function forJs(array $matrix): array
    {
        $data = [];

        foreach ($matrix as $row) {
            $data[$row['article_id']][$row['color_id']] = [
                'total' => $row['remaining_total'],
                'ruff_total' => $row['ruff_total'],
                'complete_total' => $row['complete_total'],
                'cutting_total' => $row['cutting_total'],
                'packing_done_total' => $row['packing_total'],
                'damage_total' => $row['damage_total'],
                'sizes' => $row['remaining'],
                'cutting_sizes' => $row['cutting_remaining'],
                'packing_sizes' => $row['packing_available'],
                'packing_total' => $row['packing_available_total'],
            ];
        }

        return $data;
    }

    public function wipRows(): array
    {
        return array_values(array_filter($this->matrix(), function (array $row): bool {
            return $row['remaining_total'] > 0;
        }));
    }

    /**
     * Rows with cut pieces that have not been picked up by the next stage.
     */
    public function cuttingWipRows(): array
    {
        return array_values(array_filter($this->matrix(), function (array $row): bool {
            return $row['cutting_remaining_total'] > 0;
        }));
    }

    /**
     * Rows with completed pieces still available to pack or mark as damaged.
     */
    public function packingAvailableRows(): array
    {
        return array_values(array_filter($this->matrix(), function (array $row): bool {
            return $row['packing_available_total'] > 0;
        }));
    }

    /**
     * Rows used by the post-packing cross-check report.
     */
    public function crossCheckRows(?array $matrix = null): array
    {
        $matrix ??= $this->matrix();

        return array_values(array_filter($matrix, function (array $row): bool {
            return $row['complete_total'] > 0 || $row['damage_total'] > 0 || $row['packing_total'] > 0;
        }));
    }

    public function crossCheckTotals(?array $rows = null): array
    {
        $rows ??= $this->crossCheckRows();

        $complete = (int) array_sum(array_column($rows, 'complete_total'));
        $damage = (int) array_sum(array_column($rows, 'damage_total'));
        $packing = (int) array_sum(array_column($rows, 'packing_total'));
        $balance = (int) array_sum(array_column($rows, 'balance_total'));

        return [
            'complete' => $complete,
            'damage' => $damage,
            'packing' => $packing,
            'balance' => $balance,
            'packed_pct' => $complete > 0 ? round(($packing / $complete) * 100, 1) : 0.0,
        ];
    }

    /**
     * Finished stock rows received from Complete Production.
     */
    public function stockRows(string $search = ''): array
    {
        $rows = array_values(array_filter($this->matrix(), function (array $row): bool {
            return $row['complete_total'] > 0 && $row['stock_total'] > 0;
        }));

        $search = trim($search);

        if ($search !== '') {
            $needle = mb_strtolower($search);

            $rows = array_values(array_filter($rows, function (array $row) use ($needle): bool {
                return str_contains(mb_strtolower($row['article'].' '.$row['color']), $needle);
            }));
        }

        usort($rows, fn (array $a, array $b): int => [$a['article'], $a['color']] <=> [$b['article'], $b['color']]);

        return $rows;
    }

    public function stockSummary(?array $rows = null): array
    {
        $rows ??= $this->stockRows();
        $dates = array_values(array_filter(array_column($rows, 'last_complete_date')));

        return [
            'pieces' => (int) array_sum(array_column($rows, 'stock_total')),
            'value' => round((float) array_sum(array_column($rows, 'stock_value')), 2),
            'complete_pieces' => (int) array_sum(array_column($rows, 'complete_total')),
            'packed_pieces' => (int) array_sum(array_column($rows, 'packing_total')),
            'damage_pieces' => (int) array_sum(array_column($rows, 'damage_total')),
            'articles' => count(array_unique(array_column($rows, 'article_id'))),
            'colors' => count(array_unique(array_column($rows, 'color_id'))),
            'last_stock_in' => $dates === [] ? null : max($dates),
        ];
    }

    public function totals(): array
    {
        $byProcess = function (string $slug): int {
            return (int) DB::table('production_entry_items as i')
                ->join('production_entries as e', 'e.id', '=', 'i.production_entry_id')
                ->join('processes as p', 'p.id', '=', 'e.process_id')
                ->where('p.slug', $slug)
                ->sum('i.total_qty');
        };

        $cutting = $byProcess('cutting');
        $ruff = $byProcess('ruff');
        $packing = $byProcess('packing');

        $completeTotals = DB::table('production_entry_items as i')
            ->join('production_entries as e', 'e.id', '=', 'i.production_entry_id')
            ->join('processes as p', 'p.id', '=', 'e.process_id')
            ->where('p.slug', 'complete')
            ->selectRaw('COALESCE(SUM(i.total_qty), 0) as qty, COALESCE(SUM(i.amount), 0) as amount')
            ->first();

        $complete = (int) ($completeTotals->qty ?? 0);
        $damage = (int) DB::table('damage_entry_items')->sum('total_qty');

        // Available finished stock = Complete − Damaged − Packed.
        $matrix = $this->matrix();
        $inventory = (int) array_sum(array_column($matrix, 'packing_available_total'));
        $inventoryValue = round((float) array_sum(array_column($matrix, 'stock_value')), 2);

        $credits = (float) EmployeeLedger::query()->credit()->sum('amount');
        $debits = (float) EmployeeLedger::query()->debit()->sum('amount');
        $remaining = $ruff - $complete;

        return [
            'cutting' => $cutting,
            'ruff' => $ruff,
            'complete' => $complete,
            'packing' => $packing,
            'damage' => $damage,
            'packing_balance' => max(0, $complete - $damage - $packing),
            'inventory' => $inventory,
            'inventory_value' => $inventoryValue,
            'remaining' => $remaining,
            'completion_pct' => $ruff > 0 ? round(($complete / $ruff) * 100, 1) : 0,
            'payable' => round($credits - $debits, 2),
        ];
    }
}
