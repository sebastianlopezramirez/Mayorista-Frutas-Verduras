<?php

namespace Tests\Feature;

use App\Models\Pago;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/**
 * Spec 001 · RF-5 (solo efectivo, transferencia y Wompi) y RF-6 (otro medio se rechaza).
 */
class PagoMetodoTest extends TestCase
{
    use RefreshDatabase;

    private function usuarioCon(array $permisos): User
    {
        foreach ($permisos as $permiso) {
            Permission::findOrCreate($permiso, 'web');
        }

        return tap(User::factory()->create())->givePermissionTo($permisos);
    }

    public function test_acepta_tres_metodos(): void
    {
        $this->assertSame(['efectivo', 'transferencia', 'wompi'], array_keys(Pago::METODOS));

        $usuario = $this->usuarioCon(['ver pagos', 'registrar pagos']);

        foreach (array_keys(Pago::METODOS) as $metodo) {
            $this->actingAs($usuario)
                ->post(route('pagos.store'), ['metodo' => $metodo])
                ->assertSessionDoesntHaveErrors('metodo');
        }
    }

    public function test_rechaza_yape(): void
    {
        $usuario = $this->usuarioCon(['ver pagos', 'registrar pagos']);

        foreach (['yape', 'plin', 'tarjeta', 'otro'] as $metodo) {
            $this->actingAs($usuario)
                ->post(route('pagos.store'), ['metodo' => $metodo])
                ->assertSessionHasErrors('metodo');
        }
    }

    public function test_un_pedido_con_medio_de_pago_de_peru_se_rechaza(): void
    {
        $usuario = $this->usuarioCon(['ver pedidos']);

        $this->actingAs($usuario)
            ->post(route('pedidos.store'), ['tipo_pago' => 'yape'])
            ->assertSessionHasErrors('tipo_pago');

        $this->actingAs($usuario)
            ->post(route('pedidos.store'), ['tipo_pago' => 'wompi'])
            ->assertSessionDoesntHaveErrors('tipo_pago');
    }
}
