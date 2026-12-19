---
tipo: tareas
spec: "001"
estado: en curso
actualizado: 2026-12-19
---
# Tareas — Spec 001 · Adaptar CRM Delivery a Colombia
Cada tarea: test primero, `php artisan test` en verde, commit y PARAR. Orden por dependencia.

**Bloque A · Base**
- [ ] T1. Arreglar el test de ejemplo: `/` redirige al login. (RF: —) Hecho cuando: `php artisan test` 2 de 2 en verde.
- [ ] T2. Zona horaria `America/Bogota` en `config/app.php` y `.env.example`. (RF-3) Hecho cuando: `HoraTest` en verde (pedido de las 11:30 p. m. queda en la fecha de Colombia).
- [ ] T3. `PrecioService`: `precioCliente` (techo a la centena) y `totalPedido` (suma exacta). (RF-13, RF-14) Hecho cuando: `PrecioServiceTest` en verde con 2873→2900, 2900→2900, 40→100 y total exacto.

**Bloque B · Dinero en COP**
- [ ] T4. Migración: columnas de dinero de `decimal` a entero sin signo (menos `cupones.valor`). (RF-2) Hecho cuando: `MonedaTest::guarda_enteros` en verde y `migrate:fresh` funciona en MySQL local.
- [ ] T5. Directiva Blade `@cop()` → `$12.500`. (RF-1) Hecho cuando: `MonedaTest::formatea_cop_sin_decimales` en verde.
- [ ] T6. Reemplazar "S/" por `@cop()` en vistas de pedidos, pagos y comprobantes. (RF-1, RF-4) Hecho cuando: esas vistas no tienen "S/" y los tests siguen en verde.
- [ ] T7. Reemplazar "S/" por `@cop()` en el resto de vistas (dashboard, productos, clientes, repartidores, reportes, zonas, cupones, inventario). (RF-1, RF-4) Hecho cuando: 0 apariciones de "S/" en `resources/views`.

**Bloque C · Pagos y clientes**
- [ ] T8. Métodos de pago efectivo, transferencia y Wompi: migración de enums + validación en `PagoController` y `PedidoController` + selects de las vistas. (RF-5, RF-6) Hecho cuando: `PagoMetodoTest` en verde (acepta los 3, rechaza yape).
- [ ] T9. Clientes: migración `cedula` opcional, `telefono` único, ciudad Envigado; validación de celular y cédula. (RF-7, RF-8, RF-9) Hecho cuando: `ClienteRegistroTest` (cédula opcional, celular inválido, cédula inválida) en verde.
- [ ] T10. `ClienteService::registrarORecuperar` + aviso "Ya tienes cuenta con este celular". (RF-16) Hecho cuando: `ClienteRegistroTest::celular_repetido_recupera_cliente` en verde.

**Bloque D · Libras y pedidos**
- [ ] T11. `productos.paso_gramos`, `pedido_items.gramos`, validación de cantidad ≥ 1 y `PedidoController` usando `PrecioService`. (RF-11, RF-12, RF-14) Hecho cuando: `PedidoCantidadTest` (2 lb = 1.000 g, rechaza 0) en verde.

**Bloque E · Comprobante y textos**
- [ ] T12. "Comprobante de pedido" (reemplaza boleta) + botón WhatsApp con código +57. (RF-10, RF-4) Hecho cuando: `ComprobanteTest` en verde.
- [ ] T13. Quitar RUC, DNI, Yape, Plin, boleta e IGV que queden + test que recorre las vistas. (RF-4) Hecho cuando: `SinTerminosPeruTest` en verde (RNF-2).

**Bloque F · Datos iniciales**
- [ ] T14. Seeders de Colombia: roles, configuración ($, COP, Bogotá, NIT), admin desde `.env`, categorías Frutas/Verduras/Granos, zona Envigado, 10 productos de ejemplo. (RF-15) Hecho cuando: `DatosInicialesTest` en verde y `migrate:fresh --seed` funciona en MySQL local.
- [ ] T15. Botón "Borrar productos de ejemplo" (solo admin). (RF-15) Hecho cuando: `DatosInicialesTest::borra_solo_ejemplos` en verde.

**Bloque G · Cierre**
- [ ] T16. Prueba de punta a punta en local: cliente nuevo, 2 lb de tomate, pago en efectivo, comprobante con $ y hora de Colombia. (criterio de finalización) Hecho cuando: sebastian lo ve funcionar en su navegador.
