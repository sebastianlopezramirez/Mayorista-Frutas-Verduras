@extends('layouts.tienda')
@section('title', 'Mi pedido')

@section('content')
{{-- Spec 005 · RF-4: sin enlace no se muestra ningún dato. --}}
<div class="card"><div class="card-body p-4 text-center">
    <i class="bi bi-link-45deg text-success" style="font-size:3rem"></i>
    <h1 class="h5 mt-2">Abre el enlace que te enviamos por WhatsApp</h1>
    <p class="text-muted small mb-3">Por tu seguridad, tus pedidos solo se ven con el enlace de tu pedido.</p>
    <a href="{{ route('tienda.inicio') }}" class="btn btn-success btn-lg w-100">Hacer un pedido</a>
</div></div>
@endsection
