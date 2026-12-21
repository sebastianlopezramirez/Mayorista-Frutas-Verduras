---
tipo: tareas
spec: "004"
estado: en_curso
actualizado: 2026-12-21
---
# Tareas — Spec 004 · Pasos del pedido
Cada tarea: test primero, `php artisan test` en verde, commit. Se trabaja **por bloques**, con un reporte por bloque.

**Bloque A · Base de los pasos**
- [x] T1. Migración `pasos_del_pedido` + `PedidoPaso` + `fillable`/`casts`. (RF-2, 6, 8–10) Hecho cuando: `ModeloPasosTest` en verde.
- [x] T2. `PasosPedidoService::cambiar` con la tabla de saltos permitidos + línea de tiempo; `cambiarEstado` queda solo para Cancelar. (RF-1, 2) Hecho cuando: `PasosPermitidosTest` en verde.

**Bloque B · Confirmar y "Olvidé"**
- [x] T3. Confirmar con cambio de fecha y franja válidas + WhatsApp listo. (RF-3, 4) Hecho cuando: `ConfirmarPedidoTest` en verde.
- [x] T4. Aceptar, Proponer otra fecha y Rechazar con motivo. (RF-5, 6, 7) Hecho cuando: `OlvideRespuestaTest` en verde.

**Bloque C · Peso real y despacho**
- [x] T5. `PesoRealService` (cero tolerancia, techo a la centena, tope). (RF-9, 10) Hecho cuando: `PesoRealServiceTest` en verde con los ejemplos del plan.
- [x] T6. Despachar: formulario de peso real, repartidor obligatorio, total final y WhatsApp. (RF-8, 11, 12) Hecho cuando: `DespacharPedidoTest` en verde.

**Bloque D · Repartidor**
- [x] T7. Entregado y cobrado (pago por el total final) y No se pudo entregar. (RF-13, 14, 15) Hecho cuando: `EntregarCobrarTest` en verde.
- [x] T8. Permisos: solo coordinador hace pasos; repartidor solo sus entregas. (RF-18) Hecho cuando: `PermisosPasosTest` en verde.

**Bloque E · Pantallas del coordinador**
- [x] T9. Tablero por días. (RF-16, RNF-2) Hecho cuando: `TableroTest` en verde.
- [x] T10. Filtros de la lista de pedidos. (RF-17) Hecho cuando: `FiltrosPedidosTest` en verde.

**Bloque F · Cierre**
- [ ] T11. Despliegue en Railway + prueba de sebastian (criterios de finalización) + `validacion.md` + nota de departamentos (Coordinador). Hecho cuando: sebastian lo ve funcionar.
