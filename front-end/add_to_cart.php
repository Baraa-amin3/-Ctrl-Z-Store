<?php
session_start();
require_once '../includes/db.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Please login first!']);
    exit;
}

$data = json_decode(file_get_contents("php://input"), true);
$userId = $_SESSION['user_id'];
$productId = (int)($data['id'] ?? 0);   // [CHANGED] ما يبوظش لو الـ id ناقص

try {
    // 1. جلب الاستوك الحالي للمنتج + الكمية اللي اليوزر حاططها في السلة حالياً
    $query = "SELECT p.StockQuantity, ISNULL(c.Quantity, 0) as InCart 
              FROM Products p 
              LEFT JOIN Cart c ON p.ProductID = c.ProductID AND c.UserID = ?
              WHERE p.ProductID = ?";
    $stmt = $conn->prepare($query);
    $stmt->execute([$userId, $productId]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$result) {
        throw new Exception("Product not found!");
    }

    $stockAvailable = $result['StockQuantity'];
    $currentInCart = $result['InCart'];

    // 2. التشيك: لو الكمية اللي في السلة + 1 أكبر من الاستوك المتاح ارفض
    if (($currentInCart + 1) > $stockAvailable) {
        echo json_encode([
            'status' => 'error', 
            'message' => "Sorry, only $stockAvailable items available in stock."
        ]);
        exit;
    }

    // 3. تنفيذ الإضافة أو التحديث العادي
    if ($currentInCart > 0) {
        $update = $conn->prepare("UPDATE Cart SET Quantity = Quantity + 1 WHERE UserID = ? AND ProductID = ?");
        $update->execute([$userId, $productId]);
    } else {
        $insert = $conn->prepare("INSERT INTO Cart (UserID, ProductID, Quantity) VALUES (?, ?, 1)");
        $insert->execute([$userId, $productId]);
    }

    echo json_encode(['status' => 'success']);

} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>