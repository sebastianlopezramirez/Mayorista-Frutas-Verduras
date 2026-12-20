---
tipo: spec
spec: "002"
nombre: El cliente pide desde el celular
objetivo: "Que un hogar de Envigado haga y repita su pedido desde el celular, solo con su número, por libra o por unidad, para una fecha y franja con 2 días de anticipación"
fase: 1
fase_nombre: Spec
estado: borrador
etapa: 1
entrega: 
rf: 19
actualizado: 2026-12-20
---
# Spec 002 — El cliente pide desde el celular
> TL;DR: página pública para el cliente: entra con su celular, elige productos por libra **o** por unidad, fecha (≥ 2 días) y franja, datos de entrega, paga al recibir y puede repetir su último pedido o cancelarlo hasta el día anterior · RF-1..RF-19 · Estado: borrador

## Contexto y objetivo
Hoy solo el admin crea pedidos (spec 001 cerrada el 2026-12-20). El brief (v1, puntos 3, 6, 8 y 9) pide que el cliente haga su pedido desde el celular, elija peso o unidad, fecha con 2 días de anticipación y franja, y pueda volver a pedir fácil. La retención (≥ 6 de 10 hogares a los 2 meses) depende de que repetir sea muy fácil.
La constitución manda: vistas de cliente como PWA dentro del mismo Laravel (principio 1), cliente solo ve sus datos (6), nunca se cobra más de lo pedido (5).

## Usuarios / actores
- **Cliente** (hogar de Envigado): pide desde el celular, sin clave.
- **Coordinador / admin** (sebastian): configura días, franjas y precios por unidad; confirma o cancela pedidos.

## Historias de usuario
- H1: Como cliente quiero entrar solo con mi celular para pedir sin recordar claves.
- H2: Como cliente quiero escoger cada producto por libra o por unidad para comprar como estoy acostumbrado.
- H3: Como cliente quiero elegir el día y la franja de entrega, y decir quién recibe y dónde dejarlo, para no perder el pedido.
- H4: Como cliente quiero repetir mi último pedido, cambiando lo que necesite, para no armarlo cada vez.
- H5: Como cliente quiero cancelar mi pedido si cambian mis planes, a tiempo para no perjudicar al negocio.
- H6: Como coordinador quiero que todo pedido de cliente me llegue "Pendiente" para revisarlo y confirmarlo yo.

## Requisitos funcionales (EARS)
**Entrada con el celular**
- RF-1: EL SISTEMA ofrecerá una página pública para pedir (sin iniciar sesión) que pide solo el número de celular.
- RF-2: SI el celular no tiene 10 dígitos que empiecen por 3, ENTONCES EL SISTEMA no continuará e indicará el error.
- RF-3: CUANDO el celular ya existe, EL SISTEMA saludará al cliente por su primer nombre y mostrará su dirección **enmascarada** (p. ej. `Cra 41 # ·· Sur ··`) para que la confirme o escriba una nueva.
- RF-4: CUANDO el celular no existe, EL SISTEMA pedirá nombre y dirección (cédula opcional) y creará el cliente con las reglas de la spec 001 (RF-7 a RF-9 y RF-16).
- RF-5: EL SISTEMA, con solo el celular, nunca mostrará la dirección completa, la cédula, el apellido ni pedidos distintos del último del cliente.

**Catálogo: libra o unidad**
- RF-6: EL SISTEMA mostrará en el celular los productos activos agrupados por categoría (Frutas, Verduras, Granos), con su precio por libra y, si lo tiene, su precio por unidad.
- RF-7: EL SISTEMA permitirá al admin poner a cada producto un precio por unidad opcional, en pesos enteros, redondeado hacia arriba a la centena como el precio por libra (spec 001, RF-13).
- RF-8: CUANDO un producto tiene precio por unidad, EL SISTEMA dejará al cliente escoger para ese producto **por libra o por unidad**; si no lo tiene, solo por libra.
- RF-9: SI la cantidad es 0, no es un múltiplo del paso del producto (por libra) o no es un número entero (por unidad), ENTONCES EL SISTEMA no la aceptará.
- RF-10: EL SISTEMA cobrará lo pedido por unidad por las unidades exactas entregadas y lo pedido por libra por el peso exacto entregado, nunca más de lo pedido (cero tolerancia).

**Fecha, franja y datos de entrega**
- RF-11: EL SISTEMA permitirá al admin configurar los días de entrega de la semana y las franjas horarias. Al instalar: martes y viernes; franjas 8:00–12:00 y 14:00–18:00.
- RF-12: EL SISTEMA ofrecerá al cliente solo fechas que sean día de entrega y estén al menos 2 días después de hoy (hora de Colombia), y rechazará en el servidor cualquier otra fecha o franja.
- RF-13: EL SISTEMA pedirá, de forma opcional, quién recibe, dónde dejarlo (p. ej. portería) y comentarios, y los mostrará en el pedido del admin y del repartidor.

