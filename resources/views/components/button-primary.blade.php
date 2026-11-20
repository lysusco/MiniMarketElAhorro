<button {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex items-center justify-center gap-2 px-4 py-2 bg-primary-100 border border-primary-300/20 rounded-xl font-semibold text-xs text-text-100 uppercase tracking-widest shadow-lg shadow-primary-100/25 hover:bg-primary-200 hover:shadow-primary-200/30 focus:bg-primary-200 active:scale-[0.98] focus:outline-none focus:ring-2 focus:ring-primary-300 focus:ring-offset-2 focus:ring-offset-bg-100 transition duration-150']) }}>
    {{ $slot }}
</button>
