<?php

namespace Tests\Feature;

use App\CrawledPage;
use App\Crawler\CrawlObserver;
use App\Jobs\BrowserConsoleCheck;
use App\Jobs\CertificateCheck;
use App\Jobs\DnsCheck;
use App\Jobs\OpenGraphCheck;
use App\Jobs\PageCheck;
use App\Jobs\RobotsCheck;
use App\Jobs\UptimeCheck;
use App\Jobs\VisualDiffCheck;
use App\Notifications\BrowserMessageDetected;
use App\Notifications\CertificateIsExpiring;
use App\Notifications\CertificateIsInvalid;
use App\Notifications\CertificateIsWeak;
use App\Notifications\CertificateWillExpire;
use App\Notifications\DnsHasChanged;
use App\Notifications\RobotsHasChanged;
use App\Notifications\VisualDifferenceFound;
use App\Notifications\WebsiteIsBackUp;
use App\Notifications\WebsiteIsDown;
use App\Support\Browser;
use App\Support\CertificateLookup;
use App\Support\DnsLookup;
use App\Support\ImageDiff;
use Embed\Embed;
use Embed\Http\Crawler as EmbedClient;
use Embed\Http\UrlPolicy;
use Exception;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Sleep;
use Mockery;
use Mockery\MockInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Browsershot\Browsershot;
use Spatie\Crawler\Crawler;
use Spatie\Crawler\CrawlResponse;
use Spatie\SslCertificate\SslCertificate;
use Tests\TestCase;

class CheckersTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
        Sleep::fake();
        Http::preventStrayRequests();
        $this->freezeSecond();
    }

    private function respondWith(Response|Exception ...$responses): Client
    {
        $client = new Client(['handler' => HandlerStack::create(new MockHandler($responses))]);
        $this->app->instance(Client::class, $client);

        return $client;
    }

    public function test_uptime_goes_down_and_comes_back(): void
    {
        $website = $this->website(['uptime_enabled' => 1, 'uptime_keyword' => 'Hello']);

        $this->respondWith(new Response(200, [], 'hello world'));
        UptimeCheck::dispatchSync($website);
        Notification::assertNothingSent();

        $this->travel(5)->minutes();
        $this->respondWith(new Response(500, [], 'a'), new Exception('Connection refused'), new Response(200, [], 'Maintenance'));
        UptimeCheck::dispatchSync($website);
        Notification::assertSentTo($website->user, WebsiteIsDown::class);
        Sleep::assertSleptTimes(2);

        $scan = $website->uptimes()->first();
        $this->assertFalse($scan->was_online);
        $this->assertSame('Keyword: Hello not found (200)', $scan->response_status);
        $this->assertSame('maintenance', $scan->response_body);

        $this->travel(90)->minutes();
        $this->respondWith(new Response(200, [], 'hello again'));
        UptimeCheck::dispatchSync($website);
        Notification::assertSentTo($website->user, WebsiteIsBackUp::class, function ($notification) use ($website) {
            $mail = $notification->toMail($website->user)->render();
            $this->assertStringContainsString('had been offline for 1 hour and 30 minutes', $mail);

            return true;
        });

        $this->assertEquals(0, $website->fresh()->in_queue_uptime);

        $this->travel(10)->minutes();
        $this->actingAs($website->user)->getJson("/websites/{$website->id}/uptime")
            ->assertOk()
            ->assertJsonPath('online', true)
            ->assertJsonPath('uptime.total', 66)
            ->assertJsonCount(3, 'events')
            ->assertJsonPath('events.1.state', 'down')
            ->assertJsonCount(3, 'response_times');

        $this->getJson('/status')->assertOk()->assertJsonPath('https://example.com.uptime.online', null);
    }

    public function test_an_unreachable_website_is_recorded_as_down(): void
    {
        $website = $this->website(['uptime_keyword' => 'Hello']);
        $this->respondWith(new Exception('No route'), new Exception('No route'), new Exception('No route'));

        UptimeCheck::dispatchSync($website);

        $this->assertSame('No route', $website->uptimes()->sole()->response_status);
    }

    public function test_changes_to_robots_txt_are_reported(): void
    {
        $website = $this->website();

        $this->respondWith(new Response(200, [], "User-agent: *\n"));
        RobotsCheck::dispatchSync($website);
        $this->travel(1)->hours();
        $this->respondWith(new Response(200, [], "User-agent: *\n"));
        RobotsCheck::dispatchSync($website);
        Notification::assertNothingSent();

        $this->travel(1)->hours();
        $this->respondWith(new Response(200, [], "User-agent: *\nDisallow: /\n"));
        RobotsCheck::dispatchSync($website);

        Notification::assertSentTo($website->user, RobotsHasChanged::class);
        $this->assertStringContainsString('+Disallow: /', $website->last_robot_scans->first()->diff);

        $this->actingAs($website->user)->getJson("/websites/{$website->id}/robots")
            ->assertJsonPath('now.txt', "User-agent: *\nDisallow: /\n")
            ->assertJsonPath('previous.txt', "User-agent: *\n");
    }

    public function test_changes_to_dns_are_reported_but_failed_lookups_are_not(): void
    {
        $website = $this->website(['url' => 'https://www.example.com']);
        $before = [['host' => 'example.com', 'type' => 'A', 'ip' => '192.0.2.1']];
        $after = [...$before, ['host' => 'example.com', 'type' => 'MX', 'target' => 'mail.example.com']];

        $this->mock(DnsLookup::class, function (MockInterface $mock) use ($before, $after) {
            $mock->shouldReceive('records')->with('example.com')->andReturn($before, $after);
        });

        DnsCheck::dispatchSync($website);
        $this->travel(1)->hours();
        DnsCheck::dispatchSync($website);

        Notification::assertSentToTimes($website->user, DnsHasChanged::class, 1);
        $this->assertSame("example.com A 192.0.2.1\nexample.com MX mail.example.com", $website->last_dns_scans->first()->flat);

        $this->mock(DnsLookup::class)->shouldReceive('records')->andThrow(new Exception('timeout'));
        DnsCheck::dispatchSync($website);

        Notification::assertSentToTimes($website->user, DnsHasChanged::class, 1);
        $this->assertDatabaseCount('dns_scans', 2);
    }

    #[DataProvider('certificates')]
    public function test_certificates_are_judged(int $days, ?string $grade, ?string $notification): void
    {
        $website = $this->website();
        $this->fakeCertificate(now()->subDays(30)->timestamp, now()->addDays($days)->addMinutes(5)->timestamp);

        Http::fake(['api.ssllabs.com/api/v3/*' => $grade
            ? Http::response(['endpoints' => [
                ['statusMessage' => 'In progress'],
                ['statusMessage' => 'Ready', 'grade' => $grade],
            ]])
            : Http::response('Too many requests', 429),
        ]);

        CertificateCheck::dispatchSync($website);

        $scan = $website->certificates()->sole();
        $this->assertSame($grade ?? 'N/A', $scan->grade);
        $this->assertEquals(0, $website->fresh()->in_queue_ssl);

        if ($notification) {
            Notification::assertSentTo($website->user, $notification, function ($sent) use ($website) {
                $this->assertNotEmpty((string) $sent->toMail($website->user)->render());

                return true;
            });
        } else {
            Notification::assertNothingSent();
        }

        $this->actingAs($website->user)->getJson("/websites/{$website->id}/ssl")
            ->assertOk()
            ->assertJsonPath('domain', 'example.com')
            ->assertJsonPath('was_valid', $days >= 0);
    }

    /**
     * @return array<string, array{int, ?string, ?class-string}>
     */
    public static function certificates(): array
    {
        return [
            'fine' => [60, 'A+', null],
            'fine while SSL Labs is unavailable' => [60, null, null],
            'weak' => [60, 'F', CertificateIsWeak::class],
            'expires this week' => [5, 'A', CertificateWillExpire::class],
            'expires today' => [0, 'A', CertificateIsExpiring::class],
            'expired' => [-5, 'A', CertificateIsInvalid::class],
        ];
    }

    private function fakeCertificate(int $from, int $to): void
    {
        $certificate = new SslCertificate([
            'subject' => ['CN' => 'example.com'],
            'issuer' => ['CN' => 'Test CA'],
            'extensions' => ['subjectAltName' => 'DNS:example.com, DNS:www.example.com'],
            'validFrom_time_t' => $from,
            'validTo_time_t' => $to,
        ]);

        $this->mock(CertificateLookup::class)->shouldReceive('find')->with('example.com')->andReturn($certificate);
    }

    public function test_the_time_until_a_certificate_expires_reads_forwards(): void
    {
        $website = $this->website();
        $scan = $website->certificates()->make(['valid_to' => now()->addDays(3)]);

        $this->assertSame('3 days', $scan->expires_in);
    }

    public function test_open_graph_details_are_read(): void
    {
        $website = $this->website();
        $client = $this->respondWith(new Response(200, ['Content-Type' => 'text/html'], <<<'HTML'
            <html><head><title>Fallback</title>
            <meta property="og:title" content="All Father">
            <meta property="og:description" content="Sees everything">
            <meta property="og:image" content="/image.png">
            <link rel="icon" href="/icon.png">
            </head><body></body></html>
            HTML));
        $crawler = new EmbedClient($client);
        $crawler->setUrlPolicy(UrlPolicy::default()->withResolver(fn () => ['10.0.0.1']));
        $this->app->instance(Embed::class, new Embed($crawler));

        OpenGraphCheck::dispatchSync($website);

        $this->actingAs($website->user)->getJson("/websites/{$website->id}/opengraph")->assertExactJson([
            'title' => 'All Father',
            'description' => 'Sees everything',
            'image' => 'https://example.com/image.png',
            'url' => 'https://example.com',
            'icon' => 'https://example.com/icon.png',
        ]);
    }

    public function test_the_crawler_records_what_it_finds(): void
    {
        Queue::fake([BrowserConsoleCheck::class]);
        $website = $this->website();
        $old = $website->crawledPages()->create(['url' => 'https://example.com/old']);
        CrawledPage::whereKey($old->id)->update(['updated_at' => now()->subMonths(2)]);

        Crawler::create($website->url)
            ->ignoreRobots()
            ->internalOnly()
            ->addObserver(new CrawlObserver($website))
            ->fake([
                'https://example.com' => '<a href="/about">About</a><a href="/gone">Gone</a><a href="https://elsewhere.test">Other</a>',
                'https://example.com/about' => 'About',
                'https://example.com/gone' => CrawlResponse::fake('', 404),
            ])
            ->start();

        $this->assertSame('200 - OK', $website->crawledPages()->firstWhere('url', 'https://example.com/about')->response);
        $this->assertDatabaseMissing('crawled_pages', ['url' => 'https://elsewhere.test']);
        Queue::assertPushed(BrowserConsoleCheck::class, 3);

        $gone = $website->crawledPages()->firstWhere('url', 'https://example.com/gone');
        $this->assertStringContainsString('404', $gone->response.$gone->exception);
    }

    public function test_pages_not_seen_for_a_month_are_forgotten(): void
    {
        $website = $this->website(['url' => 'http://127.0.0.1:1']);
        $page = $website->crawledPages()->create(['url' => 'http://127.0.0.1:1/old']);
        CrawledPage::whereKey($page->id)->update(['updated_at' => now()->subMonths(2)]);

        PageCheck::dispatchSync($website);

        $this->assertModelMissing($page);
        $this->assertEquals(0, $website->fresh()->in_queue_crawler);
    }

    public function test_browser_messages_are_reported(): void
    {
        $website = $this->website();
        $page = $website->crawledPages()->create(['url' => 'https://example.com/a', 'response' => '200 - OK']);
        $this->fakeBrowser([
            'consoleMessages' => [[
                'type' => 'error', 'message' => '<b>Broken</b>',
                'location' => ['url' => 'https://example.com/app.js', 'lineNumber' => 4],
            ]],
            'pageErrors' => [['name' => 'TypeError', 'message' => 'x is undefined']],
        ]);

        BrowserConsoleCheck::dispatchSync($website, $page);

        Notification::assertSentTo($website->user, BrowserMessageDetected::class);
        $this->assertSame("<b>Broken</b>\nhttps://example.com/app.js:5\n\nTypeError: x is undefined", $page->fresh()->messages);

        $this->actingAs($website->user)->getJson("/websites/{$website->id}/problems")
            ->assertJsonPath('count', 1)
            ->assertJsonPath('pages.0.id', $page->id);
        $this->deleteJson("/websites/{$website->id}/problems/{$page->id}/delete")
            ->assertJsonPath('count', 0)
            ->assertJsonPath('pages', []);
    }

    public function test_a_failing_browser_is_not_blamed_on_the_page(): void
    {
        $website = $this->website();
        $page = $website->crawledPages()->create(['url' => 'https://example.com/a', 'messages' => 'old']);
        $browser = Mockery::mock(Browsershot::class);
        $browser->shouldReceive('windowSize')->andReturnSelf();
        $browser->shouldReceive('consoleMessages')->andThrow(new Exception('Chrome is missing'));
        $this->mock(Browser::class)->shouldReceive('open')->andReturn($browser);

        BrowserConsoleCheck::dispatchSync($website, $page);

        Notification::assertNothingSent();
        $this->assertNull($page->fresh()->messages);
    }

    /**
     * @param  array{consoleMessages: array<int, mixed>, pageErrors: array<int, mixed>}  $output
     */
    private function fakeBrowser(array $output): void
    {
        $browser = Mockery::mock(Browsershot::class);
        $browser->shouldReceive('windowSize')->andReturnSelf();
        $browser->shouldReceive('consoleMessages')->andReturn($output['consoleMessages']);
        $browser->shouldReceive('pageErrors')->andReturn($output['pageErrors']);
        $this->mock(Browser::class)->shouldReceive('open')->andReturn($browser);
    }

    public function test_visual_differences_are_reported(): void
    {
        Storage::fake('screenshots');
        $url = 'https://example.com/a';
        $website = $this->website(['visual_diff_enabled' => 1, 'visual_diff_urls' => $url]);

        $browser = Mockery::mock(Browsershot::class);
        $browser->shouldReceive('windowSize', 'fullPage', 'waitUntilNetworkIdle', 'setDelay')->andReturnSelf();
        $browser->shouldReceive('save')->andReturnUsing(fn (string $path) => file_put_contents($path, 'png'));
        $this->mock(Browser::class)->shouldReceive('open')->with($url)->andReturn($browser);
        $this->mock(ImageDiff::class)->shouldReceive('save')->andReturn(40, 41);

        VisualDiffCheck::dispatchSync($website, $url);
        $this->travel(1)->days();
        VisualDiffCheck::dispatchSync($website, $url);
        Notification::assertNothingSent();

        $this->travel(1)->days();
        VisualDiffCheck::dispatchSync($website, $url);
        Notification::assertSentTo($website->user, VisualDifferenceFound::class, function ($notification) use ($website) {
            $this->assertStringContainsString('diff-3-2.png', $notification->toMail($website->user)->render());

            return true;
        });

        $this->actingAs($website->user)->getJson("/websites/{$website->id}/visual-diffs")
            ->assertJsonCount(1)
            ->assertJsonPath('0.url', $url);
    }

    public function test_a_failed_screenshot_leaves_no_scan_behind(): void
    {
        Storage::fake('screenshots');
        $website = $this->website();
        $this->mock(Browser::class)->shouldReceive('open')->andThrow(new Exception('Chrome is missing'));

        VisualDiffCheck::dispatchSync($website, 'https://example.com/a');

        $this->assertDatabaseEmpty('visual_diffs');
    }
}
