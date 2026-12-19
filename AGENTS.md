# AGENTS.md — Mayorista de frutas y verduras (Medellín)

## Metodología
- Manual SDD (solo lectura): `D:\obsidian\obsidian-central\SDD\Metodologia\SDD-PROYECTO-NUEVO.md`
- Proyecto en SDD desde: 2026-12-18 · Perfil de stack: 2 (SaaS Laravel)
- Forma de trabajar con sebastian: ENTENDER → PENSAR → ESCRIBIR → VERIFICAR, explicando el porqué (rol de mentor).

## Memoria de sesiones (Obsidian)
- Vault central: `D:\obsidian\obsidian-central` · Carpeta del proyecto: `Mayorista-Frutas-Verduras`
- Este repo vive DENTRO de esa carpeta: `Mayorista-Frutas-Verduras\software\crm-delivery` (decisión 2026-12-18). No hay puente `08_Repo`: el `SDD-dashboard` lee directo `software/crm-delivery/specs` y `/docs`.
- **Al iniciar sesión** ("Retomamos Mayorista-Frutas-Verduras"): lee solo `01_Ultima-Sesion.md` y la sección "Ahora" de `02_Pendientes.md`.
- **Al cerrar** ("Actualiza el Obsidian"): sigue los 7 pasos del protocolo de cierre de `SDD-PROYECTO-NUEVO.md`. No cambies la estructura del vault.
- Frontmatter obligatorio en cada `spec.md` (`tipo: spec`, `spec`, `nombre`, `objetivo`, `fase`, `fase_nombre`, `estado`, `etapa`, `entrega`, `rf`) y en `plan.md`/`tasks.md`/`validacion.md` (`tipo`, `spec`, `estado`). Actualizar `fase`/`estado` al cambiar de fase.

## Proyecto
App de pedidos programados de frutas, verduras y granos para hogares de Envigado (piloto), por peso o por unidad y en COP. El coordinador es el centro de la comunicación: cliente → coordinador → proveedor → coordinador → domiciliario → cliente. Base: CRM Delivery (Laravel 13, PHP 8.3, MySQL, Blade + Bootstrap 5, Spatie Permission, Sanctum). Hosting: Railway Hobby. Detalle en `docs/brief.md` y `docs/constitution.md`.

## Comandos (verificados el 2026-12-18 en Windows)
- Tests: `php artisan test` (SQLite en memoria; no necesita MySQL)
- Estilo: `.\vendor\bin\pint --test` (revisar) · `.\vendor\bin\pint` (corregir solo archivos tocados por la tarea)
- Migraciones: `php artisan migrate --pretend` (MySQL 8.4 local, BD `delivery_crm`; servicio `MySQL84` en modo manual: `Start-Service MySQL84` como admin si no conecta)
- Ejecutar: `php artisan serve --no-reload` (en este Windows con PHP de Herd, sin `--no-reload` falla con "Failed to listen … (reason: ?)"; si cambias `.env`, reinicia el servidor)
- Repo remoto (privado): https://github.com/sebastianlopezramirez/Mayorista-Frutas-Verduras · rama `main`
- Git: **siempre desde la terminal de Windows**, nunca desde la VM de Linux (deja `.git/index.lock`).

## Estilo y convenciones
- Nombres de modelos y tablas en español, como CRM Delivery (`Pedido`, `PedidoItem`, `Cliente`, `Zona`).
- Lógica de negocio en `app/Services`; controladores delgados; permisos con roles de Spatie + Policies.
- COP como enteros sin decimales; pesos en gramos enteros (1 lb = 500 g, configurable). Zona horaria `America/Bogota`.
- Textos al usuario y documentación en español.

## Reglas
- Lee `docs/constitution.md` y la spec activa antes de tocar código.
- Sigue `SDD-PROYECTO-NUEVO.md`: una tarea cada vez, tests primero, y PARA.
- No añadas dependencias ni cambies el esquema de datos sin actualizar antes spec y plan.
- No modifiques archivos de `specs/` salvo petición explícita.
- Nunca subas `.env` ni secretos. Revisa `bk_basededatos.sql` antes de publicar el repo.

## Al terminar cualquier tarea
- Ejecuta `php artisan test` y confirma que todo pasa. Marca la tarea en `tasks.md`.
