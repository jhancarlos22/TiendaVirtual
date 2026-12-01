<?php

namespace App\Services;

use App\Models\Devolucion;
use App\Models\Pedido;
use App\Models\PlantillaEmail;
use App\Support\Ajustes;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/** Correos al cliente (Emails transaccionales) y webhooks (Integraciones). */
class Notificador
{
    public function correoPedido(string $evento, Pedido $pedido): bool
    {
        $pedido->loadMissing(['cliente', 'estado', 'transportista']);

        return $this->enviar($evento, $pedido->cliente?->email, [
            'cliente' => $pedido->cliente?->nombre,
            'codigo' => $pedido->codigo,
            'total' => 'S/ '.number_format($pedido->total, 2),
            'estado' => $pedido->estado?->nombre,
            'tracking' => $pedido->tracking ?? '',
            'seguimiento' => $pedido->url_seguimiento ?? '',
            'respuesta' => '',
        ]);
    }

    public function correoDevolucion(Devolucion $devolucion): bool
    {
        $devolucion->loadMissing(['cliente', 'pedido']);

        return $this->enviar('devolucion_respuesta', $devolucion->cliente?->email, [
            'cliente' => $devolucion->cliente?->nombre,
            'codigo' => $devolucion->codigo,
            'total' => 'S/ '.number_format($devolucion->monto_reembolso, 2),
            'estado' => Devolucion::ESTADOS[$devolucion->estado][0] ?? $devolucion->estado,
            'tracking' => '',
            'seguimiento' => '',
            'respuesta' => (string) $devolucion->respuesta,
        ]);
    }

    private function enviar(string $evento, ?string $email, array $datos): bool
    {
        $plantilla = PlantillaEmail::where('evento', $evento)->where('activo', true)->first();
        if (! $plantilla || ! $email) {
            return false;
        }
        [$asunto, $cuerpo] = $plantilla->render($datos + ['tienda' => Ajustes::get('tienda.nombre')]);

        try {
            Mail::raw($cuerpo, fn ($m) => $m->to($email)->subject($asunto));

            return true;
        } catch (\Throwable $e) {
            Log::warning("No se pudo enviar el correo '{$evento}' a {$email}: ".$e->getMessage());

            return false;
        }
    }

    /** Envía el pedido al webhook configurado (no detiene el flujo si falla). */
    public function webhook(string $evento, Pedido $pedido): void
    {
        $url = Ajustes::get('integraciones.webhook_url');
        if (! $url) {
            return;
        }
        $pedido->loadMissing(['cliente', 'estado', 'items']);
        $cuerpo = json_encode([
            'evento' => $evento,
            'fecha' => now()->toIso8601String(),
            'pedido' => [
                'codigo' => $pedido->codigo,
                'estado' => $pedido->estado?->nombre,
                'total' => (float) $pedido->total,
                'cliente' => $pedido->cliente?->only(['nombre', 'email', 'telefono']),
                'items' => $pedido->items->map->only(['descripcion', 'cantidad', 'precio', 'subtotal']),
            ],
        ], JSON_UNESCAPED_UNICODE);

        try {
            Http::timeout(5)->withHeaders([
                'X-Evento' => $evento,
                'X-Firma' => hash_hmac('sha256', $cuerpo, (string) Ajustes::get('integraciones.webhook_secreto')),
            ])->withBody($cuerpo, 'application/json')->post($url);
        } catch (\Throwable $e) {
            Log::warning("Webhook {$evento} falló: ".$e->getMessage());
        }
    }
}
