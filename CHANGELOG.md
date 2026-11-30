# CHANGELOG — DRC Estudio

El formato sigue versiones con fecha. Cada entrada dice qué quedó disponible y qué hay que tener en cuenta para correrla.

---

## [En revisión] — 2026-11-30 — Carpeta `.agents` (workflow de agentes)

Esta entrada es documentación. **No es una versión de producto** y no cambia el tag `v0.2.0`.

### Added

- Carpeta `.agents/` completa, adaptada a DRC Estudio: reglas comunes, workflow del Programador, plantilla de prompts, CEO, PM, QA, Reviewer, Designer y skills de UI que sí aplican.
- El Programador toma prompts de `agent-bootstrap/prompts/pendientes/`, de a uno, reclama con rama publicada desde `main` y docs actualizados, y cierra con un PR abierto hacia `main`. No mergea, no crea tags, no despliega y no borra la rama.
- Queda anotado que este repo no tiene `develop` y que crearla es una decisión de Rodrigo.

### Changed (r2, 2026-11-30)

Respuesta a la revisión de Diego sobre `f351564`:

- Se sacó la skill `find-skills` (instalaba skills remotas fuera de `.agents/`).
- `web-design-guidelines` usa una copia local vendorizada de las reglas (MIT, Vercel Labs, commit `4ecfb9fb`), sin bajar instrucciones remotas.
- `REGLAS_AGENTES.md` e `inicio-sesion.md` prohíben que una skill instale software o ejecute instrucciones remotas, y que los cambios a `.agents/` entren solo por PR.
- El tag `vX.Y.Z` lo crea solo Rodrigo, también después del merge.
- El AgenteReviewer solo deja reviews Comment y no revisa trabajo propio.

### Notes

- Este cambio espera re-revisión de Diego (toca `.agents/`) y el merge de Rodrigo.
- No agrega CI. Este repo todavía no tiene `.github/`.

---

## [v0.2.0] — 2026-11-27 — Conexiones del cliente

### Added

- El estudio carga, edita y desactiva la conexión de cada cliente desde el padrón.
- Probar la conexión actualiza el estado sin tocar la fecha de última sincronización.
- Sincronizar encola el job solo si la conexión está activa.
- La API key se guarda cifrada. La pantalla no la vuelve a mostrar.

### Notes

- No hace falta migración ni seeder nuevo. El permiso `connections.manage` ya existía.
- El pull de Labit sigue vacío: los tableros no se llenan con esta versión.
- El alta pública sigue cerrada. El test de Breeze que esperaba `/register` ahora espera 404.

---

## [v0.1.0] — 2026-11-25 — Plataforma base

### Added

- Auth con Breeze (Livewire + Volt): login, recupero de clave, perfil y logout. El registro público queda cerrado.
- Roles `super_admin`, `analyst`, `client_admin` y `client_viewer`, con permisos de clientes, conexiones, entitlements y tableros.
- Padrón de clientes del estudio: listado, alta y edición.
- Plantillas de tablero Financiero e Impuestos, asignación por cliente y activación del entitlement.
- Panel de inicio distinto para el estudio y para el cliente.
- Ficha de tablero con KPIs del mes (ventas, cobranzas, pagos, neto bancario) y tabla de obligaciones.
- Warehouse `fact_invoices`, `fact_collections`, `fact_payments`, `fact_bank_movements` y `fact_tax_obligations`, con unicidad por cliente, origen e id externo.
- Contrato `ErpConnector`, `ConnectorManager` y `LabitConnector` (prueba de conexión; el pull todavía no trae datos).
- `SyncClientConnectionJob` para probar la conexión y recorrer las capabilities.

### Notes

- Arranque local: `composer install`, copiar `.env.example`, `php artisan key:generate`, `php artisan migrate --seed`, `npm install`, `npm run build`, `php artisan serve`.
- Local usa SQLite. Producción usa PostgreSQL y Redis: ver `docs/deploy-ubuntu-vps.md`.
- Los tableros leen el warehouse. Hasta que exista el sync de v0.3.0, los KPIs quedan en cero y la tabla de impuestos vacía.
- Password de los usuarios demo: `password`.

---

> La próxima entrada se agrega al mergear una versión de la cola, arriba de esta.
