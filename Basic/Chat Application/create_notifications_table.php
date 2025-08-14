<?php

require_once "vendor/autoload.php";
require_once "core/init.php";

use classes\DB;

// Create the notifications table
$query = "
CREATE TABLE IF NOT EXISTS `notifications` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `from_user_id` int(11) DEFAULT NULL,
  `type` varchar(50) NOT NULL,
  `content` text DEFAULT NULL,
  `link` varchar(255) DEFAULT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `from_user_id` (`from_user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
";

$db = DB::getInstance();
$db->query($query);

if ($db->error()) {
    echo "Error creating notifications table: " . $db->error();
} else {
    echo "Notifications table created successfully!";
}
