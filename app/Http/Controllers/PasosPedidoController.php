<?php

namespace App\Http\Controllers;

use App\Models\Pedido;
use App\Services\MensajesPedido;
use App\Services\PasosPedidoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Spec 004: botones de cada paso del pedido (coordinador: admin y operador).
 * Cada paso vuelve al pedido con un enlace de WhatsApp ya escrito para el cliente.
 */
class PasosPedidoController extends Controller
{
    public function __construct(private PasosPedidoService $pasos, private MensajesPedido $mensajes) {}

    /** RF-3 y RF-4. */
    public function confirmar(Request $request, Pedido $pedido): RedirectResponse
    {
        $datos = $request->validate([
            'fecha' => 'nullable|date_format:Y-m-d',
            'franja' => 'nullable|string|max:20',
        ]);

        $this->pasos->confirmar($pedido, $request->user(), $datos['fecha'] ?? null, $datos['franja'] ?? null);

        return $this->volver($pedido, 'Pedido confirmado.', $this->mensajes->confirmado($pedido->fresh('cliente')));
    }

    /** RF-5. */
    public function aceptarOlvide(Request $request, Pedido $pedido): RedirectResponse
    {
        $this->pasos->aceptarOlvide($pedido, $request->user());

        return $this->volver($pedido, 'Pedido aceptado y confirmado.', $this->mensajes->confirmado($pedido->fresh('cliente')));
    }

    /** RF-6. */
    public function proponerFecha(Request $request, Pedido $pedido): RedirectResponse
    {
        $datos = $request->validate([
            'fecha' => 'required|date_format:Y-m-d',
            'franja' => 'required|string|max:20',
        ]);

        $original = $this->pasos->proponerFecha($pedido, $request->user(), $datos['fecha'], $datos['franja']);

        return $this->volver($pedido, 'Fecha propuesta. Cuando el cliente acepte, confirma el pedido.',
            $this->mensajes->fechaPropuesta($pedido->fresh('cliente'), $original));
    }

    /** RF-7. */
    public function rechazar(Request $request, Pedido $pedido): RedirectResponse
    {
        $datos = $request->validate(['motivo' => 'required|string|max:200'], [
            'motivo.required' => 'Escribe el motivo para contárselo al cliente.',
        ]);

        $this->pasos->rechazar($pedido, $request->user(), $datos['motivo']);

        return $this->volver($pedido, 'Pedido rechazado.', $this->mensajes->rechazado($pedido->fresh('cliente'), $datos['motivo']));
    }

    /** RF-8 a RF-12: peso real (en libras o unidades), repartidor y salida. */
    public function despachar(Request $request, Pedido $pedido): RedirectResponse
    {
        $datos = $request->validate([
            'repartidor_id' => 'required|integer',
            'reales' => 'nullable|array',
            'reales.*' => ['nullable', 'regex:/^\d+([.,]\d{1,3})?$/'],
        ], [
            'repartidor_id.required' => 'Escoge el repartidor.',
            'reales.*.regex' => 'Escribe el peso o las unidades con números (por ejemplo 1,8).',
        ]);

        $pedido->load('items');
        $reales = [];
        foreach ($pedido->items as $item) {
            $valor = $datos['reales'][$item->id] ?? null;
            if ($valor === null || $valor === '') {
                continue;
            }
            $numero = (float) str_replace(',', '.', $valor);
            // Por libra se escribe en libras (1 lb = 500 g); por unidad, en unidades enteras.
            $reales[$item->id] = $item->forma === 'unidad' ? (int) floor($numero) : (int) round($numero * 500);
        }

        $this->pasos->despachar($pedido, $request->user(), $reales, (int) $datos['repartidor_id']);

        return $this->volver($pedido, 'Pedido despachado.', $this->mensajes->enCamino($pedido->fresh(['cliente', 'items', 'repartidor'])));
    }

    private function volver(Pedido $pedido, string $aviso, string $mensaje): RedirectResponse
    {
        return redirect()->route('pedidos.show', $pedido)
            ->with('success', $aviso)
            ->with('whatsapp', $this->mensajes->link($pedido, $mensaje));
    }
}
