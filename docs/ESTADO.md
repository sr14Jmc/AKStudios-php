# Estado del proyecto PHP

Bitácora viva. Actualízala al cerrar cada sesión de trabajo.

## Sesión 4 — 1 dic 2026

### Hecho — Actualidad AK (SPEC cap. 23) y recomendación en cotizar

- **Cotizar** también pide «¿Te recomendó un Cliente AK?» (misma regla que
  reservar: el código debe existir y no ser el propio). La cotización lo
  muestra, la reserva que sale de ella lo hereda y la ficha de quien
  recomendó lista cotizaciones y reservas sin contarlas dos veces.
- **Actualidad AK** (`/actualidad`), blog con toques de red social:
  - Panel → Contenido → Actualidad: título, categoría (9 del SPEC),
    entradilla, texto con formato (editor Trix: negrita, cursiva, enlaces,
    subtítulos, citas, listas), portada de la biblioteca, video de YouTube
    (sin cookies) o Vimeo, galería de fotos (como el portafolio), botón
    «Reservar» con servicio, destacada, comentarios sí/no, autor y datos
    para Google con vista previa. Borrador, publicar ahora o **programar**
    (sale sola). Vista previa con el diseño real. Contadores de lecturas,
    Me gusta y comentarios.
  - El texto se limpia al guardarse (HTMLPurifier, lista cerrada de
    etiquetas): no se puede colar código.
  - Web: listado con destacada, categorías, buscador y páginas; artículo
    con portada, autor, fecha, tiempo de lectura, letra capital, galería
    con visor, **Me gusta** anónimo (cookie al azar; en la base solo su
    huella), compartir (WhatsApp, Facebook, copiar, menú del celular),
    invitación a reservar, «Sigue leyendo» y datos para Google (BlogPosting).
  - **Comentarios** con nombre: entran «Por revisar» y solo se ven cuando el
    estudio los publica (Panel → Actualidad → Comentarios; contador en el
    menú). Antispam: campo trampa, máximo 2 enlaces, 3 envíos cada 10 min.
    Se guarda una huella de la IP, nunca la IP.
  - Bloque «Actualidad» en el inicio (3 últimas; se oculta si no hay),
    enlace en el menú y en el pie, `/actualidad/feed` (RSS), `/sitemap.xml`
    y `robots.txt` con la dirección real. `/blog/…` del WordPress redirige.
  - En el WordPress no había artículos reales que migrar (solo «Entrada de
    prueba 1»).
- 142 pruebas.

### Hecho — Web más liviana y catálogo con eliminar/ocultar

- Diagnóstico: el servidor responde en 40–80 ms (no es el cuello de
  botella; el resto es la distancia al hosting). Lo pesado eran las fotos:
  el inicio bajaba ~2,2 MB porque cada tarjeta usaba la foto de 1920 px.
- **Fotos adaptables**: cada foto de la biblioteca guarda también copias
  de 400, 800 y 1200 px (`<id>-800.webp`); `App\Support\Img` arma el
  `srcset` y el navegador baja solo la que necesita. Las fotos ya subidas
  las recibe `php artisan ak:media-variants` (lo corre `publicar.sh`; no
  toca las originales). El portafolio inicial (`public/images/portafolio`)
  trae sus copias en el repositorio. Las tarjetas del portafolio y de
  Actualidad usan la miniatura de 800 px; el panel, miniaturas de 400 px.
- **Efectos**: los brillos dorados son degradados (`.glow-gold`) en vez de
  `blur` de 120 px; la cabecera fija ya no desenfoca el fondo en el celular;
  el logo de la portada usa un brillo fijo en vez de una sombra que se
  recalculaba con cada cuadro de la animación, y tiene versión de 480 px.
- Las secciones del inicio bajo la portada se dibujan al acercarse
  (`content-visibility`, solo si tienen contenido). Las tipografías de la
  portada se precargan (`App\Support\Fonts`). Ícono de 17 KB en vez de 74 KB.
