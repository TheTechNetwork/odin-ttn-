<?php

namespace App\Http\Controllers;

use App\Jobs\CertificateCheck;
use App\Website;
use Illuminate\Http\Request;

class CertificateReportController extends Controller
{
    /**
     * Handle the incoming request.
     *
     * @return array
     */
    public function __invoke(Request $request, Website $website)
    {
        if ($request->has('refresh')) {
            CertificateCheck::dispatchSync($website);
        }

        $scan = $website->certificates()->latest()->first();

        if (! $scan) {
            return [
                'state' => 'Scan in progress...',
            ];
        }

        return $scan;
    }
}
