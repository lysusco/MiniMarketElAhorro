<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ $title ?? config('app.name', 'Laravel') }} · {{ config('app.name', 'Laravel') }}</title>
        <link rel="icon" href="{{ asset('images/logo-mark.svg') }}" type="image/svg+xml">

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=bricolage-grotesque:600,700,800|figtree:400,500,600,700&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased text-text-100">
        <div class="min-h-screen flex app-backdrop" x-data="{ menu: false }">
            <!-- Fondo oscuro al abrir el menú en móvil -->
            <div x-show="menu" x-cloak @click="menu = false" x-transition.opacity
                 class="fixed inset-0 z-40 bg-black/60 lg:hidden"></div>

            @include('layouts.sidebar')

            <div class="flex-1 flex flex-col min-w-0">
                <!-- Barra superior -->
                <header class="h-20 shrink-0 flex items-center px-4 sm:px-8 gap-3 bg-bg-100/60 backdrop-blur border-b border-slate-900/5 sticky top-0 z-30">
                    <button type="button" @click="menu = true"
                            class="lg:hidden shrink-0 grid place-items-center w-10 h-10 rounded-xl bg-slate-900/5 ring-1 ring-slate-900/10 text-text-100"
                            aria-label="Abrir menú">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
                    </button>
                    <div class="min-w-0">
                        @isset($header)
                            <div class="font-display text-xl font-bold text-text-100 truncate">
                                {{ $header }}
                            </div>
                        @endisset
                        <p class="hidden sm:block text-xs text-text-200 capitalize">
                            {{ now()->locale('es')->translatedFormat('l, j \d\e F \d\e Y') }}
                        </p>
                    </div>
                    <div class="ms-auto flex items-center gap-3 text-sm text-text-200">
                        <span class="hidden md:inline-flex items-center gap-2 rounded-full bg-slate-900/5 px-3 py-1.5 ring-1 ring-slate-900/10">
                            <span class="w-2 h-2 rounded-full bg-primary-200 shadow-[0_0_10px_#10B981]"></span>
                            <span class="truncate max-w-[16rem]">{{ Auth::user()->email }}</span>
                        </span>
                    </div>
                </header>

                <!-- Contenido -->
                <main class="flex-1 overflow-y-auto">
                    @if (session('success'))
                        <div class="px-4 sm:px-8 mt-6">
                            <div class="flex items-start gap-3 bg-primary-100/15 border border-primary-300/25 text-primary-300 rounded-2xl p-4 text-sm">
                                <x-icon name="check" class="w-5 h-5 shrink-0 mt-0.5" />
                                <span>{{ session('success') }}</span>
                            </div>
                        </div>
                    @endif

                    @if (session('error'))
                        <div class="px-4 sm:px-8 mt-6">
                            <div class="flex items-start gap-3 bg-coral-100/15 border border-rose-400/25 text-rose-700 rounded-2xl p-4 text-sm">
                                <x-icon name="alert" class="w-5 h-5 shrink-0 mt-0.5" />
                                <span>{{ session('error') }}</span>
                            </div>
                        </div>
                    @endif

                    <div class="p-4 sm:p-8">
                        {{ $slot }}
                    </div>
                </main>
            </div>
        </div>
    </body>
</html>
