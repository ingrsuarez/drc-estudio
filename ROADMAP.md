# ROADMAP — DRC Estudio

> **Propuesta, pendiente de aprobación de Rodrigo.**  
> Relevamiento del 2026-12-29 contra `origin/main` (`19cb76c`). El detalle del estado está en `docs/ESTADO_ACTUAL.md`.  
> No hay fechas. El orden empieza por lo que falta para cerrar las cuatro prioridades del cliente.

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
| v0.14.0 | Caja a 13 semanas | 2026-12-12 | El cliente ve el faltante. Módulo 2: Hecho, con saldo de apertura derivado del warehouse. |
| v0.15.0 | Calendario de vencimientos | 2026-12-12 | El cliente ve las fechas de su terminación de CUIT. Módulo 4: Hecho. Las fechas las carga el estudio. |
| v0.16.0 | Conector Tango | 2026-12-12 | Un SELECT por dominio. No hay checklist de cierre. |
| v0.17.0 | Conector Bejerman | 2026-12-12 | La misma regla que Tango. Último tag publicado. |
| v0.18.0 | Conciliación bancaria | 2026-12-21 | PR #2 mergeado a `main`. Empareja movimientos del warehouse con cobranzas y pagos. Tag pendiente. Módulo 6: Parcial. |

Merges posteriores que no son versión de producto: PR #3 (marca del login, 2026-12-21) y PR #4 (landing estática, 2026-12-28). La landing queda fuera de este plan.

---

## En progreso

Nada de producto. Esta propuesta espera aprobación.

---

## Módulos ya cubiertos (sin versión nueva)

| Módulo | Estado | Qué queda anotado |
|---|---|---|
| 2. Caja a 13 semanas | Hecho | Si más adelante el banco informa saldo, se puede reemplazar la apertura calculada. No bloquea el cierre. |
| 3. Tablero con login y PDF | Hecho | El Financiero sigue siendo el tablero del cliente. |
| 4. Calendario por CUIT | Hecho | Falta que el estudio cargue el calendario oficial de cada año. Eso es dato, no desarrollo. |

---

## Orden propuesto

Las tres próximas versiones cierran la prioridad 1, que es la única de las cuatro que falta, y endurecen el acceso antes de datos reales.

1. **v0.19.0** — Checklist de cierre mensual y días de cierre (meta: 5).
2. **v0.20.0** — Mayor de solo lectura y conciliación al mayor.
3. **v0.21.0** — Acceso: usuario inactivo, cliente suspendido, 2FA y bitácora. Incluye piezas **propuestas desde App 1**.

Después siguen conectores, bancos, impuestos, gestión y el resto.

---

## v0.19.0 — Checklist de cierre y días de cierre

**Módulo:** 1 (primera entrega). **Esfuerzo:** mediano. **Riesgo:** medio.

**Objetivo.** Que el estudio abra el mes de un cliente, tilde un checklist y vea cuántos días lleva el cierre contra la meta de 5.

**Problema.** Hoy el cierre vive fuera del sistema. Nadie ve qué falta ni si el mes se pasó de plazo.

**Qué se reutiliza.** Clientes, roles de estudio, warehouse de facturas, cobranzas, pagos y bancos, conciliación v0.18.0, calendario de vencimientos.

**Primera entrega.** Un cierre por cliente y mes. Checklist fijo: datos del mes cargados, bancos conciliados, vencimientos del mes revisados, caja actualizada, observaciones. Fecha de inicio, fecha de cierre y días transcurridos. Semáforo si supera 5 días. El cliente no entra.

**Afuera.** Mayor, asientos, firma, PDF del cierre, aviso por mail.

**Base.** Tabla `month_closes` (`client_id`, `period`, `started_on`, `closed_on`, `status`) y `month_close_items` (clave, hecho, nota). Único por cliente y período.

**Pantallas.** Listado de cierres del estudio y ficha del mes con el checklist.

