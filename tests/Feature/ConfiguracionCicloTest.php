<?php

namespace Tests\Feature;

use App\Models\Configuracion;
use App\Models\User;
use App\Services\CalendarioService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Spec 002 · RF-11 y RF-16: el admin configura el ciclo de pedidos y el WhatsApp del negocio.
 */
class ConfiguracionCicloTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.admin.email' => 'dueno@ejemplo.co', 'app.admin.password' => 'clave-de-prueba-123']);
        $this->seed();
        $this->admin = User::sole();
    }

    private function guardar(array $cambios = [])
    {
        return $this->actingAs($this->admin)->put(route('configuracion.update'), $cambios + [
            'ciclo_dias_pedido' => [1, 2, 3, 4, 5, 6],
            'ciclo_dias_entrega' => [1, 3, 4, 5, 6, 7],
            'ciclo_anticipacion_dias' => 2,
            'ciclo_dia_cierre' => 1,
            'ciclo_franjas' => '08:00-12:00, 14:00-18:00',
            'empresa_whatsapp' => '3137921336',
        ]);
    }

    public function test_la_pantalla_muestra_el_ciclo(): void
    {
        $this->actingAs($this->admin)->get(route('configuracion.index'))
            ->assertOk()
            ->assertSee('Ciclo de pedidos')
            ->assertSee('name="ciclo_dias_entrega[]"', false)
            ->assertSee('08:00-12:00,14:00-18:00');
    }

    public function test_guarda_dias_como_lista_y_el_calendario_los_usa(): void
    {
        $this->guardar(['ciclo_dias_entrega' => [3, 5], 'ciclo_franjas' => '09:00-11:00'])->assertSessionHasNoErrors();

        $this->assertSame('3,5', Configuracion::obtener('ciclo_dias_entrega'));
        $this->assertSame('09:00-11:00', Configuracion::obtener('ciclo_franjas'));
        $this->assertSame(['09:00-11:00'], CalendarioService::desdeConfiguracion()->franjas());
    }

    public function test_rechaza_valores_invalidos(): void
    {
        $this->guardar(['ciclo_dias_entrega' => [8]])->assertSessionHasErrors('ciclo_dias_entrega.0');
        $this->guardar(['ciclo_dias_pedido' => []])->assertSessionHasErrors('ciclo_dias_pedido');
        $this->guardar(['ciclo_anticipacion_dias' => -1])->assertSessionHasErrors('ciclo_anticipacion_dias');
        $this->guardar(['ciclo_franjas' => 'mañana'])->assertSessionHasErrors('ciclo_franjas');
        $this->guardar(['empresa_whatsapp' => '12345'])->assertSessionHasErrors('empresa_whatsapp');
    }
}
