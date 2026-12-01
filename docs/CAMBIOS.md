# Reportes de ventas y utilidad — 30/11/2026

Nuevo módulo **Reportes** en el menú (permiso `modulo.reportes`; el ADMINISTRADOR lo tiene siempre, a otros roles se les da en *Usuarios › Roles y permisos*).

- **Periodo:** atajos (Hoy, 7 días, Este mes, Mes anterior, 90 días, Este año) o fechas libres. Todo se compara con el mismo número de días anteriores.
- **Indicadores:** ventas, utilidad bruta y margen, pedidos y ticket promedio, unidades y clientes.
- **Gráfico** de ventas y utilidad por día (por mes si el periodo pasa de 92 días).
- **Cómo se calcula:** venta de productos − descuentos − costo de lo vendido = utilidad bruta. Los envíos se muestran aparte.
- **Detalle:** productos más vendidos (con costo, utilidad y margen), por categoría (con gráfico), por vendedor, por canal de venta, por método de pago, mejores clientes y productos sin ventas con el dinero parado en stock.
- **Excel** en cada sección.
- No cuenta pedidos cancelados (estados que devuelven stock); indica cuántos hubo.

**Costo de cada venta:** ahora cada línea de pedido guarda el precio de compra al momento de vender (`pedido_items.costo`). Así la utilidad pasada no cambia si actualizas el costo de un producto. Las ventas anteriores a esta versión toman el precio de compra actual.

Archivos: `app/Services/Reportes.php`, `app/Http/Controllers/Admin/ReporteController.php`, `routes/admin/reportes.php`, `resources/views/admin/reportes/index.blade.php`, migración `2026_11_30_110000_add_costo_to_pedido_items_table.php`, `tests/Feature/ReportesTest.php` (4 pruebas; total 52).

**Al actualizar ejecuta `php artisan migrate`.**

# Tienda pública — 30/11/2026

## Qué hay
La tienda que ven tus clientes vive en la **dirección principal** del sitio (`/`). El panel pasó a **`/admin`** (el login del personal sigue en `/login`). En la barra superior del panel hay un enlace **Ver tienda**.

| Página | URL | Qué hace |
|---|---|---|
| Portada | `/` | Carrusel de banners (o portada con texto), beneficios, categorías, ofertas, destacados y novedades. Banner emergente una vez por visita. |
| Catálogo | `/catalogo` | Búsqueda, filtros por categoría/subcategoría, marca, precio y stock; orden por precio, nombre o recientes. |
| Producto | `/producto/{slug}` | Precio con descuento vigente, elección de variantes (talla, color con muestra), stock en vivo, "Agregar" y "Comprar ya", relacionados. |
| Carrito | `/carrito` | Cantidades, quitar, cupón. Los totales usan las mismas reglas que el panel. |
| Checkout | `/checkout` | Datos, envío por zona (con envío gratis desde un monto) o recojo en tienda, método de pago, notas, términos. Totales en vivo. |
| Pedido | `/pedido/{codigo}` | Confirmación, línea de tiempo del estado, instrucciones de pago, botón de WhatsApp y enlace de seguimiento. |
| Seguimiento | `/seguimiento` | Buscar un pedido con su código y el n.° de documento. |
| Mi cuenta | `/cuenta` | Registro, ingreso, mis pedidos, datos de entrega y cambio de contraseña. |

## Cómo funciona
- Los pedidos de la tienda llegan al panel como cualquier otro, con plataforma **Tienda web**, y aparecen en la campana como pedidos nuevos. Descuentan stock, usan cupones y envían el correo de "pedido creado".
- **Configuración › Tienda online**: abrir/cerrar la tienda, textos de portada, aviso superior, compra mínima, recojo en tienda, compra sin cuenta, mostrar agotados y términos y condiciones.
- Los datos de contacto, logo, WhatsApp y color salen de **Configuración › Datos de la tienda**. Las instrucciones de cada método de pago (n.° de Yape, cuenta bancaria) se escriben en **Configuración › Métodos de pago**.
- Si la tienda está cerrada o en modo mantenimiento, los clientes ven un aviso; el ADMINISTRADOR con sesión la sigue viendo.

## Seguridad
- Los clientes tienen su propio inicio de sesión (guard `cliente`, tabla `clientes`), separado del personal. Un cliente no puede entrar al panel.
- Los códigos de pedido son correlativos, por eso el detalle solo se abre con un **enlace firmado** o con la sesión del dueño.
- Comprar sin cuenta con un DNI que ya existe usa ese cliente pero **no cambia sus datos**. Crear una cuenta con un documento ya registrado exige el mismo correo.
- Límite de intentos en ingreso, registro, cupones, checkout y seguimiento.

## Archivos nuevos
`routes/tienda.php`, `app/Http/Controllers/Tienda/*`, `app/Http/Middleware/TiendaAbierta.php`, `app/Support/Carrito.php`, `app/Support/PreciosTienda.php`, `resources/views/tienda/*`, `public/css/tienda-publica.css`, `public/js/tienda-publica.js`, migración `2026_11_30_100000_add_cuenta_to_clientes_table.php`, `tests/Feature/TiendaTest.php` (10 pruebas; total 48).

