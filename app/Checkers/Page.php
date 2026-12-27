<?php

namespace App\Checkers;

use App\Crawler\CrawlObserver;
use App\Support\Browser;
use App\Website;
use Exception;
use GuzzleHttp\RequestOptions;
use Spatie\Crawler\Crawler;
use Spatie\Crawler\JavaScriptRenderers\BrowsershotRenderer;

class Page
{
    public function __construct(private Website $website) {}

    public function run(): void
    {
        $this->prune();
        $this->fetch();
    }

    private function prune(): void
    {
        $this->website->crawledPages()
            ->where('updated_at', '<', now()->subMonth())
            ->delete();
    }

    private function fetch(): void
    {
        try {
            Crawler::create($this->website->url, [
                RequestOptions::COOKIES => true,
                RequestOptions::CONNECT_TIMEOUT => 30,
                RequestOptions::TIMEOUT => 30,
                RequestOptions::HTTP_ERRORS => false,
                RequestOptions::VERIFY => false,
                RequestOptions::ALLOW_REDIRECTS => true,
            ])
                ->userAgent(config('app.user_agent'))
                ->ignoreRobots()
                ->executeJavaScript(new BrowsershotRenderer(app(Browser::class)->open()))
                ->delay(1000)
                ->concurrency(3)
                ->internalOnly()
                ->addObserver(new CrawlObserver($this->website))
                ->start();
        } catch (Exception $exception) {
            logger()->error($exception->getMessage());
        }
    }
}
