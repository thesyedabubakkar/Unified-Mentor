<?php

require_once "vendor/autoload.php";
require_once "core/init.php";
require_once "functions/user_image_helpers.php";

use classes\{DB, Validation, Common, Session, Token, Redirect, Hash};

error_reporting();

// DONT'T FORGET $user OBJECT IS DECLARED WITHIN INIT.PHP (REALLY IMPORTANT TO SEE TO SEE [IMPORTANT#4]
// Here we check if the user is not logged in and we redirect him to login page
if(!$user->getPropertyValue("isLoggedIn")) {
    Redirect::to("login/login.php");
}

$welcomeMessage = '';
if(Session::exists("register_success") && $user->getPropertyValue("username") == Session::get("new_username")) {
    $welcomeMessage = Session::flash("new_username") . ", " . Session::flash("register_success");
}

$profile_selected = 'selected-button';

$fullname = $user->getPropertyValue("firstname") . " " . $user->getPropertyValue("lastname");
$username = $user->getPropertyValue("username");
$bio = $user->getPropertyValue("bio");
$picture = get_user_avatar_from_object($user);
$cover = get_user_cover_from_object($user);
$profile = $root . "profile.php?username=" . $user->getPropertyValue("username");
$private = $user->getPropertyValue("private");

$user_metadata = array(
    array(
        "label"=>"",
        "content"=>""
    ),
    array(
        "label"=>"",
        "content"=>""
    ),
    array(
        "label"=>"",
        "content"=>""
    ),
    array(
        "label"=>"",
        "content"=>""
    ),
    array(
        "label"=>"",
        "content"=>""
    ),
    array(
        "label"=>"",
        "content"=>""
    ),
);

$metadata = $user->get_metadata();
$count = 0;
foreach($metadata as $mdata) {
    $user_metadata[$count]["label"] = $mdata->label;
    $user_metadata[$count]["content"] = $mdata->content;

    $count++;
}

