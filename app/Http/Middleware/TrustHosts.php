<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Illuminate\Http\Middleware\TrustHosts as Middleware;

class TrustHosts extends Middleware
{
    /**
     * Get the host patterns that should be trusted.
     *
     * @return array<int, string|null>
     */
    public function hosts(): array
    {
        $hosts = [
            $this->allSubdomainsOfApplicationUrl(),
        ];

        foreach ((array) config('trustedproxy.hosts', []) as $host) {
            if ($host !== '') {
                $hosts[] = '^'.preg_quote($host, '/').'$';
            }
        }

        return array_values(array_filter($hosts));
    }
}
