<?php

namespace App\Http\Controllers\Tienda;

use App\Http\Controllers\Controller;
use App\Models\Categoria;
use App\Models\Cliente;
use App\Models\Configuracion;
use App\Models\Pedido;
use App\Services\CalendarioService;
use App\Services\ClienteService;
use App\Services\NotificacionService;
use App\Services\PasosPedidoService;
use App\Services\PedidoClienteService;
use App\Services\PrecioService;
use App\Support\Mascara;
use Illuminate\Http\Request;

/**
 * Spec 002 · el cliente pide desde el celular, sin clave.
 * El cliente queda en la sesión del navegador (tienda.*), nunca en la URL (constitución, principio 6).
 */
class PedirController extends Controller
{
    private const MENSAJE_CELULAR = 'El celular debe tener 10 dígitos y empezar por 3. Ej: 300 123 4567';

    /** RF-1 */
    public function inicio()
    {
        return view('tienda.celular');
    }

    /** RF-1, RF-2, RNF-3 (límite en la ruta) */
    public function celular(Request $request)
    {
        $celular = preg_replace('/\D/', '', (string) $request->input('celular'));
        if (strlen($celular) === 12 && str_starts_with($celular, '57')) {
            $celular = substr($celular, 2);
        }
        $request->merge(['celular' => $celular]);
        $request->validate(['celular' => ['required', 'regex:/^3\d{9}$/']], [
            'celular.required' => self::MENSAJE_CELULAR,
            'celular.regex' => self::MENSAJE_CELULAR,
        ]);

        $request->session()->forget('tienda');
        $request->session()->put('tienda.celular', $celular);

        $cliente = Cliente::where('telefono', $celular)->first();
        if ($cliente) {
            $request->session()->put('tienda.cliente_id', $cliente->id);

            return redirect()->route('tienda.hola');
        }

        return redirect()->route('tienda.datos');
    }

    /** RF-3, RF-5 */
    public function hola(Request $request)
    {
        $cliente = $this->cliente($request);
        if (! $cliente) {
            return redirect()->route('tienda.inicio');
        }

        return view('tienda.hola', [
            'nombre' => Mascara::primerNombre($cliente->nombre),
            'direccion' => Mascara::direccion($cliente->direccion),
        ]);
    }

    /** RF-3: confirma la dirección guardada o escribe otra para este pedido. */
    public function direccion(Request $request)
    {
        $cliente = $this->cliente($request);
        if (! $cliente) {
            return redirect()->route('tienda.inicio');
        }

        if ($request->boolean('confirmar')) {
            $direccion = $cliente->direccion;
        } else {
            $direccion = $request->validate(
                ['direccion' => 'required|string|min:8|max:255'],
                ['direccion.required' => 'Escribe la dirección de entrega.', 'direccion.min' => 'Escribe la dirección completa.']
            )['direccion'];
        }

        $request->session()->put('tienda.direccion', $direccion);

        return redirect()->route('tienda.catalogo');
    }

    /** RF-4 */
    public function datos(Request $request)
    {
        if (! $request->session()->has('tienda.celular')) {
            return redirect()->route('tienda.inicio');
        }
        if ($this->cliente($request)) {
            return redirect()->route('tienda.hola');
        }

        return view('tienda.datos');
    }

    /** RF-4: se crea con las reglas de la spec 001 (cédula opcional, celular único). */
    public function guardarDatos(Request $request, ClienteService $clientes)
    {
        $celular = $request->session()->get('tienda.celular');
        if (! $celular) {
            return redirect()->route('tienda.inicio');
        }

        $datos = $request->validate([
            'nombre' => 'required|string|max:100',
            'direccion' => 'required|string|min:8|max:255',
            'cedula' => ['nullable', 'regex:/^\d{6,10}$/'],
        ], [
            'nombre.required' => 'Escribe tu nombre.',
            'direccion.required' => 'Escribe la dirección de entrega.',
            'direccion.min' => 'Escribe la dirección completa.',
            'cedula.regex' => 'La cédula debe tener entre 6 y 10 números, sin puntos.',
        ]);

        [$cliente] = $clientes->registrarORecuperar($datos + ['telefono' => $celular, 'tipo' => 'regular']);

        $request->session()->put('tienda.cliente_id', $cliente->id);
        $request->session()->put('tienda.direccion', $datos['direccion']);

        return redirect()->route('tienda.catalogo');
    }

    /** RF-6, RF-8: productos activos por categoría, con precio por libra y, si lo tiene, por unidad. */
    public function catalogo(Request $request)
    {
        if (! $this->cliente($request) || ! $request->session()->has('tienda.direccion')) {
            return redirect()->route('tienda.inicio');
        }

        $categorias = Categoria::activas()
            ->with(['productos' => fn ($q) => $q->disponibles()->orderBy('nombre')])
            ->get()
            ->filter(fn ($c) => $c->productos->isNotEmpty());

        $enCarrito = collect($request->session()->get('tienda.carrito', []))->keyBy('producto_id');

        return view('tienda.catalogo', [
            'tieneAnterior' => (bool) app(PedidoClienteService::class)->ultimoPedido($this->cliente($request)),
            'categorias' => $categorias,
            'enCarrito' => $enCarrito,
            'precios' => app(PrecioService::class),
        ]);
    }

