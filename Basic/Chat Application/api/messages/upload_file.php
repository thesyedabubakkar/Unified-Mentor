<?php

require_once "../../vendor/autoload.php";
require_once "../../core/rest_init.php";
require_once "../../functions/sanitize_id.php";
require_once "../../functions/sanitize_text.php";
require_once "../../functions/file_upload_handler.php";

use models\{User, Message};
use classes\{DB, Config, Validation};

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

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

// Handle file upload
$file_info = handle_file_upload($_FILES['file'], $username, $receiver);

if (!$file_info) {
    $error_message = 'Failed to upload file';
    $last_error = error_get_last();
    if ($last_error) {
        $error_message .= ': ' . $last_error['message'];
    }

    error_log("File upload failed: " . $error_message);

    echo json_encode([
        'success' => false,
        'message' => $error_message
    ]);
    exit();
}

// Verify file exists after upload
if (!file_exists($file_info['file_path'])) {
    $error_message = 'File was uploaded but cannot be found at the expected location: ' . $file_info['file_path'];
    error_log($error_message);

    echo json_encode([
        'success' => false,
        'message' => $error_message
    ]);
    exit();
}

// Store file information in the database
$message = new Message();
$message_data = [
    "sender" => $sender,
    "receiver" => $receiver,
    "message" => isset($_POST["message"]) ? sanitize_text($_POST["message"]) : "", // Optional message text
    "message_date" => date("Y-m-d H:i:s"),
    "file_path" => $file_info['file_path'],
    "file_type" => $file_info['file_type'],
    "file_name" => $file_info['file_name'],
    "file_size" => $file_info['file_size'],
    "file_mime_type" => $file_info['mime_type']
];

// Add file information to the message
$message->set_data($message_data);

// Save the message
$message_id = $message->save_message();

if (!$message_id) {
    echo json_encode([
        'success' => false,
        'message' => 'Failed to save message with file information'
    ]);
    exit();
}

// Return success response with file information
echo json_encode([
    'success' => true,
    'message' => 'File uploaded successfully',
    'file_info' => $file_info,
    'message_id' => $message_id
]);
