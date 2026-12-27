<?php

namespace App\Http\Requests;

use App\Models\ProductionEntryItem;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class ProductionEntryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $rules = [
            'employee_id' => ['required', 'exists:employees,id'],
            'entry_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.item_id' => ['nullable', 'integer'],
            'items.*.article_id' => ['required', 'exists:articles,id'],
            'items.*.color_id' => ['required', 'exists:colors,id'],
            'items.*.rate_std' => ['nullable', 'numeric', 'min:0'],
            'items.*.rate_plus' => ['nullable', 'numeric', 'min:0'],
        ];

        foreach (ProductionEntryItem::SIZES as $size) {
            $rules['items.*.size_'.$size] = in_array($size, ProductionEntryItem::STD_SIZES, true)
                ? ['nullable', 'numeric', 'min:0', 'max:100000']
                : ['nullable', 'integer', 'min:0', 'max:100000'];
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'employee_id.required' => 'Select the employee who did this work.',
            'items.required' => 'Add at least one production item.',
            'items.min' => 'Add at least one production item.',
            'items.*.article_id.required' => 'Select an article for every row.',
            'items.*.color_id.required' => 'Select a color for every row.',
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $items = $this->input('items', []);
                $seen = [];

                foreach ($items as $index => $item) {
                    $total = 0;
                    foreach (ProductionEntryItem::SIZES as $size) {
                        $total += ProductionEntryItem::piecesFromInput($size, $item['size_'.$size] ?? 0);
                    }

                    if ($total <= 0) {
                        $validator->errors()->add(
                            "items.{$index}.size_32",
                            'Row '.((int) $index + 1).': enter quantity in at least one size.'
                        );
                    }

                    $key = ($item['article_id'] ?? '').'-'.($item['color_id'] ?? '');
                    if (isset($seen[$key])) {
                        $validator->errors()->add(
                            "items.{$index}.article_id",
                            'Row '.((int) $index + 1).': this article and color is already added.'
                        );
                    }
                    $seen[$key] = true;
                }
            },
        ];
    }
}
