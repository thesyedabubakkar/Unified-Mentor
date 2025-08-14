<?php

require_once "../../vendor/autoload.php";
require_once "../../core/rest_init.php";
require_once "../../functions/sanitize_id.php";
require_once "../../functions/sanitize_text.php";

use models\{User, Message};
use layouts\chat\ChatComponent;

header("Access-Control-Allow-Origin: *");
header("Content-Type: text/html");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

// Get parameters
$sender_id = sanitize_id($_POST["sender"]);
$receiver_id = sanitize_id($_POST["receiver"]);
$message_text = sanitize_text($_POST["message"]);
$file_path = sanitize_text($_POST["file_path"]);
$file_type = sanitize_text($_POST["file_type"]);
$file_name = sanitize_text($_POST["file_name"]);
$message_id = isset($_POST["message_id"]) ? sanitize_id($_POST["message_id"]) : null;

// Validate parameters
if (!$sender_id || !$receiver_id) {
    echo "Error: Missing required parameters";
    exit();
}

// Get sender user
$sender_user = new User();
$sender_user->fetchUser("id", (int)$sender_id);

if (!$sender_user) {
    echo "Error: Sender user not found";
    exit();
}

// If message_id is provided, get the message from database
if ($message_id) {
    $message = new Message();
    $message->get_message("id", $message_id);
    
    if (!$message) {
        echo "Error: Message not found";
        exit();
    }
    
    // Generate HTML based on whether the sender is the current user
    $current_user_id = $sender_id; // Assuming the sender is the current user
    
    if ($message->get_property("message_creator") == $current_user_id) {
        // Current user's message
        echo ChatComponent::generate_current_user_message($sender_user, $message, $message->get_property("create_date"));
    } else {
        // Friend's message
        $receiver_user = new User();
        $receiver_user->fetchUser("id", (int)$receiver_id);
        echo ChatComponent::generate_friend_message($receiver_user, $message, $message->get_property("create_date"));
    }
} else {
    // Create a message object with the provided data
    $message = new \stdClass();
    $message->id = 0; // Temporary ID
    $message->message = $message_text;
    $message->file_path = $file_path;
    $message->file_type = $file_type;
    $message->file_name = $file_name;
    
    // Generate HTML for current user's message
    echo ChatComponent::generate_current_user_message($sender_user, $message, date("Y-m-d H:i:s"));
}
