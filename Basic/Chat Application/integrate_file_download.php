<?php
/**
 * Integration script for file download functionality
 * 
 * This script adds the necessary JavaScript files to the index.php file
 */

// Define the files to update
$files = [
    // Update index.php to include new JS file
    [
        'path' => 'index.php',
        'search' => '<script src="public/javascript/chat.js"></script>',
        'replace' => '<script src="public/javascript/chat.js"></script>
    <script src="public/javascript/file-download.js"></script>'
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
echo "The file download system is now ready to use!\n";
?>
