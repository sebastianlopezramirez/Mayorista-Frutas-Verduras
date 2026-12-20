---
tipo: plan
spec: "002"
estado: aprobado
actualizado: 2026-12-20
---
# Plan técnico — Spec 002 · El cliente pide desde el celular
Fuente: código real leído el 2026-12-20 (`pedidos` con `user_id` obligatorio y `fecha_programada`; `PedidoItem` con `cantidad`+`gramos`; `PrecioService`; `ClienteService::registrarORecuperar`; `Configuracion::obtener/establecer`; `ConfiguracionSeeder`; `PedidoController@store`).

## Estructura (archivos a crear o tocar)
| Pieza | Responsabilidad | RF |
|---|---|---|
| `database/migrations/2026_12_20_000001_pedido_cliente_celular.php` (nueva) | Columnas nuevas (ver Modelo de datos) | 7, 8, 13, 16, 19, 21 |
| `app/Services/CalendarioService.php` (nuevo) | Ciclo semanal: `fechasDisponibles(hoy)`, `esFechaValida(fecha, franja, hoy)`, `puedeCancelar(pedido, ahora)`, `diaDePedidos(hoy)` | 11, 12, 12b, 18 |
| `app/Services/PedidoClienteService.php` (nuevo) | Arma y guarda el pedido del cliente: valida productos/forma/cantidad, precio de hoy, total, un pedido por fecha, "Fuera de plazo"; `ultimoPedidoParaRepetir(cliente)` | 9, 10, 15, 16, 17, 20, 21 |
| `app/Services/PrecioService.php` | Sin cambios: el precio por unidad usa el mismo `precioCliente` | 7 |
| `app/Support/Mascara.php` (nuevo) | `direccion('Cra 41 # 40 Sur 15') → 'Cra 41 # ·· Sur ··'` y `primerNombre()` | 3, 5 |
| `app/Http/Controllers/Tienda/PedirController.php` (nuevo, público) | Pasos: celular → (datos si es nuevo / confirmar dirección) → catálogo → entrega y pago → resumen → confirmar → "Pedido recibido"; repetir; cancelar; "Olvidé" | 1–6, 8, 12b, 13–21 |
| `routes/web.php` | Grupo público `/pedir` (sin `auth`), con `throttle:10,1` en la búsqueda del celular | 1, RNF-3 |
| `resources/views/tienda/*.blade.php` (nuevas) + `layouts/tienda.blade.php` | Vistas móviles (Bootstrap 5 que ya trae, una columna, botones grandes), sin menú del admin | 1–21, RNF-2 |
| `ProductoController` + `productos/create|edit` | Campo "Precio por unidad (opcional)" | 7 |
| `ConfiguracionController` + vista | Sección "Ciclo de pedidos": días de pedido, días de entrega, anticipación, franjas, WhatsApp del negocio | 11, 16 |
| `ConfiguracionSeeder` | Valores de arranque del ciclo y `empresa_whatsapp = 3137921336` | 11, 16 |
| `pedidos/index` y `pedidos/show` (admin) | Etiqueta "Cliente · celular" y **"Fuera de plazo"** en rojo; mostrar franja, quién recibe, dónde dejarlo, comentarios | 13, 16, 21 |
| `repartidor_panel/detalle` | Mostrar franja, quién recibe y dónde dejarlo | 13 |
| `tests/Feature/Tienda/*Test.php` + `tests/Unit/CalendarioServiceTest.php` | Un test por RF, de fechas por cada día de la semana y de autorización | RNF-1 |

## Modelo de datos (con ejemplo)
- `productos.precio_unidad` unsignedInteger **nullable** (COP). Null = solo por libra.
- `pedido_items.forma` enum('libra','unidad') default 'libra'. Por libra: `cantidad` = libras (pasos) y `gramos` = cantidad × paso. Por unidad: `cantidad` = unidades y `gramos` = null. `precio_unitario` = precio por libra o por unidad, según la forma.
- `pedidos.user_id` → **nullable** (los pedidos del cliente no tienen operador).
- `pedidos.origen` enum('admin','cliente') default 'admin' · `pedidos.fuera_de_plazo` boolean default false.
- `pedidos.fecha_programada` (ya existe) = fecha de entrega · `pedidos.franja` varchar(20) nullable (p. ej. "08:00-12:00").
- `pedidos.quien_recibe` varchar(100), `pedidos.donde_dejar` varchar(150) nullable · comentarios → `notas` (ya existe).
- `clientes.frecuencia` enum('semanal','quincenal','mensual') nullable.
- `configuraciones` (tabla clave/valor que ya existe), grupo `ciclo`: `ciclo_dias_pedido` = "1,2,3,4,5,6" (ISO: 1 = lunes … 7 = domingo), `ciclo_dias_entrega` = "1,3,4,5,6,7", `ciclo_anticipacion_dias` = 2, `ciclo_franjas` = "08:00-12:00,14:00-18:00", `ciclo_hasta` = "lunes siguiente"; grupo `empresa`: `empresa_whatsapp` = 3137921336.
- Ejemplo: tomate $2.900/lb, $600/unidad. 2 lb + 3 unidades → ítem 1 (libra, cantidad 2, 1.000 g, $5.800) e ítem 2 (unidad, cantidad 3, $1.800). Domicilio Envigado $5.000 → total estimado **$12.600**.

