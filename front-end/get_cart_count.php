<?php
session_start();
require_once '../includes/db.php';

$userId = $_SESSION['user_id'] ?? 0;
$count = 0;

if ($userId > 0) {
    $stmt = $conn->prepare("SELECT SUM(Quantity) as total FROM Cart WHERE UserID = ?");
    $stmt->execute([$userId]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    $count = $result['total'] ?? 0;
}

echo json_encode(['count' => $count]);