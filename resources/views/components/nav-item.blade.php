@props(['href', 'icon', 'active' => false])

<a href="{{ $href }}"
   {{ $attributes->merge(['class' => 'group relative flex items-center gap-3 rounded-xl px-3 py-2 text-sm font-medium transition '.($active ? 'bg-primary-100/20 text-text-100 ring-1 ring-primary-300/25' : 'text-text-200 hover:bg-slate-900/5 hover:text-text-100')]) }}
   @if ($active) aria-current="page" @endif>
    @if ($active)
        <span class="absolute left-0 top-2 bottom-2 w-1 rounded-r-full bg-primary-200"></span>
    @endif
    <x-icon :name="$icon" class="w-5 h-5 shrink-0 {{ $active ? 'text-primary-200' : 'text-text-200 group-hover:text-primary-300' }}" />
    <span class="truncate" x-show="!collapsed">{{ $slot }}</span>
</a>
