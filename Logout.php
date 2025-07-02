<?php
// Start the session
session_start();

// Unset all session variables
$_SESSION = array();

// Destroy the session cookie
if (isset($_COOKIE[session_name()])) {
    setcookie(session_name(), '', time()-3600, '/');
}

// Destroy the session
session_destroy();

// Clear any other cookies that might be set
foreach ($_COOKIE as $key => $value) {
    setcookie($key, '', time()-3600, '/');
}

// Redirect to login page with a logged out message
header("Location: index.php?logout=success");
exit();
?> 