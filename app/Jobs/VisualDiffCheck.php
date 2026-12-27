<?php

namespace App\Jobs;

use App\Checkers\VisualDiff;
use App\Website;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class VisualDiffCheck implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * @var Website
     */
    private $website;

    private $url;

    /**
     * Create a new job instance.
     */
    public function __construct(Website $website, string $url)
    {
        $this->website = $website;
        $this->url = $url;
        $this->onQueue('default_long');
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        $checker = new VisualDiff($this->website, $this->url);
        $checker->run();
    }

    public function tags()
    {
        return [
            static::class,
            'Website:'.$this->website->id,
        ];
    }
}
