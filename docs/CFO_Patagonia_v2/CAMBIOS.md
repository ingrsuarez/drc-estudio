# CFO Patagonia — cambios de la versión 2

Trabajo hecho sobre una copia. La carpeta original `/workspace/web_review/CFO_Patagonia/` no se modificó. Esta versión no está publicada.

## Qué cambió

### Imágenes y marca
- Fondo blanco del logo y del isotipo eliminado de forma limpia (solo el fondo, no el recorte de las montañas). Exportados en tamaño 2x: logo 480×160 px y isotipo 128×136 px, en WebP con fallback PNG.
- Favicon chico: `assets/favicon.svg`, `assets/favicon-32.png`, `assets/favicon.ico` (16/32/48) y `assets/apple-touch-icon.png` (180×180), todos con campo claro para que el isotipo se lea.
- El pie ya no usa el rectángulo blanco alrededor del logo completo. En su lugar: isotipo sobre una pastilla clara compacta (el lockup está diseñado para fondos claros; el navy del isotipo no contrastaría sobre el pie oscuro) y el nombre en texto blanco.

### Contacto
- Mail, teléfono y WhatsApp visibles en la sección de contacto y en el pie, con comentarios en el HTML sobre cómo completarlos.
- Botón flotante de WhatsApp (`https://wa.me/[COMPLETAR_WHATSAPP]`) en `index.html` y `privacidad.html`.

### Formulario y privacidad
- Estructura lista para conectar: `action="[COMPLETAR_FORM_ENDPOINT]"` y constante `FORM_ENDPOINT` en `script.js` (Formspree o backend). Si el marcador sigue, no se envía nada a un servidor.
- Se quitaron los textos de “versión demostrativa” del pie y del formulario. El botón pasó a “Solicitar diagnóstico”.
- Casilla de consentimiento obligatoria, con enlace a `privacidad.html`.
- `privacidad.html` con texto base de la Ley 25.326 y marcadores del responsable.

### Diferenciales
- Tango Gestión (integración y tableros de solo lectura) en el servicio Automatización e IA y en un recuadro de la sección de tecnología.
- El lead ancla “pymes de la Patagonia”.
- Bloque “Quién está detrás” con Cr. Daniel Coñumilla, contador público, y biografía `[COMPLETAR_BIO]`.
- Bloque de casos y testimonios con tres tarjetas marcadas “Para completar”. No se inventaron casos.


### Portal de clientes (prototipo local, 13/11/2026)
- Botón «Acceso clientes» en el menú de `index.html` y `privacidad.html`, y en el pie.
- `clientes/login.html`: ingreso simulado en el navegador, cuenta `demo@cfopatagonia.com.ar` / `demo`, aviso de demo y nota de la Ley 25.326.
- `clientes/tablero.html`: tablero de una empresa ficticia de Oil & Gas, con datos de ejemplo, selector de moneda, gráficos, comentario de CFO y descarga de PDF por impresión.
- `clientes/00_LEEME_portal.md`: arquitectura recomendada para producción en Hostinger. Nada de esto está publicado.

### Accesibilidad
- CTA naranja y su hover, teal de texto chico, disclaimer y microtextos del tablero ajustados a contraste AA (4,5:1 o más), sin cambiar la paleta de marca.
- `aria-controls="demo-panel"` en las pestañas del tablero.
- El ícono del menú pasa a una cruz al abrir.
- CTA visible en el header móvil como botón compacto “Diagnóstico”.

### Fuente, SEO y textos
- Inter variable autoalojada (`fonts/InterVariable.woff2`, licencia SIL OFL en `fonts/OFL.txt`) con `@font-face` y `font-display: swap`.
- `og:image` 1200×630 (`assets/og-image.png` y `.webp`) con logo y lema; `og:url` y canonical con `[COMPLETAR_DOMINIO]`; `og:locale` `es_AR`; meta description que menciona pymes de la Patagonia; JSON-LD `ProfessionalService` con marcadores.
- “Hola, CEO” → “Vista general”. “Inteligencia de negocio” → “Inteligencia de negocios”. El rótulo “Últimos 12 meses” ya no parece un desplegable (se quitó la flecha y el estilo de selector).

---

## Marcadores para completar

Reemplazar cada marcador por el dato real. No publicar el sitio con estos corchetes a la vista.

