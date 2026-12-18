---
tipo: constitucion
estado: aprobada
aprobado: 2026-12-18
---
# Constitución — Mayorista de frutas y verduras
Principios innegociables. Toda spec, plan y tarea debe cumplirlos. Perfil de stack 2 (SaaS Laravel).
1. **Stack**: Laravel 13 + PHP 8.3 + MySQL sobre CRM Delivery, con Blade y Bootstrap 5 que ya trae. Sin un segundo stack (nada de Node/React aparte). Las vistas de cliente y domiciliario son PWA dentro del mismo Laravel. Despliegue en Railway.
2. **La spec manda**: nada se implementa si no está en la spec activa. Si falta una decisión, se detiene y se pregunta.
3. **Separación**: la lógica de negocio va en `app/Services` (precios, pesos, pedidos, reclamos); los controladores solo reciben, llaman al servicio y responden. Permisos con roles de Spatie + Policies.
4. **Tests como puerta**: cada RF tiene al menos un feature test; `php artisan test` en verde antes de marcar una tarea. Prohibido avanzar con tests en rojo.
5. **Dinero y peso exactos**: precios y totales en COP como enteros, sin decimales. Pesos en gramos enteros (1 lb = 500 g, configurable). El servidor nunca cobra más del peso o las unidades pedidas.
6. **Cadena de comunicación**: cada actor (cliente, proveedor, domiciliario) solo ve sus propios datos y los del coordinador. Un cliente nunca ve datos de un proveedor ni al revés. Cada regla se prueba con un test de autorización.
7. **Seguridad**: secretos solo en `.env` / variables de Railway, nunca en git. Validación y CSRF en servidor. Los avisos de pago de Wompi se aceptan solo si su firma es válida.
8. **Idioma y país**: se sigue la convención de CRM Delivery (modelos y tablas en español: `Pedido`, `Cliente`); textos al usuario y documentación en español. Zona horaria `America/Bogota`, formato $12.500.
