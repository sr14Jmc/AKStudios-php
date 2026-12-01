<?php

/**
 * Firma de peticiones al almacenamiento de Cloudflare R2 (compatible con
 * Amazon S3, "Signature Version 4"), sin librerías externas.
 *
 * - presign(): enlace de descarga temporal. El navegador del cliente baja el
 *   archivo directo desde R2: el video nunca pasa por el hosting.
 * - headers(): cabeceras firmadas para que la web consulte R2 (listar los
 *   archivos de una carpeta).
 *
 * Las rutas se reciben sin codificar ("/ak-entregas/AK-261201-001/Boda Rosa.mp4")
 * y se codifican aquí. Probado con los ejemplos oficiales de AWS
 * (tests/Unit/S3SignerTest.php).
 */

namespace App\Support;

final class S3Signer
{
    private const ALGORITHM = 'AWS4-HMAC-SHA256';

    /** Hash SHA-256 de un cuerpo vacío (peticiones GET). */
    public const EMPTY_PAYLOAD = 'e3b0c44298fc1c149afbf4c8996fb92427ae41e4649b934ca495991b7852b855';

    public function __construct(
        private string $accessKey,
        private string $secretKey,
        private string $region = 'auto',
        private string $service = 's3',
    ) {}

    /**
     * URL firmada válida por $expires segundos (máximo 7 días).
     *
     * @param  string  $endpoint  "https://<cuenta>.r2.cloudflarestorage.com"
     * @param  string  $path  ruta sin codificar, con "/" inicial
     * @param  array<string, string>  $query  parámetros extra (p. ej. response-content-disposition)
     */
    public function presign(string $method, string $endpoint, string $path, int $expires, array $query = [], ?int $time = null): string
    {
        [$scheme, $host] = self::split($endpoint);
        [$amzDate, $date] = self::dates($time ?? time());
        $scope = "{$date}/{$this->region}/{$this->service}/aws4_request";
        $query += [
            'X-Amz-Algorithm' => self::ALGORITHM,
            'X-Amz-Credential' => "{$this->accessKey}/{$scope}",
            'X-Amz-Date' => $amzDate,
            'X-Amz-Expires' => (string) min(max($expires, 1), 604800),
            'X-Amz-SignedHeaders' => 'host',
        ];
        $canonicalQuery = self::canonicalQuery($query);
        $canonical = implode("\n", [$method, self::encodePath($path), $canonicalQuery, "host:{$host}\n", 'host', 'UNSIGNED-PAYLOAD']);
        $signature = $this->sign($canonical, $amzDate, $scope, $date);

        return "{$scheme}://{$host}".self::encodePath($path)."?{$canonicalQuery}&X-Amz-Signature={$signature}";
    }

    /**
     * Cabeceras firmadas (Authorization, x-amz-date, x-amz-content-sha256 y
     * las recibidas) para una petición con esos datos.
     *
     * @param  array<string, string>  $query
     * @param  array<string, string>  $headers
     * @return array<string, string>
     */
    public function headers(string $method, string $endpoint, string $path, array $query = [], array $headers = [], string $payload = '', ?int $time = null): array
    {
        [, $host] = self::split($endpoint);
        [$amzDate, $date] = self::dates($time ?? time());
        $scope = "{$date}/{$this->region}/{$this->service}/aws4_request";
        $payloadHash = hash('sha256', $payload);
        $all = array_change_key_case($headers, CASE_LOWER) + ['host' => $host, 'x-amz-content-sha256' => $payloadHash, 'x-amz-date' => $amzDate];
        ksort($all);
        $canonicalHeaders = '';
        foreach ($all as $name => $value) {
            $canonicalHeaders .= $name.':'.trim((string) preg_replace('/\s+/', ' ', $value))."\n";
        }
        $signed = implode(';', array_keys($all));
        $canonical = implode("\n", [$method, self::encodePath($path), self::canonicalQuery($query), $canonicalHeaders, $signed, $payloadHash]);
        $signature = $this->sign($canonical, $amzDate, $scope, $date);
        unset($all['host']); // la pone el cliente HTTP

        return $all + ['authorization' => self::ALGORITHM." Credential={$this->accessKey}/{$scope}, SignedHeaders={$signed}, Signature={$signature}"];
    }

    /** Parámetros ordenados y codificados como los espera S3 ("a=1&b=x%2Fy"). */
    public static function canonicalQuery(array $query): string
    {
        $pairs = [];
        foreach ($query as $key => $value) {
            $pairs[rawurlencode((string) $key)] = rawurlencode((string) $value);
        }
        ksort($pairs, SORT_STRING);
        $out = [];
        foreach ($pairs as $key => $value) {
            $out[] = "{$key}={$value}";
        }

        return implode('&', $out);
    }

    /** Codifica cada tramo de la ruta y conserva las "/". */
    public static function encodePath(string $path): string
    {
        return implode('/', array_map('rawurlencode', explode('/', $path === '' ? '/' : $path)));
    }

    /** Firma final: clave derivada (fecha → región → servicio) sobre el texto a firmar. */
    private function sign(string $canonical, string $amzDate, string $scope, string $date): string
    {
        $toSign = implode("\n", [self::ALGORITHM, $amzDate, $scope, hash('sha256', $canonical)]);
        $key = hash_hmac('sha256', $date, 'AWS4'.$this->secretKey, true);
        $key = hash_hmac('sha256', $this->region, $key, true);
        $key = hash_hmac('sha256', $this->service, $key, true);
        $key = hash_hmac('sha256', 'aws4_request', $key, true);

        return hash_hmac('sha256', $toSign, $key);
    }

    /** @return array{0: string, 1: string} [esquema, host (con puerto si no es el habitual)] */
    private static function split(string $endpoint): array
    {
        $parts = parse_url(rtrim($endpoint, '/'));
        $host = (string) ($parts['host'] ?? '');
        if (isset($parts['port'])) {
            $host .= ':'.$parts['port'];
        }

        return [$parts['scheme'] ?? 'https', $host];
    }

    /** @return array{0: string, 1: string} ["20130524T000000Z", "20130524"] */
    private static function dates(int $time): array
    {
        $amzDate = gmdate('Ymd\THis\Z', $time);

        return [$amzDate, substr($amzDate, 0, 8)];
    }
}
