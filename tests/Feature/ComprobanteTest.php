<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Cliente;
use App\Models\Pedido;
use App\Models\Producto;
use App\Models\User;
use App\Services\NotificacionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/**
 * Spec 001 · RF-10: "Comprobante de pedido" con productos, cantidad, precio por libra,
 * domicilio y total, y botón para compartirlo por WhatsApp (Colombia, +57).
 */
class ComprobanteTest extends TestCase
{
    use RefreshDatabase;

    private User $usuario;

    private function pedido(): Pedido
    {
        Permission::findOrCreate('ver pedidos', 'web');
        $this->usuario = tap(User::factory()->create())->givePermissionTo('ver pedidos');

        $categoria = Categoria::create(['nombre' => 'Verduras', 'slug' => 'verduras']);
        $tomate = Producto::create([
            'categoria_id' => $categoria->id, 'codigo' => 'TOM-01', 'nombre' => 'Tomate chonto',
            'precio' => 2900, 'unidad' => 'libra', 'stock' => 100,
        ]);
        $cliente = Cliente::create([
            'nombre' => 'Marta', 'telefono' => '3001234567',
            'direccion' => 'Calle 38 Sur # 40-10, Envigado', 'tipo' => 'regular',
        ]);

        $this->actingAs($this->usuario)->post(route('pedidos.store'), [
            'cliente_id' => $cliente->id,
            'direccion_entrega' => $cliente->direccion,
            'tipo_pago' => 'transferencia',
            'costo_delivery' => 5000,
            'items' => [['producto_id' => $tomate->id, 'cantidad' => 2]],
        ])->assertSessionHasNoErrors();

        return Pedido::with(['cliente', 'items'])->firstOrFail();
    }

    public function test_link_de_whatsapp_usa_el_codigo_57(): void
    {
        $servicio = app(NotificacionService::class);

        $this->assertStringStartsWith('https://wa.me/573001234567?text=', $servicio->linkWhatsapp('300 123 4567', 'hola'));
        $this->assertStringStartsWith('https://wa.me/573001234567?text=', $servicio->linkWhatsapp('+57 300 123 4567', 'hola'));
        $this->assertNull($servicio->linkWhatsapp('311123', 'hola'));
    }

    public function test_el_mensaje_del_comprobante_trae_todo_en_pesos(): void
    {
        $mensaje = app(NotificacionService::class)->mensajeComprobante($this->pedido());

        $this->assertStringContainsString('Comprobante de pedido', $mensaje);
        $this->assertStringContainsString('Tomate chonto', $mensaje);
        $this->assertStringContainsString('2 lb', $mensaje);
        $this->assertStringContainsString('$2.900/lb', $mensaje);
        $this->assertStringContainsString('Domicilio: $5.000', $mensaje);
        $this->assertStringContainsString('Total: $10.800', $mensaje);
        $this->assertStringNotContainsString('S/', $mensaje);
    }

    public function test_la_pagina_del_pedido_tiene_el_boton_de_whatsapp(): void
    {
        $pedido = $this->pedido();

        $this->actingAs($this->usuario)->get(route('pedidos.show', $pedido))
            ->assertOk()
            ->assertSee('Compartir comprobante')
            ->assertSee('https://wa.me/573001234567', false);
    }

    public function test_el_pdf_se_llama_comprobante_de_pedido(): void
    {
        $pedido = $this->pedido();
        $empresa = ['nombre' => 'Mayorista', 'direccion' => '', 'telefono' => '', 'email' => '', 'logo' => ''];

        $html = view('comprobantes.pedido', compact('pedido', 'empresa'))->render();

        $this->assertStringContainsString('COMPROBANTE DE PEDIDO', $html);
        $this->assertStringContainsString('2 lb', $html);
        $this->assertStringContainsString('$10.800', $html);
        $this->assertStringNotContainsString('RUC', $html);

        $this->actingAs($this->usuario)->get(route('pedidos.comprobante', $pedido))->assertOk();
    }

    public function test_la_notificacion_de_confirmado_no_usa_soles(): void
    {
        $pedido = $this->pedido();
        $pedido->estado = 'confirmado';

        $mensaje = app(NotificacionService::class)->construirMensaje($pedido);

        $this->assertStringContainsString('$10.800', $mensaje);
        $this->assertStringNotContainsString('S/', $mensaje);
    }
}
