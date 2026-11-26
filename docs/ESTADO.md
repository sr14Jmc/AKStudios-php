# Estado del proyecto PHP

Bitácora viva. Actualízala al cerrar cada sesión de trabajo.

## Sesión 1 — 26 nov 2026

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

### Siguiente paso

Etapa 3 — Panel I: ingreso del equipo, usuarios, cotizaciones, reservas,
clientes, pagos y calendario.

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
