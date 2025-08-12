<?php
require_once 'config/database.php';

// Destroy session
session_unset();
session_destroy();

// Redirect to home page
header('Location: index.php?message=logged_out');
exit;
?>