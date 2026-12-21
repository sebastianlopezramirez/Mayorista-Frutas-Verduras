---
tipo: spec
spec: "005"
nombre: Mi pedido (panel del cliente)
objetivo: "Que el cliente vea sus pedidos y responda al coordinador dentro de la app, con registro, en vez de perder el hilo por WhatsApp"
fase: 5
fase_nombre: Implementar
estado: aprobada
etapa: 1
entrega: 
rf: 16
actualizado: 2026-12-21
---
# Spec 005 — Mi pedido (panel del cliente)
> TL;DR: el cliente entra con un **enlace secreto** que le llega por WhatsApp (y su celular lo recuerda) y ve sus pedidos: paso, productos, peso real, total final, pago y línea de tiempo. Desde ahí **acepta o cambia la fecha** que propone el coordinador, **cancela** (hasta el día anterior) y **repite** un pedido. Cada respuesta queda en la línea de tiempo y el coordinador la ve en el Tablero y en la campanita. WhatsApp queda solo como aviso con el enlace · RF-1..RF-16 · Estado: aprobada (2026-12-21)

## Contexto y objetivo
En la spec 004 el coordinador propone fechas, rechaza y avisa por WhatsApp, y el cliente responde por WhatsApp. En la prueba de la 004 (2026-12-21) sebastian dijo que esperar la respuesta por WhatsApp "se presta para que se confunda" y "se puede perder la línea del pedido". Pidió un panel del cliente donde vea todo, responda en la app y quede registro. La constitución se mantiene: el coordinador es el centro; el cliente no habla con el proveedor.

## Usuarios / actores
- **Cliente** (hogar del piloto, solo celular): ve sus pedidos y responde.
- **Coordinador / admin**: propone, confirma, rechaza (spec 004) y ve las respuestas del cliente.

## Historias de usuario
- H1: Como cliente quiero abrir el enlace del WhatsApp y ver en qué va mi pedido, sin llamar ni escribir.
- H2: Como cliente quiero aceptar o cambiar la fecha que me proponen con un botón.
- H3: Como cliente quiero ver cuánto pesó de verdad lo que me llevan y cuánto pago al final.
- H4: Como coordinador quiero que la respuesta del cliente quede guardada en el pedido y me avise.

## Requisitos funcionales (EARS)
**Entrar (P1 = b)**
- RF-1: EL SISTEMA dará a cada pedido un **enlace secreto** (código aleatorio de al menos 32 caracteres, imposible de adivinar) con la forma `/mi-pedido/{codigo}`.
- RF-2: CUANDO alguien abre un enlace secreto válido, EL SISTEMA mostrará ese pedido y recordará a ese cliente en ese celular por **60 días** (cookie segura), para que vea también sus otros pedidos en `/mis-pedidos` sin volver a abrir el enlace.
- RF-3: CUANDO el cliente termina un pedido en /pedir, EL SISTEMA lo recordará igual en ese celular y "Pedido recibido" mostrará el botón **Ver mi pedido**.
- RF-4: SI alguien entra a `/mis-pedidos` sin ser recordado, o abre un enlace inválido, ENTONCES EL SISTEMA no mostrará ningún dato y dirá "Abre el enlace que te enviamos por WhatsApp". Escribir solo el celular en /pedir **no** da acceso a los pedidos.
- RF-5: Todos los WhatsApp listos de la spec 004 (confirmado, fecha propuesta, rechazado, en camino) incluirán el enlace secreto del pedido con el texto "Mira tu pedido aquí".

**Ver (P2 = b)**
- RF-6: EL SISTEMA mostrará en `/mis-pedidos` los pedidos del cliente, primero los activos y luego los últimos 10 terminados, con número, fecha y franja de entrega, paso y total.
- RF-7: En cada pedido, EL SISTEMA mostrará: los pasos (Pendiente → Confirmado → En camino → Entregado, o Cancelado con su motivo), los productos con lo pedido y, cuando ya se despachó, el **peso o unidades reales** y el subtotal real; el **total final** y lo que bajó contra el estimado; el estado del pago (Pagado / Falta $X) y la **línea de tiempo** con fecha y hora de Colombia.
- RF-8: La línea de tiempo del cliente no mostrará nombres de usuarios internos; dirá "Mayorista" para el coordinador y el nombre del repartidor solo en En camino.

