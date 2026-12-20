---
tipo: tareas
spec: "002"
estado: completada
actualizado: 2026-12-20
---
# Tareas — Spec 002 · El cliente pide desde el celular
Cada tarea: test primero, `php artisan test` en verde, commit. Se trabaja **por bloques** (preferencia de sebastian): un reporte por bloque.

**Bloque A · Datos y calendario**
- [x] T1. Migración `2026_12_20_000001_pedido_cliente_celular` + `fillable`/`casts` de los modelos. (RF-7, 8, 13, 16, 19, 21) Hecho cuando: `ModeloPedidoClienteTest` en verde y `migrate --pretend` sin errores en MySQL local.
- [x] T2. Valores del ciclo en `ConfiguracionSeeder` + `CalendarioService::fechasDisponibles` y `diaDePedidos`. (RF-11, 12, 12b) Hecho cuando: `CalendarioServiceTest` en verde para los 7 días de la semana.
- [x] T3. `CalendarioService::esFechaValida` y `puedeCancelar`. (RF-12, 18) Hecho cuando: tests de fecha inválida, franja inválida y cancelar hasta las 11:59 p. m. del día anterior en verde.

**Bloque B · Admin**
- [x] T4. "Precio por unidad (opcional)" en crear/editar producto, con techo a la centena. (RF-7) Hecho cuando: `PrecioUnidadTest` en verde.
- [x] T5. Sección "Ciclo de pedidos" en Configuración (días de pedido y de entrega, anticipación, franjas, WhatsApp del negocio). (RF-11, 16) Hecho cuando: `ConfiguracionCicloTest` en verde.

**Bloque C · Entrada con el celular**
- [x] T6. `/pedir` público + validación del celular + límite de 10 intentos por minuto. (RF-1, 2, RNF-3) Hecho cuando: `PedirCelularTest` en verde.
- [x] T7. Cliente existente: saludo con primer nombre y dirección enmascarada (o dirección nueva para este pedido); cliente nuevo: datos. (RF-3, 4, 5) — la frecuencia (RF-19) pasa a T9, junto a la fecha de entrega. Hecho cuando: `PedirClienteTest` (incluye autorización: no se ve dirección completa, cédula ni apellido) en verde.

**Bloque D · Catálogo, entrega y confirmación**
- [x] T8. Catálogo móvil por categoría con libra/unidad + carrito en sesión. (RF-6, 8, 9) Hecho cuando: `PedirCatalogoTest` en verde.
- [x] T9. Paso de entrega: fechas y franjas válidas, quién recibe, dónde dejarlo, comentarios, pago al recibir y frecuencia. (RF-12, 13, 14, 19) Hecho cuando: `PedirEntregaTest` en verde.
- [x] T10. Resumen + confirmar con `PedidoClienteService` (precios de hoy, Pendiente, origen cliente, un pedido por fecha) + "Pedido recibido" con comprobante y WhatsApp. (RF-10, 15, 16, 20) Hecho cuando: `PedirConfirmarTest` en verde.

**Bloque E · Repetir, cancelar y olvidé**
- [x] T11. "Repetir mi último pedido". (RF-17) Hecho cuando: `PedirRepetirTest` en verde (producto inactivo se quita; sin precio por unidad pasa a libra).
- [x] T12. Cancelar con celular + número. (RF-18) Hecho cuando: `PedirCancelarTest` en verde.
- [x] T13. "Olvidé hacer mi pedido" (domingo o sin fechas) → Pendiente "Fuera de plazo". (RF-12b, 21) Hecho cuando: `PedirOlvideTest` en verde.

**Bloque F · Admin, repartidor y cierre**
- [x] T14. Admin y repartidor ven franja, quién recibe, dónde dejarlo, origen y "Fuera de plazo". (RF-13, 16, 21) Hecho cuando: `PedidoDatosEntregaTest` en verde.
- [x] T15. Pantallas del cliente sin proveedores y sin desplazamiento horizontal + prueba en el celular de sebastian. (RNF-2, RNF-4, criterios de finalización) Hecho cuando: tests en verde y sebastian lo ve funcionar en su celular.
  - Parte automática lista (`TiendaMovilTest` en verde, 2026-12-20). La prueba en el celular pasa a la spec 003 (Railway), decisión de sebastian 2026-12-20.
