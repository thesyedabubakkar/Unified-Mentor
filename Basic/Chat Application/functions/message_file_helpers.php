<?php

/**
 * Create message file directories for a user
 *
 * @param string $username The username of the user
 * @param int $receiver_id The ID of the message receiver
 * @return bool True if directories were created successfully
 */
function ensure_message_file_directories($username, $receiver_id) {
    $base_dir = 'data/users/' . $username . '/messages/' . $receiver_id . '/files/';

    if (!file_exists($base_dir)) {
        // Create parent directories if they don't exist
        $parent_dir = dirname($base_dir);
        if (!file_exists($parent_dir)) {
            if (!mkdir($parent_dir, 0777, true)) {
                error_log("Failed to create parent directory: " . $parent_dir);
                return false;
            }
        }

        // Create the files directory
        if (!mkdir($base_dir, 0777, true)) {
            error_log("Failed to create message file directory: " . $base_dir);
            return false;
        }
    }

    // Make sure the directory is writable
    if (!is_writable($base_dir)) {
        chmod($base_dir, 0777);
        if (!is_writable($base_dir)) {
            error_log("Directory is not writable: " . $base_dir);
            return false;
        }
    }

    return true;
}

/**
 * Get the MIME type of a file
 *
 * @param string $file_path Path to the file
 * @return string MIME type of the file
 */
function get_file_mime_type($file_path) {
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime_type = finfo_file($finfo, $file_path);
    finfo_close($finfo);
    return $mime_type;
}

/**
 * Get the file type category based on MIME type
 *
 * @param string $mime_type MIME type of the file
 * @return string File type category (image, video, audio, document, other)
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
 * Handle message file upload
 *
 * @param array $file_data The $_FILES array element for the uploaded file
 * @param string $username The username of the sender
 * @param int $receiver_id The ID of the message receiver
 * @return array|bool Array with file information if successful, false if failed
 */
function handle_message_file_upload($file_data, $username, $receiver_id) {
    // Check if file is uploaded
    if (empty($file_data['name']) || !file_exists($file_data['tmp_name']) || !is_uploaded_file($file_data['tmp_name'])) {
        error_log("File not uploaded properly: " . json_encode($file_data));
        return false;
    }

    // Create base data directory if it doesn't exist
    $base_data_dir = 'data';
    if (!file_exists($base_data_dir)) {
        if (!mkdir($base_data_dir, 0777)) {
            error_log("Failed to create base data directory: " . $base_data_dir);
            return false;
        }
    }

    // Create users directory if it doesn't exist
    $users_dir = $base_data_dir . '/users';
    if (!file_exists($users_dir)) {
        if (!mkdir($users_dir, 0777)) {
            error_log("Failed to create users directory: " . $users_dir);
            return false;
        }
    }

    // Ensure message file directories exist
    if (!ensure_message_file_directories($username, $receiver_id)) {
        return false;
    }

    // Set directory for message files
    $dir = 'data/users/' . $username . '/messages/' . $receiver_id . '/files/';

    // Make sure the directory exists and is writable
    if (!is_dir($dir)) {
        if (!mkdir($dir, 0777, true)) {
            error_log("Failed to create directory: " . $dir);
            return false;
        }
    }

    if (!is_writable($dir)) {
        chmod($dir, 0777);
        if (!is_writable($dir)) {
            error_log("Directory is not writable: " . $dir);
            return false;
        }
    }

    // Generate a unique filename with date information
    $date_prefix = date('Ymd_His_');
    $generatedName = $date_prefix . md5(uniqid(rand(), true));

    // Get file extension
    $file = $file_data["name"];
    $original_extension = (false === $pos = strrpos($file, '.')) ? '' : substr($file, $pos);

    // Create target file path
    $targetFile = $dir . $generatedName . $original_extension;

    // Debug the upload attempt
    error_log("Attempting to upload message file to: " . $targetFile);

    // Move uploaded file
    $result = move_uploaded_file($file_data["tmp_name"], $targetFile);

    if ($result) {
        // Get file MIME type and category
        $mime_type = get_file_mime_type($targetFile);
        $file_type = get_file_type_category($mime_type);

        // Make sure the file is readable
        chmod($targetFile, 0644);

        // Verify file exists and is readable
        if (!file_exists($targetFile) || !is_readable($targetFile)) {
            error_log("File exists check failed after upload: exists=" . (file_exists($targetFile) ? 'yes' : 'no') .
                      ", readable=" . (is_readable($targetFile) ? 'yes' : 'no'));
        }

        // Ensure the file path uses forward slashes for web access
        $web_path = str_replace('\\', '/', $targetFile);

        // Return file information
        return [
            'file_path' => $web_path,
            'file_type' => $file_type,
            'file_name' => $file_data["name"],
            'mime_type' => $mime_type,
            'file_size' => filesize($targetFile)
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
