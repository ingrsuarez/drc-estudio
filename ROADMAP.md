# ROADMAP — DRC Estudio

> Versiones planificadas, en progreso y completadas.
> Última actualización: 2026-11-30 — **v0.2.0** está en `main` (tag `v0.2.0`). En revisión: carpeta `.agents/` en la rama `chore/agentes-programador-workflow` ([PR #1](https://github.com/ingrsuarez/drc-estudio/pull/1)). La cola de prompts de producto sigue vacía.

---

## Convenciones

- **vX.0.0** — Major: cambio de arquitectura o el primer uso real por un cliente del estudio
- **v0.X.0** — Minor: feature o módulo
- **v0.0.X** — Patch: fix, mejora menor, documentación

La línea actual es **0.x**. `v1.0.0` queda para cuando un cliente del estudio use tableros con datos sincronizados de su ERP.

La rama de integración es `main`. La cola vive en `agent-bootstrap/prompts/`.

---

## Completadas

| Versión | Nombre | Fecha | Notas |
|---|---|---|---|
| v0.1.0 | Plataforma base | 2026-11-25 | Auth, roles, clientes, entitlements, shell de tableros, warehouse y contrato de conectores. El pull de Labit todavía no persiste hechos. |
| v0.2.0 | Conexiones del cliente | 2026-11-27 | El estudio carga la conexión, la prueba y encola el sync. La clave no se vuelve a mostrar. No trae datos al warehouse. |

---

## En progreso

| Versión | Nombre | Estado | Rama |
|---|---|---|---|
| — (docs) | Carpeta `.agents` y workflow de agentes | En revisión (PR a `main`, sin merge) | `chore/agentes-programador-workflow` |

---

## Planificado

El orden sigue las fases del producto: primero datos reales desde Labit, después el resto de los orígenes, al final la edición de tableros.

### Conectores y warehouse

| Versión | Nombre | Estado | Prompt | Notas |
|---|---|---|---|---|
| v0.3.0 | Sync Labit al warehouse | 📋 Planificada | — | `LabitConnector::pull` hoy devuelve vacío. Tiene que traer facturas, cobranzas, pagos y movimientos bancarios y hacer upsert por `client_id + source + external_id`. |
| v0.4.0 | Conector Bejerman | 📋 Planificada | — | Depende de v0.3.0. Mismo contrato `ErpConnector` y las mismas tablas `fact_*`. |
| v0.5.0 | Conector Tango | 📋 Planificada | — | Depende de v0.3.0. Puede ir en paralelo con v0.4.0 una vez que el upsert de Labit esté cerrado. |
| v0.6.0 | Conector ARCA | 📋 Planificada | — | Depende de v0.3.0. Alimenta `fact_tax_obligations` para el tablero Impuestos. |

### Tableros

| Versión | Nombre | Estado | Prompt | Notas |
|---|---|---|---|---|
| v0.7.0 | Editor de widgets | 📋 Planificada | — | Depende de v0.3.0. Hoy el layout sale de `dashboard_definitions.layout` y el render es fijo en `dashboards/show`. Esta versión permite override por cliente. |

---

## Backlog activo

No hay prompts en `agent-bootstrap/prompts/pendientes/`.

La próxima a definir es **v0.3.0 — Sync Labit al warehouse**.

---

## Áreas candidatas (sin versión)

- Programación del sync (cron o schedule) además del disparo manual
- Alta de usuarios del cliente desde el estudio (`users.manage` existe y no tiene pantalla)
- Filtro de período en el tablero financiero (hoy es el mes en curso)
- Más plantillas además de Financiero e Impuestos
- **A definir por Rodrigo:** ¿crear una rama `develop` de integración, o seguir integrando en `main`?
- **A definir por Rodrigo:** CI de GitHub Actions (hoy no hay `.github/`), `BLUEPRINT.md` (lo menciona STATUS y todavía no existe), paleta de marca, e iconografía.

---

## Progreso general

```
Completadas:    v0.1.0 y v0.2.0
Cola de prompts: vacía
Siguiente:      definir el prompt de v0.3.0, sync Labit al warehouse
```

---

> Este documento se actualiza al cerrar una versión o al terminar una sesión de planificación.
