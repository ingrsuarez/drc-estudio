# DESIGN SYSTEM — DRC Estudio

> Referencia de componentes, estilos y patrones visuales **que hoy existen en el repo**.
> Fuente de verdad del AGENTE_DESIGNER. No inventar un sistema de marca que no está implementado.

Última revisión: 2026-11-30, sobre `main` @ ddb73c0 (v0.2.0).

---

## Stack visual (real)

| Tecnología | Rol | Notas |
|-----------|-----|-------|
| **Tailwind CSS** | Utilidades | Configurado con `tailwind.config.js` (estilo v3) + plugin `@tailwindcss/forms`. `resources/css/app.css` solo declara `@tailwind base/components/utilities`. `package.json` también lista `@tailwindcss/vite` ^4: **no migrar** a CSS-first (`@theme`) sin un prompt explícito. |
| **Livewire 3 + Volt** | Componentes reactivos | Auth y perfil de Breeze están en Volt (`resources/views/livewire/`). El padrón, conexiones, entitlements y tableros son controladores + Blade. |
| **Vite** | Build | `npm run dev` / `npm run build`. Entradas: `resources/css/app.css`, `resources/js/app.js`. |
| **Figtree** | Tipografía | Cargada desde fonts.bunny.net en los layouts. `fontFamily.sans` en `tailwind.config.js`. |
| **Alpine** | — | Breeze puede traer algo vía Livewire. No hay un stack de iconos (Bootstrap Icons, etc.) declarado en `package.json`. **A definir por Rodrigo** si se adopta un set de iconos. |

No hay Chart.js, Tom Select ni typography plugin en este repo. Los tableros actuales son KPIs y tablas Blade, no un editor de widgets (eso es v0.7.0 en el ROADMAP).

---

## Identidad visual

Hoy la UI es la de **Laravel Breeze** por defecto:

- Fondo de app: `bg-gray-100`
- Header: `bg-white shadow`
- Contenedor: `max-w-7xl mx-auto`
- Botón primario: `bg-gray-800` / hover `bg-gray-700`, focus ring `indigo-500`, texto blanco en mayúsculas
- No hay logo de marca propio más allá de `x-application-logo` de Breeze
- Locale: `es` / `es_AR` en `.env.example`

**Paleta, logo y tono de marca del estudio: A definir por Rodrigo.** Hasta entonces, no introducir una paleta paralela ni un redesign completo en una tarea que no lo pida. Reusar los componentes y clases que ya están.

---

## Layouts disponibles

### App (`resources/views/layouts/app.blade.php`)

- Navegación Livewire: `livewire/layout/navigation.blade.php`
- Header opcional (`$header`) blanco con sombra
- Área de contenido
- Uso: sesión autenticada (dashboard, perfil, admin, tableros)

### Guest (`resources/views/layouts/guest.blade.php`)

- Uso: login y recupero de clave (Breeze)

No hay layout admin con sidebar ni portal separado. El estudio y el cliente comparten el layout app y se diferencian por roles y por lo que muestra el dashboard.

---

## Componentes Blade existentes

Todos en `resources/views/components/`:

| Componente | Uso |
|------------|-----|
| `primary-button` | Acción principal (submit) |
| `secondary-button` | Acción secundaria |
| `danger-button` | Acción destructiva / peligrosa |
| `text-input`, `input-label`, `input-error` | Formularios |
| `modal` | Diálogos |
| `dropdown`, `dropdown-link` | Menús |
| `nav-link`, `responsive-nav-link` | Navegación |
| `application-logo` | Logo (default Breeze) |
| `action-message`, `auth-session-status` | Feedback |

Preferir estos componentes antes de crear otros. Si hace falta uno nuevo, documentarlo en el DISEÑO_* y reutilizar el estilo de Breeze.

---

## Áreas de la aplicación

| Área | Rutas | Quién la usa |
|------|-------|----------------|
| Auth | `/login`, recupero, perfil. `/register` está cerrada (404) | Todos |
| Dashboard | `/dashboard` | Estudio o cliente, según rol |
| Clientes | `/admin/clients` | `super_admin`, `analyst` |
| Entitlements | `/admin/clients/{client}/entitlements` | Estudio |
| Conexiones | `/admin/clients/{client}/connections` | Estudio con `connections.manage` |
| Tableros | `/tableros/{dashboard}` | Quien tenga el entitlement y el permiso de vista |

Pantallas sensibles: en conexiones, el campo de API key nunca se rellena con el valor guardado ni con `old()`.

---

## Principios

1. Consistencia con Breeze hasta que exista una marca definida.
2. El estudio y el cliente no deben ver las mismas acciones: ocultar con `@role` / `@can`.
3. No mostrar secretos. No pedir datos reales en mockups: usar clientes y cifras ficticias.
4. Los tableros pueden estar vacíos hasta el sync de Labit (v0.3.0): diseñar el empty state, no fingir un gráfico lleno como si ya hubiera warehouse.
5. Desktop primero; el checklist de QA pide una pasada de responsividad básica.
