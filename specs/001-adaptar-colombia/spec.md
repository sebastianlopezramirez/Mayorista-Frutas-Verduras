---
tipo: spec
spec: "001"
nombre: Adaptar CRM Delivery a Colombia
objetivo: "Que el sistema trabaje en COP, hora de Bogotá, medios de pago, datos y textos de Colombia, y acepte pedidos por libra"
fase: 6
fase_nombre: Validación
estado: cerrada
etapa: 0
entrega: 
rf: 16
actualizado: 2026-12-20
---
# Spec 001 — Adaptar CRM Delivery a Colombia
> TL;DR: deja CRM Delivery listo para Colombia (COP, hora de Bogotá, pagos, cédula, comprobante por WhatsApp, libras, datos iniciales) · RF-1..RF-16 · Estado: cerrada (2026-12-20, validación SÍ)

## Contexto y objetivo
CRM Delivery viene configurado para Perú. Hallazgos en el código (2026-12-19): Yape y Plin en 7 archivos, RUC en 11, DNI en 8, símbolo "S/" en 34, moneda PEN en 33, boleta/factura en 5. Métodos de pago en BD: efectivo, tarjeta, transferencia, yape, plin, otro. Dinero en `decimal(10,2)`, `pedido_items.cantidad` entero, zona horaria UTC.
Todo lo demás de la v1 se construye encima de esto (brief, punto 1; constitución, principios 5 y 8).

## Usuarios / actores
- **Dueño / coordinador** (sebastian): administra productos, precios y pedidos.
- **Cliente** (hogar de Envigado): se registra, pide y paga.

## Historias de usuario
- H1: Como dueño quiero ver todos los valores en pesos colombianos y con la hora de Colombia para no confundirme con datos de otro país.
- H2: Como cliente quiero registrarme con mis datos colombianos (nombre, cédula, celular, dirección) para poder pedir.
- H3: Como cliente quiero pagar en efectivo, por transferencia o con Wompi para usar el medio que tengo.
- H4: Como cliente quiero recibir un comprobante sencillo por WhatsApp para saber qué pedí y cuánto pagué.
- H5: Como cliente quiero pedir por libras para comprar como siempre lo he hecho en la plaza.
- H6: Como dueño quiero arrancar con datos limpios de mi negocio y algunos ejemplos para probar sin restos de Perú.

## Requisitos funcionales (EARS)
**Moneda y hora**
- RF-1: EL SISTEMA mostrará todo valor de dinero en pesos colombianos con el formato `$12.500` (signo $, punto de miles, sin decimales).
- RF-2: EL SISTEMA guardará y calculará todo valor de dinero en pesos enteros, sin centavos.
- RF-3: EL SISTEMA registrará y mostrará fechas y horas en la hora de Colombia (America/Bogota).
- RF-4: EL SISTEMA no mostrará en ninguna pantalla, PDF o mensaje los términos de Perú: "S/", "PEN", "soles", "Yape", "Plin", "RUC", "DNI", "boleta", "IGV".

**Medios de pago**
- RF-5: EL SISTEMA ofrecerá solo tres medios de pago: efectivo, transferencia y Wompi.
- RF-6: SI se intenta registrar un pago con otro medio, ENTONCES EL SISTEMA lo rechazará con un mensaje claro.

**Datos del cliente**
- RF-7: CUANDO un cliente se registra, EL SISTEMA exigirá nombre, celular y dirección, y pedirá la cédula como dato opcional.
- RF-8: SI el celular no tiene 10 dígitos que empiecen por 3, ENTONCES EL SISTEMA rechazará el registro e indicará el error.
- RF-9: SI el cliente escribe una cédula que no tiene solo números o no tiene entre 6 y 10 dígitos, ENTONCES EL SISTEMA rechazará el registro e indicará el error.
- RF-16: CUANDO alguien se registra con un celular que ya existe, EL SISTEMA no creará un cliente nuevo: avisará "Ya tienes cuenta con este celular" y usará el cliente existente, con su historial. Una cédula repetida no impide el registro.

**Comprobante**
- RF-10: CUANDO se confirma un pedido, EL SISTEMA generará un "Comprobante de pedido" con productos, cantidad, precio por libra, domicilio y total, y un botón para compartirlo por WhatsApp.

