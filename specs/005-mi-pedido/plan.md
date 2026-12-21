---
tipo: plan
spec: "005"
estado: en_uso
actualizado: 2026-12-21
---
# Plan spec 005 — Mi pedido

## Datos
- Migración `2026_12_22_000001_mi_pedido_cliente`:
  - `pedidos.codigo_cliente` (40 caracteres aleatorios, único; se llena a los pedidos viejos) y `pedidos.aviso_cliente` (texto de la última respuesta del cliente, se borra cuando el coordinador abre el pedido).
  - `pedido_pasos.autor` (`cliente` o vacío) para la línea de tiempo (RF-14).
- `Pedido` crea el código al nacer y expone `link_cliente`.

## Lógica (puerta única de la 004)
- `PasosPedidoService::cambiar()` recibe `$autor`.
- Nuevos: `clienteAcepta()` (RF-10), `clientePideOtraFecha()` (RF-11), `clienteCancela()` y `puedeCancelarCliente()` (RF-12). Los tres dejan `aviso_cliente` (RF-15).
- `/pedir/cancelar` (spec 002) pasa a usar `clienteCancela()` para que también quede en la línea de tiempo.

## Pantallas
- `Tienda\MiPedidoController`: `/mi-pedido/{codigo}` (ver y recordar 60 días con cookie cifrada `mi_cliente`), `/mis-pedidos`, y POST `me-sirve`, `otra-fecha`, `cancelar`, GET `repetir`. Límite 10 por minuto.
- Vistas `mi_pedido/index`, `mi_pedido/show`, `mi_pedido/sin_acceso` con `layouts.tienda`.
- "Pedido recibido": botón Ver mi pedido (RF-3).
- WhatsApp de la 004 con "Mira tu pedido aquí" (RF-5).
- Admin: aviso en la barra superior, filtro "Respondió el cliente", insignia en el Tablero, línea de tiempo "por el cliente" y enlace del cliente en Pasos del pedido.

## Pruebas
`tests/Feature/MiPedido/`: acceso (RF-1..4, 16), ver (RF-6..8), responder (RF-9..14), aviso (RF-15), mensajes (RF-5).
