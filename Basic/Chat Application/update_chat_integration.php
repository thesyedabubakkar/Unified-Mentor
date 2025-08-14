<?php
/**
 * This script updates the necessary files to integrate real-time file sharing
 * Run this script once to update the required files
 */

// Define the files to update
$files = [
    // Update index.php to include new CSS and JS files
    [
        'path' => 'index.php',
        'search' => '<link rel="stylesheet" href="public/css/message-files.css">',
        'replace' => '<link rel="stylesheet" href="public/css/message-files.css">
    <link rel="stylesheet" href="public/css/realtime-file-sharing.css">'
    ],
    [
        'path' => 'index.php',
        'search' => '<script src="public/javascript/chat-files.js"></script>',
        'replace' => '<script src="public/javascript/chat-files.js"></script>
    <script src="public/javascript/realtime-file-sharing.js"></script>'
    ],
    
    // Update chat.js to use the new real-time file upload function
    [
        'path' => 'public/javascript/chat.js',
        'search' => 'function send_message(sender, receiver, message) {',
        'replace' => 'function send_message(sender, receiver, message) {
    // If there's a file to upload, use the real-time file upload function
    if (currentFile) {
        uploadFileWithRealTimeTracking(sender, receiver, message);
        return false;
    }'
    ],
    
    // Update chat-files.js to override the uploadFileAndSendMessage function
    [
        'path' => 'public/javascript/chat-files.js',
        'search' => 'function uploadFileAndSendMessage(sender, receiver, message) {',
        'replace' => '// This function is replaced by uploadFileWithRealTimeTracking in realtime-file-sharing.js
function uploadFileAndSendMessage(sender, receiver, message) {
    // Use the new real-time function instead
    return uploadFileWithRealTimeTracking(sender, receiver, message);'
    ]
];

// Function to update a file
function updateFile($path, $search, $replace) {
    // Read the file content
    $content = file_get_contents($path);
    
    // Check if the search string exists
    if (strpos($content, $search) !== false) {
        // Replace the content
        $content = str_replace($search, $replace, $content);
        
        // Write the updated content back to the file
        file_put_contents($path, $content);
        
        echo "Updated file: $path\n";
        return true;
    } else {
        echo "Search string not found in file: $path\n";
        return false;
    }
}

// Update each file
foreach ($files as $file) {
    updateFile($file['path'], $file['search'], $file['replace']);
}

echo "Integration complete!\n";
echo "Please run the database/file_sharing_update.sql script to update your database schema.\n";
