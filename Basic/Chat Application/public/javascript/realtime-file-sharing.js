/**
 * Real-time file sharing functionality for chat
 */

// Global variables to track file uploads
const activeUploads = new Map();
const activeDownloads = new Map();
const fileTransferPollingInterval = 3000; // 3 seconds

/**
 * Initialize real-time file sharing
 */
function initRealtimeFileSharing() {
    // Set up event listeners
    $(document).on('change', '#file-upload', handleFileSelection);
    $(document).on('click', '.file-preview-remove', cancelFileUpload);
    $(document).on('click', '.message-file-download', handleFileDownload);
    
    // Start polling for file transfer updates
    startFileTransferPolling();
}

/**
 * Handle file selection
 * @param {Event} e The change event
 */
function handleFileSelection(e) {
    const file = e.target.files[0];
    if (!file) return;

    // Store the file for later use
    currentFile = file;

    // Show file preview
    showFilePreview(file);

    // Add class to message input box for styling
    $('.message-input-box').addClass('with-attachment');
}

/**
 * Upload file to server with real-time progress tracking
 * @param {string} sender Sender ID
 * @param {string} receiver Receiver ID
 * @param {string} message Message text
 */
function uploadFileWithRealTimeTracking(sender, receiver, message) {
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
    formData.append('message', message);

    console.log('Uploading file:', currentFile.name, 'Size:', formatFileSize(currentFile.size));

    // Generate a unique upload ID
    const uploadId = generateUniqueId();
    
    // Create upload tracking object
    const uploadTracker = {
        id: uploadId,
        file: currentFile,
        sender: sender,
        receiver: receiver,
        message: message,
        startTime: new Date(),
        progress: 0,
        status: 'pending',
        messageId: null,
        attachmentId: null,
        transferId: null
    };
    
    // Store in active uploads
    activeUploads.set(uploadId, uploadTracker);

    // Upload file
    $.ajax({
        url: root + 'api/messages/realtime_upload_file.php',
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
                    updateUploadProgress(uploadId, percent);
                }
            }, false);

            return xhr;
        },
        success: function(response) {
            console.log('Upload response:', response);

            if (response.success) {
                // Update upload tracker with server response
                uploadTracker.messageId = response.message_id;
                uploadTracker.attachmentId = response.attachment_id;
                uploadTracker.transferId = response.transfer_id;
                uploadTracker.status = 'completed';
                uploadTracker.progress = 100;
                uploadTracker.endTime = new Date();
                
                // Update UI
                updateUploadProgress(uploadId, 100);
                
                // Append the message to the chat
                appendFileMessageToChat(sender, receiver, message, response.file_info, response.message_id);
                
                // Clear input and file preview
                clearFileUpload();
            } else {
                console.error('File upload failed:', response.message);
                
                // Update upload tracker with error
                uploadTracker.status = 'failed';
                uploadTracker.error = response.message;
                uploadTracker.endTime = new Date();
                
                // Show error in UI
                showUploadError(uploadId, response.message);
            }
        },
        error: function(xhr, status, error) {
            console.error('File upload error:', error);
            console.error('Server response:', xhr.responseText);
            
            // Update upload tracker with error
            uploadTracker.status = 'failed';
            uploadTracker.error = error;
            uploadTracker.endTime = new Date();
            
            // Show error in UI
            showUploadError(uploadId, 'Error uploading file. Please try again.');
        },
        complete: function() {
            fileUploadInProgress = false;
        }
    });
    
    return uploadId;
}

/**
 * Update upload progress in UI
 * @param {string} uploadId The upload ID
 * @param {number} percent The progress percentage
 */
function updateUploadProgress(uploadId, percent) {
    // Update tracker
    const tracker = activeUploads.get(uploadId);
    if (tracker) {
        tracker.progress = percent;
    }
    
    // Update UI
    $('.upload-progress-bar').css('width', percent + '%');
    $('.upload-progress-text').text(percent + '%');
    console.log('Upload progress:', percent + '%');
}

/**
 * Show upload error in UI
 * @param {string} uploadId The upload ID
 * @param {string} errorMessage The error message
 */
function showUploadError(uploadId, errorMessage) {
    // Reset progress bar
    $('.upload-progress-bar').css('width', '0%');
    $('.upload-progress-text').text('0%');
    
    // Show error message
    alert('Failed to upload file: ' + errorMessage);
}

/**
 * Cancel file upload
 */
function cancelFileUpload() {
    // Reset UI
    removeFilePreview();
    $('.message-input-box').removeClass('with-attachment');
    
    // Reset state
    currentFile = null;
    fileUploadInProgress = false;
}

/**
 * Clear file upload after successful upload
 */
function clearFileUpload() {
    // Reset UI
    $('#chat-text-input').val('');
    removeFilePreview();
    $('.message-input-box').removeClass('with-attachment');
    
    // Reset state
    currentFile = null;
    fileUploadInProgress = false;
}

/**
 * Append file message to chat
 * @param {string} sender Sender ID
 * @param {string} receiver Receiver ID
 * @param {string} message Message text
 * @param {object} fileInfo File information
 * @param {number} messageId Message ID
 */
