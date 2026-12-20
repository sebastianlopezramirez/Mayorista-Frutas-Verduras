<?php

namespace Tests\Feature\Tienda;

use App\Models\Cliente;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Spec 002 · RF-1, RF-2 y RNF-3: página pública que pide solo el celular.
 */
class PedirCelularTest extends TestCase
{
    use RefreshDatabase;

    public function test_la_pagina_es_publica_y_pide_solo_el_celular(): void
    {
        $this->get(route('tienda.inicio'))
            ->assertOk()
            ->assertSee('name="celular"', false)
            ->assertDontSee('name="password"', false);
    }

    public function test_rechaza_un_celular_invalido(): void
    {
        foreach (['311123', '2001234567', '30012345678', 'abc'] as $malo) {
            $this->post(route('tienda.celular'), ['celular' => $malo])->assertSessionHasErrors('celular');
        }
    }

    public function test_acepta_el_celular_con_espacios_o_57(): void
    {
        $this->post(route('tienda.celular'), ['celular' => '+57 300 123 4567'])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('tienda.datos'));

        $this->assertSame('3001234567', session('tienda.celular'));
    }

    public function test_un_celular_conocido_va_al_saludo(): void
    {
        Cliente::create(['nombre' => 'Marta Gómez', 'telefono' => '3001234567', 'direccion' => 'Calle 38 Sur # 40-10', 'tipo' => 'regular']);

        $this->post(route('tienda.celular'), ['celular' => '3001234567'])
            ->assertRedirect(route('tienda.hola'));
    }

    public function test_maximo_10_intentos_por_minuto(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->post(route('tienda.celular'), ['celular' => '30012345'.str_pad((string) $i, 2, '0', STR_PAD_LEFT)]);
        }

        $this->post(route('tienda.celular'), ['celular' => '3001234599'])->assertStatus(429);
    }
}
