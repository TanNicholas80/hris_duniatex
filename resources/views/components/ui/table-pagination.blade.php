@props([
    'paginator',
    'action',
    'perPage' => 15,
    'perPageOptions' => [10, 15, 25, 50, 100],
    'activeSorts' => [],
    'activeFilters' => [],
])

<div class="px-5 py-3.5 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
    <form method="GET" action="{{ $action }}" class="flex items-center gap-2 text-xs text-slate-600">
        @if (filled(request()->query('q')))
            <input type="hidden" name="q" value="{{ request()->query('q') }}">
        @endif
        @foreach ($activeSorts as $sortCol => $sortDir)
            <input type="hidden" name="sorts[{{ $sortCol }}]" value="{{ $sortDir }}">
        @endforeach
        @foreach ($activeFilters as $colKey => $filterEntry)
            <input type="hidden" name="filters[{{ $colKey }}][op]" value="{{ $filterEntry['op'] }}">
            <input type="hidden" name="filters[{{ $colKey }}][val]" value="{{ $filterEntry['val'] }}">
        @endforeach

        <label for="per-page-select" class="font-medium text-slate-600 whitespace-nowrap">Tampilkan</label>
        <select
            id="per-page-select"
            name="per_page"
            onchange="this.form.submit()"
            class="rounded-lg border border-slate-300 bg-white px-2.5 py-1 text-xs font-semibold text-slate-800 tabular-nums focus:border-brand-600 focus:ring-2 focus:ring-brand-600/20 focus:outline-none cursor-pointer"
        >
            @foreach ($perPageOptions as $option)
                <option value="{{ $option }}" @selected((int) $perPage === (int) $option)>{{ $option }}</option>
            @endforeach
        </select>
        <span class="text-slate-500 whitespace-nowrap">data per halaman (total {{ $paginator->total() }})</span>
    </form>

    @if ($paginator->hasPages())
        <div class="overflow-x-auto">
            {{ $paginator->links() }}
        </div>
    @endif
</div>
