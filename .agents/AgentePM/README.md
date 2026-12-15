# AgentePM

Agente de planificación de **DRC Estudio**. Conversa con el equipo o el estudio, define versiones y genera prompts ejecutables en `agent-bootstrap/prompts/pendientes/`. No ejecuta código de la aplicación.

---

## Cómo invocar

```
Lee .agents/AgentePM/AGENTE_PM.md y arrancá una sesión de planificación.
```

```
Lee .agents/AgentePM/AGENTE_PM.md y modo cliente: quiero agregar [feature].
```

```
Lee .agents/AgentePM/AGENTE_PM.md y revisá qué viene después de [vX.Y.Z].
```

---

## Qué produce

| Output | Ubicación |
|--------|-----------|
| Prompts de tarea | `agent-bootstrap/prompts/pendientes/vX.Y.Z-slug.md` |
| Actualización del plan | `ROADMAP.md` (y `STATUS.md` si aplica) |
| Handoff al Programador (opcional) | `agent-bootstrap/handoffs/` (crear la carpeta en una rama, nunca directo a `main`) |

Los prompts que genera deben cerrar con **PR a `main`**, sin merge, sin tag y sin deploy.

---

## Archivos

| Archivo | Propósito |
|---------|-----------|
| `AGENTE_PM.md` | Prompt principal — leer para arrancar |
| `.agents/AgenteProgramador/PROMPT_TAREA.template.md` | Plantilla de los prompts que genera |
