<?php

declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | Cloudflare Proxy Mode
    |--------------------------------------------------------------------------
    |
    | When enabled, TrustProxies includes Cloudflare's published IPv4/IPv6
    | ranges and resolves the real client IP from CF-Connecting-IP ONLY when
    | REMOTE_ADDR belongs to a trusted Cloudflare CIDR.
    |
    */
    'cloudflare' => env('TRUST_CLOUDFLARE_PROXIES', false),

    /*
    |--------------------------------------------------------------------------
    | Explicit Reverse Proxies (On-Prem / Load Balancers)
    |--------------------------------------------------------------------------
    |
    | Comma-separated list of trusted proxy IPs or CIDRs (e.g. "10.0.0.1,192.168.1.0/24").
    | Never set '*' in production.
    |
    */
    'proxies' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env('TRUSTED_PROXIES', ''))
    ))),

    /*
    |--------------------------------------------------------------------------
    | Trusted Hosts
    |--------------------------------------------------------------------------
    |
    | Comma-separated host patterns in addition to APP_URL subdomains.
    |
    */
    'hosts' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env('TRUSTED_HOSTS', ''))
    ))),

    /*
    |--------------------------------------------------------------------------
    | Cloudflare Published IP Ranges
    |--------------------------------------------------------------------------
    */
    'cloudflare_ips' => [
        // IPv4
        '173.245.48.0/20',
        '103.21.244.0/22',
        '103.22.200.0/22',
        '103.31.4.0/22',
        '141.101.64.0/18',
        '108.162.192.0/18',
        '190.93.240.0/20',
        '188.114.96.0/20',
        '197.234.240.0/22',
        '198.41.128.0/17',
        '162.158.0.0/15',
        '104.16.0.0/13',
        '104.24.0.0/14',
        '172.64.0.0/13',
        '131.0.72.0/22',
        // IPv6
        '2400:cb00::/32',
        '2606:4700::/32',
        '2803:f800::/32',
        '2405:b500::/32',
        '2405:8100::/32',
        '2a06:98c0::/29',
        '2c0f:f248::/32',
    ],
];
