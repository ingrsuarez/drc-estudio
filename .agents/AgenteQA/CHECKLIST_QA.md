# CHECKLIST QA — Módulos de DRC Estudio

> Referencia para el AGENTE_QA. Cada ítem debe verificarse en el navegador.
> Rutas: `routes/web.php` y `routes/auth.php`. Permisos: `database/seeders/RolesAndPermissionsSeeder.php`.
> `BLUEPRINT.md` todavía no existe (A definir por Rodrigo).
>
> Usuarios demo locales (password en `README.md`, solo ficticios):
> - Estudio: `admin@drc-estudio.test` (`super_admin`)
> - Cliente: `cliente@demo.test` (`client_admin`)

---

## Cómo usar este checklist

- Marcar ✅ si pasa, ❌ si hay bug, ⚠️ si hay advertencia menor.
- Verificar **siempre con dos usuarios**: uno con el permiso o rol correcto y otro sin él.
- Si un módulo no fue modificado en el scope actual, puede marcarse como `⏭ no en scope`.

---

## Acceso y autenticación

| Check | URI | Descripción |
|-------|-----|-------------|
| [ ] | `/login` | Formulario carga; credenciales correctas redirigen al dashboard |
| [ ] | `/login` | Credenciales incorrectas muestran error sin romper |
| [ ] | logout | Cierra sesión y redirige al login |
| [ ] | `/register` | El alta pública está **cerrada**: debe responder 404. No reabrirla. |
| [ ] | recupero de clave | Flujo de Breeze funciona en local |
| [ ] | `/profile` | El usuario autenticado edita perfil y contraseña |

---

## Panel de inicio

| Check | URI | Descripción |
|-------|-----|-------------|
| [ ] | `/dashboard` | El estudio ve el panel del estudio; el cliente ve el panel del cliente. Sin 500. |
| [ ] | `/dashboard` | Un invitado es redirigido al login |

---

## Padrón de clientes (solo estudio)

Roles: `super_admin` y `analyst`. Un `client_admin` o `client_viewer` recibe 403.

| Check | URI | Descripción |
|-------|-----|-------------|
| [ ] | `/admin/clients` | Listado de clientes |
| [ ] | `/admin/clients/create` | Alta de cliente (datos ficticios) |
| [ ] | `/admin/clients/{client}/edit` | Edición. No hay `destroy`: el cliente no se borra. |
| [ ] | mismas rutas con rol de cliente | 403 |

---

## Entitlements / tableros asignados (solo estudio)

| Check | URI | Descripción |
|-------|-----|-------------|
| [ ] | `/admin/clients/{client}/entitlements` | Listado y asignación de plantillas (Financiero, Impuestos) |
| [ ] | toggle de entitlement | Activa o desactiva sin borrar |
| [ ] | rol de cliente | 403 |

---

## Conexiones del cliente (estudio, permiso `connections.manage`)

| Check | URI | Descripción |
|-------|-----|-------------|
| [ ] | `/admin/clients/{client}/connections` | Listado de conexiones del cliente |
| [ ] | alta | Guarda nombre, conector (`labit` hoy) y config. La API key no reaparece después. |
| [ ] | edición | El campo de la clave queda vacío. Si ya hay clave, el texto dice que hay una guardada. Ni `old('api_key')` ni errores de validación la muestran. |
| [ ] | probar conexión | Actualiza el estado sin tocar la fecha de última sincronización |
| [ ] | sincronizar | Encola el job solo si la conexión está activa. No hay `destroy`: la baja es desactivar. |
| [ ] | conexión de otro cliente en la URL | 404 |
| [ ] | usuario de cliente o sin `connections.manage` | 403 |

---

## Tableros del cliente

Permisos de vista: `dashboard.financiero.view`, `dashboard.impuestos.view`. Hasta v0.3.0 el warehouse puede estar vacío (KPIs en cero, tabla de impuestos vacía): eso no es un bug si no hubo sync.

| Check | URI | Descripción |
|-------|-----|-------------|
| [ ] | `/tableros/{dashboard}` | Carga la ficha del tablero asignado y activo |
| [ ] | tablero sin entitlement activo | No se muestra o se deniega el acceso |
| [ ] | usuario sin el permiso de esa plantilla | 403 |

---

## Permisos transversales

| Check | Descripción |
|-------|-------------|
| [ ] | `super_admin` accede a clientes, conexiones, entitlements y tableros |
| [ ] | `analyst` opera clientes, conexiones, entitlements y tableros; no se le asigna `users.manage` en el seeder actual |
| [ ] | `client_admin` ve tableros asignados; 403 en `/admin/*` |
| [ ] | `client_viewer` solo lectura de tableros asignados; 403 en `/admin/*` |
| [ ] | El permiso `users.manage` existe en el seeder y **todavía no tiene pantalla** (está en el backlog del ROADMAP). No reportar como bug de una versión que no lo implementa. |

---

## Seguridad y datos

| Check | Descripción |
|-------|-------------|
| [ ] | No aparecen API keys, tokens ni passwords en HTML, logs visibles o mensajes de error |
| [ ] | Los datos de prueba son ficticios |
| [ ] | `/register` sigue en 404 |
