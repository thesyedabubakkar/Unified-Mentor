<?php
/**
 * Integration script for file upload functionality
 * 
 * This script adds the necessary CSS and JavaScript files to the index.php file
 */

// Define the files to update
$files = [
    // Update index.php to include new CSS and JS files
    [
        'path' => 'index.php',
        'search' => '<link rel="stylesheet" href="public/css/message-files.css">',
        'replace' => '<link rel="stylesheet" href="public/css/message-files.css">
    <link rel="stylesheet" href="public/css/file-upload.css">'
    ],
    [
        'path' => 'index.php',
        'search' => '<script src="public/javascript/chat.js"></script>',
        'replace' => '<script src="public/javascript/chat.js"></script>
    <script src="public/javascript/realtime-file-upload.js"></script>'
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

echo "\nIntegration complete!\n";
echo "Please run the following SQL script to update your database schema:\n";
echo "mysql -u your_username -p your_database < database/file_upload_update.sql\n";
echo "\nThe file upload system is now ready to use!\n";
?>
