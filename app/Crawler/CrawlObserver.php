<?php

namespace App\Crawler;

use App\CrawledPage;
use App\Jobs\BrowserConsoleCheck;
use App\Website;
use GuzzleHttp\Exception\RequestException;
use Illuminate\Support\Str;
use Spatie\Crawler\CrawlObservers\CrawlObserver as SpatieCrawlObserver;
use Spatie\Crawler\CrawlProgress;
use Spatie\Crawler\CrawlResponse;
use Spatie\Crawler\Enums\ResourceType;
use Spatie\Crawler\TransferStatistics;

class CrawlObserver extends SpatieCrawlObserver
{
    public function __construct(private Website $website) {}

    public function willCrawl(string $url, ?string $linkText, ?ResourceType $resourceType = null): void
    {
        if (Str::startsWith($url, $this->website->url)) {
            $this->website->crawledPages()->firstOrCreate(['url' => $url]);
        }
    }

    public function crawled(string $url, CrawlResponse $response, CrawlProgress $progress): void
    {
        $page = $this->page($url);

        if (! $page) {
            return;
        }

        $page->exception = null;
        $page->response = $response->status().' - '.$response->toPsrResponse()->getReasonPhrase();

        if ($foundOnUrl = $response->foundOnUrl()) {
            $page->found_on = array_values(array_unique([...($page->found_on ?? []), $foundOnUrl]));
        }

        $page->save();

        BrowserConsoleCheck::dispatch($this->website, $page);
    }

    public function crawlFailed(
        string $url,
        RequestException $requestException,
        CrawlProgress $progress,
        ?string $foundOnUrl = null,
        ?string $linkText = null,
        ?ResourceType $resourceType = null,
        ?TransferStatistics $transferStats = null,
    ): void {
        $page = $this->page($url);

        if (! $page) {
            return;
        }

        $page->response = null;
        $page->exception = $requestException->getCode().' - '.$requestException->getMessage();
        $page->save();

        BrowserConsoleCheck::dispatch($this->website, $page);
    }

    private function page(string $url): ?CrawledPage
    {
        return $this->website->crawledPages()->firstWhere('url', $url);
    }
}
