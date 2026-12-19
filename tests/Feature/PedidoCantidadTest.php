<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Cliente;
use App\Models\Producto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/**
 * Spec 001 · RF-11 (pasos de 1 libra = 500 g, configurable), RF-12 (cantidad válida)
 * y RF-14 (total exacto, sin volver a redondear).
 */
class PedidoCantidadTest extends TestCase
{
    use RefreshDatabase;

    private function usuarioCon(string $permiso): User
    {
        Permission::findOrCreate($permiso, 'web');

        return tap(User::factory()->create())->givePermissionTo($permiso);
    }

    private function producto(array $cambios = []): Producto
    {
        $categoria = Categoria::create(['nombre' => 'Verduras', 'slug' => 'verduras']);

        return Producto::create(array_merge([
            'categoria_id' => $categoria->id,
            'codigo' => 'TOM-01',
            'nombre' => 'Tomate chonto',
            'precio' => 2900,
            'unidad' => 'libra',
            'stock' => 100,
        ], $cambios));
    }

    private function pedir(Producto $producto, mixed $cantidad)
    {
        $cliente = Cliente::firstOrCreate(['telefono' => '3001234567'], [
            'nombre' => 'Marta',
            'direccion' => 'Calle 38 Sur # 40-10, Envigado',
            'tipo' => 'regular',
        ]);

        return $this->actingAs($this->usuarioCon('ver pedidos'))
            ->post(route('pedidos.store'), [
                'cliente_id' => $cliente->id,
                'direccion_entrega' => $cliente->direccion,
                'tipo_pago' => 'efectivo',
                'costo_delivery' => 5000,
                'items' => [['producto_id' => $producto->id, 'cantidad' => $cantidad]],
            ]);
    }

    public function test_el_paso_por_defecto_es_una_libra(): void
    {
        $this->assertSame(500, $this->producto()->fresh()->paso_gramos);
    }

    public function test_dos_libras_son_1000_gramos(): void
    {
        $this->pedir($this->producto(), 2)->assertSessionHasNoErrors();

        // Ejemplo del plan: tomate $2.900/lb × 2 lb = $5.800 + domicilio $5.000 = $10.800.
        $this->assertDatabaseHas('pedido_items', ['cantidad' => 2, 'gramos' => 1000, 'subtotal' => 5800]);
        $this->assertDatabaseHas('pedidos', ['subtotal' => 5800, 'costo_delivery' => 5000, 'total' => 10800]);
    }

    public function test_el_dueno_puede_cambiar_el_paso_de_un_producto(): void
    {
        $this->pedir($this->producto(['paso_gramos' => 250]), 3)->assertSessionHasNoErrors();

        $this->assertDatabaseHas('pedido_items', ['cantidad' => 3, 'gramos' => 750]);
    }

    public function test_rechaza_cero(): void
    {
        $this->pedir($this->producto(), 0)->assertSessionHasErrors('items.0.cantidad');
        $this->assertDatabaseCount('pedidos', 0);
    }

    public function test_rechaza_medias_libras_y_negativos(): void
    {
        $producto = $this->producto();

        foreach ([1.5, -1, 'dos'] as $cantidad) {
            $this->pedir($producto, $cantidad)->assertSessionHasErrors('items.0.cantidad');
        }
    }

    public function test_el_formulario_de_producto_guarda_el_paso(): void
    {
        $categoria = Categoria::create(['nombre' => 'Frutas', 'slug' => 'frutas']);

        $this->actingAs($this->usuarioCon('ver productos'))
            ->post(route('productos.store'), [
                'categoria_id' => $categoria->id,
                'codigo' => 'MOR-01',
                'nombre' => 'Mora',
                'precio' => 4500,
                'unidad' => 'libra',
                'stock' => 20,
                'paso_gramos' => 250,
            ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('productos', ['codigo' => 'MOR-01', 'paso_gramos' => 250]);
    }
}
