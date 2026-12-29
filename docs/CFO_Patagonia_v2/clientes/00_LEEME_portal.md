# Portal de clientes — prototipo local y arquitectura de producción

Este directorio es un prototipo para abrir en el navegador, sin servidor. No está publicado, no se conecta a Tango ni a ninguna base de clientes, y no usa credenciales reales.

**Ingreso de la demo:** `demo@cfopatagonia.com.ar` / `demo`. El control es solo en el navegador (`sessionStorage`). Cualquiera que vea esta carpeta puede entrar: no sirve para producción.

**Cómo verlo:** desde la web v2, el botón «Acceso clientes» del menú abre `clientes/login.html`. Los gráficos del tablero cargan Chart.js desde un CDN; el resto funciona sin red.

---

## Recomendación de producción (en el mismo dominio de CFO Patagonia)

Para el acceso real de clientes, la opción preferida es **(a) PHP y MySQL en el hosting actual de Hostinger**. El login y el tablero viven en la web del estudio, las contraseñas se guardan hasheadas, y el estudio carga los datos desde un extractor de Tango de **solo lectura** (o un CSV/Excel de otro sistema), nunca escribiendo en la base del cliente.

La opción **(b) Looker Studio embebido detrás del login** puede servir como herramienta interna del estudio, pero no como portal del cliente: o el informe queda con link abierto (la propuesta lo prohíbe) o el cliente tiene que entrar con una cuenta de Google, y los datos salen del hosting.

Los costos que siguen son **ESTIMACIÓN**, no un precio de paquete ni una cotización. No se publican ni se facturan así. El costo real del módulo son las horas del Cr. Daniel Coñumilla y del equipo; lo costea Hugo cuando Daniel apruebe la definición.

---

## Opción A — PHP y MySQL en el mismo hosting de Hostinger (recomendada)

El plan de hosting que ya usa el estudio (Shared, Cloud o Agency) incluye PHP, MySQL y HTTPS. El incremental de infraestructura es **ESTIMACIÓN: US$ 0 extra por mes** si no hay que subir de plan. Evita Power BI Embedded (A1, **ESTIMACIÓN: ~US$ 736 por mes**).

Qué incluye el esquema:

- Página de ingreso en `cfopatagonia…/clientes` (el dominio lo define Daniel).
- Sesiones del servidor, contraseñas con `password_hash` (bcrypt o Argon2), consultas preparadas, protección CSRF, límite de intentos de ingreso y registro de quién entra, cuándo y desde dónde.
- HTTPS obligatorio y redirección desde HTTP, con certificado del hosting.
- Perfil por empresa: el cliente solo ve su tablero.
- Carga de datos **por el estudio**, no por el cliente: CSV (o Excel) salidos del extractor de solo lectura parametrizado por versión de Tango (Delta 4, 5 y 6), o de Aconpy, Bejerman u otro mayor. Se mapean al plan de cuentas estándar del estudio.
- El tablero replica los KPI acordados (caja, cobranzas, márgenes, equilibrio, fiscal, laboral, societario) en pesos nominales, moneda constante y dólares, con fecha de corte y glosario.
- Comentario de CFO: lo firma Daniel. Si una IA ayuda a borronear, solo con cuenta empresarial del estudio, sin uso de los datos para entrenamiento.
- Entrega complementaria: PDF por correo, aprobado por Daniel, como en el piloto de la propuesta.

**ESTIMACIÓN de trabajo:** 20 a 40 horas para un primer piloto (ingreso, un tablero, carga de CSV, PDF y registro de accesos), más las horas de mapeo contable por cliente (Hugo, Jorge y Clara) y del control de calidad (Sara, Jorge, Ana, Marcelo y la firma de Daniel).

Límites: hay que construir y mantener el tablero. No tiene la riqueza visual de una herramienta de BI, pero alcanza para el piloto y mantiene datos, acceso y marca bajo el dominio del estudio.

---

## Opción B — Looker Studio embebido detrás del login

Looker Studio es gratuito para informes básicos. Looker Studio Pro, si se quisiera un control empresarial, tiene **costo por usuario (ESTIMACIÓN: confirmar en Google Cloud Billing; no usar un plan personal)**. Igual hace falta una capa de ingreso en Hostinger, porque el dominio del cliente tiene que ser el de CFO Patagonia.

Riesgos que la desaconsejan como portal:

- El embebido “público” o “cualquiera con el link” choca con la regla de no compartir links abiertos.
- El acceso restringido nativo exige cuentas de Google para el cliente y saca la experiencia del dominio del estudio.
- Los datos (planillas o extractos) quedan en infraestructura de Google: hay transferencia internacional y encargados a validar con la Ley 25.326 (Layla, con el OK de Daniel).
- Un iframe detrás de un login en PHP no blinda el informe si la URL embebida se puede copiar.
- Sigue haciendo falta el extractor, el mapeo, el QA y la firma de Daniel: se ahorra algo de gráfico, no el trabajo profesional.

Puede usarse **adentro del estudio** para armar miradas mientras el extractor se estabiliza, con datos seudonimizados y una cuenta empresarial. No reemplaza el login de la web.

---

## Qué tiene que aprobar Daniel antes de pasar de este prototipo

Nada de lo siguiente se hace sin su OK explícito. En particular, **no se sube nada a Hostinger ni se tocan bases de clientes** hasta que lo autorice.

1. Elegir la arquitectura de producción (se recomienda la opción A) y autorizar el desarrollo sobre el hosting.
2. Autorizar el despliegue en Hostinger, el alta de la base MySQL y la publicación en el dominio definitivo, con HTTPS.
3. Definir quién crea los usuarios y cómo se entregan las contraseñas (las credenciales las maneja Daniel; ningún bot las crea ni las cambia por su cuenta).
4. Elegir el segmento y los clientes del piloto, y autorizar el usuario de solo lectura o la exportación que cree cada cliente, caso por caso (también puede aprobarlo Alfredo). Clara confirma con Axoft que la extracción esté permitida.
5. Autorizar la primera carga de datos reales, recién después del cierre, el QA y su firma. Una cifra sin trazabilidad no se publica.
6. Autorizar a Layla a redactar los términos de servicio y el consentimiento escrito (confidencialidad, tratamiento de datos, alcance y limitación de responsabilidad, Ley 25.326).
7. Si el comentario del tablero se borronea con IA, aprobar una cuenta empresarial sin entrenamiento con los datos del cliente.
8. Definir moneda y esquema de precios del módulo (después costea Hugo). Registrar la marca en el INPI, si lo decide.

Mientras esas decisiones no estén, este prototipo se mira en local, se comenta y se ajusta. No es un producto en producción.
