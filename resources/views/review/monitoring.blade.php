<x-layout title="Monitoring">
    <h1 class="mb-4 text-2xl font-extrabold tracking-tight">Monitoring</h1>
    <x-review-nav />
    <div class="grid items-start gap-6 xl:grid-cols-2">
        <section class="card p-6">
            <h2 class="panel-title">Open reports from tourists ({{ $reports->count() }})</h2>
            <ul class="mt-3 divide-y divide-line text-sm">
                @forelse ($reports as $report)
                    <li class="space-y-1 py-3">
                        <p><span class="font-bold">{{ $report->guide->name }}</span> · <span class="chip chip-warn">{{ \App\Models\GuideReport::REASONS[$report->reason] ?? $report->reason }}</span>
                            @if ($report->guide->verification) <span @class(['chip', 'chip-'.$report->guide->verification->status->tone()])>{{ $report->guide->verification->status->label() }}</span> @endif</p>
                        <p class="text-mist">“{{ $report->description }}”</p>
                        <p class="text-mist">{{ $report->created_at->format('j M Y, H:i') }} · by {{ $report->reporter->name }} · {{ $report->booking->tour->title }}</p>
                        <div class="flex flex-wrap gap-3">
                            @if ($report->guide->verification)
                                <a class="link" href="{{ route('review.applications.show', $report->guide->verification) }}">Open the guide →</a>
                            @endif
                            <form method="POST" action="{{ route('review.reports.resolve', $report) }}">@csrf <button class="font-semibold text-paper/85 underline">Close report</button></form>
                        </div>
                    </li>
                @empty
                    <li class="py-3 text-mist">No open reports.</li>
                @endforelse
            </ul>
        </section>

        <section class="card p-6">
            <h2 class="panel-title">Suspended guides ({{ $suspended->count() }})</h2>
            <ul class="mt-3 divide-y divide-line text-sm">
                @forelse ($suspended as $v)
                    <li class="flex items-center gap-3 py-2"><span class="flex-1 font-semibold">{{ $v->user->name }} <span class="font-normal text-mist">· {{ $v->city?->name }}</span></span>
                        <a class="link" href="{{ route('review.applications.show', $v) }}">Review →</a></li>
                @empty
                    <li class="py-3 text-mist">Nobody is suspended.</li>
                @endforelse
            </ul>
        </section>

        <section class="card p-6">
            <h2 class="panel-title">Licences expiring in the next 60 days ({{ $expiring->count() }})</h2>
            <p class="text-sm text-mist">Guides get a reminder 60 and 14 days before. After the date their tours are hidden automatically.</p>
            <ul class="mt-3 divide-y divide-line text-sm">
                @forelse ($expiring as $v)
                    <li class="flex flex-wrap items-center gap-3 py-2">
                        <span class="flex-1 font-semibold">{{ $v->user->name }} <span class="font-normal text-mist">· {{ $v->city?->name }}</span></span>
                        <span @class(['chip', $v->licence_expires_at->diffInDays(today(), true) <= 14 ? 'chip-warn' : 'chip-wait'])>{{ $v->licence_expires_at->format('j M Y') }} · {{ (int) today()->diffInDays($v->licence_expires_at) }} days</span>
                        <a class="link" href="{{ route('review.applications.show', $v) }}">Open →</a>
                    </li>
                @empty
                    <li class="py-3 text-mist">None.</li>
                @endforelse
            </ul>
        </section>

        <section class="card p-6">
            <h2 class="panel-title">Expired licences ({{ $expired->count() }})</h2>
            <ul class="mt-3 divide-y divide-line text-sm">
                @forelse ($expired as $v)
                    <li class="flex items-center gap-3 py-2"><span class="flex-1 font-semibold">{{ $v->user->name }} <span class="font-normal text-mist">· expired {{ $v->licence_expires_at?->format('j M Y') }}</span></span>
                        <a class="link" href="{{ route('review.applications.show', $v) }}">Open →</a></li>
                @empty
                    <li class="py-3 text-mist">None.</li>
                @endforelse
            </ul>
        </section>
    </div>
</x-layout>
