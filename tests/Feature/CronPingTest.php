<?php

namespace Tests\Feature;

use Tests\TestCase;

class CronPingTest extends TestCase
{
    public function test_a_task_can_report_its_start_and_end(): void
    {
        $website = $this->website(['cron_enabled' => 1, 'cron_key' => 'secret']);
        $this->actLikeAWebServer();

        $this->get("/websites/{$website->id}/cron/before?key=secret&task=backup")
            ->assertOk()
            ->assertContent('OK')
            ->assertHeader('Content-Type', 'text/plain; charset=utf-8');
        $this->get("/websites/{$website->id}/cron/after?key=secret")->assertOk();

        $this->actingAs($website->user)->getJson("/websites/{$website->id}/crons?limit=1")
            ->assertJsonPath('total', 2)
            ->assertJsonPath('found', 1);
        $this->assertDatabaseHas('cron_pings', ['event' => 'started', 'payload' => '{"task":"backup"}']);
        $this->assertDatabaseHas('cron_pings', ['event' => 'stopped']);
    }

    public function test_pings_with_a_missing_or_wrong_key_are_refused(): void
    {
        $website = $this->website(['cron_enabled' => 1, 'cron_key' => 'secret']);

        $this->get("/websites/{$website->id}/cron/before?key[]=secret")->assertUnauthorized();
        $this->get("/websites/{$website->id}/cron/before")->assertUnauthorized();

        $this->actLikeAWebServer();
        $this->get("/websites/{$website->id}/cron/before?key=wrong")->assertNotFound();
        $this->get("/websites/{$website->id}/cron/before")->assertNotFound();

        $this->assertDatabaseEmpty('cron_pings');
    }

    public function test_pings_are_refused_while_the_monitor_is_off(): void
    {
        $website = $this->website(['cron_enabled' => 0, 'cron_key' => 'secret']);

        $this->get("/websites/{$website->id}/cron/before?key=secret")->assertNotFound();
    }
}
