<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Blade;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Usar Bootstrap 5 para la paginación
        Paginator::useBootstrapFive();

        // Spec 001 · RF-1: @cop($valor) imprime el valor en pesos colombianos, p. ej. $12.500
        Blade::directive('cop', fn (string $valor) => "<?php echo \\App\\Services\\Moneda::cop({$valor}); ?>");
    }
}
