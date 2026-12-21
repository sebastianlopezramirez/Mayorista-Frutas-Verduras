@extends('layouts.app')
@section('title', 'Entrega ' . $entrega->pedido->numero)

@section('breadcrumb')
    <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('repartidor.index') }}">Mis entregas</a></li>
        <li class="breadcrumb-item active">{{ $entrega->pedido->numero }}</li>
    </ol></nav>
@endsection

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="page-title d-inline">{{ $entrega->pedido->numero }}</h4>
        <span class="badge bg-info ms-2 fs-6">{{ ucfirst(str_replace('_',' ', $entrega->estado)) }}</span>
    </div>
    <a href="{{ route('repartidor.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Volver</a>
</div>

<div class="card mb-3">
    <div class="card-body">
        <h5>{{ $entrega->pedido->cliente->nombre }}</h5>
        @if($entrega->pedido->cliente->telefono)
        <a href="tel:{{ $entrega->pedido->cliente->telefono }}" class="btn btn-sm btn-success me-2">
            <i class="bi bi-telephone me-1"></i>Llamar
        </a>
        {{-- Colombia (+57): el CRM original usaba el código de Perú. --}}
        <a href="https://wa.me/57{{ substr(preg_replace('/\D/','',$entrega->pedido->cliente->telefono), -10) }}" target="_blank" class="btn btn-sm btn-success">
            <i class="bi bi-whatsapp me-1"></i>WhatsApp
        </a>
        @endif
        <hr>
        <div><i class="bi bi-geo-alt me-1"></i><strong>Dirección:</strong> {{ $entrega->pedido->direccion_entrega }}</div>
        @if($entrega->pedido->referencia_entrega)<div class="text-muted small">Ref: {{ $entrega->pedido->referencia_entrega }}</div>@endif
        @include('pedidos._datos_entrega', ['pedido' => $entrega->pedido])
        <a href="https://www.google.com/maps/search/?api=1&query={{ urlencode($entrega->pedido->direccion_entrega) }}" target="_blank" class="btn btn-sm btn-primary mt-2">
            <i class="bi bi-map me-1"></i>Abrir en Google Maps
        </a>
    </div>
</div>

<div class="card mb-3">
    <div class="card-header">Productos a entregar</div>
    <ul class="list-group list-group-flush">
        @foreach($entrega->pedido->items as $i)
        <li class="list-group-item d-flex justify-content-between">
            <div><strong>{{ $i->cantidad_texto }}</strong> {{ $i->nombre_producto }}
                @if($i->forma === 'unidad' && $i->cantidad_real !== null && $i->cantidad_real < $i->cantidad)
                    <br><small class="text-danger">Llevas {{ $i->cantidad_real }} und</small>
                @elseif($i->forma !== 'unidad' && $i->gramos_real !== null && $i->gramos_real < $i->gramos)
                    <br><small class="text-danger">Llevas {{ \App\Services\MensajesPedido::libras($i->gramos_real) }}</small>
                @endif
                @if($i->notas)<br><small class="text-muted">{{ $i->notas }}</small>@endif
            </div>
            <span>@cop($i->subtotal_real ?? $i->subtotal)</span>
        </li>
        @endforeach
        <li class="list-group-item d-flex justify-content-between fw-bold bg-light">
            <span>{{ $entrega->pedido->saldo > 0 ? 'TOTAL A COBRAR' : 'YA PAGADO' }}</span>
            <span class="text-success fs-5" id="total-a-cobrar">@cop($entrega->pedido->saldo > 0 ? $entrega->pedido->saldo : $entrega->pedido->total_a_cobrar)</span>
        </li>
    </ul>
    <div class="card-footer">
        <strong>El cliente eligió pagar:</strong> {{ \App\Models\Pago::METODOS[$entrega->pedido->tipo_pago] ?? ucfirst($entrega->pedido->tipo_pago) }} —
        Estado: <span class="badge bg-{{ $entrega->pedido->estado_pago === 'pagado' ? 'success' : 'warning' }}">{{ ucfirst($entrega->pedido->estado_pago) }}</span>
    </div>
</div>

<div class="card">
    <div class="card-header"><i class="bi bi-arrow-repeat me-2"></i>Entregar y cobrar</div>
    <div class="card-body">
        <form method="POST" action="{{ route('repartidor.actualizar', $entrega) }}" id="formEstado">
            @csrf
            <input type="hidden" name="lat" id="latInput">
            <input type="hidden" name="lng" id="lngInput">

            @if($errors->any())
                <div class="alert alert-danger py-2 small">{{ $errors->first() }}</div>
            @endif
            @if($entrega->estado === 'en_camino')
                {{-- Spec 004 · RF-13: cobrar solo lo que falta; si ya está pagado, no se cobra otra vez --}}
                @if($entrega->pedido->saldo === 0)
                <div class="alert alert-success py-2" id="pago-confirmado">
                    <i class="bi bi-check-circle me-1"></i>Pago ya confirmado por el coordinador. No cobres nada.
                </div>
                <div class="d-grid gap-2">
                    <button type="submit" name="estado" value="entregado" class="btn btn-success btn-lg" onclick="return capturarUbicacion()">
                        <i class="bi bi-check-circle me-1"></i>Entregado (ya pagado)
                    </button>
                </div>
                @else
                <div class="mb-2 small fw-semibold">¿Cómo te pagó?</div>
                <div class="d-flex gap-3 mb-3">
                    @foreach(['efectivo' => 'Efectivo', 'transferencia' => 'Transferencia'] as $valor => $texto)
                        <label class="form-check">
                            <input class="form-check-input" type="radio" name="metodo" value="{{ $valor }}" @checked(old('metodo', $entrega->pedido->tipo_pago) === $valor)>
                            <span class="form-check-label">{{ $texto }}</span>
                        </label>
                    @endforeach
                </div>
                <div class="d-grid gap-2">
                    <button type="submit" name="estado" value="entregado" class="btn btn-success btn-lg" onclick="return capturarUbicacion()">
                        <i class="bi bi-check-circle me-1"></i>Entregado y cobrado @cop($entrega->pedido->saldo)
                    </button>
                </div>
                @endif

                <div class="mt-3">
                    <label class="form-label small fw-semibold">Si no se pudo entregar, cuenta por qué</label>
                    <textarea name="observaciones" class="form-control" rows="2" placeholder="Ej.: nadie abrió, dirección equivocada"></textarea>
                    <button type="submit" name="estado" value="fallido" class="btn btn-outline-danger w-100 mt-2" onclick="return confirm('¿Reportar que no se pudo entregar?')">
                        <i class="bi bi-x-circle me-1"></i>No se pudo entregar
                    </button>
                </div>
            @else
                <div class="text-muted small">Esta entrega ya terminó.</div>
            @endif
        </form>
    </div>
</div>

@push('scripts')
<script>
function capturarUbicacion() {
    if (navigator.geolocation) {
        navigator.geolocation.getCurrentPosition(p => {
            document.getElementById('latInput').value = p.coords.latitude;
            document.getElementById('lngInput').value = p.coords.longitude;
        });
    }
    return true;
}
</script>
@endpush
@endsection
