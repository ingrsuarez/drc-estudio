# Skills de agentes — DRC Estudio

Skills genéricas de UI/responsive copiadas de los otros repos, para usar cuando una tarea toca la interfaz.

## Disponibles

| Skill | Uso |
|-------|-----|
| `find-skills` | Buscar skills instalables cuando haga falta una capacidad que no está acá |
| `responsive-design` | Layouts, breakpoints y contenedores fluidos |
| `web-design-guidelines` | Criterios generales de UI/UX |

## Qué no se copió (a propósito)

- **`tailwind-design-system`** (space11 / metabolom / arquime / santacruz): esa skill está pensada para Tailwind CSS v4 con configuración CSS-first (`@theme`). Este repo usa `tailwind.config.js` (estilo v3), PostCSS y las clases de Laravel Breeze. No migrar la herramienta de build sin un prompt explícito de Rodrigo.
- **`ui-ux-pro-max`**: en los otros repos los archivos `data` y `scripts` son stubs rotos o están vacíos. No aporta una fuente de verdad usable acá.
- **`AgenteMarketing`**: existe en space11 y metabolom (productos de cara al paciente). DRC Estudio es una plataforma B2B del estudio contable. No aplica por ahora.
- **`AgentePreparadorF931`**: es específico de arquime-erp (formulario F.931). No aplica.

La referencia visual de este proyecto es `.agents/AgenteDesigner/DESIGN_SYSTEM.md`, no esas skills.

La UI de DRC es **Blade + Livewire 3 + Volt**, no Vue.