- **Catálogo**: servicios y paquetes se pueden **ocultar/mostrar** (ojo),
  **editar** (lápiz) y **eliminar** (papelera) desde la lista; eliminar
  también desde su ficha. Solo se elimina lo que nadie usó: si aparece en
  reservas, cotizaciones o vales (los contratos y PDF lo vuelven a leer),
  la papelera explica por qué y sugiere ocultarlo. Eliminar un servicio
  elimina sus paquetes (si ninguno se usó). El catálogo inicial ya no
  reaparece si se eliminan servicios (`db:seed` lo carga una sola vez).
- Medido en la web real (inicio recorrido completo, Edge): fotos en
  celular 2,2 MB → 0,93 MB; en computadora 2,4 MB → 0,54 MB.

### Hecho — Entregas de videos por Cloudflare R2 (`docs/ENTREGAS.md`)

- Los DNS del dominio pasaron (por error del dueño, sin daño) de Cloudflare
  a HostGator; se verificó web, HTTPS y correo. Se queda así.
- Cuenta nueva de Cloudflare con R2: depósito privado `ak-entregas`, regla
  de borrado a los 14 días, llaves `ak-pc-subidas` (escritura, PC) y
  `ak-web-descargas` (solo lectura, web). Ninguna clave pasó por el chat.
- Los archivos van de la PC a R2 (`scripts/subir-entrega.sh`, rclone) a la
  carpeta con el código de la reserva. La ficha de la reserva lista la
  carpeta (tamaño, fecha de borrado, descargas del cliente), publica u
  oculta en Mi Espacio AK y arma el aviso por WhatsApp. El cliente descarga
  con un enlace firmado de 12 h directo desde R2: nada pasa por el hosting.
- Firma S3 (SigV4) propia en `App\Support\S3Signer`, probada con los
  ejemplos oficiales de AWS. `php artisan ak:r2-check` prueba la conexión.
- 153 pruebas.

### Hecho — Galerías de selección sin almacén en el hosting

- **Enlace externo**: en Ajustes de la galería se puede pegar el enlace del
  álbum (Drive, Pixieset…). El cliente ve ahí sus fotos y en la web escribe
  los números de sus elegidas ("12, 15, 30-35, IMG_2045"): cuenta en vivo,
  guarda borrador, respeta el límite del paquete y envía (queda bloqueada
  igual que con corazones). El panel muestra la lista y la baja en CSV.
- **Las fotos de prueba se borran del servidor 7 días después** de que el
  cliente envía su selección (o de cerrar la galería):
  `php artisan ak:galleries-cleanup`, cada noche por cron (02:45). La lista
  de elegidas (nombres) se conserva en el panel, el CSV y la vista del
  cliente. Con las pruebas borradas no se reabre la selección (se usa el
  enlace externo o una galería nueva).
- 156 pruebas.

### Hecho — Compartir promociones en redes (3 dic 2026)

- Cada promoción tiene su página (`/promociones/<id>/<titulo>`) con su foto
  (1200 px), título, descripción, vigencia, precio y botón. Al compartir el
  enlace, WhatsApp/Facebook muestran esa foto y ese título (og:image,
  og:title, og:url; `twitter:card`).
- Botones (`components/web/share` + `resources/js/share.js`): WhatsApp,
  Facebook, X, Telegram, correo, copiar enlace y «Más…» (menú del celular:
  Instagram, TikTok, Messenger…). En las tarjetas del inicio, un botón
  «Compartir» abre esas opciones; el título lleva a la página.
- Panel → Promociones → la promoción: tarjeta «Compartir en redes» con el
  enlace, los mismos botones y si está visible o no.
- Terminada, pausada o en borrador: «Esta promoción ya terminó» (404) con
  las vigentes; el equipo la ve como vista previa. Las vigentes van al
  sitemap.
- Corregido: las fechas de vigencia y las firmas de R2 usan el reloj de la
  app (antes el reloj real; las pruebas habrían fallado solas con el tiempo).
- 157 pruebas.

### Hecho — Contratación directa en el panel (3 dic 2026)

- Panel → Reservas → «Registrar contratación» (también en la ficha del
  cliente y en Clientes): para quien contrata por WhatsApp, por teléfono o
  en el estudio, sin pasar por una cotización. Una sola pantalla: cliente
  (del directorio o nuevo), servicio y paquete (opcional; propone su
  precio), fecha, precio acordado, adelanto recibido (fecha, medio, n.º de
  operación) y estado (Confirmada / Pendiente). Muestra en vivo cuánto falta.
