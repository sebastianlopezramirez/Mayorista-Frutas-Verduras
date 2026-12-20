---
tipo: validacion
spec: "001"
estado: cerrada
actualizado: 2026-12-20
---
# Validación — Spec 001 · Adaptar CRM Delivery a Colombia
> TL;DR: 16 de 16 RF con test automático en verde (60 tests, 205 aserciones al cierre, 2026-12-20). RNF-1, RNF-2 y RNF-3 cumplidos. Demo de punta a punta vista por sebastian, incluida la entrega. **Veredicto: SÍ · spec cerrada.**

| RF | Test / evidencia | Resultado |
|---|---|---|
| RF-1 `$12.500` | `MonedaTest::formatea_cop_sin_decimales`, `MonedaTest::un_valor_vacio_se_muestra_como_cero`, `VistasEnPesosTest` (2) | ✅ |
| RF-2 pesos enteros | `MonedaTest::guarda_enteros`, `MonedaTest::un_precio_guardado_vuelve_como_entero` · migración `2026_12_19_000001_dinero_en_pesos_enteros` | ✅ |
| RF-3 hora de Colombia | `HoraTest` (2): app en `America/Bogota`; pedido de las 11:30 p. m. queda en la fecha de Colombia | ✅ |
| RF-4 sin términos de Perú | `SinTerminosPeruTest::no_quedan_terminos_de_peru`, `ComprobanteTest::la_notificacion_de_confirmado_no_usa_soles` | ✅ |
| RF-5 tres medios de pago | `PagoMetodoTest::acepta_tres_metodos` | ✅ |
| RF-6 rechaza otro medio | `PagoMetodoTest::rechaza_yape`, `PagoMetodoTest::un_pedido_con_medio_de_pago_de_peru_se_rechaza` | ✅ |
| RF-7 datos obligatorios | `ClienteRegistroTest`: `exige_nombre_celular_y_direccion`, `cedula_opcional`, `guarda_la_cedula_cuando_se_escribe`, `la_ciudad_por_defecto_es_envigado` | ✅ |
| RF-8 celular de 10 dígitos que empieza por 3 | `ClienteRegistroTest::rechaza_celular_invalido`, `los_errores_se_explican_en_espanol` | ✅ |
| RF-9 cédula de 6 a 10 dígitos | `ClienteRegistroTest::rechaza_cedula_invalida` | ✅ |
| RF-10 comprobante + WhatsApp | `ComprobanteTest` (5): mensaje en pesos, botón WhatsApp con +57, PDF "Comprobante de pedido" | ✅ |
| RF-11 pasos de 1 libra | `PedidoCantidadTest`: `el_paso_por_defecto_es_una_libra`, `dos_libras_son_1000_gramos`, `el_dueno_puede_cambiar_el_paso_de_un_producto`, `el_formulario_de_producto_guarda_el_paso` | ✅ |
| RF-12 rechaza 0 y no múltiplos | `PedidoCantidadTest::rechaza_cero`, `rechaza_medias_libras_y_negativos` | ✅ |
| RF-13 techo a la centena | `PrecioServiceTest`: 2873→2900, 2900→2900, 40→100 | ✅ |
| RF-14 total exacto | `PrecioServiceTest`: `el_total_es_la_suma_exacta_sin_volver_a_redondear`, `un_pedido_sin_domicilio_suma_solo_los_productos`, `el_descuento_se_resta_del_total` | ✅ |
| RF-15 datos iniciales | `DatosInicialesTest` (6): admin desde `.env`, categorías, zona Envigado, 10 ejemplos, borrar ejemplos solo admin | ✅ |
| RF-16 celular repetido | `ClienteRegistroTest::celular_repetido_recupera_cliente`, `el_celular_no_se_repite_en_la_base_de_datos`, `una_cedula_repetida_no_impide_el_registro` | ✅ |

## Requisitos no funcionales (métricas medidas)
- **RNF-1** · 16 de 16 RF (100 %) con al menos un test en verde. `php artisan test` (Windows, 2026-12-20): **51 passed, 169 assertions**. ✅
- **RNF-2** · búsqueda de `S/`, `PEN`, `soles`, `Yape`, `Plin`, `RUC`, `DNI`, `boleta`, `IGV` en `resources/views`, `app` y `lang` como texto visible: **0 resultados** (además lo vigila `SinTerminosPeruTest`). Nota: la columna interna `repartidores.dni` conserva su nombre en BD; en pantalla dice "Cédula". ✅
- **RNF-3** · todas las columnas de dinero pasan a entero sin signo en la migración `2026_12_19_000001` (productos, pedidos, pedido_items, pagos, zonas, movimientos_stock, cupones salvo `valor`, que puede ser porcentaje). `MonedaTest::guarda_enteros` en verde. ✅

## Criterios de finalización
- [x] Test de ejemplo de Laravel corregido (`ExampleTest`: `/` redirige al panel o al login).
- [x] RNF-1, RNF-2 y RNF-3 cumplidos.
- [x] Pedido de punta a punta en local (T16): cliente con celular, pedido en libras, efectivo, comprobante con $ y hora de Colombia (2026-12-19) y entrega (2026-12-20).

## Demo manual
Hecha por sebastian el 2026-12-19 en `php artisan serve --no-reload`: cliente nuevo, pedido en libras, totales, comprobante y WhatsApp. Ajustes pedidos y hechos: nota "precios por libra" (`49c7836`) y menú con scroll (`e42ceca`).

Pendiente (2026-12-20): la entrega. Hallazgo: el admin no podía vincularse como repartidor (el formulario solo listaba usuarios con rol repartidor) y el menú "Mis Entregas" solo salía con ese rol. Arreglado en `629f467` con `RepartidorPropioTest` (3 tests). Pasos para sebastian:
1. Repartidores → Nuevo → "Usuario del sistema": elegirse a sí mismo → Registrar.
2. Abrir el pedido de prueba → Asignar repartidor → elegirse → Asignar.
3. Menú "Mis Entregas" → abrir la entrega → pulsar **Entregado al cliente** (el navegador puede pedir la ubicación: se puede negar).
4. Ver el pedido en estado "Entregado" con la hora de Colombia.

Resultado (2026-12-20, 2:24 p. m. hora de Colombia): sebastian asignó PED-20261218-0001 a Gustavo Petro (usuario repartidor de prueba), lo marcó **Entregado al cliente** desde "Mis Entregas" y lo vio "Entregado" en la lista de pedidos. En la BD: entrega y pedido `entregado`, `fecha_entrega` 2026-12-20 14:24:55 (America/Bogota) y repartidor de vuelta a `disponible`.

Arreglos que salieron de la demo (con test cada uno): carpeta temporal de PHP en Herd (foto, sin código), ruta `repartidores/{repartidor}` (`f06b13f`), vincular usuario al editar (`762b0b4`), Eliminar repartidor + entrada directa a "Mis Entregas" (`2026871`), tarjeta de "Mis Entregas" sin enlaces anidados (`a1ce5d6`).

## Veredicto: ¿spec cumplida?
**SÍ** (sebastian, 2026-12-20: "está súper bien, sigamos"). Spec 001 **cerrada**.

Observaciones para specs siguientes (no bloquean):
- El pago en efectivo sigue "Pendiente" después de entregar: se registra aparte en Pagos. Va en la spec de los pasos del pedido (¿el repartidor confirma que recibió el efectivo?).
- Los pasos del pedido (pendiente → preparar → listo → asignar → en camino → entregado) se sienten poco claros: spec propia con el coordinador en el centro.
