/**
 * Real-time file upload functionality for chat
 */

// Global variables
let currentFile = null;
let fileUploadInProgress = false;

// File type icons
const fileTypeIcons = {
    'image': 'public/assets/images/icons/image-icon.png',
    'video': 'public/assets/images/icons/video-icon.png',
    'audio': 'public/assets/images/icons/audio-icon.png',
    'document': 'public/assets/images/icons/document-icon.png',
    'other': 'public/assets/images/icons/file-icon.png'
};

/**
 * Initialize file upload functionality
 */
function initFileUpload() {
    // Set up event listeners
    $(document).on('change', '#file-upload', handleFileSelection);
    $(document).on('click', '.file-preview-remove', removeFilePreview);
    
    // Add file upload button to chat input
    setupFileUploadButton();
}

/**
 * Set up file upload button
 */
function setupFileUploadButton() {
    // Check if the file upload button already exists
    if ($('#file-upload').length === 0) {
        // Add file upload input
        $('.message-input-container').append(`
            <input type="file" id="file-upload" class="file-upload-input" accept="image/*,video/*,audio/*,.pdf,.doc,.docx,.xls,.xlsx,.txt,.zip,.rar">
        `);
    }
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
 * Show file preview
 * @param {File} file The selected file
 */
function showFilePreview(file) {
    // Create file preview container if it doesn't exist
    if ($('.file-preview-wrapper').length === 0) {
        $('.message-input-box').prepend(`
            <div class="file-preview-wrapper">
                <div class="file-preview-header">
                    <span class="file-preview-title">File Attachment</span>
                    <div class="file-preview-remove"></div>
                </div>
                <div class="file-preview-container">
                    <img src="" alt="" class="file-preview-icon">
                    <div class="file-preview-info">
                        <span class="file-preview-name"></span>
                        <span class="file-preview-size"></span>
                    </div>
                </div>
                <div class="upload-progress-container">
                    <span class="upload-progress-text">0%</span>
                    <div class="upload-progress-bar"></div>
                </div>
            </div>
        `);
    }
    
    // Determine file type and set icon
    let fileType = 'other';
    if (file.type.startsWith('image/')) {
        fileType = 'image';
    } else if (file.type.startsWith('video/')) {
        fileType = 'video';
    } else if (file.type.startsWith('audio/')) {
        fileType = 'audio';
    } else if (
        file.type === 'application/pdf' ||
        file.type === 'application/msword' ||
        file.type === 'application/vnd.openxmlformats-officedocument.wordprocessingml.document' ||
        file.type === 'text/plain'
    ) {
        fileType = 'document';
    }
    
    // Set preview icon
    $('.file-preview-icon').attr('src', fileTypeIcons[fileType]);
    
    // Set file name and size
    $('.file-preview-name').text(file.name);
    $('.file-preview-size').text(formatFileSize(file.size));
    
    // Show the preview
    $('.file-preview-wrapper').show();
}

/**
 * Format file size in human-readable format
 * @param {number} bytes File size in bytes
 * @returns {string} Formatted file size
 */
function formatFileSize(bytes) {
    if (bytes === 0) return '0 Bytes';
    
    const k = 1024;
    const sizes = ['Bytes', 'KB', 'MB', 'GB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    
    return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
}

/**
 * Remove file preview
 */
function removeFilePreview() {
    $('.file-preview-wrapper').hide();
    $('.message-input-box').removeClass('with-attachment');
    $('#file-upload').val('');
    currentFile = null;
}

/**
 * Upload file with real-time progress
 * @param {string} sender Sender ID
 * @param {string} receiver Receiver ID
 * @param {string} message Message text
 */
function uploadFileWithRealTimeProgress(sender, receiver, message) {
    if (fileUploadInProgress || !currentFile) return false;
    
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
        return false;
    }
    
    // Create form data for file upload
    const formData = new FormData();
    formData.append('file', currentFile);
    formData.append('sender', sender);
    formData.append('receiver', receiver);
    formData.append('message', message);
    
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
                // Update progress to 100%
                $('.upload-progress-bar').css('width', '100%');
                $('.upload-progress-text').text('100%');
                
                // Clear input and file preview
                $('#chat-text-input').val('');
                removeFilePreview();
                
                // Append the message to the chat container
                appendMessageToChat(response.message_id);
                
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
            } else {
                console.error('File upload failed:', response.message);
                alert('Failed to upload file: ' + response.message);
                $('.upload-progress-bar').css('width', '0%');
                $('.upload-progress-text').text('0%');
            }
            
            fileUploadInProgress = false;
        },
        error: function(xhr, status, error) {
            console.error('File upload error:', error);
            alert('Error uploading file. Please try again.');
            $('.upload-progress-bar').css('width', '0%');
            $('.upload-progress-text').text('0%');
            fileUploadInProgress = false;
        }
    });
    
    return true;
}

/**
 * Append message to chat after upload
 * @param {number} messageId The ID of the uploaded message
 */
function appendMessageToChat(messageId) {
    // Get the current chat container
    const chatContainer = $('#chat-container');
    
    // Get the sender and receiver IDs
    const sender = $('.sender').val();
    const receiver = $('.receiver').val();
    
    // Fetch the message HTML
    $.ajax({
        type: "POST",
        url: root + "layouts/chat/get_message.php",
        data: {
            'message_id': messageId,
            'sender': sender,
            'receiver': receiver
        },
        success: function(data) {
            // Append the message to the chat container
            chatContainer.append(data);
            
            // Make sure the message is visible
            $(".message-global-container").last().css("display", "flex");
            
            // Scroll to the bottom of the chat
            chatContainer.scrollTop(chatContainer.prop("scrollHeight"));
        }
    });
}

// Initialize when document is ready
$(document).ready(function() {
    initFileUpload();
});
