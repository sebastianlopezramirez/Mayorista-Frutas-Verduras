<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Cliente;
use App\Models\Configuracion;
use App\Models\Pedido;
use App\Models\Producto;
use App\Models\User;
use App\Models\Zona;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Spec 001 · RF-15: al instalar desde cero se carga solo lo necesario para Colombia.
 */
class DatosInicialesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'app.admin.name' => 'Sebastián',
            'app.admin.email' => 'dueno@ejemplo.co',
            'app.admin.password' => 'clave-de-prueba-123',
        ]);
    }

    public function test_carga_solo_lo_necesario(): void
    {
        $this->seed();

        $admin = User::sole();
        $this->assertSame('dueno@ejemplo.co', $admin->email);
        $this->assertTrue($admin->hasRole('super-admin'));
        $this->assertTrue(Hash::check('clave-de-prueba-123', $admin->password));

        $this->assertEqualsCanonicalizing(['Frutas', 'Verduras', 'Granos'], Categoria::pluck('nombre')->all());
        $this->assertSame(['Envigado'], Zona::pluck('nombre')->all());

        $this->assertSame(10, Producto::count());
        $this->assertSame(10, Producto::where('es_ejemplo', true)->count());
        $this->assertSame(0, Producto::where('precio', '<=', 0)->count());

        $this->assertSame(0, Cliente::count());
        $this->assertSame(0, Pedido::count());
    }

    public function test_la_configuracion_es_de_colombia(): void
    {
        $this->seed();

        $this->assertSame('COP', Configuracion::where('clave', 'moneda_codigo')->value('valor'));
        $this->assertSame('$', Configuracion::where('clave', 'moneda_simbolo')->value('valor'));
        $this->assertSame('America/Bogota', Configuracion::where('clave', 'timezone')->value('valor'));
        $this->assertNotNull(Configuracion::where('clave', 'empresa_nit')->first());
        $this->assertNull(Configuracion::where('clave', 'empresa_ruc')->first());
    }

    public function test_sin_clave_en_el_env_no_usa_password(): void
    {
        config(['app.admin.password' => null]);

        $this->seed();

        $this->assertFalse(Hash::check('password', User::sole()->password));
    }

    public function test_se_puede_correr_dos_veces_sin_duplicar(): void
    {
        $this->seed();
        $this->seed();

        $this->assertSame(1, User::count());
        $this->assertSame(3, Categoria::count());
        $this->assertSame(10, Producto::count());
    }

    public function test_borra_solo_ejemplos(): void
    {
        $this->seed();
        $propio = Producto::create([
            'categoria_id' => Categoria::where('slug', 'frutas')->value('id'),
            'codigo' => 'GUA-01', 'nombre' => 'Guayaba', 'precio' => 3000, 'unidad' => 'libra', 'stock' => 10,
        ]);

        $this->actingAs(User::sole())
            ->post(route('productos.borrar-ejemplos'))
            ->assertRedirect(route('productos.index'))
            ->assertSessionHas('success', '10 productos de ejemplo borrados.');

        $this->assertSame([$propio->id], Producto::pluck('id')->all());
    }

    public function test_solo_el_administrador_puede_borrar_ejemplos(): void
    {
        $this->seed();
        $operador = tap(User::factory()->create())->assignRole('operador');

        $this->actingAs($operador)->post(route('productos.borrar-ejemplos'))->assertForbidden();

        $this->assertSame(10, Producto::count());
    }
}
