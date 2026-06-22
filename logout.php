<?php
// Wola KasiConnect - Session Logout Utility
session_start();
session_unset();
session_destroy();

// Redirect user back to the landing page
header('Location: index.php');
exit;
?>