function appendFileMessageToChat(sender, receiver, message, fileInfo, messageId) {
    // Create message data
    const values = {
        'sender': sender,
        'receiver': receiver,
        'message': message,
        'file_path': fileInfo.file_path,
        'file_type': fileInfo.file_type,
        'file_name': fileInfo.file_name,
        'message_id': messageId
    };
    
    // Send to server to get HTML for message
    $.ajax({
        type: "POST",
        url: root + "api/messages/get_file_message_html.php",
        data: values,
        success: function(data) {
            // Append the message to the chat container
            $("#chat-container").append(data);
            
            // Make sure the message is visible
            $(".message-global-container").last().css("display", "flex");
            
            // Scroll to the last message
            $("#chat-container").scrollTop($("#chat-container").prop("scrollHeight"));
        }
    });
}

/**
 * Handle file download
 * @param {Event} e The click event
 */
function handleFileDownload(e) {
    e.preventDefault();
    
    const $link = $(e.currentTarget);
    const url = $link.attr('href');
    const fileName = $link.data('filename');
    const messageId = $link.data('message-id');
    const attachmentId = $link.data('attachment-id');
    
    // Generate download ID
    const downloadId = generateUniqueId();
    
    // Create download tracker
    const downloadTracker = {
        id: downloadId,
        url: url,
        fileName: fileName,
        messageId: messageId,
        attachmentId: attachmentId,
        startTime: new Date(),
        progress: 0,
        status: 'pending'
    };
    
    // Store in active downloads
    activeDownloads.set(downloadId, downloadTracker);
    
    // Show download progress
    showDownloadProgress(downloadId);
    
    // Start download
    window.open(url, '_blank');
    
    // Update download status
    setTimeout(() => {
        updateDownloadStatus(downloadId, 'completed', 100);
    }, 1000);
}

/**
 * Show download progress
 * @param {string} downloadId The download ID
 */
function showDownloadProgress(downloadId) {
    const tracker = activeDownloads.get(downloadId);
    if (!tracker) return;
    
    // Find the message container
    const $message = $(`.message-file-download[data-attachment-id="${tracker.attachmentId}"]`).closest('.message-file-attachment');
    
    // Add progress indicator if not exists
    if ($message.find('.download-progress-container').length === 0) {
        $message.append(`
            <div class="download-progress-container">
                <div class="download-progress-bar"></div>
                <span class="download-progress-text">0%</span>
            </div>
        `);
    }
    
    // Update progress
    updateDownloadStatus(downloadId, 'in_progress', 10);
}

/**
 * Update download status
 * @param {string} downloadId The download ID
 * @param {string} status The status
 * @param {number} progress The progress percentage
 */
function updateDownloadStatus(downloadId, status, progress) {
    const tracker = activeDownloads.get(downloadId);
    if (!tracker) return;
    
    // Update tracker
    tracker.status = status;
    tracker.progress = progress;
    
    // Find the message container
    const $message = $(`.message-file-download[data-attachment-id="${tracker.attachmentId}"]`).closest('.message-file-attachment');
    const $progressBar = $message.find('.download-progress-bar');
    const $progressText = $message.find('.download-progress-text');
    
    // Update UI
    $progressBar.css('width', progress + '%');
    $progressText.text(progress + '%');
    
    // If completed, remove progress after a delay
    if (status === 'completed') {
        tracker.endTime = new Date();
        
        setTimeout(() => {
            $message.find('.download-progress-container').fadeOut(300, function() {
                $(this).remove();
            });
        }, 2000);
    }
}

/**
 * Start polling for file transfer updates
 */
function startFileTransferPolling() {
    // Check for updates every few seconds
    setInterval(checkFileTransferUpdates, fileTransferPollingInterval);
}

/**
 * Check for file transfer updates
 */
function checkFileTransferUpdates() {
    // Get all message IDs with file attachments in the chat
    const messageIds = [];
    $('.message-file-attachment').each(function() {
        const messageId = $(this).data('message-id');
        if (messageId && !messageIds.includes(messageId)) {
            messageIds.push(messageId);
        }
    });
    
    // If no messages with files, skip
    if (messageIds.length === 0) return;
    
    // Check status for each message
    messageIds.forEach(messageId => {
        $.ajax({
            url: root + 'api/messages/check_file_status.php',
            type: 'GET',
            data: { message_id: messageId },
            success: function(response) {
                if (response.success && response.data) {
                    updateFileAttachmentUI(response.data);
                }
            }
        });
    });
}

/**
 * Update file attachment UI based on server status
 * @param {Array} attachments Array of attachment data
 */
function updateFileAttachmentUI(attachments) {
    attachments.forEach(attachment => {
        // Find the attachment in the UI
        const $attachment = $(`.message-file-attachment[data-attachment-id="${attachment.attachment_id}"]`);
        if ($attachment.length === 0) return;
        
        // Update UI based on status
        if (attachment.attachment_status === 'failed') {
            $attachment.addClass('file-upload-failed');
            $attachment.find('.message-file-download').text('Upload Failed').addClass('disabled');
        } else if (attachment.attachment_status === 'pending') {
            $attachment.addClass('file-upload-pending');
            $attachment.find('.message-file-download').text('Processing...').addClass('disabled');
        } else {
            $attachment.removeClass('file-upload-failed file-upload-pending');
            $attachment.find('.message-file-download').text('Download').removeClass('disabled');
        }
    });
}

/**
 * Generate a unique ID
 * @returns {string} A unique ID
 */
function generateUniqueId() {
    return Date.now().toString(36) + Math.random().toString(36).substr(2);
}

// Initialize when document is ready
$(document).ready(function() {
    initRealtimeFileSharing();
});
