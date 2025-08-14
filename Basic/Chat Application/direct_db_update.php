<?php
/**
 * Direct Database Update Script
 * 
 * This script directly executes SQL to update the database schema
 */

require_once "vendor/autoload.php";
require_once "core/init.php";

use classes\DB;

// Initialize database connection
$db = DB::getInstance();

// Direct SQL to add columns to message table
$db->query("
    ALTER TABLE `message` 
    ADD COLUMN IF NOT EXISTS `forwarded_from` INT NULL COMMENT 'ID of the original message this was forwarded from',
    ADD COLUMN IF NOT EXISTS `forwarded_by` INT NULL COMMENT 'ID of the user who forwarded the message',
    ADD COLUMN IF NOT EXISTS `forwarded_date` DATETIME NULL COMMENT 'Date when the message was forwarded',
    ADD COLUMN IF NOT EXISTS `is_forwarded` TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Flag indicating if the message is forwarded'
");

$message_table_updated = !$db->error();

// Direct SQL to add columns to message_recipient table
$db->query("
    ALTER TABLE `message_recipient` 
    ADD COLUMN IF NOT EXISTS `is_cleared` TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Flag indicating if the chat is cleared for this recipient',
    ADD COLUMN IF NOT EXISTS `cleared_date` DATETIME NULL COMMENT 'Date when the chat was cleared'
");

$recipient_table_updated = !$db->error();

// Create indexes
$db->query("
    CREATE INDEX IF NOT EXISTS `idx_message_forwarded` ON `message` (`is_forwarded`, `forwarded_from`)
");

$index1_created = !$db->error();

$db->query("
    CREATE INDEX IF NOT EXISTS `idx_message_cleared` ON `message_recipient` (`receiver_id`, `is_cleared`)
");

$index2_created = !$db->error();

// Output results
echo "<h1>Database Update Results</h1>";

echo "<h2>Message Table Updates</h2>";
if ($message_table_updated) {
    echo "<p style='color: green;'>✓ Message table updated successfully</p>";
} else {
    echo "<p style='color: red;'>✗ Message table update failed</p>";
    echo "<p>Error: " . json_encode($db->errorInfo()) . "</p>";
}

echo "<h2>Message Recipient Table Updates</h2>";
if ($recipient_table_updated) {
    echo "<p style='color: green;'>✓ Message recipient table updated successfully</p>";
} else {
    echo "<p style='color: red;'>✗ Message recipient table update failed</p>";
    echo "<p>Error: " . json_encode($db->errorInfo()) . "</p>";
}

echo "<h2>Index Creation</h2>";
if ($index1_created && $index2_created) {
    echo "<p style='color: green;'>✓ Indexes created successfully</p>";
} else {
    echo "<p style='color: red;'>✗ Some index creation failed</p>";
    echo "<p>Error: " . json_encode($db->errorInfo()) . "</p>";
}

echo "<h2>Overall Status</h2>";
if ($message_table_updated && $recipient_table_updated && $index1_created && $index2_created) {
    echo "<p style='color: green;'>✓ Database updated successfully</p>";
    echo "<p>You can now use the message forwarding and chat clearing features.</p>";
} else {
    echo "<p style='color: red;'>✗ Database update incomplete</p>";
    echo "<p>Some updates failed. Please check your database configuration and try again.</p>";
}

echo "<p><a href='chat.php'>Return to Chat</a></p>";
?>
