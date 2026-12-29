# ROADMAP — DRC Estudio

> **Propuesta, pendiente de aprobación de Rodrigo.**  
> Relevamiento del 2026-12-29 contra `origin/main` (`19cb76c`), corregido el mismo día. El detalle del estado está en `docs/ESTADO_ACTUAL.md`.  
> No hay fechas. El orden sigue la revisión de Rodrigo: primero caja y acceso, después cierre y mayor.

---

## Convenciones

- **vX.0.0** — Major: cambio de arquitectura o el primer uso real por un cliente del estudio
- **v0.X.0** — Minor: feature o módulo
- **v0.0.X** — Patch: fix, mejora menor, documentación

La línea actual es **0.x**. `v1.0.0` queda para cuando un cliente del estudio use tableros con datos sincronizados de su ERP.

La rama de integración es `main`. La cola vive en `agent-bootstrap/prompts/`.

Reglas que este plan no puede romper:

- El sistema es de uso exclusivo del estudio y cada cliente ve solo lo suyo.
- No se guardan claves fiscales ni se hace scraping de ARCA.
- Nunca se escribe en el ERP ni en el banco del cliente.
- No se muestran sueldos individuales.
- drc-estudio (Laravel) es el sistema principal. App 1 queda en la PC local del estudio, sin base ni usuarios compartidos.
- La landing va aparte y queda fuera de este sistema.

---

## Completadas

| Versión | Nombre | Fecha | Notas |
|---|---|---|---|
| v0.1.0 | Plataforma base | 2026-11-25 | Auth, roles, clientes, entitlements, shell de tableros, warehouse y contrato de conectores. El pull de Labit todavía no persiste hechos. Tag no publicado. |
| v0.2.0 | Conexiones del cliente | 2026-11-27 | El estudio carga la conexión, la prueba y encola el sync. La clave no se vuelve a mostrar. |
| v0.3.0 | Sync de la arquitectura Labit al warehouse | 2026-12-07 | Facturas, cobranzas, pagos y bancos de los últimos 30 días. Tag no publicado. |
| v0.4.0 | El estudio arma el tablero | 2026-12-07 | Varios tableros por cliente. Período y bloques. El cliente los ve y no los edita. |
| v0.5.0 | Gráficos del tablero | 2026-12-07 | Barras, líneas o torta. |
| v0.6.0 | Filtros del tablero | 2026-12-08 | Contraparte, estado y cuenta. |
| v0.7.0 | Descarga PDF | 2026-12-09 | El mismo tablero en PDF. |
| v0.8.0 | API de agentes | 2026-12-09 | Token de lectura según permiso. |
| v0.9.0 | Orden del tablero | 2026-12-10 | El propietario ordena bloques y gráficos. |
| v0.10.0 | Usuarios del cliente | 2026-12-11 | `client_admin` o `client_viewer` ven los tableros de su cliente. |
| v0.11.0 | Sync programado | 2026-12-12 | Labit activo se encola a las 06:00 de Argentina. |
| v0.12.0 | Lectura del warehouse | 2026-12-12 | El estudio ve facturas, cobranzas, pagos y bancos. |
| v0.13.0 | Importación CSV | 2026-12-12 | CSV de esos cuatro dominios. Excel no entra. |
| v0.14.0 | Caja a 13 semanas | 2026-12-12 | El tablero y el faltante existen. Módulo 2: **Parcial**. La apertura suma el warehouse y el sync trae 30 días. |
| v0.15.0 | Calendario de vencimientos | 2026-12-12 | El cliente ve las fechas de su terminación de CUIT. Módulo 4: Hecho. Las fechas las carga el estudio. |
| v0.16.0 | Conector Tango | 2026-12-12 | Un SELECT por dominio. No hay checklist de cierre. |
| v0.17.0 | Conector Bejerman | 2026-12-12 | La misma regla que Tango. Último tag publicado. |
| v0.18.0 | Conciliación bancaria | 2026-12-21 | PR #2 mergeado a `main`. Empareja movimientos del warehouse con cobranzas y pagos. Tag pendiente. Módulo 6: Parcial. |

