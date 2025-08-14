/**
 * Message forwarding functionality
 */

// Global variables
let selectedMessages = [];
let forwardMode = false;

/**
 * Initialize message forwarding functionality
 */
function initMessageForwarding() {
    console.log('Initializing message forwarding functionality');

    // Remove any existing event listeners to prevent duplicates
    $(document).off('click', '.forward-message-button');
    $(document).off('click', '.forward-dialog-close');
    $(document).off('click', '.forward-dialog-send');
    $(document).off('click', '#enable-multi-forward');
    $(document).off('click', '#cancel-multi-forward');
    $(document).off('click', '#forward-selected-messages');
    $(document).off('click', '.message-global-container');

    // Add event listeners for single message forwarding
    $(document).on('click', '.forward-message-button', handleForwardButtonClick);
    $(document).on('click', '.forward-dialog-close', closeForwardDialog);
    $(document).on('click', '.forward-dialog-send', forwardSelectedMessages);

    // Add direct event listener to the multi-forward button in the header
    $('#enable-multi-forward').off('click').on('click', function(e) {
        console.log('Multi-forward button clicked');
        enableMultiForwardMode(e);
    });

    // Add event listeners for multi-message forwarding controls
    $(document).on('click', '#cancel-multi-forward', disableMultiForwardMode);
    $(document).on('click', '#forward-selected-messages', forwardMultipleSelectedMessages);

    // Add event listener for message selection in multi-forward mode
    $(document).on('click', '.message-global-container', function(e) {
        if (forwardMode) {
            e.preventDefault();
            e.stopPropagation();

            const $messageContainer = $(this);
            console.log('Message container clicked:', $messageContainer);

            // Get message ID from data attribute or hidden input
            let messageId = $messageContainer.attr('data-message-id');
            if (!messageId) {
                const $messageIdInput = $messageContainer.find('.message_id').first();
                if ($messageIdInput.length > 0) {
                    messageId = $messageIdInput.val();
                    // Store it for future reference
                    $messageContainer.attr('data-message-id', messageId);
                }
            }

            if (!messageId) {
                console.error('No message ID found for selection');
                return;
            }

            console.log('Selected message ID:', messageId);

            // Toggle selection
            if ($messageContainer.hasClass('selected-for-forward')) {
                // Remove from selected messages
                $messageContainer.removeClass('selected-for-forward');
                $messageContainer.find('.selection-checkbox i').css('opacity', '0');
                selectedMessages = selectedMessages.filter(id => id !== messageId);
            } else {
                // Add to selected messages
                $messageContainer.addClass('selected-for-forward');
                $messageContainer.find('.selection-checkbox i').css('opacity', '1');
                if (!selectedMessages.includes(messageId)) {
                    selectedMessages.push(messageId);
                }
            }

            // Update selection count
            updateSelectionCount();

            // Update forward button state
            updateMultiForwardButtonState();

            console.log('Selected messages:', selectedMessages);
        }
    });

    // Make sure the multi-forward button is visible and properly styled
    $('#enable-multi-forward').css({
        'display': 'flex',
        'visibility': 'visible',
        'opacity': '1'
    });

    console.log('Message forwarding functionality initialized');

    // Add this initialization to the document ready event as well
    $(document).ready(function() {
        // Make sure the multi-forward button is visible and properly styled
        $('#enable-multi-forward').css({
            'display': 'flex',
            'visibility': 'visible',
            'opacity': '1'
        });
    });
}

/**
 * Handle forward button click
 * @param {Event} e The click event
 */
function handleForwardButtonClick(e) {
    e.preventDefault();
    e.stopPropagation();

    // Get the message ID
    const messageId = $(this).siblings('.message_id').val();

    if (!messageId) {
        console.error('No message ID found');
        return;
    }

    // Clear any previously selected messages
    selectedMessages = [messageId];

    // Show forward dialog
    showForwardDialog();
}

/**
 * Show forward dialog
 */
