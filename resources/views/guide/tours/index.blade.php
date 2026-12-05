<x-layout title="My tours">
    <div class="mb-4 flex items-center justify-between">
        <h1 class="text-2xl font-extrabold tracking-tight">My tours</h1>
        <div class="flex gap-2">
            <a href="{{ route('guide.profile.edit') }}" class="btn">Edit profile</a>
            <a href="{{ route('guide.tours.create') }}" class="btn btn-primary">+ New tour</a>
        </div>
    </div>
    @unless (auth()->user()->isVerifiedGuide())
        <p class="mb-4 rounded-xl border border-amber-400/40 bg-amber-400/10 p-3 text-sm text-amber-200">Your tours are hidden from travellers until your verification is complete. <a class="font-semibold underline" href="{{ route('guide.verification.show') }}">See my verification →</a></p>
    @endunless
    <div class="grid gap-3 xl:grid-cols-2">
        @forelse ($tours as $tour)
            <div class="card flex flex-wrap items-center gap-3 p-4">
                <div class="min-w-0 flex-1">
                    <p class="font-bold">{{ $tour->title }}</p>
                    <p class="text-sm text-mist">{{ $tour->city->name }} · {{ $tour->type->label() }} · {{ $tour->priceLabel() }} · {{ $tour->bookings_count }} {{ Str::plural('booking', $tour->bookings_count) }}</p>
                </div>
                <span @class(['chip', 'chip-verified' => $tour->isPublished()])>{{ ucfirst($tour->status) }}</span>
                <a href="{{ route('tours.show', $tour) }}" class="btn">View</a>
                <a href="{{ route('guide.tours.edit', $tour) }}" class="btn">Edit</a>
            </div>
        @empty
            <div class="card p-6 text-mist">You have no tours yet.</div>
        @endforelse
    </div>
</x-layout>
