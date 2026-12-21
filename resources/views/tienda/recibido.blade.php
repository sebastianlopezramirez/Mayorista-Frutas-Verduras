@extends('layouts.tienda')
@section('title', 'Pedido recibido')

@section('content')
<div class="card mb-3"><div class="card-body p-4 text-center">
    <i class="bi bi-check-circle-fill text-success" style="font-size:3rem"></i>
    <h1 class="h4 mt-2">Pedido recibido</h1>
    <p class="mb-1">Número <strong>{{ $pedido->numero }}</strong></p>
    <p class="text-muted small">Lo revisamos y te confirmamos. Entrega: {{ $pedido->fecha_programada->format('d/m/Y') }} · {{ $pedido->franja }}</p>
    @if($pedido->fuera_de_plazo)
    <div class="alert alert-warning small">Te confirmamos por WhatsApp si podemos entregarlo o te proponemos otra fecha. Respondes en "Ver mi pedido".</div>
    @endif
</div></div>

<div class="card mb-3">
    <div class="card-header bg-white fw-semibold">Comprobante de pedido</div>
    <ul class="list-group list-group-flush">
        @foreach($pedido->items as $i)
        <li class="list-group-item d-flex justify-content-between">
            <span>{{ $i->nombre_producto }}<br><small class="text-muted">{{ $i->cantidad_texto }} × @cop($i->precio_unitario){{ $i->sufijo_precio }}</small></span>
            <span>@cop($i->subtotal)</span>
        </li>
        @endforeach
        <li class="list-group-item d-flex justify-content-between"><span>Domicilio</span><span>@cop($pedido->costo_delivery)</span></li>
        <li class="list-group-item d-flex justify-content-between fs-5"><strong>Total estimado</strong><strong>@cop($pedido->total)</strong></li>
    </ul>
</div>

{{-- Spec 005 · RF-3 --}}
<a href="{{ route('mipedido.ver', $pedido->codigo_cliente) }}" class="btn btn-primary btn-lg w-100 mb-2"><i class="bi bi-receipt me-1"></i>Ver mi pedido</a>

@if($whatsapp)
<a href="{{ $whatsapp }}" target="_blank" rel="noopener" class="btn btn-success btn-lg w-100"><i class="bi bi-whatsapp me-1"></i>Escríbenos por WhatsApp</a>
@endif
<a href="{{ route('tienda.cancelar') }}" class="d-block text-center mt-3 text-muted small">Cancelar este pedido (hasta el día anterior)</a>
<a href="{{ route('tienda.inicio') }}" class="d-block text-center mt-2">Volver al inicio</a>
@endsection
