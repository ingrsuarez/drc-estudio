# CHANGELOG — DRC Estudio

El formato sigue versiones con fecha. Cada entrada dice qué quedó disponible y qué hay que tener en cuenta para correrla.

---

## [v0.18.0] — en revisión — Conciliación bancaria

### Added

- El estudio empareja movimientos de banco con cobranzas y pagos del mes. Lo que no matchea queda a la vista.

### Notes

- En revisión. El PR apunta a `main`. No está mergeado. No hay tag.
- No escribe en el banco ni en el ERP.
- Hace falta `php artisan migrate --force`. No hay seeder nuevo.

---

## [docs] — 2026-12-15 — Carpeta `.agents`

### Added

- La carpeta `.agents/` queda en `main`: reglas, workflow del programador, CEO, PM, QA, reviewer, designer y skills de UI.

### Notes

- No es una versión de producto y no cambia el tag `v0.17.0`.
- No agrega CI.

---

## [v0.17.0] — 2026-12-12 — Conector Bejerman

### Added

- El estudio conecta Bejerman con la misma regla que Tango: solo lectura y un SELECT por dominio.
- Las filas entran al warehouse con origen `bejerman`. El mismo identificador en Tango sigue siendo otra fila.

### Notes

- La contraseña no se vuelve a mostrar. Un SELECT inválido no se guarda.
- No reemplaza la importación CSV. No se escribe en la base del cliente.
- No hay conexión a ARCA ni liquidación de sueldos.

---

## [v0.16.0] — 2026-12-12 — Conector Tango

### Added

- El estudio conecta Tango en solo lectura: host, base, usuario y un SELECT por dominio.
- El sync trae facturas, cobranzas, pagos y bancos al warehouse con origen `tango`. El Financiero del mes los muestra.

### Notes

- La contraseña y las consultas quedan cifradas y no se vuelven a mostrar.
- Un SELECT se rechaza si trae `;` o una orden de escritura. Esa consulta no se guarda.
- No se adivinan las tablas de Delta y no se escribe en la base del cliente.
- El cierre de esta versión es traer los datos. No hay checklist ni conciliación.

---

## [v0.15.0] — 2026-12-12 — Calendario de vencimientos

### Added

- El estudio carga vencimientos de ARCA, rentas y Convenio Multilateral por terminación de CUIT.
- El cliente ve, de hoy en adelante, solo las fechas que coinciden con el último dígito de su CUIT.

### Notes

- No se consulta ARCA y no se pide una clave fiscal. No hay fechas oficiales sembradas.
- El día de corte es el de Argentina. La zona de la aplicación no cambia.
- Si el cliente no tiene CUIT, la pantalla lo dice y no muestra fechas de otra terminación.
- Hay que correr la migración `tax_due_dates`.

---

## [v0.14.0] — 2026-12-12 — Caja a 13 semanas

### Added

- El estudio arma un tablero de caja. El saldo de apertura sale de los bancos y el estudio carga lo esperado en cada semana.
- Si el saldo acumulado queda en rojo, el cliente ve «Faltante de caja» y lo mismo sale en el PDF.

### Notes

- Las semanas se calculan en hora de Argentina. La zona de la aplicación no cambia.
- El cliente no carga los números.
- Hay que correr la migración `cash_flow_entries` y volver a sembrar los permisos.

---

## [v0.13.0] — 2026-12-12 — Importación CSV

### Added

- El estudio importa un CSV de facturas, cobranzas, pagos o bancos al cliente.
- El mismo identificador vuelve a importarse y actualiza la fila.

### Notes

- Si el archivo está mal, no se escribe ninguna fila. El error nombra la columna o la fila.
- Solo CSV. La fecha es AAAA-MM-DD y los importes usan punto decimal.
- No se escribe en el ERP del cliente.

---

## [v0.12.0] — 2026-12-12 — Lectura del warehouse

### Added

- El estudio abre Datos de un cliente y ve las últimas facturas, cobranzas, pagos y bancos.

### Notes

- La pantalla es solo lectura. No sincroniza ni modifica filas.
- El usuario del cliente y el agente no entran. El agente sigue viendo el tablero por la API.

---

## [v0.11.0] — 2026-12-12 — Sync programado

### Added

- Las conexiones Labit activas se encolan todos los días a las 06:00 de Argentina.
- El botón Sincronizar sigue haciendo la misma corrida cuando alguien lo aprieta.

### Notes

- No cambia la zona horaria de la aplicación. El «hoy» de los tableros sigue igual. `schedule:list` sin zona muestra las 09:00 UTC; con `--timezone=America/Argentina/Buenos_Aires` muestra las 06:00.
- En el servidor, el cron tiene que llamar `php artisan schedule:run` cada minuto. Esta versión no lo instala.
- Si la cola está en `sync`, el job corre en el momento.

---

## [v0.10.0] — 2026-12-11 — Usuarios del cliente

### Added

- El propietario o un analista crea un usuario de un cliente, con rol de administrador o de lectura.
- Ese usuario entra y ve los tableros vigentes de su cliente.

### Notes

- No hay migración. El usuario queda atado al `client_id` que ya existía.
- El usuario del cliente no abre esta pantalla ni ve otro cliente.
- No se edita, desactiva ni borra desde aquí.

---

## [v0.9.0] — 2026-12-10 — Orden del tablero

### Added

- El propietario sube o baja cada bloque y cada gráfico.
- El cliente, el PDF y la API muestran ese orden.

### Notes

