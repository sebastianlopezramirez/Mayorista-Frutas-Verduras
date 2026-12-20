{{-- Spec 002 · RF-13: datos de entrega que eligió el cliente (los ven el admin y el repartidor). --}}
@if($pedido->fecha_programada || $pedido->franja || $pedido->quien_recibe || $pedido->donde_dejar)
<div class="mt-2 p-2 bg-light rounded small">
    @if($pedido->fecha_programada)<div><i class="bi bi-calendar-event me-1"></i><strong>Entrega:</strong> {{ $pedido->fecha_programada->format('d/m/Y') }}@if($pedido->franja) · {{ $pedido->franja }}@endif</div>@endif
    @if($pedido->quien_recibe)<div><i class="bi bi-person-check me-1"></i><strong>Recibe:</strong> {{ $pedido->quien_recibe }}</div>@endif
    @if($pedido->donde_dejar)<div><i class="bi bi-door-open me-1"></i><strong>Dejar en:</strong> {{ $pedido->donde_dejar }}</div>@endif
    @if($pedido->notas)<div><i class="bi bi-chat-left-text me-1"></i><strong>Comentarios:</strong> {{ $pedido->notas }}</div>@endif
</div>
@endif
