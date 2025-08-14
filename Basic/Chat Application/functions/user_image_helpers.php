<?php

/**
 * Helper functions for handling user profile images
 */

/**
 * Get the full path to a user's profile picture with proper fallback to default image
 *
 * @param string|null $picture_path The picture path from the database
 * @param string $default_image Path to the default image if user has no profile picture
 * @return string The full path to the user's profile picture or default image
 */
function get_user_avatar_path($picture_path, $default_image = "public/assets/images/logos/logo512.png") {
    global $root;

    // Debug log to track what's happening
    error_log("get_user_avatar_path called with picture_path: " . $picture_path);

    // If picture path is empty, return default image
    if (empty($picture_path)) {
        error_log("Picture path is empty, returning default image: " . $root . $default_image);
        return $root . $default_image;
    }

    // Check if the path is already a full URL (starts with http)
    if (strpos($picture_path, 'http') === 0) {
        error_log("Picture path is already a full URL: " . $picture_path);
        return $picture_path;
    }

    // Check if the path already includes the root URL
    if (strpos($picture_path, $root) === 0) {
        $server_path = str_replace($root, '', $picture_path);
    } else {
        $server_path = $picture_path;
    }

    error_log("Server path after processing: " . $server_path);

    // Try different ways to check if the file exists
    $file_exists = false;
    $file_path_used = "";

    // Method 1: Direct file_exists check
    if (file_exists($server_path)) {
        $file_exists = true;
        $file_path_used = $server_path;
        error_log("File exists using direct path: " . $server_path);
    }
    // Method 2: Check with document root
    else {
        $document_root = $_SERVER['DOCUMENT_ROOT'];
        $full_server_path = $document_root . '/' . ltrim($server_path, '/');
        if (file_exists($full_server_path)) {
            $file_exists = true;
            $file_path_used = $server_path;
            error_log("File exists using document root path: " . $full_server_path);
        }
        // Method 3: Try with CHAT prefix
        else {
            $chat_path = 'CHAT/' . ltrim($server_path, '/');
            $full_chat_path = $document_root . '/' . $chat_path;
            if (file_exists($full_chat_path)) {
                $file_exists = true;
                $file_path_used = $server_path;
                error_log("File exists using CHAT prefix path: " . $full_chat_path);
            }
        }
    }

    // If the file doesn't exist, return default image
    if (!$file_exists) {
        error_log("File does not exist, returning default image: " . $root . $default_image);
        return $root . $default_image;
    }

    // Return the full path with root
    error_log("Returning full path: " . $root . $server_path);
    return $root . $server_path;
}

/**
 * Get the full path to a user's cover photo with proper fallback
 *
 * @param string|null $cover_path The cover path from the database
 * @param string $default_cover Path to the default cover if user has no cover photo
 * @return string The full path to the user's cover photo or default cover
 */
function get_user_cover_path($cover_path, $default_cover = "public/assets/images/default-cover.jpg") {
    global $root;

    // Debug log to track what's happening
    error_log("get_user_cover_path called with cover_path: " . $cover_path);

    // If cover path is empty, return default cover
    if (empty($cover_path)) {
        error_log("Cover path is empty, returning default cover: " . $root . $default_cover);
        return $root . $default_cover;
    }

    // Check if the path is already a full URL (starts with http)
    if (strpos($cover_path, 'http') === 0) {
        error_log("Cover path is already a full URL: " . $cover_path);
        return $cover_path;
    }

    // Check if the path already includes the root URL
    if (strpos($cover_path, $root) === 0) {
        $server_path = str_replace($root, '', $cover_path);
    } else {
        $server_path = $cover_path;
    }

    error_log("Server path after processing: " . $server_path);

    // Try different ways to check if the file exists
    $file_exists = false;
    $file_path_used = "";

    // Method 1: Direct file_exists check
    if (file_exists($server_path)) {
        $file_exists = true;
        $file_path_used = $server_path;
        error_log("File exists using direct path: " . $server_path);
    }
    // Method 2: Check with document root
    else {
        $document_root = $_SERVER['DOCUMENT_ROOT'];
        $full_server_path = $document_root . '/' . ltrim($server_path, '/');
        if (file_exists($full_server_path)) {
            $file_exists = true;
            $file_path_used = $server_path;
            error_log("File exists using document root path: " . $full_server_path);
        }
        // Method 3: Try with CHAT prefix
        else {
            $chat_path = 'CHAT/' . ltrim($server_path, '/');
            $full_chat_path = $document_root . '/' . $chat_path;
            if (file_exists($full_chat_path)) {
                $file_exists = true;
                $file_path_used = $server_path;
                error_log("File exists using CHAT prefix path: " . $full_chat_path);
            }
        }
    }

    // If the file doesn't exist, return default cover
    if (!$file_exists) {
        error_log("File does not exist, returning default cover: " . $root . $default_cover);
        return $root . $default_cover;
    }

    // Return the full path with root
    error_log("Returning full path: " . $root . $server_path);
    return $root . $server_path;
}

