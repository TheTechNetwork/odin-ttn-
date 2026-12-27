<?php

namespace App\Http\Controllers;

use App\Jobs\UptimeCheck;
use App\Website;
use Exception;
use Illuminate\Http\Request;

class UptimeReportController extends Controller
{
    /**
     * Handle the incoming request.
     *
     * @return array
     *
     * @throws Exception
     */
    public function __invoke(Request $request, Website $website)
    {
        if ($request->has('refresh')) {
            UptimeCheck::dispatchSync($website);
        }

        $response = $website->generateUptimeReport();

        return response($response);
    }
}
