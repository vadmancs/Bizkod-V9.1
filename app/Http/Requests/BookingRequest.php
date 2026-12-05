<?php

namespace App\Http\Requests;

use App\Models\TourSlot;
use Carbon\CarbonInterface;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;

/** Used for both the price summary page and the final "book and pay" step. */
class BookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('book', $this->route('tour'));
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'people' => ['required', 'integer', 'between:1,30'],
            'tour_slot_id' => ['nullable', 'integer'],
            'date' => ['nullable', 'date_format:Y-m-d'],
            'time' => ['nullable', 'date_format:H:i'],
            'note' => ['nullable', 'string', 'max:500'],
        ];
    }

    /** The chosen date of a group tour – only if it really belongs to this tour. */
    public function slot(): ?TourSlot
    {
        $id = $this->validated('tour_slot_id');

        return $id ? $this->route('tour')->slots()->find($id) : null;
    }

    /** The chosen start of a private tour. */
    public function startsAt(): ?CarbonInterface
    {
        $date = $this->validated('date');
        $time = $this->validated('time');

        return $date && $time ? Carbon::createFromFormat('Y-m-d H:i', "{$date} {$time}") : null;
    }
}