function showForwardDialog() {
    // Check if any messages are selected
    if (selectedMessages.length === 0) return;

    // Get current user ID from the hidden input in the chat container
    let senderId = $('#second-chat-part').find('.chat-sender').val();

    // If not found, try to get it from the session
    if (!senderId) {
        // Try to get it from other places in the DOM
        senderId = $('.sender').first().val();
    }

    if (!senderId) {
        console.error('No sender ID found');
        showToast('Error: Could not determine sender ID', 'error');
        return;
    }

    console.log('Sender ID:', senderId);

    // Show loading indicator
    showToast('Loading contacts...', 'info');

    // Get user's contacts
    console.log('Fetching contacts for user ID:', senderId);

    // Try to get all users from discussions first
    const discussionUsers = [];
    $('.friend-chat-discussion-item-wraper').each(function() {
        const userId = $(this).find('.receiver').val();
        if (userId && userId !== senderId) {
            discussionUsers.push(userId);
        }
    });

    // Also get users from friends list
    $('.friends-chat-item').each(function() {
        const userId = $(this).find('.receiver').val();
        if (userId && userId !== senderId && !discussionUsers.includes(userId)) {
            discussionUsers.push(userId);
        }
    });

    console.log('Found discussion users:', discussionUsers);

    if (discussionUsers.length > 0) {
        // We have users from the UI, use them directly
        fetchUserDetails(discussionUsers, senderId);
    } else {
        // Fall back to API
        $.ajax({
            url: root + 'api/users/get_contacts.php',
            type: 'POST',
            data: { user_id: senderId },
            success: function(response) {
                if (response.success) {
                    // Create dialog
                    createForwardDialog(response.contacts);

                    // Show message count in dialog title
                    if (selectedMessages.length > 1) {
                        $('.forward-dialog-header h3').text(`Forward ${selectedMessages.length} messages to...`);
                    }
                } else {
                    console.error('Failed to get contacts:', response.message);
                    showToast('Failed to get contacts: ' + response.message, 'error');
                }
            },
            error: function(xhr, status, error) {
                console.error('Failed to get contacts:', error);
                showToast('Failed to get contacts. Please try again.', 'error');
            }
        });
    }
}

/**
 * Fetch user details for the given user IDs
 * @param {Array} userIds Array of user IDs
 * @param {string} currentUserId Current user ID
 */
function fetchUserDetails(userIds, currentUserId) {
    console.log('Fetching details for users:', userIds);

    const contacts = [];
    let processedCount = 0;

    // Process each user ID
    userIds.forEach(userId => {
        // Find user in discussions
        let $userElement = $(`.friend-chat-discussion-item-wraper .receiver[value="${userId}"]`).closest('.friend-chat-discussion-item-wraper');

        if ($userElement.length === 0) {
            // If not found in discussions, try friends list
            $userElement = $(`.friends-chat-item .receiver[value="${userId}"]`).closest('.friends-chat-item');
        }

        if ($userElement.length > 0) {
            // Extract user information from the UI
            const username = $userElement.find('.chat-disc-item-username').text().trim().replace('@', '') ||
                            'user_' + userId;

            const fullname = $userElement.find('.bold-text-style-1').text().trim() ||
                            $userElement.find('.regular-text').text().trim() ||
                            'User ' + userId;

            // Split fullname into first and last name
            const nameParts = fullname.split(' ');
            const firstName = nameParts[0] || '';
            const lastName = nameParts.slice(1).join(' ') || '';

            // Get avatar if available
            let avatar = $userElement.find('img').attr('src') || '';

            // Add to contacts
            contacts.push({
                id: userId,
                username: username,
                first_name: firstName,
                last_name: lastName,
                avatar: avatar
            });

            console.log('Added contact:', username, fullname);
        } else {
            console.log('User element not found for ID:', userId);
        }

        processedCount++;

        // If all users are processed, create the dialog
        if (processedCount === userIds.length) {
            console.log('All users processed, creating dialog with contacts:', contacts);
            createForwardDialog(contacts);

            // Show message count in dialog title
            if (selectedMessages.length > 1) {
                $('.forward-dialog-header h3').text(`Forward ${selectedMessages.length} messages to...`);
            }
        }
    });
}

