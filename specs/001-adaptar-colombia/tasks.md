---
tipo: tareas
spec: "001"
estado: en curso
actualizado: 2026-12-19
---
# Tareas â€” Spec 001 Â· Adaptar CRM Delivery a Colombia
Cada tarea: test primero, `php artisan test` en verde, commit y PARAR. Orden por dependencia.

**Bloque A Â· Base**
- [x] T1. Arreglar el test de ejemplo: `/` redirige al login. (RF: â€”) Hecho cuando: `php artisan test` 2 de 2 en verde.
- [x] T2. Zona horaria `America/Bogota` en `config/app.php` y `.env.example`. (RF-3) Hecho cuando: `HoraTest` en verde (pedido de las 11:30 p. m. queda en la fecha de Colombia).
- [x] T3. `PrecioService`: `precioCliente` (techo a la centena) y `totalPedido` (suma exacta). (RF-13, RF-14) Hecho cuando: `PrecioServiceTest` en verde con 2873â†’2900, 2900â†’2900, 40â†’100 y total exacto.

**Bloque B Â· Dinero en COP**
- [x] T4. MigraciÃ³n: columnas de dinero de `decimal` a entero sin signo (menos `cupones.valor`). (RF-2) Hecho cuando: `MonedaTest::guarda_enteros` en verde y `migrate:fresh` funciona en MySQL local.
- [ ] T5. Directiva Blade `@cop()` â†’ `$12.500`. (RF-1) Hecho cuando: `MonedaTest::formatea_cop_sin_decimales` en verde.
- [ ] T6. Reemplazar "S/" por `@cop()` en vistas de pedidos, pagos y comprobantes. (RF-1, RF-4) Hecho cuando: esas vistas no tienen "S/" y los tests siguen en verde.
- [ ] T7. Reemplazar "S/" por `@cop()` en el resto de vistas (dashboard, productos, clientes, repartidores, reportes, zonas, cupones, inventario). (RF-1, RF-4) Hecho cuando: 0 apariciones de "S/" en `resources/views`.

**Bloque C Â· Pagos y clientes**
- [ ] T8. MÃ©todos de pago efectivo, transferencia y Wompi: migraciÃ³n de enums + validaciÃ³n en `PagoController` y `PedidoController` + selects de las vistas. (RF-5, RF-6) Hecho cuando: `PagoMetodoTest` en verde (acepta los 3, rechaza yape).
- [ ] T9. Clientes: migraciÃ³n `cedula` opcional, `telefono` Ãºnico, ciudad Envigado; validaciÃ³n de celular y cÃ©dula. (RF-7, RF-8, RF-9) Hecho cuando: `ClienteRegistroTest` (cÃ©dula opcional, celular invÃ¡lido, cÃ©dula invÃ¡lida) en verde.
- [ ] T10. `ClienteService::registrarORecuperar` + aviso "Ya tienes cuenta con este celular". (RF-16) Hecho cuando: `ClienteRegistroTest::celular_repetido_recupera_cliente` en verde.

**Bloque D Â· Libras y pedidos**
- [ ] T11. `productos.paso_gramos`, `pedido_items.gramos`, validaciÃ³n de cantidad â‰¥ 1 y `PedidoController` usando `PrecioService`. (RF-11, RF-12, RF-14) Hecho cuando: `PedidoCantidadTest` (2 lb = 1.000 g, rechaza 0) en verde.

**Bloque E Â· Comprobante y textos**
- [ ] T12. "Comprobante de pedido" (reemplaza boleta) + botÃ³n WhatsApp con cÃ³digo +57. (RF-10, RF-4) Hecho cuando: `ComprobanteTest` en verde.
- [ ] T13. Quitar RUC, DNI, Yape, Plin, boleta e IGV que queden + test que recorre las vistas. (RF-4) Hecho cuando: `SinTerminosPeruTest` en verde (RNF-2).

**Bloque F Â· Datos iniciales**
- [ ] T14. Seeders de Colombia: roles, configuraciÃ³n ($, COP, BogotÃ¡, NIT), admin desde `.env`, categorÃ­as Frutas/Verduras/Granos, zona Envigado, 10 productos de ejemplo. (RF-15) Hecho cuando: `DatosInicialesTest` en verde y `migrate:fresh --seed` funciona en MySQL local.
- [ ] T15. BotÃ³n "Borrar productos de ejemplo" (solo admin). (RF-15) Hecho cuando: `DatosInicialesTest::borra_solo_ejemplos` en verde.

**Bloque G Â· Cierre**
- [ ] T16. Prueba de punta a punta en local: cliente nuevo, 2 lb de tomate, pago en efectivo, comprobante con $ y hora de Colombia. (criterio de finalizaciÃ³n) Hecho cuando: sebastian lo ve funcionar en su navegador.
