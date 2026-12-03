<x-guest-layout>
    <div class="w-full max-w-5xl grid lg:grid-cols-2 bg-bg-200/70 backdrop-blur border border-slate-900/5 rounded-3xl overflow-hidden shadow-card">

        <!-- Panel de marca -->
        <div class="hidden lg:flex relative flex-col justify-between p-10 bg-gradient-to-br from-primary-100/40 via-bg-200 to-accent-100/30 overflow-hidden">
            <div class="absolute -top-24 -left-16 w-72 h-72 rounded-full bg-primary-200/20 blur-3xl"></div>
            <div class="absolute -bottom-24 -right-10 w-72 h-72 rounded-full bg-sol-100/15 blur-3xl"></div>

            <div class="relative flex items-center gap-3">
                <img src="{{ asset('images/logo-mark.svg') }}" alt="{{ config('app.name') }}" class="w-14 h-14 drop-shadow-[0_10px_24px_rgba(16,185,129,.45)]">
                <div class="leading-tight">
                    <p class="font-display text-2xl font-bold">El Ahorro</p>
                    <p class="text-xs uppercase tracking-[0.25em] text-primary-300">Minimercado</p>
                </div>
            </div>

            <div class="relative space-y-5">
                <h1 class="font-display text-4xl font-extrabold leading-tight">
                    Tu tienda, <span class="text-primary-300">bajo control</span>.
                </h1>
                <p class="text-text-200 leading-relaxed">
                    Inventario, ventas de contado, fiados y abonos en un solo lugar.
                </p>
                <ul class="space-y-2 text-sm text-text-200">
                    <li class="flex items-center gap-2"><x-icon name="check" class="w-4 h-4 text-primary-300" /> Stock actualizado en cada venta</li>
                    <li class="flex items-center gap-2"><x-icon name="check" class="w-4 h-4 text-primary-300" /> Cupo de crédito por cliente</li>
                    <li class="flex items-center gap-2"><x-icon name="check" class="w-4 h-4 text-primary-300" /> Reportes en PDF, Excel y CSV</li>
                </ul>
            </div>

            <p class="relative text-xs text-text-200/70">Hecho para la tienda de barrio.</p>
        </div>

        <!-- Formulario -->
        <div class="p-8 sm:p-12 flex flex-col justify-center">
            <div class="lg:hidden flex flex-col items-center gap-3 mb-8">
                <img src="{{ asset('images/logo-mark.svg') }}" alt="{{ config('app.name') }}" class="w-16 h-16">
                <h1 class="font-display text-2xl font-bold">{{ config('app.name', 'Minimercado El Ahorro') }}</h1>
            </div>

            <div class="mb-8">
                <h2 class="font-display text-2xl font-bold">Bienvenido</h2>
                <p class="text-sm text-text-200 mt-1">Inicia sesión para continuar</p>
            </div>

            <!-- Estado de la sesión -->
            <x-auth-session-status class="mb-4" :status="session('status')" />

            <form method="POST" action="{{ route('login') }}" class="space-y-5">
                @csrf

                <!-- Correo o identificación -->
                <div>
                    <x-input-label for="login" :value="__('Correo electrónico o identificación')" />
                    <x-input id="login" class="block mt-1 w-full" type="text" name="login" :value="old('login')" required autofocus autocomplete="username" />
                    <x-input-error :messages="$errors->get('login')" class="mt-2" />
                </div>

                <!-- Contraseña -->
                <div>
                    <x-input-label for="password" :value="__('Contraseña')" />
                    <x-input id="password" class="block mt-1 w-full"
                                    type="password"
                                    name="password"
                                    required autocomplete="current-password" />
                    <x-input-error :messages="$errors->get('password')" class="mt-2" />
                </div>

                <!-- Recordarme + olvidé contraseña -->
                <div class="flex items-center justify-between text-sm">
                    <label for="remember_me" class="inline-flex items-center gap-2 text-text-200">
                        <input id="remember_me" type="checkbox" class="rounded border-bg-300 bg-bg-100 text-primary-100 shadow-sm focus:ring-primary-300" name="remember">
                        {{ __('Recordarme') }}
                    </label>

                    @if (Route::has('password.request') && config('mail.default') !== 'log')
                        <a class="text-accent-200 hover:text-text-100 rounded-md focus:outline-none focus:ring-2 focus:ring-primary-300" href="{{ route('password.request') }}">
                            {{ __('¿Olvidaste tu contraseña?') }}
                        </a>
                    @endif
                </div>

                <x-button-primary class="w-full justify-center py-3 normal-case tracking-normal text-sm">
                    {{ __('Iniciar sesión') }}
                </x-button-primary>
            </form>

            <p class="text-center text-xs text-text-200 mt-8">
                {{ __('¿Problemas para ingresar? Contacta al administrador.') }}
            </p>
        </div>
    </div>
</x-guest-layout>
