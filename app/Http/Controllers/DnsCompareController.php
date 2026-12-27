<?php

namespace App\Http\Controllers;

use App\Jobs\DnsCheck;
use App\Website;
use Illuminate\Http\Request;

class DnsCompareController extends Controller
{
    /**
     * Handle the incoming request.
     *
     * @return array
     */
    public function __invoke(Request $request, Website $website)
    {
        if ($request->has('refresh')) {
            DnsCheck::dispatchSync($website);
        }

        $scans = $website->last_dns_scans;

        if ($scans->isEmpty()) {
            return [
                'now' => null,
                'previous' => null,
            ];
        }

        return [
            'now' => $scans[0],
            'previous' => $scans[1] ?? null,
        ];
    }
}
