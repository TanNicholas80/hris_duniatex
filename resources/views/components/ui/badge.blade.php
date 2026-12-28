@props(['variant' => 'neutral'])

@php
    $variants = [
        'brand' => 'bg-brand-50 text-brand-700 ring-brand-600/20',
        'success' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
        'warning' => 'bg-amber-50 text-amber-800 ring-amber-600/20',
        'danger' => 'bg-red-50 text-red-700 ring-red-600/20',
        'neutral' => 'bg-slate-100 text-slate-700 ring-slate-500/20',
    ];
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 ring-inset '.($variants[$variant] ?? $variants['neutral'])]) }}>
    {{ $slot }}
</span>
