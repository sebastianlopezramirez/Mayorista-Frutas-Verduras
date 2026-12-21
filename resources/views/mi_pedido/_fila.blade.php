<a href="{{ route('mipedido.ver', $p->codigo_cliente) }}" class="card mb-2 text-decoration-none text-dark">
    <div class="card-body py-3">
        <div class="d-flex justify-content-between align-items-center">
            <strong>{{ $p->numero }}</strong>
            @include('mi_pedido._paso', ['p' => $p])
        </div>
        <div class="d-flex justify-content-between small text-muted mt-1">
            <span>{{ ucfirst(\App\Services\MensajesPedido::fechaLarga($p->fecha_programada)) }} · {{ $p->franja }}</span>
            <span class="text-dark fw-semibold">@cop($p->total_a_cobrar)</span>
        </div>
        @if($p->fecha_propuesta && $p->estado === 'pendiente')
            <div class="badge bg-warning text-dark mt-2">Te propusimos otra fecha: responde aquí</div>
        @endif
    </div>
</a>
