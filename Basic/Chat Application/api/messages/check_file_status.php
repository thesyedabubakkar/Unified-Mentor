<?php

require_once "../../vendor/autoload.php";
require_once "../../core/rest_init.php";
require_once "../../functions/sanitize_id.php";

use classes\DB;

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json");
header("Access-Control-Allow-Methods: GET");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

// Initialize database connection
$db = DB::getInstance();

// Get parameters
$message_id = isset($_GET['message_id']) ? sanitize_id($_GET['message_id']) : null;
$attachment_id = isset($_GET['attachment_id']) ? sanitize_id($_GET['attachment_id']) : null;
$transfer_id = isset($_GET['transfer_id']) ? sanitize_id($_GET['transfer_id']) : null;

// Validate parameters
if (!$message_id && !$attachment_id && !$transfer_id) {
    echo json_encode([
        'success' => false,
        'message' => 'Missing required parameters. Please provide message_id, attachment_id, or transfer_id.'
    ]);
    exit();
}

// Query based on provided parameters
if ($transfer_id) {
    // Get status by transfer ID
    $db->query("SELECT 
        ts.*, 
        a.file_name, 
        a.file_type, 
        a.file_size, 
        a.file_path, 
        a.file_status as attachment_status
        FROM `file_transfer_status` ts
        JOIN `message_attachments` a ON ts.attachment_id = a.id
        WHERE ts.id = ?", 
        array($transfer_id)
    );
} elseif ($attachment_id) {
    // Get status by attachment ID
    $db->query("SELECT 
        ts.*, 
        a.file_name, 
        a.file_type, 
        a.file_size, 
        a.file_path, 
        a.file_status as attachment_status
        FROM `file_transfer_status` ts
        JOIN `message_attachments` a ON ts.attachment_id = a.id
        WHERE a.id = ?
        ORDER BY ts.id DESC LIMIT 1", 
        array($attachment_id)
    );
} elseif ($message_id) {
    // Get all attachments for a message
    $db->query("SELECT 
        ts.*, 
        a.file_name, 
        a.file_type, 
        a.file_size, 
        a.file_path, 
        a.file_status as attachment_status,
        a.id as attachment_id
        FROM `message_attachments` a
        LEFT JOIN `file_transfer_status` ts ON a.id = ts.attachment_id
        WHERE a.message_id = ?
        ORDER BY a.id DESC", 
        array($message_id)
    );
}

if ($db->error()) {
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . json_encode($db->errorInfo())
    ]);
    exit();
}

$results = $db->results();

if (empty($results)) {
    echo json_encode([
        'success' => false,
        'message' => 'No file transfer records found with the provided parameters.'
    ]);
    exit();
}

// Format response
$response = [
    'success' => true,
    'data' => $results
];

// If checking a specific transfer, add download URL
if ($transfer_id || $attachment_id) {
    $file_path = $results[0]->file_path;
    $download_url = Config::get("root/path") . $file_path;
    $response['download_url'] = $download_url;
}

echo json_encode($response);