| Marcador | Dónde | Qué completar |
|---|---|---|
| `[COMPLETAR_DOMINIO]` | `index.html` líneas 9, 14, 15, 19, 26 (comentario), 33 y 34 (JSON-LD). `privacidad.html` líneas 9 y 13. | URL pública sin barra final, p. ej. `https://www.ejemplo.com`. Usar la misma en canonical, Open Graph e imagen. |
| `[COMPLETAR_EMAIL]` | `index.html`: JSON-LD (línea 36), lista de contacto (247), pie (276) y el mensaje de `script.js` (línea 100) si el formulario aún no está conectado. `privacidad.html`: responsable, consentimiento y derechos (63, 76, 86). | Correo oficial del estudio. Actualizar también los `mailto:`. |
| `[COMPLETAR_TELEFONO]` | `index.html`: JSON-LD (35), contacto (248) y pie (277). `privacidad.html` (64). | Teléfono con código de país. Actualizar también los `href="tel:…"`. |
| `[COMPLETAR_WHATSAPP]` | `index.html`: contacto (249), comentario (283) y botón flotante (284). `privacidad.html` (botón flotante). Pie de `index.html` (278). | Número internacional sin `+` ni espacios, p. ej. `5492991234567`, para `https://wa.me/…`. |
| `[COMPLETAR_DIRECCION]` | `index.html` JSON-LD (40). `privacidad.html` (62). | Calle y número, o el domicilio legal. Neuquén ya está indicado. |
| `[COMPLETAR_FORM_ENDPOINT]` | `index.html` (action del formulario, ~251). `script.js` línea 83 (`const FORM_ENDPOINT`). `privacidad.html` (79, destinatarios). | URL de Formspree (`https://formspree.io/f/xxxxx`) o del backend que reciba POST. Completar los tres lugares con el mismo valor. |
| `[COMPLETAR_BIO]` | `index.html` línea 221, bloque “Quién está detrás”. | Biografía profesional de Cr. Daniel Coñumilla. No inventar trayectoria ni clientes. |
| `[COMPLETAR_CASO_1_EMPRESA]`, `[COMPLETAR_CASO_1_INDUSTRIA]`, `[COMPLETAR_CASO_1_TESTIMONIO]`, `[COMPLETAR_CASO_1_RESULTADO]` | `index.html` línea 235 | Caso o testimonio 1, solo con autorización del cliente. |
| `[COMPLETAR_CASO_2_EMPRESA]`, `[COMPLETAR_CASO_2_INDUSTRIA]`, `[COMPLETAR_CASO_2_TESTIMONIO]`, `[COMPLETAR_CASO_2_RESULTADO]` | `index.html` línea 236 | Caso o testimonio 2, solo con autorización. |
| `[COMPLETAR_CASO_3_EMPRESA]`, `[COMPLETAR_CASO_3_INDUSTRIA]`, `[COMPLETAR_CASO_3_TESTIMONIO]`, `[COMPLETAR_CASO_3_RESULTADO]` | `index.html` línea 237 | Caso o testimonio 3, solo con autorización. Si no hay tres, ocultar o borrar la tarjeta vacía. |
| `[COMPLETAR_RESPONSABLE]` | `privacidad.html` línea 60 | Nombre o razón social del responsable del tratamiento. |
| `[COMPLETAR_CUIT]` | `privacidad.html` línea 61 | CUIT del responsable. |
| `[COMPLETAR_PLAZO_CONSERVACION]` | `privacidad.html` línea 83 | Plazo de guarda de las consultas (p. ej. 12 meses). |
| `[COMPLETAR_FECHA_POLITICA]` | `privacidad.html` línea 95 | Fecha de esta versión de la política. |

Los números de línea pueden correr un poco si se edita el archivo; buscar el marcador entre corchetes.

## Peso (archivos del sitio)

- Versión 1 (original): 914.216 bytes (892,8 KB). Solo el logo y el isotipo sumaban 832,3 KB. La homepage transfería unos 890,5 KB.
- Versión 2: 422.642 bytes (412,7 KB) en 22 archivos, un 54 % menos en el paquete. Logo: 51,9 KB PNG / 24,9 KB WebP (480×160). Isotipo: 12,9 KB PNG / 5,2 KB WebP (128×136). Se suman Inter variable (65,7 KB), favicons, `og-image` (111 KB PNG / 22,4 KB WebP) y `privacidad.html`.
- Transferencia típica de la homepage (HTML, CSS, JS, WebP, SVG, fuente y favicon): 173,9 KB, un 80 % menos que en la versión 1.
