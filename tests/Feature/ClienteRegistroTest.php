<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/**
 * Spec 001 · RF-7 (datos del cliente), RF-8 (celular), RF-9 (cédula).
 */
class ClienteRegistroTest extends TestCase
{
    use RefreshDatabase;

    private function operador(): User
    {
        Permission::findOrCreate('ver clientes', 'web');

        return tap(User::factory()->create())->givePermissionTo('ver clientes');
    }

    private function datos(array $cambios = []): array
    {
        return array_merge([
            'nombre' => 'Marta',
            'telefono' => '3001234567',
            'direccion' => 'Calle 38 Sur # 40-10, Envigado',
            'tipo' => 'regular',
        ], $cambios);
    }

    public function test_cedula_opcional(): void
    {
        $this->actingAs($this->operador())
            ->post(route('clientes.store'), $this->datos())
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('clientes', ['telefono' => '3001234567', 'cedula' => null]);
    }

    public function test_guarda_la_cedula_cuando_se_escribe(): void
    {
        $this->actingAs($this->operador())
            ->post(route('clientes.store'), $this->datos(['cedula' => '1036123456']))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('clientes', ['cedula' => '1036123456']);
    }

    public function test_exige_nombre_celular_y_direccion(): void
    {
        $this->actingAs($this->operador())
            ->post(route('clientes.store'), ['tipo' => 'regular'])
            ->assertSessionHasErrors(['nombre', 'telefono', 'direccion']);
    }

    public function test_rechaza_celular_invalido(): void
    {
        foreach (['311123', '6041234567', '30012345678', '300-123-4567'] as $celular) {
            $this->actingAs($this->operador())
                ->post(route('clientes.store'), $this->datos(['telefono' => $celular]))
                ->assertSessionHasErrors('telefono');
        }
    }

    public function test_rechaza_cedula_invalida(): void
    {
        foreach (['12345', 'ABC123', '12345678901', '1.036.123'] as $cedula) {
            $this->actingAs($this->operador())
                ->post(route('clientes.store'), $this->datos(['cedula' => $cedula]))
                ->assertSessionHasErrors('cedula');
        }
    }

    public function test_el_celular_no_se_repite_en_la_base_de_datos(): void
    {
        Cliente::create($this->datos());

        $this->expectException(QueryException::class);
        Cliente::create($this->datos(['nombre' => 'Otra']));
    }

    public function test_la_ciudad_por_defecto_es_envigado(): void
    {
        $cliente = Cliente::create($this->datos());

        $this->assertSame('Envigado', $cliente->fresh()->ciudad);
    }

    public function test_celular_repetido_recupera_cliente(): void
    {
        $existente = Cliente::create($this->datos());

        $this->actingAs($this->operador())
            ->post(route('clientes.store'), $this->datos(['nombre' => 'Marta Lucía', 'cedula' => '1036123456']))
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('clientes.show', $existente))
            ->assertSessionHas('info', 'Ya tienes cuenta con este celular');

        $this->assertSame(1, Cliente::count());
        $this->assertSame('Marta', $existente->fresh()->nombre);
    }

    public function test_una_cedula_repetida_no_impide_el_registro(): void
    {
        Cliente::create($this->datos(['cedula' => '1036123456']));

        $this->actingAs($this->operador())
            ->post(route('clientes.store'), $this->datos(['telefono' => '3109876543', 'cedula' => '1036123456']))
            ->assertSessionHasNoErrors();

        $this->assertSame(2, Cliente::count());
    }

    public function test_los_errores_se_explican_en_espanol(): void
    {
        $this->actingAs($this->operador())
            ->post(route('clientes.store'), $this->datos(['telefono' => '311123']))
            ->assertSessionHasErrors(['telefono' => 'El celular debe tener 10 dígitos y empezar por 3. Ej: 3001234567']);
    }
}
