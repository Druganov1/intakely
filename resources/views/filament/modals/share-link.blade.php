<div class="space-y-4">
    <div class="bg-gray-50 dark:bg-gray-800 rounded-lg p-4">
        <div class="flex items-center justify-between">
            <div class="flex-1 min-w-0">
                <p class="text-sm font-medium text-gray-900 dark:text-white truncate">
                    Share Link
                </p>
                <p class="text-sm text-gray-500 dark:text-gray-400 break-all">
                    {{ $shareUrl }}
                </p>
            </div>
            <button
                type="button"
                onclick="navigator.clipboard.writeText('{{ $shareUrl }}').then(() => {
                    // Show a small notification that it was copied
                    const notification = document.createElement('div');
                    notification.className = 'fixed top-4 right-4 bg-green-500 text-white px-4 py-2 rounded shadow-lg z-50';
                    notification.textContent = 'Link copied to clipboard!';
                    document.body.appendChild(notification);
                    setTimeout(() => notification.remove(), 2000);
                })"
                class="ml-3 flex-shrink-0 inline-flex items-center px-3 py-2 border border-gray-300 dark:border-gray-600 text-sm leading-4 font-medium rounded-md text-gray-700 dark:text-white bg-white dark:bg-gray-800 hover:bg-gray-50 dark:hover:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 transition-colors duration-200 shadow-sm"
            >
                <svg class="h-4 w-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"></path>
                </svg>
                Copy
            </button>
        </div>
    </div>
    
    <div class="text-sm text-gray-600 dark:text-gray-400">
        <p class="mb-2">
            <strong>How to use this link:</strong>
        </p>
        <ul class="list-disc list-inside space-y-1">
            <li>Share this link with your client to review the proposal</li>
            <li>The link will allow them to view the proposal details</li>
            <li>Anyone with this link can access the proposal</li>
        </ul>
    </div>
</div> 