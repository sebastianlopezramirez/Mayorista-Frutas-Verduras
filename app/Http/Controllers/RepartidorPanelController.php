<?php

namespace App\Http\Controllers;

use App\Models\Entrega;
use App\Models\Repartidor;
use App\Services\PasosPedidoService;
use Illuminate\Http\Request;

class RepartidorPanelController extends Controller
{
    /**
     * Resuelve el repartidor asociado al usuario logueado.
     */
    private function repartidorActual(): Repartidor
    {
        $rep = Repartidor::where('user_id', auth()->id())->first();
        abort_unless($rep, 403, 'No hay un repartidor vinculado a tu cuenta.');
        return $rep;
    }

    public function index()
    {
        $rep = $this->repartidorActual();

        $entregas = Entrega::with('pedido.cliente','pedido.items')
            ->where('repartidor_id', $rep->id)
            ->whereIn('estado', ['asignado','recogido','en_camino'])
            ->latest('fecha_asignacion')
            ->get();

        $hoy = Entrega::where('repartidor_id', $rep->id)
            ->whereDate('fecha_asignacion', today())
            ->where('estado','entregado')
            ->count();

        return view('repartidor_panel.index', compact('rep', 'entregas', 'hoy'));
    }

    public function detalle(Entrega $entrega)
    {
        $rep = $this->repartidorActual();
        abort_unless($entrega->repartidor_id === $rep->id, 403);
        $entrega->load('pedido.cliente','pedido.items.producto','pedido.pagos');
        return view('repartidor_panel.detalle', compact('entrega', 'rep'));
    }

    /**
     * Spec 004 · RF-13 y RF-14: "Entregado y cobrado" o "No se pudo entregar" (solo sus entregas).
     */
    public function actualizarEstado(Request $request, Entrega $entrega, PasosPedidoService $pasos)
    {
        $rep = $this->repartidorActual();
        abort_unless($entrega->repartidor_id === $rep->id, 403);

        $datos = $request->validate([
            'estado' => 'required|in:entregado,fallido',
            'metodo' => 'nullable|in:efectivo,transferencia',
            'observaciones' => 'required_if:estado,fallido|nullable|string|max:255',
            'lat' => 'nullable|numeric',
            'lng' => 'nullable|numeric',
        ], [
            'observaciones.required_if' => 'Cuenta por qué no se pudo entregar.',
        ]);

        $entrega->load('pedido', 'repartidor');

        if ($datos['estado'] === 'entregado') {
            // Si falta por cobrar, hay que decir cómo pagó; si ya estaba pagado, no se pide.
            if ($entrega->pedido->saldo > 0 && empty($datos['metodo'])) {
                return back()->withErrors(['metodo' => '¿Cómo te pagó: efectivo o transferencia?']);
            }
            $pasos->entregarYCobrar($entrega, $request->user(), $datos['metodo'] ?? null,
                isset($datos['lat']) ? (float) $datos['lat'] : null, isset($datos['lng']) ? (float) $datos['lng'] : null);

            return redirect()->route('repartidor.index')->with('success', 'Entregado y cobrado.');
        }

        $pasos->noEntregado($entrega, $request->user(), $datos['observaciones']);

        return redirect()->route('repartidor.index')->with('success', 'Listo, el coordinador ya lo ve en el tablero.');
    }

    public function ubicacion(Request $request)
    {
        $rep = $this->repartidorActual();
        $request->validate([
            'lat' => 'required|numeric',
            'lng' => 'required|numeric',
        ]);
        $rep->update([
            'lat_actual'           => $request->lat,
            'lng_actual'           => $request->lng,
            'ultima_ubicacion_at'  => now(),
        ]);
        return response()->json(['ok' => true]);
    }
}
