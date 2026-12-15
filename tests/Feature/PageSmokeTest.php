<?php

namespace Tests\Feature;

use App\Http\Controllers\CuttingProductionController;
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

    private Process $ruff;

    private Process $complete;

    private Employee $employee;

    private Article $article;

    private Color $color;

    private ProductionEntry $ruffEntry;

    private ProductionEntry $completeEntry;

    private CashPayment $payment;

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
            'rate_std' => 10,
            'rate_plus' => 12,
        ]);

        ProcessRate::create([
            'article_id' => $this->article->id,
            'process_id' => $this->complete->id,
            'rate_std' => 20,
            'rate_plus' => 24,
        ]);

        $service = app(ProductionService::class);

        $this->ruffEntry = $service->create($this->ruff, [
            'employee_id' => $this->employee->id,
            'entry_date' => now()->toDateString(),
            'notes' => 'Smoke test ruff',
            'items' => [
                [
                    'article_id' => $this->article->id,
                    'color_id' => $this->color->id,
                    'size_32' => 10,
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
                    'size_32' => 5,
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
            route('ruff.index'),
            route('complete.index'),
            route('inventory.index'),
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
            route('ruff.create'),
            route('complete.create'),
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
            route('ruff.edit', $this->ruffEntry),
            route('complete.edit', $this->completeEntry),
            route('payments.edit', $this->payment),
            route('payments.show', $this->payment),
            route('ledgers.show', $this->employee),
        ];

        foreach ($urls as $url) {
            $this->get($url)->assertOk();
        }
    }
}
