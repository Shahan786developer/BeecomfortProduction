<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ArticleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $article = $this->route('article');

        return [
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('articles', 'name')->ignore($article?->id),
            ],
            'code' => [
                'nullable',
                'string',
                'max:30',
                Rule::unique('articles', 'code')->ignore($article?->id),
            ],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}