Merges posteriores que no son versión de producto: PR #3 (marca del login, 2026-12-21) y PR #4 (landing estática, 2026-12-28).

---

## En progreso

Nada de producto. Esta propuesta espera aprobación.

---

## Módulos ya cubiertos (sin versión nueva de producto)

| Módulo | Estado | Qué queda anotado |
|---|---|---|
| 3. Tablero con login y PDF | Hecho | El Financiero sigue siendo el tablero del cliente. v0.18.1 corta el acceso si el usuario está inactivo o el cliente está suspendido. |
| 4. Calendario por CUIT | Hecho | Falta que el estudio cargue el calendario oficial de cada año. Eso es dato, no desarrollo. |

El módulo 2 queda **Parcial** hasta v0.18.1.

---

## Orden propuesto

1. **v0.18.1** — Saldo inicial de caja, bloqueo web de usuarios inactivos y clientes suspendidos, y coherencia de `users.manage`.
2. **v0.19.0** — Doble factor, bitácora, cartera por analista, tokens de agentes, backup con restore probado y scope de `BelongsToClient`.
3. **v0.20.0** — Checklist y días de cierre.
4. **v0.21.0** — Mayor y conciliación al mayor.

Después siguen conectores, bancos, impuestos, gestión y el resto.

---

## v0.18.1 — Saldo inicial de caja y bloqueo de acceso web

**Módulos:** 2 y 16 (parche). **Esfuerzo:** mediano. **Riesgo:** medio.

**Objetivo.** Que la caja a 13 semanas parta de un saldo cargado por el estudio, y que un usuario inactivo o un cliente suspendido no vea tablero ni PDF, tampoco con la sesión ya abierta.

**Problema.** `CashFlowForecast::opening()` suma créditos menos débitos del warehouse. `SyncClientConnectionJob` trae solo 30 días. Sin saldo previo, la apertura y «Faltante de caja» pueden ser incorrectas, y la pantalla no lo avisa. El login web no mira `users.is_active`. Un cliente `suspended` sigue abriendo `/tableros/{dashboard}` y el PDF. La ruta de usuarios del cliente no exige `users.manage`.

**Qué se reutiliza.** Plantilla `caja`, `cash_flow_entries`, `fact_bank_movements`, roles, `users.is_active`, `clients.status`.

**Primera entrega.**

- Tabla de saldo inicial por cliente y cuenta: fecha e importe, cargados por el estudio.
- La apertura de la semana en curso es la suma, por cada cuenta, del saldo inicial más créditos menos débitos con `moved_on` posterior a esa fecha y anterior al lunes en curso.
- Si falta el saldo de alguna cuenta que ya tiene movimientos, o el cliente no tiene ningún saldo cargado, el tablero y el PDF muestran un aviso y no presentan la alerta de faltante como si el número fuera cierto.
- Un middleware de las rutas `auth` cierra la sesión de un usuario con `is_active = false` y lo manda al login. Lo mismo si es usuario de un cliente `suspended`.
- El login rechaza esas dos situaciones.
- `/admin/clients/{client}/users` exige `users.manage`. El seeder deja ese permiso en `super_admin`. `analyst` recibe 403, salvo que Rodrigo pida lo contrario. `client_admin` sigue sin entrar a `/admin`.

**Afuera.** 2FA, bitácora, cartera, extractos bancarios, ampliar la ventana de 30 días del sync.

**Base.** `cash_opening_balances`: `client_id`, `account_name`, `as_of`, `amount`. Único por cliente y cuenta.

**Pantallas.** En la edición del tablero de caja, carga de saldo por cuenta. El tablero y el PDF muestran el aviso si falta el saldo.

**Permisos.** Carga de saldo: `super_admin` y `analyst`. Usuarios del cliente: `users.manage`.

