<?php

require_once "../../vendor/autoload.php";
require_once "../../core/rest_init.php";
require_once "../../functions/sanitize_id.php";
require_once "../../functions/sanitize_text.php";
require_once "../../functions/message_file_helpers.php";
require_once "../../functions/realtime_file_helpers.php";

use models\{User, Message};
use classes\{DB, Validation};

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

// Initialize database connection
$db = DB::getInstance();

// Check if file is uploaded
if (!isset($_FILES['file']) || empty($_FILES['file']['name'])) {
    echo json_encode([
        'success' => false,
        'message' => 'No file uploaded'
    ]);
    exit();
}

// Get sender and receiver IDs
$sender = sanitize_id($_POST["sender"]);
$receiver = sanitize_id($_POST["receiver"]);
$message_text = isset($_POST["message"]) ? sanitize_text($_POST["message"]) : '';

// Validate sender and receiver
if (!$sender || !User::user_exists("id", $sender)) {
    echo json_encode([
        'success' => false,
        'message' => "Sender ID is either not valid or does not exist in our database"
    ]);
    exit();
}

if (!$receiver || !User::user_exists("id", $receiver)) {
    echo json_encode([
        'success' => false,
        'message' => "Receiver ID is either not valid or does not exist in our database"
    ]);
    exit();
}

// Validate file
$validator = new Validation();
$validator->check($_FILES, [
    'file' => [
        'name' => 'File',
        'required' => true,
        'max_size' => 20971520 // 20MB max file size
    ]
]);

if (!$validator->passed()) {
    echo json_encode([
        'success' => false,
        'message' => implode(', ', $validator->errors())
    ]);
    exit();
}

// Get sender user
$sender_user = new User();
$sender_user->fetchUser("id", (int)$sender);
$username = $sender_user->getPropertyValue("username");

// Debug information
error_log("Attempting to upload file: " . $_FILES['file']['name'] . " for user: " . $username . " to receiver: " . $receiver);

// First, create a message record
$message = new Message();
$message_data = [
    "sender" => $sender,
    "receiver" => $receiver,
    "message" => $message_text,
    "message_date" => date("Y-m-d H:i:s")
];
$message->set_data($message_data);

// Save the message to get an ID
$message_id = $message->save_message();

if (!$message_id) {
    echo json_encode([
        'success' => false,
        'message' => 'Failed to create message record'
    ]);
    exit();
}

// Handle file upload
$file_info = handle_message_file_upload($_FILES['file'], $username, $receiver);

if (!$file_info) {
    $error_message = 'Failed to upload file';
    $last_error = error_get_last();
    if ($last_error) {
        $error_message .= ': ' . $last_error['message'];
    }

    error_log("File upload failed: " . $error_message);

    echo json_encode([
        'success' => false,
        'message' => $error_message,
        'message_id' => $message_id
    ]);
    exit();
}

// Verify file exists after upload
if (!file_exists($file_info['file_path'])) {
    $error_message = 'File was uploaded but cannot be found at the expected location: ' . $file_info['file_path'];
    error_log($error_message);

    echo json_encode([
        'success' => false,
        'message' => $error_message,
        'message_id' => $message_id
    ]);
    exit();
}

// Create file attachment record
$attachment_id = create_file_attachment_record($message_id, $file_info);

if (!$attachment_id) {
    echo json_encode([
        'success' => false,
        'message' => 'Failed to create file attachment record',
        'message_id' => $message_id
    ]);
    exit();
}

// Create file transfer status record
$transfer_id = create_file_transfer_status($message_id, $attachment_id, $sender, $receiver);

if (!$transfer_id) {
    echo json_encode([
        'success' => false,
        'message' => 'Failed to create file transfer status record',
        'message_id' => $message_id,
        'attachment_id' => $attachment_id
    ]);
    exit();
}

// Update message with file information
$db->query("UPDATE `message` SET 
    `file_path` = ?, 
    `file_type` = ?, 
    `file_name` = ?, 
    `file_size` = ?, 
    `file_mime_type` = ?, 
    `file_status` = ? 
    WHERE `id` = ?", 
    array(
        $file_info['file_path'],
        $file_info['file_type'],
        $file_info['file_name'],
        $file_info['file_size'],
        $file_info['mime_type'],
        'uploaded',
        $message_id
    )
);

// Update file transfer status to completed
update_file_transfer_status($transfer_id, 'completed', 100);
update_file_attachment_status($attachment_id, 'uploaded');

// Create notification for receiver
create_file_transfer_notification($receiver, $message_id, $attachment_id, 'upload_completed');

// Return success response with file information
echo json_encode([
    'success' => true,
    'message' => 'File uploaded successfully',
    'message_id' => $message_id,
    'attachment_id' => $attachment_id,
    'transfer_id' => $transfer_id,
    'file_info' => $file_info
]);
