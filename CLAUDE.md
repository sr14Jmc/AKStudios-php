# Instrucciones para asistentes de IA (Claude Code / Codex)

Proyecto: **AK JhamilMc Studios — versión PHP (Laravel 12)** para el hosting
compartido de HostGator. Lee primero `docs/PLAN.md` (decisiones y etapas) y
`docs/ESTADO.md` (qué está hecho y qué sigue).

La versión React/Next.js vive en `J:\AKStudios\codigo` y es el **respaldo y la
referencia funcional**: no se modifica desde aquí. Su `docs/SPEC.md` sigue
siendo la especificación maestra del negocio.

## Reglas del proyecto

- Reglas de negocio puras en `app/Domain` (sin base de datos ni HTTP), con
  pruebas en `tests/Unit`. Se trasladan de `codigo/packages/core` con sus
  mismos casos de prueba. La pantalla nunca es la autoridad de precios.
- Acceso a datos y procesos en `app/Services`; los controladores solo
  reciben, validan (Form Requests) y responden.
- Idioma: nombres de código en inglés; **comentarios, textos de pantalla y
  documentos en español**. Todo archivo nuevo empieza con un comentario que
  explica para qué sirve y cada método público lleva un docblock breve.
- Dinero siempre en **céntimos enteros** (`App\Domain\Money`); nunca float.
- Fechas de evento como texto "YYYY-MM-DD" (`App\Domain\CalendarDate`),
  zona `America/Lima`.
- Compatibilidad con **MySQL 5.7**: sin CTE ni funciones de ventana; índices
  sobre texto de 191 caracteres como máximo.
- No inventar datos reales (teléfonos, precios vigentes, testimonios).
- No tocar el WordPress de producción ni los otros sitios del hosting.

## Comandos (PHP portátil en `J:\AKStudios\herramientas`)

- PHP: `J:\AKStudios\herramientas\php\php.exe`
- Composer: `J:\AKStudios\herramientas\composer.bat`
  (con `COMPOSER_HOME=J:\AKStudios\herramientas\composer-home`).
- Pruebas: `php artisan test`. Migraciones: `php artisan migrate`.
- Servidor local: `php artisan serve --port=8000`.

## Al terminar una sesión de trabajo

Actualiza `docs/ESTADO.md` y haz commit.
