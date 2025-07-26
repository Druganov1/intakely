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

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', function () {
        return Inertia::render('dashboard');
    })->name('dashboard');
});


Route::get('debugpdf', function () {

    $markdown = <<<MD
    # Monthly Report
    
    ## Introduction
    
    Lorem ipsum dolor sit amet, consectetur adipiscing elit. Donec vehicula lacus in orci fermentum, nec facilisis nulla blandit.
    
    ## Highlights
    
    - Increased user engagement by 30%
    - Reduced bounce rate
    - Improved load times on mobile devices
    
    ## Section 1: User Metrics
    
    ### Active Users
    
    1. John Doe
    2. Jane Smith
    3. Alice Johnson
    4. Bob Williams
    5. Charlie Brown
    
    ### Inactive Users
    
    - Lorem Ipsum
    - Dolor Sit
    - Amet Consectetur
    
    ## Section 2: System Logs
    
    ### Errors
    
    - [x] Database connection timeout
    - [x] Cache miss on homepage
    - [ ] Email delivery failed
    
    ### Warnings
    
    - Deprecated API usage
    - Low disk space
    
    ### Info
    
    Lorem ipsum dolor sit amet, consectetur adipiscing elit. Cras imperdiet lectus nec quam laoreet, sed convallis erat malesuada. Mauris fringilla viverra pulvinar. Integer vel augue leo.
    
    Lorem ipsum dolor sit amet, consectetur adipiscing elit. Donec lobortis, sem nec cursus egestas, libero nisl tincidunt leo, ac euismod est quam nec odio. Cras eu elit ut mi malesuada tristique nec in augue.
    
    ---
    
    ## Section 3: Random Notes
    
    - Nulla facilisi.
    - Proin tincidunt eros ut sem pulvinar porta.
    - Vivamus ac lorem vel dui rhoncus sagittis.
    - Suspendisse nec justo nec tortor tincidunt vestibulum.
    - Aenean in turpis eu eros faucibus viverra non a quam.
    - Fusce et dignissim eros.
    - Curabitur facilisis dapibus felis.
    
    ---
        ## Highlights
    
    - Increased user engagement by 30%
    - Reduced bounce rate
    - Improved load times on mobile devices
    
    ## Section 1: User Metrics
    
    ### Active Users
    
    1. John Doe
    2. Jane Smith
    3. Alice Johnson
    4. Bob Williams
    5. Charlie Brown
    
    ### Inactive Users
    
    - Lorem Ipsum
    - Dolor Sit
    - Amet Consectetur
    
    ## Section 2: System Logs
    
    ### Errors
    
    - [x] Database connection timeout
    - [x] Cache miss on homepage
    - [ ] Email delivery failed
    
    ### Warnings
    
    - Deprecated API usage
    - Low disk space
    
    ### Info
    
    Lorem ipsum dolor sit amet, consectetur adipiscing elit. Cras imperdiet lectus nec quam laoreet, sed convallis erat malesuada. Mauris fringilla viverra pulvinar. Integer vel augue leo.
    
    Lorem ipsum dolor sit amet, consectetur adipiscing elit. Donec lobortis, sem nec cursus egestas, libero nisl tincidunt leo, ac euismod est quam nec odio. Cras eu elit ut mi malesuada tristique nec in augue.
    
    ---
    
    ## Section 3: Random Notes
    
    - Nulla facilisi.
    - Proin tincidunt eros ut sem pulvinar porta.
    - Vivamus ac lorem vel dui rhoncus sagittis.
    - Suspendisse nec justo nec tortor tincidunt vestibulum.
    - Aenean in turpis eu eros faucibus viverra non a quam.
    - Fusce et dignissim eros.
    - Curabitur facilisis dapibus felis.
    ---
    MD;

    $content = app(Spatie\LaravelMarkdown\MarkdownRenderer::class)->toHtml($markdown);

    // return view('templates.pdf.intakeky-branded-pixel-development.template', ['content' => $html]);

  

    // $html = '<h1>Hello world</h1><p>This is a test PDF</p>';


    try {



        return pdf()
        ->footerView('templates.pdf.intakeky-branded-pixel-development.footer')
        ->withBrowsershot(function (Browsershot $browsershot) {
            return $browsershot->writeOptionsToFile(); 
        })
        ->headerView('templates.pdf.intakeky-branded-pixel-development.header')
        ->view('templates.pdf.intakeky-branded-pixel-development.template', compact('content'))
        ->name('output.pdf'); 
        


    } catch (\Throwable $e) {
    Log::error('PDF generation failed: ' . $e->getMessage());
    return response('PDF generation failed: ' . $e->getMessage(), 500);
}

});

Route::get('debugpdf2', function () {

    return view('templates.pdf.intakeky-branded-pixel-development.template');

});





require __DIR__.'/settings.php';
require __DIR__.'/auth.php';
