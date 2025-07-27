<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use App\Models\Intake;
use Illuminate\Support\Facades\Storage;
use Spatie\LaravelPdf\Facades\Pdf;
use App\Http\Controllers\PlantUMLHandler;
use Spatie\Browsershot\Browsershot;
use Illuminate\Support\Facades\App;


class RegenerateIntakeReportWithSignatureJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public Intake $intake,
        public string $signaturePath,
        public string $signedAt
    ) {
        $this->delay(5); // Wait 5 seconds for signature to be saved
    }

    public function wrapPlantUmlIdentifiers(string $uml): string
    {
        $lines = explode("\n", $uml);
        $wrapped = [];
    
        foreach ($lines as $line) {
            // Skip empty lines or start/end
            if (trim($line) === '' || str_starts_with(trim($line), '@')) {
                $wrapped[] = $line;
                continue;
            }
    
            // Match arrow-style lines: A -> B : message
            if (preg_match('/^(.*?)->(.*?):(.*)$/', $line, $matches)) {
                $from = trim($matches[1]);
                $to = trim($matches[2]);
                $msg = trim($matches[3]);
    
                $from = preg_match('/\s/', $from) && !str_starts_with($from, '"') ? "\"$from\"" : $from;
                $to = preg_match('/\s/', $to) && !str_starts_with($to, '"') ? "\"$to\"" : $to;
    
                $wrapped[] = "$from -> $to : $msg";
            } else {
                // Handle other lines like 'actor X'
                $wrapped[] = preg_replace_callback(
                    '/^(actor|participant|component|entity|boundary|control|database)\s+(.+)$/i',
                    function ($m) {
                        $type = $m[1];
                        $name = trim($m[2]);
                        if (str_contains($name, ' ') && !str_starts_with($name, '"')) {
                            $name = "\"$name\"";
                        }
                        return "$type $name";
                    },
                    $line
                );
            }
        }
    
        return implode("\n", $wrapped);
    }
    
    public function handle(): void
    {
        // Get the original AI response from the database
        $aiContent = $this->intake->ai_response;
        
        if (!$aiContent) {
            throw new \Exception('No AI response found for this intake');
        }

        // Clean up the response - remove any markdown code blocks if present
        $cleanedContent = trim($aiContent);
        if (str_starts_with($cleanedContent, '```json')) {
            $cleanedContent = substr($cleanedContent, 7);
        }
        if (str_ends_with($cleanedContent, '```')) {
            $cleanedContent = substr($cleanedContent, 0, -3);
        }
        $cleanedContent = trim($cleanedContent);
        
        // Remove control characters that cause JSON decode issues
        $cleanedContent = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $cleanedContent);
        // Normalize line endings
        $cleanedContent = str_replace(["\r\n", "\r"], "\n", $cleanedContent);
        
        $content = json_decode($cleanedContent, true);
        
        if ($content === null) {
            throw new \Exception('Failed to decode AI response JSON');
        }

        // Process diagrams
        $diagrams = $content['diagrams'];
        foreach ($diagrams as &$diagram) {
            if (!empty($diagram["uml"])) {
                $diagram["uml"] = $this->wrapPlantUmlIdentifiers($diagram["uml"]);
            }
            $diagram['svg_path'] = PlantUMLHandler::pumlToSvg($diagram['uml']);
        }

        $html = $content['report'];

        // Use the existing PDF path to replace the file
        $pdfPath = $this->intake->ai_pdf_path;
        
        if (!$pdfPath) {
            throw new \Exception('No PDF path found for this intake');
        }

        $pdf = Pdf::view('templates.pdf.intakeky-branded-pixel-development.template', [
                'content' => $html, 
                'diagrams' => $diagrams, 
                'diagram_title' => $content['diagram_title'],
                'client_signature' => 'storage/' . $this->signaturePath,
                'client_signed_at' => $this->signedAt
            ])
            ->headerView('templates.pdf.intakeky-branded-pixel-development.header', ['title' => $content['title']])
            ->footerView('templates.pdf.intakeky-branded-pixel-development.footer')
            ->withBrowsershot(function (Browsershot $b) {
                if (App::environment('production')) {
                    // Production environment (using Coolify / Linux / ARM)
                    $b->setChromePath('/root/.nix-profile/bin/chromium')
                      ->noSandbox()
                      ->writeOptionsToFile();
                } else {
                    // Local Windows (or other dev environment)
                    $b->noSandbox()
                    ->writeOptionsToFile();
                    // Don't set Chrome path or write options to file
                }
            })
            ->format('A4')
            ->disk('local');

        // Save to the same path, replacing the existing file
        $pdf->save($pdfPath);
        
        // Ensure proper file permissions so web server can read the file
        $filePath = Storage::disk('local')->path($pdfPath);
        if (file_exists($filePath)) {
            chmod($filePath, 0644); // rw-r--r--
            \Log::info('Set file permissions for PDF with signature', [
                'file_path' => $filePath,
                'permissions' => substr(sprintf('%o', fileperms($filePath)), -4)
            ]);
        }
    }
} 