/**
 * Create forward dialog
 * @param {Array} contacts Array of contacts
 */
function createForwardDialog(contacts) {
    // Check if dialog already exists
    if ($('.forward-dialog').length > 0) {
        $('.forward-dialog').remove();
    }

    // Create contact list HTML
    let contactsHtml = '';

    // Check if contacts array is empty
    if (!contacts || contacts.length === 0) {
        contactsHtml = '<div class="no-contacts-message">No contacts found. Add friends to forward messages.</div>';
    } else {
        contacts.forEach(contact => {
            contactsHtml += `
                <div class="forward-contact-item" data-user-id="${contact.id}">
                    <div class="forward-contact-avatar">
                        <img src="${contact.avatar || 'public/assets/images/default-avatar.png'}" alt="${contact.username}">
                    </div>
                    <div class="forward-contact-info">
                        <div class="forward-contact-name">${contact.first_name} ${contact.last_name}</div>
                        <div class="forward-contact-username">@${contact.username}</div>
                    </div>
                    <div class="forward-contact-checkbox">
                        <input type="checkbox" id="contact-${contact.id}" data-user-id="${contact.id}">
                        <label for="contact-${contact.id}"></label>
                    </div>
                </div>
            `;
        });
    }

    // Create dialog HTML
    const dialogHtml = `
        <div class="forward-dialog">
            <div class="forward-dialog-header">
                <h3>Forward to...</h3>
                <div class="forward-dialog-close">&times;</div>
            </div>
            <div class="forward-dialog-body">
                <div class="forward-dialog-search">
                    <input type="text" placeholder="Search contacts..." class="forward-search-input">
                </div>
                <div class="forward-contacts-list">
                    ${contactsHtml}
                </div>
            </div>
            <div class="forward-dialog-footer">
                <button class="forward-dialog-cancel">Cancel</button>
                <button class="forward-dialog-send" disabled>Forward</button>
            </div>
        </div>
        <div class="forward-dialog-overlay"></div>
    `;

    // Add dialog to body
    $('body').append(dialogHtml);

    // Add event listeners
    $('.forward-dialog-cancel, .forward-dialog-close, .forward-dialog-overlay').on('click', closeForwardDialog);

    // Only add these event listeners if we have contacts
    if (contacts && contacts.length > 0) {
        $('.forward-contact-item').on('click', toggleContactSelection);
        $('.forward-search-input').on('input', filterContacts);

        // Add event listener for the forward button
        $('.forward-dialog-send').on('click', forwardSelectedMessages);
    }
}

/**
 * Toggle contact selection
 */
function toggleContactSelection() {
    const $checkbox = $(this).find('input[type="checkbox"]');
    $checkbox.prop('checked', !$checkbox.prop('checked'));

    // Update forward button state
    updateForwardButtonState();
}

/**
 * Update forward button state
 */
function updateForwardButtonState() {
    const selectedContacts = $('.forward-contact-item input[type="checkbox"]:checked').length;
    $('.forward-dialog-send').prop('disabled', selectedContacts === 0);
}

/**
 * Filter contacts
 */
function filterContacts() {
    const searchTerm = $(this).val().toLowerCase();

    $('.forward-contact-item').each(function() {
        const name = $(this).find('.forward-contact-name').text().toLowerCase();
        const username = $(this).find('.forward-contact-username').text().toLowerCase();

        if (name.includes(searchTerm) || username.includes(searchTerm)) {
            $(this).show();
        } else {
            $(this).hide();
        }
    });
}

/**
 * Close forward dialog
 */
function closeForwardDialog() {
    $('.forward-dialog, .forward-dialog-overlay').remove();
}

/**
 * Forward selected messages
 */
