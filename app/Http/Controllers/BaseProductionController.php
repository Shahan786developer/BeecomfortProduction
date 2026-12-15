<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProductionEntryRequest;
use App\Models\Article;
use App\Models\Color;
use App\Models\Employee;
use App\Models\Process;
use App\Models\ProcessRate;
use App\Models\ProductionEntry;
use App\Models\ProductionEntryItem;
use App\Services\InventoryService;
use App\Services\ProductionService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

abstract class BaseProductionController extends Controller
{
    protected string $processSlug;

    public function __construct(
        protected ProductionService $productionService,
        protected InventoryService $inventoryService,
    ) {
    }

    protected function process(): Process
    {
        return Process::query()->where('slug', $this->processSlug)->firstOrFail();
    }

    public function index(Request $request)
    {
        $process = $this->process();

        $query = ProductionEntry::query()
            ->with('employee')
            ->withCount('items')
            ->where('process_id', $process->id);

        $this->applyFilters($query, $request);

        $summary = [
            'entries' => (clone $query)->count(),
            'qty' => (int) (clone $query)->sum('total_qty'),
            'amount' => (float) (clone $query)->sum('total_amount'),
        ];

        $entries = $query
            ->orderByDesc('entry_date')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        return view('production.index', compact('process', 'entries', 'summary'));
    }

    public function create()
    {
        $process = $this->process();

        return view('production.create', $this->formData($process));
    }

    public function store(ProductionEntryRequest $request)
    {
        $process = $this->process();
        $entry = $this->productionService->create($process, $request->validated());

        return redirect()
            ->route($process->slug.'.index')
            ->with('success', "{$process->name} entry {$entry->voucher_no} saved successfully.");
    }

    public function edit(ProductionEntry $entry)
    {
        $process = $this->process();
        $this->ensureProcess($entry, $process);
        $entry->load('items');

        return view('production.edit', $this->formData($process, $entry));
    }

    public function update(ProductionEntryRequest $request, ProductionEntry $entry)
    {
        $process = $this->process();
        $this->ensureProcess($entry, $process);

        $this->productionService->update($entry, $request->validated());

        return redirect()
            ->route($process->slug.'.index')
            ->with('success', "Entry {$entry->voucher_no} updated successfully.");
    }

    public function destroy(ProductionEntry $entry)
    {
        $process = $this->process();
        $this->ensureProcess($entry, $process);

        try {
            $this->productionService->delete($entry);
        } catch (ValidationException $exception) {
            return back()->with('error', $exception->validator->errors()->first('delete'));
        }

        return redirect()
            ->route($process->slug.'.index')
            ->with('success', "Entry {$entry->voucher_no} deleted and the employee ledger was updated.");
    }

    protected function ensureProcess(ProductionEntry $entry, Process $process): void
    {
        abort_unless($entry->process_id === $process->id, 404);
    }

    protected function applyFilters($query, Request $request): void
    {
        $q = trim((string) $request->query('q', ''));

        $query->when($q !== '', function ($query) use ($q) {
            $query->where(function ($sub) use ($q) {
                $sub->where('voucher_no', 'like', "%{$q}%")
                    ->orWhereHas('employee', function ($employee) use ($q) {
                        $employee->where('name', 'like', "%{$q}%")
                            ->orWhere('cnic', 'like', "%{$q}%");
                    });
            });
        });

        $query->when($request->filled('from'), fn ($sub) => $sub->whereDate('entry_date', '>=', $request->query('from')));
        $query->when($request->filled('to'), fn ($sub) => $sub->whereDate('entry_date', '<=', $request->query('to')));
    }

