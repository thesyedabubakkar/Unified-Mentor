<?php

require_once "vendor/autoload.php";
require_once "core/init.php";
require_once "functions/user_image_helpers.php";

use classes\{DB, Config, Validation, Common, Session, Token, Hash, Redirect, Cookie};
use models\{User};

// Only allow access if logged in
if(!$user->getPropertyValue("isLoggedIn")) {
    Redirect::to("login/login.php");
}

// Get the current user's debug info
$current_user_debug = debug_user_image_paths($user);

// Get all users from the database
$db = DB::getInstance();
$db->query("SELECT * FROM user_info LIMIT 10");
$all_users = $db->results();

// Debug info for all users
$all_users_debug = [];
foreach($all_users as $db_user) {
    $temp_user = new User();
    $temp_user->fetchUser("id", $db_user->id);
    $all_users_debug[] = debug_user_image_paths($temp_user);
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Image Path Debug</title>
    <link rel='shortcut icon' type='image/x-icon' href='public/assets/images/favicons/favicon.ico' />
    <link rel="stylesheet" href="public/css/global.css">
    <style>
        .debug-container {
            max-width: 1200px;
            margin: 20px auto;
            padding: 20px;
            background-color: #f5f5f5;
            border-radius: 8px;
        }
        .debug-section {
            margin-bottom: 30px;
            padding: 15px;
            background-color: white;
            border-radius: 5px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        h1, h2 {
            color: #333;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }
        th, td {
            padding: 8px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }
        th {
            background-color: #f2f2f2;
        }
        .success {
            color: green;
        }
        .error {
            color: red;
        }
        .image-preview {
            max-width: 100px;
            max-height: 100px;
            margin-top: 5px;
        }
    </style>
</head>
<body>
    <?php include_once "page_parts/basic/header.php"; ?>
    <main>
        <div class="debug-container">
            <h1>Image Path Debug Information</h1>

            <div class="debug-section">
                <h2>Current User (<?php echo $current_user_debug['username']; ?>)</h2>
                <table>
                    <tr>
                        <th>Property</th>
                        <th>Value</th>
                    </tr>
                    <tr>
                        <td>Document Root</td>
                        <td><?php echo $current_user_debug['document_root']; ?></td>
                    </tr>
                    <tr>
                        <td>Picture Path in DB</td>
                        <td><?php echo $current_user_debug['picture_path_in_db'] ?: 'Empty'; ?></td>
                    </tr>
                    <tr>
                        <td>Cover Path in DB</td>
                        <td><?php echo $current_user_debug['cover_path_in_db'] ?: 'Empty'; ?></td>
                    </tr>
                    <tr>
                        <td>Full Picture Path (with root URL)</td>
                        <td><?php echo $current_user_debug['full_picture_path'] ?: 'Empty'; ?></td>
                    </tr>
                    <tr>
                        <td>Full Cover Path (with root URL)</td>
                        <td><?php echo $current_user_debug['full_cover_path'] ?: 'Empty'; ?></td>
                    </tr>
                    <tr>
                        <td>Server Picture Path 1</td>
                        <td><?php echo $current_user_debug['server_picture_path_1'] ?: 'Empty'; ?></td>
                    </tr>
                    <tr>
                        <td>Server Picture Path 2</td>
                        <td><?php echo $current_user_debug['server_picture_path_2'] ?: 'Empty'; ?></td>
                    </tr>
                    <tr>
                        <td>Server Cover Path 1</td>
                        <td><?php echo $current_user_debug['server_cover_path_1'] ?: 'Empty'; ?></td>
                    </tr>
                    <tr>
                        <td>Server Cover Path 2</td>
                        <td><?php echo $current_user_debug['server_cover_path_2'] ?: 'Empty'; ?></td>
                    </tr>
                    <tr>
                        <td>Picture Exists (Method 1)</td>
                        <td class="<?php echo $current_user_debug['picture_exists_method1'] ? 'success' : 'error'; ?>">
                            <?php echo $current_user_debug['picture_exists_method1'] ? 'Yes' : 'No'; ?>
                        </td>
                    </tr>
                    <tr>
                        <td>Picture Exists (Method 2)</td>
                        <td class="<?php echo $current_user_debug['picture_exists_method2'] ? 'success' : 'error'; ?>">
                            <?php echo $current_user_debug['picture_exists_method2'] ? 'Yes' : 'No'; ?>
                        </td>
                    </tr>
                    <tr>
                        <td>Cover Exists (Method 1)</td>
                        <td class="<?php echo $current_user_debug['cover_exists_method1'] ? 'success' : 'error'; ?>">
                            <?php echo $current_user_debug['cover_exists_method1'] ? 'Yes' : 'No'; ?>
                        </td>
                    </tr>
                    <tr>
                        <td>Cover Exists (Method 2)</td>
                        <td class="<?php echo $current_user_debug['cover_exists_method2'] ? 'success' : 'error'; ?>">
                            <?php echo $current_user_debug['cover_exists_method2'] ? 'Yes' : 'No'; ?>
                        </td>
                    </tr>
                    <tr>
                        <td>Final Picture Path</td>
                        <td><?php echo $current_user_debug['picture_final']; ?></td>
                    </tr>
                    <tr>
                        <td>Final Cover Path</td>
                        <td><?php echo $current_user_debug['cover_final']; ?></td>
                    </tr>
                    <tr>
                        <td>Picture Preview</td>
                        <td>
                            <img src="<?php echo get_user_avatar_from_object($user); ?>" class="image-preview" alt="Profile Picture">
                        </td>
                    </tr>
                    <tr>
                        <td>Cover Preview</td>
                        <td>
                            <img src="<?php echo get_user_cover_from_object($user); ?>" class="image-preview" alt="Cover Photo">
                        </td>
                    </tr>
                </table>
            </div>

            <div class="debug-section">
                <h2>All Users (First 10)</h2>
                <table>
                    <tr>
                        <th>Username</th>
                        <th>Picture Path</th>
                        <th>Picture Status</th>
                        <th>Cover Path</th>
                        <th>Cover Status</th>
                        <th>Actions</th>
                        <th>Preview</th>
                    </tr>
                    <?php foreach($all_users_debug as $debug_info): ?>
                    <tr>
                        <td><?php echo $debug_info['username']; ?></td>
                        <td><?php echo $debug_info['picture_path_in_db'] ?: 'Empty'; ?></td>
                        <td>
                            Method 1: <span class="<?php echo $debug_info['picture_exists_method1'] ? 'success' : 'error'; ?>">
                                <?php echo $debug_info['picture_exists_method1'] ? 'Yes' : 'No'; ?>
                            </span><br>
                            Method 2: <span class="<?php echo $debug_info['picture_exists_method2'] ? 'success' : 'error'; ?>">
                                <?php echo $debug_info['picture_exists_method2'] ? 'Yes' : 'No'; ?>
                            </span>
                        </td>
                        <td><?php echo $debug_info['cover_path_in_db'] ?: 'Empty'; ?></td>
                        <td>
                            Method 1: <span class="<?php echo $debug_info['cover_exists_method1'] ? 'success' : 'error'; ?>">
                                <?php echo $debug_info['cover_exists_method1'] ? 'Yes' : 'No'; ?>
                            </span><br>
                            Method 2: <span class="<?php echo $debug_info['cover_exists_method2'] ? 'success' : 'error'; ?>">
                                <?php echo $debug_info['cover_exists_method2'] ? 'Yes' : 'No'; ?>
                            </span>
                        </td>
                        <td>
                            <a href="fix_user_directories.php" class="button-style-1" style="padding: 5px; font-size: 12px;">Fix Directories</a>
                        </td>
                        <td>
                            <?php
                                $temp_user = new User();
                                $temp_user->fetchUser("username", $debug_info['username']);
                            ?>
                            <img src="<?php echo get_user_avatar_from_object($temp_user); ?>" class="image-preview" alt="Profile Picture">
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </table>
            </div>
        </div>
    </main>
</body>
</html>
