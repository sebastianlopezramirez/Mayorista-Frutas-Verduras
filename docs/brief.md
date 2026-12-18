---
tipo: brief
estado: aprobado
aprobado: 2026-12-18
---
# Brief — Mayorista de frutas y verduras (Medellín)
> TL;DR: la gente no tiene tiempo de ir a comprar y llega tarde a lo que queda · ≥ 6 de cada 10 hogares siguen comprando a los 2 meses · hogares de Envigado

## Cliente / responsable
Proyecto propio de sebastian (dueño).

## Problema de negocio
Las personas tienen cada vez menos tiempo para ir a comprar frutas y verduras. Cuando van, llegan tarde y solo encuentran lo que otros dejaron por defectos.
Hoy se resuelve yendo a la plaza o la tienda en persona. Las personas ya se organizan para comprar de forma semanal, quincenal o mensual, así que la necesidad se repite.
Oportunidad: llevar la compra programada a la casa con producto fresco y peso exacto. El cliente compra la primera vez y, por ser una necesidad, puede volverse un cliente fiel con ventas recurrentes.
Modelo de ingresos: un % de margen sobre el precio de los productos + el valor del domicilio (fuente: sebastian, 2026-12-18).

## Objetivo medible
Retención: **de cada 10 hogares, mínimo 6 siguen comprando según su frecuencia** (semanal, quincenal o mensual) (fuente: sebastian, 2026-12-18).
- Un hogar "sigue comprando" si hizo su pedido dentro de su frecuencia elegida (propuesta, a confirmar).
- Fecha de medición: **al cumplir 2 meses desde el lanzamiento** del piloto (fuente: sebastian, 2026-12-18).

## Usuarios / público
- **Cliente del piloto: hogares** (fuente: sebastian, 2026-12-18). Restaurantes y tiendas quedan para después.
- Municipio del piloto: **Envigado** (fuente: sebastian, 2026-12-18). Es la primera zona del sistema.
- Actores internos: dueño/coordinador (al inicio sebastian), proveedores de plaza y transportadores independientes.

## Imprescindible (v1)
1. Sistema adaptado a Colombia: precios en COP, efectivo o Nequi contra entrega.
2. **Pago en línea con Wompi** (fuente: sebastian, 2026-12-18).
3. **El cliente elige comprar por peso (libra o kilo) o por unidad**, según el producto (fuente: sebastian, 2026-12-18). Cotización a proveedores con comparador del más barato.
4. Proveedor registra el peso real y marca "Pedido listo" (cero tolerancia de peso: se cobra exactamente lo entregado, nunca más de lo pedido). **Sin foto de báscula** (sebastian la quitó por innecesaria y engorrosa, 2026-12-18).
5. Coordinador como centro de los pedidos (usuario → coordinador → proveedor → coordinador → transportador → usuario).
6. Cliente pide desde el celular y elige su frecuencia (semanal, quincenal o mensual).
7. Domicilios hechos por sebastian y su socio: el coordinador les asigna el pedido y ellos marcan recogido y entregado (usa el panel de repartidor que ya trae CRM Delivery).
8. **Pedidos programados con mínimo 2 días de anticipación.** Las fechas de entrega se organizan según los días en que llega la mercancía a la mayorista, para negociar con proveedores y publicar precios antes.
9. **Datos de entrega que elige el cliente al pedir:** día de entrega, **franja horaria** (p. ej. 8 a 12 o 2 a 6), quién puede recibir, dónde dejarlo (p. ej. portería) y un campo de **comentarios** para recomendaciones (fuente: sebastian, 2026-12-18).
10. **Panel del domiciliario** (sebastian y su socio, sobre el panel de repartidor de CRM Delivery): por cada pedido muestra hace cuánto se hizo, hace cuánto está listo, la descripción del pedido, los datos de entrega del punto 9 y si ya se le avisó al cliente la hora de entrega.
11. **Reclamo por producto defectuoso con foto:** al entregar el pedido se activa para el cliente, solo hasta el final de ese día, la opción de tomar una foto del producto defectuoso. El reclamo le llega al coordinador, que responde al cliente y negocia con el proveedor el reemplazo del producto (fuente: sebastian, 2026-12-18). Respeta la cadena: el cliente nunca habla directo con el proveedor.

## Puede esperar (v2+)
- **Bolsa de pedidos tipo Uber**: transportadores independientes entran a la app, ven los pedidos disponibles con origen, destino y valor del domicilio, y los aceptan (visión a largo plazo de sebastian).
- Cronómetros de auditoría y tablero de atrasos en rojo.
- Recordatorios automáticos por WhatsApp.
- Más de un municipio (multi-zona).
- Restaurantes y tiendas como clientes.

## Restricciones (fecha, presupuesto, hosting, tecnología)
- **Tecnología:** Laravel 13 + MySQL sobre CRM Delivery (ver decisión "Base CRM Delivery").
- **Hosting:** **Railway, plan Hobby** que sebastian ya tiene (fuente: sebastian, 2026-12-18). Reemplaza al VPS del análisis. Según docs.railway.com: 5 USD/mes con 5 USD de uso incluido; lo que pase de ahí se cobra aparte. Permite servicios siempre encendidos, cron y dominio propio. La app (PHP) y MySQL serían dos servicios del mismo proyecto.
- **Dominio:** aún no hay; se compra cuando se haga la prueba. Mientras tanto se usa el dominio gratis que da Railway.
- **Presupuesto mensual:** el del plan Hobby + uso extra si lo hay.
- **Fecha de lanzamiento:** [NECESITA ACLARACIÓN: sin fecha definida]

## Fuera de alcance
- Vender cualquier cosa que no sea **frutas, verduras o granos** (nada de abarrotes, carnes, lácteos, etc.).
- **Pedidos para el mismo día** o con menos de 2 días de anticipación.
- Comunicación directa entre cliente y proveedor (todo pasa por el coordinador).
- Cobrar más del peso o las unidades pedidas (cero tolerancia).

## Métricas de éxito y cómo se medirán
- Retención ≥ 60 %: hogares activos ÷ hogares que hicieron su primer pedido. Se mide con el reporte de pedidos por cliente y frecuencia.

## Fuentes (reuniones en Obsidian)
- Respuestas de sebastian en la FASE -1 (2026-12-18)
- [[Mayorista-Frutas-Verduras/07_Recursos/Análisis - Software y modelo de operación]]

## Dudas abiertas
- [NECESITA ACLARACIÓN: fecha de lanzamiento del piloto]
- [NECESITA ACLARACIÓN: ¿qué días de la semana llega la mercancía a la mayorista? Define los días de entrega]
- [NECESITA ACLARACIÓN: ¿qué productos se venden por unidad (p. ej. aguacate, piña, lechuga) y cómo cotiza el proveedor esos productos?]
- [NECESITA ACLARACIÓN: ¿cuáles son exactamente las franjas horarias de entrega?]
- [NECESITA ACLARACIÓN: el pago con Wompi ¿se cobra al pedir (estimado) o al confirmar el peso real?]
