---
tipo: plan
spec: "004"
estado: en_uso
actualizado: 2026-12-21
---
# Plan técnico — Spec 004 · Pasos del pedido
Fuente: código real leído el 2026-12-21. `pedidos.estado` ya es un enum con pendiente, confirmado, preparando, listo, en_camino, entregado, cancelado y devuelto (no se cambia: solo se usan 5 en pantalla). `PedidoController@cambiarEstado` hoy acepta **cualquier** salto de estado. `EntregaController@asignar` crea la entrega y pasa el pedido directo a En camino. `RepartidorPanelController@actualizarEstado` marca entregado sin registrar pago. `Pago` ya existe (metodo, monto, estado, registrado_por, fecha_pago).

## Estructura (archivos a crear o tocar)
| Pieza | Responsabilidad | RF |
|---|---|---|
| Migración `2026_12_21_000001_pasos_del_pedido` (nueva) | Tabla `pedido_pasos`; columnas de peso real y total final (ver Modelo de datos) | 2, 6, 8–10 |
| `app/Models/PedidoPaso.php` (nuevo) | Una fila por cambio de paso | 2 |
| `app/Services/PasosPedidoService.php` (nuevo) | **Única puerta** para cambiar de paso: `confirmar`, `aceptarOlvide`, `proponerFecha`, `rechazar`, `cancelar`, `despachar`, `entregarYCobrar`, `noEntregado`. Valida que el salto esté permitido y escribe `pedido_pasos` en una transacción | 1–3, 5–11, 13, 14 |
| `app/Services/PesoRealService.php` (nuevo) | Subtotal real por ítem (cero tolerancia, techo a la centena, tope = subtotal pedido) y total final | 9, 10 |
| `app/Services/MensajesPedido.php` (nuevo) | Textos de WhatsApp de cada paso (+57, pesos sin decimales) usando `NotificacionService::linkWhatsapp` | 4, 6, 7, 12, RNF-3 |
| `app/Http/Controllers/PasosPedidoController.php` (nuevo) | Rutas POST de cada paso para admin y operador | 3–12, 18 |
| `PedidoController@cambiarEstado` | Queda solo para **Cancelar** (desde Pendiente o Confirmado); cualquier otro salto → 422 | 1, 18 |
| `EntregaController@asignar` | Ya no pasa a En camino: asignar repartidor se hace dentro de "Despachar" | 11 |
| `RepartidorPanelController` | `entregarYCobrar` y `noEntregado` (solo sus entregas) | 13–15, 18 |
| `app/Http/Controllers/TableroController.php` (nuevo) + vista | Tablero por días con columnas por paso | 16 |
| `PedidoController@index` + vista | Filtros: paso, fecha de entrega, franja, "Fuera de plazo" | 17 |
| Vistas `pedidos/show` (+ parciales `_pasos`, `_linea_tiempo`, `_despachar`) y `repartidor_panel/detalle` | Botones del paso que toca, formulario de peso real, línea de tiempo, total final | 1–15 |
| Tests `tests/Feature/Pasos/*Test.php` + `tests/Unit/PesoRealServiceTest.php` | Un test por RF, permisos y cero tolerancia | RNF-1 |

## Modelo de datos (con ejemplo)
- `pedido_pasos`: id, pedido_id, `de` (estado anterior, nullable), `a` (estado nuevo), user_id nullable, motivo varchar(255) nullable, created_at (hora Colombia).
- `pedido_items.gramos_real` unsignedInteger nullable (por libra) · `pedido_items.cantidad_real` unsignedInteger nullable (por unidad) · `pedido_items.subtotal_real` unsignedInteger nullable.
- `pedidos.total_final` unsignedInteger nullable (null hasta despachar) · `pedidos.fecha_propuesta` boolean default false.
- Ejemplo: tomate $2.900/lb, pedido 2 lb (1.000 g, $5.800). Real 900 g → 5.800 × 900 / 1.000 = $5.220 → **$5.300**. Piña $2.500/und, pedido 3, real 2 → $5.000. Domicilio $5.000 → total final $15.300 (estimado $18.300; diferencia −$3.000).

