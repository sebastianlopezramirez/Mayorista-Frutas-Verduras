@extends('layouts.tienda')
@section('title', 'Productos')

@section('content')
<h1 class="h5 mb-1">¿Qué te llevamos?</h1>
<p class="text-muted small">Escribe cuántas libras o unidades quieres. Lo que dejes en 0 no se pide.</p>
@if($tieneAnterior)
<a href="{{ route('tienda.repetir') }}" class="btn btn-outline-success w-100 mb-2"><i class="bi bi-arrow-repeat me-1"></i>Repetir mi último pedido</a>
@endif

@error('items')<div class="alert alert-danger">{{ $message }}</div>@enderror
@if($errors->any() && ! $errors->has('items'))<div class="alert alert-danger">Revisa las cantidades: deben ser números enteros.</div>@endif

<form method="POST" action="{{ route('tienda.carrito') }}">
    @csrf
    @foreach($categorias as $categoria)
    <h2 class="h6 text-success mt-3 mb-2 text-uppercase">{{ $categoria->nombre }}</h2>
    <div class="card mb-2">
        <ul class="list-group list-group-flush">
            @foreach($categoria->productos as $p)
            @php $previo = $enCarrito->get($p->id); @endphp
            <li class="list-group-item py-3">
                <div class="d-flex justify-content-between align-items-start gap-2">
                    <div>
                        <div class="fw-semibold">{{ $p->nombre }}</div>
                        <div class="small text-muted">
                            @cop($precios->precioCliente($p->precio))/lb
                            @if($p->precio_unidad) · @cop($precios->precioCliente($p->precio_unidad))/und @endif
                        </div>
                    </div>
                    <div class="d-flex gap-1 align-items-center flex-shrink-0">
                        <input type="number" inputmode="numeric" min="0" step="1" name="items[{{ $p->id }}][cantidad]"
                               value="{{ old("items.{$p->id}.cantidad", $previo['cantidad'] ?? 0) }}" class="form-control text-center" style="width:4.5rem">
                        @if($p->precio_unidad)
                        <select name="items[{{ $p->id }}][forma]" class="form-select" style="width:5.5rem">
                            <option value="libra" {{ old("items.{$p->id}.forma", $previo['forma'] ?? 'libra') === 'libra' ? 'selected' : '' }}>lb</option>
                            <option value="unidad" {{ old("items.{$p->id}.forma", $previo['forma'] ?? '') === 'unidad' ? 'selected' : '' }}>und</option>
                        </select>
                        @else
                        <span class="text-muted small" style="width:5.5rem">lb</span>
                        @endif
                    </div>
                </div>
            </li>
            @endforeach
        </ul>
    </div>
    @endforeach
    <div class="position-sticky bottom-0 py-3" style="background:#f4f7f2">
        <button type="submit" class="btn btn-success btn-lg w-100">Elegir día de entrega <i class="bi bi-arrow-right"></i></button>
    </div>
</form>
@endsection
