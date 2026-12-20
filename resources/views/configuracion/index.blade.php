@extends('layouts.app')
@section('title', 'Configuración')

@section('breadcrumb')
    <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Inicio</a></li>
        <li class="breadcrumb-item active">Configuración</li>
    </ol></nav>
@endsection

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="page-title"><i class="bi bi-gear me-2 text-primary"></i>Configuración del Sistema</h4>
</div>

<form method="POST" action="{{ route('configuracion.update') }}">
    @csrf @method('PUT')
    <div class="row g-3">
        <!-- Empresa -->
        <div class="col-lg-6">
            <div class="card">
                <div class="card-header"><i class="bi bi-building me-2 text-primary"></i>Datos de la Empresa</div>
                <div class="card-body">
                    @foreach($configs->get('empresa', collect()) as $config)
                    <div class="mb-3">
                        <label class="form-label fw-semibold">{{ ucfirst(str_replace(['empresa_','_'], ['','  '], $config->clave)) }}</label>
                        <input type="text" name="{{ $config->clave }}" value="{{ old($config->clave, $config->valor) }}" class="form-control">
                        @if($config->descripcion)<div class="form-text">{{ $config->descripcion }}</div>@endif
                    </div>
                    @endforeach
                </div>
            </div>
        </div>

        <!-- Delivery -->
        <div class="col-lg-6">
            <div class="card">
                <div class="card-header"><i class="bi bi-truck me-2 text-success"></i>Configuración de Delivery</div>
                <div class="card-body">
                    @foreach($configs->get('delivery', collect()) as $config)
                    <div class="mb-3">
                        <label class="form-label fw-semibold">{{ ucfirst(str_replace(['delivery_','_'], ['','  '], $config->clave)) }}</label>
                        <input type="{{ $config->tipo === 'number' ? 'number' : 'text' }}"
                               step="{{ $config->tipo === 'number' ? '0.50' : null }}"
                               name="{{ $config->clave }}" value="{{ old($config->clave, $config->valor) }}" class="form-control">
                    </div>
                    @endforeach
                </div>
            </div>

            {{-- Spec 002 · RF-11: ciclo semanal de la mayorista --}}
            @php
                $dias = [1 => 'Lun', 2 => 'Mar', 3 => 'Mié', 4 => 'Jue', 5 => 'Vie', 6 => 'Sáb', 7 => 'Dom'];
                $valor = fn ($clave, $porDefecto) => (string) optional($configs->get('ciclo', collect())->firstWhere('clave', $clave))->valor ?: $porDefecto;
                $marcados = fn ($clave, $porDefecto) => array_map('intval', explode(',', $valor($clave, $porDefecto)));
            @endphp
            <div class="card mt-3">
                <div class="card-header"><i class="bi bi-calendar-week me-2 text-warning"></i>Ciclo de pedidos</div>
                <div class="card-body">
                    @foreach(['ciclo_dias_pedido' => ['Días en que el cliente puede pedir', '1,2,3,4,5,6'], 'ciclo_dias_entrega' => ['Días en que se entrega', '1,3,4,5,6,7']] as $clave => [$titulo, $porDefecto])
                    <div class="mb-3">
                        <label class="form-label fw-semibold d-block">{{ $titulo }}</label>
                        @foreach($dias as $n => $nombre)
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="checkbox" name="{{ $clave }}[]" value="{{ $n }}" id="{{ $clave }}_{{ $n }}" {{ in_array($n, $marcados($clave, $porDefecto)) ? 'checked' : '' }}>
                            <label class="form-check-label" for="{{ $clave }}_{{ $n }}">{{ $nombre }}</label>
                        </div>
                        @endforeach
                        @error($clave)<div class="text-danger small">{{ $message }}</div>@enderror
                    </div>
                    @endforeach
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label fw-semibold">Días mínimos de anticipación</label>
                            <input type="number" min="0" max="7" name="ciclo_anticipacion_dias" value="{{ $valor('ciclo_anticipacion_dias', '2') }}" class="form-control">
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-semibold">Entregar como máximo hasta el</label>
                            <select name="ciclo_dia_cierre" class="form-select">
                                @foreach($dias as $n => $nombre)
                                <option value="{{ $n }}" {{ (int) $valor('ciclo_dia_cierre', '1') === $n ? 'selected' : '' }}>{{ $nombre }} siguiente</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="mb-0">
                        <label class="form-label fw-semibold">Franjas de entrega</label>
                        <input type="text" name="ciclo_franjas" value="{{ $valor('ciclo_franjas', '08:00-12:00,14:00-18:00') }}" class="form-control @error('ciclo_franjas') is-invalid @enderror">
                        @error('ciclo_franjas')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <div class="form-text">Separadas por coma, p. ej. 08:00-12:00, 14:00-18:00</div>
                    </div>
                </div>
            </div>

            <div class="card mt-3">
                <div class="card-header"><i class="bi bi-sliders me-2 text-info"></i>Sistema</div>
                <div class="card-body">
                    @foreach($configs->get('sistema', collect()) as $config)
                    <div class="mb-3">
                        <label class="form-label fw-semibold">{{ ucfirst(str_replace('_', ' ', $config->clave)) }}</label>
                        <input type="{{ $config->tipo === 'number' ? 'number' : 'text' }}"
                               name="{{ $config->clave }}" value="{{ old($config->clave, $config->valor) }}" class="form-control">
                    </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    <div class="row mt-3">
        <div class="col-12">
            <div class="card">
                <div class="card-body d-flex justify-content-end gap-2">
                    <button type="submit" class="btn btn-primary px-4">
                        <i class="bi bi-check-lg me-1"></i>Guardar Configuración
                    </button>
                </div>
            </div>
        </div>
    </div>
</form>
@endsection
