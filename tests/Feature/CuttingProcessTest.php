<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Color;
use App\Models\Employee;
use App\Models\Process;
use App\Models\ProcessRate;
use App\Models\ProductionEntry;
use Database\Seeders\ProcessSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CuttingProcessTest extends TestCase
{
    use RefreshDatabase;

    private Process $cutting;

    private Process $ruff;

    private Process $complete;

    private Employee $employee;

    private Article $article;

    private Color $color;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(ProcessSeeder::class);

        $this->cutting = Process::query()->where('slug', 'cutting')->firstOrFail();
        $this->ruff = Process::query()->where('slug', 'ruff')->firstOrFail();
        $this->complete = Process::query()->where('slug', 'complete')->firstOrFail();

        $this->employee = Employee::factory()->create();
        $this->article = Article::factory()->create();
        $this->color = Color::factory()->create();

        foreach ([$this->cutting, $this->ruff, $this->complete] as $process) {
            ProcessRate::create([
                'article_id' => $this->article->id,
                'process_id' => $process->id,
                'rate_std' => 100,
                'rate_plus' => 120,
            ]);
        }
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'employee_id' => $this->employee->id,
            'entry_date' => now()->format('Y-m-d'),
            'notes' => 'Test entry',
            'items' => [
                $this->item(),
            ],
        ], $overrides);
    }

    private function item(array $overrides = []): array
    {
        return array_merge([
            'article_id' => $this->article->id,
            'color_id' => $this->color->id,
            'size_32' => 2,
            'size_44' => 2,
        ], $overrides);
    }

    private function createCutting(array $itemOverrides = []): ProductionEntry
    {
        $this->post(route('cutting.store'), $this->payload([
            'items' => [$this->item($itemOverrides)],
        ]))->assertSessionHasNoErrors();

        return ProductionEntry::query()->where('process_id', $this->cutting->id)->firstOrFail();
    }

    private function createRuff(array $itemOverrides = []): ProductionEntry
    {
        $this->post(route('ruff.store'), $this->payload([
            'items' => [$this->item($itemOverrides)],
        ]))->assertSessionHasNoErrors();

        return ProductionEntry::query()->where('process_id', $this->ruff->id)->firstOrFail();
    }

    public function test_cutting_entry_creates_cut_voucher_and_ledger_credit(): void
    {
        $entry = $this->createCutting();

        $this->assertSame('CUT-00001', $entry->voucher_no);
        $this->assertSame(26, $entry->total_qty);
        $this->assertSame('2640.00', $entry->total_amount);

        $ledger = \App\Models\EmployeeLedger::query()
            ->where('reference_type', \App\Models\ProductionEntry::class)
            ->where('reference_id', $entry->id)
            ->firstOrFail();

        $this->assertSame('credit', $ledger->type);
        $this->assertSame('2640.00', $ledger->amount);
        $this->assertSame('Cutting production - CUT-00001 (26 pcs)', $ledger->description);

        $matrix = app(\App\Services\InventoryService::class)->matrix();
        $row = $matrix[$this->article->id.'-'.$this->color->id];

        $this->assertSame(24, $row['cutting']['32']);
        $this->assertSame(2, $row['cutting']['44']);
        $this->assertSame(26, $row['cutting_total']);
        $this->assertSame(0, $row['ruff']['32']);
        $this->assertSame(0, $row['ruff_total']);
    }

    public function test_ruff_cannot_exceed_cutting_remaining(): void
    {
        $this->createCutting(['size_32' => 5 / 12]);

        $this->post(route('ruff.store'), $this->payload())->assertSessionHasErrors('items');

        $this->assertSame(0, ProductionEntry::query()->where('process_id', $this->ruff->id)->count());
    }

    public function test_cutting_edit_cannot_go_below_ruff(): void
    {
        $cuttingEntry = $this->createCutting();
        $this->createRuff();

        $this->put(route('cutting.update', $cuttingEntry), $this->payload([
            'items' => [
                [
                    'item_id' => $cuttingEntry->items()->first()->id,
                    'article_id' => $this->article->id,
                    'color_id' => $this->color->id,
                    'size_32' => 10 / 12,
                    'size_44' => 0,
                ],
            ],
        ]))->assertSessionHasErrors('items');

        $this->assertSame(26, $cuttingEntry->fresh()->total_qty);
    }

    public function test_cutting_delete_is_blocked_when_ruff_needs_it(): void
    {
        $cuttingEntry = $this->createCutting();
        $this->createRuff();

        $this->delete(route('cutting.destroy', $cuttingEntry))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseHas('production_entries', ['id' => $cuttingEntry->id]);
    }

    public function test_cutting_entry_can_be_deleted_when_no_ruff_depends_on_it(): void
    {
        $entry = $this->createCutting();

        $this->delete(route('cutting.destroy', $entry))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('production_entries', ['id' => $entry->id]);
    }
}
