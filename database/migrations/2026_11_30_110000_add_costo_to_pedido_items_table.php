<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

/**
 * Reportes de utilidad:
 * - pedido_items.costo guarda el precio de compra al momento de la venta (así la utilidad
 *   de ventas pasadas no cambia si luego se actualiza el costo del producto).
 * - Las ventas anteriores toman el precio de compra actual del producto.
 * - Nuevo permiso "modulo.reportes".
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pedido_items', function (Blueprint $table) {
            $table->decimal('costo', 10, 2)->default(0)->after('precio');
        });

        DB::table('pedido_items')->whereNotNull('producto_id')->update([
            'costo' => DB::raw('COALESCE((SELECT precio_compra FROM productos WHERE productos.id = pedido_items.producto_id), 0)'),
        ]);

        if (Schema::hasTable('permissions')) {
            Permission::firstOrCreate(['name' => 'modulo.reportes', 'guard_name' => 'web']);
            app(PermissionRegistrar::class)->forgetCachedPermissions();
        }
    }

    public function down(): void
    {
        Schema::table('pedido_items', function (Blueprint $table) {
            $table->dropColumn('costo');
        });
        if (Schema::hasTable('permissions')) {
            Permission::where('name', 'modulo.reportes')->delete();
            app(PermissionRegistrar::class)->forgetCachedPermissions();
        }
    }
};
