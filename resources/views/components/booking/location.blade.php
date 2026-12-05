{{-- Sends one GPS point with a button press. The script in trip.js fills lat/lng from the device. --}}
<input type="hidden" name="lat">
<input type="hidden" name="lng">
@if (config('booking.demo_mode'))
    <label class="block text-xs text-stone-500">
        Demo position
        <select name="demo_location" class="input mt-1">
            <option value="meeting">At the meeting point (30 m away)</option>
            <option value="far">Somewhere else (2 km away)</option>
            <option value="none">Do not share a location</option>
            <option value="">Use this device's real location</option>
        </select>
    </label>
@endif
