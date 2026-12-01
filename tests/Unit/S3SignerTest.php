<?php

/**
 * Firma S3 (Signature Version 4) contra los ejemplos oficiales de la
 * documentación de Amazon S3 ("Authenticating Requests: Using Query
 * Parameters" y "Using the Authorization Header"). Si coinciden byte a byte,
 * R2 acepta nuestras firmas.
 */

namespace Tests\Unit;

use App\Support\S3Signer;
use PHPUnit\Framework\TestCase;

class S3SignerTest extends TestCase
{
    private const KEY = 'AKIAIOSFODNN7EXAMPLE';

    private const SECRET = 'wJalrXUtnFEMI/K7MDENG/bPxRfiCYEXAMPLEKEY';

    private function signer(): S3Signer
    {
        return new S3Signer(self::KEY, self::SECRET, 'us-east-1');
    }

    private function time(): int
    {
        return gmmktime(0, 0, 0, 5, 24, 2013);
    }

    public function test_enlace_firmado_del_ejemplo_oficial(): void
    {
        $url = $this->signer()->presign('GET', 'https://examplebucket.s3.amazonaws.com', '/test.txt', 86400, [], $this->time());

        $this->assertSame(
            'https://examplebucket.s3.amazonaws.com/test.txt?X-Amz-Algorithm=AWS4-HMAC-SHA256'
            .'&X-Amz-Credential=AKIAIOSFODNN7EXAMPLE%2F20130524%2Fus-east-1%2Fs3%2Faws4_request'
            .'&X-Amz-Date=20130524T000000Z&X-Amz-Expires=86400&X-Amz-SignedHeaders=host'
            .'&X-Amz-Signature=aeeed9bbccd4d02ee5c0109b86d86835f995330da4c265957d157751f604d404',
            $url,
        );
    }

    public function test_cabeceras_firmadas_de_los_ejemplos_oficiales(): void
    {
        // GET de un objeto con Range.
        $h = $this->signer()->headers('GET', 'https://examplebucket.s3.amazonaws.com', '/test.txt', [], ['Range' => 'bytes=0-9'], '', $this->time());
        $this->assertSame(
            'AWS4-HMAC-SHA256 Credential=AKIAIOSFODNN7EXAMPLE/20130524/us-east-1/s3/aws4_request, '
            .'SignedHeaders=host;range;x-amz-content-sha256;x-amz-date, Signature=f0e8bdb87c964420e857bd35b5d6ed310bd44f0170aba48dd91039c6036bdb41',
            $h['authorization'],
        );
        $this->assertSame(S3Signer::EMPTY_PAYLOAD, $h['x-amz-content-sha256']);
        $this->assertSame('20130524T000000Z', $h['x-amz-date']);
        $this->assertArrayNotHasKey('host', $h);

        // Listar el bucket (GET /?max-keys=2&prefix=J).
        $h = $this->signer()->headers('GET', 'https://examplebucket.s3.amazonaws.com', '/', ['max-keys' => '2', 'prefix' => 'J'], [], '', $this->time());
        $this->assertStringEndsWith('Signature=34b48302e7b5fa45bde8084f4b7868a86f0a534bc59db6670ed5711ef69dc6f7', $h['authorization']);
    }

    public function test_rutas_y_parametros_con_espacios_y_tildes(): void
    {
        $this->assertSame('/ak-entregas/AK-261201-001/Boda%20Ros%C3%A1%20%281%29.mp4', S3Signer::encodePath('/ak-entregas/AK-261201-001/Boda Rosá (1).mp4'));
        $this->assertSame('list-type=2&prefix=AK-261201-001%2F', S3Signer::canonicalQuery(['prefix' => 'AK-261201-001/', 'list-type' => '2']));

        $url = (new S3Signer('k', 's'))->presign('GET', 'https://acc.r2.cloudflarestorage.com', '/b/AK-1/Video final.mp4', 999999, ['response-content-disposition' => 'attachment'], $this->time());
        $this->assertStringStartsWith('https://acc.r2.cloudflarestorage.com/b/AK-1/Video%20final.mp4?X-Amz-Algorithm=', $url);
        $this->assertStringContainsString('X-Amz-Credential=k%2F20130524%2Fauto%2Fs3%2Faws4_request', $url);
        $this->assertStringContainsString('X-Amz-Expires=604800', $url, 'máximo 7 días');
        $this->assertStringContainsString('response-content-disposition=attachment', $url);
    }
}
