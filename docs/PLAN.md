# AK JhamilMc Studios — versión PHP (Laravel)

Versión del sistema pensada para correr en el hosting compartido de
HostGator (plan Negocios: PHP 8.4, MySQL 5.7, sin consola SSH, cron desde
cPanel). La versión React/Next.js sigue intacta en `J:\AKStudios\codigo`
como respaldo y **referencia funcional**: cada regla de negocio se traslada
desde allí con sus pruebas.

## Decisiones

| Tema | Decisión | Por qué |
| --- | --- | --- |
| Lenguaje | PHP 8.4 + Laravel 12 | Es la versión del hosting; Laravel da rutas, sesiones, colas, validación y migraciones listas. |
| Base de datos | MySQL 5.7 en el hosting; SQLite en las pruebas | Lo que ofrece el plan. Nada de funciones exclusivas de MySQL 8 (CTE, ventanas). Índices de texto ≤ 191 caracteres. |
| Pantallas | Blade + Tailwind 4 + Alpine.js | Mismo diseño que la versión React; sin servidor de Node en el hosting. El CSS/JS se compila en la PC y se sube ya listo. |
| Panel | Mismo proyecto, ruta `/panel` (o subdominio `panel.`) | Un solo despliegue y una sola base. |
| Sesiones del panel | Sesiones de Laravel (cookie + base) | Reemplazan los tokens de la API; "cerrar otras sesiones" con `logoutOtherDevices`. |
| Dinero | Enteros en céntimos | Igual que la versión React (SPEC cap. 31.4). |
| Fechas de evento | `date` "YYYY-MM-DD", zona America/Lima | Sin desfases (SPEC cap. 11.2). |
| PDF | dompdf (PHP puro) | No necesita programas externos en el hosting. |
| Fotos | GD/Imagick del hosting, WebP, sin EXIF | Mismas reglas de la biblioteca y galerías. |
| Tareas programadas | `schedule:run` desde el cron de cPanel | Recordatorios y liberar reservas sin pago. |
| Despliegue | Subida por SFTP con `vendor/` y `public/build/` ya listos | El hosting no tiene consola. |

## Equivalencias con la versión React

| React (`codigo/`) | PHP (`codigo-php/`) |
| --- | --- |
| `packages/core/src/*.ts` (reglas puras) | `app/Domain/*` + pruebas en `tests/Unit` |
| `packages/database/src/schema.ts` | `database/migrations/*` + `app/Models/*` |
| `packages/database/src/seed/*` | `database/seeders/*` |
| `packages/validation` (Zod) | Form Requests en `app/Http/Requests` |
| `apps/api/src/modules/*` (servicios) | `app/Services/*` + pruebas en `tests/Feature` |
| `apps/web` (Next.js) | `routes/web.php` + `resources/views/web` |
| `apps/admin` (Next.js) | `routes/panel.php` + `resources/views/panel` |
| `apps/api/src/modules/documents` (react-pdf) | `resources/views/pdf` + dompdf |

## Etapas

1. **Base**: configuración, esquema completo de la base, reglas de dinero,
   precios y fechas con pruebas, catálogo inicial.
2. **Web pública**: portada por bloques, servicios, paquetes, portafolio,
   historia, contacto, cotizador y reservas con disponibilidad.
3. **Panel I**: ingreso, equipo y roles, cotizaciones, reservas, clientes,
   pagos y calendario.
4. **Panel II**: PDF de cotización y constancia, contratos, reportes,
   recordatorios.
5. **Contenido y galerías**: textos de la web, portafolio, promociones,
   testimonios, biblioteca de fotos, galerías privadas.
6. **Hosting**: subdominio de prueba, cron, respaldos, paso de datos de
   WordPress y cambio del dominio.
