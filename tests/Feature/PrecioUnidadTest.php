<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Producto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/**
 * Spec 002 · RF-7: precio por unidad opcional, en pesos enteros y con techo a la centena.
 */
class PrecioUnidadTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Categoria $categoria;

    protected function setUp(): void
    {
        parent::setUp();
        Permission::findOrCreate('ver productos', 'web');
        $this->admin = tap(User::factory()->create())->givePermissionTo('ver productos');
        $this->categoria = Categoria::create(['nombre' => 'Frutas', 'slug' => 'frutas']);
    }

    private function datos(array $cambios = []): array
    {
        return $cambios + [
            'categoria_id' => $this->categoria->id, 'codigo' => 'PIN-01', 'nombre' => 'Piña',
            'precio' => 2500, 'unidad' => 'libra', 'stock' => 0,
        ];
    }

    public function test_guarda_el_precio_por_unidad_con_techo_a_la_centena(): void
    {
        $this->actingAs($this->admin)->post(route('productos.store'), $this->datos(['precio_unidad' => 5730]))
            ->assertSessionHasNoErrors();

        $this->assertSame(5800, Producto::sole()->precio_unidad);
    }

    public function test_sin_precio_por_unidad_queda_vacio(): void
    {
        $this->actingAs($this->admin)->post(route('productos.store'), $this->datos(['precio_unidad' => '']))
            ->assertSessionHasNoErrors();

        $this->assertNull(Producto::sole()->precio_unidad);
    }

    public function test_se_cambia_y_se_quita_al_editar(): void
    {
        $producto = Producto::create($this->datos(['precio_unidad' => 6000]));

        $this->actingAs($this->admin)->put(route('productos.update', $producto), $this->datos(['precio_unidad' => 6500, 'activo' => 1]))
            ->assertSessionHasNoErrors();
        $this->assertSame(6500, $producto->fresh()->precio_unidad);

        $this->actingAs($this->admin)->put(route('productos.update', $producto), $this->datos(['precio_unidad' => '', 'activo' => 1]))
            ->assertSessionHasNoErrors();
        $this->assertNull($producto->fresh()->precio_unidad);
    }

    public function test_rechaza_decimales_y_negativos(): void
    {
        foreach ([-100, 1500.5, 'abc'] as $malo) {
            $this->actingAs($this->admin)->post(route('productos.store'), $this->datos(['precio_unidad' => $malo]))
                ->assertSessionHasErrors('precio_unidad');
        }
    }

    public function test_el_formulario_tiene_el_campo(): void
    {
        $this->actingAs($this->admin)->get(route('productos.create'))
            ->assertOk()->assertSee('name="precio_unidad"', false)->assertSee('Precio por unidad');

        $producto = Producto::create($this->datos(['precio_unidad' => 6000]));
        $this->actingAs($this->admin)->get(route('productos.edit', $producto))
            ->assertOk()->assertSee('name="precio_unidad" value="6000"', false);
    }
}