## Flujo / algoritmos clave
```
fechasDisponibles(hoy):                       // hoy en America/Bogota
  si dia(hoy) ∉ dias_pedido → []              // domingo → RF-12b
  limite = próximo lunes estrictamente después de hoy        // "hasta el lunes siguiente"
  devuelve [d para d en hoy+anticipacion .. limite si dia(d) ∈ dias_entrega]
  // lun → mié..lun sig · mar → jue..lun · sáb → lun · dom → []

puedeCancelar(pedido, ahora) = estado ∉ {cancelado, entregado, en_camino}
                               y ahora < inicio del día(fecha_programada)

confirmar(cliente, items, fecha, franja, ...):
  si existe pedido no cancelado del cliente con esa fecha → error RF-20
  si no olvide y (fecha, franja) no es válida → 422 RF-12
  precio por ítem = forma == unidad ? producto.precio_unidad : producto.precio   // precios de HOY
  total = PrecioService::totalPedido(items, domicilio de la zona)
  crea Pedido(estado=pendiente, origen=cliente, fuera_de_plazo=olvide, user_id=null)

repetir(cliente): último pedido no cancelado → ítems con producto activo;
                  si forma=unidad y ya no hay precio_unidad → pasa a libra y avisa (RF-17)
```
Sesión: el celular validado se guarda en la sesión del navegador (`tienda.cliente_id`) para los pasos siguientes; nunca se pasa el id del cliente en la URL.

## Contratos (rutas públicas, sin login)
- `GET /pedir` → pantalla del celular · `POST /pedir/celular` (throttle 10/min) → 302 al paso siguiente; 422 si el celular es inválido.
- `GET|POST /pedir/datos` (cliente nuevo o cambio de dirección) · `GET /pedir/catalogo` · `POST /pedir/carrito`.
- `GET /pedir/entrega` (fechas y franjas válidas) · `POST /pedir/resumen` → 422 si fecha/franja inválida o ya hay pedido en esa fecha.
- `POST /pedir/confirmar` → 302 a `/pedir/recibido/{numero}` (solo visible para la misma sesión).
- `GET /pedir/repetir` · `GET /pedir/olvide` (mismo flujo con `olvide=1`).
- `GET /pedir/cancelar` (celular + número) · `POST /pedir/cancelar` → 302 con "Pedido cancelado" o "Para cambios escríbenos por WhatsApp".

## Decisiones técnicas
| Decisión | Alternativa descartada | Por qué | Impacto rendimiento | Cómo medirlo | Si falla |
|---|---|---|---|---|---|
| Flujo por pasos con formularios Blade + sesión | API + página en JavaScript (PWA completa) | Constitución 1 (un solo stack), menos código, funciona en cualquier celular | Bajo: páginas pequeñas | Test RNF-2 + prueba en el celular | Añadir JS solo en el carrito |
| Ciclo en `configuraciones` (clave/valor) | Tabla nueva de días y franjas | La tabla ya existe y el admin ya tiene pantalla de Configuración | Ninguno | Tests de `CalendarioService` | Tabla propia si crecen las reglas |
| `CalendarioService` puro (recibe `hoy`) | Calcular fechas en el controlador | Se prueba cada día de la semana sin depender del reloj | Ninguno | 7 tests, uno por día | — |
| `pedido_items.forma` + `precio_unidad` nullable | Producto duplicado "Tomate (unidad)" | Un solo producto, como pidió sebastian (P2) | Ninguno | Tests RF-8/RF-10 | — |
| `user_id` nullable + `origen` | Usuario "web" ficticio | No inventa usuarios; el admin ve de dónde vino | Ninguno | Test RF-16 | — |
| Cliente en sesión, no en la URL | `/pedir/cliente/{id}` | Constitución 6: nadie ve datos de otro cambiando la URL | Ninguno | Test de autorización RF-5 | — |
| `throttle:10,1` en la búsqueda del celular | Captcha | Ya viene con Laravel; sin servicios externos | Ninguno | Test RNF-3 | Captcha más adelante |

## Estrategia de verificación
- Feature tests por RF con SQLite en memoria; `Carbon::setTestNow()` para los días de la semana.
- Tests de autorización: con el celular de otro no se ve la dirección completa ni la cédula; `recibido/{numero}` de otra sesión → 404.
- `php artisan migrate --pretend` en MySQL local; `pint --test` en archivos tocados.
- Prueba manual final en el celular de sebastian (criterios de finalización).

## Riesgos
- **Cambiar `pedidos.user_id` a nullable** en MySQL necesita `->change()`; se prueba con `migrate --pretend` y en una copia antes de producción.
- **Precios que cambian el martes:** un pedido del lunes guarda el precio de ese momento (lo que vio el cliente); el coordinador lo revisa al confirmar.
- **Trampas conocidas:** "@cop" en comentarios Blade rompe la vista; no editar con `Set-Content` de PowerShell 5.

## Trazabilidad RF → pieza
RF-1..5 `PedirController` + `Mascara` + `ClienteService` · RF-6..10 catálogo, `precio_unidad`, `forma`, `PedidoClienteService` · RF-11..12b `CalendarioService` + Configuración · RF-13 columnas de entrega + vistas admin/repartidor · RF-14..16 resumen, confirmar, recibido · RF-17 repetir · RF-18 `puedeCancelar` · RF-19 `clientes.frecuencia` · RF-20 un pedido por fecha · RF-21 "Olvidé" + `fuera_de_plazo`.
