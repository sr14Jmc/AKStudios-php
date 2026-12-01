# Despliegue en HostGator

Cómo está montada la web en el hosting compartido (Plan Negocios) y cómo se
publica una versión nueva. Ninguna contraseña va en este documento ni en el
repositorio.

## Dónde vive

| Qué | Dónde |
| --- | --- |
| Web oficial | `https://akstudios.jhamilmc.com` (Google la indexa desde el 30 nov 2026) |
| DNS | En HostGator (cPanel → Editor de zona) desde el 1 dic 2026; antes en Cloudflare (`aisha`/`bayan`), cuenta sin acceso. La web y el correo Titan (MX, SPF, DKIM) se verificaron tras el cambio. HTTPS: certificado de HostGator (AutoSSL) |
| Dominio principal | `jhamilmc.com` redirige (302) a la web oficial; el WordPress sigue intacto detrás |
| Carpeta en el servidor | `~/akstudios.jhamilmc.com` — el subdominio apunta a su `public/` |
| PHP | 8.4 (`/opt/cpanel/ea-php84/root/usr/bin/php`). El `php` de la consola es 8.3 y **no sirve** (librerías piden ≥ 8.4). Tiene `short_open_tag` activo: ninguna vista puede llevar un `<?` literal (lo vigila `tests/Unit/BladeShortTagsTest.php`) |
| Base de datos | MySQL 5.7: `dalhyphi_akstudios`, usuario `dalhyphi_akweb` |
| Configuración | `~/akstudios.jhamilmc.com/.env` (permisos 600). Contraseñas: las escribe el dueño desde cPanel → Administrador de archivos |
| Fotos de la web | `public/uploads/media` (cada una con sus copias livianas `<id>-400/800/1200.webp`) |
| Galerías de clientes | `storage/app/galleries` (no públicas). Las fotos de prueba se borran 7 días después de la selección: cron diario 02:45 `php artisan ak:galleries-cleanup` (registro en `~/respaldos/akstudios/cron.log`) |
| Videos y archivos grandes | **No** en el hosting: Cloudflare R2, depósito `ak-entregas` (ver `docs/ENTREGAS.md`); en `.env` los `R2_*` (llave de solo lectura) |
| Registros de errores | `storage/logs/laravel-AAAA-MM-DD.log` (30 días) |

El WordPress de `jhamilmc.com` (carpeta `public_html`) no se borra: solo se
agregó al inicio de `public_html/.htaccess` el bloque "AK: redirección a la web
nueva" (respaldo del original en `~/respaldos/wordpress-htaccess-2026-11-30`).
Para deshacerlo basta con borrar ese bloque. El ingreso de WordPress está
oculto por el plugin WPS Hide Login; si se necesita, excluir su dirección en
ese bloque. Los otros sitios de la cuenta no se tocan.

## Acceso SSH

Con llave (nunca con la contraseña de cPanel). La llave privada está en
`J:\AKStudios\herramientas\ssh\hostgator_akstudios` (no se comparte ni se
sube); la pública está autorizada en cPanel → Acceso SSH como
`akstudios-deploy`. Para quitar el acceso: "Desautorizar" en cPanel.

```bash
ssh -p 2222 -i /j/AKStudios/herramientas/ssh/hostgator_akstudios -o IdentitiesOnly=yes \
    -o UserKnownHostsFile=/j/AKStudios/herramientas/ssh/known_hosts dalhyphi@162.241.203.241
```

## Publicar una versión nueva

1. `php artisan test` en verde y commit de todo.
2. `bash scripts/publicar.sh` (desde Git Bash, en `J:\AKStudios\codigo-php`).

El script pone la web en mantenimiento unos segundos, reemplaza solo el
código, aplica migraciones y el catálogo inicial (una sola vez; no pisa lo
editado en el panel), crea las copias livianas de fotos que falten
(`ak:media-variants`, sin tocar las originales), optimiza y la vuelve a abrir. No toca `.env`, `storage/`,
`public/uploads` ni `public/.htaccess`.

## Instalación inicial (hecha el 30 nov 2026)

1. cPanel: base y usuario MySQL; subdominio con raíz `akstudios.jhamilmc.com/public`;
   MultiPHP Manager → PHP 8.4 para el subdominio.
2. Subida del código, `.env` de producción y `php artisan key:generate`.
3. El dueño completó en `.env` la contraseña de la base y `ADMIN_*`.
4. `migrate --force`, `db:seed --force`, `ak:owner` (cuenta del titular; la de
   prueba no existe en el hosting).
5. Fotos de servicios y promoción importadas con `ak:import-photos` desde
   `G:\001_Fotos\000_Exportadas General` (las mismas que eligió la versión React).

`public/.htaccess` del servidor = bloque de PHP 8.4 que escribe cPanel + reglas
de Laravel + caché de un año para `build/assets`, `uploads/media`,
`uploads/portfolio` y `uploads/actualidad`. El `noindex` de la etapa de
prueba se quitó el 30 nov 2026 (respaldo en
`~/respaldos/akstudios-htaccess-2026-11-30`).

`robots.txt` y `sitemap.xml` los genera Laravel (con la dirección real de la
web): no debe existir un `public/robots.txt` en el servidor (el del 30 nov se
borró al publicar Actualidad).

## Respaldos

- **Automáticos**: cron diario a las 02:30 del servidor (03:30 en Lima):
  `php artisan ak:backup` → `~/respaldos/akstudios/` (fuera de la web):
  `base/` (base completa .sql.gz, 30 copias), `archivos/<fecha>/` (galerías
  y fotos de la web, 14 copias; lo que no cambió se enlaza y no ocupa más) y
  `config/` (.env, 5 copias). Registro en `cron.log`; el Resumen del panel
  avisa a los administradores si falló o si tiene más de 2 días.
- **Copia en la PC**: `bash scripts/descargar-respaldos.sh` baja el último a
  `J:\AKStudios\datos\respaldos\<fecha>\` (guarda las 8 más recientes).
- **Restaurar la base**: `gunzip -c base/akstudios-<fecha>.sql.gz | mysql dalhyphi_akstudios`
  (con el usuario de la base) y las fotos copiando `archivos/<fecha>/galerias`
  a `storage/app/galleries` y `archivos/<fecha>/web` a `public/uploads`.

## Pendiente

- (Opcional, más adelante) usar `jhamilmc.com` como dirección principal:
  apuntar el dominio a `public/`, cambiar `APP_URL` y redirigir el subdominio.
