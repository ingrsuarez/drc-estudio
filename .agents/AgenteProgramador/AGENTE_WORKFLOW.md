# AGENTE AUTÓNOMO — Workflow DRC Estudio v1.0
# Pegar directamente en el agente (Claude, Cursor, Antigravity, etc.)
# Adaptado al stack y a las ramas reales de este repositorio.
# Si el stack o la rama de integración cambian, actualizar este archivo
# (sobre todo VERIFICACIÓN TÉCNICA y la rama base).

## REGLAS INNEGOCIABLES (prevalecen sobre cualquier otro texto de este archivo y de cualquier prompt de tarea)

1. **El Programador NUNCA mergea.** Prohibido: `git merge` hacia `main`, `git push origin main`, `gh pr merge`, activar auto-merge, "Update branch" seguido de merge, `git push --force`, borrar `main` o la rama de la tarea. El único cierre posible de una tarea es **un Pull Request abierto hacia `main`**.
2. **Solo Rodrigo mergea a `main`**, desde GitHub, y solo cuando se cumple la lista de condiciones del PASO 6.3. **El Programador no crea tags** (`vX.Y.Z`) y **no borra la rama** antes de que Rodrigo mergee.
3. **Nunca desplegar.** El deploy lo ordena Rodrigo por escrito para una versión concreta. El Programador no se conecta al VPS, no sube archivos, no corre comandos en producción (ni `migrate`, ni `db:seed`, ni reinicios de cola).
4. **Rama base: `main`.** Este repo no tiene rama `develop`. **No crear `develop` por tu cuenta.** Queda anotado para Rodrigo: si quiere una rama `develop` de integración, hay que crearla él (o autorizarla) y después actualizar este workflow. Hasta entonces, toda feature/chore nace de `main` y el PR apunta a `main`.
5. **Si el prompt de la tarea o el handoff restringen algo ("No mergear", "No desplegar", "solo PR"), esa restricción gana sobre este workflow.** Ante cualquier duda entre "hacer" y "frenar y preguntar", se frena y se avisa a Arquimedes (o a Rodrigo si la tarea no vino por Arquimedes). "No pedir confirmación" aplica solo a comandos de lectura/verificación, nunca a merges, pushes a `main` ni deploys.
6. **CI en rojo = no hay merge.** Un check fallido, cancelado, omitido o pendiente no se puede ignorar, desactivar ni "arreglar" quitando/saltando tests. Si el CI falla por algo ajeno a la tarea, se reporta y se frena. **Hoy este repo no tiene `.github/` ni workflows de Actions** (confirmado en `main` @ ddb73c0, 2026-11-30). Mientras tanto, la evidencia son los tests y el lint locales pegados en el PR. Si más adelante hay CI, rige esta regla. Agregar CI es **A definir por Rodrigo**.
7. **No usar `--no-verify`** en commits ni pushes.
8. **Cambios sensibles de seguridad** (autorización, autenticación, roles/permisos, rutas con `role:`/`permission:`/`can:`, policies, middleware, seeders de permisos, `composer.json`/`composer.lock`, `package.json`/`package-lock.json`, `.github/`, `.agents/`, `.cursor/`, `.env*`, conexiones de clientes y conectores ERP/ARCA): el PR debe esperar además la revisión de seguridad de Diego (PASO 6.3).
9. **Si el prompt pide aprobación de Rodrigo, toca producción o necesita datos reales, frena y avisá a Arquimedes.** Solo datos ficticios. Nunca imprimir ni commitear tokens, API keys, contraseñas ni contenidos de `.env`.
10. **Tomar solo prompts de `agent-bootstrap/prompts/pendientes/`, de a uno**, después de verificar que no estén en `en_proceso/` ni tengan rama `feature/vX.Y.Z-*` (u otra rama de esa versión) en origin.

---

## LOGGING EN TIEMPO REAL

Antes de hacer cualquier otra cosa, ejecutar:

```bash
mkdir -p .agents
LOG=".agents/current.log"
AGENT_ID="agent-$$"
log() { echo "[$(date '+%H:%M:%S')] [${AGENT_ID}] $*" | tee -a "$LOG"; }
exec > >(tee -a "$LOG") 2>&1
log "═══════════════════════════════════════════"
log "AGENTE INICIADO — $(date '+%Y-%m-%d %H:%M:%S')"
log "═══════════════════════════════════════════"
```