**Al actualizar ejecuta `php artisan migrate`** (agrega contraseña a la tabla clientes).

# Mejoras de diseño y funcionamiento — 30/11/2026

## Diseño y colores
- **Tema propio** en `public/css/tienda.css` (antes los estilos estaban sueltos en el layout). Paleta índigo, tarjetas con bordes suaves, tablas con encabezados discretos, insignias en tonos suaves y menú lateral oscuro más ordenado.
- **Color principal configurable:** *Configuración › Datos de la tienda › Color principal del panel*. Cambia botones, enlaces, menú activo, gráfico y login de una sola vez.
- **Modo oscuro:** botón de luna/sol en la barra superior. Cada usuario elige el suyo (se guarda en la cookie `tv_tema`).
- **Logo propio** (`public/img/logo.svg`) en lugar del logo de AdminLTE, también en la pantalla de carga. Si subes un logo en *Datos de la tienda*, se usa ese.
- **Login renovado** con el color de la tienda (`resources/views/auth/*` extienden las vistas de AdminLTE y agregan el tema).
- **Dashboard:** tarjetas de indicadores nuevas (`<x-admin.kpi>`), comparación de ventas con el mismo tramo del mes anterior, ticket promedio y reclamos abiertos. El gráfico usa el color de la tienda.

## Funcionamiento
- **Exportar a Excel (CSV)** en Productos, Pedidos y Clientes. Respeta los filtros aplicados; abre bien en Excel (tildes, ñ y coma decimal). Clase reutilizable: `App\Support\ExportarCsv`.
- **Confirmación de eliminar** con ventana propia en lugar del `confirm()` del navegador. También sirve para cualquier formulario: `<form data-confirmar="¿Cancelar el pedido?">`.
- **Sin doble envío:** al guardar, el botón se deshabilita y muestra un indicador, así un doble clic no registra dos pedidos.
- **Mensajes de éxito flotantes** que se ocultan solos; los errores se quedan en la página.
- Barras de filtros de Productos y Pedidos ya no se desbordan en pantallas medianas.
- El JavaScript común pasó a `public/js/tienda.js`.

## Pruebas
- Nuevo `tests/Feature/ExportarTest.php` (exportaciones, filtros y permisos). `PantallasTest` acepta descargas. Total: 38 pruebas.

# Reorganización — 03/11/2026

## Se eliminó (duplicado o sin uso)
- **Doble sistema de login.** Convivían Breeze (vistas Tailwind) y el login de AdminLTE. Quedó solo el de AdminLTE: `LoginController`, `ForgotPasswordController` y `ResetPasswordController`. Se quitaron los 11 controladores de Breeze, `routes/auth.php`, `app/View`, `app/Http/Requests`, las vistas `auth/`, `layouts/`, `profile/` y `components/` de Breeze, `dashboard.blade.php` y `welcome.blade.php`.
- **Registro público de usuarios.** Ahora los usuarios se crean en **Usuarios** con su rol.
- **Archivos de AdminLTE 4/Tailwind que no correspondían** (el panel usa AdminLTE 3): `tailwind.config.js`, `postcss.config.js`, `resources/css/adminlte.css`, `resources/js/adminlte.js` y sus dependencias en `package.json`.
- **Archivo suelto `TiendaVirtual`** en la raíz (era una copia de una base SQLite).
- **Pruebas de Breeze** que ya fallaban (7 de 25).

## Se renombró / movió
- Modelo `Personals` → `Personal` (la tabla sigue siendo `personals`). `PersonalsController` → `Admin/Usuarios/UsuarioController`.
- Las URL de `/admin/usuario` pasaron a `/admin/usuarios`.
- `laravel.txt` → `docs/comandos-laravel.txt`. `public/diagrama.dbml` → `docs/diagrama.dbml`, actualizado con todas las tablas.
- Rutas: `routes/web.php` contiene solo el login y el grupo del panel. Cada módulo tiene su archivo en `routes/admin/`.
- Permisos: antes eran por acción (`admin.usuarios.index`...) y no se usaban. Ahora hay un permiso por módulo (`modulo.productos`...) y se aplican en las rutas y en el menú.

## Se corrigió
- `DatabaseSeeder` no tenía `namespace` y fallaba al ejecutar `php artisan db:seed`.
- Los botones Ver/Editar/Eliminar de Usuarios no hacían nada (`href="#"`).
- El nombre completo se mostraba sin espacio ("RosaFlores").
- El idioma pasó a español (`lang/es`) y la zona horaria a America/Lima.
- Faltaba publicar `icheck-bootstrap`, que necesita el login de AdminLTE.

## Se agregó
Todos los módulos del menú y las 26 opciones de Configuración. Ver `README.md`.