**Dependencias.** El estudio informa, por cada cuenta del piloto, fecha e importe. Rodrigo confirma si el analista conserva el alta de usuarios.

**Datos del cliente.** Saldo inicial, fecha y nombre de cada cuenta.

**Aceptación.**

1. Con saldo inicial 1.000,00 al día anterior al lunes y un crédito posterior de 100,00, la apertura es 1.100,00.
2. Un movimiento anterior a la fecha del saldo no se vuelve a sumar.
3. Sin saldo cargado, el cliente ve el aviso y no ve «Faltante de caja» como alerta válida.
4. El saldo de la cuenta A no entra en el cálculo del cliente B.
5. Un usuario inactivo no entra. Si ya tenía sesión, `/tableros/{id}` y `/tableros/{id}/pdf` lo mandan al login.
6. Un usuario de un cliente suspendido no abre tablero ni PDF, tampoco con la sesión ya abierta.
7. Un `analyst` sin `users.manage` recibe 403 en el listado y en el alta de usuarios del cliente. El `super_admin` sigue pudiendo crearlos.
8. El cliente A sigue sin ver el tablero del cliente B.

**Tests.** Feature de apertura con saldo, movimiento previo ignorado, aviso por saldo faltante, aislamiento entre dos clientes, login inactivo, sesión abierta de inactivo, cliente suspendido en tablero y PDF, 403 del analista en usuarios.

**Versión.** v0.18.1

---

## v0.19.0 — Acceso, cartera, agentes, backup y filtro por cliente

**Módulo:** 16. **Esfuerzo:** grande. **Riesgo:** alto.

**Objetivo.** Endurecer el acceso antes de datos reales y hacer que una consulta de un usuario del cliente no pueda olvidar `client_id`.

**Problema.** No hay 2FA, ni bitácora, ni cartera. El token de agente no vence. El backup no tiene restore probado. `BelongsToClient` solo ofrece `scopeForClient`; no filtra solo.

**Qué se reutiliza.** Login Breeze, roles Spatie, API de agentes, `docs/deploy-ubuntu-vps.md`, el bloqueo de v0.18.1.

**Primera entrega.**

- TOTP para usuarios del estudio. Códigos de recupero hasheados. Diseño nuevo en Laravel.
- Bitácora de login exitoso y fallido: usuario, fecha, IP. Solo el propietario la lee.
- Tabla de cartera: un analista ve y opera solo sus clientes. El propietario ve todos.
- El token de agente vence y se puede revocar. Un token vencido o revocado recibe 401.
- Procedimiento de backup diario, retención y prueba de restore, ejecutado por Rodrigo en el VPS. Esta versión no corre el backup sola.
- `BelongsToClient` registra un scope global. Si el usuario autenticado es del cliente, toda consulta de ese modelo agrega `where client_id = users.client_id`. En jobs, consola y sync no hay usuario de cliente: el job sigue filtrando a mano por la conexión. El estudio no queda atrapado por el scope; las pantallas de admin siguen eligiendo el cliente. Un `withoutGlobalScope` queda prohibido en controladores del cliente.

**Propuesto desde App 1.** TOTP, bitácora, cartera y caducidad de agentes. No se copia código ni se comparte `TOTP_KEY_HEX`.

**Afuera.** 2FA obligatorio para el cliente, hasta que Rodrigo lo pida. Encargos y papeles de App 1.

**Base.** Columnas TOTP en `users`. Tablas `access_logs` y `analyst_clients`. `personal_access_tokens` ya tiene `expires_at` en Sanctum; hay que usarlo y poder revocar.

**Pantallas.** Desafío 2FA, alta de 2FA, listado de accesos, cartera del analista, revocar token.

**Permisos.** Bitácora y cartera: `super_admin`. 2FA: cada usuario del estudio sobre su cuenta.

**Dependencias.** v0.18.1. Rodrigo define retención del backup y si la copia vive fuera del VPS.

**Aceptación.**

