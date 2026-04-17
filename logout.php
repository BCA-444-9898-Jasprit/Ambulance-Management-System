<?php
require_once 'config/config.php';
require_once 'config/session.php';

// Logout user
session_destroy();
header('Location: login.php');
exit;
?>
