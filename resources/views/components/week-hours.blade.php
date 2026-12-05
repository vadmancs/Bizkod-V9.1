@props(['hours', 'action', 'button' => 'Save hours'])
{{-- Seven rows of "from – to". An empty row means: not on that day. --}}
<form method="POST" action="{{ $action }}" class="space-y-2">
    @csrf @method('PUT')
    @foreach ([1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday', 7 => 'Sunday'] as $weekday => $name)
        <div class="flex flex-wrap items-center gap-2 text-sm">
            <span class="w-full font-semibold sm:w-24 sm:shrink-0">{{ $name }}</span>
            <input class="input min-w-0 flex-1" type="time" name="days[{{ $weekday }}][starts]" value="{{ old("days.$weekday.starts", $hours[$weekday]->starts ?? '') }}" aria-label="{{ $name }} from">
            <span>–</span>
            <input class="input min-w-0 flex-1" type="time" name="days[{{ $weekday }}][ends]" value="{{ old("days.$weekday.ends", $hours[$weekday]->ends ?? '') }}" aria-label="{{ $name }} until">
        </div>
    @endforeach
    <p class="text-xs text-mist">Leave a day empty if you are not available.</p>
    <button class="btn btn-primary">{{ $button }}</button>
</form>
