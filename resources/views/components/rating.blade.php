@props(['average', 'count'])
{{-- "★ 4.8 (12 reviews)" – or "New" when nobody has reviewed yet. The numbers come from real review rows. --}}
@if ($count > 0)
    <span {{ $attributes }}><span class="text-amber-400">★</span> {{ number_format((float) $average, 1) }} <span class="text-mist">({{ $count }} {{ Str::plural('review', $count) }})</span></span>
@else
    <span {{ $attributes->merge(['class' => 'text-mist']) }}>New – no reviews yet</span>
@endif