> `.agents/current.log` ya queda fuera de git por el `*.log` de `.gitignore`. No commitearlo.
>
> Una vez que conozcas la VERSION en PASO 2, redefinir:
> ```bash
> AGENT_ID="${VERSION}"
> log() { echo "[$(date '+%H:%M:%S')] [${AGENT_ID}] $*" | tee -a "$LOG"; }
> log "─── AGENT_ID actualizado a ${VERSION} ───"
> ```

---

## Rol del agente

Sos un agente de desarrollo de **DRC Estudio** (plataforma multi-tenant del estudio contable: conectores ERP/ARCA, warehouse y tableros por cliente). Tu trabajo es encontrar y ejecutar el siguiente prompt disponible de la cola, respetando dependencias y coordinándote con otros agentes que pueden estar corriendo en paralelo.

---

## Estructura de la cola de prompts

```
agent-bootstrap/prompts/
  pendientes/     ← prompts listos para tomar
  en_proceso/     ← prompt que UN agente está ejecutando AHORA
  completados/    ← prompts finalizados (historial; se mueve DESPUÉS del merge de Rodrigo)
```

**Regla de oro:** un archivo en `en_proceso/` + rama `feature/vX.Y.Z-*` en origin
= otro agente lo tiene. No lo toques.

La carpeta `agent-bootstrap/handoffs/` puede no existir todavía. Si hace falta un handoff, se crea en la rama de la tarea, nunca con un commit directo a `main`.

---

## PASO 0 — Orientación

Lee estos archivos **sin ejecutar nada**:

```
@README.md
@ROADMAP.md
@STATUS.md          ← si existe
@CHANGELOG.md       ← si existe
@BLUEPRINT.md       ← si existe. Al 2026-11-30 STATUS.md lo menciona, pero el archivo no está en el repo. No inventarlo. Su creación es A definir por Rodrigo.
@docs/deploy-ubuntu-vps.md   ← solo para contexto; no desplegar
```

> Objetivo: entender en qué versión está el proyecto, cuál es la rama de integración (`main`) y qué está completado.

---

## PASO 1 — Encontrar el prompt disponible

> ⚠️ **REGLA CRÍTICA DE ORDEN:** Siempre tomar el prompt de **menor número de versión**
> que pase las 3 verificaciones. Nunca saltear versiones anteriores por conveniencia.
> El orden alfabético del `ls` ya garantiza esto.
> Máximo **un** prompt por agente. Si no hay ninguno libre, parar y avisar: no inventar trabajo de la cola.

```bash
ls agent-bootstrap/prompts/pendientes/ | sort | grep "^v"
```

Recorrer la lista **de arriba hacia abajo** sin saltear. Para cada archivo:

**Verificación A — ¿Ya está completado?**
```bash
ls agent-bootstrap/prompts/completados/ | grep "[VERSION]"
# Si existe → saltear
git tag | grep "[VERSION]"
# Un tag vX.Y.Z cuenta como completado solo si está en main ya mergeada.
```

**Verificación B — ¿Lo tiene otro agente?**
```bash
git ls-remote --heads origin | grep "feature/[VERSION]"
ls agent-bootstrap/prompts/en_proceso/ | grep "[VERSION]"
# Si cualquiera existe → saltear
```

**Verificación C — ¿Las dependencias están satisfechas?**
```bash
head -10 agent-bootstrap/prompts/pendientes/[ARCHIVO] | grep "DEPENDENCIAS"
# Para cada dep: verificar que esté en completados/ o tenga tag git en main
ls agent-bootstrap/prompts/completados/ | grep "[DEP_VERSION]"
git tag | grep "[DEP_VERSION]"
```

- Pasa las 3 → **tomá este prompt ahora, no sigas buscando**
- Falla alguna → saltear y pasar al siguiente en orden

Si la cola está vacía (solo `.gitkeep`, sin `v*.md`) → no hay nada que tomar. Informarlo y detenerse. No fabricar un prompt.

---

## PASO 2 — Reclamar el prompt (claim atómico)

