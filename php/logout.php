<?php
require_once 'config.php';

// Unset all of the session variables
$_SESSION = array();

// Destroy the session.
if (session_destroy()) {
    // If desired, also delete the session cookie.
    // Note: This will destroy the session, and not just the session data!
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
}

// Redirect to login page
redirect(BASE_URL . "/login.php");
exit;
?>
