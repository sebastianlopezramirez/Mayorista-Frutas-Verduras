---
tipo: validacion
spec: "002"
estado: cerrada
actualizado: 2026-12-20
---
# Validación — Spec 002 · El cliente pide desde el celular
> TL;DR: 21 de 21 RF (más RF-12b) con test automático en verde (128 tests, 504 aserciones en la suite completa, 2026-12-20). RNF-1 a RNF-4 cumplidos con tests. La prueba en el celular de sebastian se hará con la app desplegada en Railway: por decisión de sebastian (2026-12-20) pasa a ser el criterio de cierre de la spec 003 (despliegue). **Veredicto: SÍ · spec cerrada.**

| RF | Test / evidencia | Resultado |
|---|---|---|
| RF-1 página pública solo con celular | `PedirCelularTest` | ✅ |
| RF-2 celular de 10 dígitos que empieza por 3 | `PedirCelularTest` | ✅ |
| RF-3 saludo y dirección enmascarada | `PedirClienteTest` | ✅ |
| RF-4 cliente nuevo con reglas de la spec 001 | `PedirClienteTest` | ✅ |
| RF-5 no se ve dirección completa, cédula, apellido ni otros pedidos | `PedirClienteTest` (autorización) | ✅ |
| RF-6 catálogo por categoría con precio por libra y por unidad | `PedirCatalogoTest` | ✅ |
| RF-7 precio por unidad opcional, techo a la centena | `PrecioUnidadTest` | ✅ |
| RF-8 escoger libra o unidad | `PedirCatalogoTest` | ✅ |
| RF-9 rechaza 0, no múltiplos y no enteros | `PedirCatalogoTest` | ✅ |
| RF-10 cobra unidades o peso exacto | `PedirConfirmarTest`, `ModeloPedidoClienteTest` | ✅ |
| RF-11 ciclo configurable | `ConfiguracionCicloTest`, `CalendarioServiceTest` | ✅ |
| RF-12 fechas y franjas válidas, rechazo en el servidor | `CalendarioServiceTest` (7 días), `PedirEntregaTest` | ✅ |
| RF-12b domingo o sin fechas | `CalendarioServiceTest`, `PedirOlvideTest` | ✅ |
| RF-13 quién recibe, dónde dejarlo, comentarios | `PedirEntregaTest`, `PedidoDatosEntregaTest` | ✅ |
| RF-14 efectivo o transferencia al recibir | `PedirEntregaTest` | ✅ |
| RF-15 resumen con total estimado y aviso de peso real | `PedirConfirmarTest` | ✅ |
| RF-16 Pendiente, origen cliente, comprobante y WhatsApp | `PedirConfirmarTest`, `PedidoDatosEntregaTest` | ✅ |
| RF-17 repetir mi último pedido con precios de hoy | `PedirRepetirTest` | ✅ |
| RF-18 cancelar hasta el día anterior | `PedirCancelarTest`, `CalendarioServiceTest` | ✅ |
| RF-19 frecuencia | `PedirEntregaTest`, `PedirConfirmarTest` | ✅ |
| RF-20 un pedido por fecha | `PedirConfirmarTest` | ✅ |
| RF-21 "Olvidé hacer mi pedido" → Fuera de plazo | `PedirOlvideTest`, `PedidoDatosEntregaTest` | ✅ |

## Requisitos no funcionales
- **RNF-1** · 22 de 22 requisitos (100 %) con test en verde. `php artisan test` (Windows, 2026-12-20): **128 passed, 504 assertions**. ✅
- **RNF-2** · `TiendaMovilTest`: viewport móvil, `overflow-x: hidden` y ningún ancho fijo mayor de 360 px en las pantallas del cliente. ✅
- **RNF-3** · `PedirCelularTest`: el intento 11 en un minuto recibe 429. ✅
- **RNF-4** · `TiendaMovilTest`: ninguna pantalla del cliente nombra proveedores. ✅

## Pendiente que pasa a otra spec
- Prueba en el celular de sebastian con la app en Railway → criterio de cierre de la spec 003.
- Respuesta del coordinador a "Olvidé hacer mi pedido" y confirmar el pago en efectivo al entregar → spec de pasos del pedido.

## Commits
`8687d72` · `4bfaff2` · `68c9cad` · `22dc6ea` · `61ceeeb` · `7a58f82`
