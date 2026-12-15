# AgenteQA

Agente de control de calidad de **DRC Estudio**. Ejecuta tests, verifica en el navegador y genera prompts de fix para el Programador. No modifica código de la aplicación.

---

## Cómo invocar

### Por el humano

```
Lee .agents/AgenteQA/AGENTE_QA.md y ejecutá el ciclo de QA.
```

```
Lee .agents/AgenteQA/AGENTE_QA.md y hacé QA del módulo [nombre].
```

```
Lee .agents/AgenteQA/AGENTE_QA.md y hacé QA de la versión [vX.Y.Z].
```

### Por el AGENTE_CEO

```
[DELEGANDO A AGENTE_QA]
Lee .agents/AgenteQA/AGENTE_QA.md.
Scope: [versión recién completada o en PR / módulo / completo].
Cuando termines, reportá el resultado de vuelta al AGENTE_CEO.
```

---

## Qué produce

| Output | Ubicación |
|--------|-----------|
| Reporte de QA | Impreso en el chat / guardado si se pide |
| Prompts de bugs críticos y altos | `agent-bootstrap/prompts/pendientes/fix-*.md` (vía PR a `main`, no directo) |

---

## Archivos de referencia

| Archivo | Propósito |
|---------|-----------|
| `AGENTE_QA.md` | Prompt principal — leer para arrancar |
| `CHECKLIST_QA.md` | Checklist de verificación por módulo |
| `routes/web.php` y `routes/auth.php` | Fuente de rutas (no hay BLUEPRINT.md todavía) |
| `database/seeders/RolesAndPermissionsSeeder.php` | Roles y permisos |
