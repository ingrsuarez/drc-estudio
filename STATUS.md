# STATUS — DRC Estudio

> Foto rápida para los agentes. El plan está en `ROADMAP.md` y el detalle técnico en `BLUEPRINT.md`.
> Última actualización: 2026-12-20 — **v0.17.0** en `main`. **v0.18.0** Conciliación bancaria está en revisión. Esperando Reviewer, Diego y merge de Rodrigo.

---

## Estado general

| Campo | Valor |
|---|---|
| Versión actual | **v0.17.0** |
| Última completada | **v0.17.0** — Conector Bejerman |
| En proceso | **v0.18.0** — Conciliación bancaria (en revisión, PR pendiente) |
| Próxima recomendada | Esperar el merge de v0.18.0 |
| Pendientes en cola | 0 |
| Rama de integración | `main` (no hay `develop`; crearla es decisión de Rodrigo) |

---

## Cola de prompts

| Versión | Nombre | Archivo |
|---|---|---|

| v0.18.0 | Conciliación bancaria | `en_proceso/v0.18.0-conciliacion-bancaria.md` |

### Completadas

| Versión | Nombre | Fecha | Notas |
|---|---|---|---|
| v0.17.0 | Conector Bejerman | 2026-12-12 | Misma regla que Tango. El mismo identificador no pisa la fila de Tango. |
| v0.16.0 | Conector Tango | 2026-12-12 | Un SELECT por dominio. La contraseña no se vuelve a mostrar. El Financiero ve esas filas. |
| v0.15.0 | Calendario de vencimientos | 2026-12-12 | El cliente ve las fechas de la terminación de su CUIT. El estudio las carga. |
| v0.14.0 | Caja a 13 semanas | 2026-12-12 | El cliente ve el faltante cuando el saldo de las semanas queda en rojo. |
| v0.13.0 | Importación CSV | 2026-12-12 | El estudio carga un CSV. Si el archivo está mal, no se escribe ninguna fila. |
| v0.12.0 | Lectura del warehouse | 2026-12-12 | El estudio ve las filas de facturas, cobranzas, pagos y bancos. |
| v0.11.0 | Sync programado | 2026-12-12 | Labit activo se encola todos los días a las 06:00 de Argentina. |
| v0.10.0 | Usuarios del cliente | 2026-12-11 | El estudio crea el usuario. Ese usuario ve los tableros de su cliente. |
| v0.9.0 | Orden del tablero | 2026-12-10 | El propietario sube o baja bloques y gráficos. El cliente ve ese orden. |
| v0.8.0 | API de agentes | 2026-12-09 | El propietario crea un agente, le asigna permisos y le entrega un token. La API lee los tableros que ese permiso habilita. |
| v0.7.0 | Descarga PDF | 2026-12-09 | El mismo tablero en PDF: período, filtros, números y puntos de cada gráfico. |
| v0.6.0 | Filtros del tablero | 2026-12-08 | Contraparte, estado y cuenta. El cliente ve el resultado y la URL no lo cambia. |
| v0.5.0 | Gráficos del tablero | 2026-12-07 | Hasta seis gráficos por tablero. El cliente los ve y no los cambia. |
| v0.4.0 | El estudio arma el tablero | 2026-12-07 | Varios tableros por cliente, con período y bloques. El cliente los ve y no los edita. |
| v0.3.0 | Sync de la arquitectura Labit al warehouse | 2026-12-07 | Facturas, cobranzas, pagos y bancos de los últimos 30 días. El Financiero muestra el mes. |
| v0.2.0 | Conexiones del cliente | 2026-11-27 | Alta, prueba y sync encolado. La clave no se muestra. El warehouse sigue vacío. |
| v0.1.0 | Plataforma base | 2026-11-25 | Auth, clientes, entitlements, shell de tableros, warehouse y stub de Labit. El pull no persiste hechos. |

---

## Cómo retomar

```
Lee .agents/AgenteCEO/AGENTE_CEO.md y arrancá.
```
