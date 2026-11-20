<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Medio de pago en ventas de contado y datos de la anulación.
     */
    public function up(): void
    {
        Schema::table('ventas', function (Blueprint $table) {
            $table->string('metodo_pago', 30)->nullable()->after('tipo_venta');
            $table->string('motivo_anulacion', 255)->nullable()->after('estado');
            $table->foreignId('anulada_por')->nullable()->after('motivo_anulacion')
                ->constrained('users')->nullOnDelete();
            $table->timestamp('anulada_at')->nullable()->after('anulada_por');
        });
    }

    /**
     * Revierte los cambios.
     */
    public function down(): void
    {
        Schema::table('ventas', function (Blueprint $table) {
            $table->dropForeign(['anulada_por']);
            $table->dropColumn(['metodo_pago', 'motivo_anulacion', 'anulada_por', 'anulada_at']);
        });
    }
};
