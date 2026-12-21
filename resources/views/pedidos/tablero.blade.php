@extends('layouts.app')
@section('title', 'Tablero')

@section('breadcrumb')
    <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Inicio</a></li>
        <li class="breadcrumb-item active">Tablero</li>
    </ol></nav>
@endsection

@section('content')
{{-- Spec 004 · RF-16: qué hay para cada día y en qué paso va. --}}
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h4 class="page-title mb-0"><i class="bi bi-kanban me-2 text-primary"></i>Tablero por días</h4>
    <div class="d-flex gap-2">
        <a href="{{ route('tablero', ['desde' => $desde->subDays(7)->toDateString()]) }}" class="btn btn-sm btn-outline-secondary">‹ Semana anterior</a>
        <a href="{{ route('tablero') }}" class="btn btn-sm btn-outline-primary">Hoy</a>
        <a href="{{ route('tablero', ['desde' => $desde->addDays(7)->toDateString()]) }}" class="btn btn-sm btn-outline-secondary">Siguiente ›</a>
        <a href="{{ route('pedidos.index') }}" class="btn btn-sm btn-outline-dark">Lista</a>
    </div>
</div>

@if($sinFecha->isNotEmpty())
<div class="alert alert-warning py-2 small">
    Pedidos abiertos sin fecha de entrega:
    @foreach($sinFecha as $p)
        <a href="{{ route('pedidos.show', $p) }}" class="ms-1">{{ $p->numero }}</a>@if(! $loop->last),@endif
    @endforeach
</div>
@endif

@foreach($dias as $fecha => $columnas)
    @php $total = collect($columnas)->sum(fn ($c) => $c->count()); @endphp
    <div class="card mb-3 dia-tablero">
        <div class="card-header d-flex justify-content-between">
            <strong class="text-capitalize">{{ \App\Services\MensajesPedido::fechaLarga($fecha) }}</strong>
            <span class="text-muted small">{{ $total }} {{ $total === 1 ? 'pedido' : 'pedidos' }}</span>
        </div>
        @if($total > 0)
        <div class="card-body p-2">
            <div class="row row-cols-1 row-cols-md-4 g-2">
                @foreach($columnas as $paso => $lista)
                <div class="col">
                    <div class="small fw-semibold mb-1">
                        {{ \App\Services\PasosPedidoService::NOMBRES[$paso] }}
                        <span class="badge bg-secondary">{{ $lista->count() }}</span>
                    </div>
                    @foreach($lista as $p)
                        <a href="{{ route('pedidos.show', $p) }}"
                           class="d-block border rounded p-2 mb-1 text-decoration-none text-dark small {{ $p->aviso_cliente ? 'border-info bg-info-subtle' : ($p->fuera_de_plazo && $p->estado === 'pendiente' ? 'border-danger bg-danger-subtle' : '') }}">
                            <div class="d-flex justify-content-between">
                                <strong>{{ $p->numero }}</strong>
                                <span>@cop($p->total_a_cobrar)</span>
                            </div>
                            <div>{{ \App\Support\Mascara::primerNombre($p->cliente?->nombre) }} · {{ $p->franja ?: 'sin franja' }}</div>
                            @if($p->fuera_de_plazo && $p->estado === 'pendiente')<span class="badge bg-danger">Fuera de plazo</span>@endif
                            @if($p->fecha_propuesta)<span class="badge bg-warning text-dark">Fecha propuesta</span>@endif
                            @if($p->aviso_cliente)<span class="badge bg-info text-dark">{{ $p->aviso_cliente }}</span>@endif
                            @if($pasos->volvioSinEntregar($p))<span class="badge bg-danger">No se pudo entregar</span>@endif
                        </a>
                    @endforeach
                </div>
                @endforeach
            </div>
        </div>
        @endif
    </div>
@endforeach
@endsection