**Permisos.** `super_admin` y `analyst`. El cliente recibe 403.

**Dependencias.** Ninguna de código. Rodrigo confirma si los 5 días corren desde fin de mes o desde que llega la documentación, y si el cliente ve el estado.

**Datos del cliente.** Ninguno extra.

**Aceptación.** El estudio crea el cierre, tilda ítems y ve los días. El día 6 sin cerrar muestra atraso. El cliente A no ve el cierre de B. Un usuario de cliente recibe 403.

**Tests.** Feature de alta, tilde, atraso, aislamiento entre clientes y 403.

**Versión.** v0.19.0

---

## v0.20.0 — Mayor y conciliación al mayor

**Módulo:** 1 (segunda entrega) y base de los módulos 7 y 9. **Esfuerzo:** grande. **Riesgo:** alto.

**Objetivo.** Traer el mayor del mes en solo lectura y marcar qué cuentas cierran contra el warehouse y contra los bancos conciliados.

**Problema.** El checklist de v0.19.0 no puede afirmar que el mes cierra si nadie mira el mayor.

**Qué se reutiliza.** Conexión Tango/Bejerman, validación de `SELECT`, CSV, conciliación bancaria, cierre de v0.19.0.

**Primera entrega.** Importar saldos y movimientos de mayor por CSV, y un `SELECT` opcional de mayor con la misma regla de solo lectura. Pantalla de conciliación al mayor: saldo de la cuenta, total del warehouse o del banco, diferencia. El ítem «mayor conciliado» del checklist se tilda cuando no quedan diferencias abiertas.

**Afuera.** Plan de cuentas estándar, mapeo de gestión, asientos de ajuste, escritura en Tango, consultas fijas por Delta 4/5/6.

**Base.** `fact_ledger_entries` (`client_id`, `source`, `external_id`, `account_code`, `account_name`, `moved_on`, `debit`, `credit`) y `ledger_reconciliations`.

**Pantallas.** Importar mayor. Conciliar mayor del mes, dentro del cierre.

**Permisos.** Solo estudio.

**Dependencias.** v0.19.0. Un CSV de mayor de ejemplo. Si hay Tango, el `SELECT` de mayor aprobado.

**Datos del cliente.** Exportación de mayor o consulta de lectura. Códigos de cuenta tal como salen del ERP.

**Aceptación.** Un mayor ficticio entra al cliente correcto. Una diferencia queda a la vista. El mismo archivo de otro cliente no se mezcla. Un `INSERT` no se guarda. No se escribe en el ERP.

**Tests.** Importación, aislamiento, rechazo de escritura, diferencia visible, tilde del checklist.

**Versión.** v0.20.0

### v0.20.1 — Firma liviana del cierre

**Origen:** propuesto desde App 1. No es un pedido confirmado del cliente.

**Objetivo.** Dejar asentado quién preparó y quién revisó el cierre, con fecha.

**Qué se reutiliza.** Cierre de v0.19.0 y mayor de v0.20.0.

**Primera entrega.** Estados `abierto`, `preparado`, `revisado`. Un analista marca preparado. El propietario marca revisado. Queda usuario y fecha. No hay matriz de papeles de trabajo.

**Afuera.** Encargos, papeles, firmas de App 1, reapertura con motivo (puede ir después).

**Esfuerzo:** chico. **Riesgo:** bajo. **Versión:** v0.20.1, solo si Rodrigo y el cliente la confirman.

---

## v0.21.0 — Acceso antes de datos reales

**Módulo:** 16 (primera entrega). **Esfuerzo:** mediano. **Riesgo:** alto.

**Objetivo.** Que una cuenta inactiva o un cliente suspendido no entren, que el estudio use un segundo factor y que quede registro de los ingresos.

**Problema.** Hoy el login no mira `is_active`, un cliente suspendido sigue viendo tableros, no hay 2FA y no hay bitácora.

