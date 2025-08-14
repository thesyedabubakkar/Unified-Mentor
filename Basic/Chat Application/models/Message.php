<?php

namespace models;

use classes\{DB};

class Message {
    private $db,
    $id,
    $message_sender,
    $message_receiver,
    $message,
    $message_date = '',
    $recipient_id,
    $is_read = false,
    $is_reply=null,
    $reply_to=null,
    $file_path=null,
    $file_type=null,
    $file_name=null,
    $file_size=null,
    $file_mime_type=null,
    $is_forwarded=0,
    $forwarded_from=null,
    $forwarded_by=null,
    $forwarded_date=null;

    public function __construct() {
        $this->db = DB::getInstance();
    }

    public function get_property($propertyName) {
        return $this->$propertyName;
    }

    public function set_property($propertyName, $propertyValue) {
        $this->$propertyName = $propertyValue;
    }

    public function set_data($data = array()) {
        $this->message_sender = $data["sender"];
        $this->message_receiver = $data["receiver"];
        $this->message = $data["message"];
        $this->message_date = $data["message_date"];

        // Set file data if available
        if(isset($data["file_path"])) {
            $this->file_path = $data["file_path"];
        }
        if(isset($data["file_type"])) {
            $this->file_type = $data["file_type"];
        }
        if(isset($data["file_name"])) {
            $this->file_name = $data["file_name"];
        }
        if(isset($data["file_size"])) {
            $this->file_size = $data["file_size"];
        }
        if(isset($data["file_mime_type"])) {
            $this->file_mime_type = $data["file_mime_type"];
        }

        // Set reply data if available
        if(isset($data["is_reply"])) {
            $this->is_reply = $data["is_reply"];
        }
        if(isset($data["reply_to"])) {
            $this->reply_to = $data["reply_to"];
        }

        // Set forwarding data if available
        if(isset($data["is_forwarded"])) {
            $this->is_forwarded = $data["is_forwarded"];
        }
        if(isset($data["forwarded_from"])) {
            $this->forwarded_from = $data["forwarded_from"];
        }
        if(isset($data["forwarded_by"])) {
            $this->forwarded_by = $data["forwarded_by"];
        }
        if(isset($data["forwarded_date"])) {
            $this->forwarded_date = $data["forwarded_date"];
        }
    }

    public static function exists($message_id) {
        DB::getInstance()->query("SELECT * FROM message WHERE id = ?", array($message_id));

        return DB::getInstance()->count();
    }

    public function get_message($property, $value) {
        $this->db->query("SELECT * FROM `message` WHERE `$property` = ?", array($value));

        if($this->db->count() > 0) {
            $fetched_message = $this->db->results()[0];

            $this->id = $fetched_message->id;
            $this->message_sender = $fetched_message->message_creator;
            $this->message = $fetched_message->message;
            $this->message_date = $fetched_message->create_date;
            $this->is_reply = $fetched_message->is_reply;
            $this->reply_to = $fetched_message->reply_to;

            // Get forwarding information if available
            if(property_exists($fetched_message, 'is_forwarded')) {
                $this->is_forwarded = $fetched_message->is_forwarded;

                if($this->is_forwarded && property_exists($fetched_message, 'forwarded_from')) {
                    $this->forwarded_from = $fetched_message->forwarded_from;
                    $this->forwarded_by = $fetched_message->forwarded_by;
                    $this->forwarded_date = $fetched_message->forwarded_date;
                }
            }

            // Get file information if available
            if(property_exists($fetched_message, 'file_path') && $fetched_message->file_path) {
                $this->file_path = $fetched_message->file_path;
                $this->file_type = $fetched_message->file_type;
                $this->file_name = $fetched_message->file_name;

                // Get additional file properties if they exist
                if(property_exists($fetched_message, 'file_size')) {
                    $this->file_size = $fetched_message->file_size;
                }
                if(property_exists($fetched_message, 'file_mime_type')) {
                    $this->file_mime_type = $fetched_message->file_mime_type;
                }
            }

            return true;
        }

        return false;
    }

    public static function get_creator_by_id($message_id) {
        DB::getInstance()->query("SELECT message_creator FROM `message` WHERE `id` = ?", array($message_id));

        if(DB::getInstance()->count() > 0) {
            $fetched_message = DB::getInstance()->results()[0];
            return $fetched_message;
        }

        return false;
    }

    public static function get_message_obj($property, $value) {
        DB::getInstance()->query("SELECT * FROM `message` WHERE `$property` = ?", array($value));

        if(DB::getInstance()->count() > 0) {
            $fetched_message = DB::getInstance()->results()[0];
            return $fetched_message;
        }

        return false;
    }

