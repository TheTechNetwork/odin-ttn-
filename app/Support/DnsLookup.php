<?php

namespace App\Support;

use RuntimeException;

class DnsLookup
{
    /**
     * @return array<int, array<string, mixed>>
     */
    public function records(string $hostname): array
    {
        $records = @dns_get_record($hostname, DNS_ANY);

        if ($records === false) {
            throw new RuntimeException('DNS lookup failed for '.$hostname);
        }

        return $records;
    }
}
