<?php

/**
 * El PHP del hosting tiene short_open_tag activo: un "<?" literal en una
 * vista (por ejemplo "<?xml") hace que Blade no compile esa parte y la web
 * da error 500, aunque en la PC (short_open_tag apagado) todo funcione.
 * Esta prueba impide que vuelva a pasar.
 */

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

class BladeShortTagsTest extends TestCase
{
    public function test_ninguna_vista_tiene_etiquetas_cortas_de_php(): void
    {
        $dir = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(dirname(__DIR__, 2).'/resources/views'));
        $found = [];
        foreach ($dir as $file) {
            if ($file->isFile() && str_ends_with($file->getFilename(), '.blade.php')
                && str_contains(file_get_contents($file->getPathname()), '<?')) {
                $found[] = $file->getPathname();
            }
        }

        $this->assertSame([], $found, 'Escribe "<"."?" en vez de "<?" (el hosting tiene short_open_tag activo).');
    }
}
