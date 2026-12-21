@extends('layouts.tienda')
@section('title', 'Mis pedidos')

@section('content')
{{-- Spec 005 · RF-6: primero los activos, luego los últimos 10 terminados. --}}
<h1 class="h5 mb-3">Hola {{ \App\Support\Mascara::primerNombre($cliente->nombre) }}, estos son tus pedidos</h1>

<div class="small fw-semibold text-muted mb-2">En curso</div>
@forelse($activos as $p)
    @include('mi_pedido._fila', ['p' => $p])
@empty
    <div class="card mb-3"><div class="card-body text-muted small">No tienes pedidos en curso.</div></div>
@endforelse

@if($terminados->isNotEmpty())
<div class="small fw-semibold text-muted mt-3 mb-2">Anteriores</div>
@foreach($terminados as $p)
    @include('mi_pedido._fila', ['p' => $p])
@endforeach
@endif

<a href="{{ route('tienda.inicio') }}" class="btn btn-success btn-lg w-100 mt-3"><i class="bi bi-basket2 me-1"></i>Hacer un pedido nuevo</a>
@endsection
