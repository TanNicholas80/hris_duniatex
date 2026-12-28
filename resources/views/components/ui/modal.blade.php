@props(['show' => 'open', 'title' => '', 'maxWidth' => 'max-w-lg'])

<div
    x-show="{{ $show }}"
    x-cloak
    @keydown.escape.window="{{ $show }} = false"
    class="fixed inset-0 z-50 flex items-center justify-center p-4"
>
    <div
        x-show="{{ $show }}"
        x-transition.opacity
        @click="{{ $show }} = false"
        class="fixed inset-0 bg-slate-900/50 backdrop-blur-xs"
    ></div>

    <div
        x-show="{{ $show }}"
        x-transition
        class="relative w-full {{ $maxWidth }} rounded-2xl bg-white border border-slate-200 shadow-2xl overflow-hidden z-10"
    >
        <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
            <h3 class="text-base font-bold text-slate-900">{{ $title }}</h3>
            <button
                type="button"
                @click="{{ $show }} = false"
                class="text-slate-400 hover:text-slate-700 p-1 rounded-lg cursor-pointer"
                aria-label="Tutup modal"
            >
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <div class="p-5">
            {{ $slot }}
        </div>
    </div>
</div>
