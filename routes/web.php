<?php

use App\Http\Controllers\CertificateReportController;
use App\Http\Controllers\CronReportController;
use App\Http\Controllers\DnsCompareController;
use App\Http\Controllers\EditAccountController;
use App\Http\Controllers\OpenGraphController;
use App\Http\Controllers\ProblematicPageController;
use App\Http\Controllers\RobotCompareController;
use App\Http\Controllers\StatusReportController;
use App\Http\Controllers\UptimeReportController;
use App\Http\Controllers\VisualDiffsController;
use App\Http\Controllers\WebsiteController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Auth::routes([
    'register' => config('auth.registrations_enabled'),
]);

Route::middleware('auth')->group(function () {
    Route::redirect('/', '/websites')->name('home');

    Route::get('edit-account', [EditAccountController::class, 'edit'])->name('account.edit');
    Route::put('edit-account', [EditAccountController::class, 'update'])->name('account.update');

    Route::get('status', StatusReportController::class)->name('status');

    Route::post('websites/bulk', [WebsiteController::class, 'bulk'])->name('websites.bulk');
    Route::resource('websites', WebsiteController::class);
    Route::get('websites/{website}/robots', RobotCompareController::class)->name('robots');
    Route::get('websites/{website}/uptime', UptimeReportController::class)->name('uptime');
    Route::get('websites/{website}/ssl', CertificateReportController::class)->name('ssl');
    Route::get('websites/{website}/dns', DnsCompareController::class)->name('dns');
    Route::get('websites/{website}/opengraph', OpenGraphController::class)->name('opengraph');
    Route::get('websites/{website}/crons', CronReportController::class)->name('crons');
    Route::get('websites/{website}/problems', ProblematicPageController::class)->name('problems');
    Route::get('websites/{website}/problems/scan', [ProblematicPageController::class, 'scan'])->name('problems.scan');
    Route::delete('websites/{website}/problems/{page}/delete', [ProblematicPageController::class, 'delete'])->name('problems.delete');
    Route::get('websites/{website}/visual-diffs', VisualDiffsController::class)->name('visual-diffs');
});
