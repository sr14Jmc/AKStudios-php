<?php

/**
 * Respaldos (php artisan ak:backup): base comprimida y comprobada, fotos
 * (galerías y web) en copias que reutilizan lo que no cambió, .env privado,
 * limpieza de copias viejas, estado para el Resumen y aviso si falla.
 */

namespace Tests\Feature;

use App\Models\User;
use App\Services\BackupService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BackupTest extends TestCase
{
    use RefreshDatabase;

    private string $root;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed();
        $this->root = sys_get_temp_dir().DIRECTORY_SEPARATOR.'ak-backup-'.uniqid();
        foreach (['galerias/g1', 'uploads/media'] as $d) {
            mkdir($this->root.DIRECTORY_SEPARATOR.$d, 0777, true);
        }
        file_put_contents($this->root.'/galerias/g1/foto.webp', str_repeat('A', 5000));
        file_put_contents($this->root.'/uploads/media/web.webp', str_repeat('B', 3000));
        config([
            'ak.backup_dir' => $this->root.DIRECTORY_SEPARATOR.'respaldos',
            'ak.galleries_dir' => $this->root.DIRECTORY_SEPARATOR.'galerias',
            'ak.uploads_dir' => $this->root.DIRECTORY_SEPARATOR.'uploads',
        ]);
    }

    protected function tearDown(): void
    {
        $this->rm($this->root);
        parent::tearDown();
    }

    private function rm(string $dir): void
    {
        foreach (scandir($dir) ?: [] as $e) {
            if ($e === '.' || $e === '..') {
                continue;
            }
            $p = $dir.DIRECTORY_SEPARATOR.$e;
            is_dir($p) ? $this->rm($p) : @unlink($p);
        }
        @rmdir($dir);
    }

    public function test_respaldo_completo_y_copias_que_reutilizan_lo_igual(): void
    {
        $this->artisan('ak:backup')->expectsOutputToContain('Respaldo listo')->assertSuccessful();
        $dir = $this->root.'/respaldos';
        $dumps = glob($dir.'/base/*.sql.gz');
        $this->assertCount(1, $dumps);
        $sql = gzdecode((string) file_get_contents($dumps[0]));
        $this->assertStringContainsString('CREATE TABLE "reservation_requests"', $sql);
        $this->assertStringContainsString('INSERT INTO "categories"', $sql);

        $snap = glob($dir.'/archivos/*', GLOB_ONLYDIR);
        $this->assertCount(1, $snap);
        $this->assertSame(str_repeat('A', 5000), file_get_contents($snap[0].'/galerias/g1/foto.webp'));
        $this->assertSame(str_repeat('B', 3000), file_get_contents($snap[0].'/web/media/web.webp'));
        $status = app(BackupService::class)->status();
        $this->assertTrue($status['ok']);
        $this->assertSame([2, 2], [$status['files']['count'], $status['files']['copied']]);

        // Segunda copia: nada cambió, nada se vuelve a copiar (pero la copia está completa).
        $this->travel(1)->seconds();
        $second = app(BackupService::class)->run();
        $this->assertSame([2, 0], [$second['files']['count'], $second['files']['copied']]);
        $last = $this->root.'/respaldos/archivos/'.$second['files']['dir'];
        $this->assertSame(str_repeat('A', 5000), file_get_contents($last.'/galerias/g1/foto.webp'));

        // Resumen del panel (administrador).
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->get('/panel')->assertSee('Respaldo al día');
    }

    public function test_limpieza_y_aviso_de_falla(): void
    {
        $svc = app(BackupService::class);
        mkdir($this->root.'/respaldos/base', 0777, true);
        for ($i = 1; $i <= 32; $i++) {
            touch(sprintf('%s/respaldos/base/akstudios-2026-10-%02d_030000.sql.gz', $this->root, min($i, 31)).($i > 31 ? 'x' : ''));
        }
        $svc->run();
        $this->assertCount(BackupService::KEEP_DATABASE, glob($this->root.'/respaldos/base/*'));

        // Falla (mysqldump inexistente en una base MySQL simulada): queda el aviso.
        config(['database.default' => 'mysql', 'ak.mysqldump' => $this->root.'/no-existe']);
        $this->artisan('ak:backup')->expectsOutputToContain('Respaldo fallido')->assertFailed();
        config(['database.default' => 'sqlite']);
        $this->assertFalse($svc->status()['ok']);
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->get('/panel')->assertSee('El último respaldo falló');
    }
}
