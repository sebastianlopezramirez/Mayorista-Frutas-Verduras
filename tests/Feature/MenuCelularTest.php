<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Spec 003 (prueba en celular, 2026-12-20): en el celular el botón del menú
 * del admin debe abrir el menú lateral, no solo encogerlo.
 */
class MenuCelularTest extends TestCase
{
    use RefreshDatabase;

    public function test_el_boton_del_menu_abre_el_menu_en_el_celular(): void
    {
        config([
            'app.admin.email' => 'dueno@ejemplo.co',
            'app.admin.password' => 'clave-de-prueba-123',
        ]);
        $this->seed();

        $html = $this->actingAs(User::sole())->get(route('dashboard'))->assertOk()->getContent();

        $this->assertStringContainsString('id="sidebar-backdrop"', $html);
        $this->assertStringContainsString("sidebar.classList.toggle('mobile-open')", $html);
        $this->assertStringContainsString("matchMedia('(max-width: 768px)')", $html);
    }
}