    public function save_message() {
        return $this->add();
    }

    public function add() {
        /*
            When we add a message to message table we need also to insert a row to recipient table to specify the receiver
            of that message
        */

        // Check if we have file information and forwarding information to include
        if($this->file_path && $this->is_forwarded) {
            $this->db->query("INSERT INTO `message`
            (`message_creator`, `message`, `create_date`, `is_reply`, `reply_to`,
             `file_path`, `file_type`, `file_name`, `file_size`, `file_mime_type`,
             `is_forwarded`, `forwarded_from`, `forwarded_by`, `forwarded_date`)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)", array(
                $this->message_sender,
                $this->message,
                $this->message_date,
                $this->is_reply,
                $this->reply_to,
                $this->file_path,
                $this->file_type,
                $this->file_name,
                $this->file_size,
                $this->file_mime_type,
                $this->is_forwarded,
                $this->forwarded_from,
                $this->forwarded_by,
                $this->forwarded_date
            ));
        }
        // Check if we have file information to include
        else if($this->file_path) {
            $this->db->query("INSERT INTO `message`
            (`message_creator`, `message`, `create_date`, `is_reply`, `reply_to`,
             `file_path`, `file_type`, `file_name`, `file_size`, `file_mime_type`)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)", array(
                $this->message_sender,
                $this->message,
                $this->message_date,
                $this->is_reply,
                $this->reply_to,
                $this->file_path,
                $this->file_type,
                $this->file_name,
                $this->file_size,
                $this->file_mime_type
            ));
        }
        // Check if we have forwarding information to include
        else if($this->is_forwarded) {
            $this->db->query("INSERT INTO `message`
            (`message_creator`, `message`, `create_date`, `is_reply`, `reply_to`,
             `is_forwarded`, `forwarded_from`, `forwarded_by`, `forwarded_date`)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)", array(
                $this->message_sender,
                $this->message,
                $this->message_date,
                $this->is_reply,
                $this->reply_to,
                $this->is_forwarded,
                $this->forwarded_from,
                $this->forwarded_by,
                $this->forwarded_date
            ));
        }
        // Basic message without file or forwarding
        else {
            $this->db->query("INSERT INTO `message`
            (`message_creator`, `message`, `create_date`, `is_reply`, `reply_to`)
            VALUES (?, ?, ?, ?, ?)", array(
                $this->message_sender,
                $this->message,
                $this->message_date,
                $this->is_reply,
                $this->reply_to,
            ));
        }

        $message_row_inserted = $this->db->error();

        // GET LAST MESSAGE ID TO GIVE IT TO RECIPIENT TABLE
        $last_inserted_message_id = $this->db->pdo()->lastInsertId();

        /*
            Here notice that we need to check if the receiver user is subscribed to the channel, and If so then we pass the message
            to the channel, otherwise we normally store it in the database.
        */
        $this->db->query("INSERT INTO `channel`
        (`sender`, `receiver`, `group_recipient_id`, `message_id`)
        VALUES (?, ?, ?, ?)", array(
            $this->message_sender,
            $this->message_receiver,
            null,
            $last_inserted_message_id
        ));

        $channel_row_inserted = $this->db->error();

        $this->db->query("INSERT INTO `message_recipient`
        (`receiver_id`, `message_id`, `is_read`)
        VALUES (?, ?, ?)", array(
            $this->message_receiver,
            $last_inserted_message_id,
            $this->is_read
        ));

        $message_recipient_row_inserted = $this->db->error();

        return $this->db->error() == false ? $last_inserted_message_id : false;
    }

    public function update_property($property) {
        $this->db->query("UPDATE `message` SET $property=? WHERE id=?",
        array(
            $this->$property,
            $this->id
        ));

        return ($this->db->error()) ? false : true;
    }

    public function delete_sended_message() {
        /*
            This function now only deletes the message for the sender
            It removes the sender's record from message_recipient
            If no recipients are left, it deletes the message completely
        */

        // Get the sender ID
        $sender_id = $this->message_sender;

        // Delete the message from recipient table for the sender
        $this->db->query("DELETE FROM message_recipient WHERE message_id = ? AND receiver_id = ?", array(
            $this->id,
            $sender_id
        ));

        // Check if there are any recipients left for this message
        $this->db->query("SELECT COUNT(*) as recipient_count FROM message_recipient WHERE message_id = ?", array(
            $this->id
        ));

        $result = $this->db->first();

        // If no recipients left, delete the message itself
        if ($result && $result->recipient_count == 0) {
            $this->db->query("DELETE FROM message WHERE id = ?", array(
                $this->id
            ));
        }

        return ($this->db->error()) ? false : true;
    }

    public function delete_received_message() {
        /*
            In this case we just need to delete the message from recipient table because we want it to be there in message
            for the sender to see it. The message will be deleted just from the receiver of the message
        */

        $this->db->query("DELETE FROM message_recipient WHERE message_id = ?", array(
            $this->id
        ));

        // Check if there are any recipients left for this message
        $this->db->query("SELECT COUNT(*) as recipient_count FROM message_recipient WHERE message_id = ?", array(
            $this->id
        ));

        $result = $this->db->first();

        // If no recipients left, delete the message itself
        if ($result && $result->recipient_count == 0) {
            $this->db->query("DELETE FROM message WHERE id = ?", array(
                $this->id
            ));
        }

        return ($this->db->error()) ? false : true;
    }

    public static function dump_channel($sender, $receiver) {
        DB::getInstance()->query("DELETE FROM channel WHERE sender = ? AND receiver = ?", array($sender, $receiver));
    }

    public static function getMessages($sender, $receiver) {
        // Check if is_cleared column exists in message_recipient table
        $db = DB::getInstance();
        $db->query("SHOW COLUMNS FROM `message_recipient` LIKE 'is_cleared'");
        $column_exists = $db->count() > 0;

        // Use different query based on whether the column exists
        if ($column_exists) {
            $db->query("SELECT * FROM `message_recipient`
            INNER JOIN `message`
            ON message.id = message_recipient.message_id
            WHERE message_recipient.receiver_id = ? AND message.message_creator = ?
            AND (message_recipient.is_cleared = 0 OR message_recipient.is_cleared IS NULL)", array(
                $receiver,
                $sender
            ));
        } else {
            // Fallback query without is_cleared column
            $db->query("SELECT * FROM `message_recipient`
            INNER JOIN `message`
            ON message.id = message_recipient.message_id
            WHERE message_recipient.receiver_id = ? AND message.message_creator = ?", array(
                $receiver,
                $sender
            ));
        }

        return $db->results();
    }

    /**
     * Get all messages between two users that aren't cleared
     *
     * @param int $user_id The ID of the current user
     * @param int $other_user_id The ID of the other user
     * @return array Array of message objects
     */
    public static function getConversation($user_id, $other_user_id) {
        // Check if is_cleared column exists in message_recipient table
        $db = DB::getInstance();
        $db->query("SHOW COLUMNS FROM `message_recipient` LIKE 'is_cleared'");
        $column_exists = $db->count() > 0;

        // Use different query based on whether the column exists
        if ($column_exists) {
            $db->query("SELECT m.*, mr.is_read, mr.is_cleared, mr.cleared_date
            FROM `message` m
            INNER JOIN `message_recipient` mr ON m.id = mr.message_id
            WHERE
                ((m.message_creator = ? AND mr.receiver_id = ?)
                OR
                (m.message_creator = ? AND mr.receiver_id = ?))
                AND (mr.is_cleared = 0 OR mr.is_cleared IS NULL)
            ORDER BY m.create_date ASC", array(
                $user_id, $other_user_id,
                $other_user_id, $user_id
            ));
        } else {
            // Fallback query without is_cleared column
            $db->query("SELECT m.*, mr.is_read
            FROM `message` m
            INNER JOIN `message_recipient` mr ON m.id = mr.message_id
            WHERE
                ((m.message_creator = ? AND mr.receiver_id = ?)
                OR
                (m.message_creator = ? AND mr.receiver_id = ?))
            ORDER BY m.create_date ASC", array(
                $user_id, $other_user_id,
                $other_user_id, $user_id
            ));
        }

        return $db->results();
    }

    public function get_message_recipient_data() {
        DB::getInstance()->query("SELECT * FROM `message_recipient`
        WHERE message_recipient.message_id = ?", array(
            $this->id
        ));

        return DB::getInstance()->results()[0];
    }

    public function add_writing_message_notifier() {
        $this->db->query("INSERT INTO `writing_message_notifier`
        (`message_writer`, `message_waiter`)
        VALUES (?, ?)", array(
            $this->message_sender,
            $this->message_receiver,
        ));

        return $this->db->error() == false ? true : false;
    }

    public function delete_writing_message_notifier() {
        $this->db->query("DELETE FROM `writing_message_notifier` WHERE `message_writer` = ? AND `message_waiter` = ?"
        , array(
            $this->message_sender,
            $this->message_receiver,
        ));

        return $this->db->error() == false ? true : false;
    }

    public static function get_discussions($user_id) {
        DB::getInstance()->query("CALL sp_get_discussions(?)", array($user_id));

        return DB::getInstance()->results();
    }

    public function jsonSerialize()
    {
        $vars = get_object_vars($this);
        return $vars;
    }
}
