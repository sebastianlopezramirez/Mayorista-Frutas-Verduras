@extends('layouts.app')
@section('title', 'Editar Pedido ' . $pedido->numero)

@section('breadcrumb')
    <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('pedidos.index') }}">Pedidos</a></li>
        <li class="breadcrumb-item"><a href="{{ route('pedidos.show', $pedido) }}">{{ $pedido->numero }}</a></li>
        <li class="breadcrumb-item active">Editar</li>
    </ol></nav>
@endsection

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="page-title"><i class="bi bi-pencil me-2 text-warning"></i>Editar Pedido {{ $pedido->numero }}</h4>
    <a href="{{ route('pedidos.show', $pedido) }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Volver</a>
</div>

<form method="POST" action="{{ route('pedidos.update', $pedido) }}">
    @csrf @method('PUT')
    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header">Datos del Pedido</div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Cliente</label>
                            <input type="text" class="form-control" value="{{ $pedido->cliente->nombre }}" disabled>
                        </div>
                        <div class="col-12 text-muted small">
                            El paso, la fecha, la franja y el repartidor se cambian con los botones de "Pasos del pedido".
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold">Notas / observaciones</label>
                            <textarea name="notas" rows="3" class="form-control">{{ old('notas', $pedido->notas) }}</textarea>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card">
                <div class="card-header">Resumen</div>
                <div class="card-body">
                    <table class="table table-sm mb-0">
                        <tr><td>Subtotal</td><td class="text-end">@cop($pedido->subtotal)</td></tr>
                        <tr><td>Delivery</td><td class="text-end">@cop($pedido->costo_delivery)</td></tr>
                        <tr><td>Descuento</td><td class="text-end">- @cop($pedido->descuento)</td></tr>
                        <tr class="fw-bold border-top"><td>Total</td><td class="text-end">@cop($pedido->total)</td></tr>
                    </table>
                </div>
            </div>

            <div class="card mt-3">
                <div class="card-body d-grid gap-2">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Guardar cambios</button>
                    <a href="{{ route('pedidos.show', $pedido) }}" class="btn btn-outline-secondary">Cancelar</a>
                </div>
            </div>
        </div>
    </div>
</form>
@endsection
