<?php

namespace Tests\Feature\Tienda;

use App\Models\Cliente;
use App\Support\Mascara;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Spec 002 · RF-3, RF-4 y RF-5: cliente conocido o nuevo, sin mostrar datos ajenos.
 */
class PedirClienteTest extends TestCase
{
    use RefreshDatabase;

    private function marta(): Cliente
    {
        return Cliente::create([
            'nombre' => 'Marta', 'apellido' => 'Gómez Restrepo', 'cedula' => '43123456',
            'telefono' => '3001234567', 'direccion' => 'Cra 41 # 40 Sur 15, Envigado', 'tipo' => 'regular',
        ]);
    }

    public function test_enmascara_la_direccion_y_deja_el_primer_nombre(): void
    {
        $this->assertSame('Cra 41 # ·· Sur ··, Envigado', Mascara::direccion('Cra 41 # 40 Sur 15, Envigado'));
        $this->assertSame('Calle 38 Sur # ··-··', Mascara::direccion('Calle 38 Sur # 40-10'));
        $this->assertSame('Marta', Mascara::primerNombre('Marta Lucía'));
    }

    public function test_saluda_y_no_muestra_datos_completos(): void
    {
        $this->marta();
        $this->post(route('tienda.celular'), ['celular' => '3001234567']);

        $this->get(route('tienda.hola'))
            ->assertOk()
            ->assertSee('Hola, Marta')
            ->assertSee('Cra 41 # ·· Sur ··')
            ->assertDontSee('40 Sur 15')
            ->assertDontSee('43123456')
            ->assertDontSee('Gómez');
    }

    public function test_confirma_su_direccion_y_sigue(): void
    {
        $marta = $this->marta();
        $this->post(route('tienda.celular'), ['celular' => '3001234567']);

        $this->post(route('tienda.direccion'), ['confirmar' => 1])->assertRedirect(route('tienda.catalogo'));
        $this->assertSame($marta->id, session('tienda.cliente_id'));
        $this->assertSame($marta->direccion, session('tienda.direccion'));
    }

    public function test_puede_escribir_otra_direccion_para_este_pedido(): void
    {
        $this->marta();
        $this->post(route('tienda.celular'), ['celular' => '3001234567']);

        $this->post(route('tienda.direccion'), ['direccion' => 'Calle 10 Sur # 43-20, Envigado'])
            ->assertRedirect(route('tienda.catalogo'));
        $this->assertSame('Calle 10 Sur # 43-20, Envigado', session('tienda.direccion'));
    }

    public function test_un_cliente_nuevo_deja_sus_datos(): void
    {
        $this->post(route('tienda.celular'), ['celular' => '3109876543']);

        $this->get(route('tienda.datos'))->assertOk()->assertSee('name="nombre"', false)->assertSee('name="cedula"', false);

        $this->post(route('tienda.datos.guardar'), [
            'nombre' => 'Jonathan', 'direccion' => 'Cra 43A # 36 Sur 10, Envigado', 'cedula' => '',
        ])->assertSessionHasNoErrors()->assertRedirect(route('tienda.catalogo'));

        $cliente = Cliente::where('telefono', '3109876543')->sole();
        $this->assertSame('Jonathan', $cliente->nombre);
        $this->assertSame($cliente->id, session('tienda.cliente_id'));
    }

    public function test_un_cliente_nuevo_debe_dar_nombre_y_direccion(): void
    {
        $this->post(route('tienda.celular'), ['celular' => '3109876543']);

        $this->post(route('tienda.datos.guardar'), ['nombre' => '', 'direccion' => '', 'cedula' => '12'])
            ->assertSessionHasErrors(['nombre', 'direccion', 'cedula']);
    }

    public function test_sin_celular_no_se_salta_al_catalogo(): void
    {
        $this->get(route('tienda.hola'))->assertRedirect(route('tienda.inicio'));
        $this->get(route('tienda.catalogo'))->assertRedirect(route('tienda.inicio'));
    }
}
