<?php

namespace App\Console\Commands;

use App\Website;
use Illuminate\Console\Command;

class ResetQueueStatus extends Command
{
    protected $signature = 'queue:reset';

    protected $description = 'Resets the queue status within the database';

    public function handle(): int
    {
        Website::query()->update([
            'in_queue_og' => 0,
            'in_queue_robots' => 0,
            'in_queue_ssl' => 0,
            'in_queue_crawler' => 0,
            'in_queue_dns' => 0,
            'in_queue_uptime' => 0,
        ]);

        foreach (['default', 'default_long'] as $queue) {
            $this->call('queue:clear', ['connection' => 'redis', '--queue' => $queue, '--force' => true]);
        }

        $this->info('Queue statuses all reset!');

        return $this->call('queue:flush');
    }
}
