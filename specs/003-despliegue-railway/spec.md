---
tipo: spec
spec: "003"
nombre: Despliegue en Railway
objetivo: "Que la app corra en Railway con su base MySQL y una dirección pública, para probar /pedir desde el celular y empezar el piloto"
fase: 5
fase_nombre: Implementar
estado: aprobada
actualizado: 2026-12-20
---
# Spec 003 · Despliegue en Railway
> Aprobada por sebastian el 2026-12-20 ("arranque"), después de ver los 4 pasos. Plan Hobby de Railway (ya lo tiene), dominio propio después.

## Requisitos
- RF-1: CUANDO se sube un commit a `main` en GitHub, Railway construirá y desplegará la app sola.
- RF-2: EL SISTEMA, detrás del proxy de Railway, generará enlaces y formularios con `https://`.
- RF-3: EN cada despliegue EL SISTEMA correrá las migraciones; los datos iniciales (roles, admin, configuración, categorías, zona, productos de ejemplo) solo cuando la variable `SEED_ON_START=true`.
- RF-4: Las fotos de productos y repartidores se guardarán en un volumen que no se borra al desplegar.
- RF-5: Producción con `APP_ENV=production`, `APP_DEBUG=false`, hora de Colombia y registros en la consola de Railway.
- RF-6: Las claves (clave del admin) las pone sebastian en Railway; nunca quedan en el repo ni en los mensajes.

## Criterio de cierre
- sebastian abre `https://<app>.up.railway.app/pedir` en su celular, hace un pedido completo y lo ve en el admin (criterio heredado de la spec 002, T15).

## Tareas
- [ ] T1. Repo listo: `trustProxies`, `start-container.sh` con `SEED_ON_START`, `ProduccionProxyTest`. (RF-2, RF-3)
- [ ] T2. Railway: proyecto, MySQL, servicio desde GitHub, volumen en `/app/storage/app/public`, variables y dominio. (RF-1, RF-4, RF-5)
- [ ] T3. sebastian pone `ADMIN_EMAIL` y `ADMIN_PASSWORD`; primer despliegue con datos iniciales; luego se quita `SEED_ON_START`. (RF-3, RF-6)
- [ ] T4. Prueba en el celular de sebastian. (criterio de cierre)
