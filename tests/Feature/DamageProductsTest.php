<?php

namespace Tests\Feature;

use App\Models\DamageEntry;
use App\Models\DamageEntryItem;
use App\Models\Employee;
use App\Models\EmployeeLedger;
use App\Models\ProductionEntry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\BuildsProductionData;
use Tests\TestCase;

class DamageProductsTest extends TestCase
{
    use BuildsProductionData;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpProductionData();
    }

    private function seedCompleteStock(array $completeSizes = ['size_32' => 2, 'size_44' => 2]): ProductionEntry
    {
        $this->postProduction('cutting', ['size_32' => 2, 'size_44' => 2]);
        $this->postProduction('ruff', ['size_32' => 2, 'size_44' => 2]);

        return $this->postProduction('complete', $completeSizes);
    }

    private function postDamage(array $sizes, ?Employee $employee = null, ?string $date = null): DamageEntry
    {
        $this->post(route('damage.store'), $this->damagePayload($sizes, $employee, $date))
            ->assertSessionHasNoErrors();

        return DamageEntry::query()->latest('id')->firstOrFail();
    }

    public function test_damage_entry_gets_dmg_voucher_and_reduces_packable_stock(): void
    {
        $this->seedCompleteStock();

        $creditsBefore = EmployeeLedger::query()->count();

        $this->post(route('damage.store'), $this->damagePayload([
            'size_32' => 0.5, // 6 pcs
            'size_44' => 1,   // 1 pc
        ]))->assertSessionHasNoErrors();

        $entry = DamageEntry::query()->with('items')->firstOrFail();
        $item = $entry->items->first();

        $this->assertSame('DMG-00001', $entry->voucher_no);
        $this->assertSame($this->employee->id, $entry->employee_id);
        $this->assertSame(7, $entry->total_qty);
        $this->assertSame(now()->toDateString(), $entry->entry_date->format('Y-m-d'));
        $this->assertSame('Test damage', $entry->notes);

        $this->assertSame(6, $item->size_32);
        $this->assertSame(1, $item->size_44);
        $this->assertSame(7, $item->total_qty);
        $this->assertSame($this->article->id, $item->article_id);
        $this->assertSame($this->color->id, $item->color_id);

        // Damage does not create any employee ledger credit.
        $this->assertSame($creditsBefore, EmployeeLedger::query()->count());
        $this->assertSame(8184.0, (float) EmployeeLedger::query()->credit()->sum('amount'));

        $row = $this->matrix()[$this->rowKey()];
        $this->assertSame(6, $row['damage']['32']);
        $this->assertSame(1, $row['damage']['44']);
        $this->assertSame(7, $row['damage_total']);
        $this->assertSame(18, $row['packing_available']['32']);
        $this->assertSame(1, $row['packing_available']['44']);
        $this->assertSame(19, $row['packing_available_total']);
        $this->assertSame(19, $row['stock_total']);

        $totals = $this->totals();
        $this->assertSame(26, $totals['complete']);
        $this->assertSame(7, $totals['damage']);
        $this->assertSame(0, $totals['packing']);
        $this->assertSame(19, $totals['packing_balance']);
        $this->assertSame(19, $totals['inventory']);

        // Index page.
        $index = $this->get(route('damage.index'))->assertOk();
        $index->assertSee('Damage Products');
        $index->assertSee('DMG-00001');
        $index->assertSee($this->employee->name);
        $index->assertSee('7 pcs');
        $index->assertViewHas('summary', fn (array $summary): bool => $summary['entries'] === 1 && $summary['qty'] === 7);
        $index->assertViewHas('isDefaultRange', true);

        // Edit page converts stored pieces back to dozens for 32-42.
        $edit = $this->get(route('damage.edit', $entry))->assertOk();
        $edit->assertSee('DMG-00001');
        $formItems = $edit->viewData('formItems');
        $this->assertEquals(0.5, (float) $formItems[0]['sizes']['32']);
        $this->assertEquals(1.0, (float) $formItems[0]['sizes']['44']);

        // Create page renders the damage form.
        $this->get(route('damage.create'))->assertOk()->assertSee('New Damage Entry');
    }

    public function test_damage_cannot_exceed_complete_minus_packed_and_existing_damage(): void
    {
        $this->seedCompleteStock(); // 24 std + 2 plus

        // More than Complete.
        $this->post(route('damage.store'), $this->damagePayload(['size_32' => 25 / 12]))
            ->assertSessionHasErrors('items');
        $this->post(route('damage.store'), $this->damagePayload(['size_44' => 3]))
            ->assertSessionHasErrors('items');
        $this->assertSame(0, DamageEntry::query()->count());

        // 12 std + 1 plus damaged.
        $first = $this->postDamage(['size_32' => 1, 'size_44' => 1]);
        $this->assertSame('DMG-00001', $first->voucher_no);

        // Only 12 std + 1 plus remain; 13 std or 2 plus exceed the limit.
        $this->post(route('damage.store'), $this->damagePayload(['size_32' => 13 / 12]))
            ->assertSessionHasErrors('items');
        $this->post(route('damage.store'), $this->damagePayload(['size_44' => 2]))
            ->assertSessionHasErrors('items');
        $this->assertSame(1, DamageEntry::query()->count());

        // Pack 6 std + 1 plus; only 6 std remain for damage.
        $packing = $this->postProduction('packing', ['size_32' => 0.5, 'size_44' => 1]);
        $this->assertSame(7, $packing->total_qty);

        $this->post(route('damage.store'), $this->damagePayload(['size_32' => 7 / 12]))
            ->assertSessionHasErrors('items');
        $this->post(route('damage.store'), $this->damagePayload(['size_44' => 1]))
            ->assertSessionHasErrors('items');

        // The last 6 std can be marked damaged.
        $last = $this->postDamage(['size_32' => 0.5]);
        $this->assertSame('DMG-00002', $last->voucher_no);
        $this->assertSame(6, $last->total_qty);

        $row = $this->matrix()[$this->rowKey()];
        $this->assertSame(0, $row['packing_available_total']);
        $this->assertSame(0, $row['stock_total']);

        $totals = $this->totals();
        $this->assertSame(26, $totals['complete']);
        $this->assertSame(19, $totals['damage']); // 13 + 6
        $this->assertSame(7, $totals['packing']);
        $this->assertSame(0, $totals['packing_balance']);
        $this->assertSame(0, $totals['inventory']);

        // No stock left: inventory page shows the empty state.
        $this->get(route('inventory.index'))
            ->assertOk()
            ->assertSee('No finished stock yet')
            ->assertViewHas('stockRows', fn ($rows) => $rows->isEmpty());
    }

    public function test_damage_edit_includes_own_quantity_and_delete_restores_availability(): void
    {
        $this->seedCompleteStock(); // 24 std + 2 plus

        $damage = $this->postDamage(['size_32' => 1, 'size_44' => 1]);
        $item = DamageEntryItem::query()->where('damage_entry_id', $damage->id)->firstOrFail();

        // While editing, the entry's own 12 std + 1 plus counts as available:
        // the whole 24 std + 2 plus Complete quantity can be marked damaged.
        $this->put(route('damage.update', $damage), $this->damagePayload([
            'item_id' => $item->id,
            'size_32' => 2,
            'size_44' => 2,
        ]))->assertSessionHasNoErrors();

        $damage->refresh();
        $this->assertSame('DMG-00001', $damage->voucher_no);
        $this->assertSame(26, $damage->total_qty);
        $this->assertSame(26, $damage->items()->firstOrFail()->total_qty);

        // 25 std exceeds the 24 std Complete quantity.
        $this->put(route('damage.update', $damage), $this->damagePayload([
            'item_id' => $damage->items()->firstOrFail()->id,
            'size_32' => 25 / 12,
            'size_44' => 2,
        ]))->assertSessionHasErrors('items');

        // A row without any size quantity is rejected.
        $this->put(route('damage.update', $damage), $this->damagePayload([
            'item_id' => $damage->items()->firstOrFail()->id,
            'size_32' => 0,
        ]))->assertSessionHasErrors('items.0.size_32');

        $this->assertSame(26, $damage->fresh()->total_qty);
        $this->assertSame(0, $this->matrix()[$this->rowKey()]['packing_available_total']);

        // Deleting the damage entry restores the complete stock.
        $this->delete(route('damage.destroy', $damage))
            ->assertRedirect(route('damage.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('damage_entries', ['id' => $damage->id]);
        $this->assertDatabaseMissing('damage_entry_items', ['damage_entry_id' => $damage->id]);

        $row = $this->matrix()[$this->rowKey()];
        $this->assertSame(0, $row['damage_total']);
        $this->assertSame(24, $row['packing_available']['32']);
        $this->assertSame(2, $row['packing_available']['44']);
        $this->assertSame(26, $row['stock_total']);

        $totals = $this->totals();
        $this->assertSame(0, $totals['damage']);
        $this->assertSame(26, $totals['inventory']);
        $this->assertSame(26, $totals['packing_balance']);
    }

    public function test_complete_edit_and_delete_are_blocked_by_packing_and_damage(): void
    {
        $complete = $this->seedCompleteStock(); // 24 std + 2 plus
        $completeItem = $complete->items()->firstOrFail();

        $this->postDamage(['size_32' => 0.5, 'size_44' => 1]); // 6 std + 1 plus
        $packing = $this->postProduction('packing', ['size_32' => 0.5, 'size_44' => 1]); // 6 std + 1 plus

        $this->assertSame(14, $packing->total_qty + 7);

        // Keeping only 10 std + 2 plus cannot cover 12 std required by
        // Packing + Damage.
        $this->put(route('complete.update', $complete), $this->productionPayload([
            'item_id' => $completeItem->id,
            'size_32' => 10 / 12,
            'size_44' => 2,
        ]))->assertSessionHasErrors('items');
        $this->assertSame(26, $complete->fresh()->total_qty);

        // 12 std + 2 plus is exactly enough to cover packed + damaged.
        $this->put(route('complete.update', $complete), $this->productionPayload([
            'item_id' => $completeItem->id,
            'size_32' => 1,
            'size_44' => 2,
        ]))->assertSessionHasNoErrors();
        $this->assertSame(14, $complete->fresh()->total_qty);

        $row = $this->matrix()[$this->rowKey()];
        $this->assertSame(0, $row['packing_available_total']);
        $this->assertSame(0, $this->totals()['packing_balance']);

        // Dropping below the packed + damaged requirement is blocked.
        $this->put(route('complete.update', $complete), $this->productionPayload([
            'item_id' => $completeItem->id,
            'size_32' => 0.5,
            'size_44' => 2,
        ]))->assertSessionHasErrors('items');
        $this->assertSame(14, $complete->fresh()->total_qty);

        // Deleting the Complete entry is blocked while Packing / Damage exist.
        $this->delete(route('complete.destroy', $complete))
            ->assertRedirect()
            ->assertSessionHas('error');
        $this->assertDatabaseHas('production_entries', ['id' => $complete->id]);

        // Once the dependent Packing and Damage entries are removed, the
        // Complete entry can be deleted.
        $damage = DamageEntry::query()->firstOrFail();
        $this->delete(route('damage.destroy', $damage))->assertSessionHas('success');
        $this->delete(route('packing.destroy', $packing))->assertSessionHas('success');

        $this->delete(route('complete.destroy', $complete))
            ->assertRedirect()
            ->assertSessionHas('success');
        $this->assertDatabaseMissing('production_entries', ['id' => $complete->id]);

        $row = $this->matrix()[$this->rowKey()];
        $this->assertSame(0, $row['complete_total']);
        $this->assertSame(0, $row['damage_total']);
        $this->assertSame(0, $row['packing_total']);
        $this->assertSame(0, $this->totals()['inventory']);
    }

    public function test_damage_index_defaults_to_last_seven_days_and_supports_range_and_all_time(): void
    {
        $this->seedCompleteStock(); // 24 std + 2 plus

        $oldDate = now()->subDays(10)->toDateString();
        $old = $this->postDamage(['size_32' => 0.5], null, $oldDate);
        $today = $this->postDamage(['size_32' => 0.5, 'size_44' => 2]);

        $this->assertSame($oldDate, $old->entry_date->format('Y-m-d'));

        // Default: last 7 days only.
        $default = $this->get(route('damage.index'))->assertOk();
        $default->assertViewHas('from', now()->subDays(6)->toDateString());
        $default->assertViewHas('to', now()->toDateString());
        $default->assertViewHas('all', false);
        $default->assertViewHas('isDefaultRange', true);
        $default->assertViewHas('summary', fn (array $s): bool => $s['entries'] === 1 && $s['qty'] === 8);
        $default->assertSee($today->voucher_no);
        $default->assertDontSee($old->voucher_no);

        // All time.
        $all = $this->get(route('damage.index', ['all' => 1]))->assertOk();
        $all->assertViewHas('all', true);
        $all->assertViewHas('isDefaultRange', false);
        $all->assertViewHas('summary', fn (array $s): bool => $s['entries'] === 2 && $s['qty'] === 14);
        $all->assertSee($old->voucher_no);
        $all->assertSee($today->voucher_no);

        // Explicit date override.
        $range = $this->get(route('damage.index', ['from' => $oldDate, 'to' => $oldDate]))->assertOk();
        $range->assertViewHas('from', $oldDate);
        $range->assertViewHas('to', $oldDate);
        $range->assertViewHas('all', false);
        $range->assertViewHas('isDefaultRange', false);
        $range->assertViewHas('summary', fn (array $s): bool => $s['entries'] === 1 && $s['qty'] === 6);
        $range->assertSee($old->voucher_no);
        $range->assertDontSee($today->voucher_no);

        // Search within the default window.
        $search = $this->get(route('damage.index', ['q' => $old->voucher_no]))->assertOk();
        $search->assertViewHas('summary', fn (array $s): bool => $s['entries'] === 0);
        $search->assertSee('No damage entries found');

        $searchAll = $this->get(route('damage.index', ['q' => $old->voucher_no, 'all' => 1]))->assertOk();
        $searchAll->assertViewHas('summary', fn (array $s): bool => $s['entries'] === 1 && $s['qty'] === 6);
        $searchAll->assertSee($old->voucher_no);
    }

    public function test_damage_records_block_deleting_masters_used_only_by_damage(): void
    {
        $this->seedCompleteStock();

        $damageEmployee = Employee::factory()->create();
        $this->postDamage(['size_32' => 0.5], $damageEmployee);

        $this->delete(route('employees.destroy', $damageEmployee))
            ->assertRedirect()
            ->assertSessionHas('error');
        $this->assertDatabaseHas('employees', ['id' => $damageEmployee->id]);

        $this->delete(route('articles.destroy', $this->article))
            ->assertSessionHas('error');
        $this->delete(route('colors.destroy', $this->color))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('articles', ['id' => $this->article->id]);
        $this->assertDatabaseHas('colors', ['id' => $this->color->id]);
    }
}
