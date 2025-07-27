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

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', function () {
        return Inertia::render('dashboard');
    })->name('dashboard');
});








require __DIR__.'/settings.php';
require __DIR__.'/auth.php';