include_once 'functions/sanitize_text.php';
if(isset($_POST["save-changes"])) {
    if(Token::check(Common::getInput($_POST, "token_save_changes"), "saveEdits")) {
        // Think to add middle name
        // First we get the new first and last names
        $fn = sanitize_text($_POST["full-name"]);
        $fn = explode(" ", $fn);

        if(count($fn) > 1) {
            $new_firstname = $fn[0];
            /* IF you add middle name, first name will take the first one, middle the second one, and then lastname will take all the remaining
            $middlename = $fullname[1]; please add middle name .. o.- lol
            */
            $new_lastname = $fn[1];
        } else {
            $new_firstname = $fn[0];
            $new_lastname = "";
        }

        $new_bio = sanitize_text($_POST["bio"]);
        $new_username = sanitize_text($_POST["username"]);
        $new_private = is_numeric($_POST["private"])
                        && ($_POST["private"] == '1' || $_POST["private"] == '-1')
                        ? $_POST["private"]
                        : $user->getPropertyValue("private");

        $validator = new Validation();
        // Validate bio
        $validator->check($_POST, array(
            "bio"=>array(
                "name"=>"Bio",
                "max"=>799
            )
        ));

        if($new_username != $username) {
            $validator->check($_POST, array(
                "username"=>array(
                    "name"=>"Username",
                    "required"=>true,
                    "unique"=>true,
                    "max"=>255,
                    "min"=>6,
                )
            ));
        }

        if(file_exists($_FILES['cover']['tmp_name']) && is_uploaded_file($_FILES['cover']['tmp_name'])) {
            $validator->check($_FILES, array(
                "cover"=>array(
                    "name"=>"Cover",
                    "image"=>"image"
                )
            ));
        }

        if(file_exists($_FILES['avatar']['tmp_name']) && is_uploaded_file($_FILES['avatar']['tmp_name'])) {
            $validator->check($_FILES, array(
                "avatar"=>array(
                    "name"=>"Avatar",
                    "image"=>"image"
                )
            ));
        }

        if($validator->passed()) {
            $user->setPropertyValue("username", $new_username);
            $user->setPropertyValue("firstname", $new_firstname);
            $user->setPropertyValue("lastname", $new_lastname);
            $user->setPropertyValue("bio", $new_bio);
            $user->setPropertyValue("private", $new_private);

            /*
                IMPORTANT: notice when we change the username in th database we need also to change it in data folder where the user
                images and posts and covers are stored so after storing the assets and change the database we have to change the folder
                name as well !!!
                IMPORTANT: If the user change the cover or picture or both but not username, we don't have to rename the directory !
                Notice here, if the user has already a picture, its path is stored with the older username, so we use $username not $new_username
            */
            // Ensure user directories exist
            ensure_user_upload_directories($username);

            // Handle cover photo upload
            $cover_updated = false;
            if(file_exists($_FILES['cover']['tmp_name']) && is_uploaded_file($_FILES['cover']['tmp_name'])) {
                $result = handle_user_image_upload($user, $_FILES["cover"], "cover");
                if (!$result) {
                    $validator->addError("Sorry, there was an error uploading your cover photo.");
                } else {
                    $cover_updated = true;
                    Session::flash("cover_photo_updated", "Your cover photo has been updated successfully!");

                    if ($new_username != $username) {
                        // If username is changing, update the path to reflect the new username
                        $path_parts = explode('/', $result);
                        $filename = end($path_parts);
                        $new_target = 'data/users/' . $new_username . "/media/covers/" . $filename;
                        $user->setPropertyValue("cover", $new_target);
                    }
                }
            }

            // Handle profile picture upload
            $profile_updated = false;
            if(file_exists($_FILES['avatar']['tmp_name']) && is_uploaded_file($_FILES['avatar']['tmp_name'])) {
                $result = handle_user_image_upload($user, $_FILES["avatar"], "picture");
                if (!$result) {
                    $validator->addError("Sorry, there was an error uploading your profile picture.");
                } else {
                    $profile_updated = true;
                    Session::flash("profile_picture_updated", "Your profile picture has been updated successfully!");

                    if ($new_username != $username) {
                        // If username is changing, update the path to reflect the new username
                        $path_parts = explode('/', $result);
                        $filename = end($path_parts);
                        $new_target = 'data/users/' . $new_username . "/media/pictures/" . $filename;
                        $user->setPropertyValue("picture", $new_target);
                    }
                }
            }

            if($new_username != $username) {
                // Here we need to give recursive function the directory of the data folder
                $old_user_data_dir = __DIR__ . '/data/users/' . $username;
                $new_user_data_dir = __DIR__ . '/data/users/' . $new_username;
                recurse_copy($old_user_data_dir, $new_user_data_dir);
                deleteDir($old_user_data_dir);
                $user->setPropertyValue("username", $new_username);
            }

            // Get the new version labels along with their contents
            $new_user_metadata = array(
                array(
                    "label"=>sanitize_text($_POST["label1"]),
                    "content"=>sanitize_text($_POST["content1"])
                ),
                array(
                    "label"=>sanitize_text($_POST["label2"]),
                    "content"=>sanitize_text($_POST["content2"])
                ),
                array(
                    "label"=>sanitize_text($_POST["label3"]),
                    "content"=>sanitize_text($_POST["content3"])
                ),
                array(
                    "label"=>sanitize_text($_POST["label4"]),
                    "content"=>sanitize_text($_POST["content4"])
                ),
                array(
                    "label"=>sanitize_text($_POST["label5"]),
                    "content"=>sanitize_text($_POST["content5"])
                ),
                array(
                    "label"=>sanitize_text($_POST["label6"]),
                    "content"=>sanitize_text($_POST["content6"])
                ),
            );

            $user->set_metadata($new_user_metadata);

            $user->update();

            $fullname = $new_firstname . (empty($new_lastname) ? "" : " " . $new_lastname);
            $username = $new_username;
            $bio = $new_bio;
            $picture = get_user_avatar_from_object($user);
            $cover = get_user_cover_from_object($user);
            $profile = $root . "profile.php?username=" . $new_username;
            $private = $new_private;
            $user_metadata = $new_user_metadata;
        } else {
            foreach($validator->errors() as $error) {
                echo $error . "<br>";
            }
        }
    }
}

