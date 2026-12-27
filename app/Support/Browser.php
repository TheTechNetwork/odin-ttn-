<?php

namespace App\Support;

use Spatie\Browsershot\Browsershot;

class Browser
{
    /**
     * A headless browser, set up for this server and with our own user agent.
     */
    public function open(string $url = ''): Browsershot
    {
        $browser = (new Browsershot($url))->userAgent(config('app.user_agent'));

        if ($node = config('services.browser.node')) {
            $browser->setNodeBinary($node);
        }

        if ($chrome = config('services.browser.chrome')) {
            $browser->setChromePath($chrome);
        }

        if (config('services.browser.no_sandbox')) {
            $browser->noSandbox();
        }

        return $browser;
    }
}
