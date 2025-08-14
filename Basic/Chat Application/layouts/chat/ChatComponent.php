<?php

namespace layouts\chat;

use classes\Config;
use models\{User, Message};

require_once __DIR__ . "/../../functions/user_image_helpers.php";

    class ChatComponent {
        public static function generate_chat_page_friend_contact($current_user_id, $user) {
            $user_id = $user->getPropertyValue("id");
            $user_name = $user->getPropertyValue("username");
            $user_picture = get_user_avatar_url($user);
            if(strlen($user_name) > 25) {
                $user_name = substr($user_name, 0, 25) . " ..";
            }

            $now = strtotime(date("Y/m/d h:i:s"));
            $last_active_date = strtotime($user->getPropertyValue("last_active_update"));
            $interval  = abs($last_active_date - $now);
            $minutes   = round($interval / 60);

            $online_status = ($minutes < 5) ? "online.png" : "offline.png";

            echo <<<EOS
            <div class="friends-chat-item">
                <div class="contact-user-picture-container">
                    <img src="$user_picture" class="contact-user-picture" alt="">
                </div>
                <p class="regular-text" style="margin-left: 8px">$user_name</p>
                <img src="public/assets/images/icons/$online_status" class="image-style-4 right-pos-margin" alt="">
                <input type="hidden" class="sender" value="$current_user_id">
                <input type="hidden" class="receiver" value="$user_id">
            </div>
EOS;
        }

        public static function generate_chat_section($sender, $receiver) {
            $snd = new User();
            $snd->fetchUser("id", $sender);
            $rcv = new User();
            $rcv->fetchUser("id", $receiver);

            $friend_fullname = $rcv->getPropertyValue("firstname") . " " . $rcv->getPropertyValue("lastname");
            $friend_username = $rcv->getPropertyValue("username");
            $friend_picture = get_user_avatar_url($rcv);
            $user_profile_link = Config::get("root/path") . "profile.php?username=" . $rcv->getPropertyValue("username");

            echo <<<CHAT_SECTION
                <div id="second-chat-part" class="relative">
                    <input type="hidden" class="chat-sender" value="$sender">
                    <input type="hidden" class="chat-receiver" value="$receiver">
                    <div id="chat-header">
                        <div class="chat-disc-user-image-container">
                            <img src="$friend_picture" class="chat-disc-user-image" alt="">
                        </div>
                        <a href="$user_profile_link" class="no-underline">
                            <div class="chat-disc-name-and-username">
                                <p class="bold-text-style-1">$friend_fullname</p>
                                <p class="message_writing_notifier_text">is writing ..</p>
                            </div>
                            <span>@$friend_username</span>
                        </a>

                        <div class="chat-header-options">
                            <div id="enable-multi-forward" class="multi-forward-button" title="Select Multiple Messages to Forward">
                                <i class="fas fa-share-alt"></i>
                            </div>
                            <div class="clear-chat-button" title="Clear Chat">
                                <i class="fas fa-trash-alt"></i>
                            </div>
                            <a href="" class="chat-header-more-button dotted-more-back"></a>
                        </div>
                    </div>
                    <div id="chat-container" class="relative">
                        <div class="chat-date">
                            <p class="regular-text" style="text-align: center; margin: 14px 0 20px 0">Jan 19, 2021 9:50 PM</p>
                        </div>
                    </div>
                    <div class="message-input-box relative">
                        <div class="reply-container">
                            <input type='hidden' class="replied-message-id">
                            <div class="message-wrapper relative replied-message-container">
                                <p class="regular-text message-text message-text-rep replied-back"></p>
                            </div>
                            <a href="" id="close-reply-container"></a>
                        </div>
                        <div class="more-message-container">
                            <div>
                                <a href="" class="message-more-button white-dotted-more-back"></a>
                                <div class="sub-options-container sub-options-container-style-2" style="z-index: 1">
                                <div class="options-container-style-1 black">
                                    <div class="sub-option-style-2">
                                        <a href="" class="black-link">Delete message (under construction)</a>
                                    </div>
                                </div>
                                </div>
                            </div>
                        </div>
                        <div class="more-message-container">
                            <div>
                                <a href="" class="message-more-button white-dotted-more-back"></a>
                                <div class="sub-options-container sub-options-container-style-2" style="z-index: 1">
                                <div class="options-container-style-1 black">
                                    <div class="sub-option-style-2">
                                        <a href="" class="black-link">Delete message (under construction)</a>
                                    </div>
                                </div>
                                </div>
                            </div>
                        </div>
                        <div class="file-preview-wrapper" style="display: none;">
                            <div class="file-preview-header">
                                <span class="file-preview-title">File Attachment</span>
                                <div class="file-preview-remove"></div>
                            </div>
                            <div class="file-preview-container">
                                <img src="" alt="" class="file-preview-icon">
                                <div class="file-preview-info">
                                    <span class="file-preview-name"></span>
                                    <span class="file-preview-size"></span>
                                </div>
                            </div>
                            <div class="upload-progress-container">
                                <span class="upload-progress-text">0%</span>
                                <div class="upload-progress-bar"></div>
                            </div>
                        </div>
                        <div class="message-input-container">
                            <input type="text" form="send-message-form" placeholder="Type a new message" id="chat-text-input" class="chat-input-style send-button">

                            <div class="chat-input-controls">
                                <div class="emoji-button">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <circle cx="12" cy="12" r="10"></circle>
                                        <path d="M8 14s1.5 2 4 2 4-2 4-2"></path>
                                        <line x1="9" y1="9" x2="9.01" y2="9"></line>
                                        <line x1="15" y1="9" x2="15.01" y2="9"></line>
                                    </svg>
                                </div>
                                <label for="file-upload" class="file-upload-button">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M21.44 11.05l-9.19 9.19a6 6 0 0 1-8.49-8.49l9.19-9.19a4 4 0 0 1 5.66 5.66l-9.2 9.19a2 2 0 0 1-2.83-2.83l8.49-8.48"></path>
                                    </svg>
                                </label>
                            </div>

                            <div class="emoji-picker">
                                <!-- Emoji picker will be populated by JavaScript -->
                            </div>

                            <input type="file" id="file-upload" class="file-upload-input" accept="image/*,video/*,audio/*,.pdf,.doc,.docx,.xls,.xlsx,.txt,.zip,.rar">
                        </div>
                        <button type="submit" form="send-message-form" id="send-message-button">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <line x1="22" y1="2" x2="11" y2="13"></line>
                                <polygon points="22 2 15 22 11 13 2 9 22 2"></polygon>
                            </svg>
                        </button>
                    </div>
                <div>
CHAT_SECTION;
        }

        /**
         * Generate HTML for file attachment based on file type
         *
         * @param object $message Message object with file information
         * @return string HTML for file attachment
         */
        private static function generate_file_attachment($message) {
            if (!property_exists($message, 'file_path') || !$message->file_path) {
                return '';
            }

            $file_path = $message->file_path;
            $file_type = $message->file_type;
            $file_name = $message->file_name;

            // Use the dedicated download handler for files
            $download_link = Config::get("root/path") . "api/messages/download_file.php?file=" . urlencode($file_path) . "&name=" . urlencode($file_name);

            // Debug information
            error_log("File attachment: path=" . $file_path . ", type=" . $file_type . ", name=" . $file_name);
            error_log("Download link: " . $download_link);

            // Check if file exists using multiple methods
            $file_exists = false;

            // Method 1: Direct server path
            $project_name = is_array(Config::get("root/project_name")) ? "CHAT" : Config::get("root/project_name");
            $server_path = $_SERVER['DOCUMENT_ROOT'] . '/' . $project_name . '/' . $file_path;
            if (file_exists($server_path)) {
                $file_exists = true;
                error_log("File exists at: " . $server_path);
            } else {
                // Method 2: Try without project name
                $alt_path = $_SERVER['DOCUMENT_ROOT'] . '/' . $file_path;
                if (file_exists($alt_path)) {
                    $file_exists = true;
                    error_log("File exists at alternate path: " . $alt_path);
                } else {
                    error_log("Warning: File does not exist at: " . $server_path . " or " . $alt_path);
                }
            }

            $file_html = '';

            switch ($file_type) {
                case 'image':
                    $message_id = isset($message->id) ? $message->id : 0;
                    $file_html = <<<HTML
                    <div class="message-file-attachment message-image-attachment" data-file-path="$file_path" data-file-type="$file_type" data-message-id="$message_id">
                        <img src="$download_link" alt="$file_name" class="message-image" onerror="this.onerror=null; this.src='public/assets/images/icons/image-icon.png'; this.classList.add('fallback-image');">
                        <div class="message-file-info">
                            <span class="message-file-name">$file_name</span>
                            <a href="$download_link" download="$file_name" class="message-file-download" target="_blank" onclick="event.stopPropagation(); trackDownload(this);" data-file-path="$file_path" data-file-name="$file_name">Download</a>
                        </div>
                    </div>
HTML;
                    break;

                case 'video':
                    $message_id = isset($message->id) ? $message->id : 0;
                    $file_html = <<<HTML
                    <div class="message-file-attachment message-video-attachment" data-file-path="$file_path" data-file-type="$file_type" data-message-id="$message_id">
                        <video controls class="message-video" onerror="this.onerror=null; this.style.display='none'; this.parentNode.querySelector('.video-fallback').style.display='block';">
                            <source src="$download_link" type="video/mp4">
                            Your browser does not support the video tag.
                        </video>
                        <div class="video-fallback" style="display:none; padding: 20px; text-align: center;">
                            <img src="public/assets/images/icons/video-icon.png" alt="Video" style="width: 48px; height: 48px;">
                            <p style="margin-top: 10px; color: #aaa;">Video preview not available</p>
                        </div>
                        <div class="message-file-info">
                            <span class="message-file-name">$file_name</span>
                            <a href="$download_link" download="$file_name" class="message-file-download" target="_blank" onclick="event.stopPropagation(); trackDownload(this);" data-file-path="$file_path" data-file-name="$file_name">Download</a>
                        </div>
                    </div>
HTML;
                    break;

                case 'audio':
                    $message_id = isset($message->id) ? $message->id : 0;
                    $file_html = <<<HTML
                    <div class="message-file-attachment message-audio-attachment" data-file-path="$file_path" data-file-type="$file_type" data-message-id="$message_id">
                        <audio controls class="message-audio" onerror="this.onerror=null; this.style.display='none'; this.parentNode.querySelector('.audio-fallback').style.display='block';">
                            <source src="$download_link" type="audio/mpeg">
                            Your browser does not support the audio tag.
                        </audio>
                        <div class="audio-fallback" style="display:none; padding: 15px; text-align: center;">
                            <img src="public/assets/images/icons/audio-icon.png" alt="Audio" style="width: 40px; height: 40px;">
                            <p style="margin-top: 8px; color: #aaa;">Audio preview not available</p>
                        </div>
                        <div class="message-file-info">
                            <span class="message-file-name">$file_name</span>
                            <a href="$download_link" download="$file_name" class="message-file-download" target="_blank" onclick="event.stopPropagation(); trackDownload(this);" data-file-path="$file_path" data-file-name="$file_name">Download</a>
                        </div>
                    </div>
HTML;
                    break;

                default:
                    $message_id = isset($message->id) ? $message->id : 0;
                    $file_html = <<<HTML
                    <div class="message-file-attachment message-document-attachment" data-file-path="$file_path" data-file-type="$file_type" data-message-id="$message_id">
                        <div class="message-document-icon"></div>
                        <div class="message-file-info">
                            <span class="message-file-name">$file_name</span>
                            <a href="$download_link" download="$file_name" class="message-file-download" target="_blank" onclick="event.stopPropagation(); trackDownload(this);" data-file-path="$file_path" data-file-name="$file_name">Download</a>
                        </div>
                    </div>
HTML;
                    break;
            }

            return $file_html;
        }

        public static function generate_current_user_message($user, $message, $message_date) {
            $user_profile = get_user_avatar_url($user);
            $user_profile_link = Config::get("root/path") . "profile.php?username=" . $user->getPropertyValue("username");
            $new = str_replace("/", "-", $message_date);
            $message_date = date("F d \a\\t Y H:i A",strtotime($new));

            $message_id = $message->id;
            $message_text = $message->message;

            // Generate file attachment HTML if present
            $file_attachment = self::generate_file_attachment($message);

            return <<<CUM
                <div class="message-global-container">
                    <div class="current-user-message-container">
                        <div class="relative">
                            <div class="chat-message-more-button-container">
                                <a href="" class="chat-message-more-button white-dotted-more-back"></a>
                            </div>
                            <div class="sub-options-container sub-options-container-style-2" style="z-index: 1; top: 35px; width: 126px; left: -4px; top: -54px">
                                <div class="options-container-style-1 black">
                                    <div class="sub-option-style-2">
                                        <a href="" class="black-link delete-current-user-message">Delete message</a>
                                        <input type="hidden" value="$message_id" class="message_id">
                                    </div>
                                    <div class="sub-option-style-2">
                                        <a href="" class="black-link forward-message-button">Forward message</a>
                                        <input type="hidden" value="$message_id" class="message_id">
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="message-wrapper relative">
                            <p class="regular-text message-text">$message_text</p>
                            $file_attachment
                            <div class="absolute current-user-message-date message-date">
                                <p class="regular-text-style-2">$message_date</p>
                            </div>
                        </div>
                        <a href="$user_profile_link" class="cupp"><img src="$user_profile" class="message-part-picture" alt=""></a>
                    </div>
                </div>
CUM;
        }

        public static function generate_friend_message($user, $message, $message_date) {
            $user_profile = get_user_avatar_url($user);
            $user_profile_link = Config::get("root/path") . "profile.php?username=" . $user->getPropertyValue("username");
            $message_date = date("F d \a\\t Y H:i A",strtotime($message_date));
            $message_id = $message->id;
            $message_text = $message->message;

            // Generate file attachment HTML if present
            $file_attachment = self::generate_file_attachment($message);

            return <<<FM
                <div class="message-global-container">
                    <div class="friend-message-container">
                        <a href="$user_profile_link" class="cupp"><img src="$user_profile" class="message-part-picture" alt=""></a>
                        <div class="message-wrapper relative">
                            <p class="regular-text message-text">$message_text</p>
                            $file_attachment
                            <div class="absolute message-date friend-message-date">
                                <p class="regular-text-style-2">$message_date</p>
                            </div>
                        </div>
                        <div class="relative">
                            <div class="chat-message-more-button-container">
                                <a href="" class="chat-message-more-button white-dotted-more-back"></a>
                            </div>
                            <div class="sub-options-container sub-options-container-style-2" style="z-index: 1; width: 129px; left: -95px; top: -100px">
                                <div class="options-container-style-1 black">
                                    <div class="sub-option-style-2">
                                        <a href="" class="black-link delete-received-message">Delete message</a>
                                        <input type="hidden" value="$message_id" class="message_id">
                                    </div>
                                    <div class="sub-option-style-2">
                                        <a href="" class="black-link reply-button">Reply</a>
                                        <input type="hidden" value="$message_id" class="message_id">
                                    </div>
                                    <div class="sub-option-style-2">
                                        <a href="" class="black-link forward-message-button">Forward message</a>
                                        <input type="hidden" value="$message_id" class="message_id">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
FM;
        }

        public static function generate_sender_reply_message($original_message_id, $reply_message_id, $original_message_creator_id, $reply_creator_id) {

            $original_message = Message::get_message_obj("id", $original_message_id);
            $original_message_owner = new User();
            $original_message_owner->fetchUser("id", $original_message_id);

            $original_message_text = $original_message->message;

            $reply_message = Message::get_message_obj("id", $reply_message_id);
            $reply_message_owner = new User();
            $reply_message_owner->fetchUser("id", $reply_creator_id);
            $replier_profile = Config::get("root/path") . "profile.php?username=" . $reply_message_owner->getPropertyValue("username");

            $reply_message_text = $reply_message->message;
            $message_date = date("F d \a\\t Y H:i",strtotime($reply_message->create_date));
            $reply_message_picture = get_user_avatar_url($reply_message_owner);

            return <<<FM
                <div class="message-global-container relative">
                    <div class="original-message-replied-container">
                        <div class="message-wrapper relative">
                            <input type='hidden' class="original_mid" value="$original_message_id">
                            <p class="regular-text message-text">$original_message_text</p>
                        </div>
                    </div>
                    <div class="reply-message-container">
                        <div class="relative">
                            <div class="chat-message-more-button-container">
                                <a href="" class="chat-message-more-button white-dotted-more-back"></a>
                            </div>
                            <div class="sub-options-container sub-options-container-style-2" style="z-index: 1; top: 35px; width: 126px; left: -4px; top: -54px">
                                <div class="options-container-style-1 black">
                                    <div class="sub-option-style-2">
                                        <a href="" class="black-link delete-current-user-message">Delete message</a>
                                        <input type="hidden" value="$reply_message_id" class="message_id">
                                    </div>
                                    <div class="sub-option-style-2">
                                        <a href="" class="black-link forward-message-button">Forward message</a>
                                        <input type="hidden" value="$reply_message_id" class="message_id">
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="message-wrapper relative">
                            <p class="regular-text message-text">$reply_message_text</p>
                            <div class="absolute current-user-message-date message-date">
                                <p class="regular-text-style-2">$message_date</p>
                            </div>
                        </div>
                        <a href="$replier_profile" class="cupp"><img src="$reply_message_picture" class="message-part-picture" alt=""></a>
                    </div>
                </div>
FM;
        }
        public static function generate_received_reply_message($original_message_id, $reply_message_id, $original_message_creator_id, $reply_creator_id) {

            $original_message = Message::get_message_obj("id", $original_message_id);
            $original_message_owner = new User();
            $original_message_owner->fetchUser("id", $original_message_id);

            $original_message_text = $original_message->message;

            $reply_message = Message::get_message_obj("id", $reply_message_id);
            $reply_message_owner = new User();
            $reply_message_owner->fetchUser("id", $reply_creator_id);
            $replier_profile = Config::get("root/path") . "profile.php?username=" . $reply_message_owner->getPropertyValue("username");

            $reply_message_text = $reply_message->message;
            $message_date = date("F d \a\\t Y H:i",strtotime($reply_message->create_date));
            $reply_message_picture = get_user_avatar_url($reply_message_owner);

            return <<<FM
                <div class="message-global-container romrc relative">
                    <div class="received-original-message-replied-container">
                        <div class="message-wrapper relative">
                            <input type='hidden' class="original_mid" value="$original_message_id">
                            <p class="regular-text message-text">$original_message_text</p>
                        </div>
                    </div>
                    <div class="received-replied-container">
                        <a href="$replier_profile" class="cupp"><img src="$reply_message_picture" class="message-part-picture" alt=""></a>
                        <div class="message-wrapper relative">
                            <p class="regular-text message-text received_replied_message_text">$reply_message_text</p>
                            <div class="absolute message-date friend-message-date">
                                <p class="regular-text-style-2">$message_date</p>
                            </div>
                        </div>
                        <div class="relative">
                            <div class="chat-message-more-button-container">
                                <a href="" class="chat-message-more-button white-dotted-more-back"></a>
                            </div>
                            <div class="sub-options-container sub-options-container-style-2" style="z-index: 1; width: 129px; left: -95px; top: -100px">
                                <div class="options-container-style-1 black">
                                    <div class="sub-option-style-2">
                                        <a href="" class="black-link delete-received-message">Delete message</a>
                                        <input type="hidden" class="message_id" value="$reply_message_id">
                                    </div>
                                    <div class="sub-option-style-2">
                                        <a href="" class="black-link reply-button">Reply</a>
                                        <input type="hidden" class="message_id" value="$reply_message_id">
                                    </div>
                                    <div class="sub-option-style-2">
                                        <a href="" class="black-link forward-message-button">Forward message</a>
                                        <input type="hidden" class="message_id" value="$reply_message_id">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
FM;
        }

        public static function generate_discussion($current_user_id, $discussion) {

            /*
                First we need to determine who is the sender of message, because there's a special case where the sender
                is the same user is currently logged in, we need in this case to display, the username and picture of the receiver
                for that reason we need to compare the discussion message creator and receiver with the current user id
                to fetch the friend taht the current user is talking with
            */

            // First get the message by id stored in $discussion->mid
            $message = new Message();
            $message->get_message("id", $discussion->mid);

            // Then we need to fetch the friend id by comparing current with the two sides to get the friend not the sender
            $friend_id = ($discussion->message_creator == $current_user_id) ? $discussion->message_receiver : $discussion->message_creator;
            $friend_user = new User();
            $friend_user->fetchUser("id", $friend_id);

            // When w get friend id we fetch the user with that id to place his data to discussion component
            $friend_picture = get_user_avatar_url($friend_user);
            $friend_fullname = $friend_user->getPropertyValue("firstname") . " " . $friend_user->getPropertyValue("lastname");
            $friend_username = $friend_user->getPropertyValue("username");

            // if the message is sent by the current user, we add You: to show the user that he is the creator of the last message
            $msg = '';
            if($current_user_id == $discussion->message_creator) {
                $msg = "You: ";
            }
            $msg .= $message->get_property("message");
            // Here we need the message to be MAX length of
            if(strlen($msg) > 28) {
                $msg = substr($msg, 0, 27) . " ..";
            }

            $message_life = '';

            // Get message date by substracting current date with the date of message
            $now = strtotime("now");
            $seconds = floor($now - strtotime($message->get_property("message_date")));

            if($seconds > 29030400) {
                $message_life = floor($seconds / 29030400) . "y";
            } else if($seconds > 2419200) {
                $message_life = floor($seconds / 604800) . "w";
            } else if($seconds > 86400) {
                $message_life = floor($seconds / 86400) . "d";
            } else if($seconds < 86400 && $seconds > 3600) {
                $message_life = floor($seconds / 3600) . "h";
            } else if($seconds < 3600 && $seconds > 60) {
                $message_life = floor($seconds / 60) . "min";
            } else {
                $message_life = $seconds . "sec";
            }

            return <<<FRIEND_DISCUSSION
                <div class="friend-chat-discussion-item-wraper relative">
                    <input type="hidden" class="sender" value="$current_user_id">
                    <input type="hidden" class="receiver" value="$friend_id">
                    <div class="chat-disc-user-image-container">
                        <img src="$friend_picture" class="chat-disc-user-image" alt="">
                    </div>
                    <div>
                        <div class="chat-disc-name-and-username">
                            <p class="bold-text-style-1">$friend_fullname</p><span class="chat-disc-item-username"> @$friend_username</span>
                        </div>
                        <p class="regular-text">$msg</p>
                    </div>
                    <div class="right-pos-margin">
                        <p class="regular-text-style-2">$message_life</p>
                    </div>
                    <div class="selected-chat-discussion">

                    </div>
                    <input type="hidden" class="uid">
                </div>
FRIEND_DISCUSSION;
        }
    }
?>