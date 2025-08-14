<?php

require_once "vendor/autoload.php";
require_once "core/init.php";

use classes\{DB, Config, Validation, Common, Session, Token, Hash, Redirect, Cookie};
use models\{User, Notification, UserRelation};
// DONT'T FORGET $user OBJECT IS DECLARED WITHIN INIT.PHP (REALLY IMPORTANT TO SEE TO SEE [IMPORTANT#4]
// Here we check if the user is not logged in and we redirect him to login page

if(!$user->getPropertyValue("isLoggedIn")) {
    Redirect::to("login/login.php");
}

$welcomeMessage = '';
if(Session::exists("register_success") && $user->getPropertyValue("username") == Session::get("new_username")) {
    $welcomeMessage = Session::flash("new_username") . ", " . Session::flash("register_success");
}

$current_user_id = $user->getPropertyValue("id");

// Mark all notifications as read when the page is loaded
$notification = new Notification();
$notification->mark_all_as_read($current_user_id);

// Get all notifications for the current user
$notifications = $notification->get_user_notifications($current_user_id);

// Get pending friend requests
$user_relation = new UserRelation();
$pending_requests = $user_relation->get_pending_requests($current_user_id);

// Get friend suggestions (users who are not friends with the current user)
$friend_suggestions = $user_relation->get_friend_suggestions($current_user_id, 20);

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifications - V01D47</title>
    <link rel='shortcut icon' type='image/x-icon' href='public/assets/images/favicons/favicon.ico' />
    <link rel="stylesheet" href="public/css/global.css">
    <link rel="stylesheet" href="public/css/header.css">
    <link rel="stylesheet" href="public/css/master-left-panel.css">
    <link rel="stylesheet" href="public/css/master-right.css">
    <link rel="stylesheet" href="public/css/index.css">
    <link rel="stylesheet" href="public/css/notifications.css">

    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
    <script src="public/javascript/config.js" defer></script>
    <script src="public/javascript/global.js" defer></script>
    <script src="public/javascript/notifications.js" defer></script>
