# STATUS — DRC Estudio

> Foto rápida para los agentes. El plan está en `ROADMAP.md` y el detalle técnico en `BLUEPRINT.md`.
> Última actualización: 2026-12-10 — **v0.9.0** en `main`. La cola de prompts está vacía.

---

## Estado general

| Campo | Valor |
|---|---|
| Versión actual | **v0.9.0** |
| Última completada | **v0.9.0** — Orden del tablero |
| En proceso | — |
| Próxima recomendada | **v0.10.0** — Conector Bejerman |
| Pendientes en cola | 0 |
| Rama de integración | `main` |

---

## Cola de prompts

No hay prompts en `pendientes/` ni en `en_proceso/`.

### Completadas

| Versión | Nombre | Fecha | Notas |
|---|---|---|---|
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
