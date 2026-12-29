@props([
    'column',
    'label',
    'type' => 'string',
    'action',
    'sortable' => true,
    'filterable' => true,
    'activeSorts' => [],
    'activeFilters' => [],
    'align' => 'left',
])

@php
    $operators = \App\Support\ColumnFilter::operatorsFor($type);
    $currentFilter = $activeFilters[$column] ?? null;
    $hasFilter = is_array($currentFilter) && (($currentFilter['val'] ?? '') !== '');
    $selectedOp = $currentFilter['op'] ?? array_key_first($operators);
    $selectedVal = $currentFilter['val'] ?? '';

    $sortsMap = is_array($activeSorts) ? $activeSorts : [];
    $sortKeys = array_keys($sortsMap);
    $sortDir = $sortsMap[$column] ?? null;
    $isSorted = $sortable && $sortDir !== null;
    $sortIndex = $isSorted ? array_search($column, $sortKeys, true) : false;
    $sortPriority = $sortIndex !== false ? ((int) $sortIndex + 1) : null;

    // 3-state cycle: none -> asc -> desc -> remove
    $nextSorts = $sortsMap;
    if ($sortDir === null) {
        $nextSorts[$column] = 'asc';
        $sortTitle = "Urutkan {$label} (Ascending)";
    } elseif ($sortDir === 'asc') {
        $nextSorts[$column] = 'desc';
        $sortTitle = "Urutkan {$label} (Descending)";
    } else {
        unset($nextSorts[$column]);
        $sortTitle = "Hapus urutan {$label}";
    }

    $baseQuery = collect(request()->query())
        ->except(['page', 'sort', 'direction', 'sorts'])
        ->all();

    $sortQuery = $baseQuery;
    if ($nextSorts !== []) {
        $sortQuery['sorts'] = $nextSorts;
    }
    $sortUrl = $sortQuery === [] ? $action : $action.'?'.http_build_query($sortQuery);

    $otherFilters = $activeFilters;
    unset($otherFilters[$column]);

    $clearQuery = collect($baseQuery)->except(['filters'])->all();
    if ($sortsMap !== []) {
        $clearQuery['sorts'] = $sortsMap;
    }
    if ($otherFilters !== []) {
        $clearQuery['filters'] = $otherFilters;
    }
    $clearUrl = $clearQuery === [] ? $action : $action.'?'.http_build_query($clearQuery);
@endphp

<th
    {{ $attributes->class([
        'px-4 py-3 select-none whitespace-nowrap',
        'text-right' => $align === 'right',
        'text-left' => $align !== 'right',
    ]) }}
    @if ($filterable)
        x-data="{
            open: false,
            popoverStyle: '',
            toggle() {
                const nextState = !this.open;
                window.dispatchEvent(new CustomEvent('hris-table-filter-close-all'));
                this.open = nextState;
                if (this.open) {
                    this.$nextTick(() => this.reposition());
                }
            },
            reposition() {
                const rect = this.$refs.filterBtn.getBoundingClientRect();
                const width = 264;
                const left = Math.min(Math.max(12, rect.left), window.innerWidth - width - 12);
                this.popoverStyle = `position: fixed; top: ${rect.bottom + 6}px; left: ${left}px; width: ${width}px; z-index: 60;`;
            }
        }"
        @hris-table-filter-close-all.window="open = false"
        @scroll.window="if (open) open = false"
        @resize.window="if (open) reposition()"
        @keydown.escape.window="open = false"
    @endif
