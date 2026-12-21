---
tipo: spec
spec: "004"
nombre: Pasos del pedido
objetivo: "Que el coordinador lleve cada pedido de Pendiente a Entregado en pasos claros: confirmar, responder 'Olvidé', anotar el peso real, despachar y cobrar el valor exacto"
fase: 5
fase_nombre: Implementar
estado: aprobada
etapa: 1
entrega: 
rf: 18
actualizado: 2026-12-21
---
# Spec 004 — Pasos del pedido
> TL;DR: camino corto **Pendiente → Confirmado → En camino → Entregado** (más Cancelado). El coordinador confirma (puede cambiar fecha y franja), responde "Olvidé" con Aceptar, Proponer otra fecha o Rechazar, anota el peso real antes de despachar (el total baja solo, nunca sube) y el repartidor marca Entregado y Cobrado. Cada paso deja la hora registrada y ofrece un WhatsApp ya escrito. Tablero por días + lista con filtros · RF-1..RF-18 · Estado: aprobada (2026-12-21)

## Contexto y objetivo
Spec 002 dejó los pedidos del celular en **Pendiente**, y en la prueba de la spec 001 (2026-12-19) sebastian dijo que el flujo "se siente raro al empezar" y pidió los pasos organizados y claros. El pago en efectivo quedaba "Pendiente" después de entregar. La constitución manda: el coordinador es el centro de la comunicación y nunca se cobra más de lo pedido (cero tolerancia).

## Usuarios / actores
- **Coordinador / admin** (al inicio, sebastian): confirma, responde, anota peso real, asigna repartidor y despacha.
- **Repartidor** (sebastian y su socio): entrega y cobra.
- **Cliente**: recibe los avisos por WhatsApp (el coordinador los envía con un toque).

## Historias de usuario
- H1: Como coordinador quiero ver de un vistazo qué pedidos hay para cada día y en qué paso van, para no olvidar ninguno.
- H2: Como coordinador quiero confirmar un pedido del celular (y cambiarle la fecha o franja si hace falta) y avisarle al cliente con un toque.
- H3: Como coordinador quiero responder "Olvidé hacer mi pedido" aceptando, proponiendo otra fecha o rechazando, sin perder al cliente.
- H4: Como coordinador quiero anotar el peso real antes de despachar, para cobrar exactamente lo entregado.
- H5: Como repartidor quiero marcar entregado y cobrado con el valor final, para que la caja cuadre.

## Requisitos funcionales (EARS)
**Estados**
- RF-1: EL SISTEMA usará solo estos pasos en pantalla: **Pendiente → Confirmado → En camino → Entregado**, y **Cancelado** desde Pendiente o Confirmado. No permitirá saltar pasos ni volver atrás, salvo RF-14.
- RF-2: EL SISTEMA guardará la fecha, la hora (Colombia) y el usuario de cada cambio de paso, y los mostrará en el detalle del pedido como una línea de tiempo.

**Confirmar (Pendiente → Confirmado)**
- RF-3: CUANDO el coordinador confirma un pedido Pendiente, EL SISTEMA le dejará cambiar antes la fecha de entrega y la franja, solo a fechas y franjas válidas del ciclo (spec 002, RF-12), y respetando un pedido por fecha por cliente (spec 002, RF-20).
- RF-4: AL confirmar, EL SISTEMA mostrará un botón de WhatsApp al celular del cliente con el mensaje listo: número del pedido, fecha, franja y total estimado.

**"Olvidé hacer mi pedido"**
- RF-5: CUANDO un pedido está marcado "Fuera de plazo", EL SISTEMA mostrará tres botones: **Aceptar** (confirma con la fecha que pidió el cliente, aunque esté fuera del ciclo), **Proponer otra fecha** y **Rechazar**.
- RF-6: CUANDO el coordinador propone otra fecha, EL SISTEMA solo ofrecerá fechas válidas del ciclo, cambiará la fecha, dejará el pedido Pendiente con la marca "Fecha propuesta" y abrirá WhatsApp con el mensaje "Para ese día no alcanzamos; te lo podemos llevar el …, ¿te sirve?". Cuando el cliente acepte por WhatsApp, el coordinador lo confirma normal (RF-3).
- RF-7: CUANDO el coordinador rechaza, EL SISTEMA pedirá un motivo, cancelará el pedido y abrirá WhatsApp con el motivo y la invitación a pedir para la próxima fecha válida.

**Peso real y despacho (Confirmado → En camino)**
- RF-8: ANTES de pasar a En camino, EL SISTEMA pedirá el **peso real** de cada producto pedido por libra (en libras o gramos) y las **unidades reales** de cada producto pedido por unidad.
- RF-9: SI el peso real es mayor que el pedido, ENTONCES EL SISTEMA no lo aceptará ("Nunca se entrega más de lo pedido"). SI es menor, EL SISTEMA cobrará solo lo real: subtotal del producto = precio × cantidad real, redondeado hacia arriba a la centena, sin pasar nunca del subtotal pedido. Un producto no conseguido se anota en 0.
- RF-10: EL SISTEMA recalculará el total (productos reales + domicilio − descuento) y mostrará la diferencia contra el total estimado.
- RF-11: EL SISTEMA no dejará pasar a En camino sin repartidor asignado; el coordinador lo asigna en el mismo paso.
- RF-12: AL pasar a En camino, EL SISTEMA mostrará un botón de WhatsApp al cliente con el total final, lo que faltó (si algo faltó) y el nombre del repartidor.

