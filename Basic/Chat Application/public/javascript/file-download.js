/**
 * File download tracking and handling
 */

/**
 * Track file download
 * @param {HTMLElement} element The download link element
 */
function trackDownload(element) {
    // Get file information from data attributes
    const filePath = $(element).data('file-path');
    const fileName = $(element).data('file-name');
    
    // Log download attempt
    console.log('Downloading file:', fileName, 'from path:', filePath);
    
    // Show download indicator
    showDownloadIndicator(element);
}

/**
 * Show download indicator
 * @param {HTMLElement} element The download link element
 */
function showDownloadIndicator(element) {
    const $container = $(element).closest('.message-file-attachment');
    
    // Add download indicator if it doesn't exist
    if ($container.find('.download-indicator').length === 0) {
        $container.append(`
            <div class="download-indicator">
                <div class="download-progress"></div>
                <span class="download-status">Downloading...</span>
            </div>
        `);
    }
    
    // Animate download progress
    const $progress = $container.find('.download-progress');
    $progress.css('width', '0%');
    
    // Simulate download progress (since we can't track actual browser downloads)
    setTimeout(() => { $progress.css('width', '30%'); }, 300);
    setTimeout(() => { $progress.css('width', '60%'); }, 600);
    setTimeout(() => { $progress.css('width', '90%'); }, 900);
    
    // Show download complete after a delay
    setTimeout(() => {
        $progress.css('width', '100%');
        $container.find('.download-status').text('Download complete');
        
        // Remove indicator after a delay
        setTimeout(() => {
            $container.find('.download-indicator').fadeOut(300, function() {
                $(this).remove();
            });
        }, 2000);
    }, 1200);
}

/**
 * Initialize file download handling
 */
function initFileDownload() {
    // Add CSS for download indicator
    const css = `
        .download-indicator {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            background-color: rgba(0, 0, 0, 0.7);
            padding: 5px 10px;
            border-radius: 0 0 8px 8px;
            display: flex;
            flex-direction: column;
            align-items: center;
        }
        
        .download-progress {
            height: 4px;
            background-color: #4CAF50;
            width: 0%;
            transition: width 0.3s ease;
            border-radius: 2px;
            margin-bottom: 5px;
            align-self: stretch;
        }
        
        .download-status {
            color: white;
            font-size: 12px;
            margin-bottom: 2px;
        }
        
        .message-file-attachment {
            position: relative;
        }
    `;
    
    // Add CSS to head
    $('<style>').text(css).appendTo('head');
    
    // Add click handler for download links
    $(document).on('click', '.message-file-download', function(e) {
        // Don't track if the event is already being handled
        if (e.isDefaultPrevented()) {
            return;
        }
        
        // Track download
        trackDownload(this);
    });
}

// Initialize when document is ready
$(document).ready(function() {
    initFileDownload();
});