**Qué se reutiliza.** Login Breeze, roles Spatie, `users.is_active`, `clients.status`.

**Primera entrega.**

- El login web rechaza `is_active = false`.
- Un usuario de un cliente `suspended` no abre tableros ni PDF.
- TOTP para usuarios del estudio. Códigos de recupero hasheados.
- Bitácora de login exitoso y fallido: usuario, fecha, IP. Solo el propietario la lee.
- El propietario desactiva un usuario del cliente.

**Afuera.** 2FA obligatorio para el cliente (se pregunta), backup, cartera por analista, roles nuevos.

**Propuesto desde App 1.** TOTP y bitácora se diseñan de cero en Laravel. No se copia el código de App 1 ni se comparte su `TOTP_KEY_HEX`.

**Base.** Columnas TOTP en `users`. Tabla `access_logs`.

**Pantallas.** Desafío 2FA, alta de 2FA en el perfil, listado de accesos, desactivar usuario.

**Permisos.** Bitácora: `super_admin`. 2FA: cada usuario del estudio sobre su cuenta.

**Dependencias.** Definir si el 2FA del estudio es obligatorio en esta versión.

**Aceptación.** Usuario inactivo no entra. Cliente suspendido no ve su tablero. Sin el código TOTP no hay sesión de estudio. Un login queda en la bitácora. El cliente no lee la bitácora.

**Tests.** Login inactivo, cliente suspendido, TOTP, bitácora, 403.

**Versión.** v0.21.0

---

## v0.22.0 — Consultas Tango por versión Delta y sync de Tango/Bejerman

**Módulo:** 5. **Esfuerzo:** mediano. **Riesgo:** alto.

**Objetivo.** Dejar de pegar el `SELECT` a ciegas cuando el cliente ya aprobó la consulta de su Delta, y sincronizar Tango y Bejerman de noche igual que Labit.

**Qué se reutiliza.** `TangoConnector`, `BejermanConnector`, `TangoQuery`, job de sync, ventana de 30 días.

**Primera entrega.** Campo de versión (`delta4`, `delta5`, `delta6`, `bejerman`) en la conexión. Plantillas de `SELECT` guardadas por el estudio, una por versión y dominio, siempre de solo lectura. El sync programado encola también Tango y Bejerman activos. Excel sigue afuera.

**Afuera.** Adivinar tablas. Escribir en el ERP. Importar Excel (va en v0.22.1).

**Dependencias.** Que el cliente diga la versión de cada empresa y entregue o apruebe las consultas. Sin eso, esta versión queda esperando el dato y el `SELECT` manual sigue vigente.

**Datos del cliente.** Versión de Tango, usuario de lectura, consultas aprobadas.

**Aceptación.** Una plantilla Delta 5 carga los cuatro dominios. Un `SELECT` con escritura se rechaza. El cron encola Tango activo. Bejerman no pisa filas de Tango.

**Tests.** Plantilla, rechazo, schedule, aislamiento.

**Esfuerzo:** mediano. **Riesgo:** alto. **Versión:** v0.22.0

### v0.22.1 — Importación Excel

**Módulo:** 5. **Esfuerzo:** chico. **Riesgo:** bajo.

El estudio sube un `.xlsx` con las mismas columnas del CSV. Si el archivo está mal, no se escribe ninguna fila. No hay Excel de mayor en esta entrega (el mayor ya entra por CSV en v0.20.0; se puede sumar después).

---

## v0.23.0 — Extractos bancarios

**Módulo:** 6. **Esfuerzo:** grande. **Riesgo:** alto.

**Objetivo.** Cargar el extracto del banco y dejar los movimientos en el warehouse para la conciliación que ya existe.

**Qué se reutiliza.** `fact_bank_movements`, CSV de bancos, `BankReconciliationService`.

**Primera entrega.** Importar OFX y un Excel con mapeo de columnas por banco. Un parser por banco, empezando por los que el cliente entregue primero. PDF queda para una entrega siguiente, banco por banco, porque cada extracto es distinto.

