<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\CashPayment;
use App\Models\Color;
use App\Models\Employee;
use App\Models\Process;
use App\Models\ProcessRate;
use App\Models\ProductionEntry;
use App\Services\PaymentService;
use App\Services\ProductionService;
use Database\Seeders\ProcessSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PageSmokeTest extends TestCase
{
    use RefreshDatabase;

    private Process $cutting;

    private Process $ruff;

    private Process $complete;

    private Process $packing;

    private Employee $employee;

    private Article $article;

    private Color $color;

    private ProductionEntry $cuttingEntry;

    private ProductionEntry $ruffEntry;

    private ProductionEntry $completeEntry;

    private ProductionEntry $packingEntry;

    private CashPayment $payment;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(ProcessSeeder::class);

        $this->cutting = Process::query()->where('slug', 'cutting')->firstOrFail();
        $this->ruff = Process::query()->where('slug', 'ruff')->firstOrFail();
        $this->complete = Process::query()->where('slug', 'complete')->firstOrFail();
        $this->packing = Process::query()->where('slug', 'packing')->firstOrFail();

        $this->employee = Employee::factory()->create();
        $this->article = Article::factory()->create();
        $this->color = Color::factory()->create();

        $rates = [
            [$this->cutting, 5, 6],
            [$this->ruff, 10, 12],
            [$this->complete, 20, 24],
            [$this->packing, 30, 36],
        ];

        foreach ($rates as [$process, $std, $plus]) {
            ProcessRate::create([
                'article_id' => $this->article->id,
                'process_id' => $process->id,
                'rate_std' => $std,
                'rate_plus' => $plus,
            ]);
        }

        $service = app(ProductionService::class);

        $this->cuttingEntry = $service->create($this->cutting, [
            'employee_id' => $this->employee->id,
            'entry_date' => now()->toDateString(),
            'notes' => 'Smoke test cutting',
            'items' => [
                [
                    'article_id' => $this->article->id,
                    'color_id' => $this->color->id,
                    'size_32' => 10 / 12,
                    'size_44' => 2,
                ],
            ],
        ]);

        $this->ruffEntry = $service->create($this->ruff, [
            'employee_id' => $this->employee->id,
            'entry_date' => now()->toDateString(),
            'notes' => 'Smoke test ruff',
            'items' => [
                [
                    'article_id' => $this->article->id,
                    'color_id' => $this->color->id,
                    'size_32' => 10 / 12,
                    'size_44' => 2,
                ],
            ],
        ]);

        $this->completeEntry = $service->create($this->complete, [
            'employee_id' => $this->employee->id,
            'entry_date' => now()->toDateString(),
            'notes' => 'Smoke test complete',
            'items' => [
                [
                    'article_id' => $this->article->id,
                    'color_id' => $this->color->id,
                    'size_32' => 5 / 12,
                ],
            ],
        ]);

        $this->packingEntry = $service->create($this->packing, [
            'employee_id' => $this->employee->id,
            'entry_date' => now()->toDateString(),
            'notes' => 'Smoke test packing',
            'items' => [
                [
                    'article_id' => $this->article->id,
                    'color_id' => $this->color->id,
                    'size_32' => 5 / 12,
                ],
            ],
        ]);

        $this->payment = app(PaymentService::class)->create([
            'employee_id' => $this->employee->id,
            'payment_date' => now()->toDateString(),
            'amount' => 500,
            'notes' => 'Smoke test payment',
        ]);
    }

    public function test_index_pages_render(): void
    {
        $urls = [
            route('dashboard'),
            route('employees.index'),
            route('articles.index'),
            route('colors.index'),
            route('rates.index'),
            route('cutting.index'),
            route('ruff.index'),
            route('complete.index'),
            route('packing.index'),
            route('damage.index'),
            route('inventory.index'),
            route('reports.weekly'),
            route('reports.cross-check'),
            route('payments.index'),
            route('ledgers.index'),
        ];

        foreach ($urls as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_create_pages_render(): void
    {
        $urls = [
            route('employees.create'),
            route('articles.create'),
            route('colors.create'),
            route('rates.create'),
            route('cutting.create'),
            route('ruff.create'),
            route('complete.create'),
            route('packing.create'),
            route('damage.create'),
            route('payments.create'),
        ];

        foreach ($urls as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_edit_and_show_pages_render(): void
    {
        $urls = [
            route('employees.edit', $this->employee),
            route('articles.edit', $this->article),
            route('colors.edit', $this->color),
            route('rates.edit', ProcessRate::query()->firstOrFail()),
            route('cutting.edit', $this->cuttingEntry),
            route('ruff.edit', $this->ruffEntry),
            route('complete.edit', $this->completeEntry),
            route('packing.edit', $this->packingEntry),
            route('payments.edit', $this->payment),
            route('payments.show', $this->payment),
            route('ledgers.show', $this->employee),
        ];

        foreach ($urls as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_print_pages_render(): void
    {
        $urls = [
            route('cutting.print', $this->cuttingEntry),
            route('ruff.print', $this->ruffEntry),
            route('complete.print', $this->completeEntry),
            route('packing.print', $this->packingEntry),
            route('reports.weekly.print'),
            route('reports.cross-check.print'),
            route('payments.print', $this->payment),
        ];

        foreach ($urls as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_navigation_lists_new_modules_and_payment_shortcut(): void
    {
        $dashboard = $this->get(route('dashboard'))->assertOk();

        $dashboard->assertSee('Packing Production');
        $dashboard->assertSee('Damage Products');
        $dashboard->assertSee('Weekly Report');
        $dashboard->assertSee('Cross-Check Report');
        $dashboard->assertSee('Cash Payment');
        $dashboard->assertSee('topbar-pay-shortcut', false);

        foreach ([
            route('cutting.index'),
            route('ruff.index'),
            route('complete.index'),
            route('packing.index'),
            route('damage.index'),
            route('reports.weekly'),
            route('reports.cross-check'),
            route('payments.create'),
        ] as $url) {
            $dashboard->assertSee('href="'.$url.'"', false);
        }

        // The payment voucher index has a print shortcut for each row.
        $payments = $this->get(route('payments.index'))->assertOk();
        $payments->assertSee(route('payments.print', $this->payment), false);

        // Every production index lists the per-entry Print action.
        foreach ([
            ['cutting', $this->cuttingEntry],
            ['ruff', $this->ruffEntry],
            ['complete', $this->completeEntry],
            ['packing', $this->packingEntry],
        ] as [$slug, $entry]) {
            $this->get(route($slug.'.index'))
                ->assertOk()
                ->assertSee($entry->voucher_no)
                ->assertSee(route($slug.'.print', $entry), false);
        }
    }

    public function test_inventory_and_cross_check_reflect_packing_stock(): void
    {
        // 5 completed std pcs, all 5 packed -> zero remaining stock.
        $this->get(route('inventory.index'))
            ->assertOk()
            ->assertSee('No finished stock yet');

        $this->get(route('reports.cross-check'))
            ->assertOk()
            ->assertViewHas('totals', function (array $totals): bool {
                return $totals['complete'] === 5   // 5 std pcs completed
                    && $totals['packing'] === 5
                    && $totals['damage'] === 0
                    && $totals['balance'] === 0;
            });

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Packing')
            ->assertViewHas('stats', function (array $stats): bool {
                return $stats['complete'] === 5
                    && $stats['packing'] === 5
                    && $stats['damage'] === 0
                    && $stats['inventory'] === 0;
            });
    }
}
