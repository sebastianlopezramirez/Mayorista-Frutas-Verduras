<?php

namespace Tests\Feature\Tienda;

use App\Models\Categoria;
use App\Models\Cliente;
use App\Models\Producto;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Base para las pruebas de la tienda (spec 002). Hoy es lunes 21-12-2026, 9:00 a. m. en Colombia.
 */
abstract class TiendaTestCase extends TestCase
{
    use RefreshDatabase;

    protected Producto $tomate;

    protected Producto $pina;

    protected Cliente $marta;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-12-21 09:00', 'America/Bogota'));
        config(['app.admin.email' => 'dueno@ejemplo.co', 'app.admin.password' => 'clave-de-prueba-123']);
        $this->seed();

        $verduras = Categoria::where('slug', 'verduras')->firstOrFail();
        $frutas = Categoria::where('slug', 'frutas')->firstOrFail();
        $this->tomate = Producto::create([
            'categoria_id' => $verduras->id, 'codigo' => 'T-TOM', 'nombre' => 'Tomate de prueba',
            'precio' => 2900, 'precio_unidad' => 600, 'unidad' => 'libra', 'stock' => 0, 'disponible' => true, 'activo' => true,
        ]);
        $this->pina = Producto::create([
            'categoria_id' => $frutas->id, 'codigo' => 'T-PIN', 'nombre' => 'Piña de prueba',
            'precio' => 2500, 'unidad' => 'libra', 'stock' => 0, 'disponible' => true, 'activo' => true,
        ]);
        $this->marta = Cliente::create([
            'nombre' => 'Marta', 'telefono' => '3001234567', 'direccion' => 'Cra 41 # 40 Sur 15, Envigado', 'tipo' => 'regular',
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    protected function entrarComoMarta(): void
    {
        $this->post(route('tienda.celular'), ['celular' => '3001234567']);
        $this->post(route('tienda.direccion'), ['confirmar' => 1]);
    }

    protected function carritoBasico()
    {
        return $this->post(route('tienda.carrito'), ['items' => [
            $this->tomate->id => ['cantidad' => 2, 'forma' => 'libra'],
            $this->pina->id => ['cantidad' => 0, 'forma' => 'libra'],
        ]]);
    }

    protected function carritoConUnidades()
    {
        return $this->post(route('tienda.carrito'), ['items' => [
            $this->tomate->id => ['cantidad' => 3, 'forma' => 'unidad'],
            $this->pina->id => ['cantidad' => 2, 'forma' => 'libra'],
        ]]);
    }

    protected function entrega(array $cambios = [])
    {
        return $this->post(route('tienda.entrega.guardar'), $cambios + [
            'fecha' => '2026-12-23', 'franja' => '08:00-12:00', 'tipo_pago' => 'efectivo',
            'quien_recibe' => 'El portero', 'donde_dejar' => 'Portería', 'notas' => 'Tomates no muy maduros',
            'frecuencia' => 'semanal',
        ]);
    }
}
