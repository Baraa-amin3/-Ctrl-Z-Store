<?php
session_start();
require_once '../includes/db.php';

header('Content-Type: application/json');
$data = json_decode(file_get_contents("php://input"), true);
$cartId = $data['cart_id'] ?? null;
$action = $data['action'] ?? 'minus'; // الافتراضي ينقص واحد
$userId = $_SESSION['user_id'] ?? null;   // [CHANGED] ما يطلعش Warning لو مفيش session

if ($cartId && $userId) {
    try {
        if ($action === 'full_remove') {
            // حذف المنتج نهائياً مهما كانت كميته
            $stmt = $conn->prepare("DELETE FROM Cart WHERE CartID = ? AND UserID = ?");
            $stmt->execute([$cartId, $userId]);
        } else {
            // شغل الماينص (-1)
            $stmt = $conn->prepare("SELECT Quantity FROM Cart WHERE CartID = ? AND UserID = ?");
            $stmt->execute([$cartId, $userId]);
            $item = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($item) {
                if ($item['Quantity'] > 1) {
                    $update = $conn->prepare("UPDATE Cart SET Quantity = Quantity - 1 WHERE CartID = ?");
                    $update->execute([$cartId]);
                } else {
                    $delete = $conn->prepare("DELETE FROM Cart WHERE CartID = ?");
                    $delete->execute([$cartId]);
                }
            }
        }
        echo json_encode(['status' => 'success']);
    } catch (Exception $e) {
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    }
} else {
    // [NEW] قبل كده ما كانش بيرد بحاجة فالـ JS كان بيدّي Error
    echo json_encode(['status' => 'error', 'message' => 'Invalid request or session expired.']);
}
?>