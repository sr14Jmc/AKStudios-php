# Estado del proyecto PHP

Bitácora viva. Actualízala al cerrar cada sesión de trabajo.

## Sesión 1 — 26 nov 2026

### Hecho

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

1. Trasladar el resto de reglas de `codigo/packages/core`: disponibilidad,
   estados de cotizaciones y reservas, pagos, clientes, reportes,
   recordatorios, contratos y galerías.
2. Modelos y datos iniciales (catálogo, textos de la web, portafolio).
3. Web pública con el mismo diseño (Tailwind con los colores de la marca).

### Pendiente del dueño

- [ ] Respuesta del ticket de HostGator (SSH, Node.js y límites). Ya no
      decide el camino, pero el SSH facilitaría subir y actualizar.
- [ ] Más adelante: crear un subdominio de prueba (p. ej.
      `nuevo.jhamilmc.com`) y una base MySQL vacía en cPanel.
