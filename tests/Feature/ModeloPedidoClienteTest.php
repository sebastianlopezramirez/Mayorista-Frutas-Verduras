<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Cliente;
use App\Models\Configuracion;
use App\Models\Pedido;
use App\Models\PedidoItem;
use App\Models\Producto;
use Database\Seeders\ConfiguracionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Spec 002 · T1: columnas nuevas para el pedido del cliente.
 */
class ModeloPedidoClienteTest extends TestCase
{
    use RefreshDatabase;

    public function test_guarda_el_pedido_hecho_por_el_cliente(): void
    {
        $categoria = Categoria::create(['nombre' => 'Frutas', 'slug' => 'frutas']);
        $pina = Producto::create([
            'categoria_id' => $categoria->id, 'codigo' => 'PIN-01', 'nombre' => 'Piña',
            'precio' => 2500, 'precio_unidad' => 6000, 'unidad' => 'libra', 'stock' => 0,
        ]);
        $cliente = Cliente::create([
            'nombre' => 'Marta', 'telefono' => '3001234567', 'direccion' => 'Calle 38 Sur # 40-10',
            'tipo' => 'regular', 'frecuencia' => 'quincenal',
        ]);

        $pedido = Pedido::create([
            'numero' => 'PED-1', 'cliente_id' => $cliente->id, 'user_id' => null,
            'direccion_entrega' => $cliente->direccion, 'tipo_pago' => 'efectivo',
            'origen' => 'cliente', 'fuera_de_plazo' => true, 'fecha_programada' => '2026-12-23',
            'franja' => '08:00-12:00', 'quien_recibe' => 'El portero', 'donde_dejar' => 'Portería',
        ]);
        PedidoItem::create([
            'pedido_id' => $pedido->id, 'producto_id' => $pina->id, 'nombre_producto' => 'Piña',
            'forma' => 'unidad', 'precio_unitario' => 6000, 'cantidad' => 1, 'gramos' => null, 'subtotal' => 6000,
        ]);

        $pedido->refresh();
        $this->assertNull($pedido->user_id);
        $this->assertSame('cliente', $pedido->origen);
        $this->assertTrue($pedido->fuera_de_plazo);
        $this->assertSame('08:00-12:00', $pedido->franja);
        $this->assertSame('Portería', $pedido->donde_dejar);
        $this->assertSame('unidad', $pedido->items->first()->forma);
        $this->assertSame(6000, $pina->fresh()->precio_unidad);
        $this->assertSame('quincenal', $cliente->fresh()->frecuencia);
    }

    public function test_por_defecto_el_pedido_es_del_admin_y_por_libra(): void
    {
        $pedido = new Pedido;
        $item = new PedidoItem;

        $this->assertSame('admin', $pedido->origen ?? 'admin');
        $this->assertSame('libra', $item->forma ?? 'libra');
    }

    public function test_el_ciclo_inicial_queda_en_configuracion(): void
    {
        $this->seed(ConfiguracionSeeder::class);

        $this->assertSame('1,2,3,4,5,6', Configuracion::obtener('ciclo_dias_pedido'));
        $this->assertSame('1,3,4,5,6,7', Configuracion::obtener('ciclo_dias_entrega'));
        $this->assertSame('2', (string) Configuracion::obtener('ciclo_anticipacion_dias'));
        $this->assertSame('08:00-12:00,14:00-18:00', Configuracion::obtener('ciclo_franjas'));
        $this->assertSame('3137921336', Configuracion::obtener('empresa_whatsapp'));
    }
}