**Entrega y cobro (En camino → Entregado)**
- RF-13: CUANDO el repartidor marca **Entregado y cobrado**, EL SISTEMA le pedirá el medio de pago (efectivo o transferencia), registrará el pago por el **total final**, dejará el pago como Pagado y el pedido como Entregado.
- RF-14: CUANDO el repartidor marca **No se pudo entregar** con un motivo, EL SISTEMA devolverá el pedido a Confirmado, avisará al coordinador en el tablero y guardará el motivo en la línea de tiempo.
- RF-15: EL SISTEMA mostrará al repartidor, en "Mis Entregas", el total final que debe cobrar y el medio de pago que eligió el cliente.

**Pantallas del coordinador**
- RF-16: EL SISTEMA ofrecerá un **tablero por días** de entrega (hoy y los próximos días del ciclo) con columnas Pendiente, Confirmado, En camino y Entregado, el número de pedidos por columna y los "Fuera de plazo" resaltados.
- RF-17: EL SISTEMA ofrecerá la **lista de pedidos** con filtros por paso, fecha de entrega, franja y "Fuera de plazo".
- RF-18: Solo admin y operador (coordinador) podrán confirmar, proponer, rechazar, anotar peso real y despachar; el repartidor solo podrá marcar Entregado o No se pudo entregar en sus propias entregas.

## Requisitos no funcionales
- RNF-1: 100 % de los RF con al menos un test automático en verde, incluidos los de permisos (RF-18) y de cero tolerancia (RF-9).
- RNF-2: las pantallas del repartidor y el tablero se usan en un celular de 360 px sin desplazamiento horizontal.
- RNF-3: los mensajes de WhatsApp usan el +57 y montos en pesos sin decimales (spec 001).

## Casos límite
- Pedido de 2 lb de tomate a $2.900/lb; se consiguen 1,8 lb → $5.220 → $5.300 (techo a la centena), nunca más de $5.800.
- Pedido de 3 piñas por unidad; llegan 2 → se cobran 2.
- Todos los productos en 0 → no se despacha; el coordinador lo cancela con motivo.
- Confirmar cambiando la fecha a una en la que el cliente ya tiene otro pedido → no se permite.
- "Aceptar" un Olvidé para el mismo día → se confirma con esa fecha (decisión del coordinador).
- Un pedido creado desde el admin (no desde el celular) sigue los mismos pasos.
- No se pudo entregar → vuelve a Confirmado con el peso real ya anotado; al redespachar no se vuelve a pedir.

## Fuera de alcance
- Estados "En preparación" y "Listo" (P1: camino corto).
- Rol proveedor y "Pedido listo" del proveedor (otra spec).
- Mensajes automáticos de WhatsApp (aquí son enlaces con el mensaje listo).
- Que el cliente vea el paso de su pedido en la web.
- Cronómetros de atraso en rojo (v2).
- Pago en línea con Wompi.

## Criterios de finalización
- En Railway, sebastian lleva un pedido del celular de Pendiente a Entregado: lo confirma cambiando la franja, anota un peso real menor en un producto, ve bajar el total, lo despacha con un repartidor y, desde "Mis Entregas", lo marca entregado y cobrado en efectivo; el pago queda Pagado y la línea de tiempo muestra las 4 horas.
- Un "Olvidé" con fecha propuesta y otro rechazado con motivo.
- RNF-1 a RNF-3 cumplidos.

## Respuestas de la entrevista
- P1 · Estados (sebastian, 2026-12-21): **b**, camino corto Pendiente → Confirmado → En camino → Entregado.
- P2 · Confirmar (sebastian, 2026-12-21): **b**, botón Confirmar + WhatsApp listo, y el coordinador puede cambiar fecha o franja antes.
- P3 · Olvidé (sebastian, 2026-12-21): **a**, Aceptar, Proponer otra fecha o Rechazar con motivo, cada uno con WhatsApp listo.
- P4 · Peso real (sebastian, 2026-12-21): **a**, lo anota el coordinador y el total se ajusta solo. Como P1 quitó "Listo", se anota **al despachar** (Confirmado → En camino): confirmado por sebastian al aprobar (2026-12-21).
- P5 · Cobro (sebastian, 2026-12-21): **a**, el repartidor marca Entregado y Cobrado con el medio y el valor final.
- P6 · Pantalla (sebastian, 2026-12-21): **ambas**, tablero por días y lista con filtros.

## Dudas abiertas
- ~~Peso real al despachar~~: aprobado por sebastian (2026-12-21).
- ¿El operador (otro coordinador) puede hacer todo lo del coordinador? Propuesta: sí (RF-18).
