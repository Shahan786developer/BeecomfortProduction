<?php

namespace Tests\Feature\Concerns;

use App\Models\Article;
use App\Models\Color;
use App\Models\Employee;
use App\Models\Process;
use App\Models\ProcessRate;
use App\Models\ProductionEntry;
use App\Services\InventoryService;
use App\Services\ProductionService;
use Database\Seeders\ProcessSeeder;

trait BuildsProductionData
{
    protected Employee $employee;

    protected Article $article;

    protected Color $color;

    /** @var array<string, Process> */
    protected array $processes = [];

    /**
     * @var array<string, array{std: float|int, plus: float|int}>
     */
    protected array $rateTable = [
        'cutting' => ['std' => 10, 'plus' => 12],
        'ruff' => ['std' => 100, 'plus' => 120],
        'complete' => ['std' => 200, 'plus' => 240],
        'packing' => ['std' => 50, 'plus' => 60],
    ];

    protected function setUpProductionData(): void
    {
        $this->seed(ProcessSeeder::class);

        foreach (['cutting', 'ruff', 'complete', 'packing'] as $slug) {
            $this->processes[$slug] = Process::query()->where('slug', $slug)->firstOrFail();
        }

        $this->employee = Employee::factory()->create();
        $this->article = Article::factory()->create();
        $this->color = Color::factory()->create();

        foreach ($this->rateTable as $slug => $rate) {
            ProcessRate::create([
                'article_id' => $this->article->id,
                'process_id' => $this->processes[$slug]->id,
                'rate_std' => $rate['std'],
                'rate_plus' => $rate['plus'],
            ]);
        }
    }

    protected function productionPayload(
        array $sizes,
        ?Employee $employee = null,
        ?string $date = null,
        array $itemOverrides = []
    ): array {
        $employee ??= $this->employee;

        return [
            'employee_id' => $employee->id,
            'entry_date' => $date ?? now()->toDateString(),
            'notes' => 'Test production',
            'items' => [
                array_merge([
                    'article_id' => $this->article->id,
                    'color_id' => $this->color->id,
                ], $sizes, $itemOverrides),
            ],
        ];
    }

    protected function damagePayload(
        array $sizes,
        ?Employee $employee = null,
        ?string $date = null,
        array $itemOverrides = []
    ): array {
        $employee ??= $this->employee;

        return [
            'employee_id' => $employee->id,
            'entry_date' => $date ?? now()->toDateString(),
            'notes' => 'Test damage',
            'items' => [
                array_merge([
                    'article_id' => $this->article->id,
                    'color_id' => $this->color->id,
                ], $sizes, $itemOverrides),
            ],
        ];
    }

    /**
     * Create a production entry through the HTTP endpoint (covers
     * controller, form request and service layers).
     */
    protected function postProduction(
        string $slug,
        array $sizes,
        ?Employee $employee = null,
        ?string $date = null,
        array $itemOverrides = []
    ): ProductionEntry {
        $this->post(
            route($slug.'.store'),
            $this->productionPayload($sizes, $employee, $date, $itemOverrides)
        )->assertSessionHasNoErrors();

        return ProductionEntry::query()
            ->where('process_id', $this->processes[$slug]->id)
            ->latest('id')
            ->firstOrFail();
    }

    /**
     * Create a production entry directly through the service (fast setup for
     * report tests).
     */
    protected function makeProduction(
        string $slug,
        array $sizes,
        ?Employee $employee = null,
        ?string $date = null,
        array $itemOverrides = []
    ): ProductionEntry {
        return app(ProductionService::class)->create(
            $this->processes[$slug],
            $this->productionPayload($sizes, $employee, $date, $itemOverrides)
        );
    }

    protected function matrix(): array
    {
        return app(InventoryService::class)->matrix();
    }

    protected function totals(): array
    {
        return app(InventoryService::class)->totals();
    }

    protected function rowKey(?Article $article = null, ?Color $color = null): string
    {
        return ($article ?? $this->article)->id.'-'.($color ?? $this->color)->id;
    }
}
