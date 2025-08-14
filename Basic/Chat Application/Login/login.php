<?php

    require_once "../vendor/autoload.php";
    require_once "../core/init.php";
    require_once "../functions/user_image_helpers.php";

    use classes\{DB, Config, Validation, Common, Session, Token, Hash, Redirect};
    use models\User;

    // First we check if the user is already connected we redirect him to index page
    if($user->getPropertyValue("isLoggedIn")) {
        Redirect::to("../index.php");
    }
    $validate = new Validation();

    $reg_success_message = '';
    $login_failure_message = '';

    if(isset($_POST["login"])) {
        if(Token::check(Common::getInput($_POST, "token_log"), "login")) {
            $validate->check($_POST, array(
                "email-or-username"=>array(
                    "name"=>"Email or username",
                    "required"=>true,
                    "max"=>255,
                    "min"=>6,
                    "email-or-username"=>true
                ),
                "password"=>array(
                    "name"=>"Password",
                    "required"=>true,
                    // Later
                    "strength"=>true
                )
            ));

            if($validate->passed()) {
                // Remember $user is created in init file
                $remember = isset($_POST["remember"]) ? true: false;
                $log = $user->login(Common::getInput($_POST, "email-or-username"), Common::getInput($_POST, "password"), $remember);

                if($log) {
                    Redirect::to("../index.php");
                } else {
                    // Here define a variable with value and display it in error div in case credentials are wrong
                    $login_failure_message = "Either email or password is invalide !";
                }
            } else {
                // Here instead of printing out errors we can put them in an array and use them in proper html labels
                $login_failure_message = $validate->errors()[0];
            }
        } else {
            $validate->addError('Invalide csrf token');
        }
    }

    if(isset($_POST["register"])) {
        $validate = new Validation();
        if(Token::check(Common::getInput($_POST, "token_reg"), "register")) {
            $validate->check($_POST, array(
                "firstname"=>array(
                    "name"=>"Firstname",
                    "min"=>2,
                    "max"=>50
                ),
                "lastname"=>array(
                    "name"=>"Lastname",
                    "min"=>2,
                    "max"=>50
                ),
                "username"=>array(
                    "name"=>"Username",
                    "required"=>true,
                    "min"=>6,
                    "max"=>20,
                    "unique"=>true
                ),
                "email"=>array(
                    "name"=>"Email",
                    "required"=>true,
                    "email-or-username"=>true
                ),
                "password"=>array(
                    "name"=>"Password",
                    "required"=>true,
                    "min"=>6
                ),
                "password_again"=>array(
                    "name"=>"Repeated password",
                    "required"=>true,
                    "matches"=>"password"
                ),
            ));

            // Check if avatar image is uploaded
            if(isset($_FILES['avatar']) && !empty($_FILES['avatar']['name'])) {
                $validate->check($_FILES, array(
                    "avatar"=>array(
                        "name"=>"Profile Picture",
                        "image"=>"image"
                    )
                ));
            }

            // Check if cover image is uploaded
            if(isset($_FILES['cover']) && !empty($_FILES['cover']['name'])) {
                $validate->check($_FILES, array(
                    "cover"=>array(
                        "name"=>"Cover Photo",
                        "image"=>"image"
                    )
                ));
            }

            if($validate->passed()) {
                $salt = Hash::salt(16);
                $username = Common::getInput($_POST, "username");

                // Create user directories first
                ensure_user_upload_directories($username);

                // Initialize picture and cover paths
                $picture_path = '';
                $cover_path = '';

                // Process avatar upload if exists
                if(isset($_FILES['avatar']) && !empty($_FILES['avatar']['name'])) {
                    $profilePicturesDir = '../data/users/' . $username . "/media/pictures/";

                    // Generate a unique name with date information
                    $date_prefix = date('Ymd_His_');
                    $generatedName = $date_prefix . Hash::unique();
                    $generatedName = htmlspecialchars($generatedName);

                    // Get file extension
                    $file = $_FILES["avatar"]["name"];
                    $original_extension = (false === $pos = strrpos($file, '.')) ? '' : substr($file, $pos);

                    // Create the target file path
                    $targetFile = $profilePicturesDir . $generatedName . $original_extension;

                    // Move the uploaded file
                    if(move_uploaded_file($_FILES["avatar"]["tmp_name"], $targetFile)) {
                        // Store the path relative to the root (without the leading ../)
                        $picture_path = 'data/users/' . $username . "/media/pictures/" . $generatedName . $original_extension;
                    } else {
                        $validate->addError("Sorry, there was an error uploading your profile picture.");
                    }
                }

                // Process cover upload if exists
                if(isset($_FILES['cover']) && !empty($_FILES['cover']['name'])) {
                    $coversDir = '../data/users/' . $username . "/media/covers/";

                    // Generate a unique name with date information
                    $date_prefix = date('Ymd_His_');
                    $generatedName = $date_prefix . Hash::unique();
                    $generatedName = htmlspecialchars($generatedName);

                    // Get file extension
                    $file = $_FILES["cover"]["name"];
                    $original_extension = (false === $pos = strrpos($file, '.')) ? '' : substr($file, $pos);

                    // Create the target file path
                    $targetFile = $coversDir . $generatedName . $original_extension;

                    // Move the uploaded file
                    if(move_uploaded_file($_FILES["cover"]["tmp_name"], $targetFile)) {
                        // Store the path relative to the root (without the leading ../)
                        $cover_path = 'data/users/' . $username . "/media/covers/" . $generatedName . $original_extension;
                    } else {
                        $validate->addError("Sorry, there was an error uploading your cover photo.");
                    }
                }

                // Create and save user
                $user = new User();
                $user->setData(array(
                    "firstname"=>Common::getInput($_POST, "firstname"),
                    "lastname"=>Common::getInput($_POST, "lastname"),
                    "username"=>$username,
                    "email"=>Common::getInput($_POST, "email"),
                    "password"=> Hash::make(Common::getInput($_POST, "password"), $salt),
                    "salt"=>$salt,
                    "joined"=> date("Y/m/d h:i:s"),
                    "user_type"=>1,
                    "cover"=>$cover_path,
                    "picture"=>$picture_path,
                    "private"=>-1
                ));
                $user->add();

                $reg_success_message = "Your account has been created successfully.";
                /* The following flash will be shown in the index page if the user is new, and we'll also check if the user registered
                is the same person log in because the user could create a new account but login with other account, in that case we won't
                show any welcome message*/

                Session::flash("register_success", "welcome to VOID47 chat application");
                Session::flash("new_username", $username);
            } else {
                $login_failure_message = $validate->errors()[0];
            }
        }
    }
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>V01D47 - Login</title>
    <link rel='shortcut icon' type='image/x-icon' href='../public/assets/images/favicons/favicon.ico' />
    <link rel="stylesheet" href="../public/css/global.css">
    <link rel="stylesheet" href="../public/css/login.css">
    <link rel="stylesheet" href="../public/css/log-header.css">
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
</head>
<body>
    <?php include "../page_parts/basic/log-header.php" ?>
    <main>
        <div class="login-img-reg-container">
            <div id="left-asset-wrapper">
                <h2 id="login-left-text">“The government doesn't want any system of transmitting information to remain unbroken, unless it's under its own control.” ― Isaac Asimov, Tales of the Black Widowers</h2>
                <img src="../public/assets/images/preview.png" id="login-image-preview" alt="">
            </div>
            <div id="registration-section">
                <div class="green-message">
                    <p class="green-message-text"><?php echo $reg_success_message; ?></p>
                    <script>
                        if($(".green-message-text").text() !== "") {
                            $(".green-message").css("display", "block");
                        }
                    </script>
                </div>
                <div class="red-message">
                    <p class="red-message-text"><?php echo $login_failure_message; ?></p>
                    <script>
                        if($(".red-message-text").text() !== "") {
                            $(".red-message").css("display", "block");
                        }
                    </script>
                </div>
                <h2 class="title-style1">Create an account</h2>
                <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]) ?>" method="post" class="flex-column" enctype="multipart/form-data">
                    <div class="classic-form-input-wrapper">
                        <label for="firstname" class="classic-label">Firstname</label>
                        <input type="text" name="firstname" value="<?php echo htmlspecialchars(Common::getInput($_POST, "firstname")); ?>" id="firstname" placeholder="Firstname" autocomplete="off" class="input-text-style-1">
                    </div>
                    <div class="classic-form-input-wrapper">
                        <label for="lastname" class="classic-label">Lastname</label>
                        <input type="text" name="lastname" value="<?php echo htmlspecialchars(Common::getInput($_POST, "lastname")); ?>" id="lastname" placeholder="Lastname" autocomplete="off" class="input-text-style-1">
                    </div>
                    <div class="classic-form-input-wrapper">
                        <label for="username" class="classic-label">Username</label>
                        <input type="text" name="username" value="<?php echo htmlspecialchars(Common::getInput($_POST, "username")); ?>" id="username" placeholder="Username" autocomplete="off" class="input-text-style-1">
                    </div>
                    <div class="classic-form-input-wrapper">
                        <label for="email" class="classic-label">Email</label>
                        <input type="text" name="email" value="<?php echo htmlspecialchars(Common::getInput($_POST, "email")); ?>" id="email" placeholder="Email address" autocomplete="off" class="input-text-style-1">
                    </div>
                    <div class="classic-form-input-wrapper">
                        <label for="password" class="classic-label">Password</label>
                        <input type="password" name="password" id="password" placeholder="Password" autocomplete="off" class="input-text-style-1">
                    </div>
                    <div class="classic-form-input-wrapper">
                        <label for="password_again" class="classic-label">Re-enter you password</label>
                        <input type="password" name="password_again" id="password_again" placeholder="Re-enter password" autocomplete="off" class="input-text-style-1">
                    </div>

                    <div id="profile-images-container" style="margin-top: 15px;">
                        <div class="profile-image-preview-container">
                            <div class="profile-image-preview">
                                <img src="../public/assets/images/logos/logo512.png" id="avatar-preview" alt="Avatar Preview" style="max-width: 100px; max-height: 100px;">
                            </div>
                            <div class="profile-image-input">
                                <label for="avatar" class="classic-label">Profile Picture</label>
                                <input type="file" name="avatar" id="avatar" class="input-file-style">
                                <p class="input-hint" style="font-size: 12px; margin-top: 5px;">PNG, JPG, JPEG, or GIF. Max 5MB.</p>
                            </div>
                        </div>

                        <div class="profile-image-preview-container" style="margin-top: 15px;">
                            <div class="profile-image-preview">
                                <img src="../public/assets/images/default-cover.jpg" id="cover-preview" alt="Cover Preview" style="max-width: 200px; max-height: 80px;">
                            </div>
                            <div class="profile-image-input">
                                <label for="cover" class="classic-label">Cover Photo</label>
                                <input type="file" name="cover" id="cover" class="input-file-style">
                                <p class="input-hint" style="font-size: 12px; margin-top: 5px;">PNG, JPG, JPEG, or GIF. Max 5MB.</p>
                            </div>
                        </div>
                    </div>

                    <div class="classic-form-input-wrapper" style="margin-top: 15px;">
                        <input type="hidden" name="token_reg" value="<?php echo Token::generate("register"); ?>">
                        <input type="submit" value="Register" name="register" class="button-style-1" style="width: 70px;">
                    </div>
                </form>
            </div>
        </div>
    </main>
    <script>
        // JavaScript for image preview
        $(document).ready(function() {
            // Avatar preview
            $("#avatar").change(function(event) {
                if (this.files && this.files[0]) {
                    let reader = new FileReader();
                    reader.onload = function(e) {
                        $("#avatar-preview").attr('src', e.target.result);
                    }
                    reader.readAsDataURL(this.files[0]);
                }
            });

            // Cover preview
            $("#cover").change(function(event) {
                if (this.files && this.files[0]) {
                    let reader = new FileReader();
                    reader.onload = function(e) {
                        $("#cover-preview").attr('src', e.target.result);
                    }
                    reader.readAsDataURL(this.files[0]);
                }
            });
        });
    </script>
</body>
</html>