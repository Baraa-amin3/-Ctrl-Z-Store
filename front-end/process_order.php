<?php
session_start();
require_once '../includes/db.php';

$data = json_decode(file_get_contents("php://input"), true);

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Session expired, please login again.']);
    exit;
}

$userId = $_SESSION['user_id'];
$paymentType = $data['payment_type'] ?? 'Cash';
$total = $data['total'];

try {
    // نبدأ العملية (Transaction) عشان لو خطوة فشلت الباقي ميتنفذش
    $conn->beginTransaction();

    // 1. إنشاء الطلب في جدول Orders
    $stmt = $conn->prepare("INSERT INTO Orders (UserID, TotalAmount, payment_type, OrderStatus) VALUES (?, ?, ?, 'Pending')");
    $stmt->execute([$userId, $total, $paymentType]);
    $orderId = $conn->lastInsertId();

    // 2. جلب المنتجات اللي في السلة عشان نخصم من المخزن
    $stmt = $conn->prepare("SELECT ProductID, Quantity FROM Cart WHERE UserID = ?");
    $stmt->execute([$userId]);
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

// الجزء المحدث داخل foreach في ملف process_order.php
    foreach ($items as $item) {
        // جلب السعر والكمية المتاحة (عشان نحل مشكلة السعر)
        $checkStock = $conn->prepare("SELECT StockQuantity, Price FROM Products WHERE ProductID = ?");
        $checkStock->execute([$item['ProductID']]);
        $product = $checkStock->fetch();

        if ($product['StockQuantity'] < $item['Quantity']) {
            throw new Exception("Sorry, some items are no longer available.");
        }

        // خصم الكمية من المخزن
        $updateStock = $conn->prepare("UPDATE Products SET StockQuantity = StockQuantity - ? WHERE ProductID = ?");
        $updateStock->execute([$item['Quantity'], $item['ProductID']]);

        // التعديل هنا: ضفنا السعر (UnitPrice) في عملية الـ INSERT
        $insertItem = $conn->prepare("INSERT INTO OrderItems (OrderID, ProductID, Quantity, UnitPrice) VALUES (?, ?, ?, ?)");
        $insertItem->execute([$orderId, $item['ProductID'], $item['Quantity'], $product['Price']]);
    }

    // 3. مسح السلة بعد إتمام الطلب والخصم
    $clearCart = $conn->prepare("DELETE FROM Cart WHERE UserID = ?");
    $clearCart->execute([$userId]);

    // تأكيد كل العمليات
    $conn->commit();
    echo json_encode(['status' => 'success', 'order_id' => $orderId]);

} catch (Exception $e) {
    // لو حصل أي خطأ، ارجع في كل اللي عملته (Rollback)
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}