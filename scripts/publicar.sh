#!/usr/bin/env bash
#
# Publica la versión actual (último commit) en el hosting de HostGator.
# Se ejecuta desde Git Bash en la PC:  bash scripts/publicar.sh
#
# Qué hace:
# 1. Comprueba que no haya cambios sin commit (se publica exactamente lo del repo).
# 2. Compila estilos y scripts (pnpm build) y arma una copia limpia con las
#    librerías de producción (composer --no-dev). Sin pruebas ni documentos.
# 3. En el servidor: pone la web en mantenimiento, reemplaza SOLO el código
#    (app, config, database, resources, routes, vendor, public/build…),
#    aplica las migraciones, el catálogo inicial (no pisa lo editado en el
#    panel) y las copias livianas de fotos nuevas, optimiza y vuelve a abrir la web.
#
# Nunca toca: .env (contraseñas), storage/ (galerías, sesiones, registros),
# public/uploads (fotos de la web) ni public/.htaccess (PHP 8.4 de cPanel y
# la caché de un año de estilos y fotos).
#
# Requisitos: la llave SSH en J:\AKStudios\herramientas\ssh (ver docs/DESPLIEGUE.md).

set -euo pipefail

ROOT="$(cd "$(dirname "$0")/.." && pwd)"
TOOLS="/j/AKStudios/herramientas"
KEY="$TOOLS/ssh/hostgator_akstudios"
HOST="dalhyphi@162.241.203.241"
PORT=2222
REMOTE_DIR="akstudios.jhamilmc.com"
REMOTE_PHP="/opt/cpanel/ea-php84/root/usr/bin/php"
WORK="$TOOLS/publicar-tmp"

ssh_run() {
    ssh -p "$PORT" -i "$KEY" -o BatchMode=yes -o IdentitiesOnly=yes \
        -o UserKnownHostsFile="$TOOLS/ssh/known_hosts" "$HOST" "$@"
}

cd "$ROOT"
if [ -n "$(git status --porcelain)" ]; then
    echo "Hay cambios sin commit. Haz commit antes de publicar." >&2
    exit 1
fi
echo "Publicando $(git log --oneline -1)"

echo "1/4 Compilando estilos y scripts…"
pnpm build >/dev/null

echo "2/4 Armando la copia de producción…"
rm -rf "$WORK" && mkdir -p "$WORK/app"
git archive HEAD | tar -x -C "$WORK/app"
cp -r public/build "$WORK/app/public/"
(
    cd "$WORK/app"
    rm -rf tests docs scripts phpunit.xml package.json pnpm-lock.yaml vite.config.js CLAUDE.md README.md \
        .env.example .editorconfig .gitattributes .gitignore .npmrc public/.htaccess storage
    rm -f bootstrap/cache/*.php
    PATH="$TOOLS/php:$PATH" COMPOSER_HOME="$TOOLS/composer-home" COMPOSER_MAX_PARALLEL_HTTP=1 \
        php "$TOOLS/composer.phar" install --no-dev --optimize-autoloader --no-interaction --no-progress --no-scripts -q
    tar czf ../paquete.tar.gz .
)

echo "3/4 Subiendo y aplicando en el servidor…"
ssh_run "set -e
    cd ~/$REMOTE_DIR
    test -f .env || { echo 'Falta .env en el servidor'; exit 1; }
    $REMOTE_PHP artisan down --retry=15 || true
    rm -rf app bootstrap/cache/*.php config database resources routes vendor public/build
    tar xzf -
    mkdir -p storage/app/galleries storage/fonts storage/framework/cache storage/framework/sessions storage/framework/views storage/logs public/uploads/media
    $REMOTE_PHP artisan migrate --force
    $REMOTE_PHP artisan db:seed --force
    $REMOTE_PHP artisan ak:media-variants
    $REMOTE_PHP artisan optimize
    $REMOTE_PHP artisan up
    chmod 750 ~/$REMOTE_DIR" < "$WORK/paquete.tar.gz"

echo "4/4 Comprobando…"
code=$(curl -s -o /dev/null -w '%{http_code}' --max-time 30 "https://$REMOTE_DIR/")
rm -rf "$WORK"
if [ "$code" = "200" ]; then
    echo "Listo: https://$REMOTE_DIR responde bien."
else
    echo "Atención: la web respondió $code. Revisa storage/logs en el servidor." >&2
    exit 1
fi
