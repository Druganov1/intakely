<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class EnsureStorageDirectories extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'storage:ensure-directories';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Ensure all necessary storage directories exist with proper permissions';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Ensuring storage directories exist...');

        // Directories to create
        $directories = [
            'app/private',
            'app/private/reports',
            'app/private/signatures',
            'app/public',
            'framework/cache',
            'framework/sessions',
            'framework/views',
            'logs',
        ];

        foreach ($directories as $directory) {
            $fullPath = storage_path($directory);
            
            if (!file_exists($fullPath)) {
                if (mkdir($fullPath, 0755, true)) {
                    $this->info("Created directory: {$directory}");
                } else {
                    $this->error("Failed to create directory: {$directory}");
                }
            } else {
                $this->line("Directory already exists: {$directory}");
            }

            // Ensure proper permissions
            if (file_exists($fullPath)) {
                chmod($fullPath, 0755);
                $this->line("Set permissions for: {$directory}");
            }
        }

        // Test storage disk access
        $this->info('Testing storage disk access...');
        
        try {
            $testPath = 'test-file-' . time() . '.txt';
            Storage::disk('local')->put($testPath, 'test');
            
            if (Storage::disk('local')->exists($testPath)) {
                Storage::disk('local')->delete($testPath);
                $this->info('✓ Local storage disk is working correctly');
            } else {
                $this->error('✗ Local storage disk test failed');
            }
        } catch (\Exception $e) {
            $this->error('✗ Storage disk test failed: ' . $e->getMessage());
        }

        $this->info('Storage directory setup complete!');
    }
} 