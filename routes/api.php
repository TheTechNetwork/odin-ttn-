<?php

use App\Http\Controllers\CronPingController;
use Illuminate\Support\Facades\Route;

Route::get('websites/{website}/cron/before', [CronPingController::class, 'before'])->name('ping.start');
Route::get('websites/{website}/cron/after', [CronPingController::class, 'after'])->name('ping.stop');
