# AgenteCEO

Agente orquestador de **DRC Estudio**. Lee el estado, presenta el panorama y delega al PM (planificación), Programador (ejecución), QA (calidad), Reviewer (revisión de código) o Designer (diseño).

---

## Cómo invocar

```
Lee .agents/AgenteCEO/AGENTE_CEO.md y arrancá.
```

---

## Qué hace

| Modo | Descripción |
|------|-------------|
| Ejecución | Delega al AgenteProgramador para tomar la próxima versión de la cola y dejar un PR a `main` |
| Planificación | Delega al AgentePM para definir nuevas versiones |
| QA | Delega al AgenteQA para verificar calidad |
| Diseño | Delega al AgenteDesigner para diseñar interfaces |
| Reporte | Muestra estado detallado del proyecto |
| Cierre | Resume la sesión y cierra |

El CEO no mergea, no despliega y no habla de código. El merge lo decide Rodrigo.

---

## Archivos

| Archivo | Propósito |
|---------|-----------|
| `AGENTE_CEO.md` | Prompt principal — leer para arrancar |
