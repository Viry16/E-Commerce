<?php
// Start the session
session_start();

// Debug log
error_log('Logging out user: ' . print_r($_SESSION, true));

// Unset all session variables
$_SESSION = array();

// Destroy the session
session_destroy();

// Redirect to the homepage using absolute path from root
header("Location: ../index.php");
exit;
