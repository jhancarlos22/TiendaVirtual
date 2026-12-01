<?php

namespace App\Support;

use App\Http\Controllers\Admin\CatalogoController;
use App\Models;
use Illuminate\Support\Facades\Route;

/**
 * Catálogos del panel: pantallas de "listado + nuevo/editar/eliminar" en ventana modal.
 *
 * Cada catálogo pertenece a un MÓDULO del menú (productos, envios, promociones, pagos,
 * pedidos, configuracion) y se registra con la URL admin/{modulo}/{slug}.
 *
 * Campos: 'campo' => [tipo, etiqueta, reglas, opciones extra]
 *   Tipos: text, email, number, decimal, date, datetime, textarea, checkbox, color,
 *          select (opciones => [valor => texto]), modelo (opciones => clase del modelo, 'mostrar' => atributo),
 *          imagen, secreto (no se muestra; vacío = no cambiar).
 */
class Catalogos
{
    public static function todos(): array
    {
        return [
            /* ============================ PRODUCTOS ============================ */
            'categorias' => [
                'modulo' => 'productos', 'modelo' => Models\Categoria::class,
                'titulo' => 'Categorías', 'singular' => 'categoría', 'femenino' => true, 'icono' => 'fas fa-tags',
                'descripcion' => 'Organiza los productos. Una categoría puede tener una categoría padre (subcategorías).',
                'orden' => ['orden', 'asc'], 'con' => ['padre'], 'contar' => 'productos',
                'campos' => [
                    'nombre' => ['text', 'Nombre', 'required|string|max:120'],
                    'parent_id' => ['modelo', 'Categoría padre', 'nullable|exists:categorias,id', ['modelo' => Models\Categoria::class, 'mostrar' => 'nombre', 'vacio' => '— Ninguna (principal) —']],
                    'descripcion' => ['text', 'Descripción', 'nullable|string|max:255'],
                    'orden' => ['number', 'Orden', 'required|integer|min:0'],
                    'activo' => ['checkbox', 'Activa'],
                ],
                'slug' => 'nombre',
            ],
            'marcas' => [
                'modulo' => 'productos', 'modelo' => Models\Marca::class,
                'titulo' => 'Marcas', 'singular' => 'marca', 'femenino' => true, 'icono' => 'fas fa-copyright',
                'descripcion' => 'Marcas de los productos.', 'orden' => ['nombre', 'asc'], 'contar' => 'productos',
                'campos' => [
                    'nombre' => ['text', 'Nombre', 'required|string|max:120|unique:marcas,nombre,{id}'],
                    'activo' => ['checkbox', 'Activa'],
                ],
            ],
            'unidades' => [
                'modulo' => 'productos', 'modelo' => Models\Unidad::class,
                'titulo' => 'Unidades de medida', 'singular' => 'unidad', 'femenino' => true, 'icono' => 'fas fa-ruler',
                'descripcion' => 'Unidades de venta con su código SUNAT (catálogo N.° 03).', 'orden' => ['nombre', 'asc'], 'contar' => 'productos',
                'campos' => [
                    'codigo' => ['text', 'Código SUNAT', 'required|string|max:5|unique:unidades,codigo,{id}', ['ayuda' => 'Ej.: NIU (unidad), KGM (kilogramo), BX (caja).']],
                    'nombre' => ['text', 'Nombre', 'required|string|max:60'],
                    'abreviatura' => ['text', 'Abreviatura', 'required|string|max:10'],
                    'activo' => ['checkbox', 'Activa'],
                ],
            ],

            /* ============================= PEDIDOS ============================= */
            'estados' => [
                'modulo' => 'pedidos', 'modelo' => Models\EstadoPedido::class,
                'titulo' => 'Estados de pedido', 'singular' => 'estado', 'icono' => 'fas fa-tasks',
                'descripcion' => 'Etapas por las que pasa un pedido. Puedes indicar qué estado repone el stock (p. ej. Cancelado) y cuál avisa al cliente por correo.',
                'orden' => ['orden', 'asc'], 'contar' => 'pedidos',
                'campos' => [
                    'nombre' => ['text', 'Nombre', 'required|string|max:60'],
                    'color' => ['select', 'Color', 'required|in:'.implode(',', array_keys(Models\EstadoPedido::COLORES)), ['opciones' => Models\EstadoPedido::COLORES, 'insignia' => true]],
                    'orden' => ['number', 'Orden', 'required|integer|min:0'],
                    'es_inicial' => ['checkbox', 'Estado inicial de los pedidos nuevos'],
                    'es_final' => ['checkbox', 'Estado final (el pedido ya no cambia)'],
                    'devuelve_stock' => ['checkbox', 'Al pasar a este estado se repone el stock'],
                    'notificar_cliente' => ['checkbox', 'Enviar correo al cliente'],
                ],
                'slug' => 'nombre',
            ],

            /* ============================== PAGOS ============================== */
            'pasarelas' => [
                'modulo' => 'pagos', 'modelo' => Models\PasarelaPago::class,
                'titulo' => 'Pasarelas de pago', 'singular' => 'pasarela', 'femenino' => true, 'icono' => 'fas fa-plug',
                'descripcion' => 'Credenciales de tus proveedores de cobro. La clave secreta se guarda cifrada y la comisión se descuenta en cada transacción.',
                'orden' => ['nombre', 'asc'], 'contar' => 'metodos',
                'campos' => [
                    'nombre' => ['text', 'Nombre', 'required|string|max:80'],
                    'proveedor' => ['select', 'Proveedor', 'required|in:'.implode(',', array_keys(Models\PasarelaPago::PROVEEDORES)), ['opciones' => Models\PasarelaPago::PROVEEDORES]],
                    'modo' => ['select', 'Modo', 'required|in:prueba,produccion', ['opciones' => ['prueba' => 'Pruebas', 'produccion' => 'Producción']]],
                    'clave_publica' => ['text', 'Clave pública', 'nullable|string|max:255', ['oculto_tabla' => true]],
                    'clave_secreta' => ['secreto', 'Clave secreta', 'nullable|string|max:255', ['ayuda' => 'Déjala vacía para conservar la actual.']],
                    'comision_porcentaje' => ['decimal', 'Comisión (%)', 'required|numeric|min:0|max:100'],
                    'comision_fija' => ['decimal', 'Comisión fija (S/)', 'required|numeric|min:0'],
                    'activo' => ['checkbox', 'Activa'],
                ],
            ],

            /* ============================= ENVÍOS ============================== */
            'zonas' => [
                'modulo' => 'envios', 'modelo' => Models\ZonaEnvio::class,
                'titulo' => 'Zonas de envío', 'singular' => 'zona', 'femenino' => true, 'icono' => 'fas fa-map-marked-alt',
                'descripcion' => 'Agrupa los distritos a los que entregas. Cada zona tiene sus tarifas.',
                'orden' => ['nombre', 'asc'], 'contar' => 'tarifas',
                'campos' => [
                    'nombre' => ['text', 'Nombre', 'required|string|max:100'],
                    'departamento' => ['text', 'Departamento', 'nullable|string|max:60'],
                    'distritos' => ['textarea', 'Distritos (separados por comas)', 'nullable|string|max:3000'],
                    'activo' => ['checkbox', 'Activa'],
                ],
            ],
            'transportistas' => [
                'modulo' => 'envios', 'modelo' => Models\Transportista::class,
                'titulo' => 'Transportistas', 'singular' => 'transportista', 'icono' => 'fas fa-shipping-fast',
                'descripcion' => 'Empresas o repartidores que entregan los pedidos.', 'orden' => ['nombre', 'asc'], 'contar' => 'tarifas',
                'campos' => [
                    'nombre' => ['text', 'Nombre', 'required|string|max:100'],
                    'ruc' => ['text', 'RUC', 'nullable|digits:11'],
                    'telefono' => ['text', 'Teléfono', 'nullable|string|max:30'],
                    'email' => ['email', 'Correo', 'nullable|email|max:150', ['oculto_tabla' => true]],
                    'url_seguimiento' => ['text', 'URL de seguimiento', 'nullable|string|max:255', ['ayuda' => 'Usa {tracking} donde va el código. Ej.: https://olva.pe/seguimiento?codigo={tracking}', 'oculto_tabla' => true]],
                    'activo' => ['checkbox', 'Activo'],
                ],
            ],
            'tarifas' => [
                'modulo' => 'envios', 'modelo' => Models\TarifaEnvio::class,
                'titulo' => 'Tarifas de envío', 'singular' => 'tarifa', 'femenino' => true, 'icono' => 'fas fa-money-check-alt',
                'descripcion' => 'Costo de envío por zona y transportista. Se aplica al registrar un pedido.',
                'orden' => ['zona_envio_id', 'asc'], 'con' => ['zona', 'transportista'],
                'campos' => [
                    'zona_envio_id' => ['modelo', 'Zona', 'required|exists:zonas_envio,id', ['modelo' => Models\ZonaEnvio::class, 'mostrar' => 'nombre', 'relacion' => 'zona']],
                    'transportista_id' => ['modelo', 'Transportista', 'nullable|exists:transportistas,id', ['modelo' => Models\Transportista::class, 'mostrar' => 'nombre', 'relacion' => 'transportista', 'vacio' => '— Propio —']],
                    'nombre' => ['text', 'Servicio', 'required|string|max:100', ['ayuda' => 'Ej.: Estándar, Express, Recojo en tienda.']],
                    'precio' => ['decimal', 'Precio (S/)', 'required|numeric|min:0'],
                    'gratis_desde' => ['decimal', 'Gratis desde (S/)', 'nullable|numeric|min:0', ['ayuda' => 'Vacío = nunca gratis.']],
                    'dias_min' => ['number', 'Días mín.', 'required|integer|min:0|max:60'],
                    'dias_max' => ['number', 'Días máx.', 'required|integer|min:0|max:60|gte:dias_min'],
                    'activo' => ['checkbox', 'Activa'],
                ],
            ],

            /* =========================== PROMOCIONES =========================== */
            'cupones' => [
                'modulo' => 'promociones', 'modelo' => Models\Cupon::class,
                'titulo' => 'Cupones', 'singular' => 'cupón', 'icono' => 'fas fa-ticket-alt',
                'descripcion' => 'Códigos de descuento que se aplican al registrar un pedido.', 'orden' => ['created_at', 'desc'],
                'campos' => [
                    'codigo' => ['text', 'Código', 'required|alpha_dash|max:40|unique:cupones,codigo,{id}', ['mayusculas' => true]],
                    'tipo' => ['select', 'Tipo', 'required|in:porcentaje,monto', ['opciones' => ['porcentaje' => 'Porcentaje (%)', 'monto' => 'Monto fijo (S/)']]],
                    'valor' => ['decimal', 'Valor', 'required|numeric|min:0.01'],
                    'minimo_compra' => ['decimal', 'Compra mínima (S/)', 'required|numeric|min:0'],
                    'usos_maximos' => ['number', 'Usos máximos', 'nullable|integer|min:1', ['ayuda' => 'Vacío = ilimitado.']],
                    'usos' => ['solo_lectura', 'Usos'],
                    'fecha_inicio' => ['date', 'Desde', 'nullable|date'],
                    'fecha_fin' => ['date', 'Hasta', 'nullable|date|after_or_equal:fecha_inicio'],
                    'activo' => ['checkbox', 'Activo'],
                ],
            ],
            'descuentos' => [
                'modulo' => 'promociones', 'modelo' => Models\Descuento::class,
                'titulo' => 'Descuentos', 'singular' => 'descuento', 'icono' => 'fas fa-percent',
                'descripcion' => 'Rebajas automáticas por fechas. Se aplica el mayor descuento vigente al precio del producto.',
                'orden' => ['fecha_inicio', 'desc'], 'con' => ['categoria', 'producto'],
                'campos' => [
                    'nombre' => ['text', 'Nombre', 'required|string|max:120'],
                    'tipo' => ['select', 'Tipo', 'required|in:porcentaje,monto', ['opciones' => ['porcentaje' => 'Porcentaje (%)', 'monto' => 'Monto fijo (S/)']]],
                    'valor' => ['decimal', 'Valor', 'required|numeric|min:0.01'],
                    'aplica_a' => ['select', 'Aplica a', 'required|in:todos,categoria,producto', ['opciones' => ['todos' => 'Todos los productos', 'categoria' => 'Una categoría', 'producto' => 'Un producto']]],
                    'categoria_id' => ['modelo', 'Categoría', 'nullable|required_if:aplica_a,categoria|exists:categorias,id', ['modelo' => Models\Categoria::class, 'mostrar' => 'nombre', 'relacion' => 'categoria', 'vacio' => '—']],
                    'producto_id' => ['modelo', 'Producto', 'nullable|required_if:aplica_a,producto|exists:productos,id', ['modelo' => Models\Producto::class, 'mostrar' => 'nombre', 'relacion' => 'producto', 'vacio' => '—']],
                    'fecha_inicio' => ['datetime', 'Inicio', 'required|date'],
                    'fecha_fin' => ['datetime', 'Fin', 'required|date|after:fecha_inicio'],
                    'activo' => ['checkbox', 'Activo'],
                ],
            ],
            'banners' => [
                'modulo' => 'promociones', 'modelo' => Models\Banner::class,
                'titulo' => 'Banners', 'singular' => 'banner', 'icono' => 'fas fa-images',
                'descripcion' => 'Imágenes promocionales de la tienda, con ubicación, orden y fechas de publicación.',
                'orden' => ['orden', 'asc'],
                'campos' => [
                    'imagen' => ['imagen', 'Imagen', 'image|max:3072', ['carpeta' => 'banners', 'obligatoria' => true]],
                    'titulo' => ['text', 'Título', 'required|string|max:120'],
                    'subtitulo' => ['text', 'Subtítulo', 'nullable|string|max:200', ['oculto_tabla' => true]],
                    'enlace' => ['text', 'Enlace', 'nullable|string|max:255', ['oculto_tabla' => true]],
                    'ubicacion' => ['select', 'Ubicación', 'required|in:'.implode(',', array_keys(Models\Banner::UBICACIONES)), ['opciones' => Models\Banner::UBICACIONES]],
                    'orden' => ['number', 'Orden', 'required|integer|min:0'],
                    'fecha_inicio' => ['date', 'Desde', 'nullable|date'],
                    'fecha_fin' => ['date', 'Hasta', 'nullable|date|after_or_equal:fecha_inicio'],
                    'activo' => ['checkbox', 'Activo'],
                ],
            ],

            /* ========================== CONFIGURACIÓN ========================== */
            'monedas' => [
                'modulo' => 'configuracion', 'modelo' => Models\Moneda::class,
                'titulo' => 'Monedas', 'singular' => 'moneda', 'femenino' => true, 'icono' => 'fas fa-coins',
                'descripcion' => 'Monedas aceptadas y su tipo de cambio respecto a la moneda principal.', 'orden' => ['principal', 'desc'],
                'campos' => [
                    'codigo' => ['text', 'Código ISO', 'required|string|size:3|unique:monedas,codigo,{id}', ['mayusculas' => true]],
                    'nombre' => ['text', 'Nombre', 'required|string|max:60'],
                    'simbolo' => ['text', 'Símbolo', 'required|string|max:6'],
                    'tipo_cambio' => ['decimal', 'Tipo de cambio', 'required|numeric|min:0.0001'],
                    'principal' => ['checkbox', 'Moneda principal'],
                    'activo' => ['checkbox', 'Activa'],
                ],
                'unico_verdadero' => 'principal',
            ],
            'plataformas' => [
                'modulo' => 'configuracion', 'modelo' => Models\Plataforma::class,
                'titulo' => 'Plataformas de venta', 'singular' => 'plataforma', 'femenino' => true, 'icono' => 'fas fa-store-alt',
                'descripcion' => 'Canales por donde llegan los pedidos (web, WhatsApp, Instagram, tienda física...). Se elige al registrar un pedido.',
                'orden' => ['nombre', 'asc'],
                'campos' => [
                    'nombre' => ['text', 'Nombre', 'required|string|max:80|unique:plataformas,nombre,{id}'],
                    'url' => ['text', 'URL', 'nullable|string|max:255'],
                    'comision' => ['decimal', 'Comisión (%)', 'required|numeric|min:0|max:100'],
                    'activo' => ['checkbox', 'Activa'],
                ],
            ],
            'metodos-pago' => [
                'modulo' => 'configuracion', 'modelo' => Models\MetodoPago::class,
                'titulo' => 'Métodos de pago', 'singular' => 'método de pago', 'icono' => 'fas fa-wallet',
                'descripcion' => 'Formas de pago que se eligen en los pedidos. Si se asocia a una pasarela, sus cobros descuentan la comisión de esa pasarela.',
                'orden' => ['orden', 'asc'], 'con' => ['pasarela'],
                'campos' => [
                    'nombre' => ['text', 'Nombre', 'required|string|max:80|unique:metodos_pago,nombre,{id}'],
                    'tipo' => ['select', 'Tipo', 'required|in:'.implode(',', array_keys(Models\MetodoPago::TIPOS)), ['opciones' => Models\MetodoPago::TIPOS]],
                    'pasarela_pago_id' => ['modelo', 'Pasarela', 'nullable|exists:pasarelas_pago,id', ['modelo' => Models\PasarelaPago::class, 'mostrar' => 'nombre', 'relacion' => 'pasarela', 'vacio' => '— Sin pasarela —']],
                    'instrucciones' => ['textarea', 'Instrucciones', 'nullable|string|max:500', ['ayuda' => 'Ej.: "Yapea al 987 654 321".']],
                    'orden' => ['number', 'Orden', 'required|integer|min:0'],
                    'activo' => ['checkbox', 'Activo'],
                ],
            ],
            'emails' => [
                'modulo' => 'configuracion', 'modelo' => Models\PlantillaEmail::class,
                'titulo' => 'Emails transaccionales', 'singular' => 'plantilla', 'femenino' => true, 'icono' => 'fas fa-envelope-open-text',
                'descripcion' => 'Correos automáticos al cliente. Variables: '.Models\PlantillaEmail::VARIABLES.'.',
                'orden' => ['evento', 'asc'],
                'campos' => [
                    'evento' => ['select', 'Evento', 'required|in:'.implode(',', array_keys(Models\PlantillaEmail::EVENTOS)).'|unique:plantillas_email,evento,{id}', ['opciones' => Models\PlantillaEmail::EVENTOS]],
                    'asunto' => ['text', 'Asunto', 'required|string|max:150'],
                    'cuerpo' => ['textarea', 'Mensaje', 'required|string|max:5000', ['filas' => 8]],
                    'activo' => ['checkbox', 'Activa'],
                ],
            ],
        ];
    }