1. Sin el código TOTP no hay sesión de estudio.
2. Un login queda en la bitácora. El cliente no la lee.
3. Un analista no abre un cliente fuera de su cartera.
4. Un token vencido o revocado recibe 401.
5. Rodrigo deja anotado un restore de prueba.
6. Con dos empresas, una consulta de `FactInvoice`, `FactCollection`, `FactPayment`, `FactBankMovement` o `CashFlowEntry` hecha como usuario del cliente A no devuelve filas de B, aunque el test omita `where client_id`.
7. El mismo test, como usuario del cliente B, no ve filas de A.
8. Un job de sync del cliente A no escribe filas en B.

**Tests.** TOTP, bitácora, cartera, token vencido, token revocado, y un Feature de separación que autentica al usuario de A, consulta cada modelo con `BelongsToClient` sin filtro explícito y afirma que no aparecen ids de B.

**Versión.** v0.19.0

---

## v0.20.0 — Checklist de cierre y días de cierre

**Módulo:** 1 (primera entrega). **Esfuerzo:** mediano. **Riesgo:** medio.

**Objetivo.** Que el estudio abra el mes de un cliente, tilde un checklist y vea cuántos días lleva el cierre contra la meta de 5.

**Problema.** Hoy el cierre vive fuera del sistema. Nadie ve qué falta ni si el mes se pasó de plazo.

**Qué se reutiliza.** Clientes, roles de estudio, warehouse, conciliación v0.18.0, calendario, caja con saldo inicial de v0.18.1, cartera de v0.19.0.

**Primera entrega.** Un cierre por cliente y mes. Checklist fijo: datos del mes cargados, bancos conciliados, vencimientos del mes revisados, caja con saldo inicial y semanas cargadas, observaciones. Fecha de inicio, fecha de cierre y días transcurridos. Semáforo si supera 5 días. El cliente no entra.

**Afuera.** Mayor, asientos, firma, PDF del cierre, aviso por mail.

**Base.** Tabla `month_closes` (`client_id`, `period`, `started_on`, `closed_on`, `status`) y `month_close_items` (clave, hecho, nota). Único por cliente y período.

**Pantallas.** Listado de cierres del estudio y ficha del mes con el checklist.

**Permisos.** `super_admin` y `analyst`, respetando la cartera.

**Dependencias.** v0.18.1 y v0.19.0. Rodrigo confirma si los 5 días corren desde fin de mes o desde que llega la documentación, y si el cliente ve el estado.

**Datos del cliente.** Ninguno extra.

**Aceptación.** El estudio crea el cierre, tilda ítems y ve los días. El día 6 sin cerrar muestra atraso. El cliente A no ve el cierre de B. Un usuario de cliente recibe 403. Un analista no abre el cierre de un cliente fuera de su cartera.

**Tests.** Feature de alta, tilde, atraso, aislamiento entre clientes, 403 y cartera.

**Versión.** v0.20.0

---

## v0.21.0 — Mayor y conciliación al mayor

**Módulo:** 1 (segunda entrega) y base de los módulos 7 y 9. **Esfuerzo:** grande. **Riesgo:** alto.

**Objetivo.** Traer el mayor del mes en solo lectura y marcar qué cuentas cierran contra el warehouse y contra los bancos conciliados.

**Problema.** El checklist de v0.20.0 no puede afirmar que el mes cierra si nadie mira el mayor.

**Qué se reutiliza.** Conexión Tango/Bejerman, validación de `SELECT`, CSV, conciliación bancaria, cierre de v0.20.0, saldo inicial de caja.

**Primera entrega.** Importar saldos y movimientos de mayor por CSV, y un `SELECT` opcional de mayor con la misma regla de solo lectura. Pantalla de conciliación al mayor: saldo de la cuenta, total del warehouse o del banco, diferencia. El ítem «mayor conciliado» del checklist se tilda cuando no quedan diferencias abiertas.

**Afuera.** Plan de cuentas estándar, mapeo de gestión, asientos de ajuste, escritura en Tango, consultas fijas por Delta 4/5/6.