function deleteDir($dirPath) {
    if (! is_dir($dirPath)) {
        throw new InvalidArgumentException("$dirPath must be a directory");
    }
    if (substr($dirPath, strlen($dirPath) - 1, 1) != '/') {
        $dirPath .= '/';
    }
    $files = glob($dirPath . '*', GLOB_MARK);
    foreach ($files as $file) {
        if (is_dir($file)) {
            deleteDir($file);
        } else {
            unlink($file);
        }
    }
    rmdir($dirPath);
}

function recurse_copy($src,$dst) {
    $dir = opendir($src);
    @mkdir($dst);
    while(false !== ( $file = readdir($dir)) ) {
        if (( $file != '.' ) && ( $file != '..' )) {
            if ( is_dir($src . '/' . $file) ) {
                recurse_copy($src . '/' . $file,$dst . '/' . $file);
            }
            else {
                copy($src . '/' . $file,$dst . '/' . $file);
            }
        }
    }
    closedir($dir);
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>V01D47</title>
<link rel='shortcut icon' type='image/x-icon' href='public/assets/images/favicons/favicon.ico' />
<link rel="stylesheet" href="public/css/global.css">
<link rel="stylesheet" href="public/css/settings.css">

<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
<script src="public/javascript/config.js" defer></script>
<script src="public/javascript/settings.js" defer></script>
</head>
<body>
<main>
    <?php require_once "page_parts/settings/left-panel.php" ?>
    <div id="global-container">
        <div id="setting-master-container">
            <h1 class="no-margin">Edit profile</h1>
            <div class="setting-block-line-separator"></div>
            <div>
                <div class="flex-column">
                    <label for="username" class="setting-label1">Username</label>
                    <input type="text" form="save-form" class="setting-input-text-style" value="<?php echo $username; ?>" name="username" id="username">
                </div>
                <div class="flex-column">
                    <label for="fullname" class="setting-label1">Display name</label>
                    <input type="text" form="save-form" class="setting-input-text-style" value="<?php echo $fullname; ?>" name="full-name" id="fullname">
                </div>
                <div class="flex-column">
                    <label for="bio" class="setting-label1">Bio</label>
                    <textarea form="save-form" spellcheck="false" name="bio" id="bio" class="setting-input-text-style textarea-style"><?php echo $bio; ?></textarea>
                </div>
                <h2 class="setting-label1" style="margin-top: 20px; margin-bottom: 10px;">Profile Pictures</h2>
                <p class="input-hint" style="margin-bottom: 15px; color: #4CAF50; font-weight: bold;">This is where you can change your profile picture and cover photo anytime!</p>

                <?php if(Session::exists("profile_picture_updated") || Session::exists("cover_photo_updated")): ?>
                <div class="green-message" style="display: block; margin-bottom: 15px;">
                    <?php if(Session::exists("profile_picture_updated")): ?>
                    <p class="green-message-text"><?php echo Session::flash("profile_picture_updated"); ?></p>
                    <?php endif; ?>

                    <?php if(Session::exists("cover_photo_updated")): ?>
                    <p class="green-message-text"><?php echo Session::flash("cover_photo_updated"); ?></p>
                    <?php endif; ?>
                </div>
                <?php endif; ?>

                <div id="profile-asset-wrapper" class="flex">
                    <a href="<?php echo $profile; ?>" id="assets-wrapper">
                        <div id="setting-cover-container">
                            <img src="<?php echo $cover; ?>" class="setting-cover" alt="">
                        </div>
                        <div class="flex padding16">
                            <div id="setting-picture-container" style="margin-right: 10px">
                                <img src="<?php echo $picture; ?>" alt="avatar" id="setting-picture">
                            </div>
                            <div>
                                <h3 class="no-margin"><?php echo $fullname; ?></h3>
                                <p class="no-margin">@<?php echo $username; ?></p>
                            </div>
                        </div>
                    </a>
                    <div id="setting-file-inputs-container">
                        <div style="background-color: #f5f9f5; padding: 15px; border-radius: 8px; border: 1px solid #4CAF50;">
                            <div>
                                <label for="cover-input" class="setting-label" style="font-size: 16px; margin-bottom: 5px">Cover Photo</label>
                                <input type="file" form="save-form" name="cover" class="block" id="cover-input">
                                <p class="no-margin input-hint">PNG, JPG, JPEG, or GIF. At most 2 MB. Will be downscaled to 1500x500px</p>
                                <p class="no-margin input-hint" style="color: #4CAF50; margin-top: 5px; font-weight: bold;">You can change your cover photo anytime!</p>
                            </div>
                            <div style="margin-top: 15px">
                                <label for="avatar-input" class="setting-label" style="font-size: 16px; margin-bottom: 5px">Profile Picture</label>
                                <input type="file" form="save-form" name="avatar" class="block" id="avatar-input">
                                <p class="no-margin input-hint">PNG, JPG, JPEG, or GIF. At most 5 MB. Will be downscaled to 400x400px</p>
                                <p class="no-margin input-hint" style="color: #4CAF50; margin-top: 5px; font-weight: bold;">You can change your profile picture anytime!</p>
                            </div>
                        </div>
                        <div style="margin-top: 10px">
                            <label for="avatar-input" class="setting-label" style="font-size: 16px; margin-bottom: 5px">Private account</label>
                            <div class="flex">
                                <div class="toggle-button-style-2" id="private-account-button"></div>
                                <div id="private-account-status">(OFF)</div>
                            </div>
                            <input name="private" form="save-form" value="<?php echo $private; ?>" id="private-account-state" type="hidden">
                        </div>
                    </div>
                </div>
                <div style="margin-top: 26px">
                    <label for="fullname" class="setting-label1">Profile metadata</label>
                    <p class="input-hint">You can have up to 6 items displayed as a table on your profile</p>
                    <div class="flex">
                        <input type="text" form="save-form" class="setting-input-text-style meta-data-input" value="<?php echo $user_metadata[0]["label"] ?>" placeholder="Label" name="label1" id="label1">
                        <input type="text" form="save-form" class="setting-input-text-style meta-data-input" value="<?php echo $user_metadata[0]["content"] ?>" placeholder="Content" name="content1" id="content1">
                    </div>
                    <div class="flex">
                        <input type="text" form="save-form" class="setting-input-text-style meta-data-input" value="<?php echo $user_metadata[1]["label"] ?>" placeholder="Label" name="label2" id="label2">
                        <input type="text" form="save-form" class="setting-input-text-style meta-data-input" value="<?php echo $user_metadata[1]["content"] ?>" placeholder="Content" name="content2" id="content2">
                    </div>
                    <div class="flex">
                        <input type="text" form="save-form" class="setting-input-text-style meta-data-input" value="<?php echo $user_metadata[2]["label"] ?>" placeholder="Label" name="label3" id="label3">
                        <input type="text" form="save-form" class="setting-input-text-style meta-data-input" value="<?php echo $user_metadata[2]["content"] ?>" placeholder="Content" name="content3" id="content3">
                    </div>
                    <div class="flex">
                        <input type="text" form="save-form" class="setting-input-text-style meta-data-input" value="<?php echo $user_metadata[3]["label"] ?>" placeholder="Label" name="label4" id="label4">
                        <input type="text" form="save-form" class="setting-input-text-style meta-data-input" value="<?php echo $user_metadata[3]["content"] ?>" placeholder="Content" name="content4" id="content4">
                    </div>
                    <div class="flex">
                        <input type="text" form="save-form" class="setting-input-text-style meta-data-input" value="<?php echo $user_metadata[4]["label"] ?>" placeholder="Label" name="label5" id="label5">
                        <input type="text" form="save-form" class="setting-input-text-style meta-data-input" value="<?php echo $user_metadata[4]["content"] ?>" placeholder="Content" name="content5" id="content5">
                    </div>
                    <div class="flex">
                        <input type="text" form="save-form" class="setting-input-text-style meta-data-input" value="<?php echo $user_metadata[5]["label"] ?>" placeholder="Label" name="label6" id="label6">
                        <input type="text" form="save-form" class="setting-input-text-style meta-data-input" value="<?php echo $user_metadata[5]["content"] ?>" placeholder="Content" name="content6" id="content6">
                    </div>
                </div>

                <form action="" method="POST" id="save-form" enctype="multipart/form-data">
                    <input type="hidden" name="token_save_changes" value="<?php echo Token::generate("saveEdits"); ?>">
                    <input type="submit" value="SAVE CHANGES" name="save-changes" id="save-button">
                </form>
            </div>
        </div>
    </div>
</main>
</body>
</html>