    public static function get(string $clave): ?array
    {
        return self::todos()[$clave] ?? null;
    }

    /** Catálogos de un módulo: [slug => definición]. */
    public static function delModulo(string $modulo): array
    {
        return array_filter(self::todos(), fn ($d) => $d['modulo'] === $modulo);
    }

    /** Registra las rutas index/store/update/destroy de los catálogos del módulo (dentro del grupo admin.{modulo}.). */
    public static function rutas(string $modulo): void
    {
        $controlador = CatalogoController::class;
        foreach (array_keys(self::delModulo($modulo)) as $slug) {
            Route::get($slug, [$controlador, 'index'])->defaults('catalogo', $slug)->name("{$slug}.index");
            Route::post($slug, [$controlador, 'store'])->defaults('catalogo', $slug)->name("{$slug}.store");
            Route::put("{$slug}/{id}", [$controlador, 'update'])->defaults('catalogo', $slug)->whereNumber('id')->name("{$slug}.update");
            Route::delete("{$slug}/{id}", [$controlador, 'destroy'])->defaults('catalogo', $slug)->whereNumber('id')->name("{$slug}.destroy");
        }
    }

    /** Nombre de ruta de un catálogo, p. ej. admin.envios.zonas.index */
    public static function ruta(string $slug, string $accion = 'index'): string
    {
        return 'admin.'.self::get($slug)['modulo'].'.'.$slug.'.'.$accion;
    }
}
