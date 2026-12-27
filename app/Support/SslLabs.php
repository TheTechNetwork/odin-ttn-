<?php

namespace App\Support;

use Illuminate\Support\Facades\Http;

class SslLabs
{
    /**
     * The grade SSL Labs gives a host, or null while their scan is still running.
     *
     * @see https://github.com/ssllabs/ssllabs-scan/blob/master/ssllabs-api-docs-v4.md
     */
    public function grade(string $hostname): ?string
    {
        $email = config('services.ssllabs.email');

        $endpoints = Http::baseUrl('https://api.ssllabs.com/api/'.($email ? 'v4' : 'v3'))
            ->withHeaders(array_filter(['email' => $email]))
            ->acceptJson()
            ->timeout(30)
            ->get('analyze', [
                'host' => $hostname,
                'publish' => 'off',
                'fromCache' => 'on',
                'maxAge' => 12,
                'ignoreMismatch' => 'off',
            ])
            ->throw()
            ->json('endpoints', []);

        return collect($endpoints)->firstWhere('statusMessage', 'Ready')['grade'] ?? null;
    }
}
