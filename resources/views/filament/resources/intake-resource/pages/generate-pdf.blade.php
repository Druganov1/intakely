<x-filament-panels::page>
    {{-- Loading State --}}
    @if($this->isGenerating)
        <x-filament::section>
            <div class="flex flex-col items-center justify-center py-12">
                <x-filament::loading-indicator class="h-8 w-8" />
                <div class="mt-4 text-center">
                    <h3 class="text-lg font-medium">Generating PDF Report</h3>
                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Our AI is processing your intake data. This may take a few seconds.</p>
                </div>
            </div>
        </x-filament::section>
    @endif

    {{-- Error State --}}
    @if($this->errorMessage)
        <x-filament::section>
            <div class="rounded-lg bg-gray-50 p-4 dark:bg-white/5">
                <div class="flex">
                    <div class="flex-shrink-0">
                        <x-heroicon-o-exclamation-triangle class="h-5 w-5 text-warning-400" />
                    </div>
                    <div class="ml-3">
                        <h3 class="text-sm font-medium">PDF Generation Failed</h3>
                        <div class="mt-2 text-sm text-gray-600 dark:text-gray-400">
                            <p>{{ $this->errorMessage }}</p>
                        </div>
                        <div class="mt-4">
                            <x-filament::button 
                                wire:click="regeneratePdf" 
                                icon="heroicon-o-arrow-path">
                                Try Again
                            </x-filament::button>
                        </div>
                    </div>
                </div>
            </div>
        </x-filament::section>
    @endif

    {{-- Success State with PDF Preview --}}
    @if($this->isCompleted && $this->pdfUrl)
        {{-- Simple success message with download actions --}}
        <x-filament::section>
            <div class="flex items-center justify-between">
                <div class="flex items-center space-x-3">
                    <x-heroicon-o-check-circle class="h-5 w-5 text-success-500" />
                    <div>
                        <h3 class="text-sm font-medium">PDF Generated Successfully</h3>
                        <p class="text-sm text-gray-500 dark:text-gray-400">Your intake report is ready for preview and download.</p>
                    </div>
                </div>
                <div class="flex items-center space-x-3">
                    <x-filament::button 
                        tag="a"
                        :href="$this->pdfUrl" 
                        download 
                        icon="heroicon-o-arrow-down-tray">
                        Download PDF
                    </x-filament::button>
                    
                    <x-filament::button 
                        wire:click="regeneratePdf" 
                        color="gray"
                        icon="heroicon-o-arrow-path">
                        Regenerate
                    </x-filament::button>
                </div>
            </div>
        </x-filament::section>

        {{-- PDF Preview Section --}}
        <x-filament::section>
            <x-slot name="heading">
                PDF Preview
            </x-slot>
            
            <x-slot name="description">
                Preview your intake report below. You can scroll through the document and download it when ready.
            </x-slot>

            <div class="w-full" style="height: 80vh;">
                <iframe 
                    src="{{ $this->pdfUrl }}" 
                    class="w-full h-full border border-gray-200 rounded-lg dark:border-gray-700"
                    title="PDF Preview">
                    <div class="flex items-center justify-center p-8">
                        <div class="text-center">
                            <x-heroicon-o-document-text class="mx-auto h-12 w-12 text-gray-400" />
                            <h3 class="mt-2 text-sm font-medium">PDF Preview Not Available</h3>
                            <p class="mt-1 text-sm text-gray-500">Your browser does not support PDF preview.</p>
                            <div class="mt-6">
                                <x-filament::button 
                                    tag="a"
                                    :href="$this->pdfUrl" 
                                    download>
                                    Download PDF Instead
                                </x-filament::button>
                            </div>
                        </div>
                    </div>
                </iframe>
            </div>
        </x-filament::section>
    @endif

    <script>
        let pollingInterval;

        // Listen for Livewire events
        document.addEventListener('livewire:initialized', () => {
            console.log('Livewire initialized');
            
            // Start polling when page loads if needed
            Livewire.on('startPolling', () => {
                console.log('Starting polling...');
                pollingInterval = setInterval(() => {
                    console.log('Polling for completion...');
                    @this.pollForCompletion();
                }, 3000); // Poll every 3 seconds
            });

            // Stop polling when completed
            Livewire.on('stopPolling', () => {
                console.log('Stopping polling...');
                if (pollingInterval) {
                    clearInterval(pollingInterval);
                }
            });
            
            // Auto-start polling if we're in generating state
            @if($this->isGenerating)
                console.log('Auto-starting polling because isGenerating is true');
                pollingInterval = setInterval(() => {
                    console.log('Auto-polling for completion...');
                    @this.pollForCompletion();
                }, 3000);
            @endif
        });

        // Clean up on page unload
        window.addEventListener('beforeunload', () => {
            if (pollingInterval) {
                clearInterval(pollingInterval);
            }
        });
    </script>
    
    <x-filament-actions::modals />
</x-filament-panels::page>
