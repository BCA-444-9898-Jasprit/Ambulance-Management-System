<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>POST Data Received:</h2>";
echo "<pre>";
print_r($_POST);
echo "</pre>";

echo "<h2>Session Data:</h2>";
echo "<pre>";
print_r($_SESSION);
echo "</pre>";

echo "<h2>Server Info:</h2>";
echo "REQUEST_METHOD: " . $_SERVER['REQUEST_METHOD'] . "<br>";
echo "PHP_SELF: " . $_SERVER['PHP_SELF'] . "<br>";

echo "<br><a href='dashboard.php'>Back to Dashboard</a>";
?>
