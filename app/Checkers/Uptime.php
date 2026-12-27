<?php

namespace App\Checkers;

use App\Jobs\CacheUptimeReport;
use App\Notifications\WebsiteIsBackUp;
use App\Notifications\WebsiteIsDown;
use App\UptimeScan;
use App\Website;
use Exception;
use GuzzleHttp\Client;
use GuzzleHttp\RequestOptions;
use GuzzleHttp\TransferStats;
use Illuminate\Support\Sleep;
use Illuminate\Support\Str;

class Uptime
{
    private const RETRY_TIMES = 3;

    private const RETRY_SLEEP_SECONDS = 5;

    public function __construct(private Website $website) {}

    public function run(): void
    {
        $this->fetch();
        $this->notify();

        CacheUptimeReport::dispatch($this->website);
    }

    private function fetch(): void
    {
        $result = $this->request();

        for ($attempt = 1; $attempt < self::RETRY_TIMES && ! $result['was_online']; $attempt++) {
            Sleep::for(self::RETRY_SLEEP_SECONDS)->seconds();

            $result = $this->request();
        }

        $this->website->uptimes()->save(new UptimeScan($result));
    }

    /**
     * @return array{response_status: string, response_body: string, was_online: bool, response_time: float|int}
     */
    private function request(): array
    {
        $responseTime = 3001;
        $keywordFound = false;
        $keyword = (string) $this->website->uptime_keyword;

        try {
            $response = app(Client::class)->request('GET', $this->website->url, [
                RequestOptions::ON_STATS => function (TransferStats $stats) use (&$responseTime) {
                    $responseTime = $stats->getTransferTime();
                },
                RequestOptions::HTTP_ERRORS => false,
                RequestOptions::VERIFY => false,
                RequestOptions::ALLOW_REDIRECTS => true,
                RequestOptions::HEADERS => [
                    'User-Agent' => config('app.user_agent'),
                ],
                RequestOptions::CONNECT_TIMEOUT => 20,
                RequestOptions::READ_TIMEOUT => 20,
                RequestOptions::TIMEOUT => 60,
            ]);

            $responseBody = mb_strtolower((string) $response->getBody());
            $keywordFound = Str::contains($responseBody, mb_strtolower($keyword));

            $reason = ! $keywordFound && $response->getStatusCode() === 200
                ? sprintf('Keyword: %s not found (%d)', $keyword, 200)
                : sprintf('%s (%d)', $response->getReasonPhrase(), $response->getStatusCode());
        } catch (Exception $exception) {
            $reason = $exception->getMessage();
            $responseBody = $exception->getTraceAsString();
        }

        return [
            'response_status' => $reason,
            'response_body' => $keywordFound ? '' : $responseBody,
            'was_online' => $keywordFound,
            'response_time' => $responseTime ?? 0,
        ];
    }

    private function notify(): void
    {
        $lastTwo = $this->website->uptimes()->take(2)->get();

        if ($lastTwo->count() !== 2) {
            return;
        }

        [$now, $previous] = $lastTwo;

        if ($now->online && $previous->offline) {
            $this->website->user->notify(new WebsiteIsBackUp($this->website));
        } elseif ($now->offline && $previous->online) {
            $this->website->user->notify(new WebsiteIsDown($this->website));
        }
    }
}