- `ReservationService::createDirect` crea ficha, reserva (con su precio
  congelado) y el pago del adelanto en una sola transacción; el primer pago
  asigna el código Cliente AK. Respeta los cupos del calendario salvo
  «Registrar aunque el día esté lleno, bloqueado o ya haya pasado»
  (contratos antiguos). Clave contra doble envío.
- 162 pruebas (`DirectReservationTest`).

### Hecho — Galerías: plazo de 3 días y solo se guardan las elegidas (3 dic 2026)

- Al abrir la galería, el cliente tiene 3 días para elegir
  (`Galleries::SELECTION_DAYS`, columna `selection_deadline`). Lo ve en su
  galería y en el mensaje de WhatsApp. Si no envía nada, la galería se cierra
  sola (`expired_at`; al entrar, al marcar o con `ak:galleries-cleanup`) y
  aparece en Recordatorios («Galería vencida»). Botón «Dar 3 días más».
- Al enviar la selección se borran en el acto las fotos NO elegidas (archivo
  y registro); quedan solo las elegidas (WebP liviano con marca). Ya no se
  puede reabrir esa galería (se crea otra).
- Cerrada sin selección (a mano o por plazo): sus fotos se borran a los
  7 días si no se reactiva.
- Las fotos finales ya no se suben al hosting: «Enlace de OneDrive con las
  fotos finales» en Ajustes; el cliente ve «Descargar mis fotos».
- Eliminar una galería se puede siempre; si el cliente había elegido, la
  lista queda en el historial de la reserva.
- Recordatorios nuevos: galería vencida, por vencer (≤ 1 día) y selección
  recibida, con su mensaje de WhatsApp.
- Subida más rápida: el navegador achica las fotos pesadas a 1800 px antes
  de enviarlas (conserva el nombre del archivo).
- La migración da 3 días desde el despliegue a las galerías que ya estaban
  abiertas. 164 pruebas.

### Pendiente de las entregas

- El dueño escribe los `R2_*` (llave `ak-web-descargas`) en el `.env` del
  servidor; luego `php artisan optimize` y `ak:r2-check`.
- En la PC: descomprimir rclone y completar `herramientas/r2/subidas.env`.
- (Recomendado) Mover los respaldos diarios de `~/respaldos` a otro
  depósito de R2: la política de HostGator no permite usar el hosting como
  respaldo, y en el mismo servidor no protegen si este falla.

### Siguiente paso

- Escribir las primeras publicaciones de Actualidad.
- (Opcional) «Guardar para después» en Actualidad; usar jhamilmc.com como
  dirección principal más adelante.

## Sesión 3 — 30 nov 2026

### Hecho — Etapa 5 completa (Contenido y galerías)

- **Catálogo** (solo administradores): servicios, paquetes (destacado,
  etiqueta, activo/oculto), extras y promociones; los cambios se ven al
  instante en la web.
- **Contenido**: textos de cada página de la web (inicio por secciones),
  portafolio, testimonios, datos del estudio y redes sociales.
- **Biblioteca de fotos**: toda foto subida se convierte a WebP (lado mayor
  2400 px, sin datos de ubicación) y queda en `public/uploads/media`; el
  selector de foto de cada formulario sube o elige de la biblioteca; no se
  puede borrar una foto en uso.
- **Galerías privadas** (`/panel/galerias`): se crean desde la reserva o con
  «Nueva galería» para un cliente que contrató en persona o por WhatsApp
  (sin reserva; si su número ya está en Clientes se usa su ficha). La ficha
  del cliente lista sus galerías y tiene su propio botón «Nueva galería».
  - fotos de prueba con marca de agua en diagonal (1800 px) y fotos finales
    (3200 px), subida arrastrando varias a la vez;
  - estados: borrador → selección abierta → selección recibida → en
    edición → lista para entregar → cerrada; reabrir pide motivo y guarda
    la selección anterior en el historial;
  - el cliente entra a `/galeria/<enlace>` con una clave de 6 números
    (10 claves equivocadas bloquean 15 minutos), elige con el corazón
    respetando el límite de su paquete, envía (queda bloqueada) y, cuando
    está lista, descarga las finales y el enlace de entrega completa;
  - mensaje de WhatsApp listo con enlace y clave; lista de elegidas en CSV;
  - las fotos viven en `storage/app/galleries` (fuera de la web pública):
    solo se ven con la clave o con sesión del panel. **Incluir esa carpeta
    y `public/uploads` en los respaldos del hosting.**