**Base.** `fact_ledger_entries` (`client_id`, `source`, `external_id`, `account_code`, `account_name`, `moved_on`, `debit`, `credit`) y `ledger_reconciliations`. El modelo usa `BelongsToClient` con el scope de v0.19.0.

**Pantallas.** Importar mayor. Conciliar mayor del mes, dentro del cierre.

**Permisos.** Solo estudio, con cartera.

**Dependencias.** v0.20.0. Un CSV de mayor de ejemplo. Si hay Tango, el `SELECT` de mayor aprobado.

**Datos del cliente.** Exportación de mayor o consulta de lectura. Códigos de cuenta tal como salen del ERP.

**Aceptación.** Un mayor ficticio entra al cliente correcto. Una diferencia queda a la vista. El mismo archivo de otro cliente no se mezcla. Un `INSERT` no se guarda. No se escribe en el ERP.

**Tests.** Importación, aislamiento, rechazo de escritura, diferencia visible, tilde del checklist.

**Versión.** v0.21.0

### v0.21.1 — Firma liviana del cierre

**Origen:** propuesto desde App 1. No es un pedido confirmado del cliente.

**Objetivo.** Dejar asentado quién preparó y quién revisó el cierre, con fecha.

**Qué se reutiliza.** Cierre de v0.20.0 y mayor de v0.21.0.

**Primera entrega.** Estados `abierto`, `preparado`, `revisado`. Un analista marca preparado. El propietario marca revisado. Queda usuario y fecha. No hay matriz de papeles de trabajo.

**Afuera.** Encargos, papeles, firmas de App 1, reapertura con motivo (puede ir después).

**Esfuerzo:** chico. **Riesgo:** bajo. **Versión:** v0.21.1, solo si Rodrigo y el cliente la confirman.

---

## v0.22.0 — Consultas Tango por versión Delta y sync de Tango/Bejerman

**Módulo:** 5. **Esfuerzo:** mediano. **Riesgo:** alto.

**Objetivo.** Dejar de pegar el `SELECT` a ciegas cuando el cliente ya aprobó la consulta de su Delta, y sincronizar Tango y Bejerman de noche igual que Labit.

**Qué se reutiliza.** `TangoConnector`, `BejermanConnector`, `TangoQuery`, job de sync, ventana de 30 días.

**Primera entrega.** Campo de versión (`delta4`, `delta5`, `delta6`, `bejerman`) en la conexión. Plantillas de `SELECT` guardadas por el estudio, una por versión y dominio, siempre de solo lectura. El sync programado encola también Tango y Bejerman activos. Excel sigue afuera.

**Afuera.** Adivinar tablas. Escribir en el ERP. Importar Excel (va en v0.22.1). Ampliar la ventana de 30 días: la caja ya no depende de esa historia, porque parte del saldo inicial de v0.18.1.

**Dependencias.** v0.19.0. Que el cliente diga la versión de cada empresa y entregue o apruebe las consultas. Sin eso, esta versión queda esperando el dato y el `SELECT` manual sigue vigente.

**Datos del cliente.** Versión de Tango, usuario de lectura, consultas aprobadas.

**Aceptación.** Una plantilla Delta 5 carga los cuatro dominios. Un `SELECT` con escritura se rechaza. El cron encola Tango activo. Bejerman no pisa filas de Tango.

**Tests.** Plantilla, rechazo, schedule, aislamiento.

**Versión.** v0.22.0

### v0.22.1 — Importación Excel

**Módulo:** 5. **Esfuerzo:** chico. **Riesgo:** bajo.

El estudio sube un `.xlsx` con las mismas columnas del CSV. Si el archivo está mal, no se escribe ninguna fila. El mayor sigue entrando por CSV de v0.21.0.

---

## v0.23.0 — Extractos bancarios

**Módulo:** 6. **Esfuerzo:** grande. **Riesgo:** alto.

