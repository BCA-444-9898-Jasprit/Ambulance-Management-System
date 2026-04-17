<?php
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../config/session.php';

requireRole('driver');

// Get driver data to check if rating needs initialization
$stmt = $pdo->prepare("SELECT rating FROM drivers WHERE id = ?");
$stmt->execute([getUserId()]);
$current_rating = $stmt->fetchColumn();

// If rating is 0.00, set a random initial rating between 3.0 and 4.9
if ($current_rating == 0.00) {
    $random_rating = mt_rand(30, 49) / 10;
    $stmt = $pdo->prepare("UPDATE drivers SET rating = ? WHERE id = ?");
    $stmt->execute([$random_rating, getUserId()]);
}

// Redirect to dashboard
header('Location: dashboard.php');
exit;
?>