    protected function formData(Process $process, ?ProductionEntry $entry = null): array
    {
        $entry?->loadMissing('items');
        $formItems = $this->buildFormItems($entry);

        $selectedEmployeeIds = collect([$entry?->employee_id, old('employee_id')])->filter()->all();
        $selectedArticleIds = collect($formItems)->pluck('article_id')->filter()->all();
        $selectedColorIds = collect($formItems)->pluck('color_id')->filter()->all();

        $employees = Employee::query()
            ->where(function ($query) use ($selectedEmployeeIds) {
                $query->where('is_active', true);
                if ($selectedEmployeeIds !== []) {
                    $query->orWhereIn('id', $selectedEmployeeIds);
                }
            })
            ->withSum(['ledgers as total_credit' => fn ($query) => $query->where('type', 'credit')], 'amount')
            ->withSum(['ledgers as total_debit' => fn ($query) => $query->where('type', 'debit')], 'amount')
            ->orderBy('name')
            ->get();

        $articles = Article::query()
            ->where(function ($query) use ($selectedArticleIds) {
                $query->where('is_active', true);
                if ($selectedArticleIds !== []) {
                    $query->orWhereIn('id', $selectedArticleIds);
                }
            })
            ->orderBy('name')
            ->get();

        $colors = Color::query()
            ->where(function ($query) use ($selectedColorIds) {
                $query->where('is_active', true);
                if ($selectedColorIds !== []) {
                    $query->orWhereIn('id', $selectedColorIds);
                }
            })
            ->orderBy('name')
            ->get();

        $rates = ProcessRate::query()
            ->where('process_id', $process->id)
            ->get()
            ->mapWithKeys(fn (ProcessRate $rate) => [
                (string) $rate->article_id => [
                    'std' => (float) $rate->rate_std,
                    'plus' => (float) $rate->rate_plus,
                ],
            ])
            ->all();

        $matrix = $this->inventoryService->matrix($entry?->id);
        $availability = $this->inventoryService->forJs($matrix);

        // When editing a Complete or Ruff entry, the matrix excludes it.
        // Add its own saved quantities back so the form shows the maximum
        // editable amount for that stage.
        if ($entry && in_array($process->slug, ['complete', 'ruff'], true)) {
            foreach ($entry->items as $item) {
                $articleKey = (string) $item->article_id;
                $colorKey = (string) $item->color_id;

                if (! isset($availability[$articleKey][$colorKey])) {
                    $availability[$articleKey][$colorKey] = [
                        'total' => 0,
                        'ruff_total' => 0,
                        'complete_total' => 0,
                        'cutting_total' => 0,
                        'sizes' => array_fill_keys(ProductionEntryItem::SIZES, 0),
                        'cutting_sizes' => array_fill_keys(ProductionEntryItem::SIZES, 0),
                    ];
                }

                foreach (ProductionEntryItem::SIZES as $size) {
                    $qty = (int) $item->{'size_'.$size};

                    if ($process->slug === 'ruff') {
                        $availability[$articleKey][$colorKey]['cutting_sizes'][$size] += $qty;
                        $availability[$articleKey][$colorKey]['cutting_total'] += $qty;
                    } else {
                        $availability[$articleKey][$colorKey]['sizes'][$size] += $qty;
                        $availability[$articleKey][$colorKey]['total'] += $qty;
                    }
                }
            }
        }

        $remainingByArticle = [];
        foreach ($matrix as $row) {
            $remainingByArticle[$row['article_id']] = ($remainingByArticle[$row['article_id']] ?? 0) + $row['remaining_total'];
        }

        $employeeData = $employees->mapWithKeys(fn (Employee $employee) => [
            (string) $employee->id => [
                'name' => $employee->name,
                'cnic' => $employee->cnic,
                'phone' => $employee->phone,
                'age' => $employee->age,
                'designation' => $employee->designation,
                'balance' => round((float) ($employee->total_credit ?? 0) - (float) ($employee->total_debit ?? 0), 2),
            ],
        ])->all();

        return [
            'process' => $process,
            'entry' => $entry,
            'formItems' => $formItems,
            'employees' => $employees,
            'articles' => $articles,
            'colors' => $colors,
            'rates' => $rates,
            'availability' => $availability,
            'remainingByArticle' => $remainingByArticle,
            'employeeData' => $employeeData,
            'isComplete' => $process->slug === 'complete',
            'isRuff' => $process->slug === 'ruff',
        ];
    }

    protected function buildFormItems(?ProductionEntry $entry): array
    {
        $oldItems = old('items');
        $existingItems = $entry?->items->keyBy('id') ?? collect();

        if (is_array($oldItems) && $oldItems !== []) {
            return collect($oldItems)->values()->map(function ($item) use ($existingItems) {
                $sizes = [];
                foreach (ProductionEntryItem::SIZES as $size) {
                    $sizes[$size] = max(0, (int) ($item['size_'.$size] ?? 0));
                }

                $itemId = $item['item_id'] ?? null;
                $existing = $itemId ? $existingItems->get((int) $itemId) : null;
                $articleId = $item['article_id'] ?? null;

                // Rates are not posted with the form. Keep the saved rates for
                // an unchanged article, and fall back to the rate master when
                // the user picked a different article before the error.
                $sameArticle = $existing && (string) $existing->article_id === (string) $articleId;

                return [
                    'item_id' => $itemId,
                    'article_id' => $articleId,
                    'color_id' => $item['color_id'] ?? null,
                    'original_article_id' => $existing?->article_id,
                    'rate_std' => $sameArticle ? (float) $existing->rate_std : 0,
                    'rate_plus' => $sameArticle ? (float) $existing->rate_plus : 0,
                    'sizes' => $sizes,
                ];
            })->all();
        }

        if ($entry) {
            return $entry->items->map(function (ProductionEntryItem $item) {
                $sizes = [];
                foreach (ProductionEntryItem::SIZES as $size) {
                    $sizes[$size] = (int) $item->{'size_'.$size};
                }

                return [
                    'item_id' => $item->id,
                    'article_id' => $item->article_id,
                    'color_id' => $item->color_id,
                    'original_article_id' => $item->article_id,
                    'rate_std' => (float) $item->rate_std,
                    'rate_plus' => (float) $item->rate_plus,
                    'sizes' => $sizes,
                ];
            })->values()->all();
        }

        return [[
            'item_id' => null,
            'article_id' => null,
            'color_id' => null,
            'original_article_id' => null,
            'rate_std' => 0,
            'rate_plus' => 0,
            'sizes' => array_fill_keys(ProductionEntryItem::SIZES, 0),
        ]];
    }
}
