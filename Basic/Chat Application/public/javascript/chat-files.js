/**
 * Chat file handling functionality
 */

// Global variables to store file information
let currentFile = null;
let fileUploadInProgress = false;
let fileInfo = null;

// File type icons
const fileIcons = {
    'image': 'public/assets/images/icons/image-icon.png',
    'video': 'public/assets/images/icons/video-icon.png',
    'audio': 'public/assets/images/icons/audio-icon.png',
    'document': 'public/assets/images/icons/document-icon.png',
    'other': 'public/assets/images/icons/file-icon.png'
};

// Common emojis for the picker
const commonEmojis = [
    '😊', '😂', '❤️', '👍', '👏', '🙏', '🔥', '😍', '🎉', '👋',
    '😎', '🤔', '😢', '😭', '😘', '🥰', '😴', '🤗', '🤣', '😁',
    '😉', '😌', '😜', '😒', '😩', '😳', '🙄', '😬', '😇', '🥺',
    '😋', '😱', '🤩', '😷', '🤒', '🤓', '😈', '👻', '👀', '✨'
];

/**
 * Handle file download errors
 *
 * @param {Event} event The error event
 * @param {string} fileType The type of file (image, video, audio)
 */
function handleFileError(event, fileType) {
    const element = event.target;

    // Hide the element with error
    element.style.display = 'none';

    // Show fallback content
    const fallbackClass = fileType + '-fallback';
    const fallbackElement = element.parentNode.querySelector('.' + fallbackClass);

    if (fallbackElement) {
        fallbackElement.style.display = 'block';
    }

    console.error('Error loading ' + fileType + ' file:', element.src);
}

// Initialize file upload handling
$(document).ready(function() {
    // Populate emoji picker
    populateEmojiPicker();

    // Add error handlers for media elements
    $(document).on('error', '.message-image', function(e) {
        handleFileError(e, 'image');
    });

    $(document).on('error', '.message-video', function(e) {
        handleFileError(e, 'video');
    });

    $(document).on('error', '.message-audio', function(e) {
        handleFileError(e, 'audio');
    });

    // Handle file selection
    $(document).on('change', '#file-upload', function(e) {
        const file = e.target.files[0];
        if (!file) return;

        // Store the file for later use
        currentFile = file;

        // Show file preview
        showFilePreview(file);

        // Add class to message input box for styling
        $('.message-input-box').addClass('with-attachment');
    });

    // Handle file preview removal
    $(document).on('click', '.file-preview-remove', function() {
        removeFilePreview();

        // Remove class from message input box
        $('.message-input-box').removeClass('with-attachment');
    });

    // Handle emoji button click - toggle emoji picker
    $(document).on('click', '.emoji-button', function(e) {
        e.preventDefault();
        e.stopPropagation();
        $('.emoji-picker').toggleClass('active');
    });

    // Handle emoji selection
    $(document).on('click', '.emoji-item', function() {
        const emoji = $(this).text();
        insertEmoji(emoji);
        $('.emoji-picker').removeClass('active');
    });

    // Close emoji picker when clicking outside
    $(document).on('click', function(e) {
        if (!$(e.target).closest('.emoji-button, .emoji-picker').length) {
            $('.emoji-picker').removeClass('active');
        }
    });

    // Handle input changes
    $(document).on('input', '#chat-text-input', function() {
        const isTyping = $(this).val().length > 0;

        // Update writing notification for the other user
        updateTypingStatus(isTyping);
    });

    // Override send message to include file if present
    $(document).on('click', '#send-message-button', function() {
        const sender = $("#second-chat-part").find(".chat-sender").val();
        const receiver = $("#second-chat-part").find(".chat-receiver").val();
        const message = $('#second-chat-part').find("#chat-text-input").val();

        // Prepare to send message

        if (currentFile) {
            // Prevent sending empty messages with no file
            if (!message.trim() && !currentFile) {
                return;
            }

            // Upload file first, then send message with file info
            uploadFileAndSendMessage(sender, receiver, message);
            return false;
        }
    });
});

/**
 * Show file preview in the chat input area
 *
 * @param {File} file The file to preview
 */
