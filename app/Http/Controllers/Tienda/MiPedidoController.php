<?php

namespace App\Http\Controllers\Tienda;

use App\Http\Controllers\Controller;
use App\Models\Cliente;
use App\Models\Pedido;
use App\Services\CalendarioService;
use App\Services\PasosPedidoService;
use App\Services\PedidoClienteService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;

/**
 * Spec 005 · "Mi pedido": el cliente ve sus pedidos y responde al coordinador.
 * Se entra con el enlace secreto del WhatsApp; el celular lo recuerda 60 días (cookie cifrada).
 */
class MiPedidoController extends Controller
{
    public const COOKIE = 'mi_cliente';

    public const MINUTOS = 60 * 24 * 60;

    public const ACTIVOS = ['pendiente', 'confirmado', 'preparando', 'listo', 'en_camino'];

    public function __construct(private PasosPedidoService $pasos) {}

    /** RF-2 y RF-3: recuerda al cliente en este celular. */
    public static function recordar(int $clienteId): void
    {
        Cookie::queue(self::COOKIE, (string) $clienteId, self::MINUTOS);
    }

    /** RF-6 */
    public function index(Request $request)
    {
        $cliente = $this->clienteRecordado($request);
        if (! $cliente) {
            return $this->sinAcceso();
        }

        $activos = Pedido::where('cliente_id', $cliente->id)->whereIn('estado', self::ACTIVOS)
            ->orderBy('fecha_programada')->orderBy('id')->get();
        $terminados = Pedido::where('cliente_id', $cliente->id)->whereNotIn('estado', self::ACTIVOS)
            ->latest('id')->limit(10)->get();

        return view('mi_pedido.index', compact('cliente', 'activos', 'terminados'));
    }

    /** RF-1, RF-2, RF-7 a RF-9 */
    public function ver(string $codigo)
    {
        $pedido = $this->pedido($codigo);
        if (! $pedido) {
            return $this->sinAcceso();
        }
        self::recordar($pedido->cliente_id);

        $pedido->load(['items', 'pasos', 'pagos', 'repartidor', 'cliente']);

        return view('mi_pedido.show', [
            'pedido' => $pedido,
            'paso' => $this->pasos->pasoActual($pedido),
            'fechas' => $pedido->fecha_propuesta ? $this->fechasLibres($pedido) : [],
            'franjas' => CalendarioService::desdeConfiguracion()->franjas(),
            'puedeCancelar' => $this->pasos->puedeCancelarCliente($pedido),
        ]);
    }

    /** RF-10 */
    public function meSirve(string $codigo)
    {
        $pedido = $this->pedidoOFallar($codigo);
        $this->pasos->clienteAcepta($pedido);

        return redirect()->route('mipedido.ver', $codigo)->with('success', '¡Listo! Tu pedido quedó confirmado.');
    }

    /** RF-11 */
    public function otraFecha(Request $request, string $codigo)
    {
        $pedido = $this->pedidoOFallar($codigo);
        $datos = $request->validate([
            'fecha' => 'required|date_format:Y-m-d',
            'franja' => 'required|string|max:20',
        ], ['fecha.required' => 'Escoge la fecha que prefieres.']);

        $this->pasos->clientePideOtraFecha($pedido, $datos['fecha'], $datos['franja']);

        return redirect()->route('mipedido.ver', $codigo)->with('success', 'Le avisamos al coordinador. Te confirmamos pronto.');
    }

    /** RF-12 */
    public function cancelar(Request $request, string $codigo)
    {
        $pedido = $this->pedidoOFallar($codigo);
        $datos = $request->validate(['motivo' => 'nullable|string|max:120']);

        $this->pasos->clienteCancela($pedido, $datos['motivo'] ?? null);

        return redirect()->route('mipedido.ver', $codigo)->with('success', "Pedido {$pedido->numero} cancelado.");
    }

    /** RF-13: lleva a /pedir con los productos de este pedido y los precios de hoy. */
    public function repetir(Request $request, string $codigo, PedidoClienteService $pedidos)
    {
        $pedido = $this->pedidoOFallar($codigo);
        $cliente = $pedido->cliente;

        $request->session()->forget('tienda');
        $request->session()->put('tienda.celular', $cliente->telefono);
        $request->session()->put('tienda.cliente_id', $cliente->id);
        $request->session()->put('tienda.direccion', $cliente->direccion);

        [$carrito, $avisos] = $pedidos->carritoParaRepetir($pedido->load('items.producto'));
        if ($carrito === []) {
            return redirect()->route('tienda.catalogo')->with('aviso', 'Los productos de ese pedido ya no están disponibles.');
        }

        $request->session()->put('tienda.carrito', $carrito);
        $redirect = redirect()->route('tienda.catalogo')->with('success', 'Cargamos ese pedido con los precios de hoy. Cambia lo que necesites.');

        return $avisos ? $redirect->with('aviso', implode(' ', $avisos)) : $redirect;
    }

    /** RF-11: fechas válidas del ciclo donde el cliente no tiene otro pedido. */
    private function fechasLibres(Pedido $pedido): array
    {
        $ocupadas = Pedido::where('cliente_id', $pedido->cliente_id)->whereKeyNot($pedido->id)
            ->where('estado', '!=', 'cancelado')->whereNotNull('fecha_programada')
            ->pluck('fecha_programada')->map(fn ($f) => $f->toDateString())->all();

        return array_values(array_diff(CalendarioService::desdeConfiguracion()->fechasDisponibles(now()), $ocupadas));
    }

    private function clienteRecordado(Request $request): ?Cliente
    {
        $id = $request->cookie(self::COOKIE);

        return ctype_digit((string) $id) ? Cliente::find((int) $id) : null;
    }

    /** RF-16: solo el código secreto abre el pedido. */
    private function pedido(string $codigo): ?Pedido
    {
        if (strlen($codigo) < 32 || strlen($codigo) > 64) {
            return null;
        }

        return Pedido::where('codigo_cliente', $codigo)->first();
    }

    private function pedidoOFallar(string $codigo): Pedido
    {
        $pedido = $this->pedido($codigo);
        abort_unless($pedido !== null, 404);

        return $pedido;
    }

    /** RF-4 */
    private function sinAcceso()
    {
        return response()->view('mi_pedido.sin_acceso', [], 404);
    }
}
