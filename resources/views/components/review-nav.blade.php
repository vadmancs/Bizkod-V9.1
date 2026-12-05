{{-- Tabs of the reviewer panel (admins: all cities · agencies: their own city). --}}
<nav class="mb-5 flex flex-wrap gap-2" aria-label="Verification">
    @foreach ([['review.applications.index', 'Applications', 'review.applications.*'], ['review.calls.index', 'Call calendar', 'review.calls.*'], ['review.monitoring', 'Monitoring', 'review.monitoring'], ['review.audit', 'Audit log', 'review.audit']] as [$route, $label, $pattern])
        <a href="{{ route($route) }}" @class(['btn', 'btn-primary' => request()->routeIs($pattern)])>{{ $label }}</a>
    @endforeach
</nav>
