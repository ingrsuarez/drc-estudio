# AgenteDesigner

Agente de diseño web de **DRC Estudio**. Piensa la UI/UX antes de que el programador toque código, y recomienda mejoras de diseño en interfaces existentes. No escribe código de la aplicación.

---

## Cómo invocar

### Por el humano

```
Lee .agents/AgenteDesigner/AGENTE_DESIGNER.md y diseñá la UI de [descripción de pantalla o feature].
```

```
Lee .agents/AgenteDesigner/AGENTE_DESIGNER.md y revisá el diseño del módulo [nombre].
```

### Por el AGENTE_CEO o el AGENTE_PM

```
[DELEGANDO A AGENTE_DESIGNER]
Lee .agents/AgenteDesigner/AGENTE_DESIGNER.md.
Modo: [nueva pantalla / mejora existente / auditoría].
Contexto: [descripción de lo que se va a construir o mejorar].
Cuando termines, reportá el documento de diseño.
```

---

## Qué produce

| Output | Descripción |
|--------|-------------|
| Documento de diseño (`DISEÑO_[VERSION].md`) | Wireframe, componentes, estados, decisiones de UX |
| Imágenes de mockup | Solo cuando la complejidad lo justifica |

---

## Archivos de referencia

| Archivo | Propósito |
|---------|-----------|
| `AGENTE_DESIGNER.md` | Prompt principal — leer para arrancar |
| `DESIGN_SYSTEM.md` | Referencia de layouts, componentes y estilos **reales** de este repo |
| `routes/web.php` y vistas en `resources/views/` | Fuente de pantallas (no hay BLUEPRINT.md todavía) |
