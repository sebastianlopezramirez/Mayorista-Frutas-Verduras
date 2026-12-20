---
tipo: validacion
spec: "003"
estado: cerrada
actualizado: 2026-12-20
---
# Validación — Spec 003 · Despliegue en Railway
> TL;DR: app en línea en https://app-production-69730886.up.railway.app con MySQL, volumen de fotos y datos iniciales. sebastian probó `/pedir` en su celular de punta a punta ("confirmado fluye", 2026-12-20). **Veredicto: SÍ · spec cerrada.**

| RF | Evidencia | Resultado |
|---|---|---|
| RF-1 despliegue desde GitHub `main` | Servicio `app` conectado al repo; despliegues `f5bfd8c` y `38ef768` en SUCCESS | ✅ (el push de `38ef768` se lanzó a mano; vigilar el despliegue automático) |
| RF-2 https detrás del proxy | `ProduccionProxyTest::test_los_enlaces_usan_https_detras_del_proxy` | ✅ |
| RF-3 migraciones siempre, datos iniciales con `SEED_ON_START` | `ProduccionProxyTest` (script) + registros de Railway: 5 seeders DONE (20:51 UTC); variable de vuelta en `false` | ✅ |
| RF-4 fotos en volumen | Volumen `fotos` en `/app/storage/app/public` | ✅ |
| RF-5 producción | `APP_ENV=production`, `APP_DEBUG=false`, `America/Bogota`, `LOG_CHANNEL=stderr` | ✅ |
| RF-6 claves solo en Railway | `ADMIN_EMAIL`/`ADMIN_PASSWORD` puestas por sebastian; nada en el repo | ✅ |

## Criterio de cierre
- sebastian hizo un pedido completo desde su celular en `/pedir` y lo vio en el admin. ✅ (también cierra la T15 de la spec 002)

## Hallazgo en la prueba
- El menú del admin no abría en el celular → arreglado en `38ef768` con `MenuCelularTest`. 131 tests en verde.

## Pendiente
- Servidor en Ámsterdam (región por defecto de la cuenta); mover a EE. UU. Este si se nota lento.
- Dominio propio (después).
