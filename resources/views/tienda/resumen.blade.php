@extends('layouts.tienda')
@section('title', 'Resumen')

@section('content')
<h1 class="h5">Revisa tu pedido</h1>
@error('fecha')<div class="alert alert-danger">{{ $message }}</div>@enderror
@error('items')<div class="alert alert-danger">{{ $message }}</div>@enderror

<div class="card mb-3">
    <ul class="list-group list-group-flush">
        @foreach($lineas as $l)
        <li class="list-group-item d-flex justify-content-between">
            <span>{{ $l['producto']->nombre }}<br><small class="text-muted">{{ $l['cantidad'] }} {{ $l['forma'] === 'unidad' ? 'und' : 'lb' }} × @cop($l['precio_unitario']){{ $l['forma'] === 'unidad' ? '/und' : '/lb' }}</small></span>
            <span class="fw-semibold">@cop($l['subtotal'])</span>
        </li>
        @endforeach
        <li class="list-group-item d-flex justify-content-between"><span>Domicilio</span><span>@cop($domicilio)</span></li>
        <li class="list-group-item d-flex justify-content-between fs-5"><strong>Total estimado</strong><strong class="text-success">@cop($total)</strong></li>
    </ul>
</div>

<div class="alert alert-info small"><i class="bi bi-info-circle me-1"></i>Se cobra el peso real entregado, nunca más de lo que pediste.</div>

<div class="card mb-3"><div class="card-body small">
    <div><i class="bi bi-calendar-event me-1"></i>{{ \Carbon\Carbon::parse($entrega['fecha'])->format('d/m/Y') }} · {{ $entrega['franja'] }}</div>
    <div><i class="bi bi-geo-alt me-1"></i>{{ $direccion }}</div>
    @if(!empty($entrega['quien_recibe']))<div><i class="bi bi-person me-1"></i>Recibe: {{ $entrega['quien_recibe'] }}</div>@endif
    @if(!empty($entrega['donde_dejar']))<div><i class="bi bi-door-open me-1"></i>Dejar en: {{ $entrega['donde_dejar'] }}</div>@endif
    <div><i class="bi bi-cash me-1"></i>{{ $entrega['tipo_pago'] === 'efectivo' ? 'Efectivo al recibir' : 'Transferencia al recibir' }}</div>
</div></div>

<form method="POST" action="{{ route('tienda.confirmar') }}">
    @csrf
    <button type="submit" class="btn btn-success btn-lg w-100"><i class="bi bi-check2-circle me-1"></i>Confirmar pedido</button>
</form>
<a href="{{ route('tienda.entrega') }}" class="d-block text-center mt-3">← Cambiar entrega</a>
@endsection
