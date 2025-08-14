<?php
/**
 * Forward Message API
 *
 * Handles forwarding messages to other users
 */

require_once "../../vendor/autoload.php";
require_once "../../core/rest_init.php";
require_once "../../functions/sanitize_id.php";
require_once "../../functions/sanitize_text.php";

use models\{User, Message};
use classes\{DB, Config};

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

// Initialize database connection
$db = DB::getInstance();

// Get parameters
$message_id = sanitize_id($_POST["message_id"]);
$sender_id = sanitize_id($_POST["sender_id"]);
$receivers = isset($_POST["receivers"]) ? $_POST["receivers"] : [];

// Debug information
error_log("Forward message request: message_id=" . $message_id . ", sender_id=" . $sender_id . ", receivers=" . json_encode($receivers));

// Ensure receivers is an array
if (!is_array($receivers)) {
    $receivers = [$receivers];
}

// Filter out any empty values
$receivers = array_filter($receivers, function($value) {
    return !empty($value);
});

// Debug after ensuring array
error_log("Receivers after processing: " . json_encode($receivers));

// Validate parameters
if (!$message_id || !$sender_id || empty($receivers)) {
    echo json_encode([
        'success' => false,
        'message' => 'Missing required parameters'
    ]);
    exit();
}

// Validate sender
if (!User::user_exists("id", $sender_id)) {
    echo json_encode([
        'success' => false,
        'message' => 'Sender does not exist'
    ]);
    exit();
}

// Get sender user
$sender_user = new User();
$sender_user->fetchUser("id", (int)$sender_id);

// Get original message
$original_message = new Message();
if (!$original_message->get_message("id", $message_id)) {
    echo json_encode([
        'success' => false,
        'message' => 'Original message not found'
    ]);
    exit();
}

// Check if forwarding columns exist in message table
$db->query("SHOW COLUMNS FROM `message` LIKE 'is_forwarded'");
$forwarding_columns_exist = $db->count() > 0;

if (!$forwarding_columns_exist) {
    // Create the columns if they don't exist
    $db->query("
        ALTER TABLE `message`
        ADD COLUMN `forwarded_from` INT NULL COMMENT 'ID of the original message this was forwarded from',
        ADD COLUMN `forwarded_by` INT NULL COMMENT 'ID of the user who forwarded the message',
        ADD COLUMN `forwarded_date` DATETIME NULL COMMENT 'Date when the message was forwarded',
        ADD COLUMN `is_forwarded` TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Flag indicating if the message is forwarded'
    ");

    // Check if the columns were created successfully
    $db->query("SHOW COLUMNS FROM `message` LIKE 'is_forwarded'");
    $forwarding_columns_exist = $db->count() > 0;

    if (!$forwarding_columns_exist) {
        echo json_encode([
            'success' => false,
            'message' => 'Failed to create required database columns. Please run the database update script.'
        ]);
        exit();
    }
}

// Get message data
$message_text = $original_message->get_property("message");
$file_path = $original_message->get_property("file_path");
$file_type = $original_message->get_property("file_type");
$file_name = $original_message->get_property("file_name");
$file_size = $original_message->get_property("file_size");
$file_mime_type = $original_message->get_property("file_mime_type");

// Track successful forwards
$successful_forwards = [];
$failed_forwards = [];

// Forward message to each receiver
foreach ($receivers as $receiver_id) {
    $receiver_id = sanitize_id($receiver_id);

    // Validate receiver
    if (!User::user_exists("id", $receiver_id)) {
        $failed_forwards[] = [
            'receiver_id' => $receiver_id,
            'reason' => 'Receiver does not exist'
        ];
        continue;
    }

    // Create new message
    $new_message = new Message();
    $message_data = [
        "sender" => $sender_id,
        "receiver" => $receiver_id,
        "message" => $message_text,
        "message_date" => date("Y-m-d H:i:s"),
        "is_forwarded" => 1,
        "forwarded_from" => $message_id,
        "forwarded_by" => $sender_id,
        "forwarded_date" => date("Y-m-d H:i:s")
    ];

    // Add file information if available
    if ($file_path) {
        $message_data["file_path"] = $file_path;
        $message_data["file_type"] = $file_type;
        $message_data["file_name"] = $file_name;
        $message_data["file_size"] = $file_size;
        $message_data["file_mime_type"] = $file_mime_type;
    }

    // Set message data
    $new_message->set_data($message_data);

    // Save message
    $new_message_id = $new_message->save_message();

    if ($new_message_id) {
        $successful_forwards[] = [
            'receiver_id' => $receiver_id,
            'message_id' => $new_message_id
        ];
    } else {
        $failed_forwards[] = [
            'receiver_id' => $receiver_id,
            'reason' => 'Failed to save message'
        ];
    }
}

// Return response
echo json_encode([
    'success' => !empty($successful_forwards),
    'message' => 'Message forwarded to ' . count($successful_forwards) . ' recipients',
    'successful_forwards' => $successful_forwards,
    'failed_forwards' => $failed_forwards
]);
?>
