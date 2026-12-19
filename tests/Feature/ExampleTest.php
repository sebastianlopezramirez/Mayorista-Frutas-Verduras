<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * La raíz del sitio lleva al panel (dashboard).
     * CRM Delivery no tiene página pública: "/" redirige a "/dashboard".
     */
    public function test_la_raiz_redirige_al_panel(): void
    {
        $response = $this->get('/');

        $response->assertRedirect(route('dashboard'));
    }

    /**
     * Un visitante sin sesión que intenta ver el panel
     * es enviado al formulario de inicio de sesión.
     */
    public function test_un_visitante_sin_sesion_va_al_login(): void
    {
        $response = $this->get(route('dashboard'));

        $response->assertRedirect(route('login'));
    }
}
