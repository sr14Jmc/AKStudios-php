# Estado del proyecto PHP

Bitácora viva. Actualízala al cerrar cada sesión de trabajo.

## Sesión 1 — 26 nov 2026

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

### Siguiente paso

Etapa 2 — Web pública con el mismo diseño: Tailwind con los colores de la
marca, cabecera y pie, portada por bloques, servicios, paquetes,
portafolio, historia, contacto, cotizador y reservas con disponibilidad.

### Pendiente del dueño

- [ ] Crear el repositorio privado `AKStudios-php` en GitHub (github.com/new)
      para el respaldo del código PHP.

- [ ] Respuesta del ticket de HostGator (SSH, Node.js y límites). Ya no
      decide el camino, pero el SSH facilitaría subir y actualizar.
- [ ] Más adelante: crear un subdominio de prueba (p. ej.
      `nuevo.jhamilmc.com`) y una base MySQL vacía en cPanel.
