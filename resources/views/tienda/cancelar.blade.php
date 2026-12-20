@extends('layouts.tienda')
@section('title', 'Cancelar pedido')

@section('content')
<div class="card"><div class="card-body p-4">
    <h1 class="h5">Cancelar un pedido</h1>
    <p class="text-muted small">Puedes cancelarlo hasta las 11:59 p. m. del día anterior a la entrega.</p>
    <form method="POST" action="{{ route('tienda.cancelar.guardar') }}">
        @csrf
        <div class="mb-3">
            <label class="form-label fw-semibold" for="celular">Tu celular</label>
            <input type="tel" inputmode="numeric" id="celular" name="celular" value="{{ old('celular') }}" class="form-control form-control-lg @error('celular') is-invalid @enderror" required>
            @error('celular')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="mb-3">
            <label class="form-label fw-semibold" for="numero">Número del pedido</label>
            <input type="text" id="numero" name="numero" value="{{ old('numero') }}" class="form-control form-control-lg @error('numero') is-invalid @enderror" placeholder="PED-20261221-0001" required>
            @error('numero')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <button type="submit" class="btn btn-outline-danger btn-lg w-100">Cancelar pedido</button>
    </form>
</div></div>
<a href="{{ route('tienda.inicio') }}" class="d-block text-center mt-3">Volver al inicio</a>
@endsection
