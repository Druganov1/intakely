<?php

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use function Spatie\LaravelPdf\Support\pdf;
use Spatie\Browsershot\Browsershot;
use App\Http\Controllers\ProposalController;


Route::get('/', function () {
    return Inertia::render('welcome');
})->name('home');

Route::get('/proposal/review/{token}', [ProposalController::class, 'review'])->name('review-proposal');

// Secure PDF routes (token-based security)
Route::get('/pdf/view/{intake}', [ProposalController::class, 'viewPdf'])->name('pdf.view');
Route::get('/pdf/download/{intake}', [ProposalController::class, 'downloadPdf'])->name('pdf.download');

// Approval route (token-based security)
Route::post('/api/intakes/{intake}/approve', [ProposalController::class, 'approve'])->name('intake.approve');

// Job status check route (token-based security)
Route::get('/api/intakes/{intake}/job-status', [ProposalController::class, 'checkJobStatus'])->name('intake.job-status');

// Debug route for storage issues (remove in production)
Route::get('/debug/storage', function () {
    if (!app()->environment('production')) {
        return response()->json([
            'storage_path' => storage_path(),
            'app_path' => app_path(),
            'base_path' => base_path(),
            'local_disk_root' => Storage::disk('local')->path(''),
            'public_disk_root' => Storage::disk('public')->path(''),
            'storage_app_private_exists' => file_exists(storage_path('app/private')),
            'storage_app_public_exists' => file_exists(storage_path('app/public')),
            'storage_app_private_reports_exists' => file_exists(storage_path('app/private/reports')),
            'environment' => app()->environment(),
            'storage_permissions' => [
                'storage' => substr(sprintf('%o', fileperms(storage_path())), -4),
                'app_private' => file_exists(storage_path('app/private')) ? substr(sprintf('%o', fileperms(storage_path('app/private'))), -4) : 'N/A',
                'app_public' => file_exists(storage_path('app/public')) ? substr(sprintf('%o', fileperms(storage_path('app/public'))), -4) : 'N/A',
            ]
        ]);
    }
    abort(404);
})->name('debug.storage');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', function () {
        return Inertia::render('dashboard');
    })->name('dashboard');
});








require __DIR__.'/settings.php';
require __DIR__.'/auth.php';
