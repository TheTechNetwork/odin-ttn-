<?php

namespace App\Jobs;

use App\Checkers\BrowserConsole;
use App\CrawledPage;
use App\Website;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class BrowserConsoleCheck implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * @var CrawledPage
     */
    private $page;

    /**
     * @var Website
     */
    private $website;

    /**
     * Create a new job instance.
     */
    public function __construct(Website $website, CrawledPage $page)
    {
        $this->page = $page;
        $this->website = $website;
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        $checker = new BrowserConsole($this->website, $this->page);
        $checker->run();
    }
}