- Verificado en Edge (computadora y celular) con el flujo completo:
  crear → subir → abrir → clave → elegir → enviar → edición → finales →
  lista → descargar.
- 106 pruebas.

### Hecho — Etapa 6 (parte 1): web de prueba publicada

- En línea en **https://akstudios.jhamilmc.com** (HostGator + Cloudflare,
  PHP 8.4, MySQL 5.7). Detalles en `docs/DESPLIEGUE.md`.
- Acceso por SSH con llave (sin contraseñas en el chat ni en el repo); las
  contraseñas del `.env` las escribió el dueño desde cPanel.
- Tablas, catálogo y cuenta del titular creados; la cuenta de prueba no
  existe en el hosting.
- Decisión del dueño: **akstudios.jhamilmc.com es la web oficial** (Google
  la indexa) y `jhamilmc.com` redirige a ella; el WordPress queda intacto
  detrás como respaldo.
- Portafolio: 4 fotos de la pre boda (`024_AlexandrayCesarPreBoda`),
  solo en la página Portafolio, 838 KB entre las 4.
- **Canje de vale** al reservar («Paquete» → «Canjear vale» + código) y
  **lista de vales** en Panel → Catálogo → Vales (código, para qué es,
  servicio, vencimiento, usos, activo). La web solo acepta vales
  disponibles; una reserva cancelada devuelve el uso.
- **Mi Espacio AK** (`/mi-espacio-ak`, misma dirección que en el WordPress):
  el cliente entra con código + WhatsApp (o últimos 4 dígitos) y ve etapas,
  datos, pagos, sus galerías (sin otra clave) y el mensaje del estudio.
  Límites de intentos por IP y por código. En la reserva del panel:
  tarjeta «Mi Espacio AK» (mensaje y «Enviar acceso por WhatsApp»).
- Fotos de la web más livianas (1920 px, WebP 78: ~40 % menos). Fotos de
  los 9 servicios y la promoción de Navidad importadas desde
  `G:\001_Fotos\000_Exportadas General` con `ak:import-photos` (1.5 MB en total).
- Publicar cambios: `bash scripts/publicar.sh`. Caché de un año para
  estilos compilados y fotos de la biblioteca.
- **Portafolio con galerías públicas** (como las sesiones del WordPress):
  cada trabajo abre `/portafolio/<slug>` con su historia, mosaico de fotos
  (miniaturas de 800 px) y visor a pantalla completa (1920 px, solo se
  descarga al abrirla). En el panel se suben varias fotos a la vez, se
  ordenan y se quitan. `/galerias/<sesión>` del WordPress redirige.
- Sesiones públicas del WordPress migradas al portafolio (6 reales, 41
  fotos; las 5 de demostración «Fotografía referencial» no se pasaron).
  Se compararon con huella visual: 3 eran los mismos trabajos que ya
  estaban (se unieron), se quitó una foto duplicada y quedaron 0 repetidas
  en todo el portafolio. Los textos de cada sesión pasaron como historia.
- **Vales**: «Generar vales» crea lotes (hasta 200) con códigos AK-XXXXXX y
  lista para copiar o descargar (CSV); todo vale empieza con AK.
- **Código Cliente AK** (AK-2026-001): se asigna solo con el primer pago o a
  mano en la ficha; se ve en Clientes, en la ficha (con sus recomendaciones)
  y en Mi Espacio AK. Al reservar se puede indicar el código de quien
  recomendó (debe existir y no ser el propio).
- **Respaldos automáticos** diarios (base, fotos y configuración) con
  aviso en el Resumen y descarga a la PC. Ver `docs/DESPLIEGUE.md`.
- 128 pruebas.

### Siguiente paso

