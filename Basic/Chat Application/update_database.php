<?php
/**
 * Database Update Script
 * 
 * This script updates the database schema to support message forwarding and chat clearing
 */

require_once "vendor/autoload.php";
require_once "core/init.php";

use classes\DB;

// Initialize database connection
$db = DB::getInstance();

// Function to check if a column exists in a table
function column_exists($db, $table, $column) {
    $db->query("SHOW COLUMNS FROM `$table` LIKE '$column'");
    return $db->count() > 0;
}

// Function to add a column if it doesn't exist
function add_column_if_not_exists($db, $table, $column, $definition) {
    if (!column_exists($db, $table, $column)) {
        $db->query("ALTER TABLE `$table` ADD COLUMN `$column` $definition");
        return !$db->error();
    }
    return true;
}

// Function to create an index if it doesn't exist
function add_index_if_not_exists($db, $table, $index_name, $columns) {
    $db->query("SHOW INDEX FROM `$table` WHERE Key_name = '$index_name'");
    if ($db->count() == 0) {
        $db->query("CREATE INDEX `$index_name` ON `$table` ($columns)");
        return !$db->error();
    }
    return true;
}

// Update message table for forwarding
$message_updates = [
    ['forwarded_from', 'INT NULL COMMENT "ID of the original message this was forwarded from"'],
    ['forwarded_by', 'INT NULL COMMENT "ID of the user who forwarded the message"'],
    ['forwarded_date', 'DATETIME NULL COMMENT "Date when the message was forwarded"'],
    ['is_forwarded', 'TINYINT(1) NOT NULL DEFAULT 0 COMMENT "Flag indicating if the message is forwarded"']
];

$message_success = true;
foreach ($message_updates as $update) {
    $result = add_column_if_not_exists($db, 'message', $update[0], $update[1]);
    $message_success = $message_success && $result;
}

// Update message_recipient table for chat clearing
$recipient_updates = [
    ['is_cleared', 'TINYINT(1) NOT NULL DEFAULT 0 COMMENT "Flag indicating if the chat is cleared for this recipient"'],
    ['cleared_date', 'DATETIME NULL COMMENT "Date when the chat was cleared"']
];

$recipient_success = true;
foreach ($recipient_updates as $update) {
    $result = add_column_if_not_exists($db, 'message_recipient', $update[0], $update[1]);
    $recipient_success = $recipient_success && $result;
}

// Create indexes
$index_success = true;
$index_success = $index_success && add_index_if_not_exists($db, 'message', 'idx_message_forwarded', 'is_forwarded, forwarded_from');
$index_success = $index_success && add_index_if_not_exists($db, 'message_recipient', 'idx_message_cleared', 'receiver_id, is_cleared');

// Output results
echo "<h1>Database Update Results</h1>";

echo "<h2>Message Table Updates</h2>";
if ($message_success) {
    echo "<p style='color: green;'>✓ Message table updated successfully</p>";
} else {
    echo "<p style='color: red;'>✗ Some message table updates failed</p>";
}

echo "<h2>Message Recipient Table Updates</h2>";
if ($recipient_success) {
    echo "<p style='color: green;'>✓ Message recipient table updated successfully</p>";
} else {
    echo "<p style='color: red;'>✗ Some message recipient table updates failed</p>";
}

echo "<h2>Index Creation</h2>";
if ($index_success) {
    echo "<p style='color: green;'>✓ Indexes created successfully</p>";
} else {
    echo "<p style='color: red;'>✗ Some index creation failed</p>";
}

echo "<h2>Overall Status</h2>";
if ($message_success && $recipient_success && $index_success) {
    echo "<p style='color: green;'>✓ Database updated successfully</p>";
    echo "<p>You can now use the message forwarding and chat clearing features.</p>";
} else {
    echo "<p style='color: red;'>✗ Database update incomplete</p>";
    echo "<p>Some updates failed. Please check your database configuration and try again.</p>";
}

echo "<p><a href='index.php'>Return to Chat</a></p>";
?>
