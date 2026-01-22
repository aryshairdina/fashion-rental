<?php
session_start(); // Start the session

// Destroy the session to log out
session_unset();
session_destroy();

// Redirect to the home page or sign-in page
header("Location: index.php");
exit();
?>