**Cantidades y precios**
- RF-11: EL SISTEMA permitirá pedir los productos por peso en pasos de 1 libra (500 g), y el dueño podrá cambiar el paso de un producto.
- RF-12: SI la cantidad pedida es 0 o no es un múltiplo del paso del producto, ENTONCES EL SISTEMA no la aceptará.
- RF-13: CUANDO el sistema calcula el precio por libra para el cliente, EL SISTEMA lo redondeará hacia arriba a la centena ($2.873 → $2.900; $2.900 se queda igual).
- RF-14: EL SISTEMA calculará el total del pedido como la suma exacta de cada producto más el domicilio, sin volver a redondear.

**Datos iniciales**
- RF-15: CUANDO se instala desde cero, EL SISTEMA cargará solo: un usuario administrador, las categorías Frutas, Verduras y Granos, la zona Envigado y unos 10 productos de ejemplo marcados como "ejemplo", que el dueño puede borrar todos con una sola acción.

## Requisitos no funcionales (con umbral)
- RNF-1: 100 % de los RF con al menos un test automático en verde.
- RNF-2: una búsqueda de los términos de RF-4 en vistas, textos y PDF devuelve 0 resultados.
- RNF-3: ningún valor de dinero guardado tiene decimales distintos de cero.

## Casos límite
- Precio que ya es múltiplo de 100: no cambia ($2.900 → $2.900).
- Precio menor a $100 (p. ej. $40): sube a $100.
- Pedido sin domicilio (valor 0): el total es solo la suma de productos.
- Pedido creado a las 11:30 p. m. hora de Colombia: queda con esa fecha, no con la del día siguiente (UTC).

## Fuera de alcance
- Pago en línea con Wompi: aquí solo aparece como opción; la integración es otra spec.
- Compra por unidad, comparador de proveedores y precio por kilo (spec propia).
- Factura electrónica DIAN (pendiente de lo que diga el contador).
- Envío automático del comprobante por WhatsApp (v2); aquí es un botón para compartir.
- Inicio de sesión del cliente en la app (va en la spec del pedido del cliente).
- Historial de pedidos y "repetir pedido" con opción de añadir o quitar productos (pedido por sebastian en P3; va en la spec del pedido del cliente).

## Criterios de finalización
- Un pedido de prueba de punta a punta en el computador local: cliente con cédula y celular, 2 lb de tomate, pago en efectivo, comprobante con $ y hora de Colombia.
- RNF-1, RNF-2 y RNF-3 cumplidos.
- El test de ejemplo de Laravel (302 en `/`) corregido.

## Respuestas de la entrevista
- P1 · Medios de pago (sebastian, 2026-12-19): **efectivo, transferencia y Wompi**. Se quitan Yape, Plin, tarjeta (datáfono) y "otro". Wompi solo queda como opción en la lista; su integración es otra spec. Se entiende que Nequi y Bancolombia entran como "transferencia".
- P2 · Datos del cliente (sebastian, 2026-12-19): **nombre, cédula, celular y dirección**. Se quitan DNI y RUC. Clarificación: cédula opcional (6 a 10 dígitos si se escribe).
- P3 · Comprobante (sebastian, 2026-12-19): **comprobante simple del pedido para enviar por WhatsApp** (productos, peso o unidades, valor, domicilio). No es factura DIAN. Se quitan boleta y factura peruanas.
- P4 · Cantidades (sebastian, 2026-12-19): "generalmente se maneja por libra" → paso general de **1 libra (500 g)**; se guarda en gramos para permitir otro paso por producto si hace falta [confirmar en clarificación].
- P5 · Redondeo (sebastian, 2026-12-19): precio al cliente por libra **redondeado siempre hacia arriba a la centena** ($2.873 → $2.900). El total del pedido no se vuelve a redondear.
- P6 · Datos iniciales (sebastian, 2026-12-19): **limpio con ejemplos colombianos** (admin, categorías Frutas/Verduras/Granos, zona Envigado, ~10 productos de ejemplo que se borran antes de lanzar).

## Dudas abiertas
- Resuelto (sebastian, 2026-12-19): cédula **opcional**; si se escribe, 6 a 10 dígitos; un registro con cédula o celular repetido **no se rechaza**.
- Resuelto (sebastian, 2026-12-19): celular repetido → se reconoce al cliente existente (RF-16).
- Ninguna duda pendiente.
