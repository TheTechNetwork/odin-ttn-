<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddingBodyToUptimeResponse extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('uptime_scans', function (Blueprint $table) {
            $table->text('response_body')->nullable()->after('response_time');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('uptime_scans', function (Blueprint $table) {
            $table->dropColumn('response_body');
        });
    }
}
