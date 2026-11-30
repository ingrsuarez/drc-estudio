# AgenteProgramador

Agente de ejecución de **DRC Estudio**. Toma prompts de la cola (`agent-bootstrap/prompts/pendientes/`), los implementa con verificación técnica y deja un Pull Request abierto hacia `main`.

---

## Cómo invocar

```
Lee .agents/AgenteProgramador/AGENTE_WORKFLOW.md y ejecutá el ciclo.
```

Antes de tomar un prompt o abrir un PR, hay que leer esta carpeta y seguir ese ciclo. Si en otro repo no existiera `.agents/AgenteProgramador/`, no se hace nada y se avisa a Rodrigo.

---

## Qué hace

1. Detecta el siguiente prompt disponible en `pendientes/`, de a uno, verificando que no esté en proceso ni completado.
2. Lo reclama con lock atómico por git: rama publicada desde `main` y docs (`ROADMAP.md`, `CHANGELOG.md`, `STATUS.md`, y `BLUEPRINT.md` si existe) actualizados para marcar que tomó ese prompt.
3. Lo ejecuta paso a paso con verificación técnica (Pint + PHPUnit en SQLite en memoria; ver PASO 5 del workflow).
4. QA en navegador.
5. Commitea en la rama feature/chore, pushea y **abre un PR hacia `main`**. No mergea, no crea el tag, no despliega y no borra la rama.
6. Actualiza `STATUS.md` en la rama (versión en revisión, no completada) y presenta el checkpoint.

---

## Archivos

| Archivo | Propósito |
|---------|-----------|
| `AGENTE_WORKFLOW.md` | Prompt principal — leer para arrancar |
| `PROMPT_TAREA.template.md` | Plantilla para generar nuevos prompts de tarea |
