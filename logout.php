<?php

session_start();

// Unset session variables
session_unset();

// Destroy the session
session_destroy();

// Delete the session cookie if it exists
if (isset($_COOKIE[session_name()])) {
    setcookie(session_name(), '', time() - 3600, '/'); // Expire the cookie
}

// Redirect to index page after logging out
header("Location: index.php");
exit();
?>
