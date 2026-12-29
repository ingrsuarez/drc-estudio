# Estado actual — DRC Estudio

> Relevamiento del 2026-12-29 contra `origin/main` (`19cb76c`).  
> Fuentes: código, migraciones, rutas, tests y historial de Git. La documentación previa no se tomó como prueba.  
> Este archivo no incluye datos fiscales de clientes.

---

## Resumen

En `main` el código de producto llega a **v0.18.0** (conciliación bancaria, PR #2 mergeado el 2026-12-21). Encima hay dos merges que no son versión de producto: la marca del login (PR #3) y la landing estática de CFO Patagonia (PR #4). El último tag publicado es **v0.17.0**. No hay tag `v0.18.0`.

`STATUS.md`, `ROADMAP.md` y `CHANGELOG.md` seguían diciendo que v0.18.0 estaba en revisión. Eso quedó desactualizado el mismo día del merge.

La versión que corre en producción está **sin verificar**. Los agentes no acceden al VPS.

Los tests, corridos el 2026-12-29 en este worktree contra SQLite en memoria (`phpunit.xml`: `DB_CONNECTION=sqlite`, `DB_DATABASE=:memory:`), dieron **139/139** y **722** aserciones. No se usó la base de `.env`.

Lo construido cubre login, tableros con PDF, caja a 13 semanas, calendario por terminación de CUIT, lectura de Tango y Bejerman, CSV y una conciliación banco–cobranza/pago. Falta el cierre mensual asistido, que es la primera prioridad del cliente. El resto de los 16 módulos está parcial o ausente.

La base SQLite local de desarrollo tiene un solo cliente, el de demostración (`demo-sa`), y filas de warehouse de origen `csv` y `labit`. Hay conexiones cargadas de `labit`, `tango`, `bejerman` y `csv`. No hay evidencia en el repo de un uso con datos reales de un cliente. `docs/Tablero/` no se abrió ni se describe acá.

**Decisión de Rodrigo (2026-12-29):** drc-estudio, en Laravel, es el sistema principal. La App 1 (Next.js y PostgreSQL) corre en la PC local del estudio y es secundaria. No se despliega, no se integra y no se copia su código. Los dos sistemas no comparten base ni usuarios.

---

## 1. Versión en `main` y documentación desactualizada

| Hecho verificado | Evidencia |
|---|---|
| `origin/main` = `19cb76c` | `Merge pull request #4` |
| v0.18.0 está en `main` | PR #2 mergeado; migración `database/migrations/2026_12_20_170000_create_bank_reconciliations_table.php`; ruta `admin.clients.reconciliation`; test `tests/Feature/Admin/BankReconciliationTest.php` |
| Último tag | `v0.17.0`. Tags existentes: `v0.2.0` y `v0.4.0` a `v0.17.0`. Faltan `v0.1.0`, `v0.3.0` y `v0.18.0` |
| Login con marca | PR #3 mergeado |
| Landing en `main` | PR #4 mergeado. Queda fuera de este roadmap de producto |

Desactualizado al 2026-12-29:

- `STATUS.md`: decía v0.17.0 en `main` y v0.18.0 en revisión (PR #2).
- `ROADMAP.md`: la misma foto; backlog vacío.
- `CHANGELOG.md`: `[v0.18.0] — en revisión` y «No está mergeado. No hay tag.» El merge ya ocurrió; el tag sigue sin crearse.
- `agent-bootstrap/prompts/en_proceso/v0.18.0-conciliacion-bancaria.md`: sigue en `en_proceso`.
- `README.md`: habla de conectar ARCA y de «vender tableros». El código no tiene conector ARCA (`ConnectorManager` lo deja comentado) y el sistema es de uso exclusivo del estudio.
- `BLUEPRINT.md`: `STATUS.md` lo nombra y el archivo no existe.
- `docs/deploy-ubuntu-vps.md`: el boceto de backup no define retención ni prueba de restauración.

---

## 2. Producción

**Sin verificar.**

Comando de solo lectura para que lo corra Rodrigo en el VPS, sin `migrate`, sin `seed` y sin reiniciar servicios:

```bash
cd /var/www/drc-estudio && git rev-parse --abbrev-ref HEAD && git log -1 --oneline && git describe --tags --always && php artisan migrate:status
```

---

## 3. Tests

| Campo | Valor |
|---|---|
| Comando | `php artisan test` en el worktree de `main` |
| Base | SQLite `:memory:` según `phpunit.xml` |
| Resultado | 139 tests, 139 passed, 722 assertions |
| Fecha | 2026-12-29 |
| Alcance | Datos ficticios de factories y seeders. Tango y Bejerman se prueban sin SQL Server real |

---

## 4. Uso real, ficticio y nunca usado

| Superficie | Qué se sabe |
|---|---|
| Tests automatizados | Solo datos ficticios |
| Base local de desarrollo | 1 cliente demo, warehouse chico `csv`/`labit`, conexiones de prueba. No se listan nombres, CUIT ni importes |
| Tango / Bejerman contra un ERP real | Sin verificar. Los tests mockean la base |
| Labit | El CHANGELOG de v0.3.0 dice que el API público todavía no publica `/api/v1/finance/*` |
| Tablero Impuestos | La tabla `fact_tax_obligations` existe y el tablero la lee. Ningún conector ni el CSV la llenan. En la base local el conteo es 0 |
| Producción | Sin verificar |
| Módulos 1, 7–12, 14 y 15 | Nunca usados: no están en el código |

---

## 5. Módulos pedidos

| # | Módulo | Estado | Evidencia |
|---|---|---|---|
| 1 | Cierre mensual asistido con Tango: checklist, días de cierre (meta: 5) y conciliación al mayor | **Falta** | No hay tabla, ruta ni test de cierre. v0.16.0 solo trae facturas, cobranzas, pagos y bancos. `WarehouseWriter` no tiene dominio de mayor |
| 2 | Flujo de caja a 13 semanas, con alerta de faltante | **Hecho** | `CashFlowForecast`, plantilla `caja`, `PUT admin.dashboards.cash`, `tests/Feature/Admin/CashFlowDashboardTest.php`. El saldo de apertura suma créditos menos débitos históricos del warehouse, no un saldo informado por el banco |
| 3 | Tablero de clientes con login y PDF | **Hecho** | Login Breeze, `/tableros/{dashboard}`, `/tableros/{dashboard}/pdf`, `tests/Feature/DashboardPdfTest.php`. El cliente ve solo su `client_id` |
| 4 | Calendario ARCA, DPR y Convenio por terminación de CUIT | **Hecho** | `tax_due_dates`, `/admin/vencimientos`, `/vencimientos`, `TaxDueCalendarTest`. Las fechas las carga el estudio. No hay scraping ni clave fiscal. No hay aviso automático |
| 5 | Conectores Tango (Delta 4, 5 y 6) y Bejerman, e importación CSV/Excel. Solo lectura | **Parcial** | Tango y Bejerman: un `SELECT` por dominio (`TangoQuery`, `BejermanConnector`). CSV sí (`CsvWarehouseImport`). Excel no. No hay consultas armadas por versión Delta. El sync programado solo encola Labit (`SyncScheduledConnections`) |
| 6 | Conciliación bancaria multibanco con extractos Excel, PDF u OFX | **Parcial** | v0.18.0 empareja movimientos ya cargados con cobranzas y pagos (`BankReconciliationService`). No importa extractos ni distingue bancos |
| 7 | Informes de gestión: balance, resultados por unidad o contrato, proyección 12–24 meses, nominal / constante / dólares | **Falta** | El Financiero muestra ventas, cobranzas, pagos y neto bancario del período (`DashboardMetricsService`) |
| 8 | Estados contables FACPCE con ajuste por inflación | **Falta** | Sin modelo, ruta ni test |
| 9 | Plan de cuentas estándar y mapeo contable-gestión por cliente | **Falta** | Sin tablas de cuentas |
| 10 | Cuentas corrientes, aging y carga masiva de comprobantes | **Falta** | Hay facturas en el warehouse y CSV de facturas. No hay saldo por tercero, aging ni lote de comprobantes |
| 11 | Impuestos por archivo: subdiario de IVA, retenciones y percepciones recuperables con alerta | **Falta** | El tablero Impuestos lee `fact_tax_obligations` vacía. El calendario de vencimientos es otro módulo |
| 12 | Sueldos y F.931 desde Aconpy: resumen, asiento y costo laboral solo por área | **Falta** | Sin importador. La regla de no mostrar sueldos individuales ya está escrita en el pedido |
| 13 | Indicadores y alertas | **Parcial** | Hay faltante de caja y listado de vencimientos. No hay semanas de caja como indicador, márgenes, equilibrio, presión fiscal, saldos a favor, vencimientos societarios, partidas sin conciliar como alerta ni semáforo |
| 14 | Pagos masivos: el estudio aprueba y el cliente libera en su homebanking. El sistema nunca paga | **Falta** | No hay lote de pagos. La regla de no escribir en el banco se cumple porque no hay integración de pagos |
| 15 | Centralización de documentación (mail, WhatsApp, papel, Drive) con conservación por 10 años | **Falta** | drc-estudio no guarda documentos de clientes |
| 16 | Roles por empresa, auditoría de accesos, doble factor y backup diario | **Parcial** | Hay roles `super_admin`, `analyst`, `client_admin`, `client_viewer` y `agent`. El usuario del cliente queda atado a un `client_id`. No hay cartera por analista, bitácora, 2FA ni backup operado desde la app. El deploy documenta un `pg_dump` diario sin retención |

Etapas posteriores, todavía **Falta**: factura electrónica, Libro IVA Digital, Mis Comprobantes, SIRCREB, carga de comprobantes por el cliente y aprobación de pagos por el cliente.

### Recuento

| Estado | Módulos |
|---|---|
| Hecho | 2, 3, 4 |
| Parcial | 5, 6, 13, 16 |
| Falta | 1, 7, 8, 9, 10, 11, 12, 14, 15 |
| Bloqueado por el cliente | Ninguno. Varios entregables dependen de datos que el cliente todavía no entregó (consultas Delta, extractos, padrones), y eso está anotado en el roadmap |

---

## 6. Separación de datos, deuda y seguridad

Lo que ya aísla:

- El usuario del cliente tiene `users.client_id`. `ClientDashboardController` responde 403 si el tablero es de otro cliente.
- Las rutas `/admin/*` exigen `super_admin` o `analyst`. El cliente recibe 403 en conciliación, importación, warehouse y alta de vencimientos.
- Las consultas del warehouse filtran `client_id`. Los tests de tablero, caja, CSV, Tango, Bejerman y conciliación cubren que A no vea filas de B.
- La config de conexión se guarda con `encrypted:array`. La pantalla no reimprime clave ni `SELECT`.
- Tango y Bejerman solo aceptan un `SELECT` con `:from` y `:to`.
- El registro público está cerrado (`routes/auth.php`).

Riesgos:

1. **`BelongsToClient` no aplica un scope global.** El aislamiento depende de que cada consulta recuerde `client_id`. Un olvido futuro mezcla clientes.
2. **Un analista ve a todos los clientes.** No hay cartera. App 1 sí asigna `clientIds`; en drc-estudio eso todavía no existe.
3. **`users.is_active` no se mira en el login web.** Solo el middleware de la API de agentes corta a un usuario inactivo. Hoy tampoco hay pantalla para desactivar un usuario del cliente.
4. **Un cliente `suspended` no pierde el acceso web a sus tableros.** `ClientDashboardController` no lee `clients.status`. La API de agentes sí exige cliente activo.
5. **`analyst` no tiene `users.manage` en el seeder**, y la ruta de usuarios del cliente solo mira el rol. El permiso y la ruta no dicen lo mismo.
6. **`bank_reconciliations.match_id` es único por tipo en toda la base**, no por cliente (`unique(['match_type', 'match_id'])`). El servicio sí filtra por cliente, pero el índice puede trabar el mismo id interno de otra empresa.
7. **La validación del `SELECT` es una lista de palabras.** La defensa real tiene que ser un usuario de SQL Server sin permiso de escritura. Eso no se puede verificar desde este repo.
8. **No hay 2FA, ni bitácora de accesos, ni bloqueo por usuario inactivo.**
9. **No hay CI.** Cada PR depende de tests locales.
10. **Backup:** hay un ejemplo de `pg_dump` en el deploy. No hay retención, copia fuera del VPS ni prueba de restore documentada como hecha.

Reglas que el código actual respeta: no guarda claves fiscales, no scrapea ARCA, no escribe en el ERP ni en el banco, y no muestra sueldos (porque todavía no importa sueldos).

---

## 7. App 1 frente a drc-estudio

Referencia funcional: `docs/HANDOFF_APP1_DESARROLLADOR_v05.md`. App 1 no se despliega, no se integra y no se copia. drc-estudio sigue con su propia base y sus propios usuarios.

| Función de App 1 | En drc-estudio | Qué hacer | Motivo |
|---|---|---|---|
| Encargos | No existe | No hace falta ahora | Es operación interna de papeles. El pedido del cliente es tablero, caja, cierre y vencimientos. App 1 puede seguir en la PC del estudio |
| Papeles de trabajo, revisiones y firmas | No existe | Sumar solo una firma liviana del cierre mensual. **Propuesto desde App 1** | El cierre necesita un «preparado / revisado». La matriz completa de papeles duplicaría App 1 |
| Ingesta de documentos (mail, WhatsApp, foto, audio) | No existe | Sumar dentro del módulo 15, de cero en Laravel. **Propuesto desde App 1** | El módulo 15 ya pide centralizar mail, WhatsApp, papel y Drive. Conviene bandeja, cliente asignado y archivo original, con 10 años de conservación |
| Doble factor | No existe | Sumar dentro del módulo 16, de cero en Laravel. El pedido del cliente ya lo incluye | Hace falta antes de datos reales. No se reutiliza el TOTP de App 1 |
| Bitácora de accesos | No existe | Sumar dentro del módulo 16. **Propuesto desde App 1** como detalle de la auditoría ya pedida | El módulo 16 pide auditoría. App 1 muestra el recorte útil: quién entró, cuándo y desde dónde |
| Permisos de agentes | Parcial: token, permisos de tablero y `client_id` opcional (`/admin/agents`, `/api/v1`) | Completar vencimiento y revocación. **Propuesto desde App 1** | drc-estudio ya lee tableros por API. Falta caducidad y corte inmediato |
| Cartera por usuario interno | No existe | Sumar dentro del módulo 16. **Propuesto desde App 1** | Hoy cualquier analista ve a todos los clientes |
| MCP, SSE, PWA, publicación hacia App 2 | No existe | No hace falta | No está en los 16 módulos. App 1 puede conservarlo en local |
| Usuarios y sesiones de App 1 | drc-estudio tiene los suyos | No compartir | Decisión de Rodrigo: bases y usuarios separados |

La App 1 sigue como herramienta local secundaria. Lo que se reconstruya entra al roadmap de Laravel, marcado como propuesta, y Rodrigo lo confirma con el cliente.

---

## 8. Preguntas abiertas

### Para Rodrigo

1. ¿Qué versión está hoy en el VPS? Correr el comando de la sección 2.
2. ¿Se crea el tag `v0.18.0` ahora que el PR #2 ya está en `main`?
3. ¿Cuántas empresas hay hoy en el estudio y cuántas se proyectan para el primer año de uso?
4. ¿Qué roles internos hacen falta además de propietario y analista? ¿Un analista debe ver solo su cartera?
5. ¿Cuánto tiempo se retienen los backups diarios y dónde queda la copia de restore?
6. ¿El analista puede crear usuarios del cliente? Hoy la ruta lo deja y el seeder no le da `users.manage`.
7. ¿Se aprueba este roadmap, incluida la firma liviana del cierre y la bandeja de documentos propuestas desde App 1?
8. ¿La landing mergeada en `main` se publica aparte, fuera de este sistema?

### Para el cliente

1. ¿Qué versión de Tango usa cada empresa (Delta 4, 5 o 6) y quién entrega el usuario de SQL Server de solo lectura y los `SELECT`?
2. ¿Qué empresas usan Bejerman y con qué alcance de lectura?
3. ¿Cuál es el formato de extracto de Macro, Galicia, Nación, Santander, BPN y de cada otro banco (Excel, PDF u OFX), con un archivo de ejemplo ficticio o anonimizado?
4. ¿Quién carga cada año las fechas de ARCA, DPR y Convenio por terminación de CUIT?
5. ¿Cuál es el plan de cuentas estándar del estudio y un ejemplo de mapeo de un cliente?
6. ¿Aconpy puede exportar el resumen y el F.931 sin detalle de personas, o hay que armar esa salida?
7. ¿Qué casillas de mail, números de WhatsApp y carpetas de Drive entran al módulo de documentación?
8. ¿La meta de 5 días de cierre corre desde el último día del mes o desde que llega la documentación?
9. ¿El cliente tiene que ver el checklist de cierre o solo el estudio?
10. ¿Hace falta el tablero Impuestos con obligaciones, o alcanza con el calendario de vencimientos hasta que existan los archivos de IVA?