- Si nadie movió nada, el tablero sigue como antes: bloques y, debajo, gráficos.
- Bejerman pasa a v0.10.0.

---

## [v0.8.0] — 2026-12-09 — API de agentes

### Added

- El propietario crea un usuario agente, le asigna permisos y le entrega un token.
- Con ese token el agente lee sus clientes y los tableros que el permiso habilita.

### Notes

- El token se muestra una sola vez. Uno nuevo invalida el anterior.
- La API no crea tableros ni sincroniza. Bejerman pasa a v0.9.0.

---

## [v0.7.0] — 2026-12-09 — Descarga PDF

### Added

- Quien ve un tablero puede descargarlo en PDF.
- El archivo trae el período, los filtros, los números y los puntos de cada gráfico.

### Notes

- El PDF no redibuja Chart.js. Cada gráfico sale como tabla.
- La URL no cambia el contenido.

---

## [v0.6.0] — 2026-12-08 — Filtros del tablero

### Added

- El estudio guarda contraparte, estado y cuenta en el tablero.
- Esos valores achican los números y los gráficos que corresponden. El cliente ve el resultado.
- La URL no cambia el período ni los filtros.

### Notes

- Un filtro que no aplica a un bloque lo deja como está.
- No hay filtros cruzados ni PDF.

---

## [v0.5.0] — 2026-12-07 — Gráficos del tablero

### Added

- El estudio agrega hasta seis gráficos a un tablero: barras, líneas o torta, con una medida y una categoría.
- El cliente los ve debajo de los números, con el período de ese tablero. No los puede cambiar.
- Chart.js entra por Vite.

### Notes

- El neto bancario se parte por mes o por cuenta. No tiene contraparte.
- No hay lienzo, filtros cruzados ni PDF.

---

## [v0.4.0] — 2026-12-07 — El estudio arma el tablero

### Added

- El estudio crea varios tableros por cliente, del mismo tipo o de otro.
- Cada tablero guarda el título, el período (mes en curso, mes anterior o un rango) y los bloques que se ven.
- El cliente abre los suyos con ese período y esos bloques. No los edita.

### Notes

- Hay una migración que suelta la unicidad de cliente + plantilla.
- Un tablero viejo, sin layout, sigue mostrando todos los bloques del mes en curso.
- No hay gráficos, filtros extra ni PDF.

---

## [v0.3.0] — 2026-12-07 — Sync de la arquitectura Labit al warehouse

### Added

- Una conexión `labit` trae facturas, cobranzas, pagos y movimientos bancarios de los últimos 30 días y los guarda en el warehouse.
- Cada cliente usa su propia URL y su propia clave. El mismo id externo no mezcla filas de dos clientes.
- Volver a sincronizar actualiza el comprobante. Lo que quedó fuera de la ventana no se borra.
- El tablero Financiero muestra esos totales del mes, incluido el día de hoy.

### Notes

- El API público de Labit todavía no publica `/api/v1/finance/*`. Hasta que la instancia lo sirva, Sincronizar queda en error y nombra el path. Un 404 de `/api/v1/health` sigue contando como host alcanzable.
- No hay migración, cron ni conector nuevo. La clave no se escribe en el log ni en `last_error`.

---

## [v0.2.0] — 2026-11-27 — Conexiones del cliente

### Added

- El estudio carga, edita y desactiva la conexión de cada cliente desde el padrón.
- Probar la conexión actualiza el estado sin tocar la fecha de última sincronización.
- Sincronizar encola el job solo si la conexión está activa.
- La API key se guarda cifrada. La pantalla no la vuelve a mostrar.

### Notes

- No hace falta migración ni seeder nuevo. El permiso `connections.manage` ya existía.
- El pull de Labit sigue vacío: los tableros no se llenan con esta versión.
- El alta pública sigue cerrada. El test de Breeze que esperaba `/register` ahora espera 404.

---

## [v0.1.0] — 2026-11-25 — Plataforma base

### Added

- Auth con Breeze (Livewire + Volt): login, recupero de clave, perfil y logout. El registro público queda cerrado.
- Roles `super_admin`, `analyst`, `client_admin` y `client_viewer`, con permisos de clientes, conexiones, entitlements y tableros.
- Padrón de clientes del estudio: listado, alta y edición.
- Plantillas de tablero Financiero e Impuestos, asignación por cliente y activación del entitlement.
- Panel de inicio distinto para el estudio y para el cliente.
- Ficha de tablero con KPIs del mes (ventas, cobranzas, pagos, neto bancario) y tabla de obligaciones.
- Warehouse `fact_invoices`, `fact_collections`, `fact_payments`, `fact_bank_movements` y `fact_tax_obligations`, con unicidad por cliente, origen e id externo.
- Contrato `ErpConnector`, `ConnectorManager` y `LabitConnector` (prueba de conexión; el pull todavía no trae datos).
- `SyncClientConnectionJob` para probar la conexión y recorrer las capabilities.

### Notes

- Arranque local: `composer install`, copiar `.env.example`, `php artisan key:generate`, `php artisan migrate --seed`, `npm install`, `npm run build`, `php artisan serve`.
- Local usa SQLite. Producción usa PostgreSQL y Redis: ver `docs/deploy-ubuntu-vps.md`.
- Los tableros leen el warehouse. Hasta que exista el sync de v0.3.0, los KPIs quedan en cero y la tabla de impuestos vacía.
- Password de los usuarios demo: `password`.

---

> La próxima entrada se agrega al mergear una versión de la cola, arriba de esta.
