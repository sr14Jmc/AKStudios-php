<?php

/**
 * Respaldos automáticos (cron diario: php artisan ak:backup).
 *
 * En la carpeta de respaldos (AK_BACKUP_DIR; en el hosting
 * ~/respaldos/akstudios, fuera de la web) guarda:
 * - base/akstudios-AAAA-MM-DD_HHMMSS.sql.gz — base completa (mysqldump con
 *   --single-transaction: copia coherente sin detener la web);
 * - archivos/AAAA-MM-DD_HHMMSS/{galerias,web}/ — galerías privadas y fotos
 *   de la web. Lo que no cambió desde la copia anterior se enlaza (enlace
 *   duro) en vez de copiarse: cada día solo ocupa lo nuevo;
 * - config/env-AAAA-MM-DD_HHMMSS — el .env (contraseñas; permisos 600).
 * Conserva 30 copias de la base, 14 de archivos y 5 de la configuración.
 * Comprueba cada copia y deja el resultado en estado.json (lo muestra el
 * Resumen del panel). Un candado evita dos respaldos a la vez.
 */

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;
use RuntimeException;

class BackupService
{
    public const KEEP_DATABASE = 30;

    public const KEEP_FILES = 14;

    public const KEEP_CONFIG = 5;

    /** Carpeta de respaldos. */
    public function dir(): string
    {
        return rtrim((string) (config('ak.backup_dir') ?: storage_path('respaldos')), '/\\');
    }

    /**
     * Hace el respaldo completo y devuelve su resumen.
     *
     * @return array{ok: bool, at: string, database: array{file: string, bytes: int}, files: array{dir: string, count: int, copied: int, bytes: int}, error?: string}
     */
    public function run(): array
    {
        $dir = $this->dir();
        $this->ensureDir($dir);
        $lock = fopen($dir.DIRECTORY_SEPARATOR.'.candado', 'c');
        if (! $lock || ! flock($lock, LOCK_EX | LOCK_NB)) {
            throw new RuntimeException('Ya hay un respaldo en curso.');
        }
        $stamp = now('America/Lima')->format('Y-m-d_His');
        try {
            $summary = [
                'ok' => true,
                'at' => now('America/Lima')->toIso8601String(),
                'database' => $this->database($stamp),
                'files' => $this->files($stamp),
            ];
            $this->config($stamp);
            $this->prune('base', self::KEEP_DATABASE);
            $this->prune('archivos', self::KEEP_FILES);
            $this->prune('config', self::KEEP_CONFIG);
        } catch (\Throwable $e) {
            $summary = ['ok' => false, 'at' => now('America/Lima')->toIso8601String(), 'error' => $e->getMessage()];
            $this->writeStatus($summary);
            flock($lock, LOCK_UN);
            throw $e;
        }
        $this->writeStatus($summary);
        flock($lock, LOCK_UN);

        return $summary;
    }

    /**
     * Último resultado guardado (null si nunca se hizo un respaldo).
     *
     * @return array<string, mixed>|null
     */
    public function status(): ?array
    {
        $file = $this->dir().DIRECTORY_SEPARATOR.'estado.json';
        $data = is_file($file) ? json_decode((string) file_get_contents($file), true) : null;

        return is_array($data) ? $data : null;
    }

    // ───────────────────────── Base de datos ─────────────────────────

    /** @return array{file: string, bytes: int} */
    private function database(string $stamp): array
    {
        $this->ensureDir($this->dir().DIRECTORY_SEPARATOR.'base');
        $target = $this->dir().DIRECTORY_SEPARATOR.'base'.DIRECTORY_SEPARATOR."akstudios-{$stamp}.sql.gz";
        $raw = $target.'.tmp.sql';
        try {
            DB::connection()->getDriverName() === 'mysql' ? $this->mysqlDump($raw) : $this->sqliteDump($raw);
            $this->gzip($raw, $target);
        } finally {
            @unlink($raw);
        }
        // Comprobación: el archivo se descomprime entero y trae las tablas principales.
        $needles = ['CREATE TABLE', 'reservation_requests', 'clients', 'payment_movements'];
        $gz = gzopen($target, 'rb');
        $tail = '';
        while ($gz && ! gzeof($gz) && $needles) {
            $chunk = $tail.gzread($gz, 1024 * 1024);
            $needles = array_values(array_filter($needles, fn ($n) => ! str_contains($chunk, $n)));
            $tail = substr($chunk, -64);
        }
        if ($gz) {
            gzclose($gz);
        }
        if ($needles) {
            throw new RuntimeException('La copia de la base quedó incompleta (falta: '.implode(', ', $needles).').');
        }

        return ['file' => basename($target), 'bytes' => (int) filesize($target)];
    }

    /** mysqldump con la contraseña en un archivo temporal privado (no en la línea de comandos). */
    private function mysqlDump(string $raw): void
    {
        $c = config('database.connections.mysql');
        $cnf = $this->dir().DIRECTORY_SEPARATOR.'.mysql.cnf';
        file_put_contents($cnf, "[client]\nuser=\"{$c['username']}\"\npassword=\"".addcslashes((string) $c['password'], '"\\')."\"\nhost=\"{$c['host']}\"\nport={$c['port']}\n");
        @chmod($cnf, 0600);
        try {
            $result = Process::timeout(900)->run([
                config('ak.mysqldump', 'mysqldump'), '--defaults-extra-file='.$cnf, '--single-transaction', '--quick',
                '--no-tablespaces', '--default-character-set=utf8mb4', '--result-file='.$raw, $c['database'],
            ]);
        } finally {
            @unlink($cnf);
        }
        if (! $result->successful() || ! is_file($raw) || filesize($raw) === 0) {
            throw new RuntimeException('mysqldump falló: '.trim($result->errorOutput()));
        }
    }