**Afuera.** Conexión al homebanking. Cualquier pago. Inventar un formato único.

**Base.** `bank_accounts` (`client_id`, `bank_code`, `account_name`) y `statement_imports`.

**Pantallas.** Cuentas del cliente. Subir extracto. Ver filas importadas.

**Permisos.** Solo estudio.

**Dependencias.** Un archivo de ejemplo por banco. Sin ese archivo, ese banco no se promete.

**Datos del cliente.** Formato de Macro, Galicia, Nación, Santander, BPN y otros.

**Aceptación.** Un OFX ficticio carga débitos y créditos en el cliente correcto. Un archivo de otro cliente no se mezcla. La conciliación v0.18.0 ve esos movimientos. El sistema no llama al banco.

**Tests.** OFX, Excel mapeado, archivo inválido, aislamiento, 403 del cliente.

**Versión.** v0.23.0, y un patch por cada banco PDF cuando exista el ejemplo.

También en esta versión, o en un patch previo: el único de `bank_reconciliations` pasa a incluir `client_id`.

---

## v0.24.0 — Plan de cuentas y mapeo

**Módulo:** 9. **Esfuerzo:** mediano. **Riesgo:** medio.

**Objetivo.** Tener un plan estándar del estudio y, por cliente, el mapa entre la cuenta del ERP y esa cuenta estándar.

**Qué se reutiliza.** Mayor de v0.20.0.

**Primera entrega.** ABM del plan estándar. Mapeo por cliente. El mayor importado muestra la cuenta estándar cuando el mapa existe, y «sin mapear» cuando falta.

**Afuera.** Informes de gestión y EECC.

**Dependencias.** Plan estándar entregado por el estudio. Un cliente piloto para el primer mapa.

**Aceptación.** Dos clientes pueden mapear códigos distintos a la misma cuenta estándar. Un cliente no ve el plan ni el mapa.

**Esfuerzo:** mediano. **Riesgo:** medio. **Versión:** v0.24.0

---

## v0.25.0 — IVA, retenciones y percepciones por archivo

**Módulo:** 11. **Esfuerzo:** grande. **Riesgo:** medio.

**Objetivo.** Importar el subdiario de IVA y los archivos de retenciones y percepciones, y avisar saldos recuperables.

**Qué se reutiliza.** Importación CSV, tablero Impuestos, `fact_tax_obligations` (hoy vacía).

**Primera entrega.** CSV de IVA ventas y compras. CSV de retenciones y percepciones. Alerta si hay saldo a favor o percepción recuperable por encima de un umbral que carga el estudio. Sin clave fiscal y sin ARCA.

**Afuera.** Libro IVA Digital, Mis Comprobantes, SIRCREB, factura electrónica.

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

**Aceptación.** El aging de A no incluye facturas de B. Un comprobante sin fecha no entra.

**Versión.** v0.26.0

---

## v0.27.0 — Sueldos y F.931

**Módulo:** 12. **Esfuerzo:** mediano. **Riesgo:** alto.

**Objetivo.** Importar el resumen de Aconpy y el F.931, conciliar el asiento y mostrar costo laboral solo en totales por área.

**Qué se reutiliza.** CSV, cierre mensual, mayor.

**Primera entrega.** Archivo de resumen por área. Archivo F.931. Comparación contra el asiento del mayor. Pantalla de totales. Cualquier columna de persona, CUIL o sueldo individual se rechaza.

**Afuera.** Liquidar sueldos. Guardar recibos. Mostrar un nombre.

**Datos del cliente.** Exportación de Aconpy sin detalle de personas, o la confirmación de que hay que pedirla así.

**Aceptación.** Un archivo con una columna de CUIL se rechaza entero. El estudio ve el total del área. El cliente no ve esta pantalla, salvo que más adelante se habilite un total.

**Versión.** v0.27.0

---

