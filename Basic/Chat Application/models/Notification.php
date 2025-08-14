<?php

namespace models;
use classes\{DB, Config};

class Notification {
    private $db,
    $id,
    $user_id,
    $from_user_id,
    $type,
    $content,
    $link,
    $is_read = 0,
    $created_at;

    public function __construct() {
        $this->db = DB::getInstance();
        $this->created_at = date("Y/m/d H:i:s");
    }

    public function get_property($propertyName) {
        return $this->$propertyName;
    }

    public function set_property($propertyName, $propertyValue) {
        $this->$propertyName = $propertyValue;
    }

    public function setData($data = array()) {
        $this->user_id = $data["user_id"];
        $this->from_user_id = isset($data["from_user_id"]) ? $data["from_user_id"] : null;
        $this->type = $data["type"];
        $this->content = isset($data["content"]) ? $data["content"] : null;
        $this->link = isset($data["link"]) ? $data["link"] : null;
    }

    public function add() {
        $this->db->query("INSERT INTO `notifications`
        (`user_id`, `from_user_id`, `type`, `content`, `link`, `is_read`, `created_at`)
        VALUES (?, ?, ?, ?, ?, ?, ?)", array(
            $this->user_id,
            $this->from_user_id,
            $this->type,
            $this->content,
            $this->link,
            $this->is_read,
            $this->created_at
        ));

        return $this->db->error() == false ? $this->db->lastInsertId() : false;
    }

    public function mark_as_read($notification_id) {
        $this->db->query("UPDATE `notifications` SET `is_read` = 1 WHERE `id` = ?", array($notification_id));
        return $this->db->error() == false ? true : false;
    }

    public function mark_all_as_read($user_id) {
        $this->db->query("UPDATE `notifications` SET `is_read` = 1 WHERE `user_id` = ?", array($user_id));
        return $this->db->error() == false ? true : false;
    }

    public function delete($notification_id) {
        $this->db->query("DELETE FROM `notifications` WHERE `id` = ?", array($notification_id));
        return $this->db->error() == false ? true : false;
    }

    public function get_notification($notification_id) {
        $this->db->query("SELECT * FROM `notifications` WHERE `id` = ?", array($notification_id));
        $results = $this->db->results();
        return (count($results) > 0) ? $results[0] : null;
    }

    public function get_user_notifications($user_id, $limit = 20, $offset = 0) {
        // Convert limit and offset to integers to ensure they're safe to use in the query
        $limit = (int)$limit;
        $offset = (int)$offset;

        $this->db->query("SELECT n.*, u.username, u.firstname, u.lastname, u.picture
                         FROM `notifications` n
                         LEFT JOIN `user_info` u ON n.from_user_id = u.id
                         WHERE n.user_id = ?
                         ORDER BY n.created_at DESC
                         LIMIT $limit OFFSET $offset",
                         array($user_id));

        return $this->db->results();
    }

    public function get_unread_count($user_id) {
        $this->db->query("SELECT COUNT(*) as count FROM `notifications` WHERE `user_id` = ? AND `is_read` = 0", array($user_id));
        $results = $this->db->results();
        return (count($results) > 0) ? $results[0]->count : 0;
    }

    // Helper methods for creating specific notification types
    public static function new_message($user_id, $from_user_id, $message_preview) {
        $notification = new Notification();
        $notification->setData(array(
            "user_id" => $user_id,
            "from_user_id" => $from_user_id,
            "type" => "message",
            "content" => $message_preview,
            "link" => Config::get("root/path") . "chat.php?username=" . User::get_username_by_id($from_user_id)
        ));
        return $notification->add();
    }

    public static function new_friend_request($user_id, $from_user_id) {
        $notification = new Notification();
        $notification->setData(array(
            "user_id" => $user_id,
            "from_user_id" => $from_user_id,
            "type" => "friend_request",
            "content" => null,
            "link" => Config::get("root/path") . "notifications.php"
        ));
        return $notification->add();
    }

    public static function friend_request_accepted($user_id, $from_user_id) {
        $notification = new Notification();
        $notification->setData(array(
            "user_id" => $user_id,
            "from_user_id" => $from_user_id,
            "type" => "friend_accept",
            "content" => null,
            "link" => Config::get("root/path") . "profile.php?username=" . User::get_username_by_id($from_user_id)
        ));
        return $notification->add();
    }

    public static function post_like($user_id, $from_user_id, $post_id) {
        $notification = new Notification();
        $notification->setData(array(
            "user_id" => $user_id,
            "from_user_id" => $from_user_id,
            "type" => "post_like",
            "content" => $post_id,
            "link" => Config::get("root/path") . "post-viewer.php?pid=" . $post_id
        ));
        return $notification->add();
    }

    public static function post_comment($user_id, $from_user_id, $post_id, $comment_preview) {
        $notification = new Notification();
        $notification->setData(array(
            "user_id" => $user_id,
            "from_user_id" => $from_user_id,
            "type" => "post_comment",
            "content" => $comment_preview,
            "link" => Config::get("root/path") . "post-viewer.php?pid=" . $post_id
        ));
        return $notification->add();
    }

    public static function post_share($user_id, $from_user_id, $post_id) {
        $notification = new Notification();
        $notification->setData(array(
            "user_id" => $user_id,
            "from_user_id" => $from_user_id,
            "type" => "post_share",
            "content" => $post_id,
            "link" => Config::get("root/path") . "post-viewer.php?pid=" . $post_id
        ));
        return $notification->add();
    }

    public static function friend_suggestion($user_id, $suggested_user_id) {
        $notification = new Notification();
        $notification->setData(array(
            "user_id" => $user_id,
            "from_user_id" => $suggested_user_id,
            "type" => "friend_suggestion",
            "content" => null,
            "link" => Config::get("root/path") . "profile.php?username=" . User::get_username_by_id($suggested_user_id)
        ));
        return $notification->add();
    }
}
