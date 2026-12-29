# STATUS — DRC Estudio

> Foto rápida para los agentes. El plan propuesto está en `ROADMAP.md`. El relevamiento está en `docs/ESTADO_ACTUAL.md`.
> Última actualización: 2026-12-29 — código de **v0.18.0** en `main` y en producción (`6c03fe1`). Tag `v0.18.0` pendiente. Roadmap corregido tras la revisión de Rodrigo.
> `BLUEPRINT.md` no existe. El detalle verificado está en `docs/ESTADO_ACTUAL.md`.

---

## Estado general

| Campo | Valor |
|---|---|
| Versión actual en `main` | **v0.18.0** (PR #2 mergeado el 2026-12-21). Último tag: **v0.17.0** |
| Última completada | **v0.18.0** — Conciliación bancaria |
| En proceso | Ninguna versión de producto. Roadmap nuevo **propuesto, pendiente de aprobación de Rodrigo** |
| Próxima recomendada | **v0.18.1** — Saldo inicial de caja y bloqueo de acceso web, si Rodrigo aprueba el plan |
| Pendientes en cola | 0 prompts de producto |
| Rama de integración | `main` (no hay `develop`; crearla es decisión de Rodrigo) |
| Producción | **v0.18.0** en `6c03fe1`. Describe: `v0.17.0-11-g6c03fe1`. Migración `bank_reconciliations` corrida. Landing de `main` no desplegada |
| Tests (2026-12-29, SQLite `:memory:`) | 139/139, 722 aserciones |

Merges en `main` que no cambian la versión de producto: PR #3 (marca del login) y PR #4 (landing estática).

---

## Cola de prompts

| Versión | Nombre | Archivo |
|---|---|---|
| — | — | No hay prompt pendiente aprobado |

`agent-bootstrap/prompts/en_proceso/v0.18.0-conciliacion-bancaria.md` sigue en `en_proceso` aunque el PR #2 ya está mergeado. Moverlo a `completados/` queda para cuando Rodrigo cierre el checklist de release.

### Completadas

| Versión | Nombre | Fecha | Notas |
|---|---|---|---|
| v0.18.0 | Conciliación bancaria | 2026-12-21 | PR #2 mergeado. El estudio empareja movimientos con cobranzas y pagos. Tag pendiente. |
| v0.17.0 | Conector Bejerman | 2026-12-12 | Misma regla que Tango. El mismo identificador no pisa la fila de Tango. |
| v0.16.0 | Conector Tango | 2026-12-12 | Un SELECT por dominio. La contraseña no se vuelve a mostrar. El Financiero ve esas filas. |
| v0.15.0 | Calendario de vencimientos | 2026-12-12 | El cliente ve las fechas de la terminación de su CUIT. El estudio las carga. |
| v0.14.0 | Caja a 13 semanas | 2026-12-12 | El tablero y el faltante existen. El módulo queda parcial: la apertura suma el warehouse y el sync trae 30 días. |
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
Lee docs/ESTADO_ACTUAL.md y ROADMAP.md. El plan espera aprobación de Rodrigo.
```

Producción, verificada el 2026-12-29: `6c03fe1`, `v0.17.0-11-g6c03fe1`, migraciones al día. Para repetir la lectura:

```bash
cd /var/www/drc-estudio
sudo -u deploy git log -1 --oneline
sudo -u deploy git describe --tags --always
sudo -u www-data php artisan migrate:status
```
