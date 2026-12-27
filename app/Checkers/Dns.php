<?php

namespace App\Checkers;

use App\DnsScan;
use App\Notifications\DnsHasChanged;
use App\Support\DnsLookup;
use App\Support\TextDiff;
use App\Website;
use Exception;

class Dns
{
    public function __construct(private Website $website) {}

    public function run(): void
    {
        try {
            $records = app(DnsLookup::class)->records($this->website->dns_hostname);
        } catch (Exception $exception) {
            logger()->error($exception->getMessage());

            return;
        }

        $this->website->dns()->save(new DnsScan([
            'records' => $records,
            'flat' => $this->flatten($records),
        ]));

        $this->compare();
    }

    /**
     * @param  array<int, array<string, mixed>>  $records
     */
    private function flatten(array $records): string
    {
        return collect($records)->map(fn (array $item) => sprintf(
            '%s %s %s',
            $item['host'],
            $item['type'],
            $item['ip'] ?? $item['target'] ?? $item['mname'] ?? $item['txt'] ?? $item['ipv6'] ?? ''
        ))->sort()->values()->implode("\n");
    }

    private function compare(): void
    {
        $scans = $this->website->last_dns_scans;

        if ($scans->count() < 2) {
            return;
        }

        $scan = $scans->first();
        $scan->diff = TextDiff::between($scans->last()->flat, $scan->flat);
        $scan->save();

        if ($scan->diff) {
            $this->website->user->notify(new DnsHasChanged($this->website, $scan));
        }
    }
}
