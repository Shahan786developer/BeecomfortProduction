<?php

namespace App\Http\Controllers;

use App\Http\Requests\DamageEntryRequest;
use App\Models\Article;
use App\Models\Color;
use App\Models\DamageEntry;
use App\Models\DamageEntryItem;
use App\Models\Employee;
use App\Models\ProductionEntryItem;
use App\Services\DamageService;
use App\Services\InventoryService;
use Illuminate\Http\Request;

class DamageController extends Controller
{
    public function __construct(
        private DamageService $damageService,
        private InventoryService $inventoryService,
    ) {
    }

    public function index(Request $request)
    {
        $dateFilter = resolve_date_filter($request);

        $query = DamageEntry::query()->with('employee')->withCount('items');

        $q = trim((string) $request->query('q', ''));
        $query->when($q !== '', function ($query) use ($q) {
            $query->where(function ($sub) use ($q) {
                $sub->where('voucher_no', 'like', "%{$q}%")
                    ->orWhereHas('employee', function ($employee) use ($q) {
                        $employee->where('name', 'like', "%{$q}%")->orWhere('cnic', 'like', "%{$q}%");
                    });
            });
        });

        apply_date_filter($query, 'entry_date', $dateFilter['from'], $dateFilter['to']);

        $summary = [
            'entries' => (clone $query)->count(),
            'qty' => (int) (clone $query)->sum('total_qty'),
        ];

        $entries = $query
            ->orderByDesc('entry_date')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        return view('damage.index', [
            'entries' => $entries,
            'summary' => $summary,
            'q' => $q,
            'from' => $dateFilter['from'],
            'to' => $dateFilter['to'],
            'all' => $dateFilter['all'],
            'isDefaultRange' => $dateFilter['is_default'],
        ]);
    }

    public function create()
    {
        return view('damage.create', $this->formData());
    }

    public function store(DamageEntryRequest $request)
    {
        $entry = $this->damageService->create($request->validated());

        return redirect()
            ->route('damage.index')
            ->with('success', "Damage entry {$entry->voucher_no} saved successfully.");
    }

    public function edit(DamageEntry $damage)
    {
        $damage->load('items');

        return view('damage.edit', $this->formData($damage));
    }

    public function update(DamageEntryRequest $request, DamageEntry $damage)
    {
        $this->damageService->update($damage, $request->validated());

        return redirect()
            ->route('damage.index')
            ->with('success', "Damage entry {$damage->voucher_no} updated successfully.");
    }

    public function destroy(DamageEntry $damage)
    {
        $this->damageService->delete($damage);

        return redirect()
            ->route('damage.index')
            ->with('success', "Damage entry {$damage->voucher_no} deleted successfully.");
    }

    private function formData(?DamageEntry $entry = null): array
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

        // Exclude this damage entry while editing so its own saved quantity
        // is counted as available back again.
        $availability = $this->inventoryService->forJs(
            $this->inventoryService->matrix(null, $entry?->id)
        );

        return [
            'entry' => $entry,
            'formItems' => $formItems,
            'employees' => $employees,
            'articles' => $articles,
            'colors' => $colors,
            'availability' => $availability,
        ];
    }

    private function buildFormItems(?DamageEntry $entry): array
    {
        $oldItems = old('items');

        if (is_array($oldItems) && $oldItems !== []) {
            return collect($oldItems)->values()->map(function ($item) {
                $sizes = [];
                foreach (ProductionEntryItem::SIZES as $size) {
                    $value = $item['size_'.$size] ?? 0;
                    $sizes[$size] = is_numeric($value) ? max(0, (float) $value) : 0;
                }

                return [
                    'item_id' => $item['item_id'] ?? null,
                    'article_id' => $item['article_id'] ?? null,
                    'color_id' => $item['color_id'] ?? null,
                    'sizes' => $sizes,
                ];
            })->all();
        }

        if ($entry) {
            return $entry->items->map(function (DamageEntryItem $item) {
                $sizes = [];
                foreach (ProductionEntryItem::SIZES as $size) {
                    $sizes[$size] = ProductionEntryItem::inputFromPieces($size, (int) $item->{'size_'.$size});
                }

                return [
                    'item_id' => $item->id,
                    'article_id' => $item->article_id,
                    'color_id' => $item->color_id,
                    'sizes' => $sizes,
                ];
            })->values()->all();
        }

        return [[
            'item_id' => null,
            'article_id' => null,
            'color_id' => null,
            'sizes' => array_fill_keys(ProductionEntryItem::SIZES, 0),
        ]];
    }
}
