<?php

use App\Models\ProductionEntry;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function () {
            $now = now();

            $cuttingId = DB::table('processes')->where('slug', 'cutting')->value('id');

            if (! $cuttingId) {
                $cuttingId = DB::table('processes')->insertGetId([
                    'name' => 'Cutting',
                    'slug' => 'cutting',
                    'sort_order' => 0,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            DB::table('processes')->where('slug', 'ruff')->update([
                'sort_order' => 1,
                'is_active' => true,
                'updated_at' => $now,
            ]);

            DB::table('processes')->where('slug', 'complete')->update([
                'sort_order' => 2,
                'is_active' => true,
                'updated_at' => $now,
            ]);

            $ruffId = DB::table('processes')->where('slug', 'ruff')->value('id');

            // Cutting starts with the same piece rates as Ruff. They can be
            // changed independently in Rate Master afterwards.
            if ($ruffId) {
                foreach (DB::table('process_rates')->where('process_id', $ruffId)->get() as $rate) {
                    DB::table('process_rates')->updateOrInsert(
                        [
                            'article_id' => $rate->article_id,
                            'process_id' => $cuttingId,
                        ],
                        [
                            'rate_std' => $rate->rate_std,
                            'rate_plus' => $rate->rate_plus,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ]
                    );
                }
            }

            // Existing Ruff pieces must already have been cut. Mirror them into
            // Cutting once so the new first stage is not empty and later Ruff
            // edits remain valid against their Cutting source.
            if (! DB::table('production_entries')->where('process_id', $cuttingId)->exists()) {
                $this->backfillFromRuff((int) $ruffId, (int) $cuttingId);
            }
        });
    }

    public function down(): void
    {
        DB::transaction(function () {
            $cuttingId = DB::table('processes')->where('slug', 'cutting')->value('id');

            if (! $cuttingId) {
                return;
            }

            $entryIds = DB::table('production_entries')
                ->where('process_id', $cuttingId)
                ->pluck('id')
                ->all();

            if ($entryIds !== []) {
                DB::table('employee_ledgers')
                    ->where('reference_type', ProductionEntry::class)
                    ->whereIn('reference_id', $entryIds)
                    ->delete();

                DB::table('production_entry_items')
                    ->whereIn('production_entry_id', $entryIds)
                    ->delete();

                DB::table('production_entries')
                    ->whereIn('id', $entryIds)
                    ->delete();
            }

            DB::table('process_rates')->where('process_id', $cuttingId)->delete();
            DB::table('voucher_sequences')->where('key', 'cutting')->delete();
            DB::table('processes')->where('id', $cuttingId)->delete();

            DB::table('processes')->where('slug', 'ruff')->update(['sort_order' => 1]);
            DB::table('processes')->where('slug', 'complete')->update(['sort_order' => 2]);
        });
    }

    private function backfillFromRuff(int $ruffId, int $cuttingId): void
    {
        $ruffEntries = DB::table('production_entries')
            ->where('process_id', $ruffId)
            ->orderBy('id')
            ->get();

        if ($ruffEntries->isEmpty()) {
            return;
        }

        $sizes = ['32', '34', '36', '38', '40', '42', '44', '46', '48', '50'];
        $stdSizes = ['32', '34', '36', '38', '40', '42'];
        $now = now();
        $number = 1;

        foreach ($ruffEntries as $ruffEntry) {
            $items = DB::table('production_entry_items')
                ->where('production_entry_id', $ruffEntry->id)
                ->orderBy('id')
                ->get();

            $built = [];
            $stdQty = 0;
            $plusQty = 0;
            $amount = 0.0;

            foreach ($items as $item) {
                $rate = DB::table('process_rates')
                    ->where('article_id', $item->article_id)
                    ->where('process_id', $cuttingId)
                    ->first();

                $rateStd = (float) ($rate->rate_std ?? $item->rate_std);
                $ratePlus = (float) ($rate->rate_plus ?? $item->rate_plus);
                $itemStd = 0;
                $itemPlus = 0;
                $sizeValues = [];

                foreach ($sizes as $size) {
                    $qty = max(0, (int) $item->{'size_'.$size});
                    $sizeValues['size_'.$size] = $qty;

                    if (in_array($size, $stdSizes, true)) {
                        $itemStd += $qty;
                    } else {
                        $itemPlus += $qty;
                    }
                }

                $itemQty = $itemStd + $itemPlus;

                if ($itemQty <= 0) {
                    continue;
                }

                $itemAmount = round(($itemStd * $rateStd) + ($itemPlus * $ratePlus), 2);

                $built[] = array_merge($sizeValues, [
                    'article_id' => $item->article_id,
                    'color_id' => $item->color_id,
                    'rate_std' => $rateStd,
                    'rate_plus' => $ratePlus,
                    'std_qty' => $itemStd,
                    'plus_qty' => $itemPlus,
                    'total_qty' => $itemQty,
                    'amount' => $itemAmount,
                ]);

                $stdQty += $itemStd;
                $plusQty += $itemPlus;
                $amount += $itemAmount;
            }

            if ($built === []) {
                continue;
            }

            $voucherNo = sprintf('CUT-%05d', $number);
            $qty = $stdQty + $plusQty;
            $amount = round($amount, 2);

            $entryId = DB::table('production_entries')->insertGetId([
                'voucher_no' => $voucherNo,
                'process_id' => $cuttingId,
                'employee_id' => $ruffEntry->employee_id,
                'entry_date' => $ruffEntry->entry_date,
                'notes' => 'Backfilled from '.$ruffEntry->voucher_no,
                'total_std_qty' => $stdQty,
                'total_plus_qty' => $plusQty,
                'total_qty' => $qty,
                'total_amount' => $amount,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            foreach ($built as $item) {
                DB::table('production_entry_items')->insert(
                    array_merge($item, [
                        'production_entry_id' => $entryId,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ])
                );
            }

            DB::table('employee_ledgers')->insert([
                'employee_id' => $ruffEntry->employee_id,
                'entry_date' => $ruffEntry->entry_date,
                'type' => 'credit',
                'amount' => $amount,
                'description' => "Cutting production - {$voucherNo} ({$qty} pcs)",
                'reference_type' => ProductionEntry::class,
                'reference_id' => $entryId,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $number++;
        }

        if ($number > 1) {
            DB::table('voucher_sequences')->updateOrInsert(
                ['key' => 'cutting'],
                [
                    'next_number' => $number,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]
            );
        }
    }
};
