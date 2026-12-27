<?php

namespace App\Checkers;

use App\OpenGraphScan;
use App\Website;
use Embed\Embed;

class OpenGraph
{
    public function __construct(private Website $website) {}

    public function run(): void
    {
        $embed = app(Embed::class);

        // Embed refuses private addresses, but the monitored website itself may be on the local network.
        $crawler = $embed->getCrawler();
        $crawler->setUrlPolicy($crawler->getUrlPolicy()->withAllowedHosts(
            trim((string) parse_url($this->website->url, PHP_URL_HOST), '[]')
        ));

        $info = $embed->get($this->website->url);

        $this->website->openGraph()->save(new OpenGraphScan([
            'title' => $info->title,
            'description' => $info->description,
            'image' => $this->address($info->image),
            'url' => $this->address($info->url),
            'icon' => $this->address($info->icon ?? $info->favicon),
        ]));
    }

    private function address(mixed $uri): ?string
    {
        return $uri === null ? null : (string) $uri;
    }
}
