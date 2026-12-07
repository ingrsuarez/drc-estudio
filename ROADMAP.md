# ROADMAP — DRC Estudio

> Versiones planificadas, en progreso y completadas.
> Última actualización: 2026-12-07 — **v0.4.0** en `main`. **v0.5.0** en cola.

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
| v0.3.0 | Sync de la arquitectura Labit al warehouse | 2026-12-07 | Cada cliente con arquitectura Labit sincroniza por su URL y su clave. El Financiero muestra el mes, incluido hoy. |
| v0.4.0 | El estudio arma el tablero | 2026-12-07 | Varios tableros por cliente. Período y bloques. El cliente los ve y no los edita. |

---

## En progreso

| Versión | Nombre | Estado | Rama |
|---|---|---|---|

---

## Planificado

El orden sigue las fases del producto: primero el armado de tableros, después los gráficos, y más adelante el resto de los orígenes.

### Tableros

| Versión | Nombre | Estado | Prompt | Notas |
|---|---|---|---|---|
| v0.5.0 | Gráficos del tablero | 📋 En cola | `agent-bootstrap/prompts/pendientes/v0.5.0-graficos-tablero.md` | Barras, líneas o torta. Medida y categoría sobre el período del tablero. |
| v0.6.0 | Filtros del tablero | 📋 Planificada | — | Depende de v0.4.0. Contraparte, estado y cuenta. El cliente no cambia el período por la URL. |
| v0.7.0 | Descarga PDF | 📋 Planificada | — | Depende de v0.4.0. El mismo tablero que se ve en pantalla. |

### Conectores y warehouse

| Versión | Nombre | Estado | Prompt | Notas |
|---|---|---|---|---|
| v0.8.0 | Conector Bejerman | 📋 Planificada | — | Mismo contrato `ErpConnector` y la misma escritura al warehouse. |
| v0.9.0 | Conector Tango | 📋 Planificada | — | Puede ir en paralelo con v0.8.0. |
| v0.10.0 | Conector ARCA | 📋 Planificada | — | Alimenta `fact_tax_obligations` para el tablero Impositivo. |

---

## Backlog activo

| Versión | Prompt | Estado |
|---|---|---|
| v0.5.0 | `agent-bootstrap/prompts/pendientes/v0.5.0-graficos-tablero.md` | En cola (2026-12-07) |

---

## Áreas candidatas (sin versión)

- Programación del sync (cron o schedule) además del disparo manual
- Alta de usuarios del cliente desde el estudio (`users.manage` existe y no tiene pantalla)
- Más plantillas además de Financiero e Impositivo

---

## Progreso general

```
Completadas:    v0.1.0 a v0.4.0
Cola de prompts: v0.5.0
Siguiente:      ejecutar v0.5.0, gráficos del tablero
```

---

> Este documento se actualiza al cerrar una versión o al terminar una sesión de planificación.
