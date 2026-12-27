<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class PreventOverlappingJobs extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('websites', function (Blueprint $table) {
            $table->boolean('in_queue_uptime')->default(0)->after('crawler_enabled');
            $table->boolean('in_queue_dns')->default(0)->after('crawler_enabled');
            $table->boolean('in_queue_crawler')->default(0)->after('crawler_enabled');
            $table->boolean('in_queue_ssl')->default(0)->after('crawler_enabled');
            $table->boolean('in_queue_robots')->default(0)->after('crawler_enabled');
            $table->boolean('in_queue_og')->default(0)->after('crawler_enabled');

            $table->index('in_queue_uptime');
            $table->index('in_queue_dns');
            $table->index('in_queue_crawler');
            $table->index('in_queue_ssl');
            $table->index('in_queue_robots');
            $table->index('in_queue_og');

            $table->index('ssl_enabled');
            $table->index('uptime_keyword');
            $table->index('robots_enabled');
            $table->index('dns_enabled');
            $table->index('cron_enabled');
            $table->index('crawler_enabled');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        $queues = ['in_queue_uptime', 'in_queue_dns', 'in_queue_crawler', 'in_queue_ssl', 'in_queue_robots', 'in_queue_og'];
        $indexed = [...$queues, 'ssl_enabled', 'uptime_keyword', 'robots_enabled', 'dns_enabled', 'cron_enabled', 'crawler_enabled'];

        Schema::table('websites', function (Blueprint $table) use ($queues, $indexed) {
            foreach ($indexed as $column) {
                $table->dropIndex([$column]);
            }

            $table->dropColumn($queues);
        });
    }
}
