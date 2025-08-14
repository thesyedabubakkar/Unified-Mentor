<?php


require_once "../../vendor/autoload.php";
require_once "../../core/rest_init.php";

use models\{User, Message, Notification};
use layouts\chat\ChatComponent;

header("Access-Control-Allow-Origin: *");
header("Content-Type: text/html;");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

require_once "../../functions/sanitize_id.php";
require_once "../../functions/sanitize_text.php";
require_once "../../functions/message_file_helpers.php";

$is_reply = false;
$sender = sanitize_id($_POST["sender"]);
$receiver = sanitize_id($_POST["receiver"]);
// Use sanitize_text instead of sanitize_id for message content
$message = isset($_POST["message"]) ? sanitize_text($_POST["message"]) : "";
$message_date = date("Y/m/d H:i:s");

if(isset($_POST["is_reply"])) {
    $is_reply = true;
    $replied_message_id = sanitize_id($_POST["replied_message_id"]);
}

if(($sender) &&
    User::user_exists("id", $sender)) {
        if($receiver &&
            User::user_exists("id", $receiver)) {
                $sender_user = new User();
                $sender_user->fetchUser("id", (int)$sender);

                $message_model = new Message();
                $message_data = array(
                    "sender"=>$sender,
                    "receiver"=>$receiver,
                    "message"=>$message,
                    "message_date"=>$message_date
                );

                // Add file information if available
                if(isset($_POST["file_path"]) && !empty($_POST["file_path"])) {
                    $file_path = sanitize_text($_POST["file_path"]);
                    $file_type = sanitize_text($_POST["file_type"]);
                    $file_name = sanitize_text($_POST["file_name"]);

                    // Verify file exists
                    if(file_exists($file_path)) {
                        $message_data["file_path"] = $file_path;
                        $message_data["file_type"] = $file_type;
                        $message_data["file_name"] = $file_name;

                        // Log successful file attachment
                        error_log("File attached to message: " . $file_path);
                    } else {
                        // Log error if file doesn't exist
                        error_log("File not found when sending message: " . $file_path);
                    }
                }

                $message_model->set_data($message_data);

                $chat_wrapper = new ChatComponent();

                if($is_reply) {
                    $message_model->set_property("is_reply", 1);
                    $message_model->set_property("reply_to", $replied_message_id);
                    $res = $message_model->add();

                    // Get original message and reply message creators
                    $original_message_creator = Message::get_creator_by_id($replied_message_id);
                    $original_message_creator = $original_message_creator->message_creator;
                    $reply_message_creator = Message::get_creator_by_id($res);
                    $reply_message_creator = $reply_message_creator->message_creator;

                    // Then we generate a replied message components
                    // Here we need to pass the original message id, reply_message_id, original message creator and reply creator
                    $chat_component = $chat_wrapper->generate_sender_reply_message($replied_message_id, $res, $original_message_creator, $reply_message_creator);
                    echo $chat_component;
                } else {
                    $res = $message_model->add();

                    // Create notification for the message recipient
                    Notification::new_message($receiver, $sender, substr($message, 0, 50));

                    $message_obj = Message::get_message_obj("id", $res);

                    $chat_wrapper = new ChatComponent();
                    $chat_component = $chat_wrapper->generate_current_user_message($sender_user, $message_obj, $message_date);
                    echo $chat_component;
                }

        } else {
            echo json_encode(
                array(
                    "message"=>"receiver's id is either not valid or not exists in our db",
                    "success"=>false
                )
            );
        }
} else {
    echo json_encode(
        array(
            "message"=>"sender's id is either not valid or not exists in our db",
            "success"=>false
        )
    );
}