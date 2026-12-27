<?php

namespace Tests\Feature;

use App\Models\EmployeeLedger;
use App\Models\ProductionEntry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\BuildsProductionData;
use Tests\TestCase;

class PackingProductionTest extends TestCase
{
    use BuildsProductionData;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpProductionData();
    }

    public function test_standard_sizes_are_entered_in_dozens_and_saved_as_pieces(): void
    {
        $entry = $this->postProduction('cutting', [
            'size_32' => 2,        // 2 dozen = 24 pcs
            'size_34' => 10 / 12,  // 0.8333 dozen = 10 pcs
            'size_44' => 5,        // plus sizes stay in pieces
            'size_46' => 3,
        ]);

        $item = $entry->items()->firstOrFail();

        $this->assertSame(42, $entry->total_qty);
        $this->assertSame(34, $entry->total_std_qty);
        $this->assertSame(8, $entry->total_plus_qty);
        $this->assertSame('436.00', $entry->total_amount);

        $this->assertSame(24, $item->size_32);
        $this->assertSame(10, $item->size_34);
        $this->assertSame(5, $item->size_44);
        $this->assertSame(3, $item->size_46);
        $this->assertSame(34, $item->std_qty);
        $this->assertSame(8, $item->plus_qty);
        $this->assertSame(42, $item->total_qty);
        $this->assertSame('10.00', $item->rate_std);
        $this->assertSame('12.00', $item->rate_plus);
        $this->assertSame('436.00', $item->amount);

        $row = $this->matrix()[$this->rowKey()];
        $this->assertSame(24, $row['cutting']['32']);
        $this->assertSame(10, $row['cutting']['34']);
        $this->assertSame(5, $row['cutting']['44']);

        // The edit form converts stored pieces back into dozens for 32-42.
        $response = $this->get(route('cutting.edit', $entry))->assertOk();
        $formItems = $response->viewData('formItems');

        $this->assertEquals(2.0, (float) $formItems[0]['sizes']['32']);
        $this->assertEqualsWithDelta(0.8333, (float) $formItems[0]['sizes']['34'], 0.00001);
        $this->assertEquals(5.0, (float) $formItems[0]['sizes']['44']);
    }

    public function test_create_rejects_zero_rows_and_decimal_plus_size(): void
    {
        $this->post(route('cutting.store'), $this->productionPayload([
            'size_32' => 0,
        ]))->assertSessionHasErrors('items.0.size_32');

        $this->post(route('cutting.store'), $this->productionPayload([
            'size_44' => 1.5,
        ]))->assertSessionHasErrors('items.0.size_44');

        $this->assertSame(0, ProductionEntry::query()->count());
    }

    public function test_packing_entry_uses_packing_rates_and_updates_inventory_and_ledger(): void
    {
        $cutting = $this->postProduction('cutting', ['size_32' => 2, 'size_44' => 2]);
        $this->postProduction('ruff', ['size_32' => 2, 'size_44' => 2]);
        $this->postProduction('complete', ['size_32' => 1, 'size_44' => 1]);

        $packing = $this->postProduction('packing', ['size_32' => 0.5, 'size_44' => 1]);
        $item = $packing->items()->firstOrFail();

        $this->assertSame('PKG-00001', $packing->voucher_no);
        $this->assertSame(7, $packing->total_qty);
        $this->assertSame(6, $packing->total_std_qty);
        $this->assertSame(1, $packing->total_plus_qty);
        $this->assertSame('360.00', $packing->total_amount);

        $this->assertSame(6, $item->size_32);
        $this->assertSame(1, $item->size_44);
        $this->assertSame('50.00', $item->rate_std);
        $this->assertSame('60.00', $item->rate_plus);
        $this->assertSame('360.00', $item->amount);

        $ledger = EmployeeLedger::query()
            ->where('reference_type', ProductionEntry::class)
            ->where('reference_id', $packing->id)
            ->firstOrFail();

        $this->assertSame('credit', $ledger->type);
        $this->assertSame('360.00', $ledger->amount);
        $this->assertSame('Packing production - PKG-00001 (7 pcs)', $ledger->description);
        $this->assertSame(5904.0, (float) EmployeeLedger::query()->credit()->sum('amount'));

        $row = $this->matrix()[$this->rowKey()];
        $this->assertSame(12, $row['complete']['32']);
        $this->assertSame(1, $row['complete']['44']);
        $this->assertSame(6, $row['packing']['32']);
        $this->assertSame(1, $row['packing']['44']);
        $this->assertSame(6, $row['packing_available']['32']);
        $this->assertSame(0, $row['packing_available']['44']);
        $this->assertSame(6, $row['stock_total']);
        $this->assertSame(7, $row['packing_total']);
        $this->assertSame(0, $row['damage_total']);

        $totals = $this->totals();
        $this->assertSame(26, $totals['cutting']);
        $this->assertSame(26, $totals['ruff']);
        $this->assertSame(13, $totals['complete']);
        $this->assertSame(7, $totals['packing']);
        $this->assertSame(0, $totals['damage']);
        $this->assertSame(6, $totals['packing_balance']);
        $this->assertSame(6, $totals['inventory']);
        $this->assertSame(5904.0, $totals['payable']);

        // The inventory page reflects Complete minus Packing.
        $inventory = $this->get(route('inventory.index'))->assertOk();
        $inventory->assertSee($this->article->name);
        $inventory->assertSee($this->color->name);
        $inventory->assertSee('6 pcs');
        $inventory->assertViewHas('stockSummary', function (array $summary): bool {
            return $summary['pieces'] === 6
                && $summary['complete_pieces'] === 13
                && $summary['packed_pieces'] === 7
                && $summary['damage_pieces'] === 0;
        });

        // The index lists the entry with its print button.
        $index = $this->get(route('packing.index'))->assertOk();
        $index->assertSee('PKG-00001');
        $index->assertSee(route('packing.print', $packing), false);
        $index->assertSee('New Packing Entry');

        // Printing this specific entry shows serial numbers, item, dozens,
        // pieces, rates and total amount.
        $print = $this->get(route('packing.print', $packing))->assertOk();
        $print->assertSee('Packing Entry');
        $print->assertSee('PKG-00001');
        $print->assertSee('Sr#');
        $print->assertSee($this->article->name);
        $print->assertSee($this->color->name);
        $print->assertSee('0.5 dz');
        $print->assertSee('6 pcs');
        $print->assertSee('Rate 32–42');
        $print->assertSee('Rate 44–50');
        $print->assertSee('Rs 50.00');
        $print->assertSee('Rs 60.00');
        $print->assertSee('Rs 360.00');
        $print->assertSee('Three Hundred Sixty Rupees Only');

        // A process print route cannot print another process's entry.
        $this->get(route('packing.print', $cutting))->assertNotFound();
    }

    public function test_packing_cannot_exceed_available_quantity(): void
    {
        $this->postProduction('cutting', ['size_32' => 2, 'size_44' => 2]);
        $this->postProduction('ruff', ['size_32' => 2, 'size_44' => 2]);
        $this->postProduction('complete', ['size_32' => 1, 'size_44' => 1]);

        // 12 packed pieces would exceed the 13 completed... but 12 std pcs
        // are available while plus only has 1. Try 12 std + 2 plus.
        $this->post(route('packing.store'), $this->productionPayload([
            'size_32' => 1,
            'size_44' => 2,
        ]))->assertSessionHasErrors('items');

        $this->assertSame(0, ProductionEntry::query()
            ->where('process_id', $this->processes['packing']->id)
            ->count());

        // 12 std + 1 plus is exactly the completed quantity.
        $first = $this->postProduction('packing', ['size_32' => 1, 'size_44' => 1]);
        $this->assertSame('PKG-00001', $first->voucher_no);
        $this->assertSame(13, $first->total_qty);

        // Nothing remains to pack on a second entry.
        $this->post(route('packing.store'), $this->productionPayload([
            'size_32' => 1 / 12,
        ]))->assertSessionHasErrors('items');

        $this->assertSame(1, ProductionEntry::query()
            ->where('process_id', $this->processes['packing']->id)
            ->count());
    }

    public function test_packing_edit_includes_own_quantity_and_delete_restores_availability(): void
    {
        $this->postProduction('cutting', ['size_32' => 2, 'size_44' => 2]);
        $this->postProduction('ruff', ['size_32' => 2, 'size_44' => 2]);
        $complete = $this->postProduction('complete', ['size_32' => 1, 'size_44' => 1]);
        $packing = $this->postProduction('packing', ['size_32' => 0.5, 'size_44' => 1]);
        $item = $packing->items()->firstOrFail();

        // The saved entry itself counts toward the available quantity while
        // editing, so 12 std + 1 plus is allowed.
        $this->put(route('packing.update', $packing), $this->productionPayload([
            'size_32' => 1,
            'size_44' => 1,
            'item_id' => $item->id,
        ]))->assertSessionHasNoErrors();

        $packing->refresh();
        $this->assertSame(13, $packing->total_qty);
        $this->assertSame('660.00', $packing->total_amount); // 12*50 + 1*60

        // 13 dozen = 156 pcs far exceeds Complete (13 pcs).
        $this->put(route('packing.update', $packing), $this->productionPayload([
            'size_32' => 13 / 12,
            'size_44' => 1,
            'item_id' => $item->id,
        ]))->assertSessionHasErrors('items');

        $this->assertSame(13, $packing->fresh()->total_qty);

        $row = $this->matrix()[$this->rowKey()];
        $this->assertSame(0, $row['packing_available_total']);
        $this->assertSame(13, $row['packing_total']);

        // Deleting Packing returns the pieces to packable stock and removes
        // its ledger credit.
        $this->delete(route('packing.destroy', $packing))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('production_entries', ['id' => $packing->id]);
        $this->assertDatabaseMissing('employee_ledgers', [
            'reference_type' => ProductionEntry::class,
            'reference_id' => $packing->id,
        ]);

        $row = $this->matrix()[$this->rowKey()];
        $this->assertSame(0, $row['packing_total']);
        $this->assertSame(12, $row['packing_available']['32']);
        $this->assertSame(1, $row['packing_available']['44']);
        $this->assertSame(13, $row['stock_total']);
        $this->assertSame(13, $this->totals()['inventory']);
        $this->assertSame(0, $this->totals()['packing']);
        $this->assertNotNull($complete);
    }

    public function test_every_production_index_defaults_to_last_seven_days_with_all_time_toggle(): void
    {
        // Today's full chain (employee A).
        $this->postProduction('cutting', ['size_32' => 2, 'size_44' => 2]);
        $this->postProduction('ruff', ['size_32' => 2, 'size_44' => 2]);
        $this->postProduction('complete', ['size_32' => 1, 'size_44' => 1]);
        $this->postProduction('packing', ['size_32' => 0.5, 'size_44' => 1]);

        // Old full chain (employee B) outside the 7-day window.
        $otherEmployee = \App\Models\Employee::factory()->create();
        $oldDate = now()->subDays(10)->toDateString();
        $this->postProduction('cutting', ['size_32' => 1], $otherEmployee, $oldDate);
        $this->postProduction('ruff', ['size_32' => 1], $otherEmployee, $oldDate);
        $this->postProduction('complete', ['size_32' => 0.5], $otherEmployee, $oldDate);
        $this->postProduction('packing', ['size_32' => 0.5], $otherEmployee, $oldDate);

        $this->flushSession();

        $expectedToday = [
            'cutting' => ['prefix' => 'CUT', 'qty' => 26],
            'ruff' => ['prefix' => 'RUF', 'qty' => 26],
            'complete' => ['prefix' => 'CMP', 'qty' => 13],
            'packing' => ['prefix' => 'PKG', 'qty' => 7],
        ];

        foreach ($expectedToday as $slug => $meta) {
            $todayVoucher = $meta['prefix'].'-00001';
            $oldVoucher = $meta['prefix'].'-00002';

            // Default: last 7 days.
            $default = $this->get(route($slug.'.index'))->assertOk();
            $default->assertViewHas('from', now()->subDays(6)->toDateString());
            $default->assertViewHas('to', now()->toDateString());
            $default->assertViewHas('all', false);
            $default->assertViewHas('isDefaultRange', true);
            $default->assertViewHas('summary', fn (array $s): bool => $s['entries'] === 1 && $s['qty'] === $meta['qty']);
            $default->assertSee($todayVoucher);
            $default->assertDontSee($oldVoucher);
            $default->assertSee('All Time');
            $default->assertSee('last 7 days');

            // All time includes both entries.
            $all = $this->get(route($slug.'.index', ['all' => 1]))->assertOk();
            $all->assertViewHas('from', null);
            $all->assertViewHas('to', null);
            $all->assertViewHas('all', true);
            $all->assertViewHas('isDefaultRange', false);
            $all->assertViewHas('entries', fn ($e): bool => $e->total() === 2);
            $all->assertSee($todayVoucher);
            $all->assertSee($oldVoucher);
            $all->assertSee('Last 7 Days');

            // Explicit date override for the old date shows only the old entry.
            $range = $this->get(route($slug.'.index', ['from' => $oldDate, 'to' => $oldDate]))->assertOk();
            $range->assertViewHas('from', $oldDate);
            $range->assertViewHas('to', $oldDate);
            $range->assertViewHas('all', false);
            $range->assertViewHas('isDefaultRange', false);
            $range->assertViewHas('summary', fn (array $s): bool => $s['entries'] === 1 && $s['qty'] === ($slug === 'cutting' || $slug === 'ruff' ? 12 : 6));
            $range->assertSee($oldVoucher);
            $range->assertDontSee($todayVoucher);

            // Search old voucher is scoped by the date window.
            $search = $this->get(route($slug.'.index', ['q' => $oldVoucher]))->assertOk();
            $search->assertViewHas('summary', fn (array $s): bool => $s['entries'] === 0);
            $search->assertSee('No '.$slug.' entries found');

            $searchAll = $this->get(route($slug.'.index', ['q' => $oldVoucher, 'all' => 1]))->assertOk();
            $searchAll->assertViewHas('summary', fn (array $s): bool => $s['entries'] === 1);
            $searchAll->assertSee($oldVoucher);
        }
    }
}
