#!/usr/bin/env bash
#
# Sube los archivos de una entrega (videos, carpetas grandes) a Cloudflare R2,
# a la carpeta con el código de la reserva. Los archivos van directo de la PC
# a R2: nunca pasan por el hosting.
#
# Uso (desde Git Bash, en J:\AKStudios\codigo-php):
#   bash scripts/subir-entrega.sh AK-261201-001 "D:/Videos/Boda Rosa"      ← carpeta completa
#   bash scripts/subir-entrega.sh AK-261201-001 "D:/Videos/Boda Rosa.mp4"  ← un archivo
#   bash scripts/subir-entrega.sh --ver AK-261201-001                      ← ver lo que hay
#
# Después: Panel → la reserva → «Entrega de videos» → Actualizar lista →
# Publicar en Mi Espacio AK. R2 borra los archivos solos a los 14 días.
#
# Requisitos (una sola vez, ver docs/ENTREGAS.md):
# - rclone en J:\AKStudios\herramientas\rclone\rclone.exe
# - la llave «ak-pc-subidas» escrita por el dueño en
#   J:\AKStudios\herramientas\r2\subidas.env (nunca en el repositorio).

set -euo pipefail

TOOLS="/j/AKStudios/herramientas"
RCLONE="$TOOLS/rclone/rclone.exe"
KEYS="$TOOLS/r2/subidas.env"

fail() { echo "✗ $*" >&2; exit 1; }

[ -x "$RCLONE" ] || [ -f "$RCLONE" ] || fail "No encuentro rclone en $RCLONE (ver docs/ENTREGAS.md)."
[ -f "$KEYS" ] || fail "Falta $KEYS con la llave de subida (ver docs/ENTREGAS.md)."

# Lee NOMBRE=valor sin ejecutar el archivo.
value() { grep -E "^$1=" "$KEYS" | tail -1 | cut -d= -f2- | tr -d '\r' | sed -e 's/^"//' -e 's/"$//'; }
ENDPOINT="$(value R2_ENDPOINT)"
BUCKET="$(value R2_BUCKET)"; BUCKET="${BUCKET:-ak-entregas}"
KEY_ID="$(value R2_ACCESS_KEY_ID)"
SECRET="$(value R2_SECRET_ACCESS_KEY)"
[ -n "$ENDPOINT" ] && [ -n "$KEY_ID" ] && [ -n "$SECRET" ] || fail "Completa R2_ENDPOINT, R2_ACCESS_KEY_ID y R2_SECRET_ACCESS_KEY en $KEYS."

# rclone se configura con variables de entorno: no guarda nada en disco.
export RCLONE_CONFIG_AKR2_TYPE=s3
export RCLONE_CONFIG_AKR2_PROVIDER=Cloudflare
export RCLONE_CONFIG_AKR2_ENDPOINT="$ENDPOINT"
export RCLONE_CONFIG_AKR2_ACCESS_KEY_ID="$KEY_ID"
export RCLONE_CONFIG_AKR2_SECRET_ACCESS_KEY="$SECRET"
export RCLONE_CONFIG_AKR2_NO_CHECK_BUCKET=true

LIST=0
if [ "${1:-}" = "--ver" ]; then LIST=1; shift; fi
CODE="$(echo "${1:-}" | tr '[:lower:]' '[:upper:]' | tr -d ' ')"
[[ "$CODE" =~ ^AK-[0-9]{6}-[0-9]{3,}$ ]] || fail "Escribe el código de la reserva, por ejemplo AK-261201-001."
DEST="akr2:$BUCKET/$CODE/"

if [ "$LIST" = 1 ]; then
    echo "Archivos en $BUCKET/$CODE/:"
    "$RCLONE" ls "$DEST" || true
    exit 0
fi

SRC="${2:-}"
[ -n "$SRC" ] || fail "Indica la carpeta o el archivo a subir (entre comillas si tiene espacios)."
[ -e "$SRC" ] || fail "No existe: $SRC"

echo "Subiendo «$SRC» a $BUCKET/$CODE/ …"
echo "(si se corta, vuelve a ejecutar lo mismo: retoma y no duplica lo ya subido)"
"$RCLONE" copy "$SRC" "$DEST" --progress --transfers 2 --s3-chunk-size 64M --s3-upload-concurrency 4 \
    --retries 5 --low-level-retries 20 --stats-one-line
echo
echo "✓ Listo. Ahora en el panel: Reserva $CODE → «Entrega de videos» → Actualizar lista → Publicar en Mi Espacio AK."
