<?php
/**
 * Clear Chat API
 *
 * Handles clearing chat history between two users
 */

require_once "../../vendor/autoload.php";
require_once "../../core/rest_init.php";
require_once "../../functions/sanitize_id.php";

use models\{User, Message};
use classes\{DB};

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

// Initialize database connection
$db = DB::getInstance();

// Get parameters
$user_id = sanitize_id($_POST["user_id"]);
$chat_with_id = sanitize_id($_POST["chat_with_id"]);

// Validate parameters
if (!$user_id || !$chat_with_id) {
    echo json_encode([
        'success' => false,
        'message' => 'Missing required parameters'
    ]);
    exit();
}

// Validate users
if (!User::user_exists("id", $user_id)) {
    echo json_encode([
        'success' => false,
        'message' => 'User does not exist'
    ]);
    exit();
}

if (!User::user_exists("id", $chat_with_id)) {
    echo json_encode([
        'success' => false,
        'message' => 'Chat partner does not exist'
    ]);
    exit();
}

// Check if is_cleared column exists in message_recipient table
$db->query("SHOW COLUMNS FROM `message_recipient` LIKE 'is_cleared'");
$column_exists = $db->count() > 0;

if (!$column_exists) {
    // Create the columns if they don't exist
    $db->query("
        ALTER TABLE `message_recipient`
        ADD COLUMN `is_cleared` TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Flag indicating if the chat is cleared for this recipient',
        ADD COLUMN `cleared_date` DATETIME NULL COMMENT 'Date when the chat was cleared'
    ");

    // Check if the columns were created successfully
    $db->query("SHOW COLUMNS FROM `message_recipient` LIKE 'is_cleared'");
    $column_exists = $db->count() > 0;

    if (!$column_exists) {
        echo json_encode([
            'success' => false,
            'message' => 'Failed to create required database columns. Please run the database update script.'
        ]);
        exit();
    }
}

// Permanently delete all messages between these two users
error_log("Permanently deleting all messages for user_id=" . $user_id . " with chat_with_id=" . $chat_with_id);

// First, get all message IDs between these two users
$db->query("
    SELECT DISTINCT m.id
    FROM message m
    INNER JOIN message_recipient mr ON m.id = mr.message_id
    WHERE (
        (m.message_creator = ? AND mr.receiver_id = ?) OR
        (m.message_creator = ? AND mr.receiver_id = ?)
    )
", array($user_id, $chat_with_id, $chat_with_id, $user_id));

$message_ids = [];
foreach ($db->results() as $result) {
    $message_ids[] = $result->id;
}

error_log("Found " . count($message_ids) . " messages to permanently delete");

if (count($message_ids) > 0) {
    // First, delete all message_recipient records for these messages
    $placeholders = implode(',', array_fill(0, count($message_ids), '?'));

    $db->query("
        DELETE FROM message_recipient
        WHERE message_id IN ($placeholders)
    ", $message_ids);

    error_log("Deleted " . $db->count() . " message_recipient records");

    // Now delete the messages themselves
    $db->query("
        DELETE FROM message
        WHERE id IN ($placeholders)
    ", $message_ids);

    error_log("Permanently deleted " . $db->count() . " messages");

    // Also delete any files associated with these messages
    // This is important to prevent orphaned files
    foreach ($message_ids as $message_id) {
        // Get the message directory path
        $message_dir = "uploads/*/messages/{$message_id}";

        // Use glob to find all matching directories
        $dirs = glob($message_dir, GLOB_ONLYDIR);

        // Delete each directory and its contents
        foreach ($dirs as $dir) {
            if (is_dir($dir)) {
                // Delete all files in the directory
                $files = glob($dir . '/*');
                foreach ($files as $file) {
                    if (is_file($file)) {
                        unlink($file);
                    }
                }

                // Delete the directory itself
                rmdir($dir);
                error_log("Deleted message directory: " . $dir);
            }
        }
    }
}

// Check for errors
if ($db->error()) {
    $error_info = $db->errorInfo();
    error_log("Database error when clearing chat: " . json_encode($error_info));
    echo json_encode([
        'success' => false,
        'message' => 'Failed to clear chat: ' . json_encode($error_info)
    ]);
    exit();
}

// Return success response
echo json_encode([
    'success' => true,
    'message' => 'Chat permanently deleted successfully'
]);
?>
