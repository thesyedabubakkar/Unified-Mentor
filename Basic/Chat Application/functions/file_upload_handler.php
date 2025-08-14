<?php
/**
 * File Upload Handler
 *
 * Handles file uploads for the chat system with proper directory structure
 */

/**
 * Create directory structure for file uploads
 *
 * @param string $username The username of the sender
 * @param int $receiver_id The ID of the receiver
 * @return string|bool The path to the upload directory or false on failure
 */
function create_upload_directory($username, $receiver_id) {
    // Base upload directory
    $base_dir = 'uploads/';

    // Create base uploads directory if it doesn't exist
    if (!file_exists($base_dir)) {
        if (!mkdir($base_dir, 0777, true)) {
            error_log("Failed to create base upload directory: " . $base_dir);
            return false;
        }
    }

    // Create user directory
    $user_dir = $base_dir . $username . '/';
    if (!file_exists($user_dir)) {
        if (!mkdir($user_dir, 0777, true)) {
            error_log("Failed to create user directory: " . $user_dir);
            return false;
        }
    }

    // Create messages directory
    $messages_dir = $user_dir . 'messages/';
    if (!file_exists($messages_dir)) {
        if (!mkdir($messages_dir, 0777, true)) {
            error_log("Failed to create messages directory: " . $messages_dir);
            return false;
        }
    }

    // Create receiver-specific directory
    $receiver_dir = $messages_dir . $receiver_id . '/';
    if (!file_exists($receiver_dir)) {
        if (!mkdir($receiver_dir, 0777, true)) {
            error_log("Failed to create receiver directory: " . $receiver_dir);
            return false;
        }
    }

    // Create files directory
    $files_dir = $receiver_dir . 'files/';
    if (!file_exists($files_dir)) {
        if (!mkdir($files_dir, 0777, true)) {
            error_log("Failed to create files directory: " . $files_dir);
            return false;
        }
    }

    // Make sure the directory is writable
    if (!is_writable($files_dir)) {
        chmod($files_dir, 0777);
        if (!is_writable($files_dir)) {
            error_log("Directory is not writable: " . $files_dir);
            return false;
        }
    }

    return $files_dir;
}

/**
 * Get the MIME type of a file
 *
 * @param string $file_path Path to the file
 * @return string The MIME type of the file
 */
function get_file_mime_type($file_path) {
    if (function_exists('mime_content_type')) {
        return mime_content_type($file_path);
    } elseif (function_exists('finfo_open')) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime_type = finfo_file($finfo, $file_path);
        finfo_close($finfo);
        return $mime_type;
    } else {
        // Fallback to extension-based detection
        $extension = strtolower(pathinfo($file_path, PATHINFO_EXTENSION));
        $mime_types = [
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'gif' => 'image/gif',
            'pdf' => 'application/pdf',
            'doc' => 'application/msword',
            'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'xls' => 'application/vnd.ms-excel',
            'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'txt' => 'text/plain',
            'zip' => 'application/zip',
            'rar' => 'application/x-rar-compressed',
            'mp3' => 'audio/mpeg',
            'mp4' => 'video/mp4',
            'avi' => 'video/x-msvideo',
            'mov' => 'video/quicktime',
            'wmv' => 'video/x-ms-wmv'
        ];

        return isset($mime_types[$extension]) ? $mime_types[$extension] : 'application/octet-stream';
    }
}

/**
 * Get the file type category based on MIME type
 *
 * @param string $mime_type The MIME type of the file
 * @return string The file type category (image, video, audio, document, other)
 */
function get_file_type_category($mime_type) {
    if (strpos($mime_type, 'image/') === 0) {
        return 'image';
    } elseif (strpos($mime_type, 'video/') === 0) {
        return 'video';
    } elseif (strpos($mime_type, 'audio/') === 0) {
        return 'audio';
    } elseif (
        strpos($mime_type, 'text/') === 0 ||
        $mime_type === 'application/pdf' ||
        $mime_type === 'application/msword' ||
        $mime_type === 'application/vnd.openxmlformats-officedocument.wordprocessingml.document' ||
        $mime_type === 'application/vnd.ms-excel' ||
        $mime_type === 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
    ) {
        return 'document';
    } else {
        return 'other';
    }
}

/**
 * Handle file upload for chat messages
 *
 * @param array $file_data The $_FILES array element for the uploaded file
 * @param string $username The username of the sender
 * @param int $receiver_id The ID of the message receiver
 * @return array|bool Array with file information if successful, false if failed
 */
function handle_file_upload($file_data, $username, $receiver_id) {
    // Check if file is uploaded
    if (empty($file_data['name']) || !file_exists($file_data['tmp_name']) || !is_uploaded_file($file_data['tmp_name'])) {
        error_log("File not uploaded properly: " . json_encode($file_data));
        return false;
    }

    // Create upload directory
    $upload_dir = create_upload_directory($username, $receiver_id);
    if (!$upload_dir) {
        error_log("Failed to create upload directory for user: " . $username);
        return false;
    }

    // Generate a unique filename with date information
    $date_prefix = date('Ymd_His_');
    $generated_name = $date_prefix . md5(uniqid(rand(), true));

    // Get file extension
    $file = $file_data["name"];
    $original_extension = (false === $pos = strrpos($file, '.')) ? '' : substr($file, $pos);

    // Create target file path
    $target_file = $upload_dir . $generated_name . $original_extension;

    // Debug the upload attempt
    error_log("Attempting to upload file to: " . $target_file);

    // Move uploaded file
    $result = move_uploaded_file($file_data["tmp_name"], $target_file);

    if ($result) {
        // Get file MIME type and category
        $mime_type = get_file_mime_type($target_file);
        $file_type = get_file_type_category($mime_type);

        // Make sure the file is readable and has proper permissions
        chmod($target_file, 0755);

        // Verify file exists and is readable
        if (!file_exists($target_file) || !is_readable($target_file)) {
            error_log("File exists check failed after upload: exists=" . (file_exists($target_file) ? 'yes' : 'no') .
                      ", readable=" . (is_readable($target_file) ? 'yes' : 'no'));

            // Try to fix permissions
            chmod($target_file, 0777);
            error_log("Attempted to fix file permissions: " . $target_file);
        }

        // Ensure the file path uses forward slashes for web access
        $web_path = str_replace('\\', '/', $target_file);

        // Store the file path in the database
        error_log("File uploaded successfully: " . $web_path);

        // Return file information
        return [
            'file_path' => $web_path,
            'file_type' => $file_type,
            'file_name' => $file_data["name"],
            'mime_type' => $mime_type,
            'file_size' => filesize($target_file)
        ];
    } else {
        $error_message = "Failed to move uploaded file";
        $last_error = error_get_last();
        if ($last_error) {
            $error_message .= ': ' . $last_error['message'];
        }
        error_log($error_message);
    }

    return false;
}
?>
