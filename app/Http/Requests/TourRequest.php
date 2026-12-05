<?php

namespace App\Http\Requests;

use App\Enums\TourType;
use App\Models\Tour;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TourRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Checked before validation, so a stranger learns nothing about the form.
        $tour = $this->route('tour');

        return $tour
            ? $this->user()->can('update', $tour)
            : $this->user()->can('create', Tour::class);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:120'],
            'description' => ['required', 'string', 'max:3000'],
            'city_id' => ['required', 'integer', 'exists:cities,id'],
            'type' => ['required', Rule::enum(TourType::class)],
            'duration_minutes' => ['required', 'integer', 'between:30,720'],
            'price' => ['required', 'numeric', 'between:1,5000'],
            'max_group_size' => ['required', 'integer', 'between:1,30'],
            'languages' => ['required', 'array', 'min:1'],
            'languages.*' => [Rule::in(config('marketplace.languages'))],
            'tags' => ['required', 'array', 'between:1,5'],
            'tags.*' => ['integer', 'exists:tags,id'],
            'stops' => ['nullable', 'array', 'max:12'],
            'stops.*' => ['integer', 'exists:points_of_interest,id'],
            'status' => ['required', Rule::in(['draft', 'published'])],
        ];
    }

    /**
     * The columns of the tours table, with the price converted to cents.
     *
     * @return array<string, mixed>
     */
    public function tourAttributes(): array
    {
        $data = $this->safe()->only(['title', 'description', 'city_id', 'type', 'duration_minutes', 'max_group_size', 'languages', 'status']);
        $data['price_cents'] = (int) round($this->validated('price') * 100);

        return $data;
    }
}
