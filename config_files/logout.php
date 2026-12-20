<?php
session_start();

// Destroy all session data
session_destroy();

// Redirect to sign-in page
header('Location: /farm/sign-in.php');
exit();
?>