    /** SQLite (PC y pruebas): esquema + datos como SQL. */
    private function sqliteDump(string $raw): void
    {
        $out = fopen($raw, 'wb');
        fwrite($out, "-- Respaldo AK JhamilMc Studios (SQLite)\n");
        foreach (DB::select("SELECT name, sql FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%' ORDER BY name") as $t) {
            fwrite($out, "\n{$t->sql};\n");
            foreach (DB::table($t->name)->get() as $row) {
                $values = array_map(fn ($v) => $v === null ? 'NULL' : DB::getPdo()->quote((string) $v), (array) $row);
                fwrite($out, "INSERT INTO \"{$t->name}\" VALUES (".implode(', ', $values).");\n");
            }
        }
        fclose($out);
    }

    private function gzip(string $from, string $to): void
    {
        $in = fopen($from, 'rb');
        $out = gzopen($to, 'wb6');
        while (! feof($in)) {
            gzwrite($out, (string) fread($in, 1024 * 1024));
        }
        fclose($in);
        gzclose($out);
    }

    // ───────────────────────── Archivos ─────────────────────────

    /** @return array{dir: string, count: int, copied: int, bytes: int} */
    private function files(string $stamp): array
    {
        $root = $this->dir().DIRECTORY_SEPARATOR.'archivos';
        $this->ensureDir($root);
        $previous = collect(glob($root.DIRECTORY_SEPARATOR.'*', GLOB_ONLYDIR) ?: [])->sort()->last();
        $target = $root.DIRECTORY_SEPARATOR.$stamp;
        $sources = [
            'galerias' => app(GalleryService::class)->dir(''),
            'web' => config('ak.uploads_dir') ?: public_path('uploads'),
        ];
        $stats = ['dir' => basename($target), 'count' => 0, 'copied' => 0, 'bytes' => 0];
        foreach ($sources as $name => $source) {
            $source = rtrim($source, '/\\');
            if (is_dir($source)) {
                $this->snapshot($source, $target.DIRECTORY_SEPARATOR.$name, $previous ? $previous.DIRECTORY_SEPARATOR.$name : null, $stats);
            }
        }

        return $stats;
    }

    /** Copia una carpeta; lo que no cambió desde la copia anterior se enlaza. */
    private function snapshot(string $from, string $to, ?string $previous, array &$stats): void
    {
        $this->ensureDir($to);
        foreach (scandir($from) ?: [] as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }
            $src = $from.DIRECTORY_SEPARATOR.$entry;
            $dst = $to.DIRECTORY_SEPARATOR.$entry;
            $old = $previous ? $previous.DIRECTORY_SEPARATOR.$entry : null;
            if (is_dir($src)) {
                $this->snapshot($src, $dst, $old, $stats);

                continue;
            }
            $stats['count']++;
            $same = $old && is_file($old) && filesize($old) === filesize($src) && filemtime($old) === filemtime($src);
            if (! ($same && @link($old, $dst))) {
                if (! copy($src, $dst)) {
                    throw new RuntimeException("No se pudo copiar {$src}.");
                }
                @touch($dst, (int) filemtime($src));
                $stats['copied']++;
                $stats['bytes'] += (int) filesize($src);
            }
        }
    }

    /** Copia privada del .env (contraseñas). */
    private function config(string $stamp): void
    {
        $env = base_path('.env');
        if (! is_file($env)) {
            return;
        }
        $dir = $this->dir().DIRECTORY_SEPARATOR.'config';
        $this->ensureDir($dir);
        copy($env, $dir.DIRECTORY_SEPARATOR."env-{$stamp}");
        @chmod($dir.DIRECTORY_SEPARATOR."env-{$stamp}", 0600);
    }

    // ───────────────────────── Utilidades ─────────────────────────

    /** Deja solo las $keep copias más recientes de una subcarpeta. */
    private function prune(string $sub, int $keep): void
    {
        $items = collect(glob($this->dir().DIRECTORY_SEPARATOR.$sub.DIRECTORY_SEPARATOR.'*') ?: [])->sort()->values();
        foreach ($items->slice(0, max(0, $items->count() - $keep)) as $old) {
            is_dir($old) ? $this->deleteTree($old) : @unlink($old);
        }
    }

    private function deleteTree(string $dir): void
    {
        foreach (scandir($dir) ?: [] as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }
            $path = $dir.DIRECTORY_SEPARATOR.$entry;
            is_dir($path) && ! is_link($path) ? $this->deleteTree($path) : @unlink($path);
        }
        @rmdir($dir);
    }

    private function ensureDir(string $dir): void
    {
        if (! is_dir($dir) && ! mkdir($dir, 0700, true) && ! is_dir($dir)) {
            throw new RuntimeException("No se pudo crear {$dir}.");
        }
    }

    private function writeStatus(array $summary): void
    {
        file_put_contents($this->dir().DIRECTORY_SEPARATOR.'estado.json', json_encode($summary, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT));
    }
}
