@extends('layouts.tienda')
@section('title', 'Hola')

@section('content')
<div class="card">
    <div class="card-body p-4">
        <h1 class="h4">Hola, {{ $nombre }} 👋</h1>
        <p class="mb-1">¿Te lo llevamos a esta dirección?</p>
        <p class="fs-5 fw-semibold"><i class="bi bi-geo-alt text-success me-1"></i>{{ $direccion }}</p>
        <form method="POST" action="{{ route('tienda.direccion') }}" class="mb-3">
            @csrf
            <input type="hidden" name="confirmar" value="1">
            <button type="submit" class="btn btn-success btn-lg w-100">Sí, es mi dirección</button>
        </form>
        <details @error('direccion') open @enderror>
            <summary class="text-primary">No, es otra dirección</summary>
            <form method="POST" action="{{ route('tienda.direccion') }}" class="mt-2">
                @csrf
                <input type="text" name="direccion" value="{{ old('direccion') }}" class="form-control @error('direccion') is-invalid @enderror" placeholder="Cra 43A # 36 Sur 10, Envigado">
                @error('direccion')<div class="invalid-feedback">{{ $message }}</div>@enderror
                <button type="submit" class="btn btn-outline-success w-100 mt-2">Usar esta dirección</button>
            </form>
        </details>
        <a href="{{ route('tienda.inicio') }}" class="d-block text-center text-muted small mt-3">No soy yo</a>
    </div>
</div>
@endsection
