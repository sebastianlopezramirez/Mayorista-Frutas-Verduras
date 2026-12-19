---
tipo: plan
spec: "001"
estado: aprobado
actualizado: 2026-12-19
---
# Plan técnico — Spec 001 · Adaptar CRM Delivery a Colombia
Fuente: código real leído el 2026-12-19 (migraciones 2024_01_01_*, `ClienteController`, `PedidoController`, `PagoController`, `ComprobanteController`, `NotificacionService`, `ConfiguracionSeeder`, 21 vistas con "S/").

## Estructura (archivos a crear o tocar)
| Pieza | Responsabilidad | RF |
|---|---|---|
| `database/migrations/2026_12_19_000001_adaptar_colombia.php` (nueva) | Dinero `decimal` → entero sin signo; métodos de pago; `clientes.cedula`, `telefono` único, ciudad Envigado; `productos.paso_gramos`, `productos.es_ejemplo`; `pedido_items.gramos` | 2, 5, 7, 11, 15, 16 |
| `config/app.php` + `.env.example` | `timezone` = `env('APP_TIMEZONE','America/Bogota')` | 3 |
| `app/Providers/AppServiceProvider.php` | Directiva Blade `@cop($valor)` → `$12.500` | 1 |
| 21 vistas en `resources/views/**` (74 apariciones) | Cambiar `S/ {{ number_format(x, 2) }}` por `@cop(x)`; quitar RUC/DNI/Yape/Plin/boleta | 1, 4 |
| `app/Services/PrecioService.php` (nuevo) | `precioCliente(int)`: techo a la centena; `totalPedido(items, domicilio)`: suma exacta | 13, 14 |
| `app/Services/ClienteService.php` (nuevo) | `registrarORecuperar(datos)`: si el celular existe, devuelve ese cliente | 16 |
| `app/Http/Controllers/ClienteController.php` | Validación: celular `^3\d{9}$`, cédula opcional `^\d{6,10}$`; usa `ClienteService` y avisa "Ya tienes cuenta con este celular" | 7, 8, 9, 16 |
| `app/Http/Controllers/PedidoController.php` | `tipo_pago in:efectivo,transferencia,wompi`; `items.*.cantidad` entero ≥ 1 (= número de pasos); guarda `gramos`; usa `PrecioService` | 5, 6, 11, 12, 14 |
| `app/Http/Controllers/PagoController.php` | `metodo in:efectivo,transferencia,wompi` | 5, 6 |
| `ComprobanteController` + `comprobantes/boleta.blade.php` → `comprobantes/pedido.blade.php`; `ticket.blade.php` | "Comprobante de pedido" sin RUC/IGV; botón "Compartir por WhatsApp" | 4, 10 |
| `app/Services/NotificacionService.php` | `linkWhatsapp`: código de país 57 (hoy asume Perú, 51) | 10 |
| `database/seeders/*` | `DatabaseSeeder` carga solo: roles, configuración Colombia, admin (correo y clave desde `.env`), categorías Frutas/Verduras/Granos, zona Envigado, 10 productos `es_ejemplo`. Se quitan del arranque clientes, pedidos, cupones y repartidores de Perú | 15 |
| `ProductoController@borrarEjemplos` + botón en `productos/index` | Borra en una acción los productos `es_ejemplo` sin pedidos | 15 |
| `tests/Feature/ExampleTest.php` | Esperar redirección al login (302) | criterio de finalización |

## Modelo de datos (con ejemplo)
- Dinero (`productos.precio`, `precio_delivery`; `pedidos.subtotal`, `costo_delivery`, `descuento`, `total`; `pedido_items.precio_unitario`, `subtotal`; `pagos.monto`, `vuelto`; `zonas.costo_delivery`, `monto_minimo_pedido`; `cupones.monto_minimo`, `descuento_maximo`) → `unsignedInteger` (COP). `cupones.valor` se queda decimal porque puede ser un porcentaje.
- `productos.precio` = **precio por paso** (por libra). `productos.paso_gramos` int, default 500.
- `pedido_items.cantidad` = número de pasos (sigue entero) · `pedido_items.gramos` = cantidad × paso_gramos.
- `clientes.cedula` varchar(10) nullable · `clientes.telefono` único · `clientes.ciudad` default 'Envigado'.
- `pagos.metodo` y `pedidos.tipo_pago`: enum('efectivo','transferencia','wompi'). Datos viejos: yape/plin → transferencia; tarjeta/otro → efectivo.
- Ejemplo: tomate $2.900/lb, paso 500 g. Pedido de 2 lb → `cantidad=2`, `gramos=1000`, `subtotal=5800`. Domicilio $5.000 → `total=10800` → se muestra `$10.800`.

