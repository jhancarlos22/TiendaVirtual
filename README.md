# Tienda Virtual — Panel de administración

**Tienda en línea** para tus clientes (en `/`) y panel en **Laravel 13 + AdminLTE 3** (en `/admin`) para administrar la tienda: productos con variantes e inventario, pedidos, clientes, pagos, envíos, promociones, usuarios con roles y la configuración general.

## Instalación

```bash
composer install
cp .env.example .env          # solo si no tienes .env
php artisan key:generate      # solo si no tienes APP_KEY
php artisan migrate --seed    # crea las tablas, roles y datos base
php artisan serve
```

- **Proyecto nuevo:** se crea el usuario `admin@admin.com` / `12345678`. Cámbiale la contraseña en **Mi perfil**.
- **Actualización de una versión anterior:** los usuarios que ya existían sin rol pasan a tener el rol **ADMINISTRADOR**. No se crea otro usuario.
- **Datos de prueba (opcional):** `php artisan db:seed --class=DemoSeeder` agrega productos, clientes y pedidos de ejemplo. Solo se cargan si todavía no hay productos.
- **Tareas programadas:** en tu PC deja corriendo `php artisan schedule:work`. En el servidor, agrega al cron:
  `* * * * * cd /ruta/del/proyecto && php artisan schedule:run >> /dev/null 2>&1`
- **Imágenes:** se guardan en `public/uploads`, así que **no** necesitas `php artisan storage:link`.
- **Pruebas:** `php artisan test` ejecuta 52 pruebas que cubren el panel y la tienda.
- **Tienda pública:** se abre en la dirección principal del sitio; el panel está en `/admin`. Se configura en *Configuración › Tienda online*. Detalle en `docs/CAMBIOS.md`.
- **Apariencia:** el color principal se cambia en *Configuración › Datos de la tienda*; el modo oscuro, con la luna de la barra superior. Estilos en `public/css/tienda.css`, JavaScript común en `public/js/tienda.js`.
- **Exportar:** Productos, Pedidos y Clientes tienen botón **Excel** que descarga el listado con los filtros aplicados.

## Módulos (uno por sección del menú)

| Módulo | Qué incluye | Permiso |
|---|---|---|
| **Reportes** | Ventas, utilidad y margen por periodo con comparación; por producto, categoría, vendedor, canal y método de pago; mejores clientes; productos sin ventas; todo exportable a Excel | `modulo.reportes` |
| **Dashboard** | Ventas del mes, pedidos por atender, gráfico de 14 días, más vendidos, stock bajo | `modulo.dashboard` |
| **Productos** | Productos (imagen, SKU, precio, costo y margen), categorías y subcategorías, marcas, unidades SUNAT, atributos y variantes, inventario con kárdex | `modulo.productos` |
| **Pedidos** | Nuevo pedido con totales en vivo, estados configurables, historial, comprobante imprimible (boleta, factura o nota de venta), devoluciones y reclamos | `modulo.pedidos` |
| **Clientes** | Registro con DNI/RUC, historial de compras y total comprado | `modulo.clientes` |
| **Pagos** | Pasarelas (clave secreta cifrada y comisión) y transacciones (cobros, reembolsos y aprobación de pendientes) | `modulo.pagos` |
| **Envíos** | Zonas, transportistas (enlace de seguimiento) y tarifas (con envío gratis desde un monto) | `modulo.envios` |
| **Promociones** | Cupones, descuentos automáticos por fechas y banners | `modulo.promociones` |
| **Usuarios** | Personal con cuenta de acceso, roles y permisos por módulo, activar/desactivar, Mi perfil | `modulo.usuarios` |
| **Configuración** | Las 26 opciones del panel (ver abajo) | `modulo.configuracion` |

El rol **ADMINISTRADOR** siempre tiene acceso a todo. Los demás roles (VENDEDOR, ALMACENERO, REPARTIDOR...) se editan en **Usuarios › Roles y permisos**.

### Configuración

