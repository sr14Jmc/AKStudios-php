# Despliegue en HostGator

Cómo está montada la web en el hosting compartido (Plan Negocios) y cómo se
publica una versión nueva. Ninguna contraseña va en este documento ni en el
repositorio.

## Dónde vive

| Qué | Dónde |
| --- | --- |
| Web de prueba | `https://akstudios.jhamilmc.com` (pasa por Cloudflare) |
| Carpeta en el servidor | `~/akstudios.jhamilmc.com` — el subdominio apunta a su `public/` |
| PHP | 8.4 (`/opt/cpanel/ea-php84/root/usr/bin/php`). El `php` de la consola es 8.3 y **no sirve** (librerías piden ≥ 8.4) |
| Base de datos | MySQL 5.7: `dalhyphi_akstudios`, usuario `dalhyphi_akweb` |
| Configuración | `~/akstudios.jhamilmc.com/.env` (permisos 600). Contraseñas: las escribe el dueño desde cPanel → Administrador de archivos |
| Fotos de la web | `public/uploads/media` |
| Galerías de clientes | `storage/app/galleries` (no públicas) |
| Registros de errores | `storage/logs/laravel-AAAA-MM-DD.log` (30 días) |

El WordPress de `jhamilmc.com` (carpeta `public_html`) y los otros sitios de
la cuenta no se tocan.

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
código, aplica migraciones y el catálogo inicial (no pisa lo editado en el
panel), optimiza y la vuelve a abrir. No toca `.env`, `storage/`,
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
de Laravel + `X-Robots-Tag: noindex` (solo mientras sea el subdominio de
prueba: **quitarlo al pasar a jhamilmc.com**).

## Pendiente

- Respaldos automáticos (base + `storage/app/galleries` + `public/uploads`).
- Pasar a `jhamilmc.com`: apuntar el dominio a `public/`, `APP_URL`,
  quitar el noindex, redirigir el subdominio y guardar el WordPress de respaldo.
