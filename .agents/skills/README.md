# Skills de agentes — DRC Estudio

Skills genéricas de UI/responsive, para usar cuando una tarea toca la interfaz.

Ninguna skill de este repo instala software, ni descarga ni ejecuta instrucciones remotas. Una skill nueva (o una actualización de estas) entra **solo** por un PR a `.agents/`, con revisión de Diego.

## Disponibles

| Skill | Uso |
|-------|-----|
| `responsive-design` | Layouts, breakpoints y contenedores fluidos |
| `web-design-guidelines` | Criterios de UI/UX a partir de la copia local en `web-design-guidelines/references/command.md` |

## Qué no está (a propósito)

- **`find-skills`:** se sacó en la r2 de este PR. En los otros repos esa skill buscaba e instalaba paquetes remotes de forma global y sin confirmación, fuera de `.agents/` y sin pasar por un PR. Si hace falta una skill nueva, se propone y se agrega con un PR a `.agents/`, revisado por Diego. No se instalan skills desde fuera del repositorio.
- **`tailwind-design-system`** (space11 / metabolom / arquime / santacruz): esa skill está pensada para Tailwind CSS v4 con configuración CSS-first (`@theme`). Este repo usa `tailwind.config.js` (estilo v3), PostCSS y las clases de Laravel Breeze. No migrar la herramienta de build sin un prompt explícito de Rodrigo.
- **`ui-ux-pro-max`:** en los otros repos los archivos `data` y `scripts` son stubs rotos o están vacíos. No aporta una fuente de verdad usable acá.
- **`AgenteMarketing`:** existe en space11 y metabolom (productos de cara al paciente). DRC Estudio es una plataforma B2B del estudio contable. No aplica por ahora.
- **`AgentePreparadorF931`:** es específico de arquime-erp (formulario F.931). No aplica.

La referencia visual de este proyecto es `.agents/AgenteDesigner/DESIGN_SYSTEM.md`, no esas skills.

La UI de DRC es **Blade + Livewire 3 + Volt**, no Vue.
