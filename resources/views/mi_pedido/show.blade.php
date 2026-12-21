@extends('layouts.tienda')
@section('title', 'Pedido '.$pedido->numero)

@section('content')
@php
    $orden = ['pendiente', 'confirmado', 'en_camino', 'entregado'];
    $posicion = array_search($paso, $orden, true);
    $empresa = \App\Models\Configuracion::obtener('empresa_nombre', 'Mayorista');
    $yaDespachado = $pedido->total_final !== null;
@endphp

@if($errors->any())
<div class="alert alert-danger">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>
@endif

{{-- RF-7: pasos --}}
<div class="card mb-3"><div class="card-body">
    <div class="d-flex justify-content-between align-items-center mb-2">
        <h1 class="h5 mb-0">{{ $pedido->numero }}</h1>
        @include('mi_pedido._paso', ['p' => $pedido])
    </div>
    <div class="small text-muted mb-3">
        Entrega: {{ ucfirst(\App\Services\MensajesPedido::fechaLarga($pedido->fecha_programada)) }} · {{ $pedido->franja }}
    </div>
    @if($paso === 'cancelado')
        <div class="alert alert-danger small mb-0">Pedido cancelado.@if($pedido->motivo_cancelacion) Motivo: {{ $pedido->motivo_cancelacion }}@endif</div>
    @else
        <div class="d-flex gap-1" id="pasos-cliente">
            @foreach($orden as $i => $p)
                <div class="flex-fill text-center small rounded py-1 {{ $posicion !== false && $i <= $posicion ? 'bg-success text-white' : 'bg-light text-muted' }}">
                    {{ \App\Services\PasosPedidoService::NOMBRES[$p] }}
                </div>
            @endforeach
        </div>
    @endif
</div></div>

{{-- RF-9 a RF-11: respuesta a la fecha propuesta --}}
@if($pedido->fecha_propuesta && $paso === 'pendiente')
@php $pidio = $pedido->pasos->filter(fn ($s) => str_starts_with((string) $s->motivo, 'Fecha propuesta'))->last(); @endphp
<div class="card mb-3 border border-warning" id="fecha-propuesta"><div class="card-body">
    <div class="fw-semibold mb-1">Te proponemos otra fecha</div>
    <p class="small mb-3">Para la fecha que pediste no alcanzamos. Te lo podemos llevar el
        <strong>{{ \App\Services\MensajesPedido::fechaLarga($pedido->fecha_programada) }}</strong> entre <strong>{{ $pedido->franja }}</strong>.</p>
    <form method="POST" action="{{ route('mipedido.me-sirve', $pedido->codigo_cliente) }}" class="mb-2">
        @csrf
        <button class="btn btn-success btn-lg w-100"><i class="bi bi-check2-circle me-1"></i>Me sirve</button>
    </form>
    @if($fechas)
    <details>
        <summary class="btn btn-outline-secondary w-100">Prefiero otra fecha</summary>
        <form method="POST" action="{{ route('mipedido.otra-fecha', $pedido->codigo_cliente) }}" class="mt-2">
            @csrf
            <select name="fecha" class="form-select mb-2" required>
                @foreach($fechas as $f)
                    <option value="{{ $f }}">{{ ucfirst(\App\Services\MensajesPedido::fechaLarga($f)) }}</option>
                @endforeach
            </select>
            <select name="franja" class="form-select mb-2" required>
                @foreach($franjas as $fr)
                    <option value="{{ $fr }}" {{ $fr === $pedido->franja ? 'selected' : '' }}>{{ $fr }}</option>
                @endforeach
            </select>
            <button class="btn btn-primary w-100">Enviar la fecha que prefiero</button>
        </form>
    </details>
    @else
        <div class="small text-muted">Si prefieres otra fecha, escríbenos por WhatsApp.</div>
    @endif
</div></div>
@endif