| Grupo | Opciones |
|---|---|
| General | Datos de la tienda (nombre y logo en el panel), Monedas, Idiomas, Zona horaria, Plataformas de venta |
| Catálogo | Categorías, Atributos y variantes, Unidades de medida, Marcas |
| Pagos | Pasarelas, Métodos de pago, Comisiones de vendedores (con reporte), Facturación (series y correlativos) |
| Envíos | Zonas, Transportistas, Tarifas |
| Notificaciones y plantillas | Emails transaccionales (con variables), Notificaciones de la campana, Plantilla del comprobante |
| Avanzado | Tareas programadas, Modo mantenimiento, Copias de seguridad, Integraciones / API (token + webhook) |

## Cómo está organizado el código

```
app/
├── Http/Controllers/
│   ├── Auth/                     Login, recuperar contraseña (vistas de AdminLTE)
│   ├── Api/                      API de solo lectura (Integraciones)
│   └── Admin/
│       ├── DashboardController, NotificacionController, CatalogoController (catálogos genéricos)
│       ├── Productos/            ProductoController, VarianteController, AtributoController, InventarioController
│       ├── Pedidos/              PedidoController, DevolucionController
│       ├── Clientes/             ClienteController
│       ├── Pagos/                TransaccionController
│       ├── Usuarios/             UsuarioController, RolController, PerfilController
│       └── Configuracion/        ConfiguracionController, AjustesController, ComisionController,
│                                 TareaProgramadaController, CopiaSeguridadController
├── Http/Middleware/              UsuarioActivo, ModoMantenimiento, TokenApi
├── Models/                       Un modelo por tabla
├── Services/                     Reglas de negocio
│   ├── GestorPedidos             totales, stock, estados, pagos
│   ├── Inventario                todo movimiento de stock queda en el kárdex
│   ├── Facturacion               numeración de comprobantes e IGV
│   ├── Notificador               correos al cliente y webhook
│   ├── TareasProgramadas, CopiasSeguridad
└── Support/
    ├── Catalogos.php             definición de las pantallas "listado + modal"
    ├── Ajustes.php               definición de las pantallas de ajustes
    ├── Archivos.php              subida de imágenes a public/uploads
    ├── ExportarCsv.php           descarga de listados para Excel
    └── NumeroALetras.php         "CIENTO DIECIOCHO CON 00/100 SOLES"

routes/
├── web.php                       login y grupo del panel
├── api.php                       API /api/v1
├── console.php                   programador de tareas
└── admin/                        un archivo por módulo: productos.php, pedidos.php, clientes.php,
                                  pagos.php, envios.php, promociones.php, usuarios.php,
                                  configuracion.php, perfil.php

resources/views/
├── layouts/admin.blade.php       layout base (extiende AdminLTE): alertas, eliminar, modales
├── components/admin/             encabezado con migas de pan, campo de formulario genérico
└── admin/                        una carpeta por módulo, con el mismo nombre

database/
├── migrations/                   una migración por módulo (2026_11_03_1000xx_...)
└── seeders/                      RolesPermisosSeeder, DatosBaseSeeder, DemoSeeder

docs/                             diagrama.dbml (pégalo en dbdiagram.io), comandos-laravel.txt
tests/Feature/                    pruebas por módulo
```

### Agregar un catálogo nuevo (listado + modal)

Para una tabla sencilla no hace falta crear un controlador ni una vista:

1. Crea la migración y el modelo.
2. Agrega su definición en `app/Support/Catalogos.php`, indicando a qué módulo pertenece y cuáles son sus campos.
3. Enlázalo en el menú (`config/adminlte.php`) con la ruta `admin.{modulo}.{slug}.index`.

## Reglas importantes

- El **stock** solo cambia por movimientos de inventario: ventas, cancelaciones, devoluciones, entradas, salidas y ajustes. Todos quedan registrados en el kárdex.
- Un estado de pedido marcado como **"repone stock"** (Cancelado) devuelve los productos al inventario. Si el pedido se reactiva, el stock se vuelve a descontar.
- Los productos, clientes y usuarios que tienen ventas **se desactivan en lugar de eliminarse**.
- Los precios **incluyen IGV**. El comprobante muestra el desglose (op. gravada + IGV) según el porcentaje de **Facturación**.
- Los correos usan el `MAIL_MAILER` del `.env`. Con `log` se guardan en `storage/logs/laravel.log` en vez de enviarse.
