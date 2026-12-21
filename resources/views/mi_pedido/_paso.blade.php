@php
    $colores = ['pendiente' => 'warning text-dark', 'confirmado' => 'primary', 'preparando' => 'primary', 'listo' => 'primary', 'en_camino' => 'info text-dark', 'entregado' => 'success', 'cancelado' => 'danger'];
    $nombre = \App\Services\PasosPedidoService::NOMBRES[in_array($p->estado, ['preparando', 'listo'], true) ? 'confirmado' : $p->estado] ?? $p->estado;
@endphp
<span class="badge bg-{{ $colores[$p->estado] ?? 'secondary' }}">{{ $nombre }}</span>