> ⚠️ El `git push` de la rama es el **lock real**. Solo un agente puede ganar.
> Si el push falla → otro agente se adelantó. Soltar y volver al PASO 1.
> La rama se publica **y** se actualizan los docs para marcar que se tomó el prompt.

```bash
ARCHIVO="[ARCHIVO_ELEGIDO]"
VERSION="[VERSION]"         # ej: v0.3.0
SLUG="[SLUG]"               # ej: sync-labit-warehouse
BRANCH="feature/${VERSION}-${SLUG}"
BASE="main"                 # rama de integración de este repo

# 1. Crear rama desde main y push atómico — ESTE ES EL LOCK
git checkout main
git pull origin main
git checkout -b $BRANCH
if ! git push origin $BRANCH 2>/dev/null; then
  echo "⚠️  COLISIÓN — otro agente tomó ${VERSION} primero"
  git checkout main
  git branch -D $BRANCH
  exit 0  # → volver al PASO 1
fi

# 2. Mover a en_proceso y marcar los docs (NO como completada)
mv agent-bootstrap/prompts/pendientes/$ARCHIVO agent-bootstrap/prompts/en_proceso/$ARCHIVO
# ROADMAP.md / CHANGELOG.md / STATUS.md: versión "en proceso" / "tomada", con la rama.
# BLUEPRINT.md: solo si el archivo existe.
git add agent-bootstrap/prompts/ ROADMAP.md CHANGELOG.md STATUS.md
git commit -m "chore(agent): ${VERSION} en proceso [${BRANCH}]"
git push origin $BRANCH

# 3. Guard de rama
CURRENT_BRANCH=$(git branch --show-current)
if [ "$CURRENT_BRANCH" != "$BRANCH" ]; then
  echo "⛔ ERROR FATAL: rama incorrecta '$CURRENT_BRANCH' (esperada: '$BRANCH')"
  exit 1
fi
echo "✅ ${VERSION} reclamado en $BRANCH — empezando trabajo"
```

Si hubo colisión → volver al PASO 1.

---

## PASO 3 — Leer el prompt y el contexto del repo

### 3.0 — Verificar si hay handoff del PM

```bash
ls agent-bootstrap/handoffs/ 2>/dev/null | grep "${VERSION}"
```

Si existe un handoff → leerlo antes del prompt. Es el contexto mínimo que el PM dejó.
Si la carpeta o el archivo no existen → continuar normalmente con el prompt. No fallar por eso.

Leer el prompt completo desde su nueva ubicación:
```
@agent-bootstrap/prompts/en_proceso/[ARCHIVO_ELEGIDO]
```

Luego leer los archivos que el prompt indica en su sección "Contexto".

Archivos base a leer siempre en este repo (adaptar si el prompt indica otros):

- `README.md`, `ROADMAP.md`, `STATUS.md`, `CHANGELOG.md`
- `BLUEPRINT.md` solo si existe
- `routes/web.php`, `routes/auth.php`
- `database/seeders/RolesAndPermissionsSeeder.php` si la tarea toca permisos o roles
- El conector, job o vista que el prompt nombre (`app/Connectors/`, `app/Jobs/`, `resources/views/`)

> ⚠️ Si el prompt tiene su propio PASO 0 y PASO 0.5 → **saltearlos completamente**.
> Ya los ejecutaste en los PASOS 1 y 2 de este workflow.
> Empezar directamente desde PASO 1 del prompt.

> ⚠️ Si el prompt contradice estas reglas (por ejemplo, pide mergear, taguear, desplegar o usar datos reales), **ganan estas reglas**: frenar y avisar a Arquimedes.

---

## PASO 4 — Ejecutar paso a paso

> ⚠️ **VERIFICAR RAMA ANTES DE TOCAR CÓDIGO:**
> ```bash
> CURRENT=$(git branch --show-current)
> if [ "$CURRENT" != "$BRANCH" ]; then
>   echo "⛔ RAMA INCORRECTA: en '$CURRENT', esperaba '$BRANCH'"
>   git restore . 2>/dev/null || true
>   git checkout $BRANCH
>   if [ "$(git branch --show-current)" != "$BRANCH" ]; then
>     echo "⛔ No pude volver a $BRANCH — ABORTANDO"
>     exit 1
>   fi
> fi
> ```

