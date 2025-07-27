<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use App\Models\Intake;

class FixPdfPermissions extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'pdf:fix-permissions';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Fix permissions for all existing PDF files in containerized environment';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Fixing PDF file permissions for containerized environment...');

        // Get all intakes with PDF paths
        $intakes = Intake::whereNotNull('ai_pdf_path')->get();
        
        $fixedCount = 0;
        $errorCount = 0;

        foreach ($intakes as $intake) {
            $filePath = Storage::disk('local')->path($intake->ai_pdf_path);
            
            if (file_exists($filePath)) {
                $currentPermissions = fileperms($filePath);
                $currentPermString = substr(sprintf('%o', $currentPermissions), -4);
                
                // Check if permissions need fixing (should be 644 = rw-r--r--)
                if ($currentPermString !== '644') {
                    // Try to fix permissions
                    if (chmod($filePath, 0644)) {
                        $newPermString = substr(sprintf('%o', fileperms($filePath)), -4);
                        $this->info("Fixed permissions for intake {$intake->id}: {$currentPermString} → {$newPermString}");
                        $fixedCount++;
                    } else {
                        $this->error("Failed to fix permissions for intake {$intake->id} - may need sudo");
                        $errorCount++;
                    }
                } else {
                    $this->line("Intake {$intake->id}: permissions already correct ({$currentPermString})");
                }
            } else {
                // Try fallback paths for containerized environments
                $fallbackPaths = [
                    storage_path('app/private/' . $intake->ai_pdf_path),
                    storage_path('app/public/' . $intake->ai_pdf_path),
                    base_path('storage/app/private/' . $intake->ai_pdf_path),
                    base_path('storage/app/public/' . $intake->ai_pdf_path),
                ];
                
                $found = false;
                foreach ($fallbackPaths as $fallbackPath) {
                    if (file_exists($fallbackPath)) {
                        $this->info("Found file at fallback location: {$fallbackPath}");
                        $currentPermissions = fileperms($fallbackPath);
                        $currentPermString = substr(sprintf('%o', $currentPermissions), -4);
                        
                        if ($currentPermString !== '644') {
                            if (chmod($fallbackPath, 0644)) {
                                $newPermString = substr(sprintf('%o', fileperms($fallbackPath)), -4);
                                $this->info("Fixed permissions for intake {$intake->id}: {$currentPermString} → {$newPermString}");
                                $fixedCount++;
                            } else {
                                $this->error("Failed to fix permissions for intake {$intake->id} at fallback location");
                                $errorCount++;
                            }
                        } else {
                            $this->line("Intake {$intake->id}: permissions already correct at fallback location ({$currentPermString})");
                        }
                        $found = true;
                        break;
                    }
                }
                
                if (!$found) {
                    $this->warn("Intake {$intake->id}: file not found at any location");
                    $errorCount++;
                }
            }
        }

        $this->info("Completed! Fixed: {$fixedCount}, Errors: {$errorCount}");
        
        if ($errorCount > 0) {
            $this->warn("Some files couldn't be fixed. You may need to run this with elevated permissions in your container.");
        }
    }
} 