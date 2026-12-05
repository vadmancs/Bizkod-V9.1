<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DiscoverRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        // "%" and "_" are wildcards in SQL LIKE; remove them from the search text.
        if (is_string($this->q)) {
            $this->merge(['q' => trim(str_replace(['%', '_'], ' ', $this->q))]);
        }
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'show' => ['nullable', Rule::in(['tours', 'guides', 'places'])],
            'page' => ['nullable', 'integer', 'between:1,1000'],
            'q' => ['nullable', 'string', 'max:80'],
            'countries' => ['nullable', 'array', 'max:20'],
            'countries.*' => ['integer'],
            'cities' => ['nullable', 'array', 'max:30'],
            'cities.*' => ['integer'],
            'tags' => ['nullable', 'array', 'max:20'],
            'tags.*' => ['integer'],
            'type' => ['nullable', Rule::in(['private', 'group'])],
            'max_price' => ['nullable', 'integer', 'between:1,10000'],
            'max_hours' => ['nullable', 'integer', 'between:1,24'],
            'language' => ['nullable', Rule::in(config('marketplace.languages'))],
            'verified' => ['nullable', 'boolean'],
            'date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:today'],
        ];
    }
}
