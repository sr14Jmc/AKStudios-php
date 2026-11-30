<?php

/**
 * Proxies de confianza. La web publicada pasa por Cloudflare, que avisa la
 * IP real del visitante y que la conexión es https (cabeceras X-Forwarded-*).
 * Solo se cree a las direcciones de Cloudflare (su lista pública); si otra
 * IP manda esos avisos se ignoran, así nadie salta los límites de intentos
 * fingiendo otra IP. Laravel lee este archivo por su cuenta (TrustProxies).
 *
 * TRUSTED_PROXIES en el .env reemplaza la lista (separada por comas).
 * Lista oficial: https://www.cloudflare.com/ips/
 */

return [
    'proxies' => env('TRUSTED_PROXIES',
        '173.245.48.0/20,103.21.244.0/22,103.22.200.0/22,103.31.4.0/22,141.101.64.0/18,108.162.192.0/18,'
        .'190.93.240.0/20,188.114.96.0/20,197.234.240.0/22,198.41.128.0/17,162.158.0.0/15,104.16.0.0/13,'
        .'104.24.0.0/14,172.64.0.0/13,131.0.72.0/22,'
        .'2400:cb00::/32,2606:4700::/32,2803:f800::/32,2405:b500::/32,2405:8100::/32,2a06:98c0::/29,2c0f:f248::/32'
    ),
];
