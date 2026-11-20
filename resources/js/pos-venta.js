/**
 * Componente Alpine del punto de venta: carrito, contado/fiado y cupo de crédito.
 * El servidor vuelve a validar todo (stock, cupo, cliente activo); esto solo ayuda al cajero.
 */
export default function posVenta(productos, clientes, clienteInicial = null) {
    return {
        productos,
        clientes,
        busqueda: '',
        categoria: '',
        carrito: [],
        tipo: 'contado',
        clienteId: clienteInicial ? String(clienteInicial) : '',

        init() {
            if (clienteInicial) {
                this.tipo = 'fiado';
            }
        },

        get categorias() {
            return [...new Set(this.productos.map((p) => p.categoria))].sort((a, b) => a.localeCompare(b, 'es'));
        },

        get productosFiltrados() {
            const q = this.busqueda.trim().toLowerCase();

            return this.productos.filter((p) =>
                (!this.categoria || p.categoria === this.categoria) &&
                (!q || p.nombre.toLowerCase().includes(q) || String(p.codigo ?? '').toLowerCase().includes(q))
            );
        },

        get total() {
            return this.carrito.reduce((suma, item) => suma + item.cantidad * item.precio, 0);
        },

        get cliente() {
            return this.clientes.find((c) => String(c.id) === String(this.clienteId)) ?? null;
        },

        get disponible() {
            return this.cliente ? Math.max(0, this.cliente.limite - this.cliente.saldo) : 0;
        },

        /** Porcentaje del cupo que quedaría usado si se confirma la venta. */
        get usoProyectado() {
            if (!this.cliente || this.cliente.limite <= 0) {
                return 0;
            }

            return Math.min(100, ((this.cliente.saldo + this.total) / this.cliente.limite) * 100);
        },

        get excede() {
            return this.tipo === 'fiado' && this.cliente !== null && this.total > this.disponible;
        },

        get motivoBloqueo() {
            if (this.carrito.length === 0) {
                return 'Agrega productos al ticket para continuar.';
            }

            if (this.tipo === 'fiado' && !this.cliente) {
                return 'Selecciona el cliente que va a fiar.';
            }

            if (this.excede) {
                return 'El total supera el cupo disponible del cliente.';
            }

            return '';
        },

        get puedeConfirmar() {
            return this.motivoBloqueo === '';
        },

        agregar(producto) {
            if (producto.stock <= 0) {
                return;
            }

            const existente = this.carrito.find((i) => i.id === producto.id);

            if (existente) {
                this.cambiar(existente, 1);
                return;
            }

            this.carrito.push({ ...producto, cantidad: 1 });
        },

        cambiar(item, delta) {
            const nueva = item.cantidad + delta;

            if (nueva <= 0) {
                this.quitar(item);
                return;
            }

            // No permitir más unidades que el stock disponible.
            item.cantidad = Math.min(nueva, item.stock);
        },

        quitar(item) {
            this.carrito = this.carrito.filter((i) => i.id !== item.id);
        },

        vaciar() {
            this.carrito = [];
        },

        money(valor) {
            return '$ ' + Math.round(valor).toLocaleString('es-CO');
        },
    };
}
