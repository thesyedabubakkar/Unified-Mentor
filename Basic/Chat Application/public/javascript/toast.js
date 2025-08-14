/**
 * Toast notification system
 * 
 * Provides real-time feedback to users about actions
 */

// Initialize toast container
$(document).ready(function() {
    if ($('.toast-container').length === 0) {
        $('body').append('<div class="toast-container"></div>');
    }
});

/**
 * Show a toast notification
 * @param {string} message - The message to display
 * @param {string} type - The type of toast (success, error, info, warning)
 * @param {number} duration - How long to show the toast in milliseconds
 */
function showToast(message, type = 'info', duration = 3000) {
    // Create toast container if it doesn't exist
    if ($('.toast-container').length === 0) {
        $('body').append('<div class="toast-container"></div>');
    }
    
    // Get icon based on type
    let icon = '';
    switch (type) {
        case 'success':
            icon = '<i class="fas fa-check-circle"></i>';
            break;
        case 'error':
            icon = '<i class="fas fa-times-circle"></i>';
            break;
        case 'warning':
            icon = '<i class="fas fa-exclamation-triangle"></i>';
            break;
        case 'info':
        default:
            icon = '<i class="fas fa-info-circle"></i>';
            break;
    }
    
    // Create toast element
    const toastId = 'toast-' + Date.now();
    const toast = `
        <div id="${toastId}" class="toast ${type}">
            <div class="toast-icon">${icon}</div>
            <div class="toast-message">${message}</div>
            <div class="toast-close">&times;</div>
        </div>
    `;
    
    // Add toast to container
    $('.toast-container').append(toast);
    
    // Add close event
    $(`#${toastId} .toast-close`).on('click', function() {
        closeToast(toastId);
    });
    
    // Auto close after duration
    setTimeout(function() {
        closeToast(toastId);
    }, duration);
    
    return toastId;
}

/**
 * Close a toast notification
 * @param {string} toastId - The ID of the toast to close
 */
function closeToast(toastId) {
    const $toast = $(`#${toastId}`);
    
    // Add hiding class for animation
    $toast.addClass('hiding');
    
    // Remove after animation completes
    setTimeout(function() {
        $toast.remove();
    }, 300);
}