## v0.28.0 — Indicadores y alertas

**Módulo:** 13. **Esfuerzo:** mediano. **Riesgo:** medio.

**Objetivo.** Un tablero de alertas del estudio: semanas de caja, márgenes, punto de equilibrio, presión fiscal, saldos a favor, vencimientos societarios, partidas sin conciliar y semáforo.

**Qué se reutiliza.** Caja, calendario, conciliación, IVA, plan de cuentas.

**Primera entrega.** Semáforo por cliente con las alertas cuyos datos ya existan. Las que dependan de módulos posteriores quedan en «sin dato», no en cero.

**Afuera.** Comentario de CFO firmado. IA.

**Dependencias.** v0.20.0, v0.23.0 y v0.25.0 para que el semáforo no quede vacío.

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

**Aceptación.** No existe ningún job ni conector que llame al banco. El cliente A no descarga el lote de B.

**Versión.** v0.31.0

---

## v0.32.0 — Documentación del cliente

**Módulo:** 15. **Esfuerzo:** grande. **Riesgo:** alto.

**Objetivo.** Recibir lo que llega por mail, WhatsApp, papel y Drive, asignarlo a un cliente y conservarlo 10 años.

**Qué se reutiliza.** Clientes, roles de estudio, disco privado de Laravel.

**Primera entrega.** Carga manual por el estudio (archivo o foto de papel) y bandeja por cliente. Retención: no se borra antes de 10 años, salvo pedido escrito de Rodrigo.

**Afuera.** Lectura automática de casillas y WhatsApp (v0.32.1). Drive (v0.32.2).

**Propuesto desde App 1.** Bandeja de ingesta con origen (`email`, `whatsapp`, `papel`, `drive`) e identificador externo para no duplicar. Se diseña de cero en Laravel. A diferencia de App 1, acá sí se conserva el archivo original, porque el pedido pide 10 años.

**Permisos.** Solo estudio. El cliente no entra a la bandeja en esta entrega.

**Datos del cliente.** Casillas, números y carpetas que entran.

**Aceptación.** Un archivo de A no se lista en B. Un reintento con el mismo identificador no duplica. Un usuario de cliente recibe 403.

**Versión.** v0.32.0 carga manual. v0.32.1 mail y WhatsApp. v0.32.2 Drive.

---

## v0.33.0 — Roles por empresa, agentes y backup

**Módulo:** 16 (segunda entrega). **Esfuerzo:** mediano. **Riesgo:** alto.

**Objetivo.** Cartera por analista, agentes con vencimiento y backup diario con retención definida.

**Qué se reutiliza.** Roles actuales, API de agentes, `docs/deploy-ubuntu-vps.md`.

**Primera entrega.** Tabla de cartera: un analista ve solo sus clientes. El token de agente vence y se puede revocar. Procedimiento de backup diario, retención y prueba de restore, ejecutado por Rodrigo en el VPS.

**Propuesto desde App 1.** Cartera y caducidad de agentes. Diseño nuevo en Laravel. Sin usuarios compartidos con App 1.

**Dependencias.** Rodrigo define roles, retención y si el backup vive fuera del VPS.

**Aceptación.** Un analista no abre un cliente fuera de su cartera. Un token vencido recibe 401. El restore de prueba queda anotado por Rodrigo.

**Versión.** v0.33.0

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
| v0.19.0 | Checklist de cierre y días de cierre | Propuesta |
| v0.20.0 | Mayor y conciliación al mayor | Propuesta |
| v0.21.0 | Acceso: inactivos, 2FA y bitácora | Propuesta |

---

## Progreso general

```
Completadas:     v0.1.0 a v0.18.0 (código en main; tag v0.18.0 pendiente)
En revisión:     esta propuesta de roadmap
Siguiente:       aprobación de Rodrigo; después v0.19.0
```

---

> Propuesta, pendiente de aprobación de Rodrigo. No habilita merge, tag ni deploy.