    /** RF-8, RF-9 */
    public function carrito(Request $request)
    {
        if (! $this->cliente($request)) {
            return redirect()->route('tienda.inicio');
        }

        $request->validate([
            'items' => 'required|array',
            'items.*.cantidad' => 'required|integer|min:0|max:500',
            'items.*.forma' => 'nullable|in:libra,unidad',
        ], [
            'items.required' => 'Elige al menos un producto.',
            'items.*.cantidad.integer' => 'Escribe cantidades enteras (libras o unidades completas).',
            'items.*.cantidad.min' => 'La cantidad no puede ser negativa.',
        ]);

        $carrito = [];
        foreach ($request->input('items') as $productoId => $item) {
            $cantidad = (int) $item['cantidad'];
            if ($cantidad < 1) {
                continue;
            }
            $carrito[] = ['producto_id' => (int) $productoId, 'forma' => $item['forma'] ?? 'libra', 'cantidad' => $cantidad];
        }

        if ($carrito === []) {
            return back()->withErrors(['items' => 'Elige al menos un producto.'])->withInput();
        }
        if (count(app(PedidoClienteService::class)->lineas($carrito)) !== count($carrito)) {
            return back()->withErrors(['items' => 'Algún producto ya no está disponible o no se vende por unidad.'])->withInput();
        }

        $request->session()->put('tienda.carrito', $carrito);

        return redirect()->route('tienda.entrega');
    }

    /** RF-12, RF-13, RF-14, RF-19 */
    public function entrega(Request $request)
    {
        $cliente = $this->cliente($request);
        if (! $cliente) {
            return redirect()->route('tienda.inicio');
        }
        if (! $request->session()->get('tienda.carrito')) {
            return redirect()->route('tienda.catalogo');
        }

        $calendario = CalendarioService::desdeConfiguracion();

        return view('tienda.entrega', [
            'olvide' => (bool) $request->session()->get('tienda.olvide'),
            'hoy' => now()->toDateString(),
            'fechas' => $calendario->fechasDisponibles(now()),
            'franjas' => $calendario->franjas(),
            'cliente' => $cliente,
            'previo' => $request->session()->get('tienda.entrega', []),
        ]);
    }

    public function guardarEntrega(Request $request, PedidoClienteService $pedidos)
    {
        $cliente = $this->cliente($request);
        if (! $cliente || ! $request->session()->get('tienda.carrito')) {
            return redirect()->route('tienda.inicio');
        }

        $datos = $request->validate([
            'fecha' => 'required|date_format:Y-m-d',
            'franja' => 'required|string|max:20',
            'tipo_pago' => 'required|in:efectivo,transferencia',
            'quien_recibe' => 'nullable|string|max:100',
            'donde_dejar' => 'nullable|string|max:150',
            'notas' => 'nullable|string|max:500',
            'frecuencia' => 'nullable|in:semanal,quincenal,mensual',
        ], [
            'fecha.required' => 'Elige el día de entrega.',
            'franja.required' => 'Elige la franja de entrega.',
            'tipo_pago.in' => 'Elige efectivo o transferencia al recibir.',
        ]);

        $calendario = CalendarioService::desdeConfiguracion();
        if (! in_array($datos['franja'], $calendario->franjas(), true)) {
            return back()->withErrors(['franja' => 'Esa franja no está disponible.'])->withInput();
        }
        if ($request->session()->get('tienda.olvide')) {
            // RF-21: fuera del ciclo, cualquier fecha desde hoy y hasta 2 semanas; el coordinador decide.
            if ($datos['fecha'] < now()->toDateString() || $datos['fecha'] > now()->addDays(14)->toDateString()) {
                return back()->withErrors(['fecha' => 'Elige una fecha desde hoy y hasta dentro de dos semanas.'])->withInput();
            }
        } elseif (! $calendario->esFechaValida($datos['fecha'], $datos['franja'], now())) {
            return back()->withErrors(['fecha' => 'Ese día no está disponible para entregas.'])->withInput();
        }
        if ($pedidos->yaTienePedido($cliente, $datos['fecha'])) {
            return back()->withErrors(['fecha' => 'Ya tienes un pedido para ese día. Puedes cancelarlo o escribirnos por WhatsApp.'])->withInput();
        }

        $request->session()->put('tienda.entrega', $datos);

        return redirect()->route('tienda.resumen');
    }