function forwardSelectedMessages() {
    // Get selected contacts
    const selectedContacts = [];
    $('.forward-contact-item input[type="checkbox"]:checked').each(function() {
        selectedContacts.push($(this).data('user-id'));
    });

    // Check if any contacts are selected
    if (selectedContacts.length === 0) {
        showToast('Please select at least one contact', 'error');
        return;
    }

    // Get current user ID from the hidden input in the chat container
    let senderId = $('#second-chat-part').find('.chat-sender').val();

    // If not found, try to get it from the session
    if (!senderId) {
        // Try to get it from other places in the DOM
        senderId = $('.sender').first().val();
    }

    if (!senderId) {
        console.error('No sender ID found');
        showToast('Error: Could not determine sender ID', 'error');
        return;
    }

    console.log('Forwarding as user ID:', senderId);

    // Show forwarding indicator
    showToast(`Forwarding ${selectedMessages.length} message${selectedMessages.length !== 1 ? 's' : ''}...`, 'info');

    // Track forwarding progress
    let completedForwards = 0;
    let successfulForwards = 0;
    let failedForwards = 0;

    // Forward each selected message to each selected contact
    selectedMessages.forEach(messageId => {
        console.log('Forwarding message:', messageId, 'to contacts:', selectedContacts);

        // Create form data for better handling of array parameters
        const formData = new FormData();
        formData.append('message_id', messageId);
        formData.append('sender_id', senderId);

        // Add each receiver ID as a separate entry with the same name
        selectedContacts.forEach(contactId => {
            formData.append('receivers[]', contactId);
        });

        $.ajax({
            url: root + 'api/messages/forward_message.php',
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                completedForwards++;

                if (response.success) {
                    console.log('Message forwarded successfully:', response);
                    successfulForwards++;
                } else {
                    console.error('Failed to forward message:', response.message);
                    failedForwards++;
                }

                // Check if all forwards are complete
                if (completedForwards === selectedMessages.length) {
                    // Show final status
                    if (failedForwards > 0) {
                        showToast(`Forwarded ${successfulForwards} of ${selectedMessages.length} messages. ${failedForwards} failed.`, 'warning');
                    } else {
                        showForwardSuccessMessage(selectedMessages.length, selectedContacts.length);
                    }
                }
            },
            error: function(xhr, status, error) {
                console.error('Failed to forward message:', error);
                completedForwards++;
                failedForwards++;

                // Check if all forwards are complete
                if (completedForwards === selectedMessages.length) {
                    // Show final status
                    showToast(`Forwarded ${successfulForwards} of ${selectedMessages.length} messages. ${failedForwards} failed.`, 'warning');
                }
            }
        });
    });

    // Close dialog
    closeForwardDialog();
}

/**
 * Enable multi-forward mode
 * @param {Event} e The click event
 */
function enableMultiForwardMode(e) {
    if (e) {
        e.preventDefault();
        e.stopPropagation();
    }

    console.log('Enabling multi-forward mode');

    // Clear any previously selected messages
    selectedMessages = [];

    // Enable forward mode
    forwardMode = true;

    // Add forward mode class to chat container
    $('#chat-container').addClass('forward-mode');

    // First, remove any existing selection overlays
    $('.message-selection-overlay').remove();

    // Get all message containers - use a more specific selector to ensure we get the right elements
    const $messageContainers = $('#chat-container .message-global-container');
    console.log('Found ' + $messageContainers.length + ' message containers');

    if ($messageContainers.length === 0) {
        // Try an alternative selector if the first one didn't work
        const $altMessageContainers = $('#chat-container .message-container');
        if ($altMessageContainers.length > 0) {
            console.log('Found ' + $altMessageContainers.length + ' message containers with alternative selector');
            $altMessageContainers.each(function() {
                processMessageContainer($(this));
            });
        } else {
            // If still no containers found, try a more generic approach
            $('#chat-container .message').each(function() {
                processMessageContainer($(this));
            });
        }
    } else {
        // Process each message container
        $messageContainers.each(function() {
            processMessageContainer($(this));
        });
    }

    // Show multi-forward controls
    showMultiForwardControls();

    // Show toast notification
    showToast('Multi-forward mode activated. Tap on messages to select them.', 'info');
}