**Responder (P3 = b, P4 = b)**
- RF-9: MIENTRAS el pedido esté Pendiente con "Fecha propuesta", EL SISTEMA mostrará la fecha que pidió el cliente, la que propone el coordinador y dos botones: **Me sirve** y **Prefiero otra fecha**.
- RF-10: CUANDO el cliente pulsa **Me sirve**, EL SISTEMA confirmará el pedido con la fecha propuesta (mismas reglas de la spec 004: stock y un pedido por fecha), lo guardará en la línea de tiempo como "El cliente aceptó la fecha" y quitará la marca "Fecha propuesta".
- RF-11: CUANDO el cliente pulsa **Prefiero otra fecha**, EL SISTEMA le ofrecerá solo fechas y franjas válidas del ciclo en las que no tenga otro pedido, cambiará la fecha, dejará el pedido **Pendiente** con la marca "El cliente pidió otra fecha" y lo guardará en la línea de tiempo. El coordinador decide de nuevo con los botones de la spec 004.
- RF-12: MIENTRAS falte al menos un día para la entrega (hasta las 11:59 p. m. del día anterior, hora de Colombia) y el pedido esté Pendiente o Confirmado, EL SISTEMA mostrará **Cancelar pedido**, pedirá confirmación y un motivo opcional, y lo cancelará por la puerta única de la spec 004. Después de ese plazo mostrará "Para cambios escríbenos por WhatsApp".
- RF-13: EL SISTEMA mostrará **Repetir este pedido** en cualquier pedido, que lleva a /pedir con esos productos, formas y cantidades a los precios de hoy (como "Repetir mi último pedido" de la spec 002).
- RF-14: Cada respuesta del cliente (aceptar, otra fecha, cancelar) quedará en la línea de tiempo con autor "Cliente" y la hora, visible igual en el admin.

**Aviso al coordinador (P5 = a)**
- RF-15: CUANDO el cliente responde, EL SISTEMA creará una notificación en la campanita del admin ("PED-… : el cliente aceptó la fecha / pidió otra fecha / canceló") y el Tablero resaltará el pedido hasta que el coordinador lo abra.

**Seguridad**
- RF-16: Un cliente solo podrá ver y responder **sus** pedidos; cualquier acción revisará en el servidor que el pedido sea del cliente recordado o del enlace abierto. Las acciones del cliente tendrán límite de intentos (10 por minuto).

## Requisitos no funcionales
- RNF-1: 100 % de los RF con al menos un test automático en verde, incluidos los de seguridad (RF-4, RF-16).
- RNF-2: las pantallas del cliente se usan en un celular de 360 px sin desplazamiento horizontal.
- RNF-3: montos en pesos sin decimales y pesos en libras con coma (1,8 lb), como en la 004.

## Casos límite
- El cliente abre el enlace en otro celular → ve ese pedido y queda recordado también ahí.
- Enlace de un pedido cancelado → se ve el pedido con el motivo; ya no hay botones de respuesta.
- "Me sirve" cuando el coordinador ya cambió la fecha o canceló → se avisa "Este pedido cambió, revisa" y no se hace nada.
- "Prefiero otra fecha" a un día donde ya tiene pedido → no se ofrece.
- Dos clientes con el mismo celular recordado en un celular compartido → se recuerda el último enlace abierto.
- Pedidos viejos (antes de esta spec) → se les crea el enlace secreto al migrar.

## Fuera de alcance
- Caja de mensajes o chat dentro del pedido (P3 c, v2).
- WhatsApp automático al número del negocio (P5 b).
- Clave o PIN del cliente (P1 c).
- Que el cliente edite productos de un pedido ya hecho (lo cancela y repite).
- Pago en línea con Wompi.

## Criterios de finalización
- En Railway, sebastian hace un "Olvidé"; el coordinador propone otra fecha; desde el enlace del WhatsApp el cliente pulsa "Prefiero otra fecha", el coordinador propone de nuevo y el cliente pulsa "Me sirve": el pedido queda Confirmado y la línea de tiempo del admin muestra las respuestas del cliente; la campanita avisó.
- El cliente ve en el celular el peso real y el total final después de despachar.
- Entrar a /mis-pedidos en una ventana privada sin enlace no muestra nada.
- RNF-1 a RNF-3 cumplidos.

## Respuestas de la entrevista
- P1 · Entrar (sebastian, 2026-12-21): **b**, enlace secreto por WhatsApp y el celular recuerda la sesión.
- P2 · Qué ve (sebastian, 2026-12-21): **b**, paso, productos, peso real, total final, pago y línea de tiempo.
- P3 · Qué responde (sebastian, 2026-12-21): **b**, aceptar o no la fecha propuesta, cancelar hasta 1 día antes y repetir el pedido.
- P4 · Si no acepta (sebastian, 2026-12-21): **b**, escoge otra fecha válida y el coordinador vuelve a decidir.
- P5 · Aviso (sebastian, 2026-12-21): **a**, Tablero y campanita del admin.
- P6 · Orden con la 004: sin respuesta; se cierra la 004 con sus pruebas pendientes en Railway.
- Aprobación (sebastian, 2026-12-21): "Aprobada, Me sirve confirma solo".

## Dudas abiertas
- ~~RF-10: "Me sirve" confirma solo~~: aprobado por sebastian (2026-12-21).
- RF-2: recordar 60 días. Por confirmar.
