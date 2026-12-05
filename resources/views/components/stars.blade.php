@props(['rating'])
{{-- Five stars, $rating of them filled. --}}
<span {{ $attributes->merge(['class' => 'font-bold text-amber-400']) }} role="img" aria-label="{{ $rating }} of 5 stars">{{ str_repeat('★', (int) $rating) }}<span class="text-mist/40">{{ str_repeat('★', 5 - (int) $rating) }}</span></span>
