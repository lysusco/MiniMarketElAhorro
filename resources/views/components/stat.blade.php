@props([
    'label',
    'value',
    'icon' => 'trend',
    'tono' => 'emerald',
    'detalle' => null,
])

@php
$tonos = [
    'emerald' => ['tile' => 'from-emerald-400/30 to-emerald-500/5 text-emerald-700 ring-emerald-400/30', 'orb' => 'bg-emerald-400/20'],
    'sol' => ['tile' => 'from-amber-300/30 to-amber-500/5 text-amber-700 ring-amber-300/30', 'orb' => 'bg-amber-300/20'],
    'sky' => ['tile' => 'from-sky-300/30 to-sky-500/5 text-sky-700 ring-sky-300/30', 'orb' => 'bg-sky-300/20'],
    'coral' => ['tile' => 'from-rose-400/30 to-rose-500/5 text-rose-700 ring-rose-400/30', 'orb' => 'bg-rose-400/20'],
][$tono] ?? null;
@endphp

<div {{ $attributes->merge(['class' => 'animar-entrada relative overflow-hidden bg-bg-200 border border-slate-900/5 rounded-2xl p-5 shadow-card']) }}>
    <div class="absolute -top-10 -right-10 w-36 h-36 rounded-full blur-3xl {{ $tonos['orb'] }} pointer-events-none"></div>
    <div class="relative flex items-start justify-between gap-4">
        <div class="min-w-0">
            <p class="text-xs font-medium uppercase tracking-wider text-text-200">{{ $label }}</p>
            <p class="cifra mt-2 text-3xl font-bold text-text-100 truncate">{{ $value }}</p>
            @if ($detalle)
                <p class="mt-1 text-xs text-text-200">{{ $detalle }}</p>
            @endif
        </div>
        <span class="shrink-0 grid place-items-center w-11 h-11 rounded-xl bg-gradient-to-br ring-1 {{ $tonos['tile'] }}">
            <x-icon :name="$icon" class="w-5 h-5" />
        </span>
    </div>
</div>
