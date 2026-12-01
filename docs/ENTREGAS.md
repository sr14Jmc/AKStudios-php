# Entregas de videos y archivos grandes (Cloudflare R2)

Cómo entregar videos de eventos y carpetas pesadas (hasta decenas de GB)
sin que pasen por el hosting de HostGator. Ninguna clave va en este
documento ni en el repositorio.

## Cómo funciona

1. Subes los archivos **desde tu PC directo a Cloudflare R2**, a la carpeta
   con el código de la reserva (`ak-entregas/AK-261201-001/`).
2. En el panel, la reserva → tarjeta **«Entrega de videos»** →
   **Actualizar lista** → **Publicar en Mi Espacio AK** → **Avisar por WhatsApp**.
3. El cliente entra a Mi Espacio AK y pulsa **Descargar**: la web le da un
   enlace temporal (12 horas) y su navegador baja el archivo **directo
   desde R2**. Si se corta, vuelve a pulsar Descargar.
4. R2 **borra cada archivo solo a los 14 días** de subido (regla
   `borrar-14-dias` del depósito). El cliente ve «disponible hasta…» y el
   panel «se borra el…».

Por qué es seguro para la cuenta de HostGator: el hosting solo muestra la
página y firma el enlace (unos KB). No guarda videos ni los transmite, así
que no choca con su política de uso (el hosting no es para almacenar ni
compartir archivos).

## Lo que ya está configurado en Cloudflare (1 dic 2026)

- Cuenta de Cloudflare del estudio con **R2** activado.
- Depósito **`ak-entregas`**: privado (sin r2.dev ni dominio público),
  clase Standard (los primeros 10 GB al mes son gratis; las descargas no se
  cobran).
- Reglas: `borrar-14-dias` (eliminar objetos a los 14 días) y la que viene
  por defecto (abortar subidas incompletas).
- Dos llaves de API de cuenta, solo para `ak-entregas`:
  - **`ak-pc-subidas`** (lectura y escritura) → para subir desde la PC.
  - **`ak-web-descargas`** (solo lectura) → para la web.

## Configuración (una sola vez)

### En la web (servidor)

El dueño escribe en `~/akstudios.jhamilmc.com/.env` (cPanel →
Administrador de archivos → editar), con los datos de la llave
**`ak-web-descargas`**:

```
R2_ENDPOINT=https://<id-de-cuenta>.r2.cloudflarestorage.com
R2_BUCKET=ak-entregas
R2_ACCESS_KEY_ID=<ID de clave de acceso>
R2_SECRET_ACCESS_KEY=<clave de acceso secreta>
R2_DELIVERY_DAYS=14
```

Luego (por SSH, o lo hace el asistente): `php artisan optimize` para que la
web lea los datos nuevos, y `php artisan ak:r2-check` para probar la
conexión (no muestra ninguna clave).

`R2_DELIVERY_DAYS` debe coincidir con la regla de borrado del depósito.

### En la PC (para subir)

1. **rclone**: descomprime `J:\AKStudios\herramientas\rclone-dl\rclone.zip`
   y deja `rclone.exe` en `J:\AKStudios\herramientas\rclone\rclone.exe`.
   (Descargado del sitio oficial; huella SHA-256 verificada.)
2. **Llave de subida**: abre `J:\AKStudios\herramientas\r2\subidas.env` con
   el Bloc de notas y completa `R2_ENDPOINT`, `R2_ACCESS_KEY_ID` y
   `R2_SECRET_ACCESS_KEY` con los datos de **`ak-pc-subidas`**.

## Subir una entrega

Desde Git Bash, en `J:\AKStudios\codigo-php`:

```bash
bash scripts/subir-entrega.sh AK-261201-001 "D:/Videos/Boda Rosa"       # carpeta completa
bash scripts/subir-entrega.sh AK-261201-001 "D:/Videos/Boda Rosa.mp4"   # un archivo
bash scripts/subir-entrega.sh --ver AK-261201-001                       # ver lo que hay
```

Si la subida se corta, ejecuta lo mismo otra vez: retoma y no duplica.
También se puede subir con Cyberduck (perfil S3, mismo endpoint y llave).

Consejos:
- Súbelo el mismo día en que avisas al cliente (los 14 días cuentan desde
  la subida).
- Nombres claros: «Boda Rosa y Luis - Película.mp4», «Tráiler.mp4».
- Para muchas fotos sueltas, mejor un .zip (una sola descarga).

## Si algo falla

- **El panel dice «completa los datos de Cloudflare R2»**: faltan los
  `R2_*` en el `.env` del servidor (o falta `php artisan optimize`).
- **«revisa la llave R2 del .env»**: la llave está mal copiada, se borró o
  no tiene acceso a `ak-entregas`. Crea otra en Cloudflare y reemplázala.
- **El cliente dice que ya no está**: pasaron los 14 días. Vuelve a subirlo
  y publica.
- Para quitar todos los accesos: borra las llaves en Cloudflare → R2 →
  Administrar tokens de API.

## Costos

10 GB-mes gratis; después ~US$ 0,015 por GB al mes. Las descargas no se
cobran. Con la regla de 14 días, cada entrega ocupa espacio solo dos
semanas.