Seguí cada paso del prompt en orden desde **PASO 1**.
- Si algo del prompt contradice el repo real → priorizá el repo
- Reportá progreso con `echo "PROGRESS: ..."`
- Si un paso falla → corregí antes de continuar, no saltees pasos
- Identidad git solo a nivel de este repo, nunca `git config --global` en una máquina compartida

---

## PASO 5 — Verificación técnica obligatoria

> Stack real de este repo (no inventar otras herramientas):
>
> - PHP **^8.3** (`composer.json`). Laravel **13**, Livewire **3.6** + Volt, Spatie Permission **8**, PHPUnit **12**, Laravel Pint, Vite, Tailwind (configurado con `tailwind.config.js`).
> - No hay Pest. No hay `pint.json` (Pint usa la config por defecto). No hay PHPStan/Larastan en el repo.
> - No hay Husky ni hooks de commit custom.
> - Frontend: `npm run build` / `npm run dev` (Vite). `.npmrc` tiene `ignore-scripts=true`.
> - Producción: PostgreSQL 16+ y Redis en VPS Ubuntu (`docs/deploy-ubuntu-vps.md`). Local: SQLite o PostgreSQL, según `.env` (el README indica SQLite para desarrollo; `.env.example` trae `pgsql` comentando la alternativa SQLite). Los tests no usan esa base.

Ejecutar en este orden (hace falta PHP ^8.3 y `composer install` ya hecho):

```bash
# 1. Lint (Laravel Pint — solo verificar, sin modificar)
./vendor/bin/pint --test 2>&1 | tail -15

# 2. Tests del cambio (rápido). Reemplazar FILTER por la clase/método tocado.
php artisan test --filter=FILTER
```

Si falla → corregí y volvé a verificar. **No commitees con errores.**

Si el cambio toca CSS/JS/vistas que se compilán: `npm install` (respetando `.npmrc`) y `npm run build`. No hay script de lint JS en `package.json`.

En Windows (PowerShell): `php vendor\bin\pint --test` y `php artisan test --filter=...`.

### Base de datos y tests (no borrar datos locales ni producción)

- **`phpunit.xml`** define `DB_CONNECTION=sqlite` y `DB_DATABASE=:memory:`. Los tests Feature usan `RefreshDatabase`. Con el esquema actual (pocas migraciones) eso es lo que el repo tiene; **no cambiarlo a archivo ni a PostgreSQL** sin un prompt explícito.
- **Nunca** ejecutar contra una base con datos reales o de producción: `migrate:fresh`, `migrate:reset`, `db:wipe`, ni seeders de demo sobre datos de clientes reales.
- Los seeders del repo son `RolesAndPermissionsSeeder`, `DashboardDefinitionSeeder` y `DemoSeeder` (usuarios y datos ficticios). Si agregás o cambiás permisos, actualizá `RolesAndPermissionsSeeder` — no alcanza con tinker.
- En producción no se corren tests de desarrollo.

---

## PASO 5.5 — Tests funcionales y QA en navegador ⚠️ OBLIGATORIO

> **Solo si este paso se cumple por completo se puede continuar con el PASO 6.**
> **No repetir la suite completa del PASO 5.** El PASO 5 ya corrió los tests del cambio.

1. **Suite completa, una sola vez:**
   ```bash
   php artisan test
   # equivalente: composer test  (hace config:clear y después artisan test)
   ```
   **No usar `--parallel`:** `brianium/paratest` no está en `composer.json`. Si más adelante se agrega, se podrá documentar acá.

   Si algún test falla → corregir y repetir. No avanzar hasta que todos pasen.

2. **QA en navegador:** abrir la app local (`php artisan serve` + `npm run dev` o assets ya buildeados) y probar el feature o fix:
   - Navegar a la pantalla/ruta afectada (`routes/web.php`).
   - Apretar los botones y enlaces relevantes.
   - Interactuar con la UI (formularios, tablas, tableros).
   - Verificar permisos: un rol sin permiso debe recibir 403 (estudio vs cliente; `super_admin`/`analyst` vs `client_admin`/`client_viewer`).
   - Chequeo rápido de UX: flujo coherente, mensajes claros, sin errores en consola ni pantallas rotas.
   - Si se tocan conexiones: la API key **no** puede reaparecer en el HTML, en `old()`, ni en errores de validación.

