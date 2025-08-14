<?php
/**
 * Get Contacts API
 *
 * Returns a list of user contacts for forwarding messages
 */

require_once "../../vendor/autoload.php";
require_once "../../core/rest_init.php";
require_once "../../functions/sanitize_id.php";

use models\{User, UserRelation};
use classes\{DB, Config};

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json");
header("Access-Control-Allow-Methods: GET, POST");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

// Enable error reporting for debugging
error_log("Get contacts API called");

// Initialize database connection
$db = DB::getInstance();

// Get user ID from session or request (support both GET and POST)
$user_id = null;

// Check session first
if (isset($_SESSION['user_id'])) {
    $user_id = $_SESSION['user_id'];
    error_log("User ID from session: " . $user_id);
}

// Then check GET parameters
if (!$user_id && isset($_GET['user_id'])) {
    $user_id = sanitize_id($_GET['user_id']);
    error_log("User ID from GET: " . $user_id);
}

// Then check POST parameters
if (!$user_id && isset($_POST['user_id'])) {
    $user_id = sanitize_id($_POST['user_id']);
    error_log("User ID from POST: " . $user_id);
}

// Validate user ID
if (!$user_id) {
    error_log("No user ID provided");
    echo json_encode([
        'success' => false,
        'message' => 'User ID is required'
    ]);
    exit();
}

// Check if user exists
if (!User::user_exists("id", $user_id)) {
    error_log("User with ID $user_id does not exist");
    echo json_encode([
        'success' => false,
        'message' => 'User does not exist'
    ]);
    exit();
}

// Get user's friends
error_log("Getting friends for user ID: " . $user_id);
$friends = UserRelation::get_friends($user_id);

if (!$friends || empty($friends)) {
    error_log("No friends found for user ID: " . $user_id);
    echo json_encode([
        'success' => true,
        'message' => 'No contacts found',
        'contacts' => []
    ]);
    exit();
}

// Format contacts
$contacts = [];
error_log("Processing " . count($friends) . " friends");

foreach ($friends as $friend) {
    $friend_id = $friend->getPropertyValue("id");
    error_log("Processing friend ID: " . $friend_id);

    // Get friend user object
    $friend_user = new User();
    if (!$friend_user->fetchUser("id", $friend_id)) {
        error_log("Failed to fetch user with ID: " . $friend_id);
        continue;
    }

    // Get user properties with error checking
    $username = $friend_user->getPropertyValue("username");
    $firstname = $friend_user->getPropertyValue("firstname");
    $lastname = $friend_user->getPropertyValue("lastname");
    $picture = $friend_user->getPropertyValue("picture");

    error_log("Friend details - Username: $username, Name: $firstname $lastname");

    // Add to contacts array
    $contacts[] = [
        'id' => $friend_id,
        'username' => $username,
        'first_name' => $firstname,
        'last_name' => $lastname,
        'avatar' => $picture
    ];
}

// Return contacts
$response = [
    'success' => true,
    'contacts' => $contacts
];

error_log("Returning " . count($contacts) . " contacts");
echo json_encode($response);
?>
