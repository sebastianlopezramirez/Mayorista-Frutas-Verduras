@extends('layouts.tienda')
@section('title', 'Haz tu pedido')

@section('content')
<div class="card">
    <div class="card-body p-4">
        <h1 class="h4 mb-1">Haz tu pedido</h1>
        <p class="text-muted">Frutas, verduras y granos a tu casa, con el peso exacto.</p>
        <form method="POST" action="{{ route('tienda.celular') }}">
            @csrf
            <label for="celular" class="form-label fw-semibold">Tu celular</label>
            <input type="tel" inputmode="numeric" autocomplete="tel" id="celular" name="celular" value="{{ old('celular') }}"
                   class="form-control form-control-lg @error('celular') is-invalid @enderror" placeholder="300 123 4567" required>
            @error('celular')<div class="invalid-feedback">{{ $message }}</div>@enderror
            <div class="form-text mb-3">Con tu celular te reconocemos. No necesitas clave.</div>
            <button type="submit" class="btn btn-success btn-lg w-100">Continuar <i class="bi bi-arrow-right"></i></button>
        </form>
    </div>
</div>
@endsection
