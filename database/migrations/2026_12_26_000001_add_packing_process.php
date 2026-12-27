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

            $packingId = DB::table('processes')->where('slug', 'packing')->value('id');

            if (! $packingId) {
                $packingId = DB::table('processes')->insertGetId([
                    'name' => 'Packing',
                    'slug' => 'packing',
                    'sort_order' => 3,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            } else {
                DB::table('processes')->where('id', $packingId)->update([
                    'name' => 'Packing',
                    'sort_order' => 3,
                    'is_active' => true,
                    'updated_at' => $now,
                ]);
            }

            foreach (['cutting' => 0, 'ruff' => 1, 'complete' => 2] as $slug => $order) {
                DB::table('processes')->where('slug', $slug)->update([
                    'sort_order' => $order,
                    'updated_at' => $now,
                ]);
            }

            // Packing starts with the same piece rates as Complete. Rates can
            // be changed independently in Rate Master afterwards.
            $completeId = DB::table('processes')->where('slug', 'complete')->value('id');

            if ($completeId) {
                foreach (DB::table('process_rates')->where('process_id', $completeId)->get() as $rate) {
                    DB::table('process_rates')->updateOrInsert(
                        [
                            'article_id' => $rate->article_id,
                            'process_id' => $packingId,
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
        });
    }

    public function down(): void
    {
        DB::transaction(function () {
            $packingId = DB::table('processes')->where('slug', 'packing')->value('id');

            if (! $packingId) {
                return;
            }

            $entryIds = DB::table('production_entries')
                ->where('process_id', $packingId)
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

            DB::table('process_rates')->where('process_id', $packingId)->delete();
            DB::table('voucher_sequences')->where('key', 'packing')->delete();
            DB::table('processes')->where('id', $packingId)->delete();
        });
    }
};