## Flujo / algoritmos clave
```
precioCliente(p) = ceil(p / 100) * 100          // 2873 → 2900; 2900 → 2900; 40 → 100
totalPedido = Σ(precio_unitario × cantidad) + costo_delivery − descuento   // sin redondeo extra
registrarORecuperar(d): c = Cliente::where(telefono = d.telefono)->first()
                        si c → return (c, "Ya tienes cuenta con este celular")
                        si no → crear cliente con d
```

## Contratos
- `POST /clientes` → 302 a la ficha del cliente (nuevo o existente) con mensaje flash; 422 si celular o cédula inválidos.
- `POST /pedidos` → 422 si `tipo_pago` no está en la lista o `cantidad` < 1.
- `POST /pagos` → 422 si `metodo` no está en la lista.
- `POST /productos/ejemplos/borrar` (solo rol admin) → 302 con "N productos de ejemplo borrados".

## Decisiones técnicas
| Decisión | Alternativa descartada | Por qué | Impacto rendimiento | Cómo medirlo | Si falla |
|---|---|---|---|---|---|
| Dinero como entero sin signo | Mantener `decimal(10,2)` y formatear | Constitución 5: COP sin decimales en el dato, no solo en pantalla | Ninguno | Test RNF-3 | Volver a decimal con `->change()` |
| `cantidad` = pasos + columna `gramos` | Guardar todo en gramos en `cantidad` | El código del CRM (subtotales, vistas, repartidor) sigue funcionando sin reescribirse | Ninguno | Tests de pedido | Migrar `cantidad` a gramos en una spec futura |
| Directiva `@cop()` | Cambiar `number_format` en cada vista | Un solo lugar para el formato | Ninguno | Test de la directiva | Helper PHP global |
| Admin desde `.env` | Admin fijo en el seeder | Constitución 7: nada de claves en git | — | Revisar seeder | — |

## Estrategia de verificación
- Feature tests por RF (`php artisan test`), con SQLite en memoria.
- Test que recorre `resources/views` y falla si encuentra los términos de RF-4 (RNF-2).
- Prueba manual del criterio de finalización: `php artisan migrate:fresh --seed` en MySQL local y un pedido de 2 lb de tomate pagado en efectivo.

## Trazabilidad
| RF | Pieza | Test previsto |
|---|---|---|
| RF-1 | Directiva `@cop` + vistas | `MonedaTest::formatea_cop_sin_decimales` |
| RF-2 | Migración dinero entero | `MonedaTest::guarda_enteros` |
| RF-3 | `config/app.php` | `HoraTest::pedido_a_las_2330_queda_en_fecha_colombia` |
| RF-4 | Vistas + comprobantes | `SinTerminosPeruTest` |
| RF-5 | Pago/Pedido controllers + enum | `PagoMetodoTest::acepta_tres_metodos` |
| RF-6 | Validación de método | `PagoMetodoTest::rechaza_yape` |
| RF-7 | `ClienteController` | `ClienteRegistroTest::cedula_opcional` |
| RF-8 | Validación celular | `ClienteRegistroTest::rechaza_celular_invalido` |
| RF-9 | Validación cédula | `ClienteRegistroTest::rechaza_cedula_invalida` |
| RF-10 | Comprobante + `linkWhatsapp` 57 | `ComprobanteTest::muestra_titulo_y_link_57` |
| RF-11 | `paso_gramos` + `gramos` | `PedidoCantidadTest::dos_libras_son_1000_gramos` |
| RF-12 | Validación cantidad | `PedidoCantidadTest::rechaza_cero` |
| RF-13 | `PrecioService::precioCliente` | `PrecioServiceTest` (2873, 2900, 40) |
| RF-14 | `PrecioService::totalPedido` | `PrecioServiceTest::total_exacto` |
| RF-15 | Seeders + borrar ejemplos | `DatosInicialesTest` |
| RF-16 | `ClienteService` | `ClienteRegistroTest::celular_repetido_recupera_cliente` |