/**
 * Process a message container for multi-forward mode
 * @param {jQuery} $container The message container jQuery element
 */
function processMessageContainer($container) {
    // Find the message ID from any .message_id input within this container
    let messageId = null;

    // Try different approaches to find the message ID
    // 1. Check for data attribute
    messageId = $container.attr('data-message-id');

    // 2. Check for hidden input with message_id class
    if (!messageId) {
        const $messageIdInputs = $container.find('.message_id, input[name="message_id"]');
        if ($messageIdInputs.length > 0) {
            messageId = $messageIdInputs.first().val();
        }
    }

    // 3. Check for a data attribute on child elements
    if (!messageId) {
        const $childWithId = $container.find('[data-message-id]');
        if ($childWithId.length > 0) {
            messageId = $childWithId.first().attr('data-message-id');
        }
    }

    // 4. Try to extract from an ID attribute that might contain the message ID
    if (!messageId && $container.attr('id')) {
        const idMatch = $container.attr('id').match(/message[-_]?(\d+)/i);
        if (idMatch && idMatch[1]) {
            messageId = idMatch[1];
        }
    }

    if (messageId) {
        console.log('Found message ID: ' + messageId);

        // Store the message ID as a data attribute for easier access
        $container.attr('data-message-id', messageId);

        // Add a selection overlay to each message with a more visible checkbox
        if ($container.find('.message-selection-overlay').length === 0) {
            $container.append(`
                <div class="message-selection-overlay">
                    <div class="selection-checkbox">
                        <i class="fas fa-check"></i>
                    </div>
                </div>
            `);
        }

        // Make the entire message container clickable for selection
        $container.css('cursor', 'pointer');

        // Add a click handler directly to this message container
        $container.off('click.multiForward').on('click.multiForward', function(e) {
            if (!forwardMode) return;

            e.preventDefault();
            e.stopPropagation();

            const $messageContainer = $(this);
            const msgId = $messageContainer.attr('data-message-id');

            console.log('Message clicked in multi-forward mode, ID:', msgId);

            // Toggle selection
            if ($messageContainer.hasClass('selected-for-forward')) {
                // Remove from selected messages
                $messageContainer.removeClass('selected-for-forward');
                $messageContainer.find('.selection-checkbox i').css('opacity', '0');
                selectedMessages = selectedMessages.filter(id => id !== msgId);
            } else {
                // Add to selected messages
                $messageContainer.addClass('selected-for-forward');
                $messageContainer.find('.selection-checkbox i').css('opacity', '1');
                if (!selectedMessages.includes(msgId)) {
                    selectedMessages.push(msgId);
                }
            }

            // Update selection count
            updateSelectionCount();

            // Update forward button state
            updateMultiForwardButtonState();

            console.log('Selected messages:', selectedMessages);
        });
    } else {
        console.log('No message ID found for a message container');
    }
}

/**
 * Disable multi-forward mode
 * @param {Event} e The click event
 */
function disableMultiForwardMode(e) {
    if (e) {
        e.preventDefault();
        e.stopPropagation();
    }

    console.log('Disabling multi-forward mode');

    // Disable forward mode
    forwardMode = false;

    // Remove forward mode class from chat container
    $('#chat-container').removeClass('forward-mode');

    // Remove selected class from all messages
    $('.selected-for-forward').removeClass('selected-for-forward');

    // Remove selection overlays
    $('.message-selection-overlay').remove();

    // Remove direct click handlers from all possible message containers
    $('#chat-container .message-global-container').off('click.multiForward');
    $('#chat-container .message-container').off('click.multiForward');
    $('#chat-container .message').off('click.multiForward');
    $('[data-message-id]').off('click.multiForward');

    // Reset cursor style for all possible message containers
    $('#chat-container .message-global-container').css('cursor', '');
    $('#chat-container .message-container').css('cursor', '');
    $('#chat-container .message').css('cursor', '');

    // Hide multi-forward controls
    hideMultiForwardControls();

    // Clear selected messages
    selectedMessages = [];

    // Show toast notification
    showToast('Multi-forward mode disabled', 'info');
}

