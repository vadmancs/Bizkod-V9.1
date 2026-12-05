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
            'max_adults' => ['required', 'integer', 'between:1,30'],
            'max_children' => ['required', 'integer', 'between:0,30'],
            'languages' => ['required', 'array', 'min:1'],
            'languages.*' => [Rule::in(config('marketplace.languages'))],
            'tags' => ['required', 'array', 'between:1,5'],
            'tags.*' => ['integer', 'exists:tags,id'],
            'stops' => ['nullable', 'array', 'max:12'],
            'stops.*' => ['integer', 'distinct', 'exists:points_of_interest,id'],
            // Planned minutes at each stop, keyed by place id (optional – used for the guide's agenda).
            'stop_minutes' => ['nullable', 'array', 'max:12'],
            'stop_minutes.*' => ['nullable', 'integer', 'between:5,600'],
            'included' => ['nullable', 'string', 'max:500'],
            'not_included' => ['nullable', 'string', 'max:500'],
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
        $data = $this->safe()->only(['title', 'description', 'city_id', 'type', 'duration_minutes', 'max_adults', 'max_children', 'languages', 'status', 'included', 'not_included']);
        $data['max_group_size'] = $data['max_adults'] + $data['max_children'];   // all paying places
        $data['price_cents'] = (int) round($this->validated('price') * 100);

        return $data;
    }
}
