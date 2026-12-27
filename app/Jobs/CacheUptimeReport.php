<?php

namespace App\Jobs;

use App\Website;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class CacheUptimeReport implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * @var Website
     */
    private $website;

    /**
     * Create a new job instance.
     */
    public function __construct(Website $website)
    {
        $this->website = $website;
        $this->onQueue('default_long');
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        $this->website->generateUptimeReport(true);
        $this->website->unqueue('uptime');
    }

    public function tags()
    {
        return [
            static::class,
            'Website:'.$this->website->id,
        ];
    }
}