/**
 * Show multi-forward controls
 */
function showMultiForwardControls() {
    // First, remove any existing controls to avoid duplicates
    $('.multi-forward-controls').remove();

    // Create controls HTML with simpler design
    const controlsHtml = `
        <div class="multi-forward-controls">
            <div class="multi-forward-header">
                <div class="multi-forward-title">
                    <i class="fas fa-share"></i> Select Messages
                </div>
                <div class="multi-forward-count">0 selected</div>
            </div>
            <div class="multi-forward-buttons">
                <button id="cancel-multi-forward" class="multi-forward-button cancel">
                    <i class="fas fa-times"></i> Cancel
                </button>
                <button id="forward-selected-messages" class="multi-forward-button forward" disabled>
                    <i class="fas fa-paper-plane"></i> Forward
                </button>
            </div>
        </div>
    `;

    // Try to add controls to the chat container
    const $chatContainer = $('#second-chat-part');
    if ($chatContainer.length > 0) {
        $chatContainer.prepend(controlsHtml);
    } else {
        // If chat container not found, try alternative containers
        const $altContainer = $('#chat-container');
        if ($altContainer.length > 0) {
            $altContainer.prepend(controlsHtml);
        } else {
            // Last resort, add to body
            $('body').prepend(controlsHtml);
        }
    }

    // Make sure the controls are visible
    $('.multi-forward-controls').css({
        'display': 'flex',
        'visibility': 'visible',
        'opacity': '1',
        'z-index': '1000'
    });

    // Add event listeners with a slight delay to ensure DOM is ready
    setTimeout(function() {
        $('#cancel-multi-forward').off('click').on('click', disableMultiForwardMode);
        $('#forward-selected-messages').off('click').on('click', forwardMultipleSelectedMessages);

        // Add a highlight effect to draw attention
        $('.multi-forward-controls').addClass('highlight');
        setTimeout(function() {
            $('.multi-forward-controls').removeClass('highlight');
        }, 1000);
    }, 100);

    // Add instructions tooltip
    showToast('Multi-forward mode activated. Tap on messages to select them.', 'info');
}

/**
 * Hide multi-forward controls
 */
function hideMultiForwardControls() {
    $('.multi-forward-controls').remove();
}

/**
 * Handle message selection in multi-forward mode
 * @param {Event} e The click event
 */
function handleMessageSelection(e) {
    // Only handle selection in forward mode
    if (!forwardMode) return;

    e.preventDefault();
    e.stopPropagation();

    // Get message container
    const $messageContainer = $(this);

    // Get message ID directly from data attribute (set during enableMultiForwardMode)
    let messageId = $messageContainer.attr('data-message-id');

    // If not found in data attribute, try to get it from the first message_id input
    if (!messageId) {
        const $messageIdInput = $messageContainer.find('.message_id').first();
        if ($messageIdInput.length > 0) {
            messageId = $messageIdInput.val();
        }
    }

    // If still not found, give up
    if (!messageId) {
        console.error('No message ID found for selection');
        return;
    }

    console.log('Selected message ID:', messageId);

    // Toggle selection
    if ($messageContainer.hasClass('selected-for-forward')) {
        // Remove from selected messages
        $messageContainer.removeClass('selected-for-forward');
        $messageContainer.find('.selection-checkbox i').css('opacity', '0');
        selectedMessages = selectedMessages.filter(id => id !== messageId);
    } else {
        // Add to selected messages
        $messageContainer.addClass('selected-for-forward');
        $messageContainer.find('.selection-checkbox i').css('opacity', '1');

        // Only add if not already in the array
        if (!selectedMessages.includes(messageId)) {
            selectedMessages.push(messageId);
        }
    }

    // Update selection count
    updateSelectionCount();

    // Update forward button state
    updateMultiForwardButtonState();

    // Add visual feedback
    $messageContainer.find('.selection-checkbox').addClass('pulse');
    setTimeout(() => {
        $messageContainer.find('.selection-checkbox').removeClass('pulse');
    }, 300);
}

