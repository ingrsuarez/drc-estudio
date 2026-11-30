# AgenteReviewer

Agente de revisión de código de **DRC Estudio**. Inspecciona diffs, detecta problemas de calidad, seguridad y consistencia, y deja un veredicto antes del merge. No mergea.

---

## Cómo invocar

### Por el humano

```
Lee .agents/AgenteReviewer/AGENTE_REVIEWER.md y revisá el último diff.
```

```
Lee .agents/AgenteReviewer/AGENTE_REVIEWER.md y revisá los cambios de la versión [vX.Y.Z].
```

### Por el AGENTE_CEO

```
[DELEGANDO A AGENTE_REVIEWER]
Lee .agents/AgenteReviewer/AGENTE_REVIEWER.md.
Scope: [diff de vX.Y.Z / rama feature/vX.Y.Z-slug / PR #N].
Cuando termines, reportá el resultado al AGENTE_CEO.
```

---

## Qué produce

| Output | Descripción |
|--------|-------------|
| Reporte de revisión | Impreso en el chat con severidad: BLOCKER / WARNING / SUGGESTION |
| Prompts de fix críticos | `agent-bootstrap/prompts/pendientes/fix-*.md` si hay BLOCKERs (vía PR, no directo a `main`) |

---

## Diferencia con AgenteQA

| | AgenteQA | AgenteReviewer |
|---|---|---|
| **Revisa** | Comportamiento funcional | Código fuente |
| **Herramientas** | Tests automáticos + navegador | git diff + análisis estático |
| **Output** | Bugs funcionales | Problemas de calidad/seguridad |
| **Cuándo** | Después de implementar o al dejar el PR | Antes de que Rodrigo mergee |
