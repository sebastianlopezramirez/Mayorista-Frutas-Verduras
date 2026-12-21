<?php

namespace App\Http\Controllers;

use App\Models\Pedido;
use App\Services\PasosPedidoService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

/**
 * Spec 004 · RF-16: tablero por días de entrega, con una columna por paso.
 */
class TableroController extends Controller
{
    public const COLUMNAS = ['pendiente', 'confirmado', 'en_camino', 'entregado'];

    public function __invoke(Request $request, PasosPedidoService $pasos)
    {
        $request->validate(['desde' => 'nullable|date_format:Y-m-d']);

        $desde = CarbonImmutable::parse($request->input('desde', now('America/Bogota')->toDateString()));
        $hasta = $desde->addDays(6);

        $pedidos = Pedido::with(['cliente', 'pasos'])
            ->whereNotNull('fecha_programada')
            ->whereBetween('fecha_programada', [$desde->startOfDay(), $hasta->endOfDay()])
            ->where('estado', '!=', 'cancelado')
            ->orderBy('franja')
            ->get();

        $dias = [];
        for ($d = $desde; $d->lte($hasta); $d = $d->addDay()) {
            $delDia = $pedidos->filter(fn (Pedido $p) => $p->fecha_programada->toDateString() === $d->toDateString());
            $columnas = [];
            foreach (self::COLUMNAS as $col) {
                $columnas[$col] = $delDia->filter(fn (Pedido $p) => $pasos->pasoActual($p) === $col)->values();
            }
            $dias[$d->toDateString()] = $columnas;
        }

        // Pedidos sin fecha (creados en el admin) que siguen abiertos.
        $sinFecha = Pedido::with('cliente')->whereNull('fecha_programada')
            ->whereNotIn('estado', ['entregado', 'cancelado', 'devuelto'])->latest()->get();

        return view('pedidos.tablero', compact('dias', 'desde', 'sinFecha', 'pasos'));
    }
}
