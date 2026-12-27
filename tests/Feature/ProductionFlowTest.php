<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Color;
use App\Models\Employee;
use App\Models\EmployeeLedger;
use App\Models\Process;
use App\Models\ProcessRate;
use App\Models\ProductionEntry;
use App\Services\InventoryService;
use Database\Seeders\ProcessSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductionFlowTest extends TestCase
{
    use RefreshDatabase;

    private Process $ruff;

    private Process $complete;

    private Employee $employee;

    private Article $article;

    private Color $color;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(ProcessSeeder::class);

        $this->ruff = Process::query()->where('slug', 'ruff')->firstOrFail();
        $this->complete = Process::query()->where('slug', 'complete')->firstOrFail();

        $this->employee = Employee::factory()->create();
        $this->article = Article::factory()->create();
        $this->color = Color::factory()->create();

        ProcessRate::create([
            'article_id' => $this->article->id,
            'process_id' => $this->ruff->id,
            'rate_std' => 100,
            'rate_plus' => 120,
        ]);

        ProcessRate::create([
            'article_id' => $this->article->id,
            'process_id' => $this->complete->id,
            'rate_std' => 200,
            'rate_plus' => 240,
        ]);
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'employee_id' => $this->employee->id,
            'entry_date' => now()->format('Y-m-d'),
            'notes' => 'Test entry',
            'items' => [
                [
                    'article_id' => $this->article->id,
                    'color_id' => $this->color->id,
                    'rate_std' => 0,
                    'rate_plus' => 0,
                    'size_32' => 2,
                    'size_44' => 2,
                ],
            ],
        ], $overrides);
    }

    private function createRuff(int $stdPcs = 24, int $plusPcs = 2): ProductionEntry
    {
        $this->post(route('ruff.store'), $this->payload([
            'items' => [
                [
                    'article_id' => $this->article->id,
                    'color_id' => $this->color->id,
                    'size_32' => $stdPcs / 12,
                    'size_44' => $plusPcs,
                ],
            ],
        ]))->assertSessionHasNoErrors();

        return ProductionEntry::query()->latest('id')->firstOrFail();
    }

    public function test_ruff_entry_calculates_amount_and_creates_ledger_credit(): void
    {
        $this->post(route('ruff.store'), $this->payload())->assertSessionHasNoErrors();

        $entry = ProductionEntry::query()->with('items')->firstOrFail();

        $this->assertSame('RUF-00001', $entry->voucher_no);
        $this->assertSame(26, $entry->total_qty);
        $this->assertSame('2640.00', $entry->total_amount);
        $this->assertSame('100.00', $entry->items->first()->rate_std);
        $this->assertSame('120.00', $entry->items->first()->rate_plus);
        $this->assertSame('2640.00', $entry->items->first()->amount);

        $ledger = EmployeeLedger::query()->where('employee_id', $this->employee->id)->firstOrFail();
        $this->assertSame('credit', $ledger->type);
        $this->assertSame('2640.00', $ledger->amount);
    }

    public function test_complete_entry_cannot_exceed_ruff_remaining(): void
    {
        $this->createRuff();

        $this->post(route('complete.store'), $this->payload([
            'items' => [
                [
                    'article_id' => $this->article->id,
                    'color_id' => $this->color->id,
                    'size_32' => 25 / 12,
                ],
            ],
        ]))->assertSessionHasErrors('items');

        $this->assertSame(0, ProductionEntry::query()->where('process_id', $this->complete->id)->count());
    }

    public function test_complete_entry_uses_complete_rates_and_reduces_remaining(): void
    {
        $ruffEntry = $this->createRuff();

        $this->post(route('complete.store'), $this->payload([
            'items' => [
                [
                    'article_id' => $this->article->id,
                    'color_id' => $this->color->id,
                    'size_32' => 10 / 12,
                ],
            ],
        ]))->assertSessionHasNoErrors();

        $completeEntry = ProductionEntry::query()->where('process_id', $this->complete->id)->firstOrFail();
        $this->assertSame('CMP-00001', $completeEntry->voucher_no);
        $this->assertSame('2000.00', $completeEntry->total_amount);

        $matrix = app(\App\Services\InventoryService::class)->matrix();
        $row = $matrix[$this->article->id.'-'.$this->color->id];

        $this->assertSame(24, $row['ruff']['32']);
        $this->assertSame(10, $row['complete']['32']);
        $this->assertSame(14, $row['remaining']['32']);

        $this->assertSame(4640.0, (float) EmployeeLedger::query()->credit()->sum('amount'));
        $this->assertNotNull($ruffEntry);
    }

    public function test_missing_rate_blocks_production_entry(): void
    {
        ProcessRate::query()->where('process_id', $this->ruff->id)->delete();

        $this->post(route('ruff.store'), $this->payload())->assertSessionHasErrors('items');

        $this->assertSame(0, ProductionEntry::query()->count());
    }

    public function test_ruff_edit_cannot_go_below_completed_quantity(): void
    {
        $ruffEntry = $this->createRuff();

        $this->post(route('complete.store'), $this->payload([
            'items' => [
                [
                    'article_id' => $this->article->id,
                    'color_id' => $this->color->id,
                    'size_32' => 10 / 12,
                ],
            ],
        ]))->assertSessionHasNoErrors();

        $this->put(route('ruff.update', $ruffEntry), $this->payload([
            'items' => [
                [
                    'item_id' => $ruffEntry->items()->first()->id,
                    'article_id' => $this->article->id,
                    'color_id' => $this->color->id,
                    'size_32' => 9 / 12,
                ],
            ],
        ]))->assertSessionHasErrors('items');

        $this->assertSame(26, $ruffEntry->fresh()->total_qty);

        $this->put(route('ruff.update', $ruffEntry), $this->payload([
            'items' => [
                [
                    'item_id' => $ruffEntry->items()->first()->id,
                    'article_id' => $this->article->id,
                    'color_id' => $this->color->id,
                    'size_32' => 10 / 12,
                ],
            ],
        ]))->assertSessionHasNoErrors();

        $this->assertSame(10, $ruffEntry->fresh()->total_qty);
    }

    public function test_payment_creates_debit_ledger_and_updates_balance(): void
    {
        $this->createRuff();

        $this->post(route('payments.store'), [
            'employee_id' => $this->employee->id,
            'payment_date' => now()->format('Y-m-d'),
            'amount' => 1000,
            'notes' => 'Part payment',
        ])->assertSessionHasNoErrors();

        $payment = \App\Models\CashPayment::query()->firstOrFail();
        $this->assertSame('PV-00001', $payment->voucher_no);

        $debit = EmployeeLedger::query()->debit()->firstOrFail();
        $this->assertSame('1000.00', $debit->amount);

        $credits = (float) EmployeeLedger::query()->credit()->sum('amount');
        $debits = (float) EmployeeLedger::query()->debit()->sum('amount');
        $this->assertSame(1640.0, $credits - $debits);
    }

    public function test_deleting_ruff_entry_with_completed_pieces_is_blocked(): void
    {
        $ruffEntry = $this->createRuff();

        $this->post(route('complete.store'), $this->payload([
            'items' => [
                [
                    'article_id' => $this->article->id,
                    'color_id' => $this->color->id,
                    'size_32' => 10 / 12,
                ],
            ],
        ]))->assertSessionHasNoErrors();

        $this->delete(route('ruff.destroy', $ruffEntry))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseHas('production_entries', ['id' => $ruffEntry->id]);
    }

    public function test_voucher_numbers_are_sequential(): void
    {
        $this->createRuff();
        $this->createRuff();

        $vouchers = ProductionEntry::query()->orderBy('id')->pluck('voucher_no')->all();

        $this->assertSame(['RUF-00001', 'RUF-00002'], $vouchers);
    }

    public function test_rate_master_rejects_duplicate_article_and_process(): void
    {
        $this->post(route('rates.store'), [
            'article_id' => $this->article->id,
            'process_id' => $this->ruff->id,
            'rate_std' => 150,
            'rate_plus' => 180,
        ])->assertSessionHasErrors('article_id');

        $this->assertSame(2, ProcessRate::query()->count());
    }

    public function test_complete_edit_can_use_its_own_saved_quantity_but_not_exceed_it(): void
    {
        $this->createRuff();

        $this->post(route('complete.store'), $this->payload([
            'items' => [
                [
                    'article_id' => $this->article->id,
                    'color_id' => $this->color->id,
                    'size_32' => 10 / 12,
                ],
            ],
        ]))->assertSessionHasNoErrors();

        $completeEntry = ProductionEntry::query()->where('process_id', $this->complete->id)->firstOrFail();

        $this->put(route('complete.update', $completeEntry), $this->payload([
            'items' => [
                [
                    'article_id' => $this->article->id,
                    'color_id' => $this->color->id,
                    'size_32' => 25 / 12,
                ],
            ],
        ]))->assertSessionHasErrors('items');

        $this->put(route('complete.update', $completeEntry), $this->payload([
            'items' => [
                [
                    'article_id' => $this->article->id,
                    'color_id' => $this->color->id,
                    'size_32' => 2,
                ],
            ],
        ]))->assertSessionHasNoErrors();

        $this->assertSame(24, $completeEntry->fresh()->total_qty);
        $this->assertSame('4800.00', $completeEntry->fresh()->total_amount);
    }

    public function test_payment_update_and_delete_keep_the_ledger_in_sync(): void
    {
        $this->createRuff();

        $this->post(route('payments.store'), [
            'employee_id' => $this->employee->id,
            'payment_date' => now()->format('Y-m-d'),
            'amount' => 1000,
            'notes' => 'First payment',
        ])->assertSessionHasNoErrors();

        $payment = \App\Models\CashPayment::query()->firstOrFail();

        $this->put(route('payments.update', $payment), [
            'employee_id' => $this->employee->id,
            'payment_date' => now()->format('Y-m-d'),
            'amount' => 500,
            'notes' => 'Corrected payment',
        ])->assertSessionHasNoErrors();

        $this->assertSame(500.0, (float) EmployeeLedger::query()->debit()->sum('amount'));
        $this->assertSame('500.00', $payment->fresh()->amount);

        $otherEmployee = Employee::factory()->create();

        $this->put(route('payments.update', $payment), [
            'employee_id' => $otherEmployee->id,
            'payment_date' => now()->format('Y-m-d'),
            'amount' => 500,
            'notes' => 'Moved to another employee',
        ])->assertSessionHasNoErrors();

        $this->assertSame($otherEmployee->id, EmployeeLedger::query()->debit()->firstOrFail()->employee_id);
        $this->assertSame(500.0, (float) EmployeeLedger::query()->debit()->sum('amount'));

        $this->delete(route('payments.destroy', $payment))->assertSessionHasNoErrors();

        $this->assertSame(0, EmployeeLedger::query()->debit()->count());
        $this->assertSame(2640.0, (float) EmployeeLedger::query()->credit()->sum('amount'));
    }

    public function test_rates_are_preserved_when_the_article_is_unchanged(): void
    {
        $ruffEntry = $this->createRuff();

        ProcessRate::query()
            ->where('article_id', $this->article->id)
            ->where('process_id', $this->ruff->id)
            ->update(['rate_std' => 200, 'rate_plus' => 240]);

        $this->put(route('ruff.update', $ruffEntry), $this->payload([
            'items' => [
                [
                    'item_id' => $ruffEntry->items()->first()->id,
                    'article_id' => $this->article->id,
                    'color_id' => $this->color->id,
                    'size_32' => 10 / 12,
                ],
            ],
        ]))->assertSessionHasNoErrors();

        $ruffEntry->refresh()->load('items');

        $this->assertSame('100.00', $ruffEntry->items->first()->rate_std);
        $this->assertSame('1000.00', $ruffEntry->total_amount);

        $otherArticle = Article::factory()->create();
        ProcessRate::create([
            'article_id' => $otherArticle->id,
            'process_id' => $this->ruff->id,
            'rate_std' => 300,
            'rate_plus' => 360,
        ]);

        $this->put(route('ruff.update', $ruffEntry), $this->payload([
            'items' => [
                [
                    'item_id' => $ruffEntry->items()->first()->id,
                    'article_id' => $otherArticle->id,
                    'color_id' => $this->color->id,
                    'size_32' => 10 / 12,
                ],
            ],
        ]))->assertSessionHasNoErrors();

        $ruffEntry->refresh()->load('items');

        $this->assertSame('300.00', $ruffEntry->items->first()->rate_std);
        $this->assertSame('3000.00', $ruffEntry->total_amount);
    }

    public function test_ruff_entry_can_be_deleted_when_no_completion_depends_on_it(): void
    {
        $ruffEntry = $this->createRuff();

        $this->delete(route('ruff.destroy', $ruffEntry))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('production_entries', ['id' => $ruffEntry->id]);
        $this->assertSame(0, EmployeeLedger::query()->count());
    }

    public function test_duplicate_article_and_color_rows_are_rejected_by_the_server(): void
    {
        $item = [
            'article_id' => $this->article->id,
            'color_id' => $this->color->id,
            'size_32' => 5 / 12,
        ];

        $this->post(route('ruff.store'), $this->payload([
            'items' => [$item, $item],
        ]))->assertSessionHasErrors(['items.1.article_id']);

        $this->assertSame(0, ProductionEntry::query()->count());
    }

    public function test_edit_form_keeps_saved_rates_after_a_validation_error(): void
    {
        $ruffEntry = $this->createRuff();

        ProcessRate::query()
            ->where('article_id', $this->article->id)
            ->where('process_id', $this->ruff->id)
            ->update(['rate_std' => 200, 'rate_plus' => 240]);

        $this->from(route('ruff.edit', $ruffEntry))
            ->put(route('ruff.update', $ruffEntry), $this->payload([
                'employee_id' => 999999,
                'items' => [
                    [
                        'item_id' => $ruffEntry->items()->first()->id,
                        'article_id' => $this->article->id,
                        'color_id' => $this->color->id,
                        'size_32' => 10 / 12,
                    ],
                ],
            ]))
            ->assertSessionHasErrors('employee_id');

        $this->get(route('ruff.edit', $ruffEntry))
            ->assertOk()
            ->assertSee('data-rate-std="100"', false)
            ->assertSee('data-rate-plus="120"', false)
            ->assertSee('data-original-article="'.$this->article->id.'"', false);
    }

    public function test_payment_edit_summary_excludes_the_payment_being_edited(): void
    {
        $this->createRuff();

        $this->post(route('payments.store'), [
            'employee_id' => $this->employee->id,
            'payment_date' => now()->format('Y-m-d'),
            'amount' => 1000,
        ])->assertSessionHasNoErrors();

        $payment = \App\Models\CashPayment::query()->firstOrFail();

        $this->get(route('payments.edit', $payment))
            ->assertOk()
            ->assertSee('"balance":2640', false)
            ->assertSee('"designation":"'.$this->employee->designation.'"', false);
    }

    public function test_ruff_edit_updates_the_ledger_employee_and_date(): void
    {
        $ruffEntry = $this->createRuff();
        $otherEmployee = Employee::factory()->create();
        $newDate = now()->subDay()->format('Y-m-d');

        $this->put(route('ruff.update', $ruffEntry), $this->payload([
            'employee_id' => $otherEmployee->id,
            'entry_date' => $newDate,
            'items' => [
                [
                    'item_id' => $ruffEntry->items()->first()->id,
                    'article_id' => $this->article->id,
                    'color_id' => $this->color->id,
                    'size_32' => 10 / 12,
                ],
            ],
        ]))->assertSessionHasNoErrors();

        $ledger = EmployeeLedger::query()
            ->where('reference_type', ProductionEntry::class)
            ->where('reference_id', $ruffEntry->id)
            ->firstOrFail();

        $this->assertSame($otherEmployee->id, $ledger->employee_id);
        $this->assertSame($newDate, $ledger->entry_date->format('Y-m-d'));
        $this->assertSame('1000.00', $ledger->amount);
        $this->assertSame(0, EmployeeLedger::query()->where('employee_id', $this->employee->id)->count());
    }

    public function test_complete_entry_can_be_deleted_and_remaining_is_restored(): void
    {
        $this->createRuff();

        $this->post(route('complete.store'), $this->payload([
            'items' => [
                [
                    'article_id' => $this->article->id,
                    'color_id' => $this->color->id,
                    'size_32' => 10 / 12,
                ],
            ],
        ]))->assertSessionHasNoErrors();

        $completeEntry = ProductionEntry::query()->where('process_id', $this->complete->id)->firstOrFail();
        $key = $this->article->id.'-'.$this->color->id;

        $this->assertSame(14, app(InventoryService::class)->matrix()[$key]['remaining']['32']);

        $this->delete(route('complete.destroy', $completeEntry))->assertSessionHas('success');

        $this->assertDatabaseMissing('production_entries', ['id' => $completeEntry->id]);
        $this->assertSame(0, EmployeeLedger::query()
            ->where('reference_type', ProductionEntry::class)
            ->where('reference_id', $completeEntry->id)
            ->count());
        $this->assertSame(24, app(InventoryService::class)->matrix()[$key]['remaining']['32']);
        $this->assertSame(2640.0, (float) EmployeeLedger::query()->credit()->sum('amount'));
    }

    public function test_rate_master_rejects_duplicate_on_update(): void
    {
        $rate = ProcessRate::query()
            ->where('process_id', $this->ruff->id)
            ->firstOrFail();

        $otherArticle = Article::factory()->create();
        ProcessRate::create([
            'article_id' => $otherArticle->id,
            'process_id' => $this->ruff->id,
            'rate_std' => 300,
            'rate_plus' => 360,
        ]);

        $this->put(route('rates.update', $rate), [
            'article_id' => $otherArticle->id,
            'process_id' => $this->ruff->id,
            'rate_std' => 1,
            'rate_plus' => 2,
        ])->assertSessionHasErrors('article_id');

        $this->assertSame('100.00', $rate->fresh()->rate_std);
    }

    public function test_master_records_with_production_cannot_be_deleted(): void
    {
        $this->createRuff();

        $this->delete(route('employees.destroy', $this->employee))->assertSessionHas('error');
        $this->delete(route('articles.destroy', $this->article))->assertSessionHas('error');
        $this->delete(route('colors.destroy', $this->color))->assertSessionHas('error');

        $this->assertDatabaseHas('employees', ['id' => $this->employee->id]);
        $this->assertDatabaseHas('articles', ['id' => $this->article->id]);
        $this->assertDatabaseHas('colors', ['id' => $this->color->id]);
    }

    public function test_inventory_receives_stock_from_complete_production(): void
    {
        $this->createRuff();

        $this->post(route('complete.store'), $this->payload([
            'items' => [
                [
                    'article_id' => $this->article->id,
                    'color_id' => $this->color->id,
                    'size_32' => 10 / 12,
                    'size_44' => 2,
                ],
            ],
        ]))->assertSessionHasNoErrors();

        $response = $this->get(route('inventory.index'));

        $response->assertOk();
        $response->assertSee($this->article->name);
        $response->assertSee($this->color->name);
        $response->assertSee('12 pcs');
        $response->assertSee('CMP-00001');

        $rows = $response->viewData('stockRows');
        $this->assertCount(1, $rows);
        $this->assertSame(10, $rows->first()['complete']['32']);
        $this->assertSame(2, $rows->first()['complete']['44']);
        $this->assertSame(12, $rows->first()['complete_total']);
        $this->assertSame(2480.0, (float) $rows->first()['complete_value']);

        $summary = $response->viewData('stockSummary');
        $this->assertSame(12, $summary['pieces']);
        $this->assertSame(2480.0, (float) $summary['value']);
    }

    public function test_inventory_updates_when_a_complete_entry_changes_or_is_deleted(): void
    {
        $this->createRuff();

        $this->post(route('complete.store'), $this->payload([
            'items' => [
                [
                    'article_id' => $this->article->id,
                    'color_id' => $this->color->id,
                    'size_32' => 10 / 12,
                ],
            ],
        ]))->assertSessionHasNoErrors();

        $completeEntry = ProductionEntry::query()->where('process_id', $this->complete->id)->firstOrFail();
        $item = $completeEntry->items()->firstOrFail();

        $this->get(route('inventory.index'))
            ->assertViewHas('stockRows', fn ($rows) => $rows->sum('complete_total') === 10);

        $this->put(route('complete.update', $completeEntry), $this->payload([
            'items' => [
                [
                    'item_id' => $item->id,
                    'article_id' => $this->article->id,
                    'color_id' => $this->color->id,
                    'size_32' => 6 / 12,
                ],
            ],
        ]))->assertSessionHasNoErrors();

        $this->get(route('inventory.index'))
            ->assertViewHas('stockRows', fn ($rows) => $rows->sum('complete_total') === 6)
            ->assertViewHas('stockSummary', fn ($summary) => $summary['pieces'] === 6);

        $this->delete(route('complete.destroy', $completeEntry))->assertSessionHas('success');

        $this->get(route('inventory.index'))
            ->assertOk()
            ->assertSee('No finished stock yet')
            ->assertViewHas('stockRows', fn ($rows) => $rows->isEmpty())
            ->assertViewHas('stockSummary', fn ($summary) => $summary['pieces'] === 0);
    }

    public function test_inventory_search_filters_stock_rows(): void
    {
        $this->createRuff();

        $this->post(route('complete.store'), $this->payload([
            'items' => [
                [
                    'article_id' => $this->article->id,
                    'color_id' => $this->color->id,
                    'size_32' => 5 / 12,
                ],
            ],
        ]))->assertSessionHasNoErrors();

        $this->get(route('inventory.index', ['q' => $this->article->name]))
            ->assertOk()
            ->assertViewHas('stockRows', fn ($rows) => $rows->count() === 1);

        $this->get(route('inventory.index', ['q' => 'no-such-article']))
            ->assertOk()
            ->assertSee('No stock matches your search')
            ->assertViewHas('stockRows', fn ($rows) => $rows->isEmpty());
    }

    public function test_dashboard_shows_ruff_complete_and_inventory_together(): void
    {
        $this->createRuff();

        $this->post(route('complete.store'), $this->payload([
            'items' => [
                [
                    'article_id' => $this->article->id,
                    'color_id' => $this->color->id,
                    'size_32' => 10 / 12,
                ],
            ],
        ]))->assertSessionHasNoErrors();

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('In Inventory')
            ->assertSee('Inventory Stock')
            ->assertSee('Open Inventory')
            ->assertViewHas('stats', function (array $stats): bool {
                return $stats['ruff'] === 26
                    && $stats['complete'] === 10
                    && $stats['inventory'] === 10
                    && $stats['remaining'] === 16;
            })
            ->assertViewHas('stockRows', fn ($rows) => $rows->sum('complete_total') === 10);
    }
}
