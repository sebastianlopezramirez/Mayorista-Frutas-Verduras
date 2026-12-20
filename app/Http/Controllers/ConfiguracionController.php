<?php

namespace App\Http\Controllers;

use App\Models\Configuracion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class ConfiguracionController extends Controller
{
    public function index()
    {
        $configs = Configuracion::all()->groupBy('grupo');

        return view('configuracion.index', compact('configs'));
    }

    public function update(Request $request)
    {
        // Spec 002 · RF-11 y RF-16: el ciclo y el WhatsApp del negocio se validan antes de guardar.
        $request->validate([
            'ciclo_dias_pedido' => 'sometimes|array|min:1',
            'ciclo_dias_pedido.*' => 'integer|between:1,7',
            'ciclo_dias_entrega' => 'sometimes|array|min:1',
            'ciclo_dias_entrega.*' => 'integer|between:1,7',
            'ciclo_anticipacion_dias' => 'sometimes|integer|between:0,7',
            'ciclo_dia_cierre' => 'sometimes|integer|between:1,7',
            'ciclo_franjas' => ['sometimes', 'string', 'regex:/^\s*\d{2}:\d{2}-\d{2}:\d{2}(\s*,\s*\d{2}:\d{2}-\d{2}:\d{2})*\s*$/'],
            'empresa_whatsapp' => ['sometimes', 'nullable', 'regex:/^3\d{9}$/'],
        ], [
            'ciclo_franjas.regex' => 'Escribe las franjas así: 08:00-12:00, 14:00-18:00',
            'empresa_whatsapp.regex' => 'El WhatsApp debe tener 10 dígitos y empezar por 3.',
        ]);

        $data = $request->except(['_token', '_method']);
        foreach (['ciclo_dias_pedido', 'ciclo_dias_entrega'] as $clave) {
            if (is_array($data[$clave] ?? null)) {
                $dias = array_map('intval', $data[$clave]);
                sort($dias);
                $data[$clave] = implode(',', array_unique($dias));
            }
        }
        if (isset($data['ciclo_franjas'])) {
            $data['ciclo_franjas'] = implode(',', array_map('trim', explode(',', $data['ciclo_franjas'])));
        }

        foreach ($data as $clave => $valor) {
            Configuracion::establecer($clave, $valor);
        }

        Cache::flush();

        return back()->with('success', 'Configuración guardada correctamente.');
    }
}