/**
 * Get the user's profile picture path directly from a User object
 *
 * @param object $user User object
 * @param string $default_image Path to the default image if user has no profile picture
 * @return string The full path to the user's profile picture or default image
 */
function get_user_avatar_from_object($user, $default_image = "public/assets/images/logos/logo512.png") {
    return get_user_avatar_path($user->getPropertyValue("picture"), $default_image);
}

/**
 * Get the user's profile picture URL directly without checking if the file exists
 * This is useful for chat messages where we want to display the profile picture even if it doesn't exist
 *
 * @param object $user User object
 * @param string $default_image Path to the default image if user has no profile picture
 * @return string The URL to the user's profile picture or default image
 */
function get_user_avatar_url($user, $default_image = "public/assets/images/logos/logo512.png") {
    global $root;

    $picture_path = $user->getPropertyValue("picture");

    // If picture path is empty, return default image
    if (empty($picture_path)) {
        return $root . $default_image;
    }

    // Check if the path is already a full URL (starts with http)
    if (strpos($picture_path, 'http') === 0) {
        return $picture_path;
    }

    // Return the full path with root
    return $root . $picture_path;
}

/**
 * Debug function to check image paths
 *
 * @param object $user User object
 * @return array Debug information about the user's image paths
 */
function debug_user_image_paths($user) {
    global $root;

    $picture_path = $user->getPropertyValue("picture");
    $cover_path = $user->getPropertyValue("cover");

    $full_picture_path = empty($picture_path) ? "" : $root . $picture_path;
    $full_cover_path = empty($cover_path) ? "" : $root . $cover_path;

    $document_root = $_SERVER['DOCUMENT_ROOT'];

    // Method 1: Direct path
    $picture_server_path_1 = empty($picture_path) ? "" : $picture_path;
    $cover_server_path_1 = empty($cover_path) ? "" : $cover_path;
    $picture_exists_1 = empty($picture_path) ? false : file_exists($picture_server_path_1);
    $cover_exists_1 = empty($cover_path) ? false : file_exists($cover_server_path_1);

    // Method 2: With document root
    $picture_server_path_2 = empty($picture_path) ? "" : $document_root . '/' . ltrim($picture_path, '/');
    $cover_server_path_2 = empty($cover_path) ? "" : $document_root . '/' . ltrim($cover_path, '/');
    $picture_exists_2 = empty($picture_path) ? false : file_exists($picture_server_path_2);
    $cover_exists_2 = empty($cover_path) ? false : file_exists($cover_server_path_2);

    // Final result using our helper functions
    $picture_final = get_user_avatar_from_object($user);
    $cover_final = get_user_cover_from_object($user);

    return [
        'username' => $user->getPropertyValue("username"),
        'picture_path_in_db' => $picture_path,
        'cover_path_in_db' => $cover_path,
        'full_picture_path' => $full_picture_path,
        'full_cover_path' => $full_cover_path,
        'picture_exists_method1' => $picture_exists_1,
        'cover_exists_method1' => $cover_exists_1,
        'picture_exists_method2' => $picture_exists_2,
        'cover_exists_method2' => $cover_exists_2,
        'server_picture_path_1' => $picture_server_path_1,
        'server_picture_path_2' => $picture_server_path_2,
        'server_cover_path_1' => $cover_server_path_1,
        'server_cover_path_2' => $cover_server_path_2,
        'picture_final' => $picture_final,
        'cover_final' => $cover_final,
        'document_root' => $document_root
    ];
}

/**
 * Get the user's cover photo path directly from a User object
 *
 * @param object $user User object
 * @param string $default_cover Path to the default cover if user has no cover photo
 * @return string The full path to the user's cover photo or default cover
 */
function get_user_cover_from_object($user, $default_cover = "public/assets/images/default-cover.jpg") {
    return get_user_cover_path($user->getPropertyValue("cover"), $default_cover);
}

/**
 * Ensure that the user's upload directories exist
 *
 * @param string $username The username of the user
 * @return bool True if directories exist or were created successfully
 */
