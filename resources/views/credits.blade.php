<x-layout title="Photo credits">
    <h1 class="mb-1 text-2xl font-extrabold tracking-tight">Photo credits</h1>
    <p class="mb-5 max-w-4xl text-mist">
        The photos of towns and places come from <a class="link" href="https://commons.wikimedia.org" target="_blank" rel="noopener noreferrer">Wikimedia Commons</a>.
        Each one is free to use under the licence named next to it. We cropped the pictures and made them smaller; nothing else was changed.
        Thank you to the photographers. The names of the towns and places link to our pages; “original” opens the picture on Wikimedia Commons.
    </p>
    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-4">
        @forelse ($credits as $path => $credit)
            <article class="card flex min-w-0 gap-3 p-3 text-sm">
                <img class="h-16 w-24 shrink-0 rounded-lg object-cover" src="{{ asset($path) }}" alt="" loading="lazy">
                <div class="min-w-0">
                    <p class="truncate font-bold">{{ $credit['name'] }}</p>
                    <p class="truncate text-mist">Photo: {{ $credit['author'] }}</p>
                    <p class="text-mist">
                        @if ($credit['license_url'])
                            <a class="link" href="{{ $credit['license_url'] }}" target="_blank" rel="noopener noreferrer license">{{ $credit['license'] }}</a>
                        @else
                            {{ $credit['license'] }}
                        @endif
                        · <a class="link" href="{{ $credit['source'] }}" target="_blank" rel="noopener noreferrer">original</a>
                    </p>
                </div>
            </article>
        @empty
            <p class="text-mist">No photos yet. Run <code>php tools/fetch-photos.php</code>.</p>
        @endforelse
    </div>
    <p class="mt-5 text-sm text-mist">Map: © <a class="link" href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener noreferrer">OpenStreetMap</a> contributors. Font: Archivo (SIL Open Font License).</p>
</x-layout>
