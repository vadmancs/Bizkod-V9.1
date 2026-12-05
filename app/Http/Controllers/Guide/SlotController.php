<?php

namespace App\Http\Controllers\Guide;

use App\Http\Controllers\Controller;
use App\Models\Tour;
use App\Models\TourSlot;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/** Start times of a group tour. */
class SlotController extends Controller
{
    public function store(Request $request, Tour $tour): RedirectResponse
    {
        Gate::authorize('update', $tour);

        $data = $request->validate([
            'starts_at' => ['required', 'date', 'after:now'],
            'capacity' => ['required', 'integer', 'between:1,'.$tour->max_group_size],
        ]);

        $tour->slots()->create($data);

        return back()->with('status', 'Date added.');
    }

    public function destroy(Tour $tour, TourSlot $slot): RedirectResponse
    {
        Gate::authorize('update', $tour);

        // The route uses scoped bindings, so the slot always belongs to this tour.
        if ($slot->booked > 0) {
            return back()->withErrors(['booking' => 'This date already has bookings and cannot be removed.']);
        }

        $slot->delete();

        return back()->with('status', 'Date removed.');
    }
}
