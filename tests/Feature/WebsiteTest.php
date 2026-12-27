<?php

namespace Tests\Feature;

use App\Jobs\CertificateCheck;
use App\Jobs\OpenGraphCheck;
use App\Jobs\UptimeCheck;
use App\Jobs\VisualDiffCheck;
use App\User;
use App\Website;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class WebsiteTest extends TestCase
{
    public function test_a_website_can_be_added_and_is_scanned_straight_away(): void
    {
        Queue::fake();
        $user = User::factory()->create();

        $this->actingAs($user)->get('/websites/create')->assertOk()->assertSee('Website URL');

        $this->post('/websites', [
            'url' => 'https://example.com:8443/some/page',
            'uptime_enabled' => '1',
            'uptime_keyword' => 'hello',
            'ssl_enabled' => '0',
            'visual_diff_enabled' => '1',
            'visual_diff_urls' => "https://example.com/a\nnot a url\nhttps://example.com/b",
        ])->assertSessionHas('flash');

        $website = Website::sole();
        $this->assertSame('https://example.com:8443', $website->url);
        $this->assertEquals($user->id, $website->user_id);

        Queue::assertPushed(OpenGraphCheck::class);
        Queue::assertPushed(UptimeCheck::class);
        Queue::assertNotPushed(CertificateCheck::class);
        Queue::assertPushed(VisualDiffCheck::class, 2);
    }

    public function test_a_website_needs_an_address_and_the_details_of_its_monitors(): void
    {
        $this->actingAs(User::factory()->create())
            ->post('/websites', ['url' => 'nope', 'uptime_enabled' => '1', 'cron_enabled' => '1'])
            ->assertSessionHasErrors(['url', 'uptime_keyword', 'cron_key']);
    }

    public function test_a_website_can_be_listed_searched_changed_and_removed(): void
    {
        $user = User::factory()->create();
        $website = $this->website(['ssl_enabled' => 1], $user);
        $this->website(['url' => 'https://other.test'], $user);

        $this->actingAs($user)->get('/websites')->assertOk()->assertSee('https://example.com')->assertSee('https://other.test');
        $this->get('/websites?search=example')->assertSee('https://example.com')->assertDontSee('https://other.test');
        $this->get('/websites?per_page=1')->assertDontSee('https://other.test');

        $this->get('/websites/'.$website->id)->assertRedirect('/websites/'.$website->id.'/edit');
        $this->get('/websites/'.$website->id.'/edit')
            ->assertOk()
            ->assertSee('CertificateReport')
            ->assertDontSee('DnsReport');

        $this->put('/websites/'.$website->id, ['url' => 'https://changed.test', 'ssl_enabled' => '0', 'dns_enabled' => '1'])
            ->assertSessionHas('flash', 'Changes saved.');
        $this->get('/websites/'.$website->id.'/edit')->assertSee('DnsReport')->assertDontSee('CertificateReport');

        $this->delete('/websites/'.$website->id)->assertRedirect('/websites');
        $this->assertModelMissing($website);
    }

    public function test_the_owner_of_a_website_can_not_be_changed_through_the_form(): void
    {
        $website = $this->website();

        $this->actingAs($website->user)->put('/websites/'.$website->id, ['url' => $website->url, 'user_id' => 99]);

        $this->assertEquals($website->user_id, $website->fresh()->user_id);
    }

    public function test_users_only_reach_their_own_websites(): void
    {
        $mine = $this->website();
        $theirs = $this->website(['url' => 'https://theirs.test', 'cron_key' => 'their-key']);
        $this->actLikeAWebServer();

        $this->actingAs($mine->user)->get('/websites')->assertSee($mine->url)->assertDontSee($theirs->url);
        $this->get('/websites/'.$theirs->id.'/edit')->assertNotFound();
        $this->delete('/websites/'.$theirs->id)->assertNotFound();
        $this->get('/websites/'.$theirs->id.'/dns')->assertNotFound();

        // Knowing the key for the cron pings is not the same as owning the website.
        $this->get('/websites/'.$theirs->id.'/edit?key=their-key')->assertNotFound();
        $this->get('/websites?key=their-key')->assertDontSee($theirs->url);
    }

    public function test_several_websites_can_be_removed_at_once_but_only_your_own(): void
    {
        $user = User::factory()->create();
        $one = $this->website([], $user);
        $two = $this->website([], $user);
        $kept = $this->website([], $user);
        $theirs = $this->website();
        $this->actLikeAWebServer();

        $this->actingAs($user)
            ->post('/websites/bulk', ['action' => 'delete', 'selected' => [$one->id, $two->id, $theirs->id]])
            ->assertSessionHas('flash', '2 websites removed.');

        $this->assertDatabaseCount('websites', 2);
        $this->assertModelExists($kept);
        $this->assertModelExists($theirs);
    }

    public function test_deleting_a_website_deletes_its_scans(): void
    {
        $website = $this->website();
        $website->dns()->create(['flat' => 'a']);

        $website->delete();

        $this->assertDatabaseEmpty('dns_scans');
    }
}
