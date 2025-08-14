<?php

/**
 * Helper functions for real-time file sharing in chat
 */

/**
 * Create all necessary directories for file uploads
 *
 * @param string $username The username of the sender
 * @param int $receiver_id The ID of the message receiver
 * @return bool True if directories were created successfully
 */
function ensure_file_upload_directories($username, $receiver_id) {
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
 * Create a new file attachment record in the database
 *
 * @param int $message_id The ID of the message
 * @param array $file_info Information about the file
 * @return int|bool The ID of the new attachment record, or false on failure
 */
function create_file_attachment_record($message_id, $file_info) {
    global $db;
    
    if (!isset($db)) {
        $db = \classes\DB::getInstance();
    }
    
    $db->query("INSERT INTO `message_attachments` 
        (`message_id`, `file_path`, `file_type`, `file_name`, `file_size`, `file_mime_type`, `file_status`) 
        VALUES (?, ?, ?, ?, ?, ?, ?)", 
        array(
            $message_id,
            $file_info['file_path'],
            $file_info['file_type'],
            $file_info['file_name'],
            $file_info['file_size'],
            $file_info['mime_type'],
            'pending'
        )
    );
    
    if ($db->error()) {
        error_log("Failed to create file attachment record: " . json_encode($db->errorInfo()));
        return false;
    }
    
    return $db->lastInsertId();
}

/**
 * Create a file transfer status record for real-time tracking
 *
 * @param int $message_id The ID of the message
 * @param int $attachment_id The ID of the attachment
 * @param int $sender_id The ID of the sender
 * @param int $receiver_id The ID of the receiver
 * @return int|bool The ID of the new transfer status record, or false on failure
 */
function create_file_transfer_status($message_id, $attachment_id, $sender_id, $receiver_id) {
    global $db;
    
    if (!isset($db)) {
        $db = \classes\DB::getInstance();
    }
    
    $db->query("INSERT INTO `file_transfer_status` 
        (`message_id`, `attachment_id`, `sender_id`, `receiver_id`, `transfer_status`, `start_time`) 
        VALUES (?, ?, ?, ?, ?, NOW())", 
        array(
            $message_id,
            $attachment_id,
            $sender_id,
            $receiver_id,
            'pending'
        )
    );
    
    if ($db->error()) {
        error_log("Failed to create file transfer status: " . json_encode($db->errorInfo()));
        return false;
    }
    
    return $db->lastInsertId();
}

/**
 * Update the file transfer status
 *
 * @param int $transfer_id The ID of the transfer status record
 * @param string $status The new status ('pending', 'in_progress', 'completed', 'failed')
 * @param int $progress The progress percentage (0-100)
 * @param string $error_message Optional error message if status is 'failed'
 * @return bool True if the update was successful
 */
function update_file_transfer_status($transfer_id, $status, $progress = null, $error_message = null) {
    global $db;
    
    if (!isset($db)) {
        $db = \classes\DB::getInstance();
    }
    
    $params = array($status, $transfer_id);
    $sql = "UPDATE `file_transfer_status` SET `transfer_status` = ?";
    
    if ($progress !== null) {
        $sql .= ", `progress_percentage` = ?";
        $params = array_merge(array($status, $progress), array($transfer_id));
    }
    
    if ($status === 'completed') {
        $sql .= ", `end_time` = NOW()";
    }
    
    if ($status === 'failed' && $error_message !== null) {
        $sql .= ", `error_message` = ?, `end_time` = NOW()";
        $params = array_merge(array($status, $error_message), array($transfer_id));
    }
    
    $sql .= " WHERE `id` = ?";
    
    $db->query($sql, $params);
    
    if ($db->error()) {
        error_log("Failed to update file transfer status: " . json_encode($db->errorInfo()));
        return false;
    }
    
    return true;
}

/**
 * Update the file attachment status
 *
 * @param int $attachment_id The ID of the attachment record
 * @param string $status The new status ('pending', 'uploaded', 'failed')
 * @return bool True if the update was successful
 */
function update_file_attachment_status($attachment_id, $status) {
    global $db;
    
    if (!isset($db)) {
        $db = \classes\DB::getInstance();
    }
    
    $db->query("UPDATE `message_attachments` SET `file_status` = ? WHERE `id` = ?", 
        array($status, $attachment_id)
    );
    
    if ($db->error()) {
        error_log("Failed to update file attachment status: " . json_encode($db->errorInfo()));
        return false;
    }
    
    return true;
}

/**
 * Create a file transfer notification
 *
 * @param int $user_id The ID of the user to notify
 * @param int $message_id The ID of the message
 * @param int $attachment_id The ID of the attachment
 * @param string $notification_type The type of notification
 * @return int|bool The ID of the new notification, or false on failure
 */
function create_file_transfer_notification($user_id, $message_id, $attachment_id, $notification_type) {
    global $db;
    
    if (!isset($db)) {
        $db = \classes\DB::getInstance();
    }
    
    $db->query("INSERT INTO `file_transfer_notifications` 
        (`user_id`, `message_id`, `attachment_id`, `notification_type`) 
        VALUES (?, ?, ?, ?)", 
        array(
            $user_id,
            $message_id,
            $attachment_id,
            $notification_type
        )
    );
    
    if ($db->error()) {
        error_log("Failed to create file transfer notification: " . json_encode($db->errorInfo()));
        return false;
    }
    
    return $db->lastInsertId();
}
