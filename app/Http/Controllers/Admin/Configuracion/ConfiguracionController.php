<?php

namespace App\Http\Controllers\Admin\Configuracion;

use App\Http\Controllers\Controller;

/** Panel principal de Configuración: tarjetas con todas las opciones agrupadas. */
class ConfiguracionController extends Controller
{
    public function index()
    {
        $ajuste = fn ($g) => route('admin.configuracion.ajustes', $g);

        $bloques = [
            'General' => ['fas fa-globe', [
                'Datos de la tienda' => $ajuste('tienda'),
                'Tienda online' => $ajuste('tienda-online'),
                'Monedas' => route('admin.configuracion.monedas.index'),
                'Idiomas' => $ajuste('idioma'),
                'Zona horaria' => $ajuste('zona-horaria'),
                'Plataformas de venta' => route('admin.configuracion.plataformas.index'),
            ]],
            'Catálogo' => ['fas fa-boxes', [
                'Categorías' => route('admin.productos.categorias.index'),
                'Atributos y variantes' => route('admin.productos.atributos.index'),
                'Unidades de medida' => route('admin.productos.unidades.index'),
                'Marcas' => route('admin.productos.marcas.index'),
            ]],
            'Pagos' => ['fas fa-credit-card', [
                'Pasarelas de pago' => route('admin.pagos.pasarelas.index'),
                'Métodos de pago' => route('admin.configuracion.metodos-pago.index'),
                'Comisiones' => route('admin.configuracion.comisiones'),
                'Facturación' => $ajuste('facturacion'),
            ]],
            'Envíos' => ['fas fa-truck', [
                'Zonas de envío' => route('admin.envios.zonas.index'),
                'Transportistas' => route('admin.envios.transportistas.index'),
                'Tarifas de envío' => route('admin.envios.tarifas.index'),
            ]],
            'Notificaciones y plantillas' => ['fas fa-bell', [
                'Emails transaccionales' => route('admin.configuracion.emails.index'),
                'Notificaciones push' => $ajuste('notificaciones'),
                'Plantillas de boleta/factura' => $ajuste('plantillas-pdf'),
            ]],
            'Avanzado' => ['fas fa-cogs', [
                'Tareas programadas' => route('admin.configuracion.tareas.index'),
                'Modo mantenimiento' => $ajuste('mantenimiento'),
                'Copias de seguridad' => route('admin.configuracion.backups.index'),
                'Integraciones / API' => $ajuste('integraciones'),
            ]],
        ];

        return view('admin.configuracion.index', compact('bloques'));
    }
}