{{-- RF-7: productos, peso real y total --}}
<div class="card mb-3">
    <div class="card-header bg-white fw-semibold">Tu pedido</div>
    <ul class="list-group list-group-flush">
        @foreach($pedido->items as $i)
        <li class="list-group-item">
            <div class="d-flex justify-content-between">
                <span>{{ $i->nombre_producto }}<br><small class="text-muted">Pediste {{ $i->cantidad_texto }}</small></span>
                <span>@cop($i->subtotal_real ?? $i->subtotal)</span>
            </div>
            @if($yaDespachado)
                @php
                    $real = $i->forma === 'unidad'
                        ? ($i->cantidad_real !== null ? $i->cantidad_real.' und' : null)
                        : ($i->gramos_real !== null ? \App\Services\MensajesPedido::libras($i->gramos_real) : null);
                    $menos = $i->subtotal_real !== null && $i->subtotal_real < $i->subtotal;
                @endphp
                @if($real)
                <small class="{{ $menos ? 'text-success' : 'text-muted' }}">Peso real: {{ $real }}@if($menos) · antes @cop($i->subtotal)@endif</small>
                @endif
            @endif
        </li>
        @endforeach
        <li class="list-group-item d-flex justify-content-between"><span>Domicilio</span><span>@cop($pedido->costo_delivery)</span></li>
        @if($pedido->descuento > 0)
        <li class="list-group-item d-flex justify-content-between"><span>Descuento</span><span>−@cop($pedido->descuento)</span></li>
        @endif
        <li class="list-group-item d-flex justify-content-between fs-5">
            <strong>{{ $yaDespachado ? 'Total final' : 'Total estimado' }}</strong>
            <strong>@cop($pedido->total_a_cobrar)</strong>
        </li>
        @if($yaDespachado && $pedido->total_final < $pedido->total)
        <li class="list-group-item small text-success">Pagas @cop($pedido->total - $pedido->total_final) menos que el estimado: solo cobramos el peso real.</li>
        @endif
        <li class="list-group-item d-flex justify-content-between small" id="estado-pago">
            <span>Pago ({{ \App\Models\Pago::METODOS[$pedido->tipo_pago] ?? $pedido->tipo_pago }})</span>
            @if($pedido->saldo <= 0 && $pedido->pagado > 0)
                <span class="badge bg-success">Pagado</span>
            @else
                <span>Falta @cop($pedido->saldo)</span>
            @endif
        </li>
    </ul>
</div>

{{-- RF-7 y RF-8: línea de tiempo sin nombres internos --}}
<div class="card mb-3">
    <div class="card-header bg-white fw-semibold">Línea de tiempo</div>
    <ul class="list-group list-group-flush small" id="linea-cliente">
        <li class="list-group-item"><span class="text-muted">{{ $pedido->created_at?->timezone('America/Bogota')->format('d/m h:i a') }}</span> · Hiciste el pedido</li>
        @foreach($pedido->pasos as $s)
        <li class="list-group-item">
            <span class="text-muted">{{ $s->created_at?->timezone('America/Bogota')->format('d/m h:i a') }}</span>
            · {{ $s->de === $s->a ? 'Nota' : (\App\Services\PasosPedidoService::NOMBRES[$s->a] ?? $s->a) }}
            <span class="text-muted">· {{ $s->esDelCliente() ? 'Tú' : $empresa }}</span>
            @if($s->motivo)<div class="text-muted">{{ $s->motivo }}</div>@endif
        </li>
        @endforeach
    </ul>
</div>

{{-- RF-12 y RF-13 --}}
<a href="{{ route('mipedido.repetir', $pedido->codigo_cliente) }}" class="btn btn-outline-success btn-lg w-100 mb-2"><i class="bi bi-arrow-repeat me-1"></i>Repetir este pedido</a>

@if($puedeCancelar)
<details class="mb-2">
    <summary class="btn btn-outline-danger w-100">Cancelar pedido</summary>
    <form method="POST" action="{{ route('mipedido.cancelar', $pedido->codigo_cliente) }}" class="mt-2" onsubmit="return confirm('¿Seguro que quieres cancelar el pedido {{ $pedido->numero }}?')">
        @csrf
        <input type="text" name="motivo" maxlength="120" class="form-control mb-2" placeholder="¿Por qué? (opcional)">
        <button class="btn btn-danger w-100">Sí, cancelar mi pedido</button>
    </form>
</details>
@elseif(in_array($paso, ['pendiente', 'confirmado'], true))
<div class="small text-muted text-center mb-2">Para cambios escríbenos por WhatsApp.</div>
@endif

<a href="{{ route('mipedido.index') }}" class="btn btn-link w-100">Ver todos mis pedidos</a>
@endsection
