<?php
/**
 * includes/order_service.php  (ملف جديد)
 *
 * placeOrderFromCart(): بتحوّل سلة المستخدم لأوردر كامل:
 *   - بتحسب الإجمالي من الداتا بيز (مش من المتصفح) عشان الأرقام تبقى دقيقة
 *   - بتسجل Orders + OrderItems (مع اسم المنتج وقت الشراء)
 *   - بتخصم المخزون بشكل آمن
 *   - بتسجل الدفع في Payments (processPayment)
 *   - بتمسح السلة
 *
 * ملاحظة: الدالة مش بتبدأ ولا بتأكد Transaction. اللي بينادي عليها (process_order.php
 * أو test_payment.php) هو اللي بيعمل beginTransaction / commit / rollBack.
 */
require_once __DIR__ . '/payment.php';

/**
 * @return array ['order_id'=>int, 'total'=>float, 'items'=>int, 'payment'=>array]
 * @throws Exception
 */
function placeOrderFromCart(PDO $conn, int $userId, string $method): array
{
    if (!in_array($method, allowedPaymentMethods(), true)) {
        throw new Exception("Please choose a valid payment method.");
    }

    // 1) السلة + الأسعار الحقيقية من جدول Products
    $stmt = $conn->prepare(
        "SELECT c.ProductID, c.Quantity, p.ProductName, p.Price
         FROM Cart c JOIN Products p ON p.ProductID = c.ProductID
         WHERE c.UserID = ?"
    );
    $stmt->execute([$userId]);
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
    if (!$items) {
        throw new Exception("Your cart is empty.");
    }

    $total = 0.0;
    foreach ($items as $it) {
        if ((int)$it['Quantity'] < 1) throw new Exception("Invalid quantity in cart.");
        $total += (float)$it['Price'] * (int)$it['Quantity'];
    }

    // 2) الأوردر
    $conn->prepare("INSERT INTO Orders (UserID, TotalAmount, payment_type, OrderStatus) VALUES (?, ?, ?, 'Pending')")
         ->execute([$userId, $total, $method]);
    $orderId = (int)$conn->lastInsertId();

    // 3) الأصناف + خصم المخزون (الشرط StockQuantity >= الكمية بيمنع إن المخزون ينزل تحت الصفر)
    $stockStmt = $conn->prepare("UPDATE Products SET StockQuantity = StockQuantity - ? WHERE ProductID = ? AND StockQuantity >= ?");
    $itemStmt  = $conn->prepare("INSERT INTO OrderItems (OrderID, ProductID, ProductName, Quantity, UnitPrice) VALUES (?, ?, ?, ?, ?)");
    foreach ($items as $it) {
        $qty = (int)$it['Quantity'];
        $stockStmt->execute([$qty, $it['ProductID'], $qty]);
        if ($stockStmt->rowCount() < 1) {
            throw new Exception("Sorry, \"" . $it['ProductName'] . "\" is no longer available in the requested quantity.");
        }
        $itemStmt->execute([$orderId, $it['ProductID'], $it['ProductName'], $qty, $it['Price']]);
    }

    // 4) الدفع (بيسجل صف في Payments دايماً، حتى لو الدفع معطّل)
    $payment = processPayment($conn, $orderId, $method, $total);

    // 5) تفريغ السلة
    $conn->prepare("DELETE FROM Cart WHERE UserID = ?")->execute([$userId]);

    return ['order_id' => $orderId, 'total' => $total, 'items' => count($items), 'payment' => $payment];
}
?>
