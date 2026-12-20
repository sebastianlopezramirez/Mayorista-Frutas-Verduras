<?php

namespace App\Http\Controllers\Tienda;

use App\Http\Controllers\Controller;
use App\Models\Cliente;
use App\Services\ClienteService;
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

    /** RF-6 (se completa en T8) */
    public function catalogo(Request $request)
    {
        if (! $this->cliente($request) || ! $request->session()->has('tienda.direccion')) {
            return redirect()->route('tienda.inicio');
        }

        return view('tienda.catalogo');
    }

    private function cliente(Request $request): ?Cliente
    {
        $id = $request->session()->get('tienda.cliente_id');

        return $id ? Cliente::find($id) : null;
    }
}
