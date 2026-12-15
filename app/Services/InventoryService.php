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
     * Build a matrix of Cutting, Ruff, Complete and remaining quantities
     * keyed by "article_id-color_id". An entry can be excluded while editing.
     */
    public function matrix(?int $excludeEntryId = null): array
    {
        $selects = ['i.article_id', 'i.color_id', 'p.slug'];
        $selects[] = DB::raw('SUM(i.amount) as item_amount');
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

        $articles = Article::query()->pluck('name', 'id');
        $colors = Color::query()->get(['id', 'name', 'hex_code'])->keyBy('id');

        $matrix = [];

        foreach ($rows as $row) {
            $key = $row->article_id.'-'.$row->color_id;
            $color = $colors->get($row->color_id);

            if (! isset($matrix[$key])) {
                $matrix[$key] = [
                    'article_id' => (int) $row->article_id,
                    'article' => $articles[$row->article_id] ?? 'Unknown article',
                    'color_id' => (int) $row->color_id,
                    'color' => $color?->name ?? 'Unknown color',
                    'color_code' => $color?->hex_code ?? '#e2e8f0',
                    'cutting' => array_fill_keys(ProductionEntryItem::SIZES, 0),
                    'ruff' => array_fill_keys(ProductionEntryItem::SIZES, 0),
                    'complete' => array_fill_keys(ProductionEntryItem::SIZES, 0),
                    'remaining' => array_fill_keys(ProductionEntryItem::SIZES, 0),
                    'cutting_remaining' => array_fill_keys(ProductionEntryItem::SIZES, 0),
                    'ruff_total' => 0,
                    'complete_total' => 0,
                    'cutting_total' => 0,
                    'remaining_total' => 0,
                    'cutting_remaining_total' => 0,
                    'complete_value' => 0.0,
                    'last_complete_date' => null,
                ];
            }

            if (! in_array($row->slug, ['cutting', 'ruff', 'complete'], true)) {
                continue;
            }

            if ($row->slug === 'complete') {
                $matrix[$key]['complete_value'] += (float) $row->item_amount;

                if ($row->last_entry_date && (! $matrix[$key]['last_complete_date'] || $row->last_entry_date > $matrix[$key]['last_complete_date'])) {
                    $matrix[$key]['last_complete_date'] = $row->last_entry_date;
                }
            }

            foreach (ProductionEntryItem::SIZES as $size) {
                $matrix[$key][$row->slug][$size] += (int) $row->{'size_'.$size};
            }
        }

        foreach ($matrix as &$row) {
            $row['ruff_total'] = array_sum($row['ruff']);
            $row['complete_total'] = array_sum($row['complete']);
            $row['cutting_total'] = array_sum($row['cutting']);

            foreach (ProductionEntryItem::SIZES as $size) {
                $row['remaining'][$size] = $row['ruff'][$size] - $row['complete'][$size];
                $row['cutting_remaining'][$size] = $row['cutting'][$size] - $row['ruff'][$size];
            }

            $row['remaining_total'] = array_sum($row['remaining']);
            $row['cutting_remaining_total'] = array_sum($row['cutting_remaining']);
            $row['complete_value'] = round($row['complete_value'], 2);
        }
        unset($row);

        uasort($matrix, function (array $a, array $b): int {
            return [$a['article'], $a['color']] <=> [$b['article'], $b['color']];
        });

        return $matrix;
    }

    /**
     * A shape that is convenient for the production form JavaScript.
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
                'sizes' => $row['remaining'],
                'cutting_sizes' => $row['cutting_remaining'],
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
     * Finished stock rows received from Complete Production.
     */
    public function stockRows(string $search = ''): array
    {
        $rows = array_values(array_filter($this->matrix(), function (array $row): bool {
            return $row['complete_total'] > 0;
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
            'pieces' => (int) array_sum(array_column($rows, 'complete_total')),
            'value' => round((float) array_sum(array_column($rows, 'complete_value')), 2),
            'articles' => count(array_unique(array_column($rows, 'article_id'))),
            'colors' => count(array_unique(array_column($rows, 'color_id'))),
            'last_stock_in' => $dates === [] ? null : max($dates),
        ];
    }

    public function totals(): array
    {
        $cutting = (int) DB::table('production_entry_items as i')
            ->join('production_entries as e', 'e.id', '=', 'i.production_entry_id')
            ->join('processes as p', 'p.id', '=', 'e.process_id')
            ->where('p.slug', 'cutting')
            ->sum('i.total_qty');

        $ruff = (int) DB::table('production_entry_items as i')
            ->join('production_entries as e', 'e.id', '=', 'i.production_entry_id')
            ->join('processes as p', 'p.id', '=', 'e.process_id')
            ->where('p.slug', 'ruff')
            ->sum('i.total_qty');

        $completeTotals = DB::table('production_entry_items as i')
            ->join('production_entries as e', 'e.id', '=', 'i.production_entry_id')
            ->join('processes as p', 'p.id', '=', 'e.process_id')
            ->where('p.slug', 'complete')
            ->selectRaw('COALESCE(SUM(i.total_qty), 0) as qty, COALESCE(SUM(i.amount), 0) as amount')
            ->first();

        $complete = (int) ($completeTotals->qty ?? 0);
        $inventoryValue = (float) ($completeTotals->amount ?? 0);

        $credits = (float) EmployeeLedger::query()->credit()->sum('amount');
        $debits = (float) EmployeeLedger::query()->debit()->sum('amount');
        $remaining = $ruff - $complete;

        return [
            'cutting' => $cutting,
            'ruff' => $ruff,
            'complete' => $complete,
            'inventory' => $complete,
            'inventory_value' => round($inventoryValue, 2),
            'remaining' => $remaining,
            'completion_pct' => $ruff > 0 ? round(($complete / $ruff) * 100, 1) : 0,
            'payable' => round($credits - $debits, 2),
        ];
    }
}
