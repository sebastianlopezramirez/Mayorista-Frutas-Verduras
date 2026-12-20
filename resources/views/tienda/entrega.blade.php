@extends('layouts.tienda')
@section('title', 'Entrega')

@section('content')
<h1 class="h5">¿Cuándo te lo llevamos?</h1>

@if($olvide)
<div class="alert alert-warning small">Pedido fuera de plazo: elige el día que quieras. Te confirmamos por WhatsApp si podemos entregarlo o te proponemos otra fecha.</div>
@elseif(empty($fechas))
<div class="alert alert-warning">
    Recibimos pedidos de lunes a sábado. Hoy no hay días de entrega disponibles.
</div>
@endif
@if(empty($fechas) && ! $olvide)
<form method="POST" action="{{ route('tienda.olvide') }}">
    @csrf
    <button type="submit" class="btn btn-warning btn-lg w-100"><i class="bi bi-alarm me-1"></i>Olvidé hacer mi pedido</button>
</form>
@else
@php
    $dias = ['', 'lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado', 'domingo'];
    $meses = ['', 'ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];
    $frecuenciaActual = old('frecuencia', $previo['frecuencia'] ?? $cliente->frecuencia);
@endphp
<form method="POST" action="{{ route('tienda.entrega.guardar') }}">
    @csrf
    <div class="card mb-3"><div class="card-body">
        <label class="form-label fw-semibold">Día de entrega</label>
        @if($olvide)
        <input type="date" name="fecha" min="{{ $hoy }}" value="{{ old('fecha', $previo['fecha'] ?? $hoy) }}" class="form-control form-control-lg @error('fecha') is-invalid @enderror" required>
        @else
        <select name="fecha" class="form-select form-select-lg @error('fecha') is-invalid @enderror" required>
            @foreach($fechas as $f)
            @php $c = \Carbon\Carbon::parse($f); @endphp
            <option value="{{ $f }}" {{ old('fecha', $previo['fecha'] ?? '') === $f ? 'selected' : '' }}>{{ ucfirst($dias[$c->dayOfWeekIso]) }} {{ $c->day }} {{ $meses[$c->month] }}</option>
            @endforeach
        </select>
        @endif
        @error('fecha')<div class="invalid-feedback">{{ $message }}</div>@enderror

        <label class="form-label fw-semibold mt-3 d-block">Franja</label>
        @foreach($franjas as $i => $franja)
        <div class="form-check">
            <input class="form-check-input" type="radio" name="franja" id="franja{{ $i }}" value="{{ $franja }}" {{ old('franja', $previo['franja'] ?? $franjas[0]) === $franja ? 'checked' : '' }}>
            <label class="form-check-label" for="franja{{ $i }}">{{ $franja }}</label>
        </div>
        @endforeach
        @error('franja')<div class="text-danger small">{{ $message }}</div>@enderror
    </div></div>

    <div class="card mb-3"><div class="card-body">
        <div class="mb-3">
            <label class="form-label fw-semibold" for="quien_recibe">¿Quién recibe? <span class="text-muted fw-normal">(opcional)</span></label>
            <input type="text" id="quien_recibe" name="quien_recibe" value="{{ old('quien_recibe', $previo['quien_recibe'] ?? '') }}" class="form-control" placeholder="Yo, mi mamá, el portero…">
        </div>
        <div class="mb-3">
            <label class="form-label fw-semibold" for="donde_dejar">¿Dónde lo dejamos? <span class="text-muted fw-normal">(opcional)</span></label>
            <input type="text" id="donde_dejar" name="donde_dejar" value="{{ old('donde_dejar', $previo['donde_dejar'] ?? '') }}" class="form-control" placeholder="Portería, apto 301…">
        </div>
        <div>
            <label class="form-label fw-semibold" for="notas">Comentarios <span class="text-muted fw-normal">(opcional)</span></label>
            <textarea id="notas" name="notas" rows="2" class="form-control" placeholder="Aguacates para el domingo, tomates no muy maduros…">{{ old('notas', $previo['notas'] ?? '') }}</textarea>
        </div>
    </div></div>

    <div class="card mb-3"><div class="card-body">
        <label class="form-label fw-semibold d-block">¿Cómo pagas?</label>
        @foreach(['efectivo' => 'Efectivo al recibir', 'transferencia' => 'Transferencia al recibir (Nequi, Bancolombia…)'] as $valor => $texto)
        <div class="form-check">
            <input class="form-check-input" type="radio" name="tipo_pago" id="pago_{{ $valor }}" value="{{ $valor }}" {{ old('tipo_pago', $previo['tipo_pago'] ?? 'efectivo') === $valor ? 'checked' : '' }}>
            <label class="form-check-label" for="pago_{{ $valor }}">{{ $texto }}</label>
        </div>
        @endforeach
        @error('tipo_pago')<div class="text-danger small">{{ $message }}</div>@enderror

        <label class="form-label fw-semibold mt-3" for="frecuencia">¿Cada cuánto compras frutas y verduras?</label>
        <select id="frecuencia" name="frecuencia" class="form-select @error('frecuencia') is-invalid @enderror">
            <option value="">Prefiero no decir</option>
            @foreach(['semanal' => 'Cada semana', 'quincenal' => 'Cada 15 días', 'mensual' => 'Cada mes'] as $valor => $texto)
            <option value="{{ $valor }}" {{ $frecuenciaActual === $valor ? 'selected' : '' }}>{{ $texto }}</option>
            @endforeach
        </select>
    </div></div>

    <button type="submit" class="btn btn-success btn-lg w-100">Ver resumen <i class="bi bi-arrow-right"></i></button>
</form>
@if(! $olvide)
<form method="POST" action="{{ route('tienda.olvide') }}" class="text-center mt-2">
    @csrf
    <button type="submit" class="btn btn-link btn-sm text-muted">¿Lo necesitas antes? Olvidé hacer mi pedido</button>
</form>
@endif
@endif
<a href="{{ route('tienda.catalogo') }}" class="d-block text-center mt-3">← Cambiar productos</a>
@endsection