**Objetivo.** Cargar el extracto del banco y dejar los movimientos en el warehouse para la conciliación que ya existe.

**Qué se reutiliza.** `fact_bank_movements`, CSV de bancos, `BankReconciliationService`, cuentas del saldo inicial de v0.18.1.

**Primera entrega.** Importar OFX y un Excel con mapeo de columnas por banco. Un parser por banco, empezando por los que el cliente entregue primero. PDF queda para una entrega siguiente, banco por banco.

**Afuera.** Conexión al homebanking. Cualquier pago. Inventar un formato único. No se cambia el único de `bank_reconciliations`: `match_id` ya es único por tabla de hechos.

**Base.** Completar `bank_accounts` si v0.18.1 todavía no dejó `bank_code`. Tabla `statement_imports`.

**Pantallas.** Cuentas del cliente. Subir extracto. Ver filas importadas.

**Permisos.** Solo estudio, con cartera.

**Dependencias.** v0.18.1 y v0.19.0. Un archivo de ejemplo por banco. Sin ese archivo, ese banco no se promete.

**Datos del cliente.** Formato de Macro, Galicia, Nación, Santander, BPN y otros.

**Aceptación.** Un OFX ficticio carga débitos y créditos en el cliente correcto. Un archivo de otro cliente no se mezcla. La conciliación v0.18.0 ve esos movimientos. El sistema no llama al banco.

**Tests.** OFX, Excel mapeado, archivo inválido, aislamiento, 403 del cliente.

**Versión.** v0.23.0, y un patch por cada banco PDF cuando exista el ejemplo.

---

## v0.24.0 — Plan de cuentas y mapeo

**Módulo:** 9. **Esfuerzo:** mediano. **Riesgo:** medio.

**Objetivo.** Tener un plan estándar del estudio y, por cliente, el mapa entre la cuenta del ERP y esa cuenta estándar.

**Qué se reutiliza.** Mayor de v0.21.0.

**Primera entrega.** ABM del plan estándar. Mapeo por cliente. El mayor importado muestra la cuenta estándar cuando el mapa existe, y «sin mapear» cuando falta.

**Afuera.** Informes de gestión y EECC.

**Dependencias.** v0.21.0. Plan estándar entregado por el estudio. Un cliente piloto para el primer mapa.

**Aceptación.** Dos clientes pueden mapear códigos distintos a la misma cuenta estándar. Un cliente no ve el plan ni el mapa.

**Versión.** v0.24.0

---

## v0.25.0 — IVA, retenciones y percepciones por archivo

**Módulo:** 11. **Esfuerzo:** grande. **Riesgo:** medio.

**Objetivo.** Importar el subdiario de IVA y los archivos de retenciones y percepciones, y avisar saldos recuperables.

**Qué se reutiliza.** Importación CSV, tablero Impuestos, `fact_tax_obligations` (hoy vacía).

**Primera entrega.** CSV de IVA ventas y compras. CSV de retenciones y percepciones. Alerta si hay saldo a favor o percepción recuperable por encima de un umbral que carga el estudio. Sin clave fiscal y sin ARCA.

**Afuera.** Libro IVA Digital, Mis Comprobantes, SIRCREB, factura electrónica.

**Dependencias.** v0.19.0.

**Datos del cliente.** Formato de exportación de cada sistema.

**Aceptación.** Un archivo de A no aparece en B. Un archivo inválido no escribe filas. La alerta se ve en el estudio.

**Versión.** v0.25.0. Se puede partir en IVA (v0.25.0) y retenciones (v0.25.1).

---

## v0.26.0 — Cuentas corrientes y aging

**Módulo:** 10. **Esfuerzo:** mediano. **Riesgo:** medio.

**Objetivo.** Ver saldo por cliente y proveedor, aging y cargar comprobantes en lote.

**Qué se reutiliza.** `fact_invoices`, cobranzas, pagos, CSV.

