# vX.Y.Z — [Nombre descriptivo de la tarea]

**VERSIÓN:** vX.Y.Z  
**SLUG:** [slug-para-la-rama]  
**DEPENDENCIAS:** [vA.B.C, vD.E.F] | ninguna  
**ESTIMACIÓN:** [30min / 1h / 2h / medio día]  
**PRIORIDAD:** [alta / media / baja]

---

## Descripción

[1-3 párrafos describiendo qué hay que hacer y por qué.
Incluir contexto de negocio / técnico necesario para entenderlo.]

---

## PASO 0 — Contexto previo a leer

> Si venís del AGENTE_WORKFLOW.md, saltear este paso — ya lo hiciste.

Leer sin ejecutar nada:
- `README.md`
- `ROADMAP.md`
- `STATUS.md`
- `CHANGELOG.md`
- `BLUEPRINT.md` (si existe; al 2026-11-30 este archivo todavía no está en el repo)
- `[archivo clave 1]`
- `[archivo clave 2]`

---

## PASO 1 — [Primera acción concreta]

[Descripción detallada de qué hacer]

```bash
# Comandos concretos si aplica
```

```
// Código a escribir/modificar si aplica
```

**Verificación:** [cómo saber que este paso está bien hecho]

---

## PASO 2 — [Segunda acción]

[Descripción]

```bash
# Comandos
```

**Verificación:** [criterio]

---

## PASO 3 — [Continuar según necesidad...]

---

## PASO N — Commit y Pull Request (sin merge, sin tag, sin deploy)

```bash
git add [archivos modificados]
git commit -m "[tipo]([scope]): [descripción concisa]

- [detalle 1]
- [detalle 2]"
git push origin feature/vX.Y.Z-[slug]
# PR hacia main (este repo no tiene develop)
gh pr create --base main --head feature/vX.Y.Z-[slug]
# Si hay checks de CI en el PR: gh pr checks --watch
```

No mergear. No crear el tag (lo crea Rodrigo después del merge). No mover este archivo a `completados/` (se mueve después del merge). No desplegar. No borrar la rama.

---

## Verificación final (todos los ítems se tildan con evidencia en el PR)

- [ ] `./vendor/bin/pint --test` en verde (resultado pegado en el PR)
- [ ] `php artisan test` en verde (resultado pegado en el PR). Requiere PHP ^8.3.
- [ ] Si más adelante existe CI de GitHub Actions: checks en verde sobre el último commit. Hoy este repo no tiene `.github/`.
- [ ] [Criterio funcional: ej. "el estudio prueba la conexión sin ver la API key"]
- [ ] PR abierto a `main`, sin merge, sin tag, sin deploy y sin borrar la rama
- [ ] ¿Toca autorización/roles/permisos/policies/middleware/seeders/composer/conexiones/`.agents`/`.github`? → marcado "REQUIERE REVISIÓN DE DIEGO"
- [ ] Notas de deploy (seeders, `permission:cache-reset`, migraciones, workers) escritas en el PR; el deploy lo hace Rodrigo
- [ ] Solo datos ficticios; ninguna API key ni secreto en el diff, el PR o los logs

---

## Notas / Consideraciones

<!-- Cualquier advertencia, edge case, o contexto adicional que el agente deba saber -->

- [Nota 1]
- [Nota 2]
