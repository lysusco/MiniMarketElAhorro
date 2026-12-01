@php
    $user = Auth::user();
    $isCliente = $user?->isCliente() ?? false;
    $isAdmin = $user?->isAdmin() ?? false;
    $iniciales = collect(explode(' ', $user->name ?? 'U'))->filter()->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('');
    $rolEtiqueta = match (true) {
        $isAdmin => 'Administrador',
        $isCliente => 'Cliente',
        default => 'Empleado',
    };
@endphp

<!-- En móvil es un cajón deslizable (controlado por "menu" del layout); en pantallas grandes es fijo. -->
<aside x-data="{ collapsed: false }"
       :class="[
           collapsed ? 'lg:w-20' : 'lg:w-64',
           menu ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'
       ]"
       class="fixed lg:sticky inset-y-0 left-0 z-50 w-64 shrink-0 lg:top-0 lg:h-screen bg-bg-200 lg:bg-bg-200/90 lg:backdrop-blur border-r border-slate-900/5 flex flex-col transition-all duration-200 ease-in-out overflow-hidden">

    <!-- Marca -->
    <div class="h-20 flex items-center gap-3 px-4 shrink-0">
        <a href="{{ $isCliente ? route('cliente.panel') : route('dashboard') }}" class="flex items-center gap-3 min-w-0">
            <img src="{{ asset('images/logo-mark.svg') }}" alt="Logo" class="shrink-0 w-10 h-10 drop-shadow-[0_6px_14px_rgba(16,185,129,.35)]" />
            <div x-show="!collapsed" class="min-w-0 leading-tight">
                <p class="font-display font-bold text-text-100 truncate">El Ahorro</p>
                <p class="text-[11px] uppercase tracking-[0.2em] text-primary-300 truncate">Minimercado</p>
            </div>
        </a>
        <button @click="collapsed = !collapsed" class="ms-auto shrink-0 text-text-200 hover:text-text-100 p-1.5 rounded-lg hover:bg-slate-900/5" aria-label="Colapsar menú">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
        </button>
    </div>

    <!-- Navegación -->
    <nav class="flex-1 overflow-y-auto px-3 pb-4 space-y-6">
        @if ($isCliente)
            <div class="space-y-1">
                <p x-show="!collapsed" class="px-3 mb-2 text-[11px] font-semibold uppercase tracking-wider text-text-200/70">Mi cuenta</p>
                <x-nav-item :href="route('cliente.panel')" icon="home" :active="request()->routeIs('cliente.panel')">Panel</x-nav-item>
                <x-nav-item :href="route('cliente.catalogo')" icon="box" :active="request()->routeIs('cliente.catalogo')">Catálogo</x-nav-item>
                <x-nav-item :href="route('cliente.ventas.index')" icon="receipt" :active="request()->routeIs('cliente.ventas.*')">Mis compras</x-nav-item>
                <x-nav-item :href="route('cliente.abonos.index')" icon="wallet" :active="request()->routeIs('cliente.abonos.*')">Mis abonos</x-nav-item>
            </div>
        @else
            <div class="space-y-1">
                <p x-show="!collapsed" class="px-3 mb-2 text-[11px] font-semibold uppercase tracking-wider text-text-200/70">General</p>
                <x-nav-item :href="route('dashboard')" icon="home" :active="request()->routeIs('dashboard')">Panel</x-nav-item>
            </div>

            <div class="space-y-1">
                <p x-show="!collapsed" class="px-3 mb-2 text-[11px] font-semibold uppercase tracking-wider text-text-200/70">Ventas</p>
                <x-nav-item :href="route('ventas.create')" icon="plus" :active="request()->routeIs('ventas.create')"
                            class="!bg-primary-100/15 !text-primary-300 hover:!bg-primary-100/25">Nueva venta</x-nav-item>
                <x-nav-item :href="route('ventas.index')" icon="receipt" :active="request()->routeIs('ventas.index', 'ventas.show')">Historial</x-nav-item>
                <x-nav-item :href="route('caja.index')" icon="money" :active="request()->routeIs('caja.*')">Caja del día</x-nav-item>
            </div>

            <div class="space-y-1">
                <p x-show="!collapsed" class="px-3 mb-2 text-[11px] font-semibold uppercase tracking-wider text-text-200/70">Clientes</p>
                <x-nav-item :href="route('clientes.index')" icon="users" :active="request()->routeIs('clientes.*')">Fiado y cartera</x-nav-item>
            </div>

            <div class="space-y-1">
                <p x-show="!collapsed" class="px-3 mb-2 text-[11px] font-semibold uppercase tracking-wider text-text-200/70">Inventario</p>
                <x-nav-item :href="route('productos.index')" icon="box" :active="request()->routeIs('productos.*')">Productos</x-nav-item>
                @if ($isAdmin)
                    <x-nav-item :href="route('categorias.index')" icon="tag" :active="request()->routeIs('categorias.*')">Categorías</x-nav-item>
                    <x-nav-item :href="route('proveedores.index')" icon="truck" :active="request()->routeIs('proveedores.*')">Proveedores</x-nav-item>
                @endif
                <x-nav-item :href="route('compras.index')" icon="inbox" :active="request()->routeIs('compras.*')">Entradas</x-nav-item>
                <x-nav-item :href="route('ajustes.index')" icon="sliders" :active="request()->routeIs('ajustes.*')">Ajustes</x-nav-item>
                <x-nav-item :href="route('movimientos.index')" icon="activity" :active="request()->routeIs('movimientos.*')">Movimientos</x-nav-item>
            </div>

            @if ($isAdmin)
                <div class="space-y-1">
                    <p x-show="!collapsed" class="px-3 mb-2 text-[11px] font-semibold uppercase tracking-wider text-text-200/70">Reportes</p>
                    <x-nav-item :href="route('productos.index', ['stock_bajo' => 1])" icon="alert" :active="request()->routeIs('productos.index') && request()->boolean('stock_bajo')">Productos con stock bajo</x-nav-item>
                    <x-nav-item :href="route('reportes.index').'#ventas-por-fecha'" icon="receipt">Ventas por fecha</x-nav-item>
                    <x-nav-item :href="route('reportes.index').'#cartera'" icon="wallet">Cartera de clientes</x-nav-item>
                </div>

                <div class="space-y-1">
                    <p x-show="!collapsed" class="px-3 mb-2 text-[11px] font-semibold uppercase tracking-wider text-text-200/70">Sistema</p>
                    <x-nav-item :href="route('usuarios.index')" icon="user" :active="request()->routeIs('usuarios.*')">Usuarios y roles</x-nav-item>
                </div>
            @endif
        @endif
    </nav>

    <!-- Usuario -->
    <div class="border-t border-slate-900/5 p-3 shrink-0 space-y-1">
        <a href="{{ route('profile.edit') }}" class="flex items-center gap-3 rounded-xl px-2 py-2 hover:bg-slate-900/5">
            <span class="shrink-0 grid place-items-center w-9 h-9 rounded-xl bg-gradient-to-br from-primary-200 to-accent-100 text-xs font-bold text-white">{{ $iniciales ?: 'U' }}</span>
            <span x-show="!collapsed" class="min-w-0 leading-tight">
                <span class="block text-sm font-medium text-text-100 truncate">{{ $user->name ?? '' }}</span>
                <span class="block text-[11px] text-text-200">{{ $rolEtiqueta }}</span>
            </span>
        </a>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="w-full flex items-center gap-3 rounded-xl px-3 py-2 text-sm text-text-200 hover:bg-slate-900/5 hover:text-coral-200">
                <x-icon name="logout" class="w-5 h-5 shrink-0" />
                <span x-show="!collapsed">Cerrar sesión</span>
            </button>
        </form>
    </div>
</aside>