Etapa 6 (parte 2):
- Revisión del dueño en el subdominio (web y panel con su cuenta).
- Contenido que se quiera conservar del WordPress (fotos, textos).
- (Opcional) usar jhamilmc.com como dirección principal más adelante.

## Sesión 2 — 28 nov 2026

### Hecho — Etapa 4 completa (Panel II)

- **PDF** con dompdf (`app/Services/PdfService.php`): tipografías de la
  marca (Inter y Playfair Display, OFL, convertidas a TTF) y logos en
  `resources/pdf`; dompdf no lee internet ni ejecuta PHP del documento.
  - Cotización: A4 horizontal con el diseño de los catálogos (portada,
    resumen de alternativas, una hoja por alternativa, condiciones y cierre).
  - Constancia de pago o reembolso: A5, con sello ANULADO si corresponde.
- **Contratos**: preparar desde la reserva con la plantilla del estudio,
  código Cliente AK, enviar por WhatsApp (pasa a "enviado"), aceptar
  (bloquea con huella SHA-256), anular con motivo y rehacer (nueva versión);
  PDF A4 igual al contrato actual; Ajustes → Contrato (solo administradores).
- **Reportes** (solo administradores): atajos y rango propio, cobrado por
  fecha real de pago (gráfico por día o mes), por medio de pago, reservas por
  servicio, saldos por cobrar con recordatorio, exportación CSV.
- **Recordatorios**: lista del día con filtro, "Enviar por WhatsApp" (deja
  nota en el historial), "Hecho" y "Mañana"; aviso en el Resumen y contador
  en el menú.
- En el enlace "Reservas:" del PDF de la cotización sale `APP_URL`; en el
  hosting debe ser el dominio real.
- 93 pruebas.

### Siguiente paso

Etapa 5 — Contenido y galerías: catálogo (servicios, paquetes, extras,
promociones), textos de la web, portafolio, testimonios, biblioteca de
fotos, datos y redes, y galerías privadas para clientes.

## Sesión 1 — 26 nov 2026

### Hecho — Etapa 3 completa (Panel I)

El panel vive en `/panel` (misma aplicación que la web). Cuenta de prueba
local: `admin@akstudios.local` / `ak-admin-2026` (solo en local; en el
hosting se crea el titular con `php artisan ak:owner` y esa cuenta queda
desactivada).

- **Acceso**: ingreso con límite de intentos, "Solicitar acceso" (queda
  pendiente hasta que el titular la aprueba), contraseña temporal
  obligatoria al primer ingreso, Mi cuenta, sesiones de 7 días; una cuenta
  desactivada pierde el acceso al instante.
- **Equipo** (solo administradores): agregar persona con contraseña
  temporal (para enviar por WhatsApp), aprobar/rechazar, roles,
  desactivar, nueva contraseña temporal. Reglas: nadie se cambia a sí
  mismo, siempre queda un administrador activo, la cuenta del titular
  (ADMIN_EMAIL) no la cambia otro.
- **Resumen**: cifras del día y últimas solicitudes.
- **Cotizaciones**: lista con filtro, nueva cotización con hasta 4
  alternativas (catálogo o a medida, extras, descuento, total en vivo,
  búsqueda de clientes), detalle con WhatsApp, estado e historial, y
  conversión en UNA reserva (alternativa, extras, descuento, recargo,
  adelanto, cupos con excepción y motivo).
- **Reservas**: lista, detalle, precio acordado, pagos y reembolsos (fecha
  real, sin duplicar, anulación con motivo), estado e historial.
- **Clientes**: directorio con búsqueda sin tildes, segmentos, ficha 360°
  con totales y aviso de posibles duplicados, alta y edición.
- **Calendario**: mes con cupos y reservas por día, bloquear/desbloquear
  días, y configuración de disponibilidad que la web usa enseguida.
- El menú muestra solo las secciones que ya existen (crece con las etapas).
- 87 pruebas. Flujo completo probado en Edge (cotización con 2
  alternativas → conversión → pago) sin errores.

### Hecho — Etapa 2 completa (web pública)

- **Páginas de contenido** con el mismo diseño del React: portada por
  bloques (en el orden y con las secciones que se elijan en el panel),
  servicios, portafolio, nuestra historia, paquetes, contacto y 404.
