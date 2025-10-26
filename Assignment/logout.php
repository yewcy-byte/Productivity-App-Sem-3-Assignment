<?php
session_start();
session_unset();  // remove all session variables
session_destroy(); // destroy the session completely

header("Location: index.html"); // redirect back to login page
exit;
?>
