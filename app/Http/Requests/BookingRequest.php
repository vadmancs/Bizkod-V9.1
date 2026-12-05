<?php

namespace App\Http\Requests;

use App\Models\TourSlot;
use App\Support\Party;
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
            'adults' => ['required', 'integer', 'between:1,30'],
            'children' => ['nullable', 'integer', 'between:0,30'],
            'babies' => ['nullable', 'integer', 'between:0,'.config('booking.max_babies')],
            'tour_slot_id' => ['nullable', 'integer'],
            'date' => ['nullable', 'date_format:Y-m-d'],
            'time' => ['nullable', 'date_format:H:i'],
            'note' => ['nullable', 'string', 'max:500'],
        ];
    }

    /** Who comes. The tour's own limits are checked by BookingService. */
    public function party(): Party
    {
        return new Party((int) $this->validated('adults'), (int) $this->validated('children'), (int) $this->validated('babies'));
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
