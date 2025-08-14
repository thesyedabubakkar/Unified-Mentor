<?php
/**
 * Get message HTML by ID
 * 
 * Returns the HTML for a message by its ID
 */

require_once "../../vendor/autoload.php";
require_once "../../core/init.php";
require_once "../../functions/sanitize_id.php";

use models\{User, Message};
use layouts\chat\ChatComponent;

// Get parameters
$message_id = sanitize_id($_POST["message_id"]);
$sender_id = sanitize_id($_POST["sender"]);
$receiver_id = sanitize_id($_POST["receiver"]);

// Validate parameters
if (!$message_id || !$sender_id || !$receiver_id) {
    echo "Error: Missing required parameters";
    exit();
}

// Get message
$message = new Message();
if (!$message->get_message("id", $message_id)) {
    echo "Error: Message not found";
    exit();
}

// Get sender user
$sender_user = new User();
$sender_user->fetchUser("id", (int)$sender_id);

// Get receiver user
$receiver_user = new User();
$receiver_user->fetchUser("id", (int)$receiver_id);

// Determine if this is a current user message or a friend message
$message_creator = $message->get_property("message_sender");
$message_date = $message->get_property("message_date");

if ($message_creator == $sender_id) {
    // Current user's message
    echo ChatComponent::generate_current_user_message($sender_user, $message, $message_date);
} else {
    // Friend's message
    echo ChatComponent::generate_friend_message($receiver_user, $message, $message_date);
}
?>