/**
 * Update selection count
 */
function updateSelectionCount() {
    $('.multi-forward-count').text(`${selectedMessages.length} message${selectedMessages.length !== 1 ? 's' : ''} selected`);
}

/**
 * Update multi-forward button state
 */
function updateMultiForwardButtonState() {
    $('#forward-selected-messages').prop('disabled', selectedMessages.length === 0);
}

/**
 * Forward multiple selected messages
 * @param {Event} e The click event
 */
function forwardMultipleSelectedMessages(e) {
    e.preventDefault();
    e.stopPropagation();

    // Check if any messages are selected
    if (selectedMessages.length === 0) {
        showToast('Please select at least one message to forward', 'warning');
        return;
    }

    console.log('Forwarding multiple messages:', selectedMessages);

    // Show forward dialog
    showForwardDialog();

    // Update dialog title to show number of selected messages
    setTimeout(() => {
        $('.forward-dialog-header h3').text(`Forward ${selectedMessages.length} message${selectedMessages.length !== 1 ? 's' : ''} to...`);
    }, 100);
}

/**
 * Show forward success message
 * @param {number} messageCount Number of messages forwarded
 * @param {number} contactCount Number of contacts forwarded to
 */
function showForwardSuccessMessage(messageCount, contactCount) {
    // Create success message
    const message = `${messageCount} message${messageCount !== 1 ? 's' : ''} forwarded to ${contactCount} contact${contactCount !== 1 ? 's' : ''}.`;

    // Show toast notification
    showToast(message, 'success');

    // Disable multi-forward mode if active
    if (forwardMode) {
        disableMultiForwardMode();
    }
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
    console.log('Document ready, initializing message forwarding');
    initMessageForwarding();

    // Make sure the multi-forward button is visible and properly styled
    function initMultiForwardButton() {
        console.log('Initializing multi-forward button');

        // Find the button in the DOM
        const $multiForwardBtn = $('#enable-multi-forward');

        if ($multiForwardBtn.length === 0) {
            console.log('Multi-forward button not found, creating it');

            // Try to find the chat header options container
            const $chatHeaderOptions = $('.chat-header-options');

            if ($chatHeaderOptions.length > 0) {
                // Create the button
                const buttonHtml = '<div id="enable-multi-forward" title="Select multiple messages to forward"><i class="fas fa-share"></i></div>';
                $chatHeaderOptions.prepend(buttonHtml);
                console.log('Multi-forward button created');
            } else {
                console.log('Chat header options not found');
            }
        }

        // Style the button
        $('#enable-multi-forward').css({
            'display': 'flex',
            'visibility': 'visible',
            'opacity': '1',
            'background-color': 'transparent',
            'color': '#aaaaaa',
            'cursor': 'pointer',
            'z-index': '100',
            'position': 'relative',
            'width': '30px',
            'height': '30px',
            'margin-right': '4px'
        });

        // Add a direct click handler to the button
        $('#enable-multi-forward').off('click').on('click', function(e) {
            console.log('Multi-forward button clicked (from document ready)');
            e.preventDefault();
            e.stopPropagation();
            enableMultiForwardMode(e);
            return false;
        });

        console.log('Multi-forward button initialized');
    }

    // Try multiple times to initialize the button, in case the DOM is still loading
    initMultiForwardButton();
    setTimeout(initMultiForwardButton, 500);
    setTimeout(initMultiForwardButton, 1000);
    setTimeout(initMultiForwardButton, 2000);

    // Also initialize when clicking on any chat
    $(document).on('click', '.friend-chat-discussion-item-wraper, .friends-chat-item', function() {
        setTimeout(initMultiForwardButton, 500);
    });
});
