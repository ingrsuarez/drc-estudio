# ROADMAP — DRC Estudio

> Versiones planificadas, en progreso y completadas.
> Última actualización: 2026-12-10 — **v0.9.0** en `main`. La cola de prompts está vacía.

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
| v0.5.0 | Gráficos del tablero | 2026-12-07 | Barras, líneas o torta. Una medida y una categoría sobre el período del tablero. |
| v0.6.0 | Filtros del tablero | 2026-12-08 | Contraparte, estado y cuenta guardados en el tablero. La URL no cambia el período ni los filtros. |
| v0.7.0 | Descarga PDF | 2026-12-09 | El mismo tablero en PDF. Cada gráfico sale como tabla de etiqueta y valor. |
| v0.8.0 | API de agentes | 2026-12-09 | El propietario habilita un agente con token. Lee clientes y tableros según el permiso. No crea ni sincroniza. |
| v0.9.0 | Orden del tablero | 2026-12-10 | El propietario ordena bloques y gráficos. El cliente, el PDF y la API respetan ese orden. |

---

## En progreso

| Versión | Nombre | Estado | Rama |
|---|---|---|---|

---

## Planificado

El orden sigue las fases del producto: primero el armado de tableros, después los gráficos, y más adelante el resto de los orígenes.

### Conectores y warehouse

| Versión | Nombre | Estado | Prompt | Notas |
|---|---|---|---|---|
| v0.10.0 | Conector Bejerman | 📋 Planificada | — | Mismo contrato `ErpConnector` y la misma escritura al warehouse. |
| v0.11.0 | Conector Tango | 📋 Planificada | — | Puede ir en paralelo con v0.10.0. |
| v0.12.0 | Conector ARCA | 📋 Planificada | — | Alimenta `fact_tax_obligations` para el tablero Impositivo. |

---

## Backlog activo

No hay prompts en cola.

---

## Áreas candidatas (sin versión)

- Programación del sync (cron o schedule) además del disparo manual
- Alta de usuarios del cliente desde el estudio (`users.manage` existe y no tiene pantalla)
- Más plantillas además de Financiero e Impositivo

---

## Progreso general

```
Completadas:    v0.1.0 a v0.9.0
Cola de prompts: vacía
Siguiente:      definir v0.10.0, conector Bejerman
```

---

> Este documento se actualiza al cerrar una versión o al terminar una sesión de planificación.