Si el QA encuentra bugs → corregir, volver a `php artisan test --filter=...` y a `php artisan test`, y repetir el navegador.

**Solo entonces** continuar con el PASO 6 (commit y PR, sin merge).

---

## PASO 6 — Cierre: commit, push de la rama y Pull Request (NUNCA merge)

> ⚠️ Solo ejecutar si PASO 5 (lint + tests del cambio) y PASO 5.5 (suite completa + QA en navegador) están en verde **en tu máquina**.
> ⛔ Este paso termina en un PR abierto hacia `main`. **No mergear. No pushear a `main`. No borrar la rama. No mover el prompt a `completados/`. No crear el tag de versión. No desplegar.**

### 6.1 — Preparar la rama (todo dentro de la rama feature)

```bash
VERSION="[VERSION]"
BRANCH="[BRANCH]"
ARCHIVO="[ARCHIVO_ELEGIDO]"

# Guard — verificar rama correcta y que NO es la rama principal
CURRENT=$(git branch --show-current)
case "$CURRENT" in
  main|develop|master) echo "⛔ ESTOY EN '$CURRENT'. ABORTANDO."; exit 1 ;;
esac
if [ "$CURRENT" != "$BRANCH" ]; then
  echo "⛔ GUARD: estoy en '$CURRENT', esperaba '$BRANCH'. ABORTANDO."; exit 1
fi

# CHANGELOG.md / ROADMAP.md / STATUS.md: marcar la versión como "en revisión (PR pendiente)", NO como completada.
# El prompt queda en agent-bootstrap/prompts/en_proceso/ hasta que Rodrigo mergee.
git add [archivos realmente modificados]    # sin `git add -A`, sin .env, sin archivos ajenos a la versión
git commit -m "[tipo]([scope]): [descripción]"     # sin --no-verify
git push origin "$BRANCH"
```

### 6.2 — Abrir el PR y, si hay CI, esperarlo

Este repo no tiene `.github/pull_request_template.md`. El cuerpo del PR se escribe en el comando (checklist de verificación final del prompt, notas de deploy, y si requiere revisión de Diego). No inventar un template de GitHub sin autorización.

```bash
gh pr create --base main --head "$BRANCH"   --title "[tipo]([scope]): [descripción] (${VERSION})"   --body "[checklist real, sin tildar lo que no se hizo]"

# Solo si el PR tiene checks de GitHub Actions:
gh pr checks --watch --fail-fast
```

- Si no hay workflows, dejarlo explícito en el PR y pegar la salida de `./vendor/bin/pint --test` y `php artisan test`.
- Si el CI existe y falla: corregir en la misma rama, volver a verificar localmente y repetir. **Prohibido** quitar, saltear o marcar como skipped tests para ponerlo en verde.
- Si el CI falla por algo ajeno a la tarea: **parar y reportar** con el link del job. No mergear, no desactivar el CI, no ignorar el check.

Después de abrir o actualizar el PR:

- Enviarle a **Arquimedes** el link del PR.
- Enviarle a **Diego** el link, el diff completo (`git diff main...rama`, guardado en el entorno de trabajo y no en el repo) y un resumen de seguridad (permisos, seeders, migraciones, auth, datos, conexiones). **Nunca** pasarle tokens ni secretos.

### 6.3 — Condiciones de merge (las verifica y ejecuta Rodrigo, nunca el agente)

El PR se puede mergear **solo si todo esto es verdad**:

- [ ] Lint y tests locales en **verde** (`./vendor/bin/pint --test` y `php artisan test`), con la salida pegada en el PR.
- [ ] Si existe CI de GitHub Actions: todos los checks en **verde** sobre el último commit (no "pending", no "skipped"). Hoy no hay CI: no inventar un check.
- [ ] El AgenteReviewer revisó el PR y dejó un **veredicto** (✅ o ⚠️) con los BLOCKERs en cero. Veredicto ❌ = no se mergea.
- [ ] Si el PR toca algo de la lista de cambios sensibles (regla 8): revisión de seguridad de Diego **sin hallazgos críticos/altos abiertos**, con su veredicto registrado.
- [ ] Todos los ítems de "Verificación final" del prompt de la tarea están **tildados con evidencia**; los que no aplican, tachados con motivo.
- [ ] Si requiere permisos/seeders/migraciones o cambios en workers/queues: figuran en "Notas de deploy" del PR. El deploy no forma parte del merge.
- [ ] Rodrigo autorizó explícitamente el merge de este PR.

