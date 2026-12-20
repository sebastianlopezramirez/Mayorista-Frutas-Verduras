@extends('layouts.tienda')
@section('title', 'Tus datos')

@section('content')
<div class="card">
    <div class="card-body p-4">
        <h1 class="h4">¡Bienvenido!</h1>
        <p class="text-muted">Es tu primer pedido. Déjanos tus datos para la entrega.</p>
        <form method="POST" action="{{ route('tienda.datos.guardar') }}">
            @csrf
            <div class="mb-3">
                <label class="form-label fw-semibold" for="nombre">Nombre</label>
                <input type="text" id="nombre" name="nombre" value="{{ old('nombre') }}" class="form-control form-control-lg @error('nombre') is-invalid @enderror" autocomplete="given-name" required>
                @error('nombre')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="mb-3">
                <label class="form-label fw-semibold" for="direccion">Dirección de entrega</label>
                <input type="text" id="direccion" name="direccion" value="{{ old('direccion') }}" class="form-control form-control-lg @error('direccion') is-invalid @enderror" placeholder="Cra 43A # 36 Sur 10, Envigado" autocomplete="street-address" required>
                @error('direccion')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="mb-3">
                <label class="form-label fw-semibold" for="cedula">Cédula <span class="text-muted fw-normal">(opcional)</span></label>
                <input type="text" inputmode="numeric" id="cedula" name="cedula" value="{{ old('cedula') }}" class="form-control @error('cedula') is-invalid @enderror">
                @error('cedula')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <button type="submit" class="btn btn-success btn-lg w-100">Ver productos <i class="bi bi-arrow-right"></i></button>
        </form>
    </div>
</div>
@endsection
