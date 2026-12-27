<?php

namespace Tests\Feature;

use App\Jobs\CertificateCheck;
use App\Jobs\DnsCheck;
use App\Jobs\OpenGraphCheck;
use App\Jobs\PageCheck;
use App\Jobs\RobotsCheck;
use App\Jobs\UptimeCheck;
use App\Jobs\VisualDiffCheck;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CommandsTest extends TestCase
{
    #[DataProvider('scans')]
    public function test_a_scan_is_queued_once_for_every_website_that_wants_it(string $command, string $job, ?string $flag): void
    {
        Queue::fake();
        $this->website($flag ? [$flag => 1, 'visual_diff_urls' => 'https://example.com/a'] : []);

        if ($flag) {
            $this->website([$flag => 0]);
        }

        $this->artisan($command)->assertSuccessful();
        Queue::assertPushed($job, 1);

        // Visual diffs are not tracked while they wait.
        if ($flag !== 'visual_diff_enabled') {
            $this->artisan($command)->assertSuccessful();
            Queue::assertPushed($job, 1);
        }
    }

    /**
     * @return array<int, array{string, class-string, ?string}>
     */
    public static function scans(): array
    {
        return [
            ['scan:uptime', UptimeCheck::class, 'uptime_enabled'],
            ['scan:robots', RobotsCheck::class, 'robots_enabled'],
            ['scan:dns', DnsCheck::class, 'dns_enabled'],
            ['scan:certificates', CertificateCheck::class, 'ssl_enabled'],
            ['scan:opengraph', OpenGraphCheck::class, null],
            ['scan:crawler', PageCheck::class, 'crawler_enabled'],
            ['scan:visual-diffs', VisualDiffCheck::class, 'visual_diff_enabled'],
        ];
    }

    public function test_the_scans_are_scheduled(): void
    {
        $this->artisan('schedule:list')
            ->expectsOutputToContain('scan:uptime')
            ->expectsOutputToContain('scan:crawler')
            ->assertSuccessful();
    }
}