</head>
<body>
<?php include_once "page_parts/basic/header.php"; ?>
<main>
    <div id="global-container">
        <?php include_once "page_parts/basic/master-left.php"; ?>
        <div id="master-middle">
            <div class="green-message">
                <p class="green-message-text"><?php echo $welcomeMessage; ?></p>
                <script type="text/javascript" defer>
                    if($(".green-message-text").text() !== "") {
                        $(".green-message").css("display", "block");
                    }
                </script>
            </div>
            <div id="notifications-container">
                <h1>Notifications</h1>

                <!-- All Notifications Section -->
                <div class="notification-section">
                    <h2>Recent Activity</h2>
                    <div class="notifications-list">
                        <?php if(count($notifications) > 0): ?>
                            <?php foreach($notifications as $notif): ?>
                                <div class="notification-item <?php echo $notif->is_read ? 'read' : 'unread'; ?>" data-type="<?php echo $notif->type; ?>">
                                    <div class="notification-icon">
                                        <?php if($notif->type == 'message'): ?>
                                            <img src="public/assets/images/icons/messages.png" alt="Message">
                                        <?php elseif($notif->type == 'friend_request' || $notif->type == 'friend_accept'): ?>
                                            <img src="public/assets/images/icons/user-add.png" alt="Friend">
                                        <?php elseif($notif->type == 'post_like'): ?>
                                            <img src="public/assets/images/icons/like.png" alt="Like">
                                        <?php elseif($notif->type == 'post_comment'): ?>
                                            <img src="public/assets/images/icons/comment.png" alt="Comment">
                                        <?php elseif($notif->type == 'post_share'): ?>
                                            <img src="public/assets/images/icons/share.png" alt="Share">
                                        <?php else: ?>
                                            <img src="public/assets/images/icons/notification.png" alt="Notification">
                                        <?php endif; ?>
                                    </div>
                                    <div class="notification-content">
                                        <div class="notification-user">
                                            <?php if($notif->from_user_id): ?>
                                                <img src="<?php echo $notif->picture ? $notif->picture : 'public/assets/images/icons/user.png'; ?>" alt="User">
                                            <?php endif; ?>
                                        </div>
                                        <div class="notification-text">
                                            <?php if($notif->type == 'message'): ?>
                                                <p><a href="profile.php?username=<?php echo $notif->username; ?>"><?php echo $notif->firstname . ' ' . $notif->lastname; ?></a> sent you a message: "<?php echo substr($notif->content, 0, 30); ?><?php echo strlen($notif->content) > 30 ? '...' : ''; ?>"</p>
                                            <?php elseif($notif->type == 'friend_request'): ?>
                                                <p><a href="profile.php?username=<?php echo $notif->username; ?>"><?php echo $notif->firstname . ' ' . $notif->lastname; ?></a> sent you a friend request</p>
                                            <?php elseif($notif->type == 'friend_accept'): ?>
                                                <p><a href="profile.php?username=<?php echo $notif->username; ?>"><?php echo $notif->firstname . ' ' . $notif->lastname; ?></a> accepted your friend request</p>
                                            <?php elseif($notif->type == 'post_like'): ?>
                                                <p><a href="profile.php?username=<?php echo $notif->username; ?>"><?php echo $notif->firstname . ' ' . $notif->lastname; ?></a> liked your post</p>
                                            <?php elseif($notif->type == 'post_comment'): ?>
                                                <p><a href="profile.php?username=<?php echo $notif->username; ?>"><?php echo $notif->firstname . ' ' . $notif->lastname; ?></a> commented on your post: "<?php echo substr($notif->content, 0, 30); ?><?php echo strlen($notif->content) > 30 ? '...' : ''; ?>"</p>
                                            <?php elseif($notif->type == 'post_share'): ?>
                                                <p><a href="profile.php?username=<?php echo $notif->username; ?>"><?php echo $notif->firstname . ' ' . $notif->lastname; ?></a> shared your post</p>
                                            <?php endif; ?>
                                        </div>
                                        <div class="notification-time">
                                            <?php echo date('M j, Y g:i A', strtotime($notif->created_at)); ?>
                                        </div>
                                    </div>
                                    <a href="<?php echo $notif->link; ?>" class="notification-link"></a>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p class="no-notifications">No notifications yet</p>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Friend Requests Section -->
                <div class="notification-section">
                    <h2>Friend Requests</h2>
                    <div class="friend-requests-container">
                        <?php if(count($pending_requests) > 0): ?>
                            <?php foreach($pending_requests as $request): ?>
                                <div class="friend-request-item" data-request-id="<?php echo $request->id; ?>">
                                    <div class="user-info">
                                        <img src="<?php echo $request->picture ? $request->picture : 'public/assets/images/icons/user.png'; ?>" alt="Profile Picture">
                                        <div class="user-details">
                                            <a href="profile.php?username=<?php echo $request->username; ?>" class="user-name"><?php echo $request->firstname . ' ' . $request->lastname; ?></a>
                                            <span class="username">@<?php echo $request->username; ?></span>
                                        </div>
                                    </div>
                                    <div class="request-actions">
                                        <button class="accept-request-btn" data-user-id="<?php echo $request->id; ?>">Accept</button>
                                        <button class="decline-request-btn" data-user-id="<?php echo $request->id; ?>">Decline</button>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p class="no-requests">No pending friend requests</p>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Friend Suggestions Section -->
                <div class="notification-section">
                    <div class="section-header">
                        <h2>People You May Know</h2>
                        <div class="carousel-controls">
                            <button class="carousel-control prev-btn" id="prev-btn">&lt;</button>
                            <button class="carousel-control next-btn" id="next-btn">&gt;</button>
                        </div>
                    </div>
                    <div class="friend-suggestions-wrapper">
                        <div class="friend-suggestions-container">
                            <?php if(count($friend_suggestions) > 0): ?>
                                <?php foreach($friend_suggestions as $suggestion): ?>
                                    <div class="friend-suggestion-item">
                                        <div class="user-info">
                                            <img src="<?php echo $suggestion->picture ? $suggestion->picture : 'public/assets/images/icons/user.png'; ?>" alt="Profile Picture">
                                            <div class="user-details">
                                                <a href="profile.php?username=<?php echo $suggestion->username; ?>" class="user-name"><?php echo $suggestion->firstname . ' ' . $suggestion->lastname; ?></a>
                                                <span class="username">@<?php echo $suggestion->username; ?></span>
                                            </div>
                                        </div>
                                        <div class="suggestion-actions">
                                            <button class="add-friend-btn" data-user-id="<?php echo $suggestion->id; ?>">Add Friend</button>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <p class="no-suggestions">No suggestions available</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>
</body>
</html>