## Flujo / algoritmos clave
```
PASOS = pendiente → confirmado → en_camino → entregado ; pendiente|confirmado → cancelado
        en_camino → confirmado (solo "No se pudo entregar")
cambiar(pedido, a, user, motivo):            // toda transición pasa por aquí
  si (pedido.estado → a) ∉ PASOS → error "Paso no permitido"
  transacción: pedido.estado = a ; PedidoPaso::create(de, a, user, motivo)

subtotalReal(item):
  libra:  real = gramos_real ; si real > gramos → error "Nunca se entrega más de lo pedido"
          techo100(subtotal × real / gramos)        // proporcional al peso pedido; sirve para cualquier paso de peso
  unidad: si cantidad_real > cantidad → error ; precio_unitario × cantidad_real
  min(resultado, subtotal)                          // nunca más de lo pedido

despachar(pedido, reales[], repartidor_id):
  exige estado confirmado, repartidor activo, un real por ítem
  guarda reales y subtotales ; total_final = Σ subtotal_real + domicilio − descuento
  si total_final == domicilio − descuento (todo en 0) → error "No hay nada que despachar"
  crea Entrega(asignado) ; cambiar(pedido, en_camino)

entregarYCobrar(entrega, metodo):  Pago(monto = total_final, metodo, completado) ; estado_pago = pagado ; cambiar(entregado)
```

## Contratos (rutas del admin, `auth` + `can:editar pedidos`)
- `POST /pedidos/{pedido}/confirmar` {fecha?, franja?} → 302 con el enlace de WhatsApp en la sesión; 422 si la fecha o franja no son válidas o el cliente ya tiene pedido ese día.
- `POST /pedidos/{pedido}/aceptar-olvide` · `POST /pedidos/{pedido}/proponer-fecha` {fecha, franja} · `POST /pedidos/{pedido}/rechazar` {motivo}.
- `POST /pedidos/{pedido}/despachar` {reales[item_id], repartidor_id} → 422 si un real supera lo pedido.
- `GET /tablero?desde=` · `GET /pedidos?paso=&fecha=&franja=&fuera_de_plazo=`.
- Repartidor (`can:actualizar entregas`, solo su entrega): `POST /mis-entregas/{entrega}/entregado` {metodo} · `POST /mis-entregas/{entrega}/no-entregado` {motivo}.

## Decisiones técnicas
| Decisión | Alternativa descartada | Por qué | Impacto | Cómo medirlo | Si falla |
|---|---|---|---|---|---|
| Un servicio único de pasos | Lógica en cada controlador | Hoy hay 3 lugares que cambian el estado sin reglas; uno solo evita saltos | Ninguno | Test "no se puede saltar de Pendiente a Entregado" | — |
| No tocar el enum de `estado` | Migrar el enum a 5 valores | Cambiar enums en MySQL es delicado y no aporta | Ninguno | — | — |
| Tabla `pedido_pasos` | Columnas `confirmado_at`, `en_camino_at`… | Guarda también quién y por qué, y sirve para la auditoría de tiempos del brief | Una fila por paso | Test RF-2 | — |
| `total` queda como estimado y `total_final` aparte | Sobrescribir `total` | Se puede mostrar la diferencia (RF-10) y auditar | Ninguno | Test RF-10 | — |
| Peso real en gramos enteros | Decimales de libra | Igual que la spec 001 (gramos), sin errores de redondeo | Ninguno | Test del ejemplo de 900 g | — |
| WhatsApp como enlace con mensaje listo | API de WhatsApp Business | Fuera de alcance; sin costo ni aprobación de Meta | Ninguno | Test del texto | API en v2 |

## Riesgos
- Pedidos viejos que ya están en "preparando" o "listo": se muestran como Confirmado en el tablero y pueden despacharse.
- El flujo anterior de "Entregas → Asignar" desaparece: el repartidor se asigna al despachar. Se documenta en `07_Recursos/Departamentos`.