**Pago y confirmación**
- RF-14: EL SISTEMA ofrecerá al cliente solo dos medios de pago, **efectivo o transferencia al recibir**.
- RF-15: ANTES de confirmar, EL SISTEMA mostrará el resumen con el total estimado (productos + domicilio de la zona) y el aviso "Se cobra el peso real entregado, nunca más de lo que pediste".
- RF-16: CUANDO el cliente confirma, EL SISTEMA creará el pedido en estado **Pendiente**, marcado como hecho por el cliente, y lo mostrará en el admin para que el coordinador lo confirme; luego mostrará "Pedido recibido" con el comprobante (spec 001, RF-10) y un botón para escribir al WhatsApp del negocio.

**Repetir y cancelar**
- RF-17: CUANDO un cliente con pedidos anteriores entra, EL SISTEMA ofrecerá "Repetir mi último pedido", que carga sus productos, formas (libra o unidad) y cantidades **con los precios de hoy**, para añadir o quitar antes de elegir fecha y franja y confirmar. Los productos que ya no estén activos se avisan y se quitan.
- RF-18: MIENTRAS falte al menos un día para la fecha de entrega (hasta las 11:59 p. m. del día anterior, hora de Colombia), EL SISTEMA permitirá al cliente cancelar su pedido con su celular y el número del pedido; después mostrará "Para cambios escríbenos por WhatsApp" y solo el admin podrá cancelarlo.
- RF-19: EL SISTEMA permitirá al cliente indicar, de forma opcional, cada cuánto compra (semanal, quincenal o mensual) y lo guardará en su ficha para medir la retención. [confirmar en clarificación]

## Requisitos no funcionales (con umbral)
- RNF-1: 100 % de los RF con al menos un test automático en verde, incluidos tests de autorización (RF-5) y de fechas (RF-12, RF-18).
- RNF-2: las páginas del cliente se usan sin desplazamiento horizontal en una pantalla de 360 px de ancho.
- RNF-3: la búsqueda por celular acepta como máximo 10 intentos por minuto desde la misma conexión (evita que alguien pruebe celulares al azar).
- RNF-4: ningún texto de las páginas del cliente nombra a un proveedor (constitución, principio 6).

## Casos límite
- Hoy es lunes: el martes siguiente (1 día) no se ofrece; el viernes (4 días) sí.
- Hoy es miércoles 11:30 p. m.: el viernes queda a 2 días de calendario y sí se ofrece (cuentan días de calendario en hora de Colombia) [confirmar en clarificación].
- Repetir un pedido con un producto que ya no está activo: se avisa y se quita; si queda vacío, no se puede confirmar.
- Un producto cuyo precio por unidad se borra después: en "repetir" pasa a libra y se avisa.
- Cancelar el día anterior a las 11:59 p. m.: se permite; a las 12:00 a. m. del día de entrega, ya no.
- Dos pedidos del mismo cliente para la misma fecha: se permiten (pueden ser para casas distintas) [confirmar en clarificación].

## Fuera de alcance
- Pago en línea con Wompi (otra spec).
- Pedido automático recurrente (P5: más adelante, si el piloto lo pide).
- Entrar con clave o con código por SMS/WhatsApp.
- Reclamo con foto, rol proveedor, cotizaciones y comparador.
- Pasos del pedido con el coordinador en el centro y confirmar el pago al entregar (spec de pasos del pedido).
- Recordatorios automáticos por WhatsApp.
- Instalar como app (manifest/PWA completa): aquí basta con que funcione bien en el navegador del celular [confirmar en clarificación].

## Criterios de finalización
- En el celular de sebastian: un cliente nuevo pide 2 lb de tomate y 1 piña por unidad para el próximo martes o viernes válido, en franja de la mañana, con "dejar en portería", pago en efectivo; el pedido aparece "Pendiente" en el admin.
- El mismo cliente entra con su celular, repite el pedido quitando un producto y lo cancela antes del día anterior.
- RNF-1 a RNF-4 cumplidos.

## Respuestas de la entrevista
- P1 · Entrada (sebastian, 2026-12-20): **solo el celular**, sin clave ni código.
- P2 · Libra o unidad (sebastian, 2026-12-20): **cada producto puede venderse de las dos formas, con dos precios**; el admin llena el precio por unidad donde tenga sentido y el cliente escoge.
- P3 · Días y franjas (sebastian, 2026-12-20): **configurables desde el admin**; arranque martes y viernes, 8–12 y 2–6.
- P4 · Pago (sebastian, 2026-12-20): **efectivo o transferencia al recibir**; el repartidor cobra el valor real.
- P5 · Recurrencia (sebastian, 2026-12-20): **botón "Repetir mi último pedido"**, editable; nada automático.
- P6 · Después de confirmar (sebastian, 2026-12-20): **queda Pendiente y el coordinador lo confirma**; pantalla "Pedido recibido" con comprobante y WhatsApp; el cliente **puede cancelar hasta 1 día antes**.

## Dudas abiertas
- RF-19: ¿se pregunta la frecuencia (semanal, quincenal, mensual)? El brief la usa para medir la retención.
- ¿Los 2 días cuentan como días de calendario (el viernes se puede pedir hasta el miércoles a las 11:59 p. m.)?
- ¿Se permiten dos pedidos del mismo cliente para la misma fecha?
- ¿Qué número de WhatsApp del negocio se usa en "Pedido recibido"? (se guarda en Configuración)