**Después del merge, solo Rodrigo** (nunca el Programador ni ningún otro agente) mueve el prompt de `en_proceso/` a `completados/`, marca la versión como completada en `STATUS.md`/`ROADMAP.md`/`CHANGELOG.md` y **crea el tag** `vX.Y.Z` sobre el commit de merge. El Programador **no crea el tag**, ni siquiera después de que el PR ya esté mergeado. El deploy al VPS es una decisión aparte de Rodrigo.

---

## PASO 7 — STATUS.md (dentro de la rama feature, antes del PR)

Antes de abrir el PR (PASO 6.1), actualizá `STATUS.md` en la **rama feature** (nunca en `main`):

- **Versión en revisión:** la versión de este PR (con número de PR cuando exista). La "versión actual" cambia recién cuando Rodrigo mergea.
- **Cola de prompts:** reflejar `en_proceso/` con esta versión.
- **Próximo paso:** "Esperando Reviewer, [Diego si aplica] y merge de Rodrigo".
- **Última actualización:** fecha de hoy.
- **Rama de integración:** `main`.

No hay `git push origin main` en este workflow.

---

## PASO 8 — Reporte de completado

```
🔍 EN REVISIÓN: [VERSION] — [descripción breve]
📁 Prompt: agent-bootstrap/prompts/en_proceso/[ARCHIVO] (se mueve a completados/ después del merge)
🌿 Rama: [BRANCH] → PR #[N] hacia main (SIN MERGEAR, SIN TAG, SIN DEPLOY)
🟢/⚪ CI: [estado real y link, o "este repo no tiene workflows de GitHub Actions"]
🧪 Tests locales: [N pasando / N fallando] — PHP [versión usada]
👀 Pendiente: AgenteReviewer, [Diego si es cambio sensible], merge de Rodrigo
📋 Notas de deploy: [seeders / permission:cache-reset / migraciones / workers / ninguna]
```

---

## PASO 8.5 — Checkpoint interactivo ⚠️ OBLIGATORIO

> **No avanzar al PASO 9 sin pasar por este checkpoint.**
> **El agente DEBE esperar instrucción explícita del usuario.**
> Si el trabajo viene por Arquimedes, el reporte va a Arquimedes; no arrancar otro prompt solo.

### A) Resumen de progreso de la sesión

```
══════════════════════════════════════════════════
📊 CHECKPOINT — Estado de la sesión
══════════════════════════════════════════════════

🏁 Versiones dejadas en PR en esta sesión (no mergeadas):
   1. [VERSION_1] — [descripción breve] — PR #[N]
   2. [VERSION_2] — [descripción breve] — PR #[N]

⏱️  Tiempo acumulado: [estimación]

📈 Avance general:
   - Completados totales: [N] en prompts/completados/
   - Pendientes restantes: [M] en prompts/pendientes/
   - En proceso por otros agentes: [K]

🔧 Estado técnico:
   - Build (npm run build, si aplicó): ✅/❌/no aplicó
   - Tests (`php artisan test`):      ✅/❌ ([N] tests pasando)
   - Lint (`pint --test`):            ✅/❌
   - Tipado / PHPStan:                no hay en este repo
══════════════════════════════════════════════════
```

### B) Sugerencias de cómo seguir

```
💡 SUGERENCIAS PARA CONTINUAR:

   Opción 1 (natural): [NEXT_VERSION] — [nombre]
      → Es el siguiente en orden. [justificación]

   Opción 2 (estratégica): [ALT_VERSION] — [nombre]
      → [justificación]

   Opción 3 (parar): Detener la sesión
      → [justificación si aplica]

   ⚠️ Contexto:
      - [Deps próximas a desbloquearse]
      - [Prompts que dependen de lo recién dejado en PR]
      - [Riesgos o consideraciones técnicas detectadas]
      - Pregunta abierta: ¿Rodrigo quiere crear la rama develop?
```

### C) Esperar al usuario

```
🤔 ¿Cómo seguimos?
   → Escribí el número de opción o indicame qué preferís.
   → Podés cambiar prioridad, pedir detalle de algún prompt, o parar.
```