**Primera entrega.** Pantalla de cuentas corrientes del estudio, aging 30/60/90, CSV de comprobantes ya existente ampliado si faltan vencimiento y saldo. El cliente ve su aging solo si Rodrigo lo habilita en un tablero.

**Afuera.** Carga por el propio cliente.

**Dependencias.** v0.19.0.

**Aceptación.** El aging de A no incluye facturas de B. Un comprobante sin fecha no entra.

**Versión.** v0.26.0

---

## v0.27.0 — Sueldos y F.931

**Módulo:** 12. **Esfuerzo:** mediano. **Riesgo:** alto.

**Objetivo.** Importar el resumen de Aconpy y el F.931, conciliar el asiento y mostrar costo laboral solo en totales por área.

**Qué se reutiliza.** CSV, cierre mensual, mayor.

**Primera entrega.** Archivo de resumen por área. Archivo F.931. Comparación contra el asiento del mayor. Pantalla de totales. Cualquier columna de persona, CUIL o sueldo individual se rechaza.

**Afuera.** Liquidar sueldos. Guardar recibos. Mostrar un nombre.

**Dependencias.** v0.20.0 y v0.21.0.

**Datos del cliente.** Exportación de Aconpy sin detalle de personas, o la confirmación de que hay que pedirla así.

**Aceptación.** Un archivo con una columna de CUIL se rechaza entero. El estudio ve el total del área. El cliente no ve esta pantalla, salvo que más adelante se habilite un total.

**Versión.** v0.27.0

---

## v0.28.0 — Indicadores y alertas

**Módulo:** 13. **Esfuerzo:** mediano. **Riesgo:** medio.

**Objetivo.** Un tablero de alertas del estudio: semanas de caja, márgenes, punto de equilibrio, presión fiscal, saldos a favor, vencimientos societarios, partidas sin conciliar y semáforo.

**Qué se reutiliza.** Caja con saldo inicial, calendario, conciliación, IVA, plan de cuentas.

**Primera entrega.** Semáforo por cliente con las alertas cuyos datos ya existan. Las que dependan de módulos posteriores quedan en «sin dato», no en cero. El faltante de caja solo entra si v0.18.1 ya tiene saldo inicial.

**Afuera.** Comentario de CFO firmado. IA.

**Dependencias.** v0.18.1, v0.21.0, v0.23.0 y v0.25.0 para que el semáforo no quede vacío.

**Versión.** v0.28.0

---

## v0.29.0 — Informes de gestión

**Módulo:** 7. **Esfuerzo:** grande. **Riesgo:** alto.

**Objetivo.** Balance, resultados por unidad o contrato y proyección a 12–24 meses, en pesos nominales, moneda constante y dólares.

**Qué se reutiliza.** Plan de cuentas, mayor, tablero y PDF.

**Primera entrega.** Resultado y balance del mes en pesos nominales, con PDF. Unidad o contrato como dimensión del mapeo.

**Afuera.** Moneda constante, dólares y proyección (van en v0.29.1 y v0.29.2). FACPCE.

**Dependencias.** v0.24.0. Índices y tipo de cambio: fuente que defina el estudio, cargada por archivo, sin scraping.

**Versión.** v0.29.0 nominal. v0.29.1 constante y dólares. v0.29.2 proyección 12–24 meses.

---

## v0.30.0 — Estados contables FACPCE

**Módulo:** 8. **Esfuerzo:** grande. **Riesgo:** alto.

**Objetivo.** Armar los estados con ajuste por inflación a partir del plan y del mayor ya conciliado.

**Dependencias.** v0.24.0 y v0.29.0. Criterio profesional del estudio. El sistema no firma el estado.

**Primera entrega.** Estado de situación patrimonial y de resultados ajustados, con papel de trabajo de índices cargados por archivo.

**Afuera.** Presentación en organismos.

**Versión.** v0.30.0

---

## v0.31.0 — Pagos masivos para aprobar

**Módulo:** 14. **Esfuerzo:** mediano. **Riesgo:** alto.

