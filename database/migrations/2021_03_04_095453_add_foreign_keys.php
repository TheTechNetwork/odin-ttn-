<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddForeignKeys extends Migration
{
    private const TABLES = [
        'open_graph_scans',
        'robot_scans',
        'dns_scans',
        'visual_diffs',
        'cron_pings',
        'uptime_scans',
        'certificate_scans',
        'crawled_pages',
    ];

    public function up(): void
    {
        foreach (self::TABLES as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->unsignedBigInteger('website_id')->change();
                $table->index('website_id');
                $table->foreign('website_id')->references('id')->on('websites')->onDelete('cascade');
            });
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->dropForeign(['website_id']);
                $table->dropIndex(['website_id']);
            });
        }
    }
}
