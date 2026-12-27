<?php

namespace App\Checkers;

use App\Notifications\RobotsHasChanged;
use App\RobotScan;
use App\Support\TextDiff;
use App\Website;
use Exception;
use GuzzleHttp\Client;
use Illuminate\Support\Str;

class Robots
{
    private const RETRY_TIMES = 3;

    private const RETRY_SLEEP_MILLISECONDS = 5000;

    public function __construct(private Website $website) {}

    public function run(): void
    {
        $this->website->robots()->save(new RobotScan(['txt' => $this->fetch()]));

        $this->compare();
    }

    private function fetch(): string
    {
        try {
            return retry(self::RETRY_TIMES, function () {
                $body = (string) app(Client::class)->request('GET', $this->website->robots_url)->getBody();

                if (Str::contains($body, 'cURL error')) {
                    throw new Exception($body);
                }

                return $body;
            }, self::RETRY_SLEEP_MILLISECONDS);
        } catch (Exception $exception) {
            return $exception->getMessage();
        }
    }

    private function compare(): void
    {
        $scans = $this->website->last_robot_scans;

        if ($scans->count() < 2) {
            return;
        }

        $scan = $scans->first();
        $scan->diff = TextDiff::between($scans->last()->txt, $scan->txt);
        $scan->save();

        if ($scan->diff) {
            $this->website->user->notify(new RobotsHasChanged($this->website, $scan));
        }
    }
}