>
    <div @class([
        'flex items-center gap-1.5 w-full',
        'justify-end' => $align === 'right',
        'justify-between' => $align !== 'right',
    ])>
        @if ($sortable)
            <a
                href="{{ $sortUrl }}"
                class="group inline-flex items-center gap-1 hover:text-slate-900 transition-colors {{ $isSorted ? 'text-brand-700 font-bold' : '' }}"
                title="{{ $sortTitle }}"
            >
                <span>{{ $label }}</span>
                @if ($isSorted && $sortDir === 'asc')
                    <svg class="w-3.5 h-3.5 text-brand-600 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M10 17a.75.75 0 01-.75-.75V5.612L5.29 9.77a.75.75 0 01-1.08-1.04l5.25-5.5a.75.75 0 011.08 0l5.25 5.5a.75.75 0 11-1.08 1.04l-3.96-4.158V16.25A.75.75 0 0110 17z" clip-rule="evenodd" />
                    </svg>
                @elseif ($isSorted && $sortDir === 'desc')
                    <svg class="w-3.5 h-3.5 text-brand-600 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M10 3a.75.75 0 01.75.75v10.638l3.96-4.158a.75.75 0 111.08 1.04l-5.25 5.5a.75.75 0 01-1.08 0l-5.25-5.5a.75.75 0 111.08-1.04l3.96 4.158V3.75A.75.75 0 0110 3z" clip-rule="evenodd" />
                    </svg>
                @else
                    <svg class="w-3.5 h-3.5 text-slate-300 group-hover:text-slate-500 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M10 3a.75.75 0 01.55.24l3.25 3.5a.75.75 0 11-1.1 1.02L10 4.852 7.3 7.76a.75.75 0 01-1.1-1.02l3.25-3.5A.75.75 0 0110 3zm-3.76 9.2a.75.75 0 011.06.04l2.7 2.908 2.7-2.908a.75.75 0 111.1 1.02l-3.25 3.5a.75.75 0 01-1.1 0l-3.25-3.5a.75.75 0 01.04-1.06z" clip-rule="evenodd" />
                    </svg>
                @endif
                @if ($sortPriority !== null && count($sortsMap) > 1)
                    <span class="inline-flex items-center justify-center min-w-4 h-4 px-1 rounded-full bg-brand-100 text-brand-700 text-[10px] font-bold tabular-nums">
                        {{ $sortPriority }}
                    </span>
                @endif
            </a>
        @else
            <span>{{ $label }}</span>
        @endif

        @if ($filterable)
            <button
                type="button"
                x-ref="filterBtn"
                @click.stop="toggle()"
                aria-label="Filter {{ $label }}"
                @class([
                    'p-1 rounded transition-colors cursor-pointer shrink-0',
                    'text-brand-600 bg-brand-50 ring-1 ring-brand-200' => $hasFilter,
                    'text-slate-400 hover:text-slate-700 hover:bg-slate-200/70' => ! $hasFilter,
                ])
            >
                <svg class="w-3.5 h-3.5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 4.5h14l-5.25 6.1v4.65l-3.5 1.5V10.6L3 4.5z" />
                </svg>
            </button>
        @endif
    </div>

    @if ($filterable)
        <div
            x-show="open"
            x-cloak
            :style="popoverStyle"
            @click.outside="open = false"
            class="rounded-xl bg-white border border-slate-200 shadow-xl p-3.5 text-left normal-case tracking-normal whitespace-normal font-normal text-slate-700"
        >
            <div class="flex items-center justify-between gap-2 pb-2 mb-2.5 border-b border-slate-100">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-600">
                    FILTER: {{ mb_strtoupper($label) }}
                </span>
                <button
                    type="button"
                    @click="open = false"
                    class="text-slate-400 hover:text-slate-700 text-sm leading-none px-1 cursor-pointer"
                    aria-label="Tutup"
                >
                    ×
                </button>
            </div>

            <form method="GET" action="{{ $action }}" class="flex flex-col gap-2.5 w-full">
                @if (filled(request()->query('q')))
                    <input type="hidden" name="q" value="{{ request()->query('q') }}">
                @endif
                @if (filled(request()->query('per_page')))
                    <input type="hidden" name="per_page" value="{{ request()->query('per_page') }}">
                @endif
                @foreach ($sortsMap as $sortCol => $sortDirection)
                    <input type="hidden" name="sorts[{{ $sortCol }}]" value="{{ $sortDirection }}">
                @endforeach
                @foreach ($otherFilters as $otherCol => $otherEntry)
                    <input type="hidden" name="filters[{{ $otherCol }}][op]" value="{{ $otherEntry['op'] }}">
                    <input type="hidden" name="filters[{{ $otherCol }}][val]" value="{{ $otherEntry['val'] }}">
                @endforeach

                <select
                    name="filters[{{ $column }}][op]"
                    class="block w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-sm text-slate-800 focus:border-brand-600 focus:ring-2 focus:ring-brand-600/20 focus:outline-none"
                >
                    @foreach ($operators as $opKey => $opLabel)
                        <option value="{{ $opKey }}" @selected($selectedOp === $opKey)>{{ $opLabel }}</option>
                    @endforeach
                </select>

                @if ($type === 'date')
                    <input
                        type="date"
                        name="filters[{{ $column }}][val]"
                        value="{{ $selectedVal }}"
                        class="block w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-sm text-slate-800 focus:border-brand-600 focus:ring-2 focus:ring-brand-600/20 focus:outline-none"
                    >
                @elseif ($type === 'number')
                    <input
                        type="number"
                        step="any"
                        name="filters[{{ $column }}][val]"
                        value="{{ $selectedVal }}"
                        placeholder="Enter the value"
                        class="block w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-sm text-slate-800 focus:border-brand-600 focus:ring-2 focus:ring-brand-600/20 focus:outline-none"
                    >
                @else
                    <input
                        type="text"
                        name="filters[{{ $column }}][val]"
                        value="{{ $selectedVal }}"
                        placeholder="Enter the value"
                        class="block w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-sm text-slate-800 focus:border-brand-600 focus:ring-2 focus:ring-brand-600/20 focus:outline-none"
                    >
                @endif

                <div class="flex items-center justify-end gap-2 pt-1">
                    <button
                        type="submit"
                        class="px-3 py-1.5 rounded-lg bg-brand-600 hover:bg-brand-700 text-xs font-semibold text-white transition-colors cursor-pointer"
                    >
                        Filter
                    </button>
                    <a
                        href="{{ $clearUrl }}"
                        class="px-3 py-1.5 rounded-lg bg-slate-600 hover:bg-slate-700 text-xs font-semibold text-white transition-colors"
                    >
                        Clear
                    </a>
                </div>
            </form>
        </div>
    @endif
</th>
