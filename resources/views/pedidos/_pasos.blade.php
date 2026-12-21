{{-- Spec 004 · RF-1 y RF-2: en qué paso va el pedido, qué sigue y la línea de tiempo. --}}
@php
    $servicioPasos = app(\App\Services\PasosPedidoService::class);
    $pasoActual = $servicioPasos->pasoActual($pedido);
    $camino = ['pendiente', 'confirmado', 'en_camino', 'entregado'];
    $posicion = array_search($pasoActual, $camino, true);
    $calendario = \App\Services\CalendarioService::desdeConfiguracion();
    $fechasCiclo = $calendario->fechasDisponibles(now('America/Bogota'));
    $fechaPedido = $pedido->fecha_programada?->toDateString();
    $fechasConfirmar = $fechaPedido ? array_values(array_unique(array_merge([$fechaPedido], $fechasCiclo))) : $fechasCiclo;
@endphp
<div class="card mb-3" id="pasos-del-pedido">
    <div class="card-header"><i class="bi bi-signpost-split me-2 text-primary"></i>Pasos del pedido</div>
    <div class="card-body">
        @if($pasoActual === 'cancelado')
            <div class="alert alert-danger mb-3 py-2">
                Pedido cancelado @if($pedido->motivo_cancelacion)· {{ $pedido->motivo_cancelacion }}@endif
            </div>
        @else
            <div class="d-flex flex-wrap gap-1 mb-3">
                @foreach($camino as $i => $paso)
                    <span class="badge rounded-pill {{ $i < $posicion ? 'bg-success' : ($i === $posicion ? 'bg-primary' : 'bg-light text-muted border') }}">
                        {{ $i + 1 }}. {{ \App\Services\PasosPedidoService::NOMBRES[$paso] }}
                    </span>
                @endforeach
            </div>
        @endif

        @if(! empty($avisoCliente))
            <div class="alert alert-info py-2" id="aviso-cliente"><i class="bi bi-chat-dots me-1"></i>{{ $avisoCliente }}.</div>
        @endif

        @if(session('whatsapp'))
            <a href="{{ session('whatsapp') }}" target="_blank" rel="noopener" class="btn btn-success w-100 mb-3" id="avisar-whatsapp">
                <i class="bi bi-whatsapp me-1"></i>Avisar al cliente por WhatsApp
            </a>
        @endif

        @if($errors->hasAny(['fecha', 'franja', 'estado', 'motivo']))
            <div class="alert alert-danger py-2 small">
                {{ $errors->first('fecha') ?: $errors->first('franja') ?: $errors->first('estado') ?: $errors->first('motivo') }}
            </div>
        @endif

        @can('editar pedidos')
            @if($pedido->estado === 'pendiente' && $pedido->fuera_de_plazo && ! $pedido->fecha_propuesta)
                {{-- RF-5, 6 y 7: responder "Olvidé hacer mi pedido" --}}
                <div class="alert alert-danger py-2 small mb-2">
                    <strong>Fuera de plazo:</strong> el cliente pidió para el {{ \App\Services\MensajesPedido::fechaLarga($pedido->fecha_programada) }} · {{ $pedido->franja }}.
                </div>
                <form method="POST" action="{{ route('pedidos.aceptar-olvide', $pedido) }}" class="mb-2">
                    @csrf
                    <button class="btn btn-primary btn-sm"><i class="bi bi-check2-circle me-1"></i>Aceptar esa fecha</button>
                </form>
                <form method="POST" action="{{ route('pedidos.proponer-fecha', $pedido) }}" class="d-flex flex-wrap gap-2 mb-2">
                    @csrf
                    <select name="fecha" class="form-select form-select-sm w-auto" required>
                        @forelse($fechasCiclo as $f)
                            <option value="{{ $f }}">{{ \App\Services\MensajesPedido::fechaLarga($f) }}</option>
                        @empty
                            <option value="">Hoy no hay fechas del ciclo</option>
                        @endforelse
                    </select>
                    <select name="franja" class="form-select form-select-sm w-auto">
                        @foreach($calendario->franjas() as $fr)<option value="{{ $fr }}">{{ $fr }}</option>@endforeach
                    </select>
                    <button class="btn btn-outline-primary btn-sm" @disabled(empty($fechasCiclo))><i class="bi bi-calendar-event me-1"></i>Proponer otra fecha</button>
                </form>
                <form method="POST" action="{{ route('pedidos.rechazar', $pedido) }}" class="d-flex flex-wrap gap-2">
                    @csrf
                    <input type="text" name="motivo" class="form-control form-control-sm" style="max-width: 280px" placeholder="Motivo del rechazo" maxlength="200" required>
                    <button class="btn btn-outline-danger btn-sm"><i class="bi bi-x-octagon me-1"></i>Rechazar</button>
                </form>
            @elseif($pedido->estado === 'pendiente')
                {{-- RF-3: confirmar, con opción de cambiar fecha o franja --}}
                @if($pedido->fecha_propuesta)
                    <div class="alert alert-warning py-2 small mb-2">Fecha propuesta al cliente. Confirma cuando él acepte por WhatsApp.</div>
                @endif
                <form method="POST" action="{{ route('pedidos.confirmar', $pedido) }}" class="d-flex flex-wrap gap-2">
                    @csrf
                    <select name="fecha" class="form-select form-select-sm w-auto" aria-label="Fecha de entrega">
                        @foreach($fechasConfirmar as $f)
                            <option value="{{ $f }}" @selected($f === $fechaPedido)>{{ \App\Services\MensajesPedido::fechaLarga($f) }}</option>
                        @endforeach
                    </select>
                    <select name="franja" class="form-select form-select-sm w-auto" aria-label="Franja">
                        @foreach($calendario->franjas() as $fr)<option value="{{ $fr }}" @selected($fr === $pedido->franja)>{{ $fr }}</option>@endforeach
                    </select>
                    <button class="btn btn-primary btn-sm" id="boton-confirmar"><i class="bi bi-check2-circle me-1"></i>Confirmar pedido</button>
                </form>
            @elseif($pasoActual === 'confirmado')
                {{-- RF-8 a RF-11: peso real, repartidor y despacho --}}
                <form method="POST" action="{{ route('pedidos.despachar', $pedido) }}" id="form-despachar">
                    @csrf
                    @if($pedido->total_final === null)
                        <div class="small fw-semibold mb-1">Peso real (nunca más de lo pedido)</div>
                        <div class="table-responsive">
                        <table class="table table-sm align-middle mb-2">
                            <thead><tr><th>Producto</th><th>Pedido</th><th style="width: 9rem">Real</th></tr></thead>
                            <tbody>
                            @foreach($pedido->items as $item)
                                @php
                                    $esUnidad = $item->forma === 'unidad';
                                    $maximo = $esUnidad ? $item->cantidad : round($item->gramos / 500, 2);
                                @endphp
                                <tr>
                                    <td>{{ $item->nombre_producto }}</td>
                                    <td class="small">{{ $item->cantidad_texto }}</td>
                                    <td>
                                        <div class="input-group input-group-sm">
                                            <input type="text" inputmode="decimal" name="reales[{{ $item->id }}]"
                                                   value="{{ old('reales.'.$item->id, $esUnidad ? $item->cantidad : str_replace('.', ',', (string) $maximo)) }}"
                                                   class="form-control @error('reales.'.$item->id) is-invalid @enderror" required>
                                            <span class="input-group-text">{{ $esUnidad ? 'und' : 'lb' }}</span>
                                        </div>
                                        @error('reales.'.$item->id)<div class="text-danger small">{{ $message }}</div>@enderror
                                    </td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                        </div>
                        @error('reales')<div class="alert alert-danger py-2 small">{{ $message }}</div>@enderror
                    @else
                        <div class="small mb-2">Peso real ya anotado · total final @cop($pedido->total_final)</div>
                    @endif
                    <div class="d-flex flex-wrap gap-2">
                        <select name="repartidor_id" class="form-select form-select-sm w-auto @error('repartidor_id') is-invalid @enderror" required>
                            <option value="">Repartidor…</option>
                            @foreach(\App\Models\Repartidor::where('activo', true)->orderBy('nombre')->get() as $rep)
                                <option value="{{ $rep->id }}" @selected(old('repartidor_id') == $rep->id)>{{ $rep->nombre_completo }}</option>
                            @endforeach
                        </select>
                        <button class="btn btn-primary btn-sm" id="boton-despachar"><i class="bi bi-truck me-1"></i>Despachar</button>
                    </div>
                    @error('repartidor_id')<div class="text-danger small">{{ $message }}</div>@enderror
                </form>
            @endif

            @if($servicioPasos->puede($pedido, 'cancelado') && ! ($pedido->estado === 'pendiente' && $pedido->fuera_de_plazo && ! $pedido->fecha_propuesta))
                <form method="POST" action="{{ route('pedidos.cambiar-estado', $pedido) }}" class="d-flex flex-wrap gap-2 mt-2">
                    @csrf
                    <input type="hidden" name="estado" value="cancelado">
                    <input type="text" name="motivo" class="form-control form-control-sm" style="max-width: 280px" placeholder="Motivo (opcional)" maxlength="255">
                    <button type="submit" class="btn btn-sm btn-outline-danger"
                            onclick="return confirm('¿Cancelar el pedido {{ $pedido->numero }}?')">
                        <i class="bi bi-x-circle me-1"></i>Cancelar pedido
                    </button>
                </form>
            @endif
        @endcan

        @if($pedido->total_final !== null)
            <div class="mt-3 small" id="total-final">
                Total estimado @cop($pedido->total) · <strong>Total final @cop($pedido->total_final)</strong>
                @if($pedido->total_final < $pedido->total)
                    <span class="text-success">(−@cop($pedido->total - $pedido->total_final))</span>
                @endif
            </div>
        @endif

        @if($pedido->pagado > 0 && $pasoActual !== 'cancelado')
            <div class="mt-2 small">
                Pagado @cop($pedido->pagado)
                @if($pedido->saldo > 0) · falta @cop($pedido->saldo) @else · <span class="text-success">pago completo</span> @endif
            </div>
        @endif
        @if($pedido->pagado_de_mas > 0)
            <div class="alert alert-warning py-2 small mt-2 mb-0" id="pagado-de-mas">
                El cliente pagó @cop($pedido->pagado_de_mas) de más (el peso real bajó el total): devuélveselo.
            </div>
        @endif

        <hr>
        <div class="small mb-3" id="enlace-cliente">
            <span class="fw-semibold">Enlace del cliente:</span>
            <a href="{{ $pedido->link_cliente }}" target="_blank" rel="noopener" class="text-break">{{ $pedido->link_cliente }}</a>
        </div>

        <div class="small fw-semibold mb-2">Línea de tiempo</div>
        <ul class="list-unstyled small mb-0" id="linea-de-tiempo">
            <li class="mb-1">
                <span class="text-muted">{{ $pedido->created_at?->timezone('America/Bogota')->format('d/m/Y h:i a') }}</span>
                · Pedido creado ({{ $pedido->origen === 'cliente' ? 'desde el celular' : 'en el admin' }})
            </li>
            @foreach($pedido->pasos as $paso)
                <li class="mb-1">
                    <span class="text-muted">{{ $paso->created_at?->timezone('America/Bogota')->format('d/m/Y h:i a') }}</span>
                    · {{ $paso->de === $paso->a ? 'Nota' : (\App\Services\PasosPedidoService::NOMBRES[$paso->a] ?? $paso->a) }}
                    @if($paso->esDelCliente()) <span class="text-muted">por el cliente</span>
                    @elseif($paso->usuario) <span class="text-muted">por {{ $paso->usuario->name }}</span>@endif
                    @if($paso->motivo) <div class="text-muted ms-3">{{ $paso->motivo }}</div>@endif
                </li>
            @endforeach
        </ul>
    </div>
</div>
