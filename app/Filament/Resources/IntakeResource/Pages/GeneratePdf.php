<?php

namespace App\Filament\Resources\IntakeResource\Pages;

use App\Filament\Resources\IntakeResource;
use App\Models\Intake;
use Filament\Resources\Pages\Page;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Notifications\Notification;
use App\Http\Controllers\AICommsController;
use Illuminate\Support\Facades\Storage;

class GeneratePdf extends Page
{
    use InteractsWithRecord;

    protected static string $resource = IntakeResource::class;

    protected static string $view = 'filament.resources.intake-resource.pages.generate-pdf';
    protected static ?string $title = 'Generate PDF';

    public $pdfUrl = null;
    public $isGenerating = true;
    public $isCompleted = false;
    public $errorMessage = null;

    protected $listeners = ['pollForCompletion'];

    public function mount(int | string $record): void
    {
        $this->record = $this->resolveRecord($record);
        
        \Log::info('GeneratePdf page mounted for record: ' . $this->getRecord()->id);
        \Log::info('Initial state - ai_processed_at: ' . $this->getRecord()->ai_processed_at . ', ai_pdf_path: ' . $this->getRecord()->ai_pdf_path);
        
        // Check if PDF already exists
        if ($this->getRecord()->ai_pdf_path && $this->getRecord()->ai_processed_at) {
            \Log::info('PDF already exists, showing completed state');
            $this->isGenerating = false;
            $this->isCompleted = true;
            // For authenticated users, we can access without token since they're admin
            $this->pdfUrl = route('pdf.view', $this->getRecord());
        } else {
            \Log::info('PDF does not exist, starting generation and polling');
            // Dispatch the job for PDF generation
            $this->generatePdf();
            // Start polling for completion
            $this->dispatch('startPolling');
        }
    }
 
    public function generatePdf()
    {
        try {
            $intake = $this->getRecord();
            
            // Dispatch the job (async)
            AICommsController::dispatchReportGeneration($intake);
            
            $this->isGenerating = true;
            $this->isCompleted = false;
            
        } catch (\Exception $e) {
            $this->isGenerating = false;
            $this->errorMessage = $e->getMessage();
            
            Notification::make()
                ->title('PDF Generation Failed')
                ->body('There was an error generating your PDF: ' . $e->getMessage())
                ->danger()
                ->send();
        }
    }

    public function pollForCompletion()
    {
        \Log::info('Polling for completion, record ID: ' . $this->getRecord()->id);
        
        $intake = $this->getRecord()->fresh(); // Refresh from database
        
        \Log::info('Fresh record - ai_processed_at: ' . $intake->ai_processed_at . ', ai_pdf_path: ' . $intake->ai_pdf_path);
        
        if ($intake->ai_processed_at) {
            \Log::info('Record is processed, stopping polling');
            $this->isGenerating = false;
            
            if ($intake->ai_pdf_path && !str_starts_with($intake->ai_response ?? '', 'Error:')) {
                // Success
                \Log::info('PDF generation successful');
                $this->isCompleted = true;
                // For authenticated users, we can access without token since they're admin
                $this->pdfUrl = route('pdf.view', $intake);
                
                Notification::make()
                    ->title('PDF Generated Successfully!')
                    ->body('Your intake report is ready for preview.')
                    ->success()
                    ->send();
                    
                $this->dispatch('stopPolling');
            } else {
                // Error
                \Log::info('PDF generation failed: ' . $intake->ai_response);
                $this->errorMessage = $intake->ai_response ?? 'Unknown error occurred';
                
                Notification::make()
                    ->title('PDF Generation Failed')
                    ->body('There was an error generating your PDF.')
                    ->danger()
                    ->send();
                    
                $this->dispatch('stopPolling');
            }
        } else {
            \Log::info('Record not yet processed, continuing polling');
        }
        // If not completed yet, polling will continue
    }

    public function regeneratePdf()
    {
        $this->isGenerating = true;
        $this->isCompleted = false;
        $this->errorMessage = null;
        $this->pdfUrl = null;
        
        $this->generatePdf();
        $this->dispatch('startPolling');
    }
}
