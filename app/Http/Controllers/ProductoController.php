<?php

namespace App\Http\Controllers;

use App\Models\Categoria;
use App\Models\PedidoItem;
use App\Models\Producto;
use App\Services\PrecioService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ProductoController extends Controller
{
    public function index(Request $request)
    {
        $query = Producto::with('categoria');

        if ($request->filled('buscar')) {
            $b = $request->buscar;
            $query->where(function ($q) use ($b) {
                $q->where('nombre', 'like', "%{$b}%")
                    ->orWhere('codigo', 'like', "%{$b}%");
            });
        }
        if ($request->filled('categoria_id')) {
            $query->where('categoria_id', $request->categoria_id);
        }
        if ($request->filled('disponible')) {
            $query->where('disponible', $request->disponible === '1');
        }

        $productos = $query->latest()->paginate(20)->withQueryString();
        $categorias = Categoria::activas()->get();

        return view('productos.index', compact('productos', 'categorias'));
    }

    public function create()
    {
        $categorias = Categoria::activas()->get();

        return view('productos.create', compact('categorias'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'categoria_id' => 'required|exists:categorias,id',
            'codigo' => 'required|string|max:30|unique:productos,codigo',
            'nombre' => 'required|string|max:150',
            'descripcion' => 'nullable|string',
            'precio' => 'required|numeric|min:0',
            'precio_unidad' => 'nullable|integer|min:1',
            'precio_delivery' => 'nullable|numeric|min:0',
            'unidad' => 'required|string|max:30',
            'paso_gramos' => 'nullable|integer|min:1|max:50000',
            'stock' => 'required|integer|min:0',
            'disponible' => 'boolean',
            'imagen' => 'nullable|image|max:2048',
        ]);

        if ($request->hasFile('imagen')) {
            $data['imagen'] = $request->file('imagen')->store('productos', 'public');
        }
        $data['disponible'] = $request->boolean('disponible');
        if (($data['paso_gramos'] ?? null) === null) {
            unset($data['paso_gramos']);   // RF-11: si no se escribe, queda 1 libra (500 g) o el paso que ya tenía
        }
        $data['activo'] = true;
        $data['precio_unidad'] = $this->precioUnidad($data);

        $producto = Producto::create($data);

        return redirect()->route('productos.index')
            ->with('success', "Producto '{$producto->nombre}' creado exitosamente.");
    }

    public function show(Producto $producto)
    {
        $producto->load('categoria');
        // últimos 10 pedidos donde aparece el producto
        $ventasRecientes = PedidoItem::with('pedido.cliente')
            ->where('producto_id', $producto->id)
            ->latest()
            ->limit(10)
            ->get();
        $totalVendido = PedidoItem::where('producto_id', $producto->id)->sum('cantidad');

        return view('productos.show', compact('producto', 'ventasRecientes', 'totalVendido'));
    }

    public function edit(Producto $producto)
    {
        $categorias = Categoria::activas()->get();

        return view('productos.edit', compact('producto', 'categorias'));
    }

    public function update(Request $request, Producto $producto)
    {
        $data = $request->validate([
            'categoria_id' => 'required|exists:categorias,id',
            'codigo' => "required|string|max:30|unique:productos,codigo,{$producto->id}",
            'nombre' => 'required|string|max:150',
            'descripcion' => 'nullable|string',
            'precio' => 'required|numeric|min:0',
            'precio_unidad' => 'nullable|integer|min:1',
            'precio_delivery' => 'nullable|numeric|min:0',
            'unidad' => 'required|string|max:30',
            'paso_gramos' => 'nullable|integer|min:1|max:50000',
            'stock' => 'required|integer|min:0',
            'disponible' => 'boolean',
            'activo' => 'boolean',
            'imagen' => 'nullable|image|max:2048',
        ]);

        if ($request->hasFile('imagen')) {
            if ($producto->imagen) {
                Storage::disk('public')->delete($producto->imagen);
            }
            $data['imagen'] = $request->file('imagen')->store('productos', 'public');
        }
        $data['disponible'] = $request->boolean('disponible');
        if (($data['paso_gramos'] ?? null) === null) {
            unset($data['paso_gramos']);   // RF-11: si no se escribe, queda 1 libra (500 g) o el paso que ya tenía
        }
        $data['activo'] = $request->boolean('activo');
        $data['precio_unidad'] = $this->precioUnidad($data);

        $producto->update($data);

        return redirect()->route('productos.index')
            ->with('success', 'Producto actualizado correctamente.');
    }

    public function destroy(Producto $producto)
    {
        if ($producto->imagen) {
            Storage::disk('public')->delete($producto->imagen);
        }
        $producto->delete();

        return redirect()->route('productos.index')
            ->with('success', 'Producto eliminado.');
    }

    /**
     * Spec 001 · RF-15: borra en una sola acción los productos de ejemplo de la instalación.
     * Es borrado suave (SoftDeletes): los pedidos de prueba conservan el nombre del producto.
     */
    public function borrarEjemplos()
    {
        $borrados = Producto::where('es_ejemplo', true)->delete();

        return redirect()->route('productos.index')
            ->with('success', "{$borrados} productos de ejemplo borrados.");
    }

    /** Spec 002 · RF-7: precio por unidad opcional, con techo a la centena como el de la libra. */
    private function precioUnidad(array $data): ?int
    {
        $precio = $data['precio_unidad'] ?? null;

        return $precio === null ? null : app(PrecioService::class)->precioCliente((int) $precio);
    }
}