function ensure_user_upload_directories($username) {
    // Check if we're in the Login directory or the main directory
    $is_login_dir = basename(getcwd()) === 'Login';

    // Set the base directory path accordingly
    $base_dir = $is_login_dir ? '../data/users/' . $username . '/' : 'data/users/' . $username . '/';

    $dirs = [
        $base_dir,
        $base_dir . 'posts/',
        $base_dir . 'media/',
        $base_dir . 'media/pictures/',
        $base_dir . 'media/covers/'
    ];

    foreach ($dirs as $dir) {
        if (!file_exists($dir)) {
            if (!mkdir($dir, 0777, true)) {
                return false;
            }
        }
    }

    return true;
}

/**
 * Handle user profile image upload
 *
 * @param object $user User object
 * @param array $file_data The $_FILES array element for the uploaded file
 * @param string $image_type The type of image ('picture' or 'cover')
 * @return string|bool The new image path if successful, false if failed
 */
function handle_user_image_upload($user, $file_data, $image_type = 'picture') {
    // Check if file is uploaded
    if (empty($file_data['name']) || !file_exists($file_data['tmp_name']) || !is_uploaded_file($file_data['tmp_name'])) {
        error_log("File not uploaded properly: " . json_encode($file_data));
        return false;
    }

    // Get username and determine directory
    $username = $user->getPropertyValue("username");
    error_log("Handling image upload for user: " . $username);

    // Ensure user directories exist
    ensure_user_upload_directories($username);

    // Set directory based on image type
    if ($image_type == 'picture') {
        $dir = 'data/users/' . $username . "/media/pictures/";
    } else {
        $dir = 'data/users/' . $username . "/media/covers/";
    }

    // Generate a unique filename with date information
    $date_prefix = date('Ymd_His_');
    $generatedName = $date_prefix . \classes\Hash::unique();
    $generatedName = htmlspecialchars($generatedName);

    // Get file extension
    $file = $file_data["name"];
    $original_extension = (false === $pos = strrpos($file, '.')) ? '' : substr($file, $pos);

    // Create target file path
    $targetFile = $dir . $generatedName . $original_extension;

    // Debug the upload attempt
    error_log("Attempting to upload file to: " . $targetFile);

    // Check if directory exists and is writable
    if (!is_dir(dirname($targetFile))) {
        error_log("Directory does not exist: " . dirname($targetFile));
        mkdir(dirname($targetFile), 0777, true);
    }

    if (!is_writable(dirname($targetFile))) {
        error_log("Directory is not writable: " . dirname($targetFile));
        chmod(dirname($targetFile), 0777);
    }

    // Move uploaded file
    $result = move_uploaded_file($file_data["tmp_name"], $targetFile);

    // Debug the upload result
    debug_image_upload($file_data, $targetFile, $result);

    if ($result) {
        // Update user property
        $user->setPropertyValue($image_type, $targetFile);
        error_log("User property '$image_type' set to: " . $targetFile);

        // Return the new path
        return $targetFile;
    } else {
        error_log("Failed to move uploaded file from " . $file_data["tmp_name"] . " to " . $targetFile);
    }

    return false;
}

/**
 * Get image preview URL for JavaScript preview before upload
 *
 * @param string $image_path The path to the image
 * @return string The URL to the image
 */
function get_image_preview_url($image_path) {
    global $root;

    // If the path is already a full URL, return it
    if (strpos($image_path, 'http') === 0) {
        return $image_path;
    }

    // If the path already includes the root, return it
    if (strpos($image_path, $root) === 0) {
        return $image_path;
    }

    // Otherwise, prepend the root
    return $root . $image_path;
}

/**
 * Debug function to log image upload information
 *
 * @param array $file_data The $_FILES array element
 * @param string $target_path The target path for the file
 * @param string $result The result of the upload operation
 * @return void
 */
function debug_image_upload($file_data, $target_path, $result) {
    $log_message = "Image upload debug:\n";
    $log_message .= "File name: " . $file_data['name'] . "\n";
    $log_message .= "File size: " . $file_data['size'] . "\n";
    $log_message .= "File type: " . $file_data['type'] . "\n";
    $log_message .= "Temp path: " . $file_data['tmp_name'] . "\n";
    $log_message .= "Target path: " . $target_path . "\n";
    $log_message .= "Result: " . ($result ? "Success" : "Failure") . "\n";

    if (!$result) {
        $log_message .= "Error: " . error_get_last()['message'] . "\n";
    }

    error_log($log_message);
}