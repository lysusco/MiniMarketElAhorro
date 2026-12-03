@props(['title' => null])

<div {{ $attributes->merge(['class' => 'bg-bg-200 border border-slate-900/5 rounded-2xl overflow-hidden shadow-card']) }}>
    @if (isset($header) || $title)
        <div class="px-5 py-4 border-b border-slate-900/5">
            @isset($header)
                {{ $header }}
            @else
                <span class="font-display font-semibold text-text-100">{{ $title }}</span>
            @endisset
        </div>
    @endif
    <div class="p-5">
        {{ $slot }}
    </div>
</div>
