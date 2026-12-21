<?php

namespace App\Http\Controllers;

use App\Models\Cliente;
use App\Models\Pago;
use App\Models\Pedido;
use App\Models\PedidoItem;
use App\Models\Producto;
use App\Models\Repartidor;
use App\Services\CalendarioService;
use App\Services\NotificacionService;
use App\Services\PasosPedidoService;
use App\Services\PrecioService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PedidoController extends Controller
{
    public function index(Request $request)
    {
        $query = Pedido::with(['cliente', 'repartidor', 'operador']);

        if ($request->filled('buscar')) {
            $b = $request->buscar;
            $query->where(function ($q) use ($b) {
                $q->where('numero', 'like', "%{$b}%")
                    ->orWhereHas('cliente', fn ($c) => $c->where('nombre', 'like', "%{$b}%")->orWhere('telefono', 'like', "%{$b}%"));
            });
        }
        if ($request->filled('estado')) {
            // Spec 004: "Confirmado" incluye los viejos "En preparación" y "Listo".
            $request->estado === 'confirmado'
                ? $query->whereIn('estado', ['confirmado', 'preparando', 'listo'])
                : $query->where('estado', $request->estado);
        }
        if ($request->filled('fecha')) {
            $query->whereDate('created_at', $request->fecha);
        }
        // Spec 004 · RF-17: fecha de entrega, franja y "Fuera de plazo".
        if ($request->filled('entrega')) {
            $query->whereDate('fecha_programada', $request->entrega);
        }
        if ($request->filled('franja')) {
            $query->where('franja', $request->franja);
        }
        if ($request->boolean('fuera_de_plazo')) {
            $query->where('fuera_de_plazo', true);
        }
        // Spec 005 · RF-15: pedidos con respuesta del cliente sin ver.
        if ($request->boolean('aviso')) {
            $query->whereNotNull('aviso_cliente');
        }
        if ($request->filled('repartidor_id')) {
            $query->where('repartidor_id', $request->repartidor_id);
        }

        $pedidos = $query->latest()->paginate(20)->withQueryString();
        $repartidores = Repartidor::activos()->get();
        $franjas = CalendarioService::desdeConfiguracion()->franjas();

        return view('pedidos.index', compact('pedidos', 'repartidores', 'franjas'));
    }

    public function create()
    {
        $clientes = Cliente::activos()->orderBy('nombre')->get();
        $productos = Producto::disponibles()->with('categoria')->orderBy('nombre')->get();
        $repartidores = Repartidor::disponibles()->get();

        return view('pedidos.create', compact('clientes', 'productos', 'repartidores'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'cliente_id' => 'required|exists:clientes,id',
            'direccion_entrega' => 'required|string',
            'tipo_pago' => ['required', Rule::in(array_keys(Pago::METODOS))],
            'costo_delivery' => 'required|integer|min:0',
            'descuento' => 'nullable|integer|min:0',
            'items' => 'required|array|min:1',
            'items.*.producto_id' => 'required|exists:productos,id',
            'items.*.cantidad' => 'required|integer|min:1',
        ]);

        DB::beginTransaction();
        try {
            $subtotal = 0;
            $itemsData = [];

            foreach ($request->items as $item) {
                $producto = Producto::findOrFail($item['producto_id']);
                $precio = (int) $producto->precio_final;   // precio por paso (por libra)
                $cantidad = (int) $item['cantidad'];           // número de pasos (libras)
                $sub = $precio * $cantidad;
                $subtotal += $sub;
                $itemsData[] = [
                    'producto_id' => $producto->id,
                    'nombre_producto' => $producto->nombre,
                    'precio_unitario' => $precio,
                    'cantidad' => $cantidad,
                    'gramos' => $cantidad * $producto->paso_gramos,   // RF-11: 2 lb = 1.000 g
                    'subtotal' => $sub,
                    'notas' => $item['notas'] ?? null,
                ];
            }

            // RF-14: total exacto = productos + domicilio − descuento, sin volver a redondear.
            $descuento = (int) ($request->descuento ?? 0);
            $total = app(PrecioService::class)->totalPedido($itemsData, (int) $request->costo_delivery, $descuento);

            $pedido = Pedido::create([
                'numero' => Pedido::generarNumero(),
                'cliente_id' => $request->cliente_id,
                'user_id' => auth()->id(),
                'repartidor_id' => $request->repartidor_id ?: null,
                'direccion_entrega' => $request->direccion_entrega,
                'referencia_entrega' => $request->referencia_entrega,
                'distrito_entrega' => $request->distrito_entrega,
                'tipo_pago' => $request->tipo_pago,
                'estado_pago' => 'pendiente',
                'costo_delivery' => $request->costo_delivery,
                'descuento' => $descuento,
                'subtotal' => $subtotal,
                'total' => $total,
                'notas' => $request->notas,
                'fecha_programada' => $request->fecha_programada,
            ]);

            foreach ($itemsData as $item) {
                $item['pedido_id'] = $pedido->id;
                PedidoItem::create($item);
            }

            DB::commit();

            return redirect()->route('pedidos.show', $pedido)
                ->with('success', "Pedido {$pedido->numero} creado exitosamente.");
        } catch (\Exception $e) {
            DB::rollBack();

            return back()->with('error', 'Error al crear el pedido: '.$e->getMessage())->withInput();
        }
    }

    public function show(Pedido $pedido)
    {
        $pedido->load(['cliente', 'repartidor', 'operador', 'items.producto', 'entregas.repartidor', 'pagos']);
        $repartidores = Repartidor::disponibles()->get();
        $linkComprobante = app(NotificacionService::class)->linkComprobante($pedido);   // RF-10

        // Spec 005 · RF-15: al abrir el pedido, la respuesta del cliente se da por vista.
        $avisoCliente = $pedido->aviso_cliente;
        if ($avisoCliente) {
            $pedido->forceFill(['aviso_cliente' => null])->saveQuietly();
        }

        return view('pedidos.show', compact('pedido', 'repartidores', 'linkComprobante', 'avisoCliente'));
    }

    public function edit(Pedido $pedido)
    {
        if (in_array($pedido->estado, ['entregado', 'cancelado'])) {
            return back()->with('error', 'No se puede editar un pedido finalizado.');
        }
        $clientes = Cliente::activos()->orderBy('nombre')->get();
        $productos = Producto::disponibles()->with('categoria')->get();
        $repartidores = Repartidor::where('activo', true)->get();

        return view('pedidos.edit', compact('pedido', 'clientes', 'productos', 'repartidores'));
    }

    public function update(Request $request, Pedido $pedido)
    {
        // Spec 004 · RF-1: aquí solo se editan las notas; los pasos tienen sus propios botones.
        $request->validate(['notas' => 'nullable|string']);

        $pedido->update($request->only(['notas']));

        return back()->with('success', 'Pedido actualizado correctamente.');
    }

    /**
     * Spec 004 · RF-1: este atajo solo sirve para Cancelar (desde Pendiente o Confirmado).
     * Confirmar, despachar y entregar tienen sus propios pasos (PasosPedidoService).
     */
    public function cambiarEstado(Request $request, Pedido $pedido, PasosPedidoService $pasos)
    {
        $request->validate([
            'estado' => 'required|in:cancelado',
            'motivo' => 'nullable|string|max:255',
        ], [
            'estado.in' => 'Desde aquí solo se puede cancelar. Usa los botones de cada paso.',
        ]);

        $pasos->cancelar($pedido, $request->user(), $request->motivo);

        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'estado' => $pedido->estado_texto]);
        }

        return back()->with('success', 'Pedido cancelado.');
    }

    public function notificarWhatsapp(Pedido $pedido)
    {
        $datos = app(NotificacionService::class)->cambioEstadoPedido($pedido);

        return response()->json($datos);
    }

    public function destroy(Pedido $pedido)
    {
        if ($pedido->estado === 'en_camino') {
            return back()->with('error', 'No se puede eliminar un pedido en camino.');
        }
        $pedido->update(['estado' => 'cancelado']);

        return redirect()->route('pedidos.index')->with('success', 'Pedido cancelado.');
    }
}
