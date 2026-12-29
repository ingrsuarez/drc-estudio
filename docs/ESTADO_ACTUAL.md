# Estado actual — DRC Estudio

> Relevamiento del 2026-12-29 contra `origin/main` (`19cb76c`), corregido el mismo día.  
> Fuentes: código, migraciones, rutas, tests y historial de Git. La documentación previa no se tomó como prueba.  
> Este archivo no incluye datos fiscales de clientes.

---

## Resumen

En `main` el código de producto llega a **v0.18.0** (conciliación bancaria, PR #2 mergeado el 2026-12-21). Encima hay dos merges que no son versión de producto: la marca del login (PR #3) y la landing estática de CFO Patagonia (PR #4). El último tag publicado es **v0.17.0**. No hay tag `v0.18.0`.

`STATUS.md`, `ROADMAP.md` y `CHANGELOG.md` seguían diciendo que v0.18.0 estaba en revisión. Eso quedó desactualizado el mismo día del merge.

En producción corre el código de **v0.18.0**: commit `6c03fe1` (merge del PR #2). `git describe` da `v0.17.0-11-g6c03fe1`. La migración `bank_reconciliations` está corrida. `main` va dos commits adelante, solo con la landing (PR #4), que queda fuera de este sistema. El login con marca (PR #3) ya está dentro de `6c03fe1`.

Los tests, corridos el 2026-12-29 en este worktree contra SQLite en memoria (`phpunit.xml`: `DB_CONNECTION=sqlite`, `DB_DATABASE=:memory:`), dieron **139/139** y **722** aserciones. No se usó la base de `.env`.

Lo construido cubre login, tableros con PDF, una caja a 13 semanas, calendario por terminación de CUIT, lectura de Tango y Bejerman, CSV y una conciliación banco–cobranza/pago. La caja queda **parcial**: la apertura suma créditos menos débitos del warehouse y el sync solo trae 30 días. Falta el cierre mensual asistido. El resto de los 16 módulos está parcial o ausente.

La base SQLite local de desarrollo tiene un solo cliente, el de demostración (`demo-sa`), y filas de warehouse de origen `csv` y `labit`. Hay conexiones cargadas de `labit`, `tango`, `bejerman` y `csv`. No hay evidencia en el repo de un uso con datos reales de un cliente. `docs/Tablero/` no se abrió ni se describe acá.

**Decisión de Rodrigo (2026-12-29):** drc-estudio, en Laravel, es el sistema principal. La App 1 (Next.js y PostgreSQL) corre en la PC local del estudio y es secundaria. No se despliega, no se integra y no se copia su código. Los dos sistemas no comparten base ni usuarios.

**Landing:** va aparte y queda fuera de este sistema.

---

## 1. Versión en `main` y documentación desactualizada

| Hecho verificado | Evidencia |
|---|---|
| `origin/main` = `19cb76c` | `Merge pull request #4` |
| v0.18.0 está en `main` | PR #2 mergeado; migración `database/migrations/2026_12_20_170000_create_bank_reconciliations_table.php`; ruta `admin.clients.reconciliation`; test `tests/Feature/Admin/BankReconciliationTest.php` |
| Último tag | `v0.17.0`. Tags existentes: `v0.2.0` y `v0.4.0` a `v0.17.0`. Faltan `v0.1.0`, `v0.3.0` y `v0.18.0` |
| Login con marca | PR #3 mergeado |
| Landing en `main` | PR #4 mergeado. Queda fuera de este sistema |

Desactualizado al 2026-12-29:

- `STATUS.md` y `ROADMAP.md` de `main`: decían v0.17.0 y v0.18.0 en revisión. Esta propuesta los corrige.
- `CHANGELOG.md`: `[v0.18.0] — en revisión` y «No está mergeado. No hay tag.» El merge ya ocurrió; el tag sigue sin crearse.
- `agent-bootstrap/prompts/en_proceso/v0.18.0-conciliacion-bancaria.md`: sigue en `en_proceso`.
- `README.md`: habla de conectar ARCA y de «vender tableros». El código no tiene conector ARCA (`ConnectorManager` lo deja comentado) y el sistema es de uso exclusivo del estudio.
- `BLUEPRINT.md`: no existe.
- `docs/deploy-ubuntu-vps.md`: el boceto de backup no define retención ni prueba de restauración.

---

## 2. Producción

Verificado el 2026-12-29 con la salida de solo lectura que corrió Rodrigo.

| Campo | Valor |
|---|---|
| Commit | `6c03fe1` — `Merge pull request #2 from ingrsuarez/feature/v0.18.0-conciliacion-bancaria` |
| Describe | `v0.17.0-11-g6c03fe1` (11 commits después del tag `v0.17.0`; no hay tag `v0.18.0`) |
| Código de producto | v0.18.0, conciliación bancaria |
| También incluido | PR #3, marca del login (`c55eb40` es ancestro de `6c03fe1`) |
| No desplegado | PR #4, landing (`57d3e91` no es ancestro de `6c03fe1`). `main` = `19cb76c` |
| Migraciones | Las 13 del repo figuran `Ran`, incluida `2026_12_20_170000_create_bank_reconciliations_table` en el batch 3 |

El primer intento falló por `dubious ownership`. El comando que sí sirvió:

```bash
cd /var/www/drc-estudio
sudo -u deploy git log -1 --oneline
sudo -u deploy git describe --tags --always
sudo -u www-data php artisan migrate:status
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
| Caja a 13 semanas | El tablero y la alerta existen. La apertura no usa un saldo informado: `CashFlowForecast::opening()` suma el warehouse |
| Tablero Impuestos | La tabla `fact_tax_obligations` existe y el tablero la lee. Ningún conector ni el CSV la llenan. En la base local el conteo es 0 |
| Producción | Código y esquema de v0.18.0 (`6c03fe1`). Esta verificación no mira si hay clientes reales cargados |
| Módulos 1, 7–12, 14 y 15 | Nunca usados: no están en el código |

---

## 5. Módulos pedidos

| # | Módulo | Estado | Evidencia |
|---|---|---|---|
| 1 | Cierre mensual asistido con Tango: checklist, días de cierre (meta: 5) y conciliación al mayor | **Falta** | No hay tabla, ruta ni test de cierre. v0.16.0 solo trae facturas, cobranzas, pagos y bancos. `WarehouseWriter` no tiene dominio de mayor |
| 2 | Flujo de caja a 13 semanas, con alerta de faltante | **Parcial** | El tablero, las 13 semanas y «Faltante de caja» existen (`CashFlowForecast`, `PUT admin.dashboards.cash`, `CashFlowDashboardTest`). `opening()` suma créditos menos débitos de `fact_bank_movements` anteriores al lunes. `SyncClientConnectionJob` pide solo 30 días (`now()->subDays(30)`). Sin un saldo previo por cuenta, la apertura y la alerta pueden ser incorrectas. Si falta ese saldo, hoy la pantalla no avisa |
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
| 13 | Indicadores y alertas | **Parcial** | Hay faltante de caja y listado de vencimientos. El faltante hereda el problema de apertura del módulo 2. No hay semanas de caja como indicador, márgenes, equilibrio, presión fiscal, saldos a favor, vencimientos societarios, partidas sin conciliar como alerta ni semáforo |
| 14 | Pagos masivos: el estudio aprueba y el cliente libera en su homebanking. El sistema nunca paga | **Falta** | No hay lote de pagos. La regla de no escribir en el banco se cumple porque no hay integración de pagos |
| 15 | Centralización de documentación (mail, WhatsApp, papel, Drive) con conservación por 10 años | **Falta** | drc-estudio no guarda documentos de clientes |
| 16 | Roles por empresa, auditoría de accesos, doble factor y backup diario | **Parcial** | Hay roles `super_admin`, `analyst`, `client_admin`, `client_viewer` y `agent`. El usuario del cliente queda atado a un `client_id`. No hay cartera por analista, bitácora, 2FA ni backup operado desde la app. El deploy documenta un `pg_dump` diario sin retención |

Etapas posteriores, todavía **Falta**: factura electrónica, Libro IVA Digital, Mis Comprobantes, SIRCREB, carga de comprobantes por el cliente y aprobación de pagos por el cliente.

### Recuento

| Estado | Módulos |
|---|---|
| Hecho | 3, 4 |
| Parcial | 2, 5, 6, 13, 16 |
| Falta | 1, 7, 8, 9, 10, 11, 12, 14, 15 |
| Bloqueado por el cliente | Ninguno. Varios entregables dependen de datos que el cliente todavía no entregó (consultas Delta, extractos, padrones, cantidad de empresas), y eso está anotado en el roadmap |

---

## 6. Separación de datos, deuda y seguridad

Lo que ya aísla:

- El usuario del cliente tiene `users.client_id`. `ClientDashboardController` responde 403 si el tablero es de otro cliente.
- Las rutas `/admin/*` exigen `super_admin` o `analyst`. El cliente recibe 403 en conciliación, importación, warehouse y alta de vencimientos.
- Las consultas del warehouse filtran `client_id`. Los tests de tablero, caja, CSV, Tango, Bejerman y conciliación cubren que A no vea filas de B.
- La config de conexión se guarda con `encrypted:array`. La pantalla no reimprime clave ni `SELECT`.
- Tango y Bejerman solo aceptan un `SELECT` con `:from` y `:to`.
- El registro público está cerrado (`routes/auth.php`).
- `fact_collections.id` y `fact_payments.id` son autoincrementales y únicos en toda la tabla. `bank_reconciliations.match_id` apunta a ese `id`. Un mismo `match_id` no puede pertenecer a dos clientes. El servicio además exige que la cobranza o el pago sea del mismo `client_id` (`BankReconciliationService::reconcile`). No hay un caso en el que el único `unique(['match_type', 'match_id'])` trabe a otra empresa.

Riesgos:

1. **`BelongsToClient` no aplica un scope global.** El aislamiento depende de que cada consulta recuerde `client_id`. Un olvido futuro mezcla clientes. La propuesta de v0.19.0 está en `ROADMAP.md`.
2. **Un analista ve a todos los clientes.** No hay cartera.
3. **`users.is_active` no se mira en el login web ni en las rutas `auth`.** Solo el middleware de la API de agentes corta a un usuario inactivo. Una sesión ya abierta sigue viendo tablero y PDF. Hoy tampoco hay pantalla para desactivar un usuario del cliente.
4. **Un cliente `suspended` no pierde el acceso web a sus tableros ni al PDF.** `ClientDashboardController` y `HomeDashboardController` no leen `clients.status`. La API de agentes sí exige cliente activo.
5. **`analyst` no tiene `users.manage` en el seeder**, y `/admin/clients/{client}/users` solo mira el rol `super_admin|analyst`. El permiso y la ruta no dicen lo mismo. `client_admin` tiene `users.manage` y igual recibe 403 en esa ruta, porque no es usuario del estudio.
6. **La validación del `SELECT` es una lista de palabras.** La defensa real tiene que ser un usuario de SQL Server sin permiso de escritura. Eso no se puede verificar desde este repo.
7. **No hay 2FA ni bitácora de accesos.**
8. **No hay CI.** Cada PR depende de tests locales.
9. **Backup:** hay un ejemplo de `pg_dump` en el deploy. No hay retención, copia fuera del VPS ni prueba de restore documentada como hecha.
10. **Caja:** la apertura y la alerta de faltante pueden mentir mientras no exista un saldo inicial por cuenta.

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

1. ¿Se crea el tag `v0.18.0`? El código ya está en `main` y en producción (`6c03fe1`); el tag no.
2. ¿Se despliega a producción solo el producto, dejando la landing fuera, cuando `main` avance?
3. ¿Qué roles internos hacen falta además de propietario y analista? ¿Un analista debe ver solo su cartera?
4. ¿Cuánto tiempo se retienen los backups diarios y dónde queda la copia de restore?
5. En v0.18.1, ¿el analista sigue creando usuarios del cliente? Hoy la ruta lo deja y el seeder no le da `users.manage`. La propuesta es exigir `users.manage` y dárselo solo a `super_admin`, salvo que indiques lo contrario.
6. ¿Se aprueba este roadmap, incluida la firma liviana del cierre y la bandeja de documentos propuestas desde App 1?

La landing va aparte y queda fuera de este sistema.

### Para el cliente

1. ¿Cuántas empresas atiende hoy el estudio y cuántas se proyectan para el primer año de uso?
2. ¿Qué versión de Tango usa cada empresa (Delta 4, 5 o 6) y quién entrega el usuario de SQL Server de solo lectura y los `SELECT`?
3. ¿Qué empresas usan Bejerman y con qué alcance de lectura?
4. ¿Cuál es el formato de extracto de Macro, Galicia, Nación, Santander, BPN y de cada otro banco (Excel, PDF u OFX), con un archivo de ejemplo ficticio o anonimizado?
5. ¿Quién carga cada año las fechas de ARCA, DPR y Convenio por terminación de CUIT?
6. ¿Cuál es el plan de cuentas estándar del estudio y un ejemplo de mapeo de un cliente?
7. ¿Aconpy puede exportar el resumen y el F.931 sin detalle de personas, o hay que armar esa salida?
8. ¿Qué casillas de mail, números de WhatsApp y carpetas de Drive entran al módulo de documentación?
9. ¿La meta de 5 días de cierre corre desde el último día del mes o desde que llega la documentación?
10. ¿El cliente tiene que ver el checklist de cierre o solo el estudio?
11. ¿Hace falta el tablero Impuestos con obligaciones, o alcanza con el calendario de vencimientos hasta que existan los archivos de IVA?
12. Para cada cuenta bancaria del piloto, ¿cuál es el saldo inicial, a qué fecha, y quién lo informa?
