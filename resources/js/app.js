import './bootstrap';

import Alpine from 'alpinejs';
import posVenta from './pos-venta';

window.Alpine = Alpine;

Alpine.data('posVenta', posVenta);

Alpine.start();