**Objetivo.** El estudio arma un lote y lo aprueba. El cliente lo descarga y lo libera en su homebanking. El sistema nunca envía el pago.

**Qué se reutiliza.** Pagos del warehouse, roles de cliente, PDF o CSV de salida.

**Primera entrega.** Lote con proveedor, CBU o alias, importe. Aprobación del estudio. Descarga para el cliente. Estado «aprobado» y «descargado».

**Afuera.** Ejecutar el pago. Aprobación del pago por el cliente (etapa posterior).

**Dependencias.** v0.19.0.

**Aceptación.** No existe ningún job ni conector que llame al banco. El cliente A no descarga el lote de B.

**Versión.** v0.31.0

---

## v0.32.0 — Documentación del cliente

**Módulo:** 15. **Esfuerzo:** grande. **Riesgo:** alto.

**Objetivo.** Recibir lo que llega por mail, WhatsApp, papel y Drive, asignarlo a un cliente y conservarlo 10 años.

**Qué se reutiliza.** Clientes, roles de estudio, disco privado de Laravel.

**Primera entrega.** Carga manual por el estudio (archivo o foto de papel) y bandeja por cliente. Retención: no se borra antes de 10 años, salvo pedido escrito de Rodrigo.

**Afuera.** Lectura automática de casillas y WhatsApp (v0.32.1). Drive (v0.32.2).

**Propuesto desde App 1.** Bandeja de ingesta con origen (`email`, `whatsapp`, `papel`, `drive`) e identificador externo para no duplicar. Se diseña de cero en Laravel. Acá sí se conserva el archivo original, porque el pedido pide 10 años.

**Permisos.** Solo estudio, con cartera. El cliente no entra a la bandeja en esta entrega.

**Dependencias.** v0.19.0.

**Datos del cliente.** Casillas, números y carpetas que entran.

**Aceptación.** Un archivo de A no se lista en B. Un reintento con el mismo identificador no duplica. Un usuario de cliente recibe 403.

**Versión.** v0.32.0 carga manual. v0.32.1 mail y WhatsApp. v0.32.2 Drive.

---

## Etapas posteriores (sin versión)

- Factura electrónica
- Libro IVA Digital
- Mis Comprobantes
- SIRCREB
- Carga de comprobantes por el cliente
- Aprobación de pagos por el cliente

Siguen las mismas reglas: sin claves fiscales, sin scraping de ARCA y sin escribir en el banco.

---

## App 1

Decisión de Rodrigo del 2026-12-29: drc-estudio es el principal. App 1 sigue en la PC local como secundaria. No se integra, no se despliega desde este repo y no se copian usuarios ni base.

Lo que ya existe en drc-estudio: login, roles, tableros, agentes de lectura.

Lo que conviene sumar, de cero en Laravel, marcado **propuesto desde App 1**: firma liviana del cierre, bandeja de documentos, 2FA, bitácora, cartera y vencimiento de agentes.

Lo que no hace falta traer: encargos, matriz completa de papeles, MCP, SSE, PWA y el enlace a App 2. App 1 puede seguir cubriendo la operación interna de papeles mientras el cliente no pida otra cosa.

---

## Backlog inmediato

| Versión | Nombre | Estado |
|---|---|---|
| v0.18.1 | Saldo inicial de caja y bloqueo de acceso web | Propuesta |
| v0.19.0 | 2FA, bitácora, cartera, agentes, backup y filtro por cliente | Propuesta |
| v0.20.0 | Checklist y días de cierre | Propuesta |
| v0.21.0 | Mayor y conciliación al mayor | Propuesta |

---

## Progreso general

```
Completadas:     v0.1.0 a v0.18.0 (código en main; tag v0.18.0 pendiente)
En revisión:     esta propuesta de roadmap
Siguiente:       aprobación de Rodrigo; después v0.18.1
```

---

> Propuesta, pendiente de aprobación de Rodrigo. No habilita merge, tag ni deploy.
