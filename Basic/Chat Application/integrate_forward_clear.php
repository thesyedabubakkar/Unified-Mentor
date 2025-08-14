<?php
/**
 * Integration script for message forwarding and chat clearing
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
    <link rel="stylesheet" href="public/css/message-forward-clear.css">'
    ],
    [
        'path' => 'index.php',
        'search' => '<script src="public/javascript/chat.js"></script>',
        'replace' => '<script src="public/javascript/chat.js"></script>
    <script src="public/javascript/message-forward.js"></script>
    <script src="public/javascript/chat-clear.js"></script>'
    ],
    // Add Font Awesome for icons if not already included
    [
        'path' => 'index.php',
        'search' => '</head>',
        'replace' => '    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
</head>'
    ]
];

// Function to update a file
function updateFile($path, $search, $replace) {
    // Read the file content
    $content = file_get_contents($path);

    // Check if the search string exists
    if (strpos($content, $search) !== false) {
        // Check if the replacement already exists
        if (strpos($content, $replace) !== false) {
            echo "File already contains the replacement: $path\n";
            return false;
        }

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
echo "Please update your database schema using one of these methods:\n";
echo "1. Run the PHP update script (recommended):\n";
echo "   Open http://your-server/chat/update_database.php in your browser\n\n";
echo "2. Or run the SQL script directly:\n";
echo "   mysql -u your_username -p your_database < database/chat_forward_clear_update.sql\n\n";
echo "The message forwarding and chat clearing system will be ready to use after updating the database!\n";
?>
