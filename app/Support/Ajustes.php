<?php

namespace App\Support;

use App\Models\Configuracion;
use Illuminate\Support\Carbon;

/**
 * Pantallas de ajustes de Configuración (formularios clave => valor).
 *
 * Campos: 'campo' => [tipo, etiqueta, reglas, opciones extra, valor por defecto]
 * Leer un ajuste en cualquier parte:  Ajustes::get('tienda.nombre')
 */
class Ajustes
{
    public const ZONAS_HORARIAS = [
        'America/Lima' => 'Perú (Lima) UTC-5',
        'America/Bogota' => 'Colombia (Bogotá) UTC-5',
        'America/Guayaquil' => 'Ecuador (Guayaquil) UTC-5',
        'America/Mexico_City' => 'México (CDMX) UTC-6',
        'America/La_Paz' => 'Bolivia (La Paz) UTC-4',
        'America/Santiago' => 'Chile (Santiago)',
        'America/Argentina/Buenos_Aires' => 'Argentina (Buenos Aires) UTC-3',
        'America/New_York' => 'EE. UU. (Nueva York)',
        'Europe/Madrid' => 'España (Madrid)',
        'UTC' => 'UTC',
    ];

    public static function grupos(): array
    {
        return [
            'tienda' => [
                'titulo' => 'Datos de la tienda', 'icono' => 'fas fa-store',
                'descripcion' => 'Se muestran en el panel (título y logo), en los comprobantes y en los correos.',
                'campos' => [
                    'nombre' => ['text', 'Nombre comercial', 'required|string|max:100', [], 'Tienda Virtual'],
                    'razon_social' => ['text', 'Razón social', 'nullable|string|max:150', [], ''],
                    'ruc' => ['text', 'RUC', 'nullable|digits:11', [], ''],
                    'email' => ['email', 'Correo de contacto', 'nullable|email|max:150', [], ''],
                    'telefono' => ['text', 'Teléfono', 'nullable|string|max:30', [], ''],
                    'whatsapp' => ['text', 'WhatsApp', 'nullable|string|max:20', ['placeholder' => '51987654321'], ''],
                    'direccion' => ['text', 'Dirección', 'nullable|string|max:255', [], ''],
                    'logo' => ['imagen', 'Logo', 'image|max:2048', ['carpeta' => 'tienda', 'ayuda' => 'Aparece en el menú lateral, el login y los comprobantes.'], ''],
                    'color' => ['color', 'Color principal del panel', 'nullable|regex:/^#[0-9a-fA-F]{6}$/', ['ayuda' => 'Botones, enlaces, menú activo y login. El modo oscuro se activa con la luna de la barra superior.'], '#4f46e5'],
                ],
            ],
            'tienda-online' => [
                'titulo' => 'Tienda online', 'icono' => 'fas fa-shopping-bag',
                'descripcion' => 'La tienda pública que ven tus clientes en la dirección principal del sitio. Usa tus productos, banners, cupones, tarifas de envío y métodos de pago.',
                'campos' => [
                    'activa' => ['checkbox', 'Tienda abierta al público', 'nullable', [], '1'],
                    'titulo_portada' => ['text', 'Título de la portada', 'nullable|string|max:120', ['ayuda' => 'Se muestra si no tienes banners en el carrusel principal.'], 'Todo lo que buscas, en un solo lugar'],
                    'subtitulo_portada' => ['text', 'Subtítulo de la portada', 'nullable|string|max:200', [], 'Compra en línea y recibe tu pedido en casa o recógelo en tienda.'],
                    'aviso_superior' => ['text', 'Aviso de la barra superior', 'nullable|string|max:150', ['placeholder' => 'Envío gratis por compras desde S/ 150'], ''],
                    'monto_minimo' => ['decimal', 'Compra mínima (S/)', 'required|numeric|min:0', ['ayuda' => '0 = sin mínimo.'], '0'],
                    'recojo_tienda' => ['checkbox', 'Permitir recojo en tienda', 'nullable', [], '1'],
                    'compra_invitado' => ['checkbox', 'Permitir comprar sin crear cuenta', 'nullable', [], '1'],
                    'mostrar_agotados' => ['checkbox', 'Mostrar productos agotados en el catálogo', 'nullable', [], '1'],
                    'terminos' => ['textarea', 'Términos y condiciones / políticas de cambio', 'nullable|string|max:5000', ['filas' => 6], ''],
                ],
            ],
            'idioma' => [
                'titulo' => 'Idiomas', 'icono' => 'fas fa-language',
                'descripcion' => 'Idioma del panel (menús de AdminLTE, mensajes y validaciones) y formato de fechas.',
                'campos' => [
                    'idioma' => ['select', 'Idioma del panel', 'required|in:es,en', ['opciones' => ['es' => 'Español', 'en' => 'English']], 'es'],
                    'formato_fecha' => ['select', 'Formato de fecha', 'required|in:d/m/Y,Y-m-d,m/d/Y', ['opciones' => ['d/m/Y' => '31/12/2026', 'Y-m-d' => '2026-12-31', 'm/d/Y' => '12/31/2026']], 'd/m/Y'],
                ],
            ],
            'zona-horaria' => [
                'titulo' => 'Zona horaria', 'icono' => 'fas fa-clock',
                'descripcion' => 'Hora usada en pedidos, reportes y tareas programadas.',
                'campos' => [
                    'zona' => ['select', 'Zona horaria', 'required|timezone', ['opciones' => self::ZONAS_HORARIAS], 'America/Lima'],
                ],
            ],
            'facturacion' => [
                'titulo' => 'Facturación', 'icono' => 'fas fa-file-invoice-dollar',
                'descripcion' => 'Series y correlativos. Al imprimir el comprobante de un pedido por primera vez se le asigna el siguiente número.',
                'campos' => [
                    'tipo_defecto' => ['select', 'Comprobante por defecto', 'required|in:boleta,factura,nota', ['opciones' => ['boleta' => 'Boleta de venta', 'factura' => 'Factura', 'nota' => 'Nota de venta']], 'boleta'],
                    'igv' => ['decimal', 'IGV (%)', 'required|numeric|min:0|max:100', [], '18'],
                    'serie_boleta' => ['text', 'Serie de boletas', 'required|string|size:4|starts_with:B', ['mayusculas' => true], 'B001'],
                    'correlativo_boleta' => ['number', 'Último n.° de boleta', 'required|integer|min:0', [], '0'],
                    'serie_factura' => ['text', 'Serie de facturas', 'required|string|size:4|starts_with:F', ['mayusculas' => true], 'F001'],
                    'correlativo_factura' => ['number', 'Último n.° de factura', 'required|integer|min:0', [], '0'],
                    'serie_nota' => ['text', 'Serie de notas de venta', 'required|string|size:4', ['mayusculas' => true], 'NV01'],
                    'correlativo_nota' => ['number', 'Último n.° de nota de venta', 'required|integer|min:0', [], '0'],
                ],
            ],
            'notificaciones' => [
                'titulo' => 'Notificaciones push', 'icono' => 'fas fa-bell',
                'descripcion' => 'Avisos en la campana de la barra superior del panel. Se actualizan solos cada minuto.',
                'campos' => [
                    'pedidos_nuevos' => ['checkbox', 'Pedidos nuevos sin atender', 'nullable', [], '1'],
                    'stock_bajo' => ['checkbox', 'Productos con stock bajo', 'nullable', [], '1'],
                    'reclamos' => ['checkbox', 'Devoluciones y reclamos abiertos', 'nullable', [], '1'],
                    'pagos_pendientes' => ['checkbox', 'Pagos pendientes de aprobar', 'nullable', [], '1'],
                ],
            ],
            'plantillas-pdf' => [
                'titulo' => 'Plantillas de boleta/factura', 'icono' => 'fas fa-file-pdf',
                'descripcion' => 'Diseño del comprobante que se imprime desde el detalle de un pedido (botón "Comprobante").',
                'vista_previa' => true,
                'campos' => [
                    'formato' => ['select', 'Formato por defecto', 'required|in:a4,ticket', ['opciones' => ['a4' => 'Hoja A4', 'ticket' => 'Ticket 80 mm']], 'a4'],
                    'color' => ['color', 'Color principal', 'required|regex:/^#[0-9a-fA-F]{6}$/', [], '#007bff'],
                    'mostrar_logo' => ['checkbox', 'Mostrar logo', 'nullable', [], '1'],
                    'pie' => ['textarea', 'Texto al pie', 'nullable|string|max:500', [], 'Gracias por su compra.'],
                ],
            ],
            'mantenimiento' => [
                'titulo' => 'Modo mantenimiento', 'icono' => 'fas fa-tools',
                'descripcion' => 'Mientras esté activo, solo los usuarios con rol ADMINISTRADOR pueden usar el panel. El resto verá el mensaje.',
                'campos' => [
                    'activo' => ['checkbox', 'Activar modo mantenimiento', 'nullable', [], '0'],
                    'mensaje' => ['textarea', 'Mensaje para los usuarios', 'nullable|string|max:500', [], 'Estamos realizando mejoras en el sistema. Vuelve en unos minutos.'],
                ],
            ],
            'integraciones' => [
                'titulo' => 'Integraciones / API', 'icono' => 'fas fa-plug',
                'descripcion' => 'Conecta otros sistemas: API de solo lectura con token y aviso (webhook) cuando se crea o cambia un pedido.',
                'integraciones' => true,
                'campos' => [
                    'api_activa' => ['checkbox', 'Activar API de solo lectura', 'nullable', [], '0'],
                    'api_token' => ['text', 'Token de la API', 'nullable|string|min:20|max:100', ['ayuda' => 'Envíalo en la cabecera: Authorization: Bearer TOKEN'], ''],
                    'webhook_url' => ['text', 'URL del webhook', 'nullable|url|max:255', ['ayuda' => 'Recibe un POST en JSON con el pedido (eventos pedido.creado y pedido.estado).'], ''],
                    'webhook_secreto' => ['text', 'Secreto del webhook', 'nullable|string|max:100', ['ayuda' => 'Se envía la firma HMAC-SHA256 en la cabecera X-Firma.'], ''],
                ],
            ],
            'comisiones' => [
                'titulo' => 'Comisiones', 'icono' => 'fas fa-percentage',
                'descripcion' => 'Comisión que gana cada vendedor (usuario que registra el pedido).',
                'campos' => [
                    'porcentaje' => ['decimal', 'Comisión del vendedor (%)', 'required|numeric|min:0|max:100', [], '3'],
                    'base' => ['select', 'Calcular sobre', 'required|in:subtotal,total', ['opciones' => ['subtotal' => 'Subtotal (sin envío)', 'total' => 'Total del pedido']], 'subtotal'],
                ],
            ],
        ];
    }

    public static function grupo(string $grupo): ?array
    {
        return self::grupos()[$grupo] ?? null;
    }

    public static function get(string $clave, $porDefecto = null)
    {
        $guardados = Configuracion::todos();
        if (array_key_exists($clave, $guardados)) {
            return $guardados[$clave];
        }
        [$grupo, $campo] = explode('.', $clave, 2) + [1 => null];

        return self::grupos()[$grupo]['campos'][$campo][4] ?? $porDefecto;
    }

    public static function bool(string $clave): bool
    {
        return (bool) (int) self::get($clave, '0');
    }

    public static function valores(string $grupo): array
    {
        return collect(self::grupo($grupo)['campos'] ?? [])->keys()
            ->mapWithKeys(fn ($campo) => [$campo => self::get("{$grupo}.{$campo}")])->all();
    }

    public static function logoUrl(): string
    {
        return Archivos::url(self::get('tienda.logo')) ?? asset('vendor/adminlte/dist/img/AdminLTELogo.png');
    }

    public static function fecha($fecha, bool $hora = false): string
    {
        if (! $fecha) {
            return '—';
        }

        return Carbon::parse($fecha)->format(self::get('idioma.formato_fecha').($hora ? ' H:i' : ''));
    }
}
