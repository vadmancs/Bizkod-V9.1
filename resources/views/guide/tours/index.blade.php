<x-layout title="My tours">
    <div class="mb-4 flex items-center justify-between">
        <h1 class="text-2xl font-extrabold tracking-tight">My tours</h1>
        <div class="flex gap-2">
            <a href="{{ route('guide.profile.edit') }}" class="btn">Edit profile</a>
            <a href="{{ route('guide.tours.create') }}" class="btn btn-primary">+ New tour</a>
        </div>
    </div>
    <div class="grid gap-3 xl:grid-cols-2">
        @forelse ($tours as $tour)
            <div class="card flex flex-wrap items-center gap-3 p-4">
                <div class="min-w-0 flex-1">
                    <p class="font-bold">{{ $tour->title }}</p>
                    <p class="text-sm text-stone-600">{{ $tour->city->name }} · {{ $tour->type->label() }} · {{ $tour->priceLabel() }} · {{ $tour->bookings_count }} {{ Str::plural('booking', $tour->bookings_count) }}</p>
                </div>
                <span @class(['chip', 'chip-verified' => $tour->isPublished()])>{{ ucfirst($tour->status) }}</span>
                <a href="{{ route('tours.show', $tour) }}" class="btn">View</a>
                <a href="{{ route('guide.tours.edit', $tour) }}" class="btn">Edit</a>
            </div>
        @empty
            <div class="card p-6 text-stone-600">You have no tours yet.</div>
        @endforelse
    </div>
</x-layout>
