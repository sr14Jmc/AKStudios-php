#!/usr/bin/env bash
#
# Baja a la PC el último respaldo del hosting (copia fuera del servidor, por
# si algún día falla la cuenta). Se ejecuta desde Git Bash:
#   bash scripts/descargar-respaldos.sh
#
# Guarda en J:\AKStudios\datos\respaldos\<fecha>\:
# - la última copia de la base (.sql.gz),
# - las fotos (galerías y web) de la última copia, en un .tar.gz,
# - la última configuración (.env, con contraseñas: no compartir).
# Conserva las 8 descargas más recientes y borra las anteriores.

set -euo pipefail

TOOLS="/j/AKStudios/herramientas"
DEST_ROOT="/j/AKStudios/datos/respaldos"
REMOTE="respaldos/akstudios"
KEEP=8

ssh_run() {
    ssh -p 2222 -i "$TOOLS/ssh/hostgator_akstudios" -o BatchMode=yes -o IdentitiesOnly=yes \
        -o UserKnownHostsFile="$TOOLS/ssh/known_hosts" dalhyphi@162.241.203.241 "$@"
}

stamp=$(ssh_run "ls -1 ~/$REMOTE/archivos | sort | tail -1")
if [ -z "$stamp" ]; then
    echo "Todavía no hay respaldos en el hosting." >&2
    exit 1
fi
dest="$DEST_ROOT/$stamp"
mkdir -p "$dest"
echo "Bajando el respaldo $stamp…"

db=$(ssh_run "ls -1 ~/$REMOTE/base | sort | tail -1")
ssh_run "cat ~/$REMOTE/base/$db" > "$dest/$db"
ssh_run "cd ~/$REMOTE/archivos/$stamp && tar czf - ." > "$dest/fotos-$stamp.tar.gz"
env=$(ssh_run "ls -1 ~/$REMOTE/config | sort | tail -1")
ssh_run "cat ~/$REMOTE/config/$env" > "$dest/$env"

# Comprobación rápida: los comprimidos se abren.
gzip -t "$dest/$db"
tar tzf "$dest/fotos-$stamp.tar.gz" > /dev/null

# Solo las $KEEP descargas más recientes.
ls -1d "$DEST_ROOT"/*/ 2>/dev/null | sort | head -n -"$KEEP" | xargs -r rm -rf

echo "Listo: $dest"
du -sh "$dest"/*
