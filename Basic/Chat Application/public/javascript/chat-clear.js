/**
 * Chat clearing functionality
 */

/**
 * Initialize chat clearing functionality
 */
function initChatClearing() {
    // Add clear chat button to chat header
    addClearChatButton();

    // Add event listeners
    $(document).on('click', '.clear-chat-button', showClearChatConfirmation);
}

/**
 * Add clear chat button to chat header
 */
function addClearChatButton() {
    // Check if the button already exists
    if ($('.clear-chat-button').length === 0) {
        // Add button to chat header options
        $('.chat-header-options').append(`
            <div class="clear-chat-button" title="Clear Chat">
                <i class="fas fa-trash-alt"></i>
            </div>
        `);
    }
}

/**
 * Show clear chat confirmation dialog
 */
function showClearChatConfirmation() {
    // Create confirmation dialog
    const dialogHtml = `
        <div class="clear-chat-dialog">
            <div class="clear-chat-dialog-header">
                <h3>Delete Chat</h3>
                <div class="clear-chat-dialog-close">&times;</div>
            </div>
            <div class="clear-chat-dialog-body">
                <p>Are you sure you want to permanently delete this chat?</p>
                <p class="clear-chat-warning">This action cannot be undone. Messages will be permanently deleted from the system.</p>
            </div>
            <div class="clear-chat-dialog-footer">
                <button class="clear-chat-dialog-cancel">Cancel</button>
                <button class="clear-chat-dialog-confirm">Delete Chat</button>
            </div>
        </div>
        <div class="clear-chat-dialog-overlay"></div>
    `;

    // Add dialog to body
    $('body').append(dialogHtml);

    // Add event listeners
    $('.clear-chat-dialog-close, .clear-chat-dialog-cancel, .clear-chat-dialog-overlay').on('click', closeClearChatDialog);
    $('.clear-chat-dialog-confirm').on('click', clearChat);
}

/**
 * Close clear chat dialog
 */
function closeClearChatDialog() {
    $('.clear-chat-dialog, .clear-chat-dialog-overlay').remove();
}

/**
 * Clear chat
 */
function clearChat() {
    // Get user and chat partner IDs from the chat container
    // First try to get from the chat-sender and chat-receiver in the second-chat-part
    let userId = $('#second-chat-part').find('.chat-sender').val();
    let chatWithId = $('#second-chat-part').find('.chat-receiver').val();

    // If not found, try to get from the sender and receiver in the chat-container
    if (!userId || !chatWithId) {
        userId = $('#chat-container').find('.sender').val();
        chatWithId = $('#chat-container').find('.receiver').val();
    }

    // If still not found, try to get from any sender and receiver in the page
    if (!userId || !chatWithId) {
        userId = $('.sender').first().val();
        chatWithId = $('.receiver').first().val();
    }

    console.log('Clearing chat for user ID:', userId, 'with chat partner ID:', chatWithId);

    // Check if we have valid user IDs
    if (!userId || !chatWithId) {
        showToast('Failed to clear chat: Could not determine user IDs.', 'error');
        closeClearChatDialog();
        return;
    }

    // Send clear chat request
    $.ajax({
        url: root + 'api/messages/clear_chat.php',
        type: 'POST',
        data: {
            user_id: userId,
            chat_with_id: chatWithId
        },
        success: function(response) {
            try {
                // Parse response if it's a string
                if (typeof response === 'string') {
                    response = JSON.parse(response);
                }

                if (response.success) {
                    // Save sender and receiver IDs before clearing
                    const sender = $('#chat-container').find('.sender').val();
                    const receiver = $('#chat-container').find('.receiver').val();

                    // Clear chat UI
                    $('#chat-container').empty();

                    // Re-add the hidden inputs after clearing
                    $('#chat-container').append(`
                        <input type="hidden" class="sender" value="${sender}">
                        <input type="hidden" class="receiver" value="${receiver}">
                    `);

                    // Show success message
                    showClearChatSuccessMessage();
                } else {
                    // Show error message with details if available
                    const errorMsg = response.message ? response.message : 'Unknown error';
                    console.error('Clear chat error:', errorMsg);
                    showToast('Failed to clear chat: ' + errorMsg, 'error');
                }
            } catch (e) {
                console.error('Error processing clear chat response:', e, response);
                showToast('Failed to process server response. Please try again.', 'error');
            }
        },
        error: function(xhr, status, error) {
            // Log detailed error information
            console.error('Clear chat AJAX error:', status, error, xhr.responseText);

            // Show error message
            showToast('Failed to clear chat. Please try again. Error: ' + error, 'error');
        },
        complete: function() {
            // Close dialog
            closeClearChatDialog();
        }
    });
}

/**
 * Show clear chat success message
 */
function showClearChatSuccessMessage() {
    // Show toast notification
    showToast('Chat permanently deleted successfully.', 'success');

    // Get sender and receiver IDs
    const sender = $('#chat-container').find('.sender').val();
    const receiver = $('#chat-container').find('.receiver').val();

    // Add empty state message to chat container
    $('#chat-container').html(`
        <input type="hidden" class="sender" value="${sender}">
        <input type="hidden" class="receiver" value="${receiver}">
        <div class="chat-empty-state">
            <div class="chat-empty-icon">
                <i class="fas fa-trash-alt"></i>
            </div>
            <div class="chat-empty-text">
                <p>Chat history permanently deleted</p>
                <p class="chat-empty-subtext">Start a new conversation</p>
            </div>
        </div>
    `);
}

/**
 * Show toast notification
 * @param {string} message The message to show
 * @param {string} type The type of toast (success, error, info)
 */
function showToast(message, type = 'info') {
    // Check if toast container exists
    if ($('.toast-container').length === 0) {
        $('body').append('<div class="toast-container"></div>');
    }

    // Create toast
    const toast = $(`<div class="toast toast-${type}">${message}</div>`);

    // Add toast to container
    $('.toast-container').append(toast);

    // Show toast
    setTimeout(() => {
        toast.addClass('show');
    }, 100);

    // Remove toast after delay
    setTimeout(() => {
        toast.removeClass('show');
        setTimeout(() => {
            toast.remove();
        }, 300);
    }, 3000);
}

// Initialize when document is ready
$(document).ready(function() {
    initChatClearing();
});