    /** RF-15 */
    public function resumen(Request $request, PedidoClienteService $pedidos)
    {
        $carrito = $request->session()->get('tienda.carrito');
        $entrega = $request->session()->get('tienda.entrega');
        if (! $this->cliente($request) || ! $carrito || ! $entrega) {
            return redirect()->route('tienda.inicio');
        }

        $lineas = $pedidos->lineas($carrito);
        $domicilio = $pedidos->domicilio();

        return view('tienda.resumen', [
            'lineas' => $lineas,
            'domicilio' => $domicilio,
            'total' => array_sum(array_column($lineas, 'subtotal')) + $domicilio,
            'entrega' => $entrega,
            'direccion' => $request->session()->get('tienda.direccion'),
        ]);
    }

    /** RF-16, RF-20 */
    public function confirmar(Request $request, PedidoClienteService $pedidos)
    {
        $cliente = $this->cliente($request);
        $carrito = $request->session()->get('tienda.carrito');
        $entrega = $request->session()->get('tienda.entrega');
        if (! $cliente || ! $carrito || ! $entrega) {
            return redirect()->route('tienda.inicio');
        }

        $pedido = $pedidos->confirmar(
            $cliente, $carrito, $entrega,
            (string) $request->session()->get('tienda.direccion', $cliente->direccion),
            (bool) $request->session()->get('tienda.olvide', false),
        );

        $request->session()->forget(['tienda.carrito', 'tienda.entrega', 'tienda.olvide']);
        $request->session()->push('tienda.pedidos', $pedido->numero);
        MiPedidoController::recordar($cliente->id);   // Spec 005 · RF-3

        return redirect()->route('tienda.recibido', $pedido->numero);
    }

    /** RF-16: solo lo ve la misma sesión que hizo el pedido. */
    public function recibido(Request $request, string $numero, NotificacionService $notificaciones)
    {
        abort_unless(in_array($numero, $request->session()->get('tienda.pedidos', []), true), 404);
        $pedido = Pedido::with('items')->where('numero', $numero)->firstOrFail();

        $whatsapp = $notificaciones->linkWhatsapp(
            Configuracion::obtener('empresa_whatsapp'),
            "Hola, hice el pedido {$pedido->numero} para el ".$pedido->fecha_programada->format('d/m').'.'
        );

        return view('tienda.recibido', compact('pedido', 'whatsapp'));
    }

    /** RF-17 */
    public function repetir(Request $request, PedidoClienteService $pedidos)
    {
        $cliente = $this->cliente($request);
        if (! $cliente || ! $request->session()->has('tienda.direccion')) {
            return redirect()->route('tienda.inicio');
        }

        $ultimo = $pedidos->ultimoPedido($cliente);
        if (! $ultimo) {
            return redirect()->route('tienda.catalogo')->with('aviso', 'Aún no tienes pedidos para repetir.');
        }

        [$carrito, $avisos] = $pedidos->carritoParaRepetir($ultimo);
        if ($carrito === []) {
            return redirect()->route('tienda.catalogo')->with('aviso', 'Los productos de tu último pedido ya no están disponibles.');
        }

        $request->session()->put('tienda.carrito', $carrito);
        $redirect = redirect()->route('tienda.catalogo')->with('success', 'Cargamos tu último pedido con los precios de hoy. Cambia lo que necesites.');

        return $avisos ? $redirect->with('aviso', implode(' ', $avisos)) : $redirect;
    }

    /** RF-21 */
    public function olvide(Request $request)
    {
        if (! $this->cliente($request)) {
            return redirect()->route('tienda.inicio');
        }
        $request->session()->put('tienda.olvide', true);

        return redirect()->route('tienda.entrega');
    }

    /** RF-18 */
    public function cancelar()
    {
        return view('tienda.cancelar');
    }

    public function guardarCancelar(Request $request)
    {
        $celular = preg_replace('/\D/', '', (string) $request->input('celular'));
        if (strlen($celular) === 12 && str_starts_with($celular, '57')) {
            $celular = substr($celular, 2);
        }
        $request->merge(['celular' => $celular]);
        $request->validate([
            'celular' => ['required', 'regex:/^3\d{9}$/'],
            'numero' => 'required|string|max:30',
        ], ['celular.regex' => self::MENSAJE_CELULAR, 'celular.required' => self::MENSAJE_CELULAR]);

        $pedido = Pedido::where('numero', trim($request->input('numero')))
            ->whereHas('cliente', fn ($q) => $q->where('telefono', $celular))->first();
        if (! $pedido) {
            return back()->withErrors(['numero' => 'No encontramos un pedido con ese número y ese celular.'])->withInput();
        }

        // Spec 005: pasa por la puerta única para que quede en la línea de tiempo y avise al coordinador.
        $pasos = app(PasosPedidoService::class);
        if (! $pasos->puedeCancelarCliente($pedido)) {
            return back()->with('aviso', 'Para cambios escríbenos por WhatsApp.');
        }

        $pasos->clienteCancela($pedido);

        return back()->with('success', "Pedido {$pedido->numero} cancelado.");
    }

    private function cliente(Request $request): ?Cliente
    {
        $id = $request->session()->get('tienda.cliente_id');

        return $id ? Cliente::find($id) : null;
    }
}
