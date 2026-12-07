<?php

namespace App\Http\Requests;

use App\Models\ProcessRate;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class ProcessRateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'article_id' => ['required', 'exists:articles,id'],
            'process_id' => ['required', 'exists:processes,id'],
            'rate_std' => ['required', 'numeric', 'min:0.01', 'max:999999'],
            'rate_plus' => ['required', 'numeric', 'min:0.01', 'max:999999'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $query = ProcessRate::query()
                    ->where('article_id', $this->input('article_id'))
                    ->where('process_id', $this->input('process_id'));

                $rate = $this->route('rate');
                if ($rate) {
                    $query->whereKeyNot($rate->id);
                }

                if ($query->exists()) {
                    $validator->errors()->add(
                        'article_id',
                        'A rate for this article and process already exists. Edit the existing rate instead.'
                    );
                }
            },
        ];
    }
}
