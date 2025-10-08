<?php
session_start();
// Destroy all session data
session_unset(); // remove all session variables
session_destroy(); // destroy the session
header("Location: login.php");
exit; // ensure no further code is executed
?>