<?php
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../config/session.php';

header('Content-Type: application/json');

if (!isLoggedIn() || $_SESSION['role'] !== 'driver') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    $status = isset($data['online']) && $data['online'] ? 1 : 0;
    
    try {
        $stmt = $pdo->prepare("UPDATE drivers SET is_online = ? WHERE id = ?");
        $stmt->execute([$status, getUserId()]);
        
        echo json_encode(['success' => true, 'is_online' => (bool)$status]);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Database error']);
    }
}