- **Cotizador** (`/cotizar`, acepta `?paquete=` y `?categoria=`): servicio,
  paquete o propuesta a medida, extras con cantidad, resumen con total,
  adelanto y saldo en vivo, datos del evento. El servidor recalcula el
  precio con el catálogo (`QuoteService`), guarda la copia congelada y da el
  código `AK-COT-2026-0001`.
- **Reserva** (`/reservar-sesion`, acepta `?servicio=`): calendario con
  cupos por día (cambia de mes sin recargar), formulario y aviso con el
  código `AK-AAMMDD-NNN`. Al guardar se vuelve a comprobar la fecha con un
  candado por día (`RequestService::lockDay`), así no se supera el cupo
  aunque dos personas envíen a la vez.
- **Consulta tu reserva**: código + WhatsApp → etapa de la solicitud, sin
  datos personales.
- Común a ambos: validación con mensajes en español (navegador y servidor),
  campo trampa antispam, clave para no duplicar con doble clic, ficha de
  cliente por teléfono, historial "Solicitud web", límite de intentos por
  formulario y, si el servidor no responde, envío por WhatsApp.
- 68 pruebas. Probado en Edge (computadora y celular): envíos reales,
  errores, cupo lleno, consulta buena y mala; sin errores de consola ni
  desbordes.
- La base local (`database/database.sqlite`) tiene algunas solicitudes de
  prueba a nombre de "Cliente de Prueba Web"; sirven para el panel.

### Hecho — Etapa 1 completa (base)

- **Todas las reglas del negocio** de `codigo/packages/core` trasladadas a
  `app/Domain`: disponibilidad, estados y códigos, pagos, clientes,
  WhatsApp, reportes, recordatorios (con sus mensajes), galerías y la
  plantilla completa del contrato (texto idéntico). Mismos casos de prueba.
- **19 modelos** en `app/Models` (fechas de evento como texto "YYYY-MM-DD").
- **Datos iniciales** exportados del React a `database/data/*.json`
  (catálogo de 9 servicios, 27 paquetes y 10 extras; datos del estudio;
  promociones; textos de la web) y `DatabaseSeeder` que los carga sin pisar
  lo editado (promociones y portafolio una sola vez). Fotos del portafolio
  en `public/images/portafolio`.
- `SettingsService`: datos del estudio, textos de la web y reglas del
  calendario, completados con los valores iniciales.
- 57 pruebas.

### Hecho — Inicio de la sesión

- Herramientas portátiles en `J:\AKStudios\herramientas` (no se instaló nada
  en Windows): PHP 8.4.28 (la versión del hosting) con las extensiones del
  proyecto activadas en `php\php.ini`, y Composer 2 (`composer.bat`, con su
  caché en `composer-home`).
- Proyecto Laravel 12 en `J:\AKStudios\codigo-php`, separado del React
  (`J:\AKStudios\codigo`, que queda intacto como respaldo).
- Configuración: español, zona America/Lima, índices de texto de 191
  caracteres para MySQL 5.7.
- **Esquema completo de la base** (las 22 tablas de la versión React) en 4
  migraciones: catálogo; parte comercial (clientes, cotizaciones, reservas,
  pagos, historial, contadores); ajustes y contenido; contratos y galerías.
  Usuarios con id UUID, rol, aprobación y contraseña temporal; sesiones de
  Laravel para el panel.
- **Reglas base** en `app/Domain` con sus pruebas (las mismas de la versión
  React): dinero en céntimos, cálculo de precio y adelanto, fechas de
  calendario en hora de Lima y vigencia de promociones. 15 pruebas.
- `docs/PLAN.md` con las decisiones, las equivalencias React → PHP y las 6
  etapas.

### Pendiente del dueño

- [x] Crear el repositorio privado `AKStudios-php` en GitHub.
- [ ] Respuesta del ticket de HostGator (SSH, Node.js y límites). Ya no
      decide el camino, pero el SSH facilitaría subir y actualizar.
- [ ] Más adelante: crear un subdominio de prueba (p. ej.
      `nuevo.jhamilmc.com`) y una base MySQL vacía en cPanel.
