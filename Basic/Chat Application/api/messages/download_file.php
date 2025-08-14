<?php
/**
 * File Download Handler
 * 
 * Handles file downloads for the chat system
 */

require_once "../../vendor/autoload.php";
require_once "../../core/rest_init.php";
require_once "../../functions/sanitize_text.php";

// Get file path from query string
$file_path = isset($_GET['file']) ? sanitize_text($_GET['file']) : '';
$file_name = isset($_GET['name']) ? sanitize_text($_GET['name']) : 'download';

// Validate file path
if (empty($file_path)) {
    header("HTTP/1.0 400 Bad Request");
    echo "Error: No file specified";
    exit();
}

// Check if file exists using multiple methods
$file_exists = false;
$actual_path = '';

// Method 1: Direct path
if (file_exists($file_path)) {
    $file_exists = true;
    $actual_path = $file_path;
    error_log("File exists at direct path: " . $file_path);
}
// Method 2: With document root
else {
    $document_root = $_SERVER['DOCUMENT_ROOT'];
    $project_name = is_array(\classes\Config::get("root/project_name")) ? "CHAT" : \classes\Config::get("root/project_name");
    
    // Try with project name
    $server_path = $document_root . '/' . $project_name . '/' . $file_path;
    if (file_exists($server_path)) {
        $file_exists = true;
        $actual_path = $server_path;
        error_log("File exists at server path: " . $server_path);
    }
    // Try without project name
    else {
        $alt_path = $document_root . '/' . $file_path;
        if (file_exists($alt_path)) {
            $file_exists = true;
            $actual_path = $alt_path;
            error_log("File exists at alternate path: " . $alt_path);
        }
        // Try with uploads prefix
        else {
            $uploads_path = $document_root . '/uploads/' . basename($file_path);
            if (file_exists($uploads_path)) {
                $file_exists = true;
                $actual_path = $uploads_path;
                error_log("File exists at uploads path: " . $uploads_path);
            }
            else {
                error_log("File not found at any path: " . $file_path);
            }
        }
    }
}

// If file doesn't exist, return error
if (!$file_exists) {
    header("HTTP/1.0 404 Not Found");
    echo "Error: File not found";
    exit();
}

// Get file information
$file_size = filesize($actual_path);
$mime_type = mime_content_type($actual_path);

// Set headers for download
header("Content-Type: " . $mime_type);
header("Content-Disposition: attachment; filename=\"" . $file_name . "\"");
header("Content-Length: " . $file_size);
header("Cache-Control: no-cache, must-revalidate");
header("Expires: 0");
header("Pragma: public");

// Output file content
readfile($actual_path);
exit();
?>
