<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Jawira\PlantUmlToImage\Format;
use Jawira\PlantUmlToImage\PlantUml;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;
use App\Models\Intake;

class plantumlTest extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'test:plantuml {--debug-storage} {--test-job}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Test PlantUML generation or debug storage';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        if ($this->option('debug-storage')) {
            $this->debugStorage();
            return;
        }
        
        if ($this->option('test-job')) {
            $this->testJob();
            return;
        }

        $uml = <<<UML
        @startuml

        actor Administrateur
        Administrateur -> "Application Web" : Se connecter
        "Application Web" -> "Base de Données" : Authentifier l'administrateur
        Administrateur -> "Application Web" : Gérer les réparations
        "Application Web" -> "Base de Données" : Mettre à jour l'état de la réparation
        "Application Web" -> Client : Envoyer une notification de mise à jour

        @enduml
        UML;

        $plantUml = new PlantUml();
        $svg = $plantUml->convertTo($uml, Format::SVG);

        $random = Str::random(10);
        $filename = "plantuml-{$random}.svg";
        $path = storage_path("app/public/puml_diagrams/{$filename}");
        file_put_contents($path, $svg);
        $this->info("PlantUML image generated and saved as {$filename}");
    }

    private function debugStorage()
    {
        $this->info('=== Storage Debug Information ===');
        $this->info('storage_path(): ' . storage_path());
        $this->info('storage_path("app/private"): ' . storage_path('app/private'));
        $this->info('base_path(): ' . base_path());
        $this->info('app_path(): ' . app_path());
        
        $this->info('');
        $this->info('=== Storage Disk Information ===');
        $this->info('Local disk root: ' . Storage::disk('local')->path(''));
        $this->info('Public disk root: ' . Storage::disk('public')->path(''));
        
        $this->info('');
        $this->info('=== Testing File Operations ===');
        
        // Test creating a file
        $testFile = 'test-debug-' . Str::random(8) . '.txt';
        $testContent = 'Debug test file created at ' . now();
        
        try {
            Storage::disk('local')->put($testFile, $testContent);
            $this->info("✓ Created test file: {$testFile}");
            
            $exists = Storage::disk('local')->exists($testFile);
            $this->info("✓ File exists check: " . ($exists ? 'true' : 'false'));
            
            $content = Storage::disk('local')->get($testFile);
            $this->info("✓ File content retrieved: " . ($content === $testContent ? 'match' : 'mismatch'));
            
            Storage::disk('local')->delete($testFile);
            $this->info("✓ Test file deleted");
            
        } catch (\Exception $e) {
            $this->error("✗ Error with file operations: " . $e->getMessage());
        }
        
        $this->info('');
        $this->info('=== Intake PDF Paths ===');
        
        $intakes = Intake::whereNotNull('ai_pdf_path')->take(3)->get();
        foreach ($intakes as $intake) {
            $this->info("Intake ID: {$intake->id}");
            $this->info("  ai_pdf_path: {$intake->ai_pdf_path}");
            $this->info("  Full path: " . storage_path('app/private') . '/' . $intake->ai_pdf_path);
            $this->info("  Disk exists: " . (Storage::disk('local')->exists($intake->ai_pdf_path) ? 'true' : 'false'));
            $this->info("  File exists: " . (file_exists(storage_path('app/private') . '/' . $intake->ai_pdf_path) ? 'true' : 'false'));
            
            // Test all possible paths
            $possiblePaths = [
                Storage::disk('local')->path($intake->ai_pdf_path),
                storage_path('app/private') . '/' . $intake->ai_pdf_path,
                base_path('storage/app/private') . '/' . $intake->ai_pdf_path,
                '/app/storage/app/private/' . $intake->ai_pdf_path,
            ];
            
            foreach ($possiblePaths as $i => $path) {
                $exists = file_exists($path);
                $this->info("  Path {$i}: {$path} - " . ($exists ? 'EXISTS' : 'NOT FOUND'));
            }
            $this->info('');
        }
        
        $this->info('');
        $this->info('=== Directory Structure ===');
        $this->info('storage/app/private exists: ' . (is_dir(storage_path('app/private')) ? 'true' : 'false'));
        $this->info('storage/app/private/reports exists: ' . (is_dir(storage_path('app/private/reports')) ? 'true' : 'false'));
        
        if (is_dir(storage_path('app/private/reports'))) {
            $files = scandir(storage_path('app/private/reports'));
            $this->info('Files in reports directory: ' . implode(', ', array_filter($files, fn($f) => $f !== '.' && $f !== '..')));
        }
    }
    
    private function testJob()
    {
        $this->info('=== Testing Job Dispatch ===');
        
        // Get the first intake
        $intake = Intake::first();
        if (!$intake) {
            $this->error('No intakes found');
            return;
        }
        
        $this->info("Testing job dispatch for intake ID: {$intake->id}");
        
        try {
            // Dispatch the job
            \App\Jobs\GenerateIntakeReportJob::dispatch($intake);
            $this->info('✓ Job dispatched successfully');
            
            // Wait a moment and check if it was processed
            sleep(5);
            $intake->refresh();
            
            if ($intake->ai_processed_at) {
                $this->info('✓ Job completed successfully');
            } else {
                $this->info('⚠ Job not completed yet (check logs)');
            }
            
        } catch (\Exception $e) {
            $this->error('✗ Job dispatch failed: ' . $e->getMessage());
        }
    }
}
