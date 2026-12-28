@props(['type' => 'success', 'message'])

@php
    $styles = [
        'success' => 'bg-emerald-50 border-emerald-200 text-emerald-800',
        'error' => 'bg-red-50 border-red-200 text-red-800',
        'warning' => 'bg-amber-50 border-amber-200 text-amber-800',
        'info' => 'bg-sky-50 border-sky-200 text-sky-800',
    ];
@endphp

<div
    x-data="{ visible: true }"
    x-show="visible"
    x-transition
    class="rounded-xl border px-4 py-3 text-sm flex items-start justify-between gap-3 {{ $styles[$type] ?? $styles['info'] }}"
>
    <p class="font-medium">{{ $message }}</p>
    <button type="button" @click="visible = false" class="opacity-70 hover:opacity-100 text-xs font-bold cursor-pointer">
        &times;
    </button>
</div>
