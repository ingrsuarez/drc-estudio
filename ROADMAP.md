# ROADMAP — DRC Estudio

> Versiones planificadas, en progreso y completadas.
> Última actualización: 2026-12-11 — **v0.10.0** en `main`. La cola sigue en v0.11.0.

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
| v0.10.0 | Usuarios del cliente | 2026-12-11 | El estudio crea `client_admin` o `client_viewer`. Ese usuario ve los tableros de su cliente. |

---

## En progreso

| Versión | Nombre | Estado | Rama |
|---|---|---|---|

---

## Planificado

La primera versión que pidió el cliente es: cierre mensual con Tango en solo lectura, caja a 13 semanas, tablero del cliente con login y PDF, y calendario de vencimientos por CUIT. El tablero y el PDF ya están. No hay conexión a ARCA ni claves fiscales.

### Estudio, datos y tableros

| Versión | Nombre | Estado | Prompt | Notas |
|---|---|---|---|---|
| v0.11.0 | Sync programado | 📋 Lista | `pendientes/v0.11.0-sync-programado.md` | Labit activo, todos los días a las 06:00 de Argentina. El botón sigue. |
| v0.12.0 | Lectura del warehouse | 📋 Lista | `pendientes/v0.12.0-lectura-warehouse.md` | El estudio ve facturas, cobranzas, pagos y bancos, fila por fila. |
| v0.13.0 | Importación CSV | 📋 Lista | `pendientes/v0.13.0-importacion-csv.md` | El estudio carga la exportación del ERP. No se escribe en la base del cliente. |
| v0.14.0 | Caja a 13 semanas | 📋 Lista | `pendientes/v0.14.0-caja-13-semanas.md` | El saldo sale de los bancos. El estudio carga lo esperado. El cliente ve el faltante y el PDF. |
| v0.15.0 | Calendario de vencimientos | 📋 Lista | `pendientes/v0.15.0-calendario-vencimientos.md` | ARCA, rentas y Convenio, por terminación de CUIT. El estudio carga las fechas. |

### Conectores de solo lectura

| Versión | Nombre | Estado | Prompt | Notas |
|---|---|---|---|---|
| v0.16.0 | Conector Tango | 📋 Lista | `pendientes/v0.16.0-conector-tango.md` | Un `SELECT` por dominio, usuario de lectura. El Financiero muestra el mes. |
| v0.17.0 | Conector Bejerman | 📋 Lista | `pendientes/v0.17.0-conector-bejerman.md` | La misma regla que Tango. El CSV sigue sirviendo para quien exporta Excel. |

---

## Backlog activo

| Versión | Nombre | Prompt |
|---|---|---|
| v0.11.0 | Sync programado | `agent-bootstrap/prompts/pendientes/v0.11.0-sync-programado.md` |
| v0.12.0 | Lectura del warehouse | `agent-bootstrap/prompts/pendientes/v0.12.0-lectura-warehouse.md` |
| v0.13.0 | Importación CSV | `agent-bootstrap/prompts/pendientes/v0.13.0-importacion-csv.md` |
| v0.14.0 | Caja a 13 semanas | `agent-bootstrap/prompts/pendientes/v0.14.0-caja-13-semanas.md` |
| v0.15.0 | Calendario de vencimientos | `agent-bootstrap/prompts/pendientes/v0.15.0-calendario-vencimientos.md` |
| v0.16.0 | Conector Tango | `agent-bootstrap/prompts/pendientes/v0.16.0-conector-tango.md` |
| v0.17.0 | Conector Bejerman | `agent-bootstrap/prompts/pendientes/v0.17.0-conector-bejerman.md` |

---

## Áreas candidatas (sin versión)

- Sueldos: importar el resumen y el F.931, conciliar el asiento y mostrar el costo por área. Sin datos de personas. Aconpy sigue liquidando.
- Archivos de IVA, percepciones y retenciones, sin claves fiscales.
- Auditoría de accesos, doble factor y retención de documentos.
- La web pública (blog, diagnóstico, WhatsApp) no es este sistema. El prototipo ya existe aparte.

---

## Progreso general

```
Completadas:    v0.1.0 a v0.10.0
Cola de prompts: v0.11.0 a v0.17.0
Siguiente:      ejecutar v0.11.0, sync programado
```

---

> Este documento se actualiza al cerrar una versión o al terminar una sesión de planificación.
