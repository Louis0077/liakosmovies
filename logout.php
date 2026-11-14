<?php
session_start(); // resume the current session
session_unset(); // clear all session variables
session_destroy(); // destroy the session

// back to the home page
header("Location: index.php");
exit();
?>