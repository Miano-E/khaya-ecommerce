<?php
session_start();

// Clear session variables 
session_unset();
session_destroy();

$redirectTo = isset($_SESSION['previous_page']) ? $_SESSION['previous_page'] : 'index.php';
header("Location: $redirectTo");
exit();
?>