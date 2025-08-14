<?php

require_once "vendor/autoload.php";
require_once "core/init.php";
require_once "functions/user_image_helpers.php";

use classes\{DB, Config, Validation, Common, Session, Token, Hash, Redirect, Cookie};
use models\{User};

// Only allow access if logged in as admin
if(!$user->getPropertyValue("isLoggedIn") || $user->getPropertyValue("user_type") != 0) {
    Redirect::to("login/login.php");
}

// Get all users from the database
$db = DB::getInstance();
$db->query("SELECT * FROM user_info");
$all_users = $db->results();

$fixed_users = [];
$errors = [];

// Create directories for all users
foreach($all_users as $db_user) {
    $username = $db_user->username;

    // Use our helper function to ensure directories exist
    $success = ensure_user_upload_directories($username);

    if ($success) {
        $fixed_users[] = $username;
    } else {
        $errors[] = "Failed to create directories for user: " . $username;
    }
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fix User Directories</title>
    <link rel='shortcut icon' type='image/x-icon' href='public/assets/images/favicons/favicon.ico' />
    <link rel="stylesheet" href="public/css/global.css">
    <style>
        .container {
            max-width: 800px;
            margin: 20px auto;
            padding: 20px;
            background-color: #f5f5f5;
            border-radius: 8px;
        }
        .section {
            margin-bottom: 30px;
            padding: 15px;
            background-color: white;
            border-radius: 5px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        h1, h2 {
            color: #333;
        }
        ul {
            padding-left: 20px;
        }
        .success {
            color: green;
        }
        .error {
            color: red;
        }
    </style>
</head>
<body>
    <?php include_once "page_parts/basic/header.php"; ?>
    <main>
        <div class="container">
            <h1>Fix User Directories</h1>

            <div class="section">
                <h2>Results</h2>
                <p>Total users processed: <?php echo count($all_users); ?></p>
                <p>Users with fixed directories: <?php echo count($fixed_users); ?></p>
                <p>Errors encountered: <?php echo count($errors); ?></p>
            </div>

            <?php if (!empty($fixed_users)): ?>
            <div class="section">
                <h2>Fixed Users</h2>
                <ul>
                    <?php foreach($fixed_users as $username): ?>
                    <li class="success"><?php echo $username; ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <?php endif; ?>

            <?php if (!empty($errors)): ?>
            <div class="section">
                <h2>Errors</h2>
                <ul>
                    <?php foreach($errors as $error): ?>
                    <li class="error"><?php echo $error; ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <?php endif; ?>

            <div class="section">
                <h2>Next Steps</h2>
                <p>All user directories have been checked and fixed if needed. You can now:</p>
                <ul>
                    <li><a href="debug_images.php">View image debug information</a></li>
                    <li><a href="index.php">Return to homepage</a></li>
                </ul>
            </div>
        </div>
    </main>
</body>
</html>
