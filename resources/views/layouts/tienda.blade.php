<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Haz tu pedido') · {{ \App\Models\Configuracion::obtener('empresa_nombre', 'Frutas y verduras') }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body { background: #f4f7f2; overflow-x: hidden; }
        .tienda { max-width: 560px; margin: 0 auto; padding: 1rem; }
        .tienda .card { border: none; border-radius: 14px; box-shadow: 0 2px 8px rgba(0,0,0,.06); }
        .tienda .btn-lg { padding: .8rem 1rem; }
        .marca { color: #2e7d32; font-weight: 700; }
    </style>
</head>
<body>
<main class="tienda">
    <div class="text-center my-3">
        <div class="marca fs-5"><i class="bi bi-basket2-fill me-1"></i>{{ \App\Models\Configuracion::obtener('empresa_nombre', 'Frutas y verduras') }}</div>
    </div>
    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if(session('aviso'))<div class="alert alert-warning">{{ session('aviso') }}</div>@endif
    @yield('content')
</main>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
@stack('scripts')
</body>
</html>
