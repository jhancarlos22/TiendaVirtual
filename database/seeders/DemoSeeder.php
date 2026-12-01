<?php

namespace Database\Seeders;

use App\Models\Categoria;
use App\Models\Cliente;
use App\Models\Cupon;
use App\Models\Descuento;
use App\Models\EstadoPedido;
use App\Models\Marca;
use App\Models\MetodoPago;
use App\Models\PasarelaPago;
use App\Models\Plataforma;
use App\Models\Producto;
use App\Models\TarifaEnvio;
use App\Models\Transportista;
use App\Models\Unidad;
use App\Models\User;
use App\Models\ZonaEnvio;
use App\Services\GestorPedidos;
use App\Services\Inventario;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Datos de demostración para probar el panel. Opcional:
 *   php artisan db:seed --class=DemoSeeder
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (Producto::exists()) {
            $this->command?->warn('Ya hay productos registrados: se omiten los datos de demostración.');

            return;
        }
        // Los pedidos de ejemplo quedan registrados a nombre del administrador
        $anterior = auth()->user();
        auth()->setUser(User::role('ADMINISTRADOR')->first() ?? User::firstOrFail());

        $cats = [];
        foreach (['Tecnología', 'Ropa', 'Hogar', 'Belleza'] as $i => $n) {
            $cats[$n] = Categoria::create(['nombre' => $n, 'slug' => Str::slug($n), 'orden' => $i + 1]);
        }
        Categoria::create(['nombre' => 'Celulares', 'slug' => 'celulares', 'parent_id' => $cats['Tecnología']->id, 'orden' => 1]);
        $marcas = collect(['Genérica', 'Xiaomi', 'Samsung', 'Nike', 'Oster'])->mapWithKeys(fn ($m) => [$m => Marca::create(['nombre' => $m])]);
        $und = Unidad::where('codigo', 'NIU')->value('id');

        $inv = app(Inventario::class);
        $productos = [
            ['Audífonos inalámbricos', 'Tecnología', 'Xiaomi', 89.90, 45, 30],
            ['Smartwatch deportivo', 'Tecnología', 'Xiaomi', 149.00, 80, 12],
            ['Cargador rápido 33W', 'Tecnología', 'Samsung', 59.90, 25, 3],
            ['Polo deportivo', 'Ropa', 'Nike', 79.90, 35, 40],
            ['Licuadora 1.5 L', 'Hogar', 'Oster', 219.00, 140, 8],
            ['Set de brochas de maquillaje', 'Belleza', 'Genérica', 39.90, 15, 0],
        ];
        foreach ($productos as $i => [$nombre, $cat, $marca, $precio, $costo, $stock]) {
            $p = Producto::create([
                'categoria_id' => $cats[$cat]->id, 'marca_id' => $marcas[$marca]->id, 'unidad_id' => $und,
                'sku' => 'PRD-'.str_pad((string) ($i + 1), 5, '0', STR_PAD_LEFT), 'nombre' => $nombre, 'slug' => Str::slug($nombre),
                'precio' => $precio, 'precio_compra' => $costo, 'stock' => 0, 'stock_minimo' => 5, 'destacado' => $i < 2,
            ]);
            if ($stock) {
                $inv->mover($p, null, $stock, 'entrada', 'Stock inicial');
            }
        }

        $lima = ZonaEnvio::create(['nombre' => 'Lima Metropolitana', 'departamento' => 'Lima', 'distritos' => 'Miraflores, San Isidro, Surco, La Molina, San Borja, Lince, Jesús María']);
        $prov = ZonaEnvio::create(['nombre' => 'Provincias', 'departamento' => 'Todo el Perú']);
        $olva = Transportista::create(['nombre' => 'Olva Courier', 'telefono' => '017140909', 'url_seguimiento' => 'https://tracking.olvaexpress.pe/?codigo={tracking}']);
        TarifaEnvio::create(['zona_envio_id' => $lima->id, 'nombre' => 'Estándar', 'precio' => 10, 'gratis_desde' => 150, 'dias_min' => 1, 'dias_max' => 2]);
        TarifaEnvio::create(['zona_envio_id' => $prov->id, 'transportista_id' => $olva->id, 'nombre' => 'Courier', 'precio' => 18, 'dias_min' => 3, 'dias_max' => 6]);

        $culqi = PasarelaPago::create(['nombre' => 'Culqi', 'proveedor' => 'culqi', 'comision_porcentaje' => 3.99, 'comision_fija' => 0, 'activo' => true]);
        MetodoPago::where('tipo', 'tarjeta')->update(['pasarela_pago_id' => $culqi->id]);

        Cupon::create(['codigo' => 'BIENVENIDO10', 'tipo' => 'porcentaje', 'valor' => 10, 'minimo_compra' => 50]);
        Descuento::create(['nombre' => 'Semana de la tecnología', 'tipo' => 'porcentaje', 'valor' => 15, 'aplica_a' => 'categoria',
            'categoria_id' => $cats['Tecnología']->id, 'fecha_inicio' => now()->subDay(), 'fecha_fin' => now()->addDays(7)]);

        $clientes = collect([
            ['DNI', '45871236', 'Ana Torres Quispe', 'ana.torres@example.pe', '987654321', 'Miraflores'],
            ['DNI', '70214589', 'Luis Ramírez Soto', 'luis.ramirez@example.pe', '912345678', 'Surco'],
            ['RUC', '20601234567', 'Comercial Andina S.A.C.', 'compras@andina.example.pe', '014567890', 'San Isidro'],
        ])->map(fn ($c) => Cliente::create(['tipo_documento' => $c[0], 'numero_documento' => $c[1], 'nombre' => $c[2], 'email' => $c[3], 'telefono' => $c[4], 'distrito' => $c[5], 'direccion' => 'Av. Principal 123']));

        $gestor = app(GestorPedidos::class);
        $web = Plataforma::where('nombre', 'Tienda web')->value('id');
        $yape = MetodoPago::where('tipo', 'billetera')->value('id');
        $p1 = $gestor->crear(['cliente_id' => $clientes[0]->id, 'items' => [['producto_id' => 1, 'cantidad' => 1], ['producto_id' => 4, 'cantidad' => 2]],
            'tarifa_envio_id' => 1, 'plataforma_id' => $web, 'metodo_pago_id' => $yape, 'registrar_pago' => true, 'direccion_envio' => 'Av. Larco 345', 'distrito' => 'Miraflores']);
        $gestor->cambiarEstado($p1, EstadoPedido::where('slug', 'pagado')->first());
        $gestor->crear(['cliente_id' => $clientes[1]->id, 'items' => [['producto_id' => 2, 'cantidad' => 1]], 'cupon' => 'BIENVENIDO10',
            'tarifa_envio_id' => 1, 'plataforma_id' => Plataforma::where('nombre', 'WhatsApp')->value('id'), 'metodo_pago_id' => $yape]);
        $gestor->crear(['cliente_id' => $clientes[2]->id, 'items' => [['producto_id' => 5, 'cantidad' => 2]],
            'plataforma_id' => Plataforma::where('nombre', 'Tienda física')->value('id'), 'metodo_pago_id' => MetodoPago::where('tipo', 'efectivo')->value('id'), 'registrar_pago' => true]);

        $anterior ? auth()->setUser($anterior) : auth()->forgetUser();
    }
}
