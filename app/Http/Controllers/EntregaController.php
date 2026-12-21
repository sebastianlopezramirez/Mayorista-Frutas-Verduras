<?php

namespace App\Http\Controllers;

use App\Models\Entrega;
use App\Models\Pedido;
use App\Models\Repartidor;
use App\Services\PasosPedidoService;
use Illuminate\Http\Request;
use Carbon\Carbon;

class EntregaController extends Controller
{
    public function index(Request $request)
    {
        $query = Entrega::with(['pedido.cliente', 'repartidor']);

        if ($request->filled('estado')) {
            $query->where('estado', $request->estado);
        }
        if ($request->filled('repartidor_id')) {
            $query->where('repartidor_id', $request->repartidor_id);
        }
        if ($request->filled('fecha')) {
            $query->whereDate('fecha_asignacion', $request->fecha);
        }

        $entregas     = $query->latest()->paginate(20)->withQueryString();
        $repartidores = Repartidor::activos()->orderBy('nombre')->get();

        return view('entregas.index', compact('entregas', 'repartidores'));
    }

    /**
     * Spec 004 · RF-11: el repartidor se asigna al despachar el pedido (con el peso real).
     */
    public function asignar(Request $request)
    {
        $request->validate(['pedido_id' => 'required|exists:pedidos,id']);

        return redirect()->route('pedidos.show', $request->pedido_id)
            ->with('error', 'El repartidor se asigna en "Despachar", después de anotar el peso real.');
    }

    /**
     * Spec 004: el coordinador también puede cerrar una entrega en camino,
     * pero por los mismos pasos (cobro por el total final o "No se pudo entregar").
     */
    public function actualizarEstado(Request $request, Entrega $entrega, PasosPedidoService $pasos)
    {
        $datos = $request->validate([
            'estado' => 'required|in:entregado,fallido',
            'metodo' => 'nullable|in:efectivo,transferencia',
            'observaciones' => 'nullable|string|max:255',
        ]);

        $entrega->load('pedido', 'repartidor');

        if ($datos['estado'] === 'entregado') {
            $metodo = $datos['metodo'] ?? (in_array($entrega->pedido->tipo_pago, ['efectivo', 'transferencia'], true) ? $entrega->pedido->tipo_pago : 'efectivo');
            $pasos->entregarYCobrar($entrega, $request->user(), $metodo);
        } else {
            $pasos->noEntregado($entrega, $request->user(), $datos['observaciones'] ?: 'Reportado por el coordinador');
        }

        return back()->with('success', 'Entrega actualizada.');
    }
}