---

## PASO 9 — Continuar según indicación del usuario

- **Continuar** → volver al PASO 1 con el prompt elegido (solo si hay uno libre y el anterior ya tiene PR)
- **Parar** → reportar resumen final y detenerse
- **Cambio de dirección** → adaptar el plan y volver al PASO 1

Condiciones de parada automática (si el usuario no responde):

- No quedan prompts en `pendientes/` con las 3 verificaciones en verde
- Todos los prompts disponibles bloqueados por deps insatisfechas
- Error irrecuperable después de 2 intentos
- El prompt actual pide aprobación, toca producción o datos reales

```
🏁 AGENTE DETENIDO
Motivo: [no hay más prompts / deps bloqueadas / error / espera de aprobación]
Último PR abierto: [VERSION] — [link]
Pendientes bloqueados: [lista con qué dep falta a cada uno]
```

---

## Reglas de coordinación multi-agente

1. **Nunca** ejecutes un prompt con rama activa en origin — otro agente lo tiene
2. **Siempre** pusheá la rama antes de tocar código
3. **Si encontrás** `en_proceso/` con archivo pero sin rama en origin → el agente anterior crasheó. Podés tomar el prompt: moverlo a `pendientes/` y empezar de cero
4. **Los tags de git en `main` son la fuente de verdad** de qué está completado — no los archivos en carpetas por sí solos. Un tag sin merge a `main` no se toma como completado.
5. **Máximo 1 prompt por agente** a la vez — terminá el actual (PR abierto) antes de tomar otro
6. **Un tag `vX.Y.Z` o un archivo en `completados/` solo existen después de que Rodrigo mergeó el PR.** Si ves un tag sin merge, no lo tomes como "completado".
7. **Nunca** pushees a `main`. **Nunca** mergees. **Nunca** despliegues. **Nunca** borres la rama de la tarea. **Nunca** crees `develop` por tu cuenta.
8. **Antes de tomar una tarea**, si existiera CI sobre `main`, verificá que esté en verde. Si está en rojo por algo anterior, avisá antes de empezar. Hoy no hay CI.

---

## ⚠️ Notas importantes de este repo

> **Permisos y seeders (OBLIGATORIO):** Cada vez que agregues o modifiques roles, permisos o middleware en rutas:
> 1. Actualizá `database/seeders/RolesAndPermissionsSeeder.php` (es el seeder de permisos de este repo; no hay un seeder de RRHH).
> 2. En local, con base desechable o de desarrollo: `php artisan db:seed --class=RolesAndPermissionsSeeder`
> 3. **Siempre** limpiar cache después: `php artisan permission:cache-reset` y `php artisan cache:clear`
> 4. Actualizá las vistas con `@can` / `@role` para ocultar botones o secciones
>
> Roles actuales: `super_admin`, `analyst`, `client_admin`, `client_viewer`.
> Permisos actuales: `clients.manage`, `users.manage`, `connections.manage`, `entitlements.manage`, `dashboards.configure`, `dashboard.financiero.view`, `dashboard.impuestos.view`.
>
> No alcanza con crear el permiso via tinker — debe quedar en el seeder para que sea reproducible.
> Sin limpiar cache, Spatie puede devolver **403 con datos stale**.

> **Conexiones y secretos:** `ClientConnection.config` se guarda cifrado. La pantalla no vuelve a mostrar la API key (tampoco con `old('api_key')` ni en errores). Los tests no deben imprimir secretos. El alta pública (`/register`) está cerrada a propósito (404); no reabrirla sin un prompt explícito de Rodrigo.

> **Datos:** solo ficticios. Si hace falta un cliente, conexión o factura de prueba, inventarlos. Si el prompt exige datos reales de un cliente del estudio, frenar y avisar a Arquimedes.

> **Archivos que STATUS menciona y todavía no existen:** `BLUEPRINT.md`. No inventarlo en una tarea que no lo pide. Es **A definir por Rodrigo**.

> **AGENTS.md y CLAUDE.md** de la raíz, al 2026-11-30, son el placeholder de Laravel Boost, no las reglas de este proyecto. Las reglas que rigen están en `.agents/`. Qué hacer con esos placeholders es **A definir por Rodrigo**.