function showFilePreview(file) {
    // Determine file type icon
    let fileType = 'other';
    if (file.type.startsWith('image/')) {
        fileType = 'image';
    } else if (file.type.startsWith('video/')) {
        fileType = 'video';
    } else if (file.type.startsWith('audio/')) {
        fileType = 'audio';
    } else if (
        file.type.startsWith('text/') ||
        file.type === 'application/pdf' ||
        file.type === 'application/msword' ||
        file.type === 'application/vnd.openxmlformats-officedocument.wordprocessingml.document' ||
        file.type === 'application/vnd.ms-excel' ||
        file.type === 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
    ) {
        fileType = 'document';
    }

    // Set preview icon and name
    $('.file-preview-icon').attr('src', fileIcons[fileType]);
    $('.file-preview-name').text(file.name);

    // Add file size information
    const fileSize = formatFileSize(file.size);
    $('.file-preview-size').text(fileSize);

    // Reset progress indicators
    $('.upload-progress-bar').css('width', '0%');
    $('.upload-progress-text').text('0%');

    // Show preview with animation
    $('.file-preview-wrapper').fadeIn(300);
}

/**
 * Format file size in human-readable format
 *
 * @param {number} bytes File size in bytes
 * @return {string} Formatted file size
 */
function formatFileSize(bytes) {
    if (bytes === 0) return '0 Bytes';

    const k = 1024;
    const sizes = ['Bytes', 'KB', 'MB', 'GB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));

    return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
}

/**
 * Remove file preview and reset file selection
 */
function removeFilePreview() {
    // Hide preview with animation
    $('.file-preview-wrapper').fadeOut(200, function() {
        // Reset progress bar
        $('.upload-progress-bar').css('width', '0%');
        $('.upload-progress-text').text('0%');
    });

    // Reset file input
    $('#file-upload').val('');
    currentFile = null;
    fileInfo = null;
}

/**
 * Populate the emoji picker with common emojis
 */
function populateEmojiPicker() {
    const emojiPicker = $('.emoji-picker');

    // Clear existing content
    emojiPicker.empty();

    // Add emojis to the picker
    commonEmojis.forEach(emoji => {
        emojiPicker.append(`<div class="emoji-item">${emoji}</div>`);
    });
}

/**
 * Upload file to server and then send message with file info
 *
 * @param {string} sender Sender ID
 * @param {string} receiver Receiver ID
 * @param {string} message Message text
 */
function uploadFileAndSendMessage(sender, receiver, message) {
    if (fileUploadInProgress) return;

    fileUploadInProgress = true;

    // Show upload in progress
    $('.upload-progress-bar').css('width', '5%');
    $('.upload-progress-text').text('5%');

    // Validate file size
    if (currentFile.size > 20 * 1024 * 1024) { // 20MB limit
        alert('File is too large. Maximum file size is 20MB.');
        $('.upload-progress-bar').css('width', '0%');
        $('.upload-progress-text').text('0%');
        fileUploadInProgress = false;
        return;
    }

    // Create form data for file upload
    const formData = new FormData();
    formData.append('file', currentFile);
    formData.append('sender', sender);
    formData.append('receiver', receiver);

    console.log('Uploading file:', currentFile.name, 'Size:', formatFileSize(currentFile.size));

    // Upload file
    $.ajax({
        url: root + 'api/messages/upload_file.php',
        type: 'POST',
        data: formData,
        processData: false,
        contentType: false,
        xhr: function() {
            const xhr = new window.XMLHttpRequest();

            // Add progress event listener
            xhr.upload.addEventListener('progress', function(e) {
                if (e.lengthComputable) {
                    const percent = Math.round((e.loaded / e.total) * 100);
                    $('.upload-progress-bar').css('width', percent + '%');
                    $('.upload-progress-text').text(percent + '%');
                    console.log('Upload progress:', percent + '%');
                }
            }, false);

            return xhr;
        },
        success: function(response) {
            console.log('Upload response:', response);

            if (response.success) {
                // Store file info for sending with message
                fileInfo = response.file_info;

                // Update progress to 100%
                $('.upload-progress-bar').css('width', '100%');
                $('.upload-progress-text').text('100%');

                // Send message with file info
                sendMessageWithFile(sender, receiver, message, fileInfo);
            } else {
                console.error('File upload failed:', response.message);
                alert('Failed to upload file: ' + response.message);
                $('.upload-progress-bar').css('width', '0%');
                $('.upload-progress-text').text('0%');
                fileUploadInProgress = false;
            }
        },
        error: function(xhr, status, error) {
            console.error('File upload error:', error);
            console.error('Server response:', xhr.responseText);
            alert('Error uploading file. Please try again.');
            $('.upload-progress-bar').css('width', '0%');
            $('.upload-progress-text').text('0%');
            fileUploadInProgress = false;
        }
    });
}

/**
 * Insert emoji into the chat input
 *
 * @param {string} emoji The emoji character to insert
 */
function insertEmoji(emoji) {
    const input = $('#chat-text-input');
    const curPos = input[0].selectionStart;
    const text = input.val();
    const newText = text.slice(0, curPos) + emoji + text.slice(curPos);

    input.val(newText);
    input.focus();

    // Set cursor position after the inserted emoji
    input[0].setSelectionRange(curPos + emoji.length, curPos + emoji.length);

    // Trigger input event to update typing indicator
    input.trigger('input');
}

/**
 * Update typing status for the other user
 *
 * @param {boolean} isTyping Whether the user is currently typing
 */
function updateTypingStatus(isTyping) {
    const sender = $("#second-chat-part").find(".chat-sender").val();
    const receiver = $("#second-chat-part").find(".chat-receiver").val();

    if (!sender || !receiver) return;

    // Use existing message_writing_notifier variable from chat.js
    if (isTyping && message_writing_notifier === 0) {
        message_writing_notifier = 1;
        $.ajax({
            type: "POST",
            url: root + "api/messages/message_writing_notifier/create.php",
            data: {
                'sender': sender,
                'receiver': receiver
            }
        });
    } else if (!isTyping && message_writing_notifier === 1) {
        message_writing_notifier = 0;
        $.ajax({
            type: "POST",
            url: root + "api/messages/message_writing_notifier/delete.php",
            data: {
                'sender': sender,
                'receiver': receiver
            }
        });
    }
}

/**
 * Send message with file information
 *
 * @param {string} sender Sender ID
 * @param {string} receiver Receiver ID
 * @param {string} message Message text
 * @param {object} fileInfo File information from upload
 */
function sendMessageWithFile(sender, receiver, message, fileInfo) {
    console.log('Sending message with file:', fileInfo);

    const values = {
        'sender': sender,
        'receiver': receiver,
        'message': message,
        'file_path': fileInfo.file_path,
        'file_type': fileInfo.file_type,
        'file_name': fileInfo.file_name
    };

    // If replying to a message, add reply info
    if ($(".reply-container").css("display") != "none") {
        values['is_reply'] = 'yes';
        values['replied_message_id'] = $(".reply-container").parent().parent().find(".replied-message-id").val();
    }

    // Complete the progress bar
    $('.upload-progress-bar').css('width', '100%');
    $('.upload-progress-text').text('100%');

    // Send message with file info
    $.ajax({
        type: "POST",
        url: root + "api/messages/Send.php",
        data: values,
        success: function(data) {
            console.log('Message sent successfully with file');

            // Append the message to the chat container
            $("#chat-container").append(data);

            // Make sure the message is visible
            $(".message-global-container").last().css("display", "flex");

            // Clear input and file preview
            $('#second-chat-part').find("#chat-text-input").val("");
            removeFilePreview();

            // Reset writing notification
            message_writing_notifier = 0;
            $.ajax({
                type: "POST",
                url: root + "api/messages/message_writing_notifier/delete.php",
                data: {
                    'sender': sender,
                    'receiver': receiver
                }
            });

            // Add event handlers to the new message
            handle_message_elements_events($(".message-global-container").last());

            // Scroll to the last message
            $("#chat-container").scrollTop($("#chat-container").prop("scrollHeight"));

            // Reset reply container if needed
            $(".reply-container").css("display", "none");
            $("#chat-text-input").attr("placeholder", "Type a new message");
            $("#chat-text-input").css("paddingLeft", "40px");
            $("#chat-text-input").focus();

            // Reset file upload flag
            fileUploadInProgress = false;
        },
        error: function(xhr, status, error) {
            console.error('Error sending message with file:', error);
            console.error('Server response:', xhr.responseText);
            alert('Error sending message. Please try again.');
            fileUploadInProgress = false;
        }
    });
